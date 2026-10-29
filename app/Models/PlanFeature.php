<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot; // <-- استبدل Model بـ Pivot

class PlanFeature extends Pivot
{
    use HasFactory;

    // اسم الجدول صراحةً (مستحسن للـ Pivot)
    protected $table = 'plan_features';

    protected $fillable = [
        'plan_id',
        'feature_id',
        'limit_value',
        'bool_value',
        'is_enabled',
    ];

    protected $casts = [
        'limit_value' => 'integer',
        'bool_value' => 'boolean',
        'is_enabled' => 'boolean',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    /**
     * null = Unlimited (بس للميزات الرقمية غير الـ boolean)
     */
    public function isUnlimited(): bool
    {
        return ! $this->feature->is_boolean && $this->limit_value === null;
    }

    /**
     * القيمة الفعلية للميزة بغض النظر عن نوعها
     */
    public function getValueAttribute(): bool|int|null
    {
        return $this->feature->is_boolean
            ? $this->bool_value
            : $this->limit_value;
    }
}