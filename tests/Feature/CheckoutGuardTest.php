<?php

namespace Tests\Feature;

use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutGuardTest extends TestCase
{
    use RefreshDatabase;

    // مسار الـ API (auth:sanctum): POST api/subscriptions/checkout
    private string $uri = '/api/subscriptions/checkout';

    public function test_user_with_active_subscription_cannot_start_another_checkout(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->create(['team_id' => $user->personalTeam->id, 'status' => 'active']);
        $planPrice = PlanPrice::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson($this->uri, ['plan_price_id' => $planPrice->id])
            ->assertStatus(409)
            ->assertJsonStructure(['message', 'billing_portal_url']);
    }

    public function test_past_due_subscription_even_beyond_grace_cannot_start_another_checkout(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->pastDue()->create([
            'team_id' => $user->personalTeam->id,
            'past_due_since' => now()->subDays(30),
        ]);
        $planPrice = PlanPrice::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson($this->uri, ['plan_price_id' => $planPrice->id])
            ->assertStatus(409);
    }

    public function test_inactive_price_cannot_be_purchased(): void
    {
        $user = User::factory()->create();
        $planPrice = PlanPrice::factory()->create(['is_active' => false]);

        Sanctum::actingAs($user);

        $this->postJson($this->uri, ['plan_price_id' => $planPrice->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('plan_price_id');
    }

    public function test_price_not_linked_to_stripe_is_rejected(): void
    {
        $user = User::factory()->create();
        $planPrice = PlanPrice::factory()->create(['gateway_price_id' => null]);

        Sanctum::actingAs($user);

        $this->postJson($this->uri, ['plan_price_id' => $planPrice->id])
            ->assertStatus(422)
            ->assertJsonMissingValidationErrors('plan_price_id');
    }
}
