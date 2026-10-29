<section>
    @php
        $isArabic = app()->getLocale() === 'ar';
    @endphp

    <header>
        <h3 class="text-xl font-black text-slate-900">
            {{ $isArabic ? 'معلومات الملف الشخصي' : 'Profile Information' }}
        </h3>
        <p class="mt-1 text-sm font-medium text-slate-600">
            {{ $isArabic ? 'تحديث معلومات حسابك الشخصي وعنوان البريد الإلكتروني.' : "Update your account's profile information and email address." }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6" x-data="{ loading: false }" @submit="loading = true">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="$isArabic ? 'الاسم' : 'Name'" class="font-bold text-slate-800 text-sm" />
            <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full rounded-xl border-slate-300 py-2.5 font-medium text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2 text-xs font-semibold text-rose-600" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="$isArabic ? 'البريد الإلكتروني' : 'Email'" class="font-bold text-slate-800 text-sm" />
            <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full rounded-xl border-slate-300 py-2.5 font-medium text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2 text-xs font-semibold text-rose-600" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-amber-800 font-medium">
                        {{ $isArabic ? 'عنوان بريدك الإلكتروني غير موثق.' : 'Your email address is unverified.' }}

                        <button form="send-verification" class="underline text-sm font-bold text-indigo-600 hover:text-indigo-800 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            {{ $isArabic ? 'انقر هنا لإعادة إرسال بريد التوثيق.' : 'Click here to re-send the verification email.' }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-bold text-sm text-emerald-600">
                            {{ $isArabic ? 'تم إرسال رابط توثيق جديد إلى عنوان بريدك الإلكتروني.' : 'A new verification link has been sent to your email address.' }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <button type="submit" :disabled="loading" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-wait">
                <span x-show="!loading">{{ $isArabic ? 'حفظ التغييرات' : 'Save Changes' }}</span>
                <span x-show="loading" x-cloak>{{ $isArabic ? 'جاري الحفظ...' : 'Saving...' }}</span>
            </button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="text-sm font-bold text-emerald-600 flex items-center gap-1">
                    <span>✓</span> {{ $isArabic ? 'تم الحفظ بنجاح.' : 'Saved successfully.' }}
                </p>
            @endif
        </div>
    </form>
</section>