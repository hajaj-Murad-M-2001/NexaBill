<?php

namespace Tests\Feature;

use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;
use App\Services\Billing\StripeCheckoutGateway;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\TestCase;

class FreePlanFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $webhookUri = '/stripe/webhook';

    private string $secret = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.webhook_secret' => $this->secret]);
    }

    private function postStripeEvent(string $id, string $type, array $object)
    {
        $payload = json_encode([
            'id' => $id,
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $object],
        ]);

        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->secret);

        return $this->call('POST', $this->webhookUri, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload);
    }

    private function localFreeSubscription(User $user): Subscription
    {
        return Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'status' => 'active',
            'gateway' => null,
            'gateway_subscription_id' => null,
            'gateway_customer_id' => null,
        ]);
    }

    public function test_free_plan_is_activated_locally_without_stripe(): void
    {
        $user = User::factory()->create();
        $planPrice = PlanPrice::factory()->create(['price' => 0]);
        /** @var User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.subscribe'), ['plan_price_id' => $planPrice->id])
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $subscription = Subscription::where('team_id', $user->personalTeam->id)->firstOrFail();

        $this->assertSame('active', $subscription->status);
        $this->assertSame($planPrice->id, $subscription->plan_price_id);
        $this->assertNull($subscription->gateway_subscription_id);
    }

    public function test_stripe_backed_subscription_is_not_replaced_by_a_free_plan(): void
    {
        $user = User::factory()->create();
        $paid = Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'status' => 'active', // الـ factory بيحط gateway_subscription_id (اشتراك Stripe)
        ]);
        $originalPlanPriceId = $paid->plan_price_id;
        $free = PlanPrice::factory()->create(['price' => 0]);
        /** @var User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.subscribe'), ['plan_price_id' => $free->id])
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('error');

        $this->assertSame($originalPlanPriceId, $paid->fresh()->plan_price_id);
        $this->assertSame(1, Subscription::count());
    }

    public function test_local_free_subscription_does_not_block_a_paid_checkout_and_keeps_trial_eligibility(): void
    {
        $user = User::factory()->create();
        $this->localFreeSubscription($user);
        $planPrice = PlanPrice::factory()->create(['price' => 10, 'trial_period_days' => 14]);

        $captured = null;

        $this->mock(StripeCheckoutGateway::class, function (MockInterface $mock) use (&$captured) {
            $mock->shouldReceive('createSubscriptionSession')
                ->once()
                ->andReturnUsing(function (array $params) use (&$captured) {
                    $captured = $params;

                    return 'https://checkout.stripe.test/session';
                });
        });

        Sanctum::actingAs($user);

        $this->postJson('/api/subscriptions/checkout', ['plan_price_id' => $planPrice->id])->assertOk();
        /** @var array $captured */
        $this->assertSame(14, $captured['subscription_data']['trial_period_days']);
    }

    public function test_paid_checkout_completion_ends_the_local_free_subscription(): void
    {
        $user = User::factory()->create();
        $free = $this->localFreeSubscription($user);
        $planPrice = PlanPrice::factory()->create(['price' => 10]);

        $this->postStripeEvent('evt_upgrade_1', 'checkout.session.completed', [
            'id' => 'cs_upgrade_1',
            'subscription' => 'sub_upgrade_1',
            'customer' => 'cus_upgrade_1',
            'metadata' => [
                'team_id' => (string) $user->personalTeam->id,
                'plan_price_id' => (string) $planPrice->id,
            ],
        ])->assertOk();

        $this->assertSame('canceled', $free->fresh()->status);

        $paid = Subscription::where('gateway_subscription_id', 'sub_upgrade_1')->firstOrFail();
        $this->assertSame('active', $paid->status);

        $team = Team::find($user->personalTeam->id);
        $this->assertTrue($team->hasActiveSubscription());
        $this->assertSame('sub_upgrade_1', $team->activeSubscription->gateway_subscription_id);
    }

    public function test_monthly_free_plan_sets_correct_billing_period(): void
    {
        $periodStart = Carbon::parse('2026-01-31 10:00:00');
        $this->travelTo($periodStart);

        $user = User::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'price' => 0,
            'billing_interval' => 'monthly',
        ]);

        $this->actingAs($user)
            ->post(route('subscriptions.subscribe'), [
                'plan_price_id' => $planPrice->id,
            ])
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $subscription = Subscription::where(
            'team_id',
            $user->personalTeam->id
        )->firstOrFail();

        $this->assertEquals(
            $periodStart,
            $subscription->current_period_start
        );

        $this->assertNull($subscription->ends_at);
    }

    public function test_yearly_free_plan_sets_correct_billing_period(): void
    {
        $periodStart = Carbon::parse('2026-11-16 10:00:00');
        $this->travelTo($periodStart);

        $user = User::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'price' => 0,
            'billing_interval' => 'yearly',
        ]);

        $this->actingAs($user)
            ->post(route('subscriptions.subscribe'), [
                'plan_price_id' => $planPrice->id,
            ])
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $subscription = Subscription::where(
            'team_id',
            $user->personalTeam->id
        )->firstOrFail();

        $this->assertEquals(
            $periodStart,
            $subscription->current_period_start
        );

        $this->assertNull($subscription->ends_at);
    }
}
