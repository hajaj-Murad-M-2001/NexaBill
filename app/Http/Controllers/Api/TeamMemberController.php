<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddTeamMemberRequest;
use App\Http\Requests\UpdateTeamMemberRoleRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\TeamUser;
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
        Team $team
    ): JsonResponse {
        $userToAdd = User::where(
            'email',
            $request->validated('email')
        )->firstOrFail();

        if ($team->users()->where('user_id', $userToAdd->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'هذا المستخدم عضو في الفريق بالفعل.',
            ], 422);
        }

        $role = $request->validated('role');

        $team->users()->attach($userToAdd->id, [
            'role' => $role,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'تمت إضافة العضو بنجاح إلى الفريق.',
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
        User $user
    ): JsonResponse {
        if (! $team->users()->where('user_id', $user->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'المستخدم ليس عضوًا في هذا الفريق.',
            ], 404);
        }

        $role = $request->validated('role');

        $team->users()->updateExistingPivot($user->id, [
            'role' => $role,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'تم تحديث دور العضو بنجاح.',
            'data' => [
                'user_id' => $user->id,
                'new_role' => $role,
            ],
        ]);
    }

    public function destroy(
        Request $request,
        Team $team,
        User $user
    ): JsonResponse {
        $this->authorize('removeTeamMember', [$team, $user]);

        if (! $team->users()->where('user_id', $user->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'المستخدم ليس عضوًا في هذا الفريق.',
            ], 404);
        }

        $team->users()->detach($user->id);

        $isSelfRemoval = $request->user()->id === $user->id;

        return response()->json([
            'status' => 'success',
            'message' => $isSelfRemoval
                ? 'لقد قمت بمغادرة الفريق بنجاح.'
                : 'تمت إزالة العضو من الفريق بنجاح.',
        ]);
    }

public function transferOwnership(
    Request $request,
    Team $team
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
        $newOwnerId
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

        return 'success';
    });

    if ($result === 'forbidden') {
        return response()->json(['message' => 'غير مصرح لك بنقل ملكية هذا الفريق.'], 403);
    }

    if ($result === 'same_owner') {
        return response()->json(['message' => 'المستخدم هو مالك الفريق بالفعل.'], 422);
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