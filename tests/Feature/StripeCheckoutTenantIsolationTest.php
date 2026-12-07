<?php

namespace Tests\Feature;

use App\Models\PlanPrice;
use App\Models\User;
use App\Services\Billing\StripeCheckoutGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\TestCase;

class StripeCheckoutTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_uses_the_authenticated_users_current_team_only(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $teamA = $userA->personalTeam;
        $teamB = $userB->personalTeam;

        $planPrice = PlanPrice::factory()->create([
            'price' => 10,
            'gateway_price_id' => 'price_test_123',
        ]);

        $captured = null;

        $this->mock(StripeCheckoutGateway::class, function (MockInterface $mock) use (&$captured) {
            $mock->shouldReceive('createSubscriptionSession')
                ->once()
                ->andReturnUsing(function (array $params) use (&$captured) {
                    $captured = $params;

                    return 'https://checkout.stripe.test/session';
                });
        });

        Sanctum::actingAs($userA);

        $response = $this->postJson('/api/subscriptions/checkout', [
            'plan_price_id' => $planPrice->id,
            'team_id' => $teamB->id,
        ]);

        $response->assertOk();

        $this->assertSame(
            $teamA->id,
            (int) $captured['client_reference_id']
        );

        $this->assertSame(
            $teamA->id,
            (int) $captured['metadata']['team_id']
        );

        $this->assertNotSame(
            $teamB->id,
            (int) $captured['metadata']['team_id']
        );
    }

    public function test_admin_in_one_team_cannot_checkout_for_another_team_as_member(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();

        $teamA = $ownerA->personalTeam;
        $teamB = $ownerB->personalTeam;

        $admin = User::factory()->create();

        $teamA->users()->attach($admin->id, [
            'role' => 'admin',
        ]);

        $teamB->users()->attach($admin->id, [
            'role' => 'member',
        ]);

        $admin->setCurrentTeam($teamB);

        $planPrice = PlanPrice::factory()->create([
            'price' => 10,
            'gateway_price_id' => 'price_test_123',
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/subscriptions/checkout', [
            'plan_price_id' => $planPrice->id,
        ])->assertForbidden();
    }
}
