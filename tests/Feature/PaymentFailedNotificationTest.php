<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\Team;
use App\Notifications\PaymentFailedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentFailedNotificationTest extends TestCase
{
    use RefreshDatabase;

    private string $uri = '/stripe/webhook';

    private string $secret = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.webhook_secret' => $this->secret,
            'billing.grace_days' => 7,
        ]);
    }

    private function postPaymentFailed(string $eventId): TestResponse
    {
        $payload = json_encode([
            'id' => $eventId,
            'object' => 'event',
            'type' => 'invoice.payment_failed',
            'data' => ['object' => [
                'id' => 'in_'.$eventId,
                'subscription' => 'sub_notify_1',
            ]],
        ]);

        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->secret);

        return $this->call('POST', $this->uri, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload);
    }

    private function subscriptionFor(Team $team, array $attributes = []): Subscription
    {
        return Subscription::factory()->create(array_merge([
            'team_id' => $team->id,
            'gateway_subscription_id' => 'sub_notify_1',
        ], $attributes));
    }

    public function test_first_payment_failure_notifies_the_team_owner(): void
    {
        Notification::fake();

        $team = Team::factory()->create();
        $this->subscriptionFor($team, ['status' => 'active']);

        $this->postPaymentFailed('evt_notify_1')->assertOk();

        Notification::assertSentTo($team->owner, PaymentFailedNotification::class);
    }

    public function test_repeated_failure_does_not_send_a_second_email(): void
    {
        Notification::fake();

        $team = Team::factory()->create();
        $this->subscriptionFor($team, ['status' => 'active']);

        $this->postPaymentFailed('evt_notify_2a')->assertOk();
        $this->postPaymentFailed('evt_notify_2b')->assertOk();

        Notification::assertSentToTimes($team->owner, PaymentFailedNotification::class, 1);
    }

    public function test_failure_on_canceled_subscription_sends_nothing(): void
    {
        Notification::fake();

        $team = Team::factory()->create();
        $this->subscriptionFor($team, ['status' => 'canceled']);

        $this->postPaymentFailed('evt_notify_3')->assertOk();

        Notification::assertNothingSent();
    }

    public function test_email_contains_grace_end_date_and_billing_link(): void
    {
        $team = Team::factory()->create(['name' => 'Acme']);
        $subscription = $this->subscriptionFor($team, [
            'status' => 'past_due',
            'past_due_since' => now(),
        ]);

        $mail = (new PaymentFailedNotification($subscription))->toMail($team->owner);

        $this->assertSame('تعذّر تجديد اشتراكك', $mail->subject);
        $this->assertSame(route('subscriptions.index'), $mail->actionUrl);
        $this->assertStringContainsString(
            now()->addDays(7)->format('Y-m-d'),
            implode(' ', $mail->introLines)
        );
    }
}
