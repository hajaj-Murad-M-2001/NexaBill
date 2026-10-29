<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Carbon\CarbonInterface;

class UsageRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_id',
        'feature_id',
        'used_quantity',
        'period_start',
        'period_end',
    ];

    protected $casts = [
        'used_quantity' => 'integer',
        'period_start' => 'datetime',
        'period_end' => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    /**
     * الصف يلي بيغطي اللحظة الحالية (الدورة الجارية) لهاي الميزة ولهاي الاشتراك
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('period_start', '<=', now())
                      ->where('period_end', '>=', now());
    }

    /**
     * يزيد الاستهلاك لدورة محددة بشكل آمن حتى مع طلبات متزامنة (زي API calls كثيرة بنفس اللحظة).
     * period_start/period_end بتيجي من منطق الاشتراك (بداية/نهاية الدورة الحالية)، مش محسوبة هون
     * عشان ما يصير ربط صارم بشكل حساب الدورة بالـ Subscription.
     *
     * تنبيه: هاي الدالة ما بتفحص الحد. للميزات المحدودة استخدم incrementUsageWithinLimit.
     */
    public static function incrementUsage(
        Subscription $subscription,
        Feature $feature,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        int $amount = 1
    ): self {
        $record = static::firstOrCreateForPeriod($subscription, $feature, $periodStart, $periodEnd);

        $record->increment('used_quantity', $amount);

        return $record->fresh();
    }

    /**
     * يزيد الاستهلاك فقط لو ما بيتجاوز الحد، بجملة UPDATE وحدة ذرية:
     *   UPDATE usage_records SET used_quantity = used_quantity + ? WHERE id = ? AND used_quantity <= ? - ?
     * فطلبين متزامنين ما بيقدروا يتخطوا الحد مع بعض (خلاف: فحص canUse() ثم increment).
     *
     * بيرجّع الصف المحدَّث، أو null لو الزيادة كانت رح تتجاوز الحد ($limit = null يعني غير محدود).
     * استدعيها داخل نفس DB::transaction للعملية اللي بتستهلك الميزة، عشان لو العملية فشلت
     * الـ rollback يرجّع العدّاد.
     */
    public static function incrementUsageWithinLimit(
        Subscription $subscription,
        Feature $feature,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        int $amount = 1,
        ?int $limit = null
    ): ?self {
        $record = static::firstOrCreateForPeriod($subscription, $feature, $periodStart, $periodEnd);

        $query = static::whereKey($record->id);

        if ($limit !== null) {
            $query->where('used_quantity', '<=', $limit - $amount);
        }

        $affected = $query->increment('used_quantity', $amount);

        return $affected === 1 ? $record->fresh() : null;
    }

    protected static function firstOrCreateForPeriod(
        Subscription $subscription,
        Feature $feature,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd
    ): self {
        $attributes = [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'period_start' => $periodStart,
        ];

        try {
            return static::firstOrCreate($attributes, [
                'period_end' => $periodEnd,
                'used_quantity' => 0,
            ]);
        } catch (QueryException $e) {
            // تصادم نادر: طلبان وصلوا بنفس اللحظة وحاولوا ينشئوا نفس الصف معاً
            // (unique constraint على subscription_id+feature_id+period_start) - نعيد الجلب بدل ما نفشل
            return static::where($attributes)->firstOrFail();
        }
    }

    public function percentageUsed(?int $limit): ?float
    {
        if ($limit === null) {
            return null;
        }

        if ($limit === 0) {
            return 100.0;
        }

        return min(100, round(($this->used_quantity / $limit) * 100, 1));
    }
}