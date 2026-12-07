<?php

namespace Tests\Feature;

use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\StripeCheckoutGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Stripe\Exception\ApiConnectionException;
use Tests\TestCase;

class CheckoutTrialTest extends TestCase
{
    use RefreshDatabase;

    private string $uri = '/api/subscriptions/checkout';

    /** يستبدل الـ gateway بمحاكي ويخزّن الباراميترز اللي انبعتت لـ Stripe */
    private function captureGateway(?array &$captured): void
    {
        $this->mock(StripeCheckoutGateway::class, function (MockInterface $mock) use (&$captured) {
            $mock->shouldReceive('createSubscriptionSession')
                ->once()
                ->andReturnUsing(function (array $params) use (&$captured) {
                    $captured = $params;

                    return 'https://checkout.stripe.test/session';
                });
        });
    }

    public function test_first_subscription_with_a_trial_plan_sends_trial_days_to_stripe(): void
    {
        $user = User::factory()->create();
        $planPrice = PlanPrice::factory()->create(['trial_period_days' => 14]);

        $captured = null;
        $this->captureGateway($captured);

        Sanctum::actingAs($user);

        $this->postJson($this->uri, ['plan_price_id' => $planPrice->id])
            ->assertOk()
            ->assertJson(['status' => 'success', 'checkout_url' => 'https://checkout.stripe.test/session']);

        $this->assertSame(14, $captured['subscription_data']['trial_period_days'] ?? null);
        $this->assertSame(14, $captured['metadata']['trial_days'] ?? null);
        $this->assertSame($user->email, $captured['customer_email'] ?? null);
    }

    public function test_plan_without_trial_sends_no_trial_parameters(): void
    {
        $user = User::factory()->create();
        $planPrice = PlanPrice::factory()->create(['trial_period_days' => 0]);

        $captured = null;
        $this->captureGateway($captured);

        Sanctum::actingAs($user);

        $this->postJson($this->uri, ['plan_price_id' => $planPrice->id])->assertOk();
        /** @var array $captured */
        $this->assertArrayNotHasKey('subscription_data', $captured);
        $this->assertArrayNotHasKey('trial_days', $captured['metadata'] ?? null);
    }

    public function test_returning_team_gets_no_trial_and_reuses_its_stripe_customer(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'status' => 'canceled',
            'gateway' => 'stripe',
            'gateway_customer_id' => 'cus_previous',
        ]);

        $planPrice = PlanPrice::factory()->create(['trial_period_days' => 14]);

        $captured = null;
        $this->captureGateway($captured);

        Sanctum::actingAs($user);

        $this->postJson($this->uri, ['plan_price_id' => $planPrice->id])->assertOk();
        /** @var array $captured */
        $this->assertArrayNotHasKey('subscription_data', $captured); // ما بتتكرر التجربة
        $this->assertSame('cus_previous', $captured['customer'] ?? null);
        $this->assertArrayNotHasKey('customer_email', $captured);
    }

    public function test_new_team_gets_trial_even_if_user_had_a_stripe_subscription_in_another_team(): void
    {
        $user = User::factory()->create();

        $otherTeam = User::factory()->create()->personalTeam;

        $otherTeam->users()->attach($user->id, [
            'role' => 'member',
        ]);

        Subscription::factory()->create([
            'team_id' => $otherTeam->id,
            'status' => 'canceled',
            'gateway' => 'stripe',
            'gateway_subscription_id' => 'sub_previous',
        ]);

        $user->setCurrentTeam($user->personalTeam);

        $planPrice = PlanPrice::factory()->create([
            'trial_period_days' => 14,
        ]);

        $captured = null;
        $this->captureGateway($captured);

        Sanctum::actingAs($user);

        $this->postJson($this->uri, [
            'plan_price_id' => $planPrice->id,
        ])->assertOk();

        $this->assertSame(
            14,
            $captured['subscription_data']['trial_period_days'] ?? null
        );
    }

    public function test_stripe_failure_returns_502(): void
    {
        $user = User::factory()->create();
        $planPrice = PlanPrice::factory()->create();

        $this->mock(StripeCheckoutGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('createSubscriptionSession')->once()->andThrow(new ApiConnectionException('boom'));
        });

        Sanctum::actingAs($user);

        $this->postJson($this->uri, ['plan_price_id' => $planPrice->id])->assertStatus(502);
    }
}
