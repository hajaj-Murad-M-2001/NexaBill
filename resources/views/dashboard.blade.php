<x-app-layout>
    @php
        $isArabic = app()->getLocale() === 'ar';
        $currentFilter = request()->get('time_filter', 'this_month');
    @endphp

    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-blue-600">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    NexaBill Workspace
                </div>

                <h1 class="mt-2 text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">
                    {{ $isArabic ? 'لوحة التحكم' : 'Dashboard' }}
                </h1>

                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $isArabic ? 'نظرة شاملة على نشاط فريقك واشتراكاتك.' : 'An overview of your team activity and subscription.' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <!-- 5. فلتر زمني معرب بالكامل -->
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center">
                    <select name="time_filter" onchange="this.form.submit()" class="rounded-xl border-slate-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 px-3 py-2.5 text-xs font-bold text-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="this_month" {{ $currentFilter === 'this_month' ? 'selected' : '' }}>{{ $isArabic ? 'هذا الشهر' : 'This Month' }}</option>
                        <option value="last_30_days" {{ $currentFilter === 'last_30_days' ? 'selected' : '' }}>{{ $isArabic ? 'آخر ٣٠ يومًا' : 'Last 30 Days' }}</option>
                        <option value="custom" {{ $currentFilter === 'custom' ? 'selected' : '' }}>{{ $isArabic ? 'فترة مخصصة' : 'Custom Period' }}</option>
                    </select>
                </form>

                <a href="{{ route('plans.index') }}"
   class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-lg shadow-blue-600/20 transition hover:-translate-y-0.5 hover:bg-blue-700">
    <span>{{ $isArabic ? 'إضافة اشتراك' : 'Add Subscription' }}</span>
    <span aria-hidden="true">{{ $isArabic ? '←' : '→' }}</span>
</a>
            </div>
        </div>
    </x-slot>

    <div class="min-h-screen bg-slate-50/80 px-3 py-6 sm:px-6 lg:px-8 overflow-x-hidden" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
        <div class="mx-auto max-w-7xl space-y-6">

            {{-- 1 & 2. بانر داكن مقصّر ومرتب (اسم الفريق، الخطة، حالة الاشتراك) مع زر واحد بارز --}}
            <section class="relative isolate overflow-hidden rounded-2xl bg-slate-950 px-5 py-5 text-white shadow-lg sm:px-8 sm:py-6">
                <div class="absolute -end-16 -top-24 -z-10 h-48 w-48 rounded-full bg-blue-500/20 blur-2xl"></div>

                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            <span class="text-xs font-bold uppercase tracking-wider text-blue-300">
                                {{ $isArabic ? 'مساحة العمل الحالية' : 'CURRENT WORKSPACE' }}
                            </span>
                        </div>

                        <h2 class="mt-1 break-words text-xl font-black tracking-tight sm:text-2xl">
                            {{ $team->name }}
                        </h2>

                        <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-slate-300">
                           <div>
    <span class="text-slate-400">{{ $isArabic ? 'الخطة:' : 'Plan:' }}</span>
    <span class="font-bold text-white">
        @if ($subscription?->plan?->slug === 'free')
            {{ $isArabic ? 'الخطة المجانية' : 'Free Plan' }}
        @elseif ($subscription?->plan)
            {{ $subscription->plan->name }}
        @else
            {{ $isArabic ? 'لا توجد خطة محددة' : 'No Plan Selected' }}
        @endif
    </span>
</div>
                            <span class="text-slate-600">•</span>
                            <div>
                                <span class="text-slate-400">{{ $isArabic ? 'الحالة:' : 'Status:' }}</span>
                                <span class="font-bold text-emerald-400">{{ ucfirst($subscription?->status ?? 'active') }}</span>
                            </div>
                            @if(isset($subscription?->ends_at))
                            <span class="text-slate-600">•</span>
                            <div>
                                <span class="text-slate-400">{{ $isArabic ? 'التجديد:' : 'Renews:' }}</span>
                                <span class="font-bold text-white">{{ $subscription->ends_at->format('Y-m-d') }}</span>
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- زر واحد بارز لإدارة الخطة (بدون تكرار) --}}
                    <div>
                        <a href="{{ route('subscriptions.index') }}" class="inline-flex items-center justify-center rounded-xl bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                            {{ $isArabic ? 'إدارة الخطة والاشتراك' : 'Manage Plan' }}
                        </a>
                    </div>
                </div>
            </section>

            {{-- 3. ترتيب البطاقات حسب الأهمية: المتأخرة، المستحقة/المعلقة، المدفوعة، ثم المشاريع --}}
            <section>
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-black text-slate-900 dark:text-white sm:text-lg">
                            {{ $isArabic ? 'ملخص النشاط والمتابعة' : 'Activity & Follow-up Overview' }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $isArabic ? 'مؤشرات أداء الفريق والمطالبات المالية العاجلة' : 'Key team metrics and urgent alerts' }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {{-- 1. الفواتير المتأخرة (الأهمية الأولى) --}}
                    <article class="group rounded-2xl border border-rose-200/80 bg-rose-50/40 p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 3"/>
                                </svg>
                            </div>
                            <span class="rounded-lg bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">
                                {{ $isArabic ? 'تتطلب متابعة' : 'Overdue' }}
                            </span>
                        </div>
                        <div class="mt-4 space-y-1">
    @forelse(($invoiceAmountsByStatus['overdue'] ?? collect()) as $currencyTotal)
        <p class="text-xl font-black tracking-tight text-rose-900 tabular-nums">
            {{ number_format((float) $currencyTotal->amount, 2) }}
            <span class="text-xs font-medium">{{ strtoupper($currencyTotal->currency) }}</span>
        </p>
    @empty
        <p class="text-xl font-black text-rose-900 tabular-nums">0.00</p>
    @endforelse
</div>
                        <p class="mt-0.5 text-xs text-rose-700 font-medium">
                            {{ ($stats['overdue_invoices'] ?? 0) }} {{ $isArabic ? 'فواتير متأخرة' : 'overdue invoices' }}
                        </p>
                        <a href="{{ route('invoices.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-rose-700 transition hover:text-rose-900">
                            {{ $isArabic ? 'متابعة المتأخرات' : 'Review overdue' }}
                            <span aria-hidden="true">{{ $isArabic ? '←' : '→' }}</span>
                        </a>
                    </article>

                    {{-- 2. الفواتير المعلقة / قيد الانتظار --}}
                    <article class="group rounded-2xl border border-slate-200/80 bg-white dark:border-slate-700 dark:bg-slate-900 p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                </svg>
                            </div>
                            <span class="rounded-lg bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">
                                {{ $isArabic ? 'معلقة' : 'Pending' }}
                            </span>
                        </div>
                        <div class="mt-4 space-y-1">
    <p class="text-2xl font-black tracking-tight text-slate-900 dark:text-white tabular-nums">
        {{ $stats['pending_invoices'] }}
    </p>

    @forelse($pendingAmountsByCurrency as $currencyTotal)
        <p class="text-sm font-bold text-slate-700 tabular-nums">
            {{ number_format((float) $currencyTotal->amount, 2) }}
            <span class="text-xs font-medium">{{ strtoupper($currencyTotal->currency) }}</span>
        </p>
    @empty
        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">0.00</p>
    @endforelse
</div>

<p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400
">
    {{ $isArabic ? 'الفواتير قيد الانتظار' : 'Awaiting payment' }}
</p>
                        <a href="{{ route('invoices.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 transition hover:text-blue-800">
                            {{ $isArabic ? 'متابعة الفواتير' : 'Review invoices' }}
                            <span aria-hidden="true">{{ $isArabic ? '←' : '→' }}</span>
                        </a>
                    </article>

                    {{-- 3. الفواتير المدفوعة --}}
                    <article class="group rounded-2xl border border-slate-200/80 bg-white dark:border-slate-700 dark:bg-slate-900 p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M12 3v18M17 7H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                                </svg>
                            </div>
                            <span class="rounded-lg bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">
                                {{ $isArabic ? 'مدفوعة' : 'Paid' }}
                            </span>
                        </div>
                        <div class="mt-4 space-y-1">
    <p class="text-2xl font-black tracking-tight text-slate-900 dark:text-white tabular-nums">
        {{ $stats['paid_invoices'] }}
    </p>

    @forelse(($invoiceAmountsByStatus['paid'] ?? collect()) as $currencyTotal)
        <p class="text-sm font-bold text-slate-700 tabular-nums">
            {{ number_format((float) $currencyTotal->amount, 2) }}
            <span class="text-xs font-medium">{{ strtoupper($currencyTotal->currency) }}</span>
        </p>
    @empty
        <p class="text-sm font-medium text-slate-500">0.00</p>
    @endforelse
</div>

<p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
    {{ $isArabic ? 'إجمالي الفواتير المدفوعة' : 'Total paid invoices' }}
</p>


                        <a href="{{ route('invoices.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 transition hover:text-blue-800">
                            {{ $isArabic ? 'عرض الفواتير' : 'View invoices' }}
                            <span aria-hidden="true">{{ $isArabic ? '←' : '→' }}</span>
                        </a>
                    </article>

                    <article class="group rounded-2xl border border-slate-200/80 bg-white dark:border-slate-700 dark:bg-slate-900 p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow">
    <div class="flex items-start justify-between gap-3">
        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <rect x="3" y="4" width="18" height="17" rx="3"/>
                <path d="M16 2v4M8 2v4M3 10h18M8 14h3"/>
            </svg>
        </div>

        <span class="rounded-lg bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-600">
            {{ $isArabic ? 'التجديدات' : 'Renewals' }}
        </span>
    </div>

    <p class="mt-4 text-2xl font-black tracking-tight text-slate-900 dark:text-white tabular-nums">
        {{ $upcomingRenewalsCount }}
    </p>

    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
        {{ $isArabic ? 'تجديدات خلال 30 يومًا' : 'Renewals within 30 days' }}
    </p>

    <a href="{{ route('subscriptions.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 transition hover:text-blue-800">
        {{ $isArabic ? 'عرض الاشتراكات' : 'View subscriptions' }}
        <span aria-hidden="true">{{ $isArabic ? '←' : '→' }}</span>
    </a>
</article>
                </div>
            </section>
            {{-- Upcoming Renewals --}}
<section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white dark:border-slate-700 dark:bg-slate-900 shadow-sm">
    <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
<h2 class="text-base font-black text-slate-900 dark:text-white sm:text-lg">
             {{ $isArabic ? 'التجديدات القادمة' : 'Upcoming Renewals' }}
        </h2>
        <p class="text-xs text-slate-500 dark:text-slate-400">
            {{ $isArabic ? 'الاشتراكات التي تنتهي خلال 30 يومًا' : 'Subscriptions ending within 30 days' }}
        </p>
    </div>

    @forelse($upcomingRenewals as $renewal)
        <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 last:border-0 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <p class="font-bold text-slate-900 dark:text-white">
                    {{ $renewal->planPrice?->plan?->name ?? ($isArabic ? 'خطة غير محددة' : 'Unknown plan') }}
                </p>

                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ $isArabic ? 'تاريخ التجديد:' : 'Renewal date:' }}
                    {{ $renewal->ends_at?->format('Y-m-d') ?? '—' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 sm:justify-end">
                <span class="text-sm font-black text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((float) ($renewal->planPrice?->price ?? 0), 2) }}
                    {{ strtoupper($renewal->planPrice?->currency ?? '') }}
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        / {{ $renewal->planPrice?->billing_interval === 'yearly'
                            ? ($isArabic ? 'سنوي' : 'year')
                            : ($isArabic ? 'شهري' : 'month') }}
                    </span>
                </span>

                <span class="rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $renewal->statusColorClasses() }}">
                    {{ $isArabic ? $renewal->statusLabel() : ucfirst(str_replace('_', ' ', $renewal->status)) }}
                </span>
            </div>
        </div>
    @empty
        <div class="px-4 py-8 text-center sm:px-6">
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
                {{ $isArabic ? 'لا توجد تجديدات قادمة' : 'No upcoming renewals' }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ $isArabic ? 'لا توجد اشتراكات تنتهي خلال 30 يومًا.' : 'No subscriptions are ending within the next 30 days.' }}
            </p>
        </div>
    @endforelse
</section>

            {{-- 4, 5 & 6. جدول أحدث الفواتير / أو حالة فارغة مختصرة ومضبوطة للجوال تفادياً للتمرير الأفقي --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white dark:border-slate-700 dark:bg-slate-900">
                <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="text-base font-black text-slate-900 dark:text-white sm:text-lg">
                            {{ $isArabic ? 'أحدث الفواتير' : 'Recent invoices' }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $isArabic ? 'سجل الفواتير والمدفوعات الأخيرة' : 'Latest billing and invoice records' }}
                        </p>
                    </div>

                    <a href="{{ route('invoices.index') }}"
                       class="inline-flex items-center gap-1.5 self-start rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-blue-50 sm:self-auto">
                        {{ $isArabic ? 'جميع الفواتير' : 'All invoices' }}
                        <span aria-hidden="true">{{ $isArabic ? '←' : '→' }}</span>
                    </a>
                </div>

                @if ($recentInvoices->isEmpty())
                    <div class="px-6 py-10 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h5M9 13h6M9 17h6"/>
                            </svg>
                        </div>
                        <h3 class="mt-3 text-sm font-bold text-slate-800">
                            {{ $isArabic ? 'لا توجد فواتير نشطة حتى الآن' : 'No invoices yet' }}
                        </h3>
                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500 dark:text-slate-400">
                            {{ $isArabic ? 'ابدأ بإنشاء أول فاتورة لتتبع مدفوعات العملاء بسهولة.' : 'Create your first invoice to track payments.' }}
                        </p>
                        <div class="mt-4">
                            <a href="{{ route('invoices.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow transition hover:bg-blue-700">
                                {{ $isArabic ? '+ إنشاء أول فاتورة' : 'View invoices' }}
                            </a>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto w-full">
                        <table class="w-full text-start divide-y divide-slate-100 text-xs sm:text-sm">
                            <thead class="bg-slate-50/80 text-slate-500 dark:bg-slate-800 dark:text-slate-400 font-bold uppercase tracking-wide">
                                <tr>
                                    <th scope="col" class="px-4 py-3.5 text-start sm:px-6">{{ $isArabic ? 'العميل' : 'Customer' }}</th>
                                    <th scope="col" class="px-4 py-3.5 text-start">{{ $isArabic ? 'رقم الفاتورة' : 'Invoice #' }}</th>
                                    <th scope="col" class="px-4 py-3.5 text-start">{{ $isArabic ? 'الحالة' : 'Status' }}</th>
                                    <th scope="col" class="px-4 py-3.5 text-start">{{ $isArabic ? 'المبلغ' : 'Total' }}</th>
                                    <th scope="col" class="px-4 py-3.5 text-start sm:px-6">{{ $isArabic ? 'التاريخ' : 'Date' }}</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-50 text-slate-700 dark:divide-slate-700 dark:text-slate-300">
                                @foreach ($recentInvoices as $invoice)
                                    <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/70">
                                        <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900 dark:text-white sm:px-6">
                                            {{ $invoice->customer_name ?? $invoice->user?->name ?? ($isArabic ? 'عميل عام' : 'General') }}
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3 font-bold text-slate-900 dark:text-white">
                                            {{ $invoice->invoice_number ?? ('#' . $invoice->id) }}
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3">
                                            @php
                                                $statusStyles = [
                                                    'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/10',
                                                    'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/10',
                                                    'open' => 'bg-sky-50 text-sky-700 ring-sky-600/10',
                                                    'overdue' => 'bg-rose-50 text-rose-700 ring-rose-600/10',
                                                    'failed' => 'bg-rose-50 text-rose-700 ring-rose-600/10',
                                                    'void' => 'bg-slate-100 text-slate-700 ring-slate-600/10',
                                                ];
                                                $statusClass = $statusStyles[$invoice->status] ?? 'bg-slate-100 text-slate-700 ring-slate-600/10';
                                                $statusLabel = $isArabic
                                                    ? match ($invoice->status) {
                                                        'paid' => 'مدفوعة ✓',
                                                        'pending' => 'قيد الانتظار ⏳',
                                                        'open' => 'مفتوحة 📂',
                                                        'overdue' => 'متأخرة ⚠️',
                                                        'failed' => 'فشلت ❌',
                                                        default => $invoice->status,
                                                      }
                                                    : ucfirst(str_replace('_', ' ', $invoice->status));
                                            @endphp
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset {{ $statusClass }}">
                                                {{ $statusLabel }}
                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-800 dark:text-slate-100">
                                            {{ number_format((float) $invoice->total, 2) }}
                                            <span class="ms-0.5 text-[10px] text-slate-400">{{ strtoupper($invoice->currency ?? 'USD') }}</span>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3 text-slate-500 dark:text-slate-400 sm:px-6 text-xs">
                                            {{ $invoice->due_date?->format('Y-m-d') ?? $invoice->created_at?->format('Y-m-d') ?? '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <footer class="pb-2 text-center text-xs text-slate-400">
                © {{ date('Y') }} NexaBill.Murad-MOhd2019 {{ $isArabic ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}
            </footer>

        </div>
    </div>
</x-app-layout>