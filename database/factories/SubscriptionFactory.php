<?php

namespace Database\Factories;

use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'plan_price_id' => PlanPrice::factory(),
            'status' => 'active',
            'quantity' => 1,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
            'trial_ends_at' => null,
            'canceled_at' => null,
            'gateway' => 'stripe',
            'gateway_subscription_id' => 'sub_'.fake()->unique()->bothify('????########'),
            'gateway_customer_id' => 'cus_'.fake()->unique()->bothify('????########'),
        ];
    }

    public function pastDue(): static
    {
        return $this->state(fn () => ['status' => 'past_due']);
    }
}