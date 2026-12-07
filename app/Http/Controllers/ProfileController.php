<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Subscription;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(
        ProfileUpdateRequest $request,
        AuditLogService $auditLogs
    ): RedirectResponse {
        $user = $request->user();

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $changedFields = array_values(array_intersect(
            array_keys($user->getChanges()),
            ['name', 'email']
        ));

        if ($changedFields !== []) {
            $auditLogs->log(
                action: 'profile.updated',
                user: $user,
                subject: $user,
                description: 'تم تحديث بيانات الملف الشخصي.',
                properties: [
                    'changed_fields' => $changedFields,
                ],
                category: 'profile',
            );
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(
        Request $request,
        AuditLogService $auditLogs
    ): RedirectResponse {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // 1) يملك فريق حقيقي (مش الشخصي): لازم ينقل الملكية أو يحذف الفريق أولاً
        if ($user->ownedTeams()->where('personal_team', false)->exists()) {
            throw ValidationException::withMessages([
                'password' => 'Transfer ownership of your teams or delete them before deleting your account.',
            ])->errorBag('userDeletion');
        }

        // 2) عنده اشتراك شغّال: حذف الحساب لا يلغي الاشتراك عند Stripe، فلازم يلغيه أولاً
        $hasLiveSubscription = Subscription::whereIn('team_id', $user->ownedTeams()->pluck('id'))
            ->whereIn('status', ['trialing', 'active', 'past_due', 'paused'])
            ->exists();

        if ($hasLiveSubscription) {
            throw ValidationException::withMessages([
                'password' => 'Cancel your active subscription before deleting your account.',
            ])->errorBag('userDeletion');
        }
        $auditLogs->log(
            action: 'profile.deleted',
            user: $user,
            subject: $user,
            description: 'تم حذف الحساب الشخصي.',
            category: 'profile',
        );

        $user->delete();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
