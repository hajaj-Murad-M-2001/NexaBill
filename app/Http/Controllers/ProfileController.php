<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Subscription;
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

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account (soft delete).
     */
    public function destroy(Request $request): RedirectResponse
    {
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

        // الحذف أولاً، وبعدين تسجيل الخروج (قبل هيك كان يطلع المستخدم لو فشل الحذف)
        $user->delete();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}