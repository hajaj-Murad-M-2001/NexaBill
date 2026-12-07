<?php

namespace App\Services\Billing;

use Stripe\StripeClient;

class StripeSubscriptionGateway
{
    private StripeClient $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    public function setCancelAtPeriodEnd(
        string $subscriptionId,
        bool $cancel
    ): void {
        $this->stripe->subscriptions->update($subscriptionId, [
            'cancel_at_period_end' => $cancel,
        ]);
    }
}
