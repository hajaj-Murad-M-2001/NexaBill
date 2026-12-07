<?php

namespace App\Services;

use App\Models\Feature;
use App\Models\Team;
use App\Models\UsageRecord;
use App\Notifications\FeatureUsageWarning;
use Illuminate\Support\Facades\Cache;

class UsageService
{
    public function getCurrentUsage(Team $team, string $featureCode): int
    {
        return $team->currentUsageFor($featureCode);
    }

    public function recordUsage(Team $team, string $featureCode, int $quantity = 1): void
    {
        if ($quantity <= 0) {
            return;
        }
        $feature = Feature::findByCode($featureCode);

        if (! $feature || ! $feature->is_metered) {
            return;
        }

        $subscription = $team->activeSubscription;

        if (! $subscription) {
            return;
        }

        if ($subscription->status === 'past_due') {
            $periodStart = $subscription->past_due_since;
            $periodEnd = $periodStart
                ? $periodStart->copy()->addDays(
                    (int) config('billing.grace_days', 7)
                )
                : null;

            $periodType = UsageRecord::TYPE_GRACE;

            if (
                ! $periodStart ||
                ! $periodEnd ||
                $periodEnd->lessThanOrEqualTo(now())
            ) {
                return;
            }
        } else {
            $periodStart = $subscription->current_period_start
                ?? $subscription->starts_at;

            $periodEnd = $subscription->ends_at;

            if (
                $subscription->status === 'trialing' &&
                $subscription->trial_ends_at
            ) {
                $periodEnd = $subscription->trial_ends_at;
            }

            $periodType = UsageRecord::TYPE_BILLING;

            if (
                ! $periodStart ||
                ! $periodEnd ||
                $periodEnd->lessThanOrEqualTo(now())
            ) {
                return;
            }
        }

        UsageRecord::incrementUsage(
            $subscription,
            $feature,
            $periodStart,
            $periodEnd,
            $quantity,
            $periodType
        );
        if ($periodType === UsageRecord::TYPE_BILLING) {
            $this->checkAndNotifyUsageThreshold($team, $featureCode);
        }
    }

    public function releaseUsage(Team $team, string $featureCode, int $quantity = 1): void
    {
        if ($quantity <= 0) {
            return;
        }

        $feature = Feature::findByCode($featureCode);

        if (! $feature || ! $feature->is_metered) {
            return;
        }

        $subscription = $team->activeSubscription;

        if (! $subscription || ! $subscription->isWithinAccessPeriod()) {
            return;
        }

        $periodType = $subscription->status === 'past_due'
            ? UsageRecord::TYPE_GRACE
            : UsageRecord::TYPE_BILLING;

        $periodStart = $periodType === UsageRecord::TYPE_GRACE
            ? $subscription->past_due_since
            : ($subscription->current_period_start ?? $subscription->starts_at);

        if (! $periodStart) {
            return;
        }

        $record = UsageRecord::where('subscription_id', $subscription->id)
            ->where('feature_id', $feature->id)
            ->where('period_type', $periodType)
            ->where('period_start', $periodStart)
            ->current()
            ->first();

        if ($record && $record->used_quantity > 0) {
            $record->decrement(
                'used_quantity',
                min($quantity, $record->used_quantity)
            );
        }
    }

    public function checkAndNotifyUsageThreshold(Team $team, string $featureCode): void
    {
        $subscription = $team->activeSubscription;

        if (! $subscription) {
            return;
        }

        $feature = Feature::findByCode($featureCode);

        if (! $feature || $feature->is_boolean) {
            return;
        }

        $remaining = $team->remainingFor($featureCode);

        if ($remaining === null) {
            return;
        }

        $plan = $subscription->plan;

        if (! $plan) {
            return;
        }

        $planFeature = $plan->planFeatures()
            ->where('feature_id', $feature->id)
            ->first();

        if (! $planFeature || $planFeature->limit_value === null || $planFeature->limit_value <= 0) {
            return;
        }

        $limit = $planFeature->limit_value;
        $currentUsage = $limit - $remaining;
        $percentage = ($currentUsage / $limit) * 100;

        if ($percentage < 80 || $percentage >= 100) {
            return;
        }

        $periodStart = $subscription->current_period_start
    ?? $subscription->starts_at;

        $throttleKey = "usage-warning-sent:{$subscription->id}:{$feature->id}:"
            .($periodStart?->timestamp ?? 'unknown');

        if (! Cache::add($throttleKey, true, now()->addDays(30))) {
            return;
        }

        $owner = $team->owner;

        if ($owner) {
            $owner->notify(new FeatureUsageWarning($feature, $currentUsage, $limit, round($percentage, 1)));
        }
    }
}
