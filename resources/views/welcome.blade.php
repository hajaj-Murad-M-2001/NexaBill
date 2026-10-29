
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8fafc">
    <meta name="description" content="NexaBill — Manage subscriptions, billing, invoices and teams in one clear workspace.">
    <title>NexaBill — {{ app()->getLocale() === 'ar' ? 'إدارة الفوترة بوضوح' : 'Subscription Billing, Simplified' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-white font-sans text-slate-900 antialiased">
@php($isArabic = app()->getLocale() === 'ar')

<header class="relative z-10 border-b border-slate-200/70 bg-white/90">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 lg:px-8">
        <a href="{{ url('/') }}" class="flex items-center gap-3" aria-label="NexaBill home">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-950 text-lg font-black text-white">N</span>
            <span class="text-xl font-extrabold tracking-tight">Nexa<span class="text-blue-600">Bill</span></span>
        </a>

        <nav class="hidden items-center gap-8 text-sm font-medium text-slate-600 md:flex">
            <a href="#features" class="transition hover:text-blue-600">{{ $isArabic ? 'المميزات' : 'Features' }}</a>
            <a href="#workflow" class="transition hover:text-blue-600">{{ $isArabic ? 'كيف يعمل' : 'How it works' }}</a>
        </nav>

        <div class="flex items-center gap-2 sm:gap-4">
            <form action="{{ route('locale.switch') }}" method="POST">
                @csrf
                <input type="hidden" name="locale" value="{{ $isArabic ? 'en' : 'ar' }}">
                <button type="submit" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">
                    {{ $isArabic ? 'English' : 'العربية' }}
                </button>
            </form>

            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                    {{ $isArabic ? 'لوحة التحكم' : 'Dashboard' }}
                </a>
            @else
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:text-blue-600 sm:inline-flex">
                        {{ $isArabic ? 'تسجيل الدخول' : 'Log in' }}
                    </a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700">
                        {{ $isArabic ? 'ابدأ الآن' : 'Get started' }}
                    </a>
                @endif
            @endauth
        </div>
    </div>
</header>

<main>
    <section class="relative overflow-hidden bg-slate-50">
        <div class="pointer-events-none absolute inset-0">
            <div class="absolute -top-40 left-1/4 h-96 w-96 rounded-full bg-blue-200/30 blur-3xl"></div>
            <div class="absolute right-0 top-40 h-72 w-72 rounded-full bg-indigo-100/50 blur-3xl"></div>
            <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-slate-200 to-transparent"></div>
        </div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-5 py-16 sm:py-20 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:py-28">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white px-3.5 py-2 text-xs font-semibold text-blue-700 shadow-sm sm:text-sm">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    {{ $isArabic ? 'مساحة عمل واحدة، رؤية أوضح' : 'One workspace. A clearer view.' }}
                </div>

                <h1 class="mt-7 text-4xl font-black leading-[1.2] tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                    {{ $isArabic ? 'تحكّم في فواتيرك واشتراكاتك' : 'Take control of your' }}
                    <span class="text-blue-600">{{ $isArabic ? 'بكل بساطة.' : 'subscriptions and billing.' }}</span>
                </h1>

                <p class="mt-6 max-w-xl text-base leading-8 text-slate-600 sm:text-lg">
                    {{ $isArabic
                        ? 'نظّم الاشتراكات والفواتير وفريقك في مساحة عمل واضحة. تابع التفاصيل المهمة واتخذ قراراتك بثقة، دون تعقيد.'
                        : 'Bring subscriptions, invoices, and your team together in one organized workspace. See what matters and manage billing with confidence.' }}
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-3 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:-translate-y-0.5 hover:bg-blue-700">
                            {{ $isArabic ? 'افتح لوحة التحكم' : 'Open dashboard' }}
                            <span aria-hidden="true">{{ $isArabic ? '←' : '→' }}</span>
                        </a>
                    @else
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="inline-flex items-center gap-3 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:-translate-y-0.5 hover:bg-blue-700">
                                {{ $isArabic ? 'أنشئ حسابك' : 'Create your account' }}
                                <span aria-hidden="true">{{ $isArabic ? '←' : '→' }}</span>
                            </a>
                        @endif
                    @endauth
                    <a href="#features" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-5 py-3.5 text-sm font-bold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                        {{ $isArabic ? 'استكشف المميزات' : 'Explore features' }}
                    </a>
                </div>

                <div class="mt-8 flex flex-wrap gap-x-5 gap-y-3 text-sm text-slate-500">
                    <span class="flex items-center gap-2"><span class="text-emerald-600">✓</span>{{ $isArabic ? 'فواتير منظمة' : 'Organized invoices' }}</span>
                    <span class="flex items-center gap-2"><span class="text-emerald-600">✓</span>{{ $isArabic ? 'إدارة الفريق' : 'Team management' }}</span>
                    <span class="flex items-center gap-2"><span class="text-emerald-600">✓</span>{{ $isArabic ? 'رؤية أوضح' : 'Clearer oversight' }}</span>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-xl">
                <div class="absolute -inset-5 rounded-[2rem] bg-blue-200/40 blur-3xl"></div>

                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/10 sm:rounded-3xl">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-7">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-sm font-black text-white">N</div>
                            <div>
                                <p class="text-sm font-bold text-slate-900">NexaBill</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $isArabic ? 'نظرة عامة على مساحة العمل' : 'Workspace overview' }}</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                            {{ $isArabic ? 'نظرة عامة' : 'Overview' }}
                        </span>
                    </div>

                    <div class="p-5 sm:p-7">
                        <div class="flex items-end justify-between gap-4">
                            <div>
                                <p class="text-sm font-medium text-slate-500">{{ $isArabic ? 'إدارة أعمالك' : 'Your business at a glance' }}</p>
                                <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950">{{ $isArabic ? 'كل شيء في مكان واحد' : 'Everything in one place' }}</h2>
                            </div>
                            <span class="hidden rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600 sm:inline-block">{{ $isArabic ? 'لوحة توضيحية' : 'Product preview' }}</span>
                        </div>

                        <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4">
                            <div class="rounded-xl border border-slate-200 p-4 sm:rounded-2xl sm:p-5">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-lg text-blue-700">↻</div>
                                <p class="mt-4 text-xs font-medium text-slate-500 sm:text-sm">{{ $isArabic ? 'الاشتراكات' : 'Subscriptions' }}</p>
                                <p class="mt-1 text-base font-bold text-slate-900 sm:text-lg">{{ $isArabic ? 'إدارة مرنة' : 'Stay organized' }}</p>
                                <p class="mt-2 text-xs text-slate-500">{{ $isArabic ? 'الخطط والحالات' : 'Plans and statuses' }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-4 sm:rounded-2xl sm:p-5">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-lg text-emerald-700">✓</div>
                                <p class="mt-4 text-xs font-medium text-slate-500 sm:text-sm">{{ $isArabic ? 'الفواتير' : 'Invoices' }}</p>
                                <p class="mt-1 text-base font-bold text-slate-900 sm:text-lg">{{ $isArabic ? 'متابعة واضحة' : 'Clear tracking' }}</p>
                                <p class="mt-2 text-xs text-slate-500">{{ $isArabic ? 'السجلات والحالات' : 'Records and statuses' }}</p>
                            </div>
                        </div>

                        <div class="mt-4 rounded-2xl border border-slate-200 p-4 sm:p-5">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $isArabic ? 'مساحة عمل فريقك' : 'Your team workspace' }}</h3>
                                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ $isArabic ? 'المشاريع والفوترة ضمن مساحة منظمة' : 'Projects and billing in an organized workspace' }}</p>
                                </div>
                                <div class="flex -space-x-2 rtl:space-x-reverse" aria-hidden="true">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-white bg-blue-100 text-xs font-bold text-blue-700">N</span>
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-white bg-violet-100 text-xs font-bold text-violet-700">B</span>
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-white bg-slate-100 text-xs font-bold text-slate-700">+</span>
                                </div>
                            </div>
                            <div class="mt-5 space-y-3">
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full w-3/5 rounded-full bg-blue-600"></div>
                                </div>
                                <div class="flex justify-between text-xs text-slate-500">
                                    <span>{{ $isArabic ? 'مساحة عمل موحدة' : 'One workspace' }}</span>
                                    <span>{{ $isArabic ? 'تنظيم أفضل' : 'Better organization' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center gap-3 rounded-xl bg-slate-50 p-3.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-600 shadow-sm">✓</span>
                            <div>
                                <p class="text-xs font-bold text-slate-800">{{ $isArabic ? 'رؤية أوضح لتفاصيل العمل' : 'A clearer view of your workflow' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $isArabic ? 'تفاصيل مرتبة في مكان واحد' : 'Your key details, together' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="relative mt-4 text-center text-xs text-slate-400">{{ $isArabic ? 'معاينة توضيحية للمنتج — ليست بيانات حساب فعلية' : 'Illustrative product preview — not live account data' }}</p>
            </div>
        </div>
    </section>

    <section id="features" class="mx-auto max-w-7xl px-5 py-20 sm:py-24 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-sm font-bold tracking-wide text-blue-600">{{ $isArabic ? 'مصمم لتبسيط العمل' : 'BUILT FOR CLARITY' }}</p>
            <h2 class="mt-4 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">
                {{ $isArabic ? 'الأدوات التي تحتاجها، دون تعقيد' : 'The tools you need, without the clutter' }}
            </h2>
            <p class="mt-4 text-base leading-8 text-slate-600">
                {{ $isArabic ? 'اجمع تفاصيل الاشتراكات والفواتير والتعاون بين أعضاء فريقك ضمن تجربة واحدة منظمة.' : 'Bring subscription details, invoice records, and team collaboration into one organized experience.' }}
            </p>
        </div>

        <div class="mt-12 grid gap-5 md:grid-cols-3">
            <article class="group rounded-2xl border border-slate-200 bg-white p-6 transition duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-xl hover:shadow-slate-900/5 sm:p-7">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-xl text-blue-700">↻</div>
                <h3 class="mt-6 text-lg font-bold text-slate-950">{{ $isArabic ? 'إدارة الاشتراكات' : 'Subscription management' }}</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $isArabic ? 'تابع الخطط وحالات الاشتراك والفترات التجريبية من مساحة عمل موحدة.' : 'Keep track of plans, subscription statuses, and trial periods in one workspace.' }}</p>
            </article>

            <article class="group rounded-2xl border border-slate-200 bg-white p-6 transition duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-xl hover:shadow-slate-900/5 sm:p-7">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-700">▤</div>
                <h3 class="mt-6 text-lg font-bold text-slate-950">{{ $isArabic ? 'الفواتير والمدفوعات' : 'Invoices and payments' }}</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $isArabic ? 'نظّم سجلات الفواتير وراجع حالاتها لتكون معلوماتك المالية أسهل متابعة.' : 'Organize invoice records and review their statuses with less friction.' }}</p>
            </article>

            <article class="group rounded-2xl border border-slate-200 bg-white p-6 transition duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-xl hover:shadow-slate-900/5 sm:p-7">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-50 text-xl text-violet-700">◎</div>
                <h3 class="mt-6 text-lg font-bold text-slate-950">{{ $isArabic ? 'مساحة عمل للفريق' : 'Team workspace' }}</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $isArabic ? 'اجمع المشاريع وأعضاء الفريق ضمن مساحة عمل واضحة ومنظمة.' : 'Keep projects and team members together in a clear, organized workspace.' }}</p>
            </article>
        </div>
    </section>

    <section id="workflow" class="border-y border-slate-200/70 bg-slate-50">
        <div class="mx-auto grid max-w-7xl gap-12 px-5 py-20 sm:py-24 lg:grid-cols-2 lg:items-center lg:px-8">
            <div>
                <p class="text-sm font-bold text-blue-600">{{ $isArabic ? 'بداية بسيطة' : 'A SIMPLE START' }}</p>
                <h2 class="mt-4 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">
                    {{ $isArabic ? 'من الحساب إلى مساحة عمل منظمة' : 'From signup to an organized workspace' }}
                </h2>
                <p class="mt-5 max-w-xl leading-8 text-slate-600">
                    {{ $isArabic ? 'ابدأ بحسابك، نظّم مساحة عملك، ثم تابع الاشتراكات والفواتير من لوحة التحكم.' : 'Create an account, organize your workspace, and manage subscriptions and invoices from your dashboard.' }}
                </p>
            </div>

            <div class="space-y-4">
                @foreach ([
                    ['1', $isArabic ? 'أنشئ حسابك' : 'Create your account', $isArabic ? 'سجّل للوصول إلى مساحة عملك.' : 'Sign up to access your workspace.'],
                    ['2', $isArabic ? 'نظّم مساحة عملك' : 'Organize your workspace', $isArabic ? 'تابع المشاريع وأعضاء الفريق.' : 'Keep track of projects and team members.'],
                    ['3', $isArabic ? 'تابع الفوترة' : 'Manage billing', $isArabic ? 'راجع الاشتراكات والفواتير من لوحة التحكم.' : 'Review subscriptions and invoices from your dashboard.'],
                ] as [$number, $heading, $description])
                    <div class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-sm font-bold text-white">{{ $number }}</span>
                        <div>
                            <h3 class="font-bold text-slate-950">{{ $heading }}</h3>
                            <p class="mt-1.5 text-sm leading-6 text-slate-600">{{ $description }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="px-5 py-20 sm:py-24 lg:px-8">
        <div class="relative mx-auto max-w-5xl overflow-hidden rounded-3xl bg-slate-950 px-6 py-12 text-center sm:px-12 sm:py-16">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-blue-600/30 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 left-1/4 h-64 w-64 rounded-full bg-indigo-500/20 blur-3xl"></div>
            <div class="relative">
                <p class="text-sm font-semibold text-blue-300">{{ $isArabic ? 'خطوة نحو تنظيم أفضل' : 'A clearer way to work' }}</p>
                <h2 class="mx-auto mt-4 max-w-2xl text-3xl font-black tracking-tight text-white sm:text-4xl">
                    {{ $isArabic ? 'اجعل إدارة الفوترة أبسط.' : 'Make billing feel simpler.' }}
                </h2>
                <p class="mx-auto mt-4 max-w-xl text-sm leading-7 text-slate-300 sm:text-base">
                    {{ $isArabic ? 'ابدأ باستخدام NexaBill ونظّم الاشتراكات والفواتير في مساحة عمل واحدة.' : 'Start using NexaBill to organize subscriptions and invoices in one workspace.' }}
                </p>

                @auth
                    <a href="{{ route('dashboard') }}" class="mt-8 inline-flex rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-slate-950 transition hover:bg-blue-50">
                        {{ $isArabic ? 'افتح لوحة التحكم' : 'Open dashboard' }}
                    </a>
                @else
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="mt-8 inline-flex rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-slate-950 transition hover:bg-blue-50">
                            {{ $isArabic ? 'أنشئ حسابك' : 'Create your account' }}
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-4 px-5 py-7 sm:flex-row sm:items-center sm:justify-between lg:px-8">
        <a href="{{ url('/') }}" class="text-lg font-extrabold tracking-tight text-slate-950">Nexa<span class="text-blue-600">Bill</span></a>
        <p class="text-xs text-slate-500">© {{ date('Y') }} NexaBill.Murad-MOhd2019 {{ $isArabic ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}</p>
    </div>
</footer>
</body>
</html>
