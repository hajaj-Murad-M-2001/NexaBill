<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-black text-gray-900 leading-tight">
                    سجل الفواتير
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    راجع فواتير وعمليات الدفع الخاصة بفريقك.
                </p>
            </div>

            <a href="{{ route('subscriptions.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white border border-gray-200 text-sm font-bold text-gray-700 hover:bg-gray-50 transition">
                العودة للاشتراكات
            </a>
        </div>
    </x-slot>

    <div class="min-h-screen bg-gray-50/70 py-8" dir="rtl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Summary --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                    <p class="text-sm font-semibold text-gray-500">إجمالي الفواتير</p>
                    <p class="mt-3 text-3xl font-black text-gray-900">
                        {{ $invoices->total() }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                    <p class="text-sm font-semibold text-gray-500">الفواتير المدفوعة</p>
                    <p class="mt-3 text-3xl font-black text-emerald-600">
                        {{ $invoices->getCollection()->where('status', 'paid')->count() }}
                    </p>
                    <p class="mt-1 text-xs text-gray-400">في الصفحة الحالية</p>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                    <p class="text-sm font-semibold text-gray-500">الفواتير المفتوحة</p>
                    <p class="mt-3 text-3xl font-black text-amber-600">
                        {{ $invoices->getCollection()->whereIn('status', ['pending', 'open'])->count() }}
                    </p>
                    <p class="mt-1 text-xs text-gray-400">في الصفحة الحالية</p>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                    <p class="text-sm font-semibold text-gray-500">الفواتير المتأخرة</p>
                    <p class="mt-3 text-3xl font-black text-rose-600">
                        {{ $invoices->getCollection()->where('status', 'overdue')->count() }}
                    </p>
                    <p class="mt-1 text-xs text-gray-400">في الصفحة الحالية</p>
                </div>
            </div>

            {{-- Invoice table --}}
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-lg font-black text-gray-900">جميع الفواتير</h3>
                        <p class="text-sm text-gray-500 mt-1">
                            فريق: {{ $team->name }}
                        </p>
                    </div>

                    <span class="text-xs font-bold text-gray-500 bg-gray-100 px-3 py-2 rounded-xl">
                        {{ $invoices->total() }} فاتورة
                    </span>
                </div>

                @if ($invoices->isEmpty())
                    <div class="py-16 px-6 text-center">
                        <div class="mx-auto w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                      d="M9 14h6m-6 4h6M9 6h6m2 14H7a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v12a2 2 0 01-2 2z"/>
                            </svg>
                        </div>

                        <h4 class="mt-4 text-base font-black text-gray-900">
                            لا توجد فواتير حتى الآن
                        </h4>
                        <p class="mt-2 text-sm text-gray-500">
                            ستظهر فواتير فريقك هنا عند إنشائها.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500">رقم الفاتورة</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500">تاريخ الإصدار</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500">تاريخ الاستحقاق</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500">المبلغ</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500">الحالة</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500">تاريخ الدفع</th>
                                </tr>
                                @if ($canManageBilling)
    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500">الإجراءات</th>
@endif
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @foreach ($invoices as $invoice)
                                    @php
                                        $statusStyles = [
                                            'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                                            'pending' => 'bg-amber-50 text-amber-700 border-amber-100',
                                            'open' => 'bg-blue-50 text-blue-700 border-blue-100',
                                            'overdue' => 'bg-rose-50 text-rose-700 border-rose-100',
                                            'failed' => 'bg-rose-50 text-rose-700 border-rose-100',
                                            'refunded' => 'bg-purple-50 text-purple-700 border-purple-100',
                                            'void' => 'bg-gray-100 text-gray-600 border-gray-200',
                                        ];

                                        $statusLabels = [
                                            'paid' => 'مدفوعة',
                                            'pending' => 'قيد الانتظار',
                                            'open' => 'مفتوحة',
                                            'overdue' => 'متأخرة',
                                            'failed' => 'فاشلة',
                                            'refunded' => 'مستردة',
                                            'void' => 'ملغاة',
                                        ];
                                    @endphp

                                    <tr class="hover:bg-gray-50/80 transition">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="text-sm font-black text-gray-900">
                                                {{ $invoice->invoice_number ?? '—' }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                            {{ $invoice->created_at?->translatedFormat('d F Y') ?? '—' }}
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                            {{ $invoice->due_date?->translatedFormat('d F Y') ?? '—' }}
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="text-sm font-black text-gray-900">
                                                {{ number_format((float) $invoice->total, 2) }}
                                            </span>
                                            <span class="text-xs font-semibold text-gray-500">
                                                {{ strtoupper($invoice->currency) }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full border text-xs font-bold {{ $statusStyles[$invoice->status] ?? 'bg-gray-100 text-gray-600 border-gray-200' }}">
                                                {{ $statusLabels[$invoice->status] ?? $invoice->status }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                            {{ $invoice->paid_at?->translatedFormat('d F Y') ?? '—' }}
                                        </td>
                                        @if ($canManageBilling)
    <td class="px-6 py-4 whitespace-nowrap">
        @if ($invoice->pdf_path)
            <a href="{{ route('invoices.download', $invoice->id) }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 hover:bg-indigo-100 transition">
                تنزيل PDF
            </a>
        @else
            <span class="text-xs text-gray-400">غير متاح</span>
        @endif
    </td>
@endif
                                    </tr>

                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-5 border-t border-gray-100">
                        {{ $invoices->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>