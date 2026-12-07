<?php

namespace Database\Factories;

use App\Models\ManualPaymentRequest;
use App\Models\PlanPrice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ManualPaymentRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'requested_by' => User::factory(),
            'plan_price_id' => PlanPrice::factory(),
            'invoice_id' => null,
            'subscription_id' => null,
            'reviewed_by' => null,
            'amount' => 10.00,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
            'gateway' => 'paypal',
            'status' => ManualPaymentRequest::STATUS_PENDING,
            'reviewed_at' => null,
            'admin_note' => null,
        ];
    }
}
