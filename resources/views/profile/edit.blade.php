<x-app-layout>
    @php
        $isArabic = app()->getLocale() === 'ar';
    @endphp

    <x-slot name="header">
        <div class="mx-auto max-w-3xl flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">
                    {{ $isArabic ? 'إعدادات الملف الشخصي' : 'Profile Settings' }}
                </h2>
                <p class="mt-1 text-sm font-medium text-slate-600 sm:text-base">
                    {{ $isArabic ? 'إدارة معلومات حسابك الشخصي، إعدادات الأمان، وخيارات الحساب.' : 'Manage your account profile information, security settings, and account preferences.' }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="relative min-h-screen bg-slate-50/80 py-10 overflow-hidden" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
        <div class="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_right,#e2e8f015_1px,transparent_1px),linear-gradient(to_bottom,#e2e8f015_1px,transparent_1px)] bg-[size:3rem_3rem]"></div>

        <div class="mx-auto max-w-3xl space-y-8 px-4 sm:px-6 lg:px-8">

            {{-- 1. معلومات الملف الشخصي --}}
            <div class="relative overflow-hidden rounded-3xl border border-slate-200/90 bg-white p-6 shadow-sm transition hover:shadow-md sm:p-8">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-emerald-500 to-teal-400"></div>
                @include('profile.partials.update-profile-information-form')
            </div>

            {{-- 2. تحديث كلمة المرور --}}
            <div class="relative overflow-hidden rounded-3xl border border-slate-200/90 bg-white p-6 shadow-sm transition hover:shadow-md sm:p-8">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-indigo-500 to-violet-500"></div>
                @include('profile.partials.update-password-form')
            </div>

            {{-- 3. حذف الحساب (منطقة الخطر مع فصل بصري تام) --}}
            <div class="relative overflow-hidden rounded-3xl border-2 border-rose-200 bg-rose-50/20 p-6 shadow-sm transition hover:shadow-md sm:p-8">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-rose-500 to-red-600"></div>
                @include('profile.partials.delete-user-form')
            </div>

        </div>
    </div>
</x-app-layout>