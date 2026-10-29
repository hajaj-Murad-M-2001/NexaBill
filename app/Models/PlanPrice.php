<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'plan_id',
        'price',
        'currency',
        'billing_interval',
        'trial_period_days',
        'gateway_price_id',
        'gateway',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'trial_period_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isMonthly(): bool
    {
        return $this->billing_interval === 'monthly';
    }

    public function isYearly(): bool
    {
        return $this->billing_interval === 'yearly';
    }

    /**
     * نسبة الخصم مقارنة بسعر الخطة الشهرية لنفس العملة - لعرضها بصفحة الـ Pricing
     * عند التبديل Monthly/Yearly ("وفّر 20%"). null لو مافي سعر شهري مقابل للمقارنة.
     */
    public function yearlyDiscountPercentage(): ?float
    {
        if (! $this->isYearly()) {
            return null;
        }

        $monthly = static::query()
            ->where('plan_id', $this->plan_id)
            ->where('currency', $this->currency)
            ->where('billing_interval', 'monthly')
            ->where('is_active', true)
            ->first();

        if (! $monthly || $monthly->price <= 0) {
            return null;
        }

        $equivalentYearly = $monthly->price * 12;

        return round((1 - ($this->price / $equivalentYearly)) * 100, 1);
    }

    /**
     * السعر الشهري المكافئ - لعرض "$X/شهرياً" حتى للخطط السنوية (يسهّل المقارنة)
     */
    public function monthlyEquivalent(): float
    {
        return $this->isYearly()
            ? round($this->price / 12, 2)
            : (float) $this->price;
    }

    /**
     * تنسيق بسيط للسعر مع رمز العملة. لو محتاج تنسيق دقيق حسب لغة/دولة الزائر
     * استخدم NumberFormatter من ext-intl بدل هذا.
     */
    public function formattedPrice(): string
    {
        return number_format((float) $this->price, 2) . ' ' . $this->currency;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCurrency(Builder $query, string $currency): Builder
    {
        return $query->where('currency', $currency);
    }

    public function scopeInterval(Builder $query, string $billingInterval): Builder
    {
        return $query->where('billing_interval', $billingInterval);
    }
}