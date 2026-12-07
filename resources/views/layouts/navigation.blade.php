
<div x-data="{ mobileOpen: false }" class="relative">

    @php
        $isArabic = app()->getLocale() === 'ar';
        $unreadNotificationsCount = Auth::user()
    ->unreadNotifications()
    ->count();
    @endphp

    {{-- Mobile Overlay --}}
    <div
        x-cloak
        x-show="mobileOpen"
        x-transition.opacity
        @click="mobileOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden">
    </div>

    {{-- Sidebar --}}
    <aside
        class="fixed inset-y-0 start-0 z-50 flex w-[260px] flex-col border-e border-slate-800 bg-slate-950 text-slate-300 transition-transform duration-300"
        :class="mobileOpen
            ? 'translate-x-0'
            : 'ltr:-translate-x-full rtl:translate-x-full lg:!translate-x-0'">

        {{-- Brand --}}
        <div class="flex h-20 items-center justify-between border-b border-white/10 px-6">

            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-500 text-lg font-black text-white shadow-lg shadow-indigo-500/20">
                    N
                </span>

                <span class="text-xl font-bold tracking-tight text-white">
                    NexaBill
                    <span class="block text-[10px] font-medium uppercase tracking-[0.2em] text-slate-500">
                        Workspace
                    </span>
                </span>
            </a>

            <button
                type="button"
                @click="mobileOpen = false"
                class="rounded-lg p-2 text-slate-400 transition hover:bg-white/10 lg:hidden"
                aria-label="{{ $isArabic ? 'إغلاق القائمة' : 'Close menu' }}">

                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-7 overflow-y-auto px-4 py-7">

            {{-- Workspace --}}
            <div>
                <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">
                    {{ $isArabic ? 'مساحة العمل' : 'Workspace' }}
                </p>

                <div class="space-y-1">

                    <a
                        href="{{ route('dashboard') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                        {{ request()->routeIs('dashboard') ? 'bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/>
                        </svg>

                        {{ $isArabic ? 'لوحة التحكم' : 'Dashboard' }}
                    </a>

                    <a
                        href="{{ route('projects.index') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                        {{ request()->routeIs('projects.*') ? 'bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M4 7.5A2.5 2.5 0 016.5 5h3l2 2h6A2.5 2.5 0 0120 9.5v8a2.5 2.5 0 01-2.5 2.5h-11A2.5 2.5 0 014 17.5v-10z"/>
                        </svg>

                        {{ $isArabic ? 'المشاريع' : 'Projects' }}
                    </a>

                                   @if (Auth::user()->isPlatformAdmin())
                        <a
                            href="{{ route('platform-admin.dashboard') }}"
                            @click="mobileOpen = false"
                            class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                            {{ request()->routeIs('platform-admin.*') ? 'bg-amber-500/15 text-amber-300 ring-1 ring-amber-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                      d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>
                            </svg>

                            {{ $isArabic ? 'لوحة إدارة المنصة' : 'Platform Admin' }}
                        </a>
                    @endif

                </div>
            </div>

            {{-- Team --}}
            <div>
                <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">
                    {{ $isArabic ? 'إدارة الفريق' : 'Team' }}
                </p>

                <div class="space-y-1">

                    <a
                        href="{{ route('teams.index') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                        {{ request()->routeIs('teams.*') ? 'bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8zm10 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                        </svg>

                        {{ $isArabic ? 'أعضاء الفريق' : 'Team Members' }}

                    </a>

                    @php
                        $currentTeam = Auth::user()->currentTeam();
                        $canViewAuditLogs = $currentTeam
                            && Auth::user()->can('viewAuditLogs', $currentTeam);
                    @endphp

                    @if($canViewAuditLogs)
                        <a
                            href="{{ route('audit-logs.index') }}"
                            @click="mobileOpen = false"
                            class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                            {{ request()->routeIs('audit-logs.*') ? 'bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                      d="M9 5h6M9 9h6M9 13h4m-7 7h12a2 2 0 002-2V6a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>

                            {{ $isArabic ? 'سجلات التدقيق' : 'Audit Logs' }}
                        </a>
                    @endif

                </div>
            </div>

            {{-- Billing --}}

            <div>
                <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">
                    {{ $isArabic ? 'الفوترة' : 'Billing' }}
                </p>

                <div class="space-y-1">

                    <a
                        href="{{ route('subscriptions.index') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                        {{ request()->routeIs('subscriptions.*') ? 'bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M4 7h16M4 12h16M4 17h16M7 4v16"/>
                        </svg>

                        {{ $isArabic ? 'الاشتراكات' : 'Subscriptions' }}
                    </a>

                    <a
                        href="{{ route('invoices.index') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                        {{ request()->routeIs('invoices.*') ? 'bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M14 3v5h5M9 13h6M9 17h6"/>
                        </svg>

                        {{ $isArabic ? 'الفواتير' : 'Invoices' }}
                    </a>

                    <a
                        href="{{ route('plans.index') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                        {{ request()->routeIs('plans.*') ? 'bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M12 3l2.5 5.5L20 11l-5.5 2.5L12 19l-2.5-5.5L4 11l5.5-2.5L12 3z"/>
                        </svg>

                        {{ $isArabic ? 'الخطط والأسعار' : 'Plans & Pricing' }}
                    </a>

                </div>
            </div>

            {{-- Account --}}
            <div>
                <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">
                    {{ $isArabic ? 'الحساب' : 'Account' }}
                </p>

                <div class="space-y-1">

                    <a
                        href="{{ route('profile.edit') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition
                        {{ request()->routeIs('profile.*') ? 'bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">

                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0"/>
                        </svg>

                        {{ $isArabic ? 'الملف الشخصي' : 'Profile' }}
                    </a>

                </div>
            </div>

        </nav>

        {{-- Sidebar Footer --}}
        <div class="border-t border-white/10 p-4">
            <div class="rounded-xl bg-white/5 p-3">
                <p class="text-xs font-semibold text-white">NexaBill</p>
                <p class="mt-1 text-[11px] text-slate-500">
                    {{ $isArabic ? 'إدارة اشتراكاتك بسهولة' : 'Manage your business with ease' }}
                </p>
            </div>
        </div>

    </aside>

    {{-- Topbar --}}
    <header class="fixed inset-x-0 top-0 z-30 flex h-20 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur-xl transition-colors dark:border-slate-800 dark:bg-slate-900/90 sm:px-6 lg:ps-[284px]">

        <div class="flex items-center gap-3">

            <button
                type="button"
                @click="mobileOpen = true"
                class="rounded-xl border border-slate-200 p-2.5 text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800 lg:hidden"
                aria-label="{{ $isArabic ? 'فتح القائمة' : 'Open menu' }}">

                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div>
                <p class="text-xs font-medium text-slate-400">
                    {{ $isArabic ? 'مرحباً بعودتك' : 'Welcome back' }}
                </p>

                <p class="text-sm font-bold text-slate-800 dark:text-white sm:text-base">
                    {{ Auth::user()->name }}
                </p>
            </div>

        </div>

        <div class="flex items-center gap-2 sm:gap-3">

{{-- Notifications --}}
<a
    href="{{ route('notifications.index') }}"
    @click="mobileOpen = false"
    aria-label="{{ $isArabic ? 'الإشعارات' : 'Notifications' }}"
    title="{{ $isArabic ? 'الإشعارات' : 'Notifications' }}"
    class="relative rounded-xl border border-slate-200 p-2.5 transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800
    {{ request()->routeIs('notifications.*') ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300' : 'text-slate-600 dark:text-slate-300' }}">

    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
              d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 00-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 01-6 0"/>
    </svg>

    @if ($unreadNotificationsCount > 0)
        <span class="absolute -end-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-black text-white ring-2 ring-white dark:ring-slate-900">
            {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
        </span>
    @endif
</a>


            {{-- Theme Toggle --}}
            <button
                type="button"
                @click="$store.theme.toggle()"
                class="rounded-xl border border-slate-200 p-2.5 text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                :aria-label="$store.theme.current === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
                title="{{ $isArabic ? 'تغيير المظهر' : 'Toggle theme' }}">

                <svg x-show="$store.theme.current !== 'dark'" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="4" stroke-width="1.8"/>
                    <path stroke-linecap="round" stroke-width="1.8"
                          d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3l1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3l1.42-1.42"/>
                </svg>

                <svg x-show="$store.theme.current === 'dark'" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M20.5 15.5A8.5 8.5 0 018.5 3.5 8.5 8.5 0 1020.5 15.5z"/>
                </svg>
            </button>

            {{-- Language Switcher --}}
            <form method="POST" action="{{ route('locale.switch') }}">
                @csrf

                <input
                    type="hidden"
                    name="locale"
                    value="{{ $isArabic ? 'en' : 'ar' }}">

                <button
                    type="submit"
                    class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">

                    {{ $isArabic ? 'English' : 'العربية' }}
                </button>
            </form>

            {{-- User Menu --}}
            <div class="hidden sm:block">
                <x-dropdown align="right" width="48">

                    <x-slot name="trigger">
                        <button class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2 transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">

                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-xs font-bold text-indigo-700">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </span>

                            <span class="hidden text-sm font-semibold text-slate-700 dark:text-slate-200 md:block">
                                {{ Auth::user()->name }}
                            </span>

                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M6 9l6 6 6-6"/>
                            </svg>

                        </button>
                    </x-slot>

                    <x-slot name="content">

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ $isArabic ? 'الملف الشخصي' : 'Profile' }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button
                                type="submit"
                                class="block w-full px-4 py-2 text-start text-sm leading-5 text-slate-700 transition hover:bg-slate-100 focus:bg-slate-100 focus:outline-none dark:text-slate-200 dark:hover:bg-slate-800">

                                {{ $isArabic ? 'تسجيل الخروج' : 'Log Out' }}
                            </button>
                        </form>

                    </x-slot>

                </x-dropdown>
            </div>

        </div>
    </header>

    {{-- Mobile User Actions --}}
    <div
        x-cloak
        x-show="mobileOpen"
        x-transition
        class="fixed bottom-0 start-0 z-50 w-[260px] border-e border-slate-800 bg-slate-950 p-4 lg:hidden">

        <div class="mb-3 text-xs text-slate-400">
            {{ Auth::user()->email }}
        </div>

        <a
            href="{{ route('profile.edit') }}"
            @click="mobileOpen = false"
            class="block rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-white/10">

            {{ $isArabic ? 'الملف الشخصي' : 'Profile' }}
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button
                type="submit"
                class="mt-1 w-full rounded-lg px-3 py-2 text-start text-sm text-rose-300 transition hover:bg-white/10">

                {{ $isArabic ? 'تسجيل الخروج' : 'Log Out' }}
            </button>
        </form>

    </div>

</div>
