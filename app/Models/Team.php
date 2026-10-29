<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Team extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'personal_team',
        'logo_path',
        'trial_ends_at',
    ];

    protected $casts = [
        'personal_team' => 'boolean',
        'trial_ends_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_users')
                     ->using(TeamUser::class)
                     ->withPivot('role')
                     ->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * عدد أيام السماح بعد فشل الدفع (past_due) قبل ما يُقفل الوصول.
     * غيّره من config/billing.php => 'grace_days' (الافتراضي 7).
     * الأفضل يكون أقل من أو يساوي نافذة إعادة المحاولة (Smart Retries) المضبوطة بـ Stripe.
     */
    protected function graceDays(): int
    {
        return (int) config('billing.grace_days', 7);
    }

    public function activeSubscription(): HasOne
    {
        $graceStartsAfter = now()->subDays($this->graceDays());

        return $this->hasOne(Subscription::class)
                    ->where(function (Builder $query) use ($graceStartsAfter) {
                        $query->whereIn('status', ['active', 'trialing'])
                              ->orWhere(function (Builder $subQuery) use ($graceStartsAfter) {
                                  $subQuery->where('status', 'past_due')
                                           ->whereNotNull('past_due_since')
                                           ->where('past_due_since', '>', $graceStartsAfter);
                              });
                    })
                    ->latestOfMany();
    }

    public function hasActiveSubscription(): bool
    {
        return $this->activeSubscription !== null;
    }

    public function isInGracePeriod(): bool
    {
        return $this->activeSubscription?->status === 'past_due';
    }

    /**
     * متى بتنتهي فترة السماح؟ null لو مش بفترة سماح.
     */
    public function graceEndsAt(): ?CarbonInterface
    {
        $subscription = $this->activeSubscription;

        if ($subscription?->status !== 'past_due' || ! $subscription->past_due_since) {
            return null;
        }

        return $subscription->past_due_since->copy()->addDays($this->graceDays());
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    public function hasMember(User $user): bool
    {
        return $this->users()->where('user_id', $user->id)->exists();
    }

    public function addMember(User $user, string $role = 'member'): void
    {
        $this->users()->attach($user->id, ['role' => $role]);
    }

    public function removeMember(User $user): void
    {
        $this->users()->detach($user->id);
    }

    protected function resolvePlanFeature(string $featureCode): ?PlanFeature
    {
        $subscription = $this->activeSubscription;

        if (! $subscription || ! $subscription->plan) {
            return null;
        }

        $feature = Feature::findByCode($featureCode);

        if (! $feature) {
            return null;
        }

        return $subscription->plan->planFeatures()
            ->where('feature_id', $feature->id)
            ->first();
    }

    /**
     * استهلاك مباشر لميزات غير متراكمة، محسوب من مصدرها الحقيقي بالتطبيق.
     * أضف حالة جديدة هون لكل ميزة is_metered=false تضيفها لاحقاً.
     */
    protected function liveUsageFor(string $featureCode): ?int
    {
        return match ($featureCode) {
            'projects_limit' => $this->projects()->count(),
            default => null,
        };
    }

    /**
     * نقطة الدخول الموحدة لمعرفة "كم استهلك الفريق فعلياً" لميزة رقمية معينة -
     * بتفرّق تلقائياً بين الحساب الحي والمتراكم، ومصدر وحيد للحقيقة يستخدمه كل الكود.
     */
    public function currentUsageFor(string $featureCode): int
    {
        $feature = Feature::findByCode($featureCode);

        if (! $feature) {
            return 0;
        }

        if (! $feature->is_metered) {
            return $this->liveUsageFor($featureCode) ?? 0;
        }

        $subscription = $this->activeSubscription;

        if (! $subscription) {
            return 0;
        }

        return UsageRecord::where('subscription_id', $subscription->id)
            ->where('feature_id', $feature->id)
            ->current()
            ->value('used_quantity') ?? 0;
    }

    public function hasFeatureEnabled(string $featureCode): bool
    {
        $planFeature = $this->resolvePlanFeature($featureCode);

        if (! $planFeature || ! $planFeature->is_enabled) {
            return false;
        }

        return (bool) $planFeature->bool_value;
    }

    /**
     * كم متبقي من حد ميزة رقمية معينة للفريق. null = غير محدود. 0 = وصل الحد أو ما عنده اشتراك.
     */
    public function remainingFor(string $featureCode): ?int
    {
        $planFeature = $this->resolvePlanFeature($featureCode);

        if (! $planFeature || ! $planFeature->is_enabled) {
            return 0;
        }

        if ($planFeature->limit_value === null) {
            return null; // Unlimited
        }

        return max(0, $planFeature->limit_value - $this->currentUsageFor($featureCode));
    }

    public function featuresUsageSummary(): Collection
    {
        $subscription = $this->activeSubscription;

        if (! $subscription || ! $subscription->plan) {
            return collect();
        }

        return $subscription->plan->planFeatures()
            ->with('feature')
            ->get()
            ->filter(fn (PlanFeature $planFeature) => $planFeature->is_enabled)
            ->map(function (PlanFeature $planFeature) {
                $feature = $planFeature->feature;

                if ($feature->is_boolean) {
                    return [
                        'feature' => $feature,
                        'is_boolean' => true,
                        'enabled' => (bool) $planFeature->bool_value,
                    ];
                }

                $limit = $planFeature->limit_value;
                $used = $this->currentUsageFor($feature->code);
                $remaining = $limit === null ? null : max(0, $limit - $used);

                return [
                    'feature' => $feature,
                    'is_boolean' => false,
                    'used' => $used,
                    'limit' => $limit,
                    'remaining' => $remaining,
                    'percentage' => $limit ? min(100, round(($used / $limit) * 100)) : null,
                ];
            });
    }

    public function canUse(string $featureCode, int $amount = 1): bool
    {
        $feature = Feature::findByCode($featureCode);

        if (! $feature) {
            return false;
        }

        if ($feature->is_boolean) {
            return $this->hasFeatureEnabled($featureCode);
        }

        $remaining = $this->remainingFor($featureCode);

        return $remaining === null || $remaining >= $amount;
    }

    public function scopePersonal(Builder $query): Builder
    {
        return $query->where('personal_team', true);
    }

    public function scopeOrganizations(Builder $query): Builder
    {
        return $query->where('personal_team', false);
    }
}