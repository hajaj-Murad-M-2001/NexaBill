
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-black text-gray-900 leading-tight">
                    مركز الإشعارات
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    تابع تنبيهات الاشتراكات والاستهلاك والمدفوعات الخاصة بك.
                </p>
            </div>

            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-700 transition">
                        تحديد الكل كمقروء
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="min-h-screen bg-gray-50/70 py-8" dir="rtl">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">

                <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-black text-gray-900">
                            جميع الإشعارات
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $notifications->total() }} إشعار
                        </p>
                    </div>

                    <span class="text-xs font-bold bg-indigo-50 text-indigo-700 px-3 py-2 rounded-xl">
                        {{ auth()->user()->unreadNotifications()->count() }} غير مقروء
                    </span>
                </div>

                @forelse ($notifications as $notification)
                    @php
                        $data = $notification->data;

                        $title = $data['title']
                            ?? match ($notification->type) {
                                \App\Notifications\FeatureUsageWarning::class => 'تنبيه بشأن استهلاك إحدى الميزات',
                                \App\Notifications\PaymentFailedNotification::class => 'فشل تجديد الاشتراك',
                                default => 'إشعار جديد',
                            };

                        $description = match ($notification->type) {
                            \App\Notifications\FeatureUsageWarning::class =>
                                'وصل استهلاك ميزة '.($data['feature_name'] ?? 'إحدى الميزات')
                                .' إلى '.($data['percentage'] ?? 0).'% من الحد المسموح.',
                            \App\Notifications\PaymentFailedNotification::class =>
                                'تعذّر تجديد الاشتراك. يرجى مراجعة وسيلة الدفع.',
                            default => $data['message'] ?? 'لديك إشعار جديد.',
                        };
                    @endphp

                    <div class="p-6 border-b border-gray-100 last:border-b-0
                        {{ $notification->read_at ? 'bg-white' : 'bg-indigo-50/40' }}">

                        <div class="flex items-start gap-4">
                            <div class="shrink-0 w-11 h-11 rounded-2xl flex items-center justify-center
                                {{ $notification->read_at ? 'bg-gray-100 text-gray-500' : 'bg-indigo-100 text-indigo-600' }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                     viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          stroke-width="1.8"
                                          d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 00-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 01-6 0"/>
                                </svg>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-black text-gray-900">
                                        {{ $title }}
                                    </h4>

                                    @unless ($notification->read_at)
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"
                                              title="غير مقروء"></span>
                                    @endunless
                                </div>

                                <p class="mt-2 text-sm text-gray-600 leading-7">
                                    {{ $description }}
                                </p>

                                <p class="mt-3 text-xs text-gray-400">
                                    {{ $notification->created_at->diffForHumans() }}
                                </p>
                            </div>

                            @unless ($notification->read_at)
                                <form method="POST"
                                      action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                            class="shrink-0 text-xs font-bold text-indigo-600 hover:text-indigo-800 transition">
                                        تحديد كمقروء
                                    </button>
                                </form>
                            @endunless
                        </div>
                    </div>
                @empty
                    <div class="py-16 px-6 text-center">
                        <div class="mx-auto w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      stroke-width="1.8"
                                      d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 00-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 01-6 0"/>
                            </svg>
                        </div>

                        <h4 class="mt-4 text-base font-black text-gray-900">
                            لا توجد إشعارات حتى الآن
                        </h4>
                        <p class="mt-2 text-sm text-gray-500">
                            ستظهر إشعارات حسابك هنا عند وصولها.
                        </p>
                    </div>
                @endforelse

                @if ($notifications->hasPages())
                    <div class="p-5 border-t border-gray-100">
                        {{ $notifications->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
