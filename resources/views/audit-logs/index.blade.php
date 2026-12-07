<x-app-layout>
    @php
        $isArabic = app()->getLocale() === 'ar';
    @endphp

    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-black text-slate-900 dark:text-white">
                    {{ $isArabic ? 'سجل التدقيق' : 'Audit Logs' }}
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $isArabic ? 'سجل أنشطة وتغييرات فريقك.' : 'Track your team activities and changes.' }}
                </p>
            </div>

            <span class="w-fit rounded-xl bg-blue-50 px-4 py-2 text-sm font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                {{ $team->name }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-black text-slate-900 dark:text-white">
                            {{ $isArabic ? 'أنشطة الفريق' : 'Team Activity' }}
                        </h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {{ $isArabic ? 'أحدث العمليات المسجلة داخل الفريق.' : 'Latest recorded team activities.' }}
                        </p>
                    </div>

                    <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        {{ $logs->total() }} {{ $isArabic ? 'سجل' : 'records' }}
                    </span>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[700px] text-start">
                        <thead>
                            <tr class="border-b border-slate-200 text-xs font-bold text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                <th class="px-4 py-3">{{ $isArabic ? 'العملية' : 'Action' }}</th>
                                <th class="px-4 py-3">{{ $isArabic ? 'المستخدم' : 'User' }}</th>
                                <th class="px-4 py-3">{{ $isArabic ? 'التفاصيل' : 'Details' }}</th>
                                <th class="px-4 py-3">{{ $isArabic ? 'التاريخ' : 'Date' }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($logs as $log)
                                <tr class="text-sm">
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                            {{ str_replace('_', ' ', $log->action) }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-4">
                                        <p class="font-bold text-slate-900 dark:text-white">
                                            {{ $log->user?->name ?? ($isArabic ? 'مستخدم محذوف' : 'Deleted user') }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            {{ $log->user?->email ?? '—' }}
                                        </p>
                                    </td>

                                    <td class="max-w-sm px-4 py-4 text-slate-600 dark:text-slate-300">
                                        {{ $log->description ?? '—' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-500 dark:text-slate-400">
                                        {{ $log->created_at?->format('Y-m-d H:i') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-12 text-center">
                                        <p class="font-bold text-slate-700 dark:text-slate-300">
                                            {{ $isArabic ? 'لا توجد سجلات تدقيق حتى الآن.' : 'No audit logs found yet.' }}
                                        </p>
                                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                                            {{ $isArabic ? 'ستظهر هنا أنشطة الفريق عند تسجيلها.' : 'Team activities will appear here when recorded.' }}
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="mt-5 border-t border-slate-100 pt-5 dark:border-slate-700">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
