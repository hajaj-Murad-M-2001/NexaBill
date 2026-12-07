<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    /**
     * عرض قائمة أعضاء الفريق
     * مسموح لأي عضو ينتمي إلى هذا الفريق
     */
    public function viewTeamMembers(User $user, Team $team): bool
    {
        return $team->users()->where('user_id', $user->id)->exists();
    }

    /**
     * إضافة عضو جديد للفريق (Owners & Admins فقط)
     */
    public function addTeamMember(User $user, Team $team): bool
    {
        return $user->isTeamAdmin($team);
    }

    /**
     * تعديل دور عضو في الفريق
     */
    public function updateTeamMemberRole(User $user, Team $team, User $targetUser): bool
    {
        // 1. لا يمكن تعديل دور مالك الفريق أبداً
        if ($team->owner_id === $targetUser->id) {
            return false;
        }

        // 2. المالك يستطيع تعديل دور أي عضو آخر
        if ($team->owner_id === $user->id) {
            return true;
        }

        // 3. الـ Admin العادي يمكنه تعديل الأدوار شريطة ألا يستهدف Admin آخر
        return $user->isTeamAdmin($team) && ! $targetUser->isTeamAdmin($team);
    }

    /**
     * إزالة عضو من الفريق أو مغادرة الفريق
     */
    public function removeTeamMember(User $user, Team $team, User $targetUser): bool
    {
        // 1. حماية المالك: لا يمكن لأحد إزالته ولا يمكنه مغادرة الفريق مباشرة
        if ($team->owner_id === $targetUser->id) {
            return false;
        }

        // 2. السماح لأي عضو عادي بإزالة نفسه (Leave Team)
        if ($user->id === $targetUser->id) {
            return true;
        }

        // 3. المالك يستطيع إزالة أي عضو
        if ($team->owner_id === $user->id) {
            return true;
        }

        // 4. الـ Admin يستطيع إزالة الأعضاء العاديين فقط
        return $user->isTeamAdmin($team) && ! $targetUser->isTeamAdmin($team);
    }

    public function transferOwnership(
        User $user,
        Team $team,
        User $newOwner
    ): bool {
        return $team->owner_id === $user->id
            && $team->hasMember($newOwner);
    }

    public function viewAuditLogs(User $user, Team $team): bool
    {
        $isMember = $team->users()
            ->where('users.id', $user->id)
            ->exists();

        if (! $isMember) {
            return false;
        }

        return $team->owner_id === $user->id
            || $team->users()
                ->where('users.id', $user->id)
                ->wherePivotIn('role', ['owner', 'admin'])
                ->exists();
    }
}
