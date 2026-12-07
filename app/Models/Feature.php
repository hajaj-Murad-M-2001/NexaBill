<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feature extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'unit',
        'is_metered',
        'is_boolean',
        'sort_order',
    ];

    protected $casts = [
        'is_metered' => 'boolean',
        'is_boolean' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * يسمح بـ Route Model Binding عبر الـ code مباشرة، مثلاً بلوحة تحكم الأدمن
     * Route::get('/admin/features/{feature:code}', ...)
     */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * كل صفوف الربط بالخطط - كل صف بيحمل القيمة (limit_value/bool_value) لخطة معينة
     */
    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    /**
     * سجلات الاستهلاك الفعلي لهاي الميزة عبر كل الاشتراكات (للميزات المتراكمة is_metered)
     */
    public function usageRecords(): HasMany
    {
        return $this->hasMany(UsageRecord::class);
    }

    /**
     * اختصار بدل ما تكتب Feature::where('code', ...)->first() بكل مكان بالكود
     */
    public static function findByCode(string $code): ?self
    {
        return static::where('code', $code)->first();
    }

    public function scopeMetered(Builder $query): Builder
    {
        return $query->where('is_metered', true);
    }

    public function scopeBooleanType(Builder $query): Builder
    {
        return $query->where('is_boolean', true);
    }
}
