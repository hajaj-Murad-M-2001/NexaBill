<?php

namespace App\Services\Billing;

use App\Models\Subscription;

class SubscriptionCancellation
{
    public function __construct(
        private StripeSubscriptionGateway $stripe
    ) {
    }

    public function canCancel(?Subscription $subscription): bool
    {
        return $subscription !== null
            && $subscription->canceled_at === null;
    }

    public function canResume(?Subscription $subscription): bool
    {
        return $subscription !== null
            && $subscription->canceled_at !== null
            && (
                $subscription->ends_at === null
                || $subscription->ends_at->isFuture()
            );
    }

    public function schedule(
        Subscription $subscription,
        ?string $reason = null
    ): void {
        if (
            $subscription->gateway === 'stripe'
            && $subscription->gateway_subscription_id
        ) {
            $this->stripe->setCancelAtPeriodEnd(
                $subscription->gateway_subscription_id,
                true
            );
        }

        $subscription->forceFill([
            'canceled_at' => now(),
            'cancellation_reason' => $reason,
        ])->save();
    }

    public function undo(Subscription $subscription): void
    {
        if (
            $subscription->gateway === 'stripe'
            && $subscription->gateway_subscription_id
        ) {
            $this->stripe->setCancelAtPeriodEnd(
                $subscription->gateway_subscription_id,
                false
            );
        }

        $subscription->forceFill([
            'canceled_at' => null,
            'cancellation_reason' => null,
        ])->save();
    }
}