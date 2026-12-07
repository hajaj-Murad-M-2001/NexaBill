<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionGracePeriodTest extends TestCase
{
    use RefreshDatabase;

    // نفس المسار اللي استخدمته بباقي اختبارات الـ webhook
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

    private function event(string $id, string $type, array $object): array
    {
        return [
            'id' => $id,
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $object],
        ];
    }

    private function subscriptionFor(Team $team, array $attributes = []): Subscription
    {
        return Subscription::factory()->create(array_merge([
            'team_id' => $team->id,
            'gateway_subscription_id' => 'sub_grace_1',
        ], $attributes));
    }

    // ---------- منطق الوصول (Team) ----------

    public function test_active_subscription_gives_access(): void
    {
        $team = Team::factory()->create();
        $this->subscriptionFor($team, ['status' => 'active']);

        $this->assertTrue($team->fresh()->hasActiveSubscription());
        $this->assertFalse($team->fresh()->isInGracePeriod());
    }

    public function test_past_due_within_grace_period_keeps_access(): void
    {
        $team = Team::factory()->create();
        $this->subscriptionFor($team, ['status' => 'past_due', 'past_due_since' => now()->subDays(3)]);

        $fresh = $team->fresh();

        $this->assertTrue($fresh->hasActiveSubscription());
        $this->assertTrue($fresh->isInGracePeriod());
    }

    public function test_past_due_after_grace_period_loses_access(): void
    {
        $team = Team::factory()->create();
        $this->subscriptionFor($team, ['status' => 'past_due', 'past_due_since' => now()->subDays(8)]);

        $fresh = $team->fresh();

        $this->assertFalse($fresh->hasActiveSubscription());
        $this->assertFalse($fresh->isInGracePeriod());
    }

    public function test_past_due_without_timestamp_has_no_access(): void
    {
        $team = Team::factory()->create();
        $this->subscriptionFor($team, ['status' => 'past_due', 'past_due_since' => null]);

        $this->assertFalse($team->fresh()->hasActiveSubscription());
    }

    public function test_canceled_subscription_has_no_access(): void
    {
        $team = Team::factory()->create();

        $this->subscriptionFor($team, [
            'status' => 'canceled',
            'ends_at' => now()->subSecond(),
        ]);

        $this->assertFalse($team->fresh()->hasActiveSubscription());
    }

    public function test_canceled_subscription_keeps_access_until_period_end(): void
    {
        $team = Team::factory()->create();

        $this->subscriptionFor($team, [
            'status' => 'canceled',
            'ends_at' => now()->addDays(5),
        ]);

        $this->assertTrue($team->fresh()->hasActiveSubscription());
    }

    public function test_grace_ends_at_is_start_plus_grace_days(): void
    {
        $team = Team::factory()->create();
        $since = now()->subDays(2)->startOfSecond();
        $this->subscriptionFor($team, ['status' => 'past_due', 'past_due_since' => $since]);

        $this->assertEquals($since->copy()->addDays(7)->timestamp, $team->fresh()->graceEndsAt()->timestamp);
    }

    public function test_active_paid_subscription_after_period_end_loses_access(): void
    {
        $team = Team::factory()->create();

        $this->subscriptionFor($team, [
            'status' => 'active',
            'ends_at' => now()->subSecond(),
        ]);

        $this->assertFalse($team->fresh()->hasActiveSubscription());
    }

    public function test_expired_trialing_subscription_loses_access(): void
    {
        $team = Team::factory()->create();

        $this->subscriptionFor($team, [
            'status' => 'trialing',
            'trial_ends_at' => now()->subSecond(),
            'ends_at' => null,
        ]);

        $this->assertFalse($team->fresh()->hasActiveSubscription());
    }

    // ---------- الـ webhooks ----------

    public function test_payment_failed_sets_past_due_since_only_once(): void
    {
        $team = Team::factory()->create();
        $subscription = $this->subscriptionFor($team, ['status' => 'active']);

        $this->postStripeEvent($this->event('evt_fail_a', 'invoice.payment_failed', [
            'id' => 'in_fail_a',
            'subscription' => 'sub_grace_1',
        ]))->assertOk();

        $first = $subscription->fresh();
        $this->assertSame('past_due', $first->status);
        $this->assertNotNull($first->getRawOriginal('past_due_since'));
        $firstSince = $first->getRawOriginal('past_due_since');

        // فشل ثاني بعد يومين (حدث مختلف): ما لازم تتحرك بداية فترة السماح
        $this->travel(2)->days();

        $this->postStripeEvent($this->event('evt_fail_b', 'invoice.payment_failed', [
            'id' => 'in_fail_b',
            'subscription' => 'sub_grace_1',
        ]))->assertOk();

        $this->assertSame($firstSince, $subscription->fresh()->getRawOriginal('past_due_since'));
    }

    public function test_payment_succeeded_clears_grace_and_reactivates(): void
    {
        $team = Team::factory()->create();
        $subscription = $this->subscriptionFor($team, [
            'status' => 'past_due',
            'past_due_since' => now()->subDays(2),
        ]);

        $this->postStripeEvent($this->event('evt_paid_1', 'invoice.payment_succeeded', [
            'id' => 'in_paid_1',
            'subscription' => 'sub_grace_1',
            'currency' => 'usd',
            'subtotal' => 1000,
            'amount_paid' => 1000,
            'lines' => ['data' => [[
                'period' => [
                    'start' => now()->timestamp,
                    'end' => now()->addMonth()->timestamp,
                ],
            ]]],
        ]))->assertOk();

        $fresh = $subscription->fresh();

        $this->assertSame('active', $fresh->status);
        $this->assertNull($fresh->getRawOriginal('past_due_since'));
        $this->assertSame(1, Invoice::where('gateway_invoice_id', 'in_paid_1')->count());
        $this->assertFalse($team->fresh()->isInGracePeriod());
    }

    public function test_late_payment_failed_does_not_reopen_a_canceled_subscription(): void
    {
        $team = Team::factory()->create();
        $subscription = $this->subscriptionFor($team, ['status' => 'canceled']);

        $this->postStripeEvent($this->event('evt_late_fail', 'invoice.payment_failed', [
            'id' => 'in_late_fail',
            'subscription' => 'sub_grace_1',
        ]))->assertOk();

        $fresh = $subscription->fresh();

        $this->assertSame('canceled', $fresh->status);
        $this->assertNull($fresh->getRawOriginal('past_due_since'));
    }

    public function test_subscription_updated_to_active_clears_grace(): void
    {
        $team = Team::factory()->create();
        $subscription = $this->subscriptionFor($team, [
            'status' => 'past_due',
            'past_due_since' => now()->subDay(),
        ]);

        $this->postStripeEvent($this->event('evt_upd_1', 'customer.subscription.updated', [
            'id' => 'sub_grace_1',
            'status' => 'active',
            'cancel_at_period_end' => false,
            'current_period_end' => now()->addMonth()->timestamp,
            'items' => ['data' => [['price' => ['id' => 'price_unknown']]]],
        ]))->assertOk();

        $fresh = $subscription->fresh();

        $this->assertSame('active', $fresh->status);
        $this->assertNull($fresh->getRawOriginal('past_due_since'));
    }
}
