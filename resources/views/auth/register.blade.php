<x-auth-layout :title="__('إنشاء حساب جديد') . ' | NexaBill'">
    @php
        $isRtl = app()->getLocale() === 'ar';
    @endphp

    <div dir="{{ $isRtl ? 'rtl' : 'ltr' }}" lang="{{ $isRtl ? 'ar' : 'en' }}" class="min-h-screen bg-slate-50 flex flex-col justify-between">

        {{-- الهيدر العلوي --}}
        <header class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 lg:py-6 flex items-center justify-between">
            <a href="/" class="flex items-center gap-2.5 group focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-xl p-1">
                <div class="w-9 h-9 lg:w-10 lg:h-10 bg-blue-600 text-white rounded-xl flex items-center justify-center font-black text-lg lg:text-xl shadow-md shadow-blue-200 group-hover:scale-105 transition-transform">
                    N
                </div>
                <span class="font-black text-lg lg:text-xl text-slate-900 tracking-tight">NexaBill</span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                {{-- زر تبديل اللغة --}}
                <form action="{{ route('locale.switch') }}" method="POST" class="inline-block">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $isRtl ? 'en' : 'ar' }}">
                    <button type="submit" class="text-xs font-bold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-xs hover:bg-slate-50 transition cursor-pointer">
                        {{ $isRtl ? 'English' : 'العربية' }}
                    </button>
                </form>

                {{-- زر العودة للرئيسية --}}
                <a href="/" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition flex items-center gap-1.5 px-2.5 py-2">
                    <svg class="w-4 h-4 {{ $isRtl ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span class="hidden sm:inline">{{ __('الرئيسية') }}</span>
                </a>
            </div>
        </header>

        {{-- المحتوى الرئيسي --}}
        <main class="flex-1 flex items-center justify-center px-4 sm:px-6 lg:px-8 py-4 lg:py-8">
            <div class="w-full max-w-5xl bg-white border border-slate-200/80 rounded-3xl shadow-xl shadow-slate-200/50 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

                {{-- نموذج إنشاء الحساب (يظهر أولاً على الموبايل) --}}
                <div class="lg:col-span-7 p-6 sm:p-8 lg:p-12 flex flex-col justify-center bg-white order-1 lg:order-2"x-data="{ showPassword: false, showConfirmPassword: false, isSubmitting: false }">
                    <div class="max-w-md w-full mx-auto space-y-5 lg:space-y-6">

                        <div>
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                {{ __('إنشاء حساب جديد') }}
                            </h2>
                            <p class="text-xs text-slate-500 mt-1 font-medium">
                                {{ __('قم بإنشاء حسابك للبدء في إدارة اشتراكاتك ومشاريعك') }}
                            </p>
                        </div>

                        <form
    method="POST"
    action="{{ route('register') }}"
    class="space-y-4"
    @submit="if (isSubmitting) { $event.preventDefault(); return; } isSubmitting = true"
>
                            @csrf

                            {{-- Name --}}
                            <div>
                                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    {{ __('الاسم') }}
                                </label>
                                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                                       placeholder="{{ __('اسم المستخدم') }}"
                                       class="w-full rounded-2xl border-slate-200 shadow-xs focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 text-sm py-3 px-4 text-slate-900 transition-all placeholder:text-slate-400">
                                <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs text-rose-600 font-medium" />
                            </div>

                            {{-- Email Address --}}
                            <div>
                                <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    {{ __('البريد الإلكتروني') }}
                                </label>
                                <input id="email" type="email" name="email" dir="ltr" value="{{ old('email') }}" required autocomplete="username"
                                       placeholder="name@company.com"
                                       class="w-full rounded-2xl border-slate-200 shadow-xs focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 text-sm py-3 px-4 text-slate-900 transition-all placeholder:text-slate-400">
                                <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-rose-600 font-medium" />
                            </div>

                            {{-- Password --}}
                            <div>
                                <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    {{ __('كلمة المرور') }}
                                </label>
                                <div class="relative">
                                    <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="new-password"
                                           placeholder="••••••••"
                                           class="w-full rounded-2xl border-slate-200 shadow-xs focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 text-sm py-3 px-4 text-slate-900 transition-all {{ $isRtl ? 'pl-11' : 'pr-11' }}">

                                    <button type="button"
                                            @click="showPassword = !showPassword"
                                            aria-label="{{ __('إظهار أو إخفاء كلمة المرور') }}"
                                            class="absolute {{ $isRtl ? 'left-3' : 'right-3' }} top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-lg p-1 transition">
                                        <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="showPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.023 10.023 0 013.122-.563c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-2.274 3.58m-5.133-2.862a3 3 0 00-4.243-4.243"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18"/>
                                        </svg>
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-rose-600 font-medium" />
                            </div>

                            {{-- Confirm Password --}}
                            <div>
                                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    {{ __('تأكيد كلمة المرور') }}
                                </label>
                                <div class="relative">
                                    <input id="password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password"
                                           placeholder="••••••••"
                                           class="w-full rounded-2xl border-slate-200 shadow-xs focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 text-sm py-3 px-4 text-slate-900 transition-all {{ $isRtl ? 'pl-11' : 'pr-11' }}">

                                    <button type="button"
                                            @click="showConfirmPassword = !showConfirmPassword"
                                            aria-label="{{ __('إظهار أو إخفاء كلمة المرور') }}"
                                            class="absolute {{ $isRtl ? 'left-3' : 'right-3' }} top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-lg p-1 transition">
                                        <svg x-show="!showConfirmPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="showConfirmPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.023 10.023 0 013.122-.563c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-2.274 3.58m-5.133-2.862a3 3 0 00-4.243-4.243"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18"/>
                                        </svg>
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs text-rose-600 font-medium" />
                            </div>

                            {{-- Submit Button --}}
<div class="pt-2">
    <button
        type="submit"
        :disabled="isSubmitting"
        :class="{ 'opacity-70 cursor-not-allowed': isSubmitting }"
        class="w-full py-3.5 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white rounded-2xl font-bold text-sm transition-all shadow-md shadow-blue-200 flex items-center justify-center gap-2 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:hover:bg-blue-600"
    >
        <svg
            x-show="isSubmitting"
            x-cloak
            class="w-4 h-4 animate-spin"
            fill="none"
            viewBox="0 0 24 24"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10"
                    stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor"
                  d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>

        <span x-show="!isSubmitting">
            {{ __('إنشاء الحساب') }}
        </span>

        <span x-show="isSubmitting" x-cloak>
            {{ __('جارٍ إنشاء الحساب...') }}
        </span>

        <svg
            x-show="!isSubmitting"
            class="w-4 h-4 {{ $isRtl ? 'rotate-180' : '' }}"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
        >
            <path stroke-linecap="round" stroke-linejoin="round"
                  stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
        </svg>
    </button>
</div>
                        </form>

                        <p class="text-center text-xs text-slate-500 pt-3 border-t border-slate-100 font-medium">
                            {{ __('لديك حساب بالفعل؟') }}
                            <a href="{{ route('login') }}" class="text-blue-600 hover:text-blue-800 font-bold transition focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md p-0.5 ms-1">
                                {{ __('تسجيل الدخول') }}
                            </a>
                        </p>

                    </div>
                </div>

                {{-- لوحة التعريف بالمنتج --}}
                <div class="lg:col-span-5 bg-gradient-to-br from-blue-900 via-blue-950 to-slate-900 p-6 sm:p-8 lg:p-12 text-white flex flex-col justify-between relative overflow-hidden order-2 lg:order-1">
                    <div class="absolute -right-20 -top-20 w-60 h-60 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

                    <div class="relative z-10 space-y-4 lg:space-y-6">
                        <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                            {{ __('منصة إدارة الاشتراكات') }}
                        </span>

                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-black leading-snug tracking-tight">
                            {{ __('انضم إلى NexaBill وابدأ بإدارة عملك باحترافية.') }}
                        </h1>

                        <p class="text-xs lg:text-sm text-slate-300 leading-relaxed font-normal">
                            {{ __('أنشئ حسابك الآن لتحصل على مساحة عمل متكاملة لمتابعة باقات الاشتراكات، استهلاك الميزات، وإدارة الفواتير بكل سلاسة.') }}
                        </p>
                    </div>

                    <div class="relative z-10 space-y-3 pt-6 lg:pt-8 border-t border-slate-800/80 mt-6 lg:mt-8 hidden sm:block">
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <span class="w-6 h-6 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>{{ __('إعداد فوري ومساحة عمل مخصصة') }}</span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <span class="w-6 h-6 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>{{ __('خطط مرنة تلبي احتياجات الأفراد والفرق') }}</span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <span class="w-6 h-6 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>{{ __('دعم كامل للفواتير والمدفوعات الآمنة') }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </main>

        {{-- فوتر --}}
        <footer class="w-full text-center py-4 text-[11px] text-slate-400 font-medium">
            © {{ date('Y') }} NexaBill.Murad-MOhd2019. {{ __('جميع الحقوق محفوظة.') }}
        </footer>

    </div>
</x-auth-layout>