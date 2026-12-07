<x-app-layout>
    @php
        $isArabic = app()->getLocale() === 'ar';
    @endphp

    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-blue-600">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                NexaBill Platform Control
            </div>

            <h1 class="mt-2 text-2xl font-black text-slate-900 dark:text-white">
                {{ $isArabic ? 'لوحة إدارة المنصة' : 'Platform Admin Dashboard' }}
            </h1>

            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $isArabic ? 'نظرة شاملة على المستخدمين والفرق والاشتراكات والإيرادات.' : 'Overview of users, teams, subscriptions and revenue.' }}
            </p>
        </div>
    </x-slot>

    <div class="min-h-screen bg-slate-50/80 px-3 py-6 dark:bg-slate-950 sm:px-6 lg:px-8"
         dir="{{ $isArabic ? 'rtl' : 'ltr' }}">

        <div class="mx-auto max-w-7xl space-y-6">

            {{-- Users and Teams --}}
            <section>
                <h2 class="mb-3 text-lg font-black text-slate-900 dark:text-white">
                    {{ $isArabic ? 'المستخدمون والفرق' : 'Users & Teams' }}
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ([
                        ['label' => $isArabic ? 'إجمالي المستخدمين' : 'Total Users', 'value' => $stats['total_users'], 'color' => 'blue'],
                        ['label' => $isArabic ? 'مستخدمون جدد خلال 30 يومًا' : 'New Users (30 Days)', 'value' => $stats['new_users'], 'color' => 'indigo'],
                        ['label' => $isArabic ? 'إجمالي الفرق' : 'Total Teams', 'value' => $stats['total_teams'], 'color' => 'violet'],
                        ['label' => $isArabic ? 'فرق المؤسسات' : 'Organization Teams', 'value' => $stats['organization_teams'], 'color' => 'cyan'],
                    ] as $item)
                        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                            <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">
                                {{ $item['label'] }}
                            </p>
                            <p class="mt-3 text-3xl font-black text-slate-900 dark:text-white tabular-nums">
                                {{ number_format($item['value']) }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- Subscriptions --}}
            <section>
                <h2 class="mb-3 text-lg font-black text-slate-900 dark:text-white">
                    {{ $isArabic ? 'الاشتراكات' : 'Subscriptions' }}
                </h2>

               <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-6">
                    @foreach ([
                        ['label' => $isArabic ? 'نشطة' : 'Active', 'value' => $stats['active_subscriptions'], 'color' => 'emerald'],
                        ['label' => $isArabic ? 'تجريبية' : 'Trialing', 'value' => $stats['trialing_subscriptions'], 'color' => 'blue'],
                        ['label' => $isArabic ? 'متأخرة الدفع' : 'Past Due', 'value' => $stats['past_due_subscriptions'], 'color' => 'amber'],
                        ['label' => $isArabic ? 'ملغاة' : 'Canceled', 'value' => $stats['canceled_subscriptions'], 'color' => 'rose'],
                        ['label' => $isArabic ? 'ملغاة وما زالت فعّالة' : 'Canceled with Access', 'value' => $stats['canceled_with_access'], 'color' => 'amber'],
                        ['label' => $isArabic ? 'منتهية' : 'Expired', 'value' => $stats['expired_subscriptions'], 'color' => 'slate'],
                    ] as $item)
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                            <p class="text-xs font-bold text-slate-500 dark:text-slate-400">
                                {{ $item['label'] }}
                            </p>
                            <p class="mt-3 text-2xl font-black text-slate-900 dark:text-white tabular-nums">
                                {{ number_format($item['value']) }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>

           {{-- Invoices --}}
<section>
    <h2 class="mb-3 text-lg font-black text-slate-900 dark:text-white">
        {{ $isArabic ? 'الفواتير' : 'Invoices' }}
    </h2>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-6">
        @foreach ([
            ['label' => $isArabic ? 'إجمالي الفواتير' : 'Total Invoices', 'value' => $stats['total_invoices']],
            ['label' => $isArabic ? 'مدفوعة' : 'Paid', 'value' => $stats['paid_invoices']],
            ['label' => $isArabic ? 'معلّقة' : 'Pending', 'value' => $stats['pending_invoices']],
            ['label' => $isArabic ? 'غير مدفوعة' : 'Unpaid', 'value' => $stats['unpaid_invoices']],
            ['label' => $isArabic ? 'متأخرة' : 'Overdue', 'value' => $stats['overdue_invoices']],
            ['label' => $isArabic ? 'فاشلة' : 'Failed', 'value' => $stats['failed_invoices']],
        ] as $item)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">
                    {{ $item['label'] }}
                </p>
                <p class="mt-3 text-3xl font-black text-slate-900 dark:text-white tabular-nums">
                    {{ number_format($item['value']) }}
                </p>
            </article>
        @endforeach
    </div>
</section>

            {{-- Revenue --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <h2 class="text-lg font-black text-slate-900 dark:text-white">
                    {{ $isArabic ? 'الإيرادات حسب العملة' : 'Revenue by Currency' }}
                </h2>

                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ $isArabic ? 'إجمالي الفواتير المدفوعة، مع فصل كل عملة.' : 'Paid invoice totals, separated by currency.' }}
                </p>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($revenueByCurrency as $revenue)
                        <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800">
                            <p class="text-xs font-bold text-slate-500 dark:text-slate-400">
                                {{ strtoupper($revenue->currency) }}
                            </p>
                            <p class="mt-2 text-2xl font-black text-emerald-600 tabular-nums">
                                {{ number_format((float) $revenue->amount, 2) }}
                            </p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            {{ $isArabic ? 'لا توجد إيرادات مسجلة حتى الآن.' : 'No revenue recorded yet.' }}
                        </p>
                    @endforelse
                </div>
            </section>


                        {{-- Pending Manual Payments --}}
            <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm dark:border-amber-800 dark:bg-slate-900">
                <div class="flex flex-col gap-2 border-b border-amber-100 px-5 py-4 dark:border-amber-900 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-black text-slate-900 dark:text-white">
                            {{ $isArabic ? 'طلبات الدفع اليدوي عبر PayPal' : 'Manual PayPal Payment Requests' }}
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            {{ $isArabic ? 'طلبات تنتظر مراجعة وتأكيد استلام المبلغ.' : 'Requests awaiting payment verification.' }}
                        </p>
                    </div>

                    <span class="w-fit rounded-full bg-amber-100 px-3 py-1 text-xs font-black text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                        {{ $pendingManualPaymentRequests->count() }}
                        {{ $isArabic ? 'طلب معلّق' : 'Pending' }}
                    </span>
                </div>

                @forelse ($pendingManualPaymentRequests as $paymentRequest)
                    <div class="border-b border-slate-100 px-5 py-4 last:border-0 dark:border-slate-700">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div class="space-y-1">
                                <p class="font-black text-slate-900 dark:text-white">
                                    {{ $paymentRequest->team?->name ?? '—' }}
                                </p>

                                <p class="text-sm text-slate-600 dark:text-slate-300">
                                    {{ $paymentRequest->requester?->name ?? '—' }}
                                    <span class="text-slate-400">·</span>
                                    {{ $paymentRequest->requester?->email ?? '—' }}
                                </p>

                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $paymentRequest->planPrice?->plan?->name ?? '—' }}
                                    <span class="text-slate-400">·</span>
                                    {{ $paymentRequest->billing_interval === 'yearly'
                                        ? ($isArabic ? 'سنوي' : 'Yearly')
                                        : ($isArabic ? 'شهري' : 'Monthly') }}
                                </p>
                            </div>

                            <div class="text-start lg:text-end">
                                <p class="text-lg font-black text-slate-900 dark:text-white tabular-nums">
                                    {{ number_format((float) $paymentRequest->amount, 2) }}
                                    {{ strtoupper($paymentRequest->currency) }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $isArabic ? 'تاريخ الطلب:' : 'Requested:' }}
                                    {{ $paymentRequest->created_at?->format('Y-m-d H:i') }}
                                </p>

                                <span class="mt-2 inline-flex rounded-lg bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
                                    {{ $isArabic ? 'بانتظار التأكيد' : 'Awaiting Verification' }}
                                </span>
                            </div>
                                                    <form
                            method="POST"
                            action="{{ route('platform-admin.manual-payments.approve', $paymentRequest) }}"
                            class="mt-4 grid gap-3 border-t border-slate-100 pt-4 dark:border-slate-700"
                        >
                            @csrf

                            <textarea
                                name="admin_note"
                                rows="2"
                                maxlength="1000"
                                placeholder="{{ $isArabic ? 'ملاحظة المسؤول (اختياري)' : 'Admin note (optional)' }}"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            ></textarea>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="submit"
                                    class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700"
                                    onclick="return confirm('{{ $isArabic ? 'هل تحققت من استلام المبلغ وتريد تفعيل الاشتراك؟' : 'Have you verified the payment and want to activate this subscription?' }}')"
                                >
                                    {{ $isArabic ? 'تأكيد الدفع وتفعيل الاشتراك' : 'Confirm Payment & Activate' }}
                                </button>

                                <button
                                    type="submit"
                                    formaction="{{ route('platform-admin.manual-payments.reject', $paymentRequest) }}"
                                    class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-2.5 text-sm font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-300"
                                    onclick="return confirm('{{ $isArabic ? 'هل أنت متأكد من رفض طلب الدفع؟' : 'Are you sure you want to reject this payment request?' }}')"
                                >
                                    {{ $isArabic ? 'رفض الطلب' : 'Reject Request' }}
                                </button>
                            </div>
                        </form>
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ $isArabic ? 'لا توجد طلبات دفع معلّقة حالياً.' : 'No pending payment requests.' }}
                    </p>
                @endforelse
            </section>
            {{-- Recent Users --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                    <h2 class="font-black text-slate-900 dark:text-white">
                        {{ $isArabic ? 'أحدث المستخدمين' : 'Recent Users' }}
                    </h2>
                </div>

                @forelse ($recentUsers as $user)
                    <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 last:border-0 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ $user->name }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $user->email }}
                            </p>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $user->created_at?->format('Y-m-d') }}
                        </p>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">
                        {{ $isArabic ? 'لا يوجد مستخدمون.' : 'No users found.' }}
                    </p>
                @endforelse
            </section>

            {{-- Recent Subscriptions --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                    <h2 class="font-black text-slate-900 dark:text-white">
                        {{ $isArabic ? 'أحدث الاشتراكات' : 'Recent Subscriptions' }}
                    </h2>
                </div>

                @forelse ($recentSubscriptions as $subscription)
                    <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 last:border-0 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ $subscription->team?->name ?? '—' }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $subscription->created_at?->format('Y-m-d') }}
                            </p>
                        </div>

                        <span class="w-fit rounded-lg bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                            {{ ucfirst(str_replace('_', ' ', $subscription->status)) }}
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">
                        {{ $isArabic ? 'لا توجد اشتراكات.' : 'No subscriptions found.' }}
                    </p>
                @endforelse
            </section>

            {{-- Recent Invoices --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                    <h2 class="font-black text-slate-900 dark:text-white">
                        {{ $isArabic ? 'أحدث الفواتير' : 'Recent Invoices' }}
                    </h2>
                </div>

                @forelse ($recentInvoices as $invoice)
                    <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 last:border-0 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ $invoice->invoice_number ?? ('#' . $invoice->id) }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $invoice->team?->name ?? '—' }}
                            </p>
                        </div>

                        <div class="text-start sm:text-end">
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ number_format((float) $invoice->total, 2) }}
                                {{ strtoupper($invoice->currency) }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ ucfirst($invoice->status) }}
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">
                        {{ $isArabic ? 'لا توجد فواتير.' : 'No invoices found.' }}
                    </p>
                @endforelse
            </section>

            <footer class="pb-2 text-center text-xs text-slate-400">
                © {{ date('Y') }} NexaBill — Platform Administration
            </footer>

        </div>
    </div>
</x-app-layout>