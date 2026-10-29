<?php

namespace App\Services;

use App\Models\Feature;
use App\Models\PlanFeature;
use App\Models\Team;
use App\Models\UsageRecord;

class SubscriptionFeatureService
{
    public function canUse(Team $team, string $featureCode, int $quantity = 1): bool
    {
        $planFeature = $this->getPlanFeature($team, $featureCode);

        if (! $planFeature || ! $planFeature->is_enabled) {
            return false;
        }

        if ($planFeature->feature->is_boolean) {
            return (bool) $planFeature->bool_value;
        }

        if ($planFeature->isUnlimited()) {
            return true;
        }

        $currentUsage = $this->getCurrentUsage($team, $featureCode);

        return ($currentUsage + $quantity) <= $planFeature->limit_value;
    }

    public function consume(Team $team, string $featureCode, int $quantity = 1): bool
    {
        if (! $this->canUse($team, $featureCode, $quantity)) {
            return false;
        }

        $subscription = $team->activeSubscription;
        $feature = Feature::where('code', $featureCode)->first();

        if (! $subscription || ! $feature) {
            return false;
        }

        $usage = UsageRecord::firstOrCreate(
            [
                'subscription_id' => $subscription->id,
                'feature_id' => $feature->id,
            ],
            [
                'used_quantity' => 0,
            ]
        );

        $usage->increment('used_quantity', $quantity);

        return true;
    }

    public function getCurrentUsage(Team $team, string $featureCode): int
    {
        $subscription = $team->activeSubscription;
        $feature = Feature::where('code', $featureCode)->first();

        if (! $subscription || ! $feature) {
            return 0;
        }

        return (int) (UsageRecord::where('subscription_id', $subscription->id)
            ->where('feature_id', $feature->id)
            ->value('used_quantity') ?? 0);
    }

    protected function getPlanFeature(Team $team, string $featureCode): ?PlanFeature
    {
        $subscription = $team->activeSubscription;

        if (! $subscription || ! $subscription->plan) {
            return null;
        }

        $feature = $subscription->plan->features
            ->where('code', $featureCode)
            ->first();

        return $feature ? $feature->pivot : null;
    }
}