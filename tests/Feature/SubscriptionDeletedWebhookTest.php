<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * نهاية الاشتراك: Stripe بيبعت customer.subscription.deleted بنهاية الدورة المدفوعة،
 * والـ webhook بينادي Subscription::cancel(). هالاختبار بيتأكد إنه الفريق فعلاً بيخسر الوصول.
 * لو فشل بـ 500، افتح storage/logs/laravel.log (الأرجح عمود cancellation_reason مش موجود).
 */
class SubscriptionDeletedWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $uri = '/stripe/webhook';

    private string $secret = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.webhook_secret' => $this->secret]);
    }

    private function postStripeEvent(array $event)
    {
        $payload = json_encode($event);
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->secret);

        return $this->call('POST', $this->uri, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload);
    }

    public function test_subscription_deleted_ends_the_subscription_and_access(): void
    {
        $team = Team::factory()->create();
        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'active',
            'canceled_at' => now()->subDays(5), // إلغاء مجدول مسبقاً
            'gateway_subscription_id' => 'sub_deleted_1',
        ]);

        $this->postStripeEvent([
            'id' => 'evt_deleted_1',
            'object' => 'event',
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => 'sub_deleted_1', 'status' => 'canceled']],
        ])->assertOk();

        $this->assertSame('canceled', $subscription->fresh()->status);
        $this->assertFalse($team->fresh()->hasActiveSubscription());
    }
    public function test_subscription_deleted_preserves_cancellation_reason(): void
{
    $team = Team::factory()->create();

    $subscription = Subscription::factory()->create([
        'team_id' => $team->id,
        'status' => 'active',
        'canceled_at' => now()->subDays(5),
        'cancellation_reason' => 'Too expensive',
        'gateway_subscription_id' => 'sub_deleted_reason_1',
    ]);

    $this->postStripeEvent([
        'id' => 'evt_deleted_reason_1',
        'object' => 'event',
        'type' => 'customer.subscription.deleted',
        'data' => [
            'object' => [
                'id' => 'sub_deleted_reason_1',
                'status' => 'canceled',
            ],
        ],
    ])->assertOk();

    $fresh = $subscription->fresh();

    $this->assertSame('canceled', $fresh->status);
    $this->assertSame('Too expensive', $fresh->cancellation_reason);
    $this->assertNotNull($fresh->canceled_at);
}
}
