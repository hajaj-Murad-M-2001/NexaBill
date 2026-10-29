<section>
    @php
        $isArabic = app()->getLocale() === 'ar';
    @endphp

    <header>
        <h3 class="text-xl font-black text-slate-900">
            {{ $isArabic ? 'تحديث كلمة المرور' : 'Update Password' }}
        </h3>
        <p class="mt-1 text-sm font-medium text-slate-600">
            {{ $isArabic ? 'تأكد من استخدام كلمة مرور طويلة وعشوائية للحفاظ على أمان حسابك.' : 'Ensure your account is using a long, random password to stay secure.' }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6" x-data="{ showCurrent: false, showNew: false, showConfirm: false, loading: false }" @submit="loading = true">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="$isArabic ? 'كلمة المرور الحالية' : 'Current Password'" class="font-bold text-slate-800 text-sm" />
            <div class="relative mt-1.5">
                <input id="update_password_current_password" name="current_password" :type="showCurrent ? 'text' : 'password'" class="block w-full rounded-xl border-slate-300 py-2.5 pe-12 font-medium text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" autocomplete="current-password" />
                <button type="button" @click="showCurrent = !showCurrent" class="absolute inset-y-0 end-0 flex items-center px-3.5 text-slate-400 hover:text-slate-600 focus:outline-none">
                    <span class="text-xs font-semibold" x-text="showCurrent ? '{{ $isArabic ? 'إخفاء' : 'Hide' }}' : '{{ $isArabic ? 'إظهار' : 'Show' }}'"></span>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2 text-xs font-semibold text-rose-600" />
        </div>

        <div>
            <x-input-label for="update_password_password" :value="$isArabic ? 'كلمة المرور الجديدة' : 'New Password'" class="font-bold text-slate-800 text-sm" />
            <div class="relative mt-1.5">
                <input id="update_password_password" name="password" :type="showNew ? 'text' : 'password'" class="block w-full rounded-xl border-slate-300 py-2.5 pe-12 font-medium text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" autocomplete="new-password" />
                <button type="button" @click="showNew = !showNew" class="absolute inset-y-0 end-0 flex items-center px-3.5 text-slate-400 hover:text-slate-600 focus:outline-none">
                    <span class="text-xs font-semibold" x-text="showNew ? '{{ $isArabic ? 'إخفاء' : 'Hide' }}' : '{{ $isArabic ? 'إظهار' : 'Show' }}'"></span>
                </button>
            </div>
            <ul class="mt-2 text-xs text-slate-500 space-y-1 font-medium ms-1">
                <li class="flex items-center gap-1.5">• {{ $isArabic ? '8 أحرف على الأقل' : 'At least 8 characters long' }}</li>
                <li class="flex items-center gap-1.5">• {{ $isArabic ? 'تتضمن أرقامًا ورموزًا خاصة' : 'Include numbers and special symbols' }}</li>
            </ul>
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2 text-xs font-semibold text-rose-600" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="$isArabic ? 'تأكيد كلمة المرور الجديدة' : 'Confirm Password'" class="font-bold text-slate-800 text-sm" />
            <div class="relative mt-1.5">
                <input id="update_password_password_confirmation" name="password_confirmation" :type="showConfirm ? 'text' : 'password'" class="block w-full rounded-xl border-slate-300 py-2.5 pe-12 font-medium text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" autocomplete="new-password" />
                <button type="button" @click="showConfirm = !showConfirm" class="absolute inset-y-0 end-0 flex items-center px-3.5 text-slate-400 hover:text-slate-600 focus:outline-none">
                    <span class="text-xs font-semibold" x-text="showConfirm ? '{{ $isArabic ? 'إخفاء' : 'Hide' }}' : '{{ $isArabic ? 'إظهار' : 'Show' }}'"></span>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2 text-xs font-semibold text-rose-600" />
        </div>

        <div class="flex items-center gap-4 pt-2">
            <button type="submit" :disabled="loading" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-wait">
                <span x-show="!loading">{{ $isArabic ? 'حفظ التغييرات' : 'Save Changes' }}</span>
                <span x-show="loading" x-cloak>{{ $isArabic ? 'جاري التحديث...' : 'Updating...' }}</span>
            </button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="text-sm font-bold text-emerald-600 flex items-center gap-1">
                    <span>✓</span> {{ $isArabic ? 'تم تحديث كلمة المرور بنجاح.' : 'Password updated successfully.' }}
                </p>
            @endif
        </div>
    </form>
</section>