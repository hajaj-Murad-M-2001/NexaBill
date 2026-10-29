<?php

namespace App\Services;

use App\Models\Feature;
use App\Models\Team;
use App\Models\UsageRecord;
use App\Notifications\FeatureUsageWarning;
use Illuminate\Support\Facades\Cache;

/**
 * غلاف رفيع فوق Team - كل حساب فعلي (حي أو متراكم) صار مركزي بموديل Team
 * عشان ما يصير عندنا نسختين مختلفتين من نفس المنطق تنحرف عن بعض مع الوقت.
 */
class UsageService
{
    public function getCurrentUsage(Team $team, string $featureCode): int
    {
        return $team->currentUsageFor($featureCode);
    }

    /**
     * زيادة استهلاك ميزة متراكمة (is_metered فقط). الميزات الحية (زي عدد المشاريع)
     * بتتحدّث تلقائياً لأنها بتُحسب مباشرة من جدول مصدرها الحقيقي - ما في شي نزيده يدوياً.
     */
    public function recordUsage(Team $team, string $featureCode, int $quantity = 1): void
    {
        $feature = Feature::findByCode($featureCode);

        if ($feature && $feature->is_metered) {
            $subscription = $team->activeSubscription;

            if ($subscription) {
                // الصف الحالي (يلي أنشأه كوماند subscription:reset-usage مسبقاً لهاي الدورة)
                $record = UsageRecord::where('subscription_id', $subscription->id)
                    ->where('feature_id', $feature->id)
                    ->current()
                    ->first();

                if ($record) {
                    $record->increment('used_quantity', $quantity);
                } else {
                    // ما في صف للدورة الحالية بعد (نادراً، مثلاً أول استخدام فور الاشتراك) - أنشئ واحد بأفضل تقدير
                    UsageRecord::create([
                        'subscription_id' => $subscription->id,
                        'feature_id' => $feature->id,
                        'used_quantity' => $quantity,
                        'period_start' => $subscription->starts_at ?? now(),
                        'period_end' => now()->addDays(30),
                    ]);
                }
            }
        }

        $this->checkAndNotifyUsageThreshold($team, $featureCode);
    }

    /**
     * تقليل استهلاك ميزة متراكمة عند الحذف. الميزات الحية ما تحتاج هالدالة إطلاقاً
     * (حذف السجل من مصدره الحقيقي كافي، العدّ الحي بينعكس تلقائياً).
     */
    public function releaseUsage(Team $team, string $featureCode, int $quantity = 1): void
    {
        $feature = Feature::findByCode($featureCode);

        if (! $feature || ! $feature->is_metered) {
            return;
        }

        $subscription = $team->activeSubscription;

        if (! $subscription) {
            return;
        }

        $record = UsageRecord::where('subscription_id', $subscription->id)
            ->where('feature_id', $feature->id)
            ->current()
            ->first();

        if ($record && $record->used_quantity > 0) {
            $record->decrement('used_quantity', min($quantity, $record->used_quantity));
        }
    }

    /**
     * التحقق من وصول الاستهلاك إلى 80% وإرسال تنبيه لمالك الفريق، مرة وحدة بس لكل دورة.
     */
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

        // Unlimited (null) أو ما في خطة/ميزة أصلاً
        if ($remaining === null) {
            return;
        }

        $planFeature = $team->activeSubscription->plan->planFeatures()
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

        $throttleKey = "usage-warning-sent:{$subscription->id}:{$feature->id}";

        if (! Cache::add($throttleKey, true, now()->addDays(30))) {
            return; 
        }

        $owner = $team->owner;

        if ($owner) {
            $owner->notify(new FeatureUsageWarning($feature, $currentUsage, $limit, round($percentage, 1)));
        }
    }

    /**
     * تصفير الاستهلاك للميزات المتراكمة (is_metered) للفريق فور تجديد أو إنشاء اشتراك جديد.
     */
    public function resetUsage(Team $team): void
    {
        $subscription = $team->activeSubscription;

        if (! $subscription) {
            return;
        }

        // إنشاء أو تحديث سجلات الاستهلاك للدورة الجديدة ببدء كمية 0
        $meteredFeatures = Feature::where('is_metered', true)->get();

        foreach ($meteredFeatures as $feature) {
            UsageRecord::updateOrCreate(
                [
                    'subscription_id' => $subscription->id,
                    'feature_id'      => $feature->id,
                    'period_start'    => $subscription->starts_at ?? now(),
                ],
                [
                    'used_quantity'   => 0,
                    'period_end'      => $subscription->ends_at ?? now()->addDays(30),
                ]
            );
        }
    }
}