@php
    $isArabic = app()->getLocale() === 'ar';
@endphp

<section
    class="space-y-7"
    x-data="{
        showCurrent: false,
        showNew: false,
        showConfirm: false,
        loading: false
    }"
>
    {{-- Header --}}
    <div class="flex items-start gap-4">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M16.5 10.5V7a4.5 4.5 0 00-9 0v3.5m-1.5 0h12a1.5 1.5 0 011.5 1.5v8A1.5 1.5 0 0118 21.5H6A1.5 1.5 0 014.5 20v-8A1.5 1.5 0 016 10.5zM12 14v3" />
            </svg>
        </div>

        <div>
            <h3 class="text-lg font-black text-slate-900 dark:text-white">
                {{ $isArabic ? 'تحديث كلمة المرور' : 'Update Password' }}
            </h3>
            <p class="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">
                {{ $isArabic
                    ? 'استخدم كلمة مرور قوية لحماية حسابك والحفاظ على أمان بياناتك.'
                    : 'Use a strong password to protect your account and keep your information secure.' }}
            </p>
        </div>
    </div>

    {{-- Security notice --}}
    <div class="flex gap-3 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4 dark:border-indigo-500/20 dark:bg-indigo-500/5">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                d="M12 9v3m0 4h.01M4.93 19h14.14c1.15 0 1.87-1.24 1.29-2.23L13.29 4.55a1.5 1.5 0 00-2.58 0L3.64 16.77C3.06 17.76 3.78 19 4.93 19z" />
        </svg>

        <p class="text-sm leading-6 text-indigo-800 dark:text-indigo-300">
            {{ $isArabic
                ? 'لا تشارك كلمة مرورك مع أي شخص، وتجنب استخدام كلمة المرور نفسها في مواقع أخرى.'
                : 'Never share your password with anyone, and avoid reusing passwords across different websites.' }}
        </p>
    </div>

    <form method="POST" action="{{ route('password.update') }}"
        @submit="loading = true"
        class="space-y-5">
        @csrf
        @method('put')

        {{-- Current password --}}
        <div>
            <label for="current_password" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-200">
                {{ $isArabic ? 'كلمة المرور الحالية' : 'Current Password' }}
            </label>

            <div class="relative">
                <input
                    id="current_password"
                    name="current_password"
                    :type="showCurrent ? 'text' : 'password'"
                    autocomplete="current-password"
                    required
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:focus:border-indigo-400 dark:focus:bg-slate-900"
                    placeholder="{{ $isArabic ? 'أدخل كلمة المرور الحالية' : 'Enter your current password' }}"
                >

                <button type="button"
                    @click="showCurrent = !showCurrent"
                    class="absolute inset-y-0 end-3 flex items-center text-slate-400 transition hover:text-indigo-600 dark:hover:text-indigo-400"
                    :aria-label="showCurrent ? '{{ $isArabic ? 'إخفاء كلمة المرور' : 'Hide password' }}' : '{{ $isArabic ? 'إظهار كلمة المرور' : 'Show password' }}'">
                    <svg x-show="!showCurrent" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" />
                        <circle cx="12" cy="12" r="2.5" stroke-width="1.8" />
                    </svg>
                    <svg x-show="showCurrent" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.5 10.5 0 0112 5c6 0 9.5 7 9.5 7a15 15 0 01-3.2 3.8M6.2 6.2C3.8 7.8 2.5 12 2.5 12s3.5 7 9.5 7c1.2 0 2.3-.3 3.3-.7" />
                    </svg>
                </button>
            </div>

            @if ($errors->updatePassword->get('current_password'))
                <p class="mt-2 text-sm font-medium text-rose-600 dark:text-rose-400">
                    {{ $errors->updatePassword->first('current_password') }}
                </p>
            @endif
        </div>

        {{-- New password --}}
        <div>
            <label for="password" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-200">
                {{ $isArabic ? 'كلمة المرور الجديدة' : 'New Password' }}
            </label>

            <div class="relative">
                <input
                    id="password"
                    name="password"
                    :type="showNew ? 'text' : 'password'"
                    autocomplete="new-password"
                    required
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:focus:border-indigo-400 dark:focus:bg-slate-900"
                    placeholder="{{ $isArabic ? 'أدخل كلمة مرور جديدة' : 'Enter a new password' }}"
                >

                <button type="button"
                    @click="showNew = !showNew"
                    class="absolute inset-y-0 end-3 flex items-center text-slate-400 transition hover:text-indigo-600 dark:hover:text-indigo-400"
                    :aria-label="showNew ? '{{ $isArabic ? 'إخفاء كلمة المرور' : 'Hide password' }}' : '{{ $isArabic ? 'إظهار كلمة المرور' : 'Show password' }}'">
                    <svg x-show="!showNew" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" />
                        <circle cx="12" cy="12" r="2.5" stroke-width="1.8" />
                    </svg>
                    <svg x-show="showNew" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.5 10.5 0 0112 5c6 0 9.5 7 9.5 7a15 15 0 01-3.2 3.8M6.2 6.2C3.8 7.8 2.5 12 2.5 12s3.5 7 9.5 7c1.2 0 2.3-.3 3.3-.7" />
                    </svg>
                </button>
            </div>

            @if ($errors->updatePassword->get('password'))
                <p class="mt-2 text-sm font-medium text-rose-600 dark:text-rose-400">
                    {{ $errors->updatePassword->first('password') }}
                </p>
            @endif

            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                {{ $isArabic ? 'اختر كلمة مرور يصعب تخمينها.' : 'Choose a password that is difficult to guess.' }}
            </p>
        </div>

        {{-- Confirm password --}}
        <div>
            <label for="password_confirmation" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-200">
                {{ $isArabic ? 'تأكيد كلمة المرور الجديدة' : 'Confirm New Password' }}
            </label>

            <div class="relative">
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    :type="showConfirm ? 'text' : 'password'"
                    autocomplete="new-password"
                    required
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:focus:border-indigo-400 dark:focus:bg-slate-900"
                    placeholder="{{ $isArabic ? 'أعد إدخال كلمة المرور الجديدة' : 'Re-enter your new password' }}"
                >

                <button type="button"
                    @click="showConfirm = !showConfirm"
                    class="absolute inset-y-0 end-3 flex items-center text-slate-400 transition hover:text-indigo-600 dark:hover:text-indigo-400"
                    :aria-label="showConfirm ? '{{ $isArabic ? 'إخفاء كلمة المرور' : 'Hide password' }}' : '{{ $isArabic ? 'إظهار كلمة المرور' : 'Show password' }}'">
                    <svg x-show="!showConfirm" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" />
                        <circle cx="12" cy="12" r="2.5" stroke-width="1.8" />
                    </svg>
                    <svg x-show="showConfirm" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.5 10.5 0 0112 5c6 0 9.5 7 9.5 7a15 15 0 01-3.2 3.8M6.2 6.2C3.8 7.8 2.5 12 2.5 12s3.5 7 9.5 7c1.2 0 2.3-.3 3.3-.7" />
                    </svg>
                </button>
            </div>

            @if ($errors->updatePassword->get('password_confirmation'))
                <p class="mt-2 text-sm font-medium text-rose-600 dark:text-rose-400">
                    {{ $errors->updatePassword->first('password_confirmation') }}
                </p>
            @endif
        </div>

        {{-- Actions --}}
        <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 dark:border-slate-800 sm:flex-row sm:items-center">
            <button
                type="submit"
                :disabled="loading"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 hover:shadow-indigo-600/30 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <svg x-show="loading" x-cloak class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                </svg>

                <span x-show="!loading">
                    {{ $isArabic ? 'حفظ كلمة المرور الجديدة' : 'Save New Password' }}
                </span>
                <span x-show="loading" x-cloak>
                    {{ $isArabic ? 'جارٍ الحفظ...' : 'Saving...' }}
                </span>
            </button>

            @if (session('status') === 'password-updated')
                <p class="flex items-center gap-2 text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M5 13l4 4L19 7" />
                    </svg>
                    {{ $isArabic ? 'تم تحديث كلمة المرور بنجاح.' : 'Password updated successfully.' }}
                </p>
            @endif
        </div>
    </form>
</section>
