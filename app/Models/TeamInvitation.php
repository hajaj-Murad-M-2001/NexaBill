<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TeamInvitation extends Model
{
    use HasFactory;

    // token و accepted_at مقصود إنهم مش هون - ما لازم ينضبطوا من مصفوفة بيانات خارجية أبداً
    protected $fillable = [
        'team_id',
        'email',
        'role',
        'invited_by',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    /**
     * يتولّد تلقائياً عند إنشاء أي دعوة جديدة: توكن آمن + مدة صلاحية افتراضية أسبوع.
     * هيك ما تعتمد على إن كل controller يتذكر يحطهم يدوياً.
     */
    protected static function booted(): void
    {
        static::creating(function (TeamInvitation $invitation) {
            $invitation->token ??= Str::random(64);
            $invitation->expires_at ??= now()->addDays(7);
        });
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isPending(): bool
    {
        return ! $this->isAccepted() && ! $this->isExpired();
    }

    public function accept(): void
    {
        $this->forceFill(['accepted_at' => now()])->save();
    }
}
