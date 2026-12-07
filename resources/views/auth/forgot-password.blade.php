<x-auth-layout :title="__('استعادة كلمة المرور') . ' | NexaBill'">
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

                {{-- نموذج استعادة كلمة المرور (يظهر أولاً على الموبايل) --}}
                <div class="lg:col-span-7 p-6 sm:p-8 lg:p-12 flex flex-col justify-center bg-white order-1 lg:order-2">
                    <div class="max-w-md w-full mx-auto space-y-5 lg:space-y-6">

                        <div>
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                {{ __('استعادة كلمة المرور') }}
                            </h2>
                            <p class="text-xs text-slate-500 mt-1.5 font-medium leading-relaxed">
{{ __('أدخل بريدك الإلكتروني المسجّل، وسنرسل لك رابطًا لإعادة تعيين كلمة المرور.') }}                            </p>
                        </div>

                        {{-- Session Status --}}
                        <x-auth-session-status class="mb-4 text-xs font-bold text-emerald-600 bg-emerald-50 p-3 rounded-2xl border border-emerald-200" :status="session('status')" />

                        <form
    method="POST"
    action="{{ route('password.email') }}"
    class="space-y-4"
    x-data="{ isSubmitting: false }"
    @submit="if (isSubmitting) { $event.preventDefault(); return; } isSubmitting = true"
>
                            @csrf

                            {{-- Email Address --}}
                            <div>
                                <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    {{ __('البريد الإلكتروني') }}
                                </label>
                                <input id="email" type="email" name="email" dir="ltr" value="{{ old('email') }}" required autofocus autocomplete="username"
                                       placeholder="name@company.com"
                                       class="w-full rounded-2xl border-slate-200 shadow-xs focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 text-sm py-3 px-4 text-slate-900 transition-all placeholder:text-slate-400">
                                <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-rose-600 font-medium" />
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
            {{ __('إرسال رابط استعادة كلمة المرور') }}
        </span>

        <span x-show="isSubmitting" x-cloak>
            {{ __('جارٍ إرسال الرابط...') }}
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
                            <a href="{{ route('login') }}" class="text-blue-600 hover:text-blue-800 font-bold transition focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md p-0.5">
                                {{ $isRtl ? '→' : '←' }} {{ __('العودة لتسجيل الدخول') }}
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
                            {{ __('استعادة حسابك والوصول إلى مساحة عملك بكل سهولة.') }}
                        </h1>

                        <p class="text-xs lg:text-sm text-slate-300 leading-relaxed font-normal">
{{ __('استعد الوصول إلى حسابك وتابع إدارة اشتراكاتك وفواتيرك.') }}                        </p>
                    </div>

                    <div class="relative z-10 space-y-3 pt-6 lg:pt-8 border-t border-slate-800/80 mt-6 lg:mt-8 hidden sm:block">
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <span class="w-6 h-6 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>{{ __('إرسال رابط آمن ومباشر لبريدك') }}</span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <span class="w-6 h-6 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>{{ __('حماية عالية لبيانات الحساب والفرق') }}</span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <span class="w-6 h-6 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>{{ __('خطوات واضحة لاستعادة الوصول إلى حسابك') }}</span>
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