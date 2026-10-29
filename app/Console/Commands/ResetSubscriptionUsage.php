<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\UsageRecord;
use Illuminate\Console\Command;

class ResetSubscriptionUsage extends Command
{
    /**
     * اسم الأمر في Artisan
     */
    protected $signature = 'subscription:reset-usage';

    /**
     * وصف الأمر
     */
    protected $description = 'إنشاء صف استهلاك جديد لكل ميزة متراكمة (is_metered) عند انتهاء الدورة الحالية، دون المساس بالسجلات التاريخية';

    public function handle(): int
    {
        $subscriptions = Subscription::active()
            ->with(['planPrice.plan.planFeatures.feature'])
            ->get();

        $createdCount = 0;

        foreach ($subscriptions as $subscription) {
            $intervalDays = match ($subscription->planPrice->billing_interval) {
                'yearly' => 365,
                'quarterly' => 90,
                'weekly' => 7,
                default => 30, // monthly وأي قيمة غير معروفة
            };

            // بس الميزات المتراكمة - الميزات المعدودة مباشرة (زي عدد المشاريع) ما إلها داعي بهالجدول أصلاً
            $meteredPlanFeatures = $subscription->planPrice->plan->planFeatures
                ->filter(fn ($planFeature) => $planFeature->feature->is_metered && $planFeature->is_enabled);

            foreach ($meteredPlanFeatures as $planFeature) {
                $lastRecord = UsageRecord::where('subscription_id', $subscription->id)
                    ->where('feature_id', $planFeature->feature_id)
                    ->orderByDesc('period_end')
                    ->first();

                $hasValidLastRecord = $lastRecord && $lastRecord->period_end !== null;

                // لسا الدورة الحالية سارية - ما في داعي لصف جديد
                if ($hasValidLastRecord && $lastRecord->period_end->isFuture()) {
                    continue;
                }

                // ابدأ من starts_at، وإلا كمّل من نهاية آخر دورة صالحة
                $periodStart = $hasValidLastRecord
                    ? $lastRecord->period_end
                    : ($subscription->starts_at ?? now());

                // صف جديد بالكامل - الصف القديم يضل موجود كسجل تاريخي، ما بينلمس
                UsageRecord::create([
                    'subscription_id' => $subscription->id,
                    'feature_id' => $planFeature->feature_id,
                    'used_quantity' => 0,
                    'period_start' => $periodStart,
                    'period_end' => $periodStart->copy()->addDays($intervalDays),
                ]);

                $createdCount++;
            }
        }

        $this->info("تم إنشاء {$createdCount} صف استهلاك جديد للدورات المنتهية.");

        return Command::SUCCESS;
    }
}