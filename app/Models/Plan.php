<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_featured',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * يسمح بـ Route Model Binding عبر الـ slug مباشرة بدل الـ id
     * مثال: Route::get('/plans/{plan:slug}', ...)
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

   
   public function features(): BelongsToMany
{
    return $this->belongsToMany(Feature::class, 'plan_features')
                ->using(PlanFeature::class)
                ->withPivot(['limit_value', 'bool_value', 'is_enabled'])
                ->withTimestamps();
}

    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

   
    public function subscriptions(): HasManyThrough
    {
        return $this->hasManyThrough(Subscription::class, PlanPrice::class);
    }

   
    public function priceFor(string $currency, string $billingInterval): ?PlanPrice
    {
        return $this->prices()
            ->where('currency', $currency)
            ->where('billing_interval', $billingInterval)
            ->where('is_active', true)
            ->first();
    }

    
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}