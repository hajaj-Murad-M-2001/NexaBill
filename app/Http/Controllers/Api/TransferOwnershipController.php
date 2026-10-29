<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\TeamUser;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransferOwnershipController extends Controller
{
    public function __invoke(Request $request, Team $team): JsonResponse
    {
        $this->authorize('transferOwnership', $team);

        $validated = $request->validate([
            'new_owner_id' => ['required', 'exists:users,id'],
        ]);

        $newOwnerId = (int) $validated['new_owner_id'];

        // يمنع نقل الملكية للنفس
        if ($newOwnerId === $request->user()->id) {
            return response()->json([
                'message' => 'أنت بالفعل مالك هذا الفريق.',
            ], 422);
        }

        // التأكد من أن المالك الجديد عضو في الفريق حالياً
        $isMember = $team->users()->where('users.id', $newOwnerId)->exists();
        if (! $isMember) {
            return response()->json([
                'message' => 'يجب أن يكون المالك الجديد عضواً في الفريق أولاً.',
            ], 422);
        }

        DB::transaction(function () use ($team, $newOwnerId, $request) {
            // 1. تحويل المالك القديم إلى دور Admin
            $team->users()->updateExistingPivot($request->user()->id, [
                'role' => TeamUser::ROLE_ADMIN,
            ]);

            // 2. ترقية المالك الجديد إلى دور Owner
            $team->users()->updateExistingPivot($newOwnerId, [
                'role' => TeamUser::ROLE_OWNER,
            ]);

            // 3. تحديث معرف المالك في جدول الفرق
            $team->update([
                'owner_id' => $newOwnerId,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'تم نقل ملكية الفريق بنجاح.',
        ]);
    }
}