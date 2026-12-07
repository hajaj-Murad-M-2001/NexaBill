<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'current_team_id',
    ];

    public function isPlatformAdmin(): bool
    {
        return (bool) $this->is_platform_admin;
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (User $user) {
            $team = $user->ownedTeams()->create([
                'name' => $user->name."'s Team",
                'slug' => Str::slug($user->name.'-team-'.Str::random(5)),
                'personal_team' => true,
            ]);

            $user->teams()->attach($team->id, [
                'role' => TeamUser::ROLE_OWNER,
            ]);
        });
    }

    public function ownedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'owner_id');
    }

    public function personalTeam(): HasOne
    {
        return $this->hasOne(Team::class, 'owner_id')
            ->where('personal_team', true);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_users')
            ->using(TeamUser::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function currentTeam(): ?Team
    {
        if ($this->current_team_id) {
            $team = $this->teams()
                ->whereKey($this->current_team_id)
                ->first();

            if ($team) {
                return $team;
            }
        }

        return $this->personalTeam ?? $this->teams()->first();
    }

    public function currentTeamRelation(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'current_team_id');
    }

    public function setCurrentTeam(Team $team): void
    {
        if (! $this->teams()->whereKey($team->id)->exists()) {
            throw new \InvalidArgumentException(
                'The user does not belong to this team.'
            );
        }

        $this->forceFill([
            'current_team_id' => $team->id,
        ])->save();
    }

    public function isTeamAdmin(Team $team): bool
    {
        if ($team->owner_id === $this->id) {
            return true;
        }

        return $this->teams()
            ->whereKey($team->id)
            ->wherePivot('role', TeamUser::ROLE_ADMIN)
            ->exists();
    }

    public function canManageBilling(Team $team): bool
    {
        if ($team->owner_id === $this->id) {
            return true;
        }

        return $this->teams()
            ->whereKey($team->id)
            ->wherePivotIn('role', [
                TeamUser::ROLE_ADMIN,
                TeamUser::ROLE_BILLING_MANAGER,
            ])
            ->exists();
    }

    public function canViewInvoices(Team $team): bool
    {
        return $this->teams()
            ->whereKey($team->id)
            ->exists();
    }

    public function manualPaymentRequests(): HasMany
    {
        return $this->hasMany(ManualPaymentRequest::class, 'requested_by');
    }

    public function reviewedManualPaymentRequests(): HasMany
    {
        return $this->hasMany(ManualPaymentRequest::class, 'reviewed_by');
    }
}
