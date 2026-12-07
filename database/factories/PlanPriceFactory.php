<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanPrice>
 */
class PlanPriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'price' => 10.00,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
            'trial_period_days' => 0,
            'gateway_price_id' => 'price_'.fake()->unique()->bothify('????########'),
            'gateway' => 'stripe',
            'is_active' => true,
        ];
    }

    public function yearly(): static
    {
        return $this->state(fn () => [
            'billing_interval' => 'yearly',
            'price' => 100.00,
        ]);
    }
}
