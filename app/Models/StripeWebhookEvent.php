<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StripeWebhookEvent extends Model
{
    protected $fillable = ['event_id', 'type', 'processed_at', 'error'];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }
}
