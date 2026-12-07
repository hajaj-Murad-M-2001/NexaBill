<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddTeamMemberRequest;
use App\Http\Requests\UpdateTeamMemberRoleRequest;
use App\Models\Team;
use App\Models\TeamUser;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeamMemberController extends Controller
{
    public function index(Team $team): JsonResponse
    {
        $this->authorize('viewTeamMembers', $team);

        $members = $team->users()
            ->get(['users.id', 'users.name', 'users.email'])
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->pivot->role,
                    'joined_at' => $user->pivot->created_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $members,
        ]);
    }

    public function store(
        AddTeamMemberRequest $request,
        Team $team,
        AuditLogService $auditLogs
    ): JsonResponse {
        $userToAdd = User::where(
            'email',
            $request->validated('email')
        )->firstOrFail();

        if ($team->users()->where('user_id', $userToAdd->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'ظ‡ط°ط§ ط§ظ„ظ…ط³طھط®ط¯ظ… ط¹ط¶ظˆ ظپظٹ ط§ظ„ظپط±ظٹظ‚ ط¨ط§ظ„ظپط¹ظ„.',
            ], 422);
        }

        $role = $request->validated('role');

        DB::transaction(function () use (
            $team,
            $userToAdd,
            $role,
            $request,
            $auditLogs
        ) {
            $team->users()->attach($userToAdd->id, [
                'role' => $role,
            ]);

            $auditLogs->log(
                action: 'team.member_added',
                team: $team,
                user: $request->user(),
                subject: $userToAdd,
                description: 'A new member was added to the team.',
                properties: [
                    'role' => $role,
                ],
                category: 'team',
            );
        });

        return response()->json([
            'status' => 'success',
            'message' => 'طھظ…طھ ط¥ط¶ط§ظپط© ط§ظ„ط¹ط¶ظˆ ط¨ظ†ط¬ط§ط ط¥ظ„ظ‰ ط§ظ„ظپط±ظٹظ‚.',
            'data' => [
                'id' => $userToAdd->id,
                'name' => $userToAdd->name,
                'email' => $userToAdd->email,
                'role' => $role,
            ],
        ], 201);
    }

    public function update(
        UpdateTeamMemberRoleRequest $request,
        Team $team,
        User $user,
        AuditLogService $auditLogs
    ): JsonResponse {
        $member = $team->users()
            ->where('users.id', $user->id)
            ->first();

        if (! $member) {
            return response()->json([
                'status' => 'error',
                'message' => 'المستخدم ليس عضوًا في هذا الفريق.',
            ], 404);
        }

        $oldRole = $member->pivot->role;
        $newRole = $request->validated('role');

        DB::transaction(function () use (
            $team,
            $user,
            $oldRole,
            $newRole,
            $request,
            $auditLogs
        ) {
            $team->users()->updateExistingPivot($user->id, [
                'role' => $newRole,
            ]);

            $auditLogs->log(
                action: 'team.member_role_updated',
                team: $team,
                user: $request->user(),
                subject: $user,
                description: 'A team member role was updated.',
                properties: [
                    'old_role' => $oldRole,
                    'new_role' => $newRole,
                ],
                category: 'team',
            );
        });

        return response()->json([
            'status' => 'success',
            'message' => 'تم تحديث دور العضو بنجاح.',
            'data' => [
                'user_id' => $user->id,
                'new_role' => $newRole,
            ],
        ]);
    }

    public function destroy(
        Request $request,
        Team $team,
        User $user,
        AuditLogService $auditLogs
    ): JsonResponse {
        $this->authorize('removeTeamMember', [$team, $user]);

        $member = $team->users()
            ->where('users.id', $user->id)
            ->first();

        if (! $member) {
            return response()->json([
                'status' => 'error',
                'message' => 'المستخدم ليس عضوًا في هذا الفريق.',
            ], 404);
        }

        $isSelfRemoval = (int) $request->user()->id === (int) $user->id;
        $role = $member->pivot->role;

        DB::transaction(function () use (
            $request,
            $team,
            $user,
            $isSelfRemoval,
            $role,
            $auditLogs
        ) {
            $team->users()->detach($user->id);

            if (
                $isSelfRemoval &&
                (int) $request->user()->current_team_id === (int) $team->id
            ) {
                $request->user()->forceFill([
                    'current_team_id' => null,
                ])->save();
            }

            $auditLogs->log(
                action: $isSelfRemoval
                    ? 'team.member_left'
                    : 'team.member_removed',
                team: $team,
                user: $request->user(),
                subject: $user,
                description: $isSelfRemoval
                    ? 'A member left the team.'
                    : 'A member was removed from the team.',
                properties: [
                    'role' => $role,
                    'self_removal' => $isSelfRemoval,
                ],
                category: 'team',
            );
        });

        return response()->json([
            'status' => 'success',
            'message' => $isSelfRemoval
                ? 'لقد قمت بمغادرة الفريق بنجاح.'
                : 'تمت إزالة العضو من الفريق بنجاح.',
        ]);
    }

    public function transferOwnership(
        Request $request,
        Team $team,
        AuditLogService $auditLogs
    ): JsonResponse {
        $validated = $request->validate([
            'new_owner_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
        ]);

        $newOwnerId = (int) $validated['new_owner_id'];
        $newOwner = User::findOrFail($newOwnerId);

        if (! $team->users()->where('users.id', $newOwnerId)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'المالك الجديد يجب أن يكون عضوًا في الفريق.',
            ], 422);
        }

        $this->authorize('transferOwnership', [$team, $newOwner]);

        $result = DB::transaction(function () use (
            $request,
            $team,
            $newOwnerId,
            $newOwner,
            $auditLogs
        ) {
            $lockedTeam = Team::whereKey($team->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentUserId = (int) $request->user()->id;

            if ((int) $lockedTeam->owner_id !== $currentUserId) {
                return 'forbidden';
            }

            if ($newOwnerId === $currentUserId) {
                return 'same_owner';
            }

            $isMember = $lockedTeam->users()
                ->where('users.id', $newOwnerId)
                ->exists();

            if (! $isMember) {
                return 'not_member';
            }

            $oldOwnerId = (int) $lockedTeam->owner_id;

            $lockedTeam->users()->updateExistingPivot($oldOwnerId, [
                'role' => TeamUser::ROLE_ADMIN,
            ]);

            $lockedTeam->users()->updateExistingPivot($newOwnerId, [
                'role' => TeamUser::ROLE_OWNER,
            ]);

            $lockedTeam->update([
                'owner_id' => $newOwnerId,
            ]);

            $auditLogs->log(
                action: 'team.ownership_transferred',
                team: $lockedTeam,
                user: $request->user(),
                subject: $newOwner,
                description: 'Team ownership was transferred.',
                properties: [
                    'old_owner_id' => $oldOwnerId,
                    'new_owner_id' => $newOwnerId,
                ],
                category: 'team',
            );

            return 'success';
        });

        if ($result === 'forbidden') {
            return response()->json([
                'message' => 'غير مصرح لك بنقل ملكية هذا الفريق.',
            ], 403);
        }

        if ($result === 'same_owner') {
            return response()->json([
                'message' => 'المستخدم هو مالك الفريق بالفعل.',
            ], 422);
        }

        if ($result === 'not_member') {
            return response()->json([
                'status' => 'error',
                'message' => 'يجب أن يكون المالك الجديد عضوًا في الفريق.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'تم نقل ملكية الفريق بنجاح.',
        ]);
    }
}
