<section class="space-y-7">
    @php
        $isArabic = app()->getLocale() === 'ar';
        $initial = mb_substr($user->name, 0, 1);
        $isVerified = $user->hasVerifiedEmail();
    @endphp

    {{-- Section Header --}}
    <header class="flex items-start gap-4">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0A17.9 17.9 0 0112 22.5a17.9 17.9 0 01-7.5-2.4z"/>
            </svg>
        </div>

        <div>
            <h3 class="text-xl font-black text-slate-900 dark:text-white">
                {{ $isArabic ? 'معلومات الملف الشخصي' : 'Profile Information' }}
            </h3>
            <p class="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">
                {{ $isArabic
                    ? 'قم بتحديث معلوماتك الشخصية وبيانات التواصل الخاصة بحسابك.'
                    : 'Update your personal information and account contact details.' }}
            </p>
        </div>
    </header>

    {{-- Profile Preview --}}
    <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-700 dark:bg-slate-800/50">
        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-2xl font-black text-white shadow-lg shadow-emerald-500/20">
            {{ mb_strtoupper($initial) }}
        </div>

        <div class="min-w-0 flex-1">
            <h4 class="truncate text-base font-black text-slate-900 dark:text-white">
                {{ $user->name }}
            </h4>
            <p class="mt-1 truncate text-sm text-slate-500 dark:text-slate-400">
                {{ $user->email }}
            </p>

            <div class="mt-2">
                @if($isVerified)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ $isArabic ? 'البريد موثّق' : 'Verified Email' }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        {{ $isArabic ? 'البريد غير موثّق' : 'Unverified Email' }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- Verification Form --}}
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    {{-- Update Form --}}
    <form method="post"
          action="{{ route('profile.update') }}"
          class="space-y-5"
          x-data="{ loading: false }"
          @submit="loading = true">

        @csrf
        @method('patch')

        {{-- Name --}}
        <div>
            <x-input-label for="name"
                :value="$isArabic ? 'الاسم الكامل' : 'Full Name'"
                class="mb-2 text-sm font-bold text-slate-700 dark:text-slate-300" />

            <div class="relative">
                <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0"/>
                    </svg>
                </div>

                <x-text-input id="name"
                    name="name"
                    type="text"
                    class="block w-full rounded-2xl border-slate-200 bg-white py-3 ps-12 pe-4 text-sm font-medium text-slate-900 shadow-sm transition focus:border-emerald-500 focus:ring-emerald-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                    :value="old('name', $user->name)"
                    required
                    autofocus
                    autocomplete="name" />
            </div>

            <x-input-error class="mt-2 text-xs font-semibold text-rose-500"
                :messages="$errors->get('name')" />
        </div>

        {{-- Email --}}
        <div>
            <x-input-label for="email"
                :value="$isArabic ? 'البريد الإلكتروني' : 'Email Address'"
                class="mb-2 text-sm font-bold text-slate-700 dark:text-slate-300" />

            <div class="relative">
                <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 7.5l8.1 5.4a1.6 1.6 0 001.8 0L21 7.5M5.25 19.5h13.5A2.25 2.25 0 0021 17.25v-10.5A2.25 2.25 0 0018.75 4.5H5.25A2.25 2.25 0 003 6.75v10.5a2.25 2.25 0 002.25 2.25z"/>
                    </svg>
                </div>

                <x-text-input id="email"
                    name="email"
                    type="email"
                    class="block w-full rounded-2xl border-slate-200 bg-white py-3 ps-12 pe-4 text-sm font-medium text-slate-900 shadow-sm transition focus:border-emerald-500 focus:ring-emerald-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                    :value="old('email', $user->email)"
                    required
                    autocomplete="username" />
            </div>

            <x-input-error class="mt-2 text-xs font-semibold text-rose-500"
                :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/50 dark:bg-amber-950/20">
                    <p class="text-sm font-semibold leading-6 text-amber-800 dark:text-amber-300">
                        {{ $isArabic
                            ? 'عنوان بريدك الإلكتروني غير موثّق حتى الآن.'
                            : 'Your email address is currently unverified.' }}
                    </p>

                    <button form="send-verification"
                        class="mt-2 text-xs font-bold text-amber-700 underline decoration-amber-400 underline-offset-4 transition hover:text-amber-900 dark:text-amber-400 dark:hover:text-amber-300">
                        {{ $isArabic ? 'إعادة إرسال رسالة التوثيق' : 'Resend Verification Email' }}
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-3 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                            {{ $isArabic
                                ? 'تم إرسال رابط توثيق جديد إلى بريدك الإلكتروني.'
                                : 'A new verification link has been sent to your email.' }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        {{-- Actions --}}
        <div class="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-5 dark:border-slate-800">

            <button type="submit"
                :disabled="loading"
                class="inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-7 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700 hover:shadow-emerald-600/30 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-50 dark:focus:ring-offset-slate-900">

                <svg x-show="!loading" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M5 13l4 4L19 7"/>
                </svg>

                <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                </svg>

                <span x-show="!loading">
                    {{ $isArabic ? 'حفظ التغييرات' : 'Save Changes' }}
                </span>

                <span x-show="loading" x-cloak>
                    {{ $isArabic ? 'جارٍ الحفظ...' : 'Saving...' }}
                </span>
            </button>

            @if (session('status') === 'profile-updated')
                <p class="flex items-center gap-2 text-sm font-bold text-emerald-600 dark:text-emerald-400"
                   x-data="{ show: true }"
                   x-show="show"
                   x-transition
                   x-init="setTimeout(() => show = false, 4000)">
                    <span>✓</span>
                    {{ $isArabic ? 'تم حفظ التغييرات بنجاح.' : 'Changes saved successfully.' }}
                </p>
            @endif
        </div>
    </form>
</section>
