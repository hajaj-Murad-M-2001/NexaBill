<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class TeamUser extends Pivot
{
    protected $table = 'team_users';

    /**
     * وجود auto-increment primary key في جدول الربط
     */
    public $incrementing = true;

    protected $fillable = [
        'team_id',
        'user_id',
        'role',
    ];

    /**
     * تعريف الأشكال المتاحة للأدوار كـ Constants لتسهيل الاستدعاء في الصلاحيات
     */
    public const ROLE_OWNER = 'owner';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MEMBER = 'member';

    public const ROLE_BILLING_MANAGER = 'billing_manager';

    public static function roles(): array
    {
        return [
            self::ROLE_OWNER => 'Owner',
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_MEMBER => 'Member',
            self::ROLE_BILLING_MANAGER => 'Billing Manager',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * هل المستخدم هو مالك الفريق؟
     */
    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    /**
     * هل لدى المستخدم صلاحيات إدارة (Owner أو Admin)؟
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN], true);
    }

    /**
     * هل يستطيع إدارة الأمور المالية والاشتراكات؟
     */
    public function canManageBilling(): bool
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN, self::ROLE_BILLING_MANAGER], true);
    }
}
