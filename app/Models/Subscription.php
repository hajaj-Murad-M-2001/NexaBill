<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    use HasFactory, SoftDeletes;

    // cancellation_reason غير موجود هون عمداً - بينضبط بس عبر cancel()، مش مباشرة
    protected $fillable = [
        'team_id',
        'plan_price_id',
        'status',
        'quantity',
        'starts_at',
        'ends_at',
        'trial_ends_at',
        'canceled_at',
        'gateway',
        'gateway_customer_id',
        'past_due_since',
        'gateway_subscription_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'canceled_at' => 'datetime',
         'past_due_since' => 'datetime',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function planPrice(): BelongsTo
    {
        return $this->belongsTo(PlanPrice::class);
    }

    public function plan(): HasOneThrough
    {
        return $this->hasOneThrough(
            Plan::class,
            PlanPrice::class,
            'id',
            'id',
            'plan_price_id',
            'plan_id'
        );
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function usageRecords(): HasMany
    {
        return $this->hasMany(UsageRecord::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trialing'], true);
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    public function isCanceled(): bool
    {
        return $this->canceled_at !== null;
    }

    /**
     * انلغى بس لسا الوصول متاح لين نهاية الدورة المدفوعة (سلوك شائع بمعظم SaaS)
     */
    public function onGracePeriod(): bool
    {
        return $this->isCanceled()
            && $this->ends_at !== null
            && $this->ends_at->isFuture();
    }

    /**
     * إلغاء الاشتراك - الوصول يضل شغال لين ends_at (ما يوقف فوراً)
     */
    public function cancel(?string $reason = null): void
    {
        $this->forceFill([
            'status' => 'canceled',
            'canceled_at' => now(),
            'cancellation_reason' => $reason,
        ])->save();
    }

    /**
     * استئناف اشتراك ملغي قبل انتهاء الدورة الحالية
     */
    public function resume(): void
    {
        $this->forceFill([
            'status' => $this->isOnTrial() ? 'trialing' : 'active',
            'canceled_at' => null,
            'cancellation_reason' => null,
        ])->save();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'trialing' => 'تجريبي',
            'active' => 'نشط',
            'past_due' => 'متأخر بالدفع',
            'paused' => 'موقوف',
            'canceled' => $this->onGracePeriod() ? 'ملغى (لسا فعّال)' : 'ملغى',
            'expired' => 'منتهي',
            'incomplete' => 'غير مكتمل',
            default => $this->status,
        };
    }

    public function statusColorClasses(): string
    {
        return match (true) {
            in_array($this->status, ['active', 'trialing'], true) => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
            $this->status === 'canceled' && $this->onGracePeriod() => 'bg-amber-50 text-amber-700 border-amber-200/60',
            default => 'bg-rose-50 text-rose-700 border-rose-200/60',
        };
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['active', 'trialing']);
    }

    public function scopeEndingWithin(Builder $query, int $days): Builder
    {
        return $query->whereBetween('ends_at', [now(), now()->addDays($days)]);
    }

    
}