<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

class UsageRecord extends Model
{
    use HasFactory;

    public const TYPE_BILLING = 'billing';

    public const TYPE_GRACE = 'grace';

    protected $fillable = [
        'subscription_id',
        'feature_id',
        'used_quantity',
        'period_start',
        'period_end',
        'period_type',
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

    public function scopeCurrent(Builder $query): Builder
    {
        return $query
            ->where('period_start', '<=', now())
            ->where('period_end', '>', now());
    }

    public function scopeBilling(Builder $query): Builder
    {
        return $query->where('period_type', self::TYPE_BILLING);
    }

    public function scopeGrace(Builder $query): Builder
    {
        return $query->where('period_type', self::TYPE_GRACE);
    }

    public static function incrementUsage(
        Subscription $subscription,
        Feature $feature,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        int $amount = 1,
        string $periodType = self::TYPE_BILLING
    ): self {
        static::validatePeriod($periodStart, $periodEnd, $amount, $periodType);

        $record = static::firstOrCreateForPeriod(
            $subscription,
            $feature,
            $periodStart,
            $periodEnd,
            $periodType
        );

        $record->increment('used_quantity', $amount);

        return $record->fresh();
    }

    public static function incrementUsageWithinLimit(
        Subscription $subscription,
        Feature $feature,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        int $amount = 1,
        ?int $limit = null,
        string $periodType = self::TYPE_BILLING
    ): ?self {
        static::validatePeriod($periodStart, $periodEnd, $amount, $periodType);

        if ($limit !== null && $limit < 0) {
            throw new InvalidArgumentException('Usage limit cannot be negative.');
        }

        $record = static::firstOrCreateForPeriod(
            $subscription,
            $feature,
            $periodStart,
            $periodEnd,
            $periodType
        );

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
        CarbonInterface $periodEnd,
        string $periodType
    ): self {
        $attributes = [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'period_start' => $periodStart,
            'period_type' => $periodType,
        ];

        try {
            return static::firstOrCreate($attributes, [
                'period_end' => $periodEnd,
                'used_quantity' => 0,
            ]);
        } catch (QueryException $e) {
            $record = static::where($attributes)->first();

            if ($record) {
                return $record;
            }

            throw $e;
        }
    }

    protected static function validatePeriod(
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        int $amount,
        string $periodType
    ): void {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Usage amount must be greater than zero.');
        }

        if ($periodEnd->lessThanOrEqualTo($periodStart)) {
            throw new InvalidArgumentException('Usage period end must be after its start.');
        }

        if (! in_array($periodType, [
            self::TYPE_BILLING,
            self::TYPE_GRACE,
        ], true)) {
            throw new InvalidArgumentException('Invalid usage period type.');
        }
    }

    public function percentageUsed(?int $limit): ?float
    {
        if ($limit === null) {
            return null;
        }

        if ($limit <= 0) {
            return 100.0;
        }

        return min(100, round(($this->used_quantity / $limit) * 100, 1));
    }
}
