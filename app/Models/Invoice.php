<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'team_id',
        'subscription_id',
        'status',
        'currency',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'coupon_code',
        'billing_period_start',
        'billing_period_end',
        'due_date',
        'paid_at',
        'gateway',
        'gateway_invoice_id',
        'pdf_path',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'billing_period_start' => 'datetime',
        'billing_period_end' => 'datetime',
        'due_date' => 'datetime',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (Invoice $invoice) {
            if (empty($invoice->invoice_number)) {
                $invoice->forceFill([
                    'invoice_number' => 'INV-' . $invoice->created_at->format('Y') . '-' .
                        str_pad($invoice->id, 6, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });

        static::saving(function (Invoice $invoice) {
            $invoice->total =
                $invoice->subtotal -
                $invoice->discount_amount +
                $invoice->tax_amount;
        });
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return ! $this->isPaid()
            && $this->due_date !== null
            && $this->due_date->isPast();
    }
}