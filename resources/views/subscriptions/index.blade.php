<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-black leading-tight text-slate-900 dark:text-white">
                    {{ __('إدارة الاشتراكات والاستهلاك') }}
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">نظام إدارة الميزات والتجديد الآلي الخاص بحسابك</p>
            </div>
            <div class="flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-indigo-600 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-indigo-400">
                <span class="w-2 h-2 rounded-full bg-indigo-600 animate-pulse"></span>
                حساب مطور مُفعّل
            </div>
        </div>
    </x-slot>

    <div class="min-h-screen bg-slate-50/70 py-10 transition-colors duration-200 dark:bg-slate-950" dir="rtl">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- تنبيهات النجاح والخطأ --}}
            @if (session('success'))
                <div class="mb-4 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 shadow-sm dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0 fill-currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 shadow-sm dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                    <span class="font-medium">{{ session('error') }}</span>
                </div>
            @endif

            {{-- تنبيه فشل الدفع، والفريق لسا ضمن فترة السماح --}}
            @if ($team && $team->isInGracePeriod())
                <div class="flex flex-col gap-4 rounded-2xl border border-rose-200 bg-rose-50/80 p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-rose-900/70 dark:bg-rose-950/30">
                    <span class="text-sm leading-7 text-rose-800 dark:text-rose-200">
                        تعذّر تجديد اشتراكك لأن عملية الدفع فشلت.
                        @if ($team->graceEndsAt())
                            بتقدر تستمر باستخدام خطتك لحد <strong>{{ $team->graceEndsAt()->translatedFormat('d F Y') }}</strong>، وبعدها بيتوقف الوصول إذا ما انحدّثت وسيلة الدفع.
                        @endif
                    </span>
                    @if ($hasBillingAccount)
                        <a href="{{ route('billing.portal') }}" class="rounded-2xl border border-indigo-200 bg-indigo-50/80 p-5 text-sm leading-7 text-indigo-800 shadow-sm dark:border-indigo-900/70 dark:bg-indigo-950/30 dark:text-indigo-200">
                            تحديث وسيلة الدفع
                        </a>
                    @endif
                </div>
            @endif

            {{-- تنبيه فترة تجريبية مجانية --}}
            @if ($activeSubscription && $activeSubscription->status === 'trialing' && $activeSubscription->trial_ends_at)
                <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200 text-sm text-indigo-800 shadow-sm">
                    أنت حالياً بالفترة التجريبية المجانية، وبتنتهي بتاريخ
                    <strong>{{ $activeSubscription->trial_ends_at->translatedFormat('d F Y') }}</strong>.
                    بعدها بتنحسب أول دفعة تلقائياً إلا إذا ألغيت الاشتراك قبل هيك التاريخ.
                </div>
            @endif

            {{-- تنبيه الاشتراك ملغي وضمن فترته المدفوعة --}}
            @if ($activeSubscription && $activeSubscription->onGracePeriod())
                <div class="flex flex-col gap-4 rounded-2xl border border-amber-200 bg-amber-50/80 p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-amber-900/70 dark:bg-amber-950/30">
                    <span class="text-sm leading-7 text-amber-800 dark:text-amber-200">
                        تم إلغاء اشتراكك، وراح ينتهي بتاريخ
                        <strong>{{ $activeSubscription->ends_at->translatedFormat('d F Y') }}</strong>.
                        بتقدر تستمر باستخدام كل ميزات خطتك لحد هيك التاريخ.
                    </span>
                    <form action="{{ route('subscriptions.resume') }}" method="POST">
                        @csrf
                        <button type="submit" class="whitespace-nowrap rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-amber-700">
                            استئناف الاشتراك
                        </button>
                    </form>
                </div>
            @endif

            {{-- فريق عنده حساب دفع بس بدون اشتراك فعّال --}}
            @if (! $activeSubscription && $hasBillingAccount)
                <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-slate-700 dark:bg-slate-900">
                    <span class="text-sm leading-7 text-slate-600 dark:text-slate-300">بتقدر تراجع فواتيرك وتحدّث وسيلة الدفع من بوابة العملاء.</span>
                    <a href="{{ route('billing.portal') }}" class="whitespace-nowrap rounded-xl bg-indigo-600 px-5 py-2.5 text-center text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
                        إدارة الدفع والفواتير
                    </a>
                </div>
            @endif

            {{-- قسم عرض لوحة الاستهلاك الحالي --}}
            @if ($activeSubscription)
                <div class="relative overflow-hidden rounded-3xl border border-slate-200 bg-white p-6 shadow-sm transition-colors duration-200 dark:border-slate-700 dark:bg-slate-900 md:p-8">
                    <div class="absolute right-0 top-0 h-full w-1.5 bg-indigo-600"></div>

                    <div class="mb-8 flex flex-col items-start justify-between gap-4 border-b border-slate-200 pb-6 dark:border-slate-700 md:flex-row md:items-center">
                        <div>
                            <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold tracking-wider text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">الاشتراك الفعّال</span>
                            <h3 class="mt-2 text-2xl font-black text-slate-900 dark:text-white">
                                خطة <span class="text-indigo-600 dark:text-indigo-400">{{ $activeSubscription->plan->name }}</span>
                            </h3>
                        </div>

                        <div class="flex items-center gap-3 flex-wrap">
                            @if ($activeSubscription->status === 'past_due')
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200/60 shadow-xs">
                                    <span class="w-2 h-2 ml-2 bg-rose-500 rounded-full"></span> متأخر بالدفع
                                </span>
                            @elseif ($activeSubscription->status === 'trialing')
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/60 shadow-xs">
                                    <span class="w-2 h-2 ml-2 bg-indigo-500 rounded-full animate-pulse"></span> فترة تجريبية
                                </span>
                            @elseif ($activeSubscription->isCanceled())
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200/60 shadow-xs">
                                    <span class="w-2 h-2 ml-2 bg-amber-500 rounded-full"></span> بينتهي بنهاية الفترة
                                </span>
                            @else
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60 shadow-xs">
                                    <span class="w-2 h-2 ml-2 bg-emerald-500 rounded-full animate-pulse"></span> نشط ومستمر
                                </span>
                            @endif

                            @if ($hasBillingAccount)
                                <a href="{{ route('billing.portal') }}" class="rounded-full border border-indigo-200 px-4 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-50 dark:border-indigo-800 dark:text-indigo-300 dark:hover:bg-indigo-950/50">
                                    إدارة الدفع والفواتير
                                </a>
                            @endif

                            @if (! $activeSubscription->isCanceled())
                                <div x-data="{ open: false }">
                                    <button @click="open = true" type="button" class="rounded-full border border-rose-200 px-4 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/40">
                                        إلغاء الاشتراك
                                    </button>

                                    <div x-show="open" x-cloak class="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50">
                                        <div @click.outside="open = false" class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-7 shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                                            <h4 class="mb-3 text-xl font-black text-slate-900 dark:text-white">إلغاء الاشتراك</h4>
                                            <p class="mb-5 text-sm leading-7 text-slate-600 dark:text-slate-300">
                                                راح تضل قادر تستخدم كل ميزات خطتك لغاية نهاية الدورة الحالية. حابين نعرف السبب لنتحسن؟
                                            </p>

                                            <form action="{{ route('subscriptions.cancel') }}" method="POST">
                                                @csrf

                                                <select name="reason" class="mb-3 w-full rounded-xl border border-slate-200 bg-white text-sm text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                    <option value="السعر مرتفع">السعر مرتفع عليّ</option>
                                                    <option value="ميزات ناقصة">في ميزات محتاجها مش موجودة</option>
                                                    <option value="انتقلت لأداة تانية">انتقلت لأداة تانية</option>
                                                    <option value="ما بستخدمه كفاية">ما بستخدم الخدمة كفاية</option>
                                                    <option value="سبب آخر">سبب آخر</option>
                                                </select>

                                                <textarea name="reason_details" rows="2" placeholder="تفاصيل إضافية (اختياري)" class="mb-5 w-full rounded-xl border border-slate-200 bg-white text-sm text-slate-700 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>

                                                <div class="flex justify-end gap-2">
                                                    <button @click="open = false" type="button" class="py-2 px-4 rounded-xl text-sm font-bold text-gray-500 hover:bg-gray-100">
                                                        تراجع
                                                    </button>
                                                    <button type="submit" class="rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-rose-700">
                                                        تأكيد الإلغاء
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- شبكة الميزات والاستهلاك --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach ($featuresUsage as $item)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-5 transition-all duration-200 hover:border-indigo-200 hover:shadow-sm dark:border-slate-700 dark:bg-slate-800/60 dark:hover:border-indigo-700">
                                <div class="flex justify-between items-center mb-3">
                                    <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $item['feature']->name ?? $item['feature']->code }}</span>

                                    @if ($item['is_boolean'])
                                        <span class="rounded-lg px-3 py-1.5 text-xs font-bold {{ $item['enabled'] ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300' }}">
                                            {{ $item['enabled'] ? 'مفعّلة ✓' : 'غير متاحة ✕' }}
                                        </span>
                                    @elseif ($item['used'] === null)
                                        <span class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">
                                            {{ $item['limit'] === null ? 'غير محدود ∞' : $item['limit'] }}
                                        </span>
                                    @else
                                        <bdi dir="ltr" class="inline-block text-xs font-semibold text-slate-500 dark:text-slate-400">
    <strong class="font-bold text-slate-900 dark:text-white">{{ $item['used'] }}</strong>
    /
    {{ $item['limit'] === null ? '∞' : $item['limit'] }}
</bdi>
                                    @endif
                                </div>

                                @if (!$item['is_boolean'] && $item['percentage'] !== null)
                                    @php
                                        $barColor = 'bg-indigo-600';
                                        if ($item['percentage'] > 85) {
                                            $barColor = 'bg-rose-500';
                                        } elseif ($item['percentage'] > 60) {
                                            $barColor = 'bg-amber-500';
                                        }
                                        $percentageVal = min($item['percentage'], 100);
                                    @endphp

                                    <div class="my-3 h-2.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                        <div class="{{ $barColor }} h-2.5 rounded-full transition-all duration-500 ease-out" style="width: {{ $percentageVal }}%"></div>
                                    </div>
                                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                        <span>الاستهلاك <strong class="text-slate-700 dark:text-slate-200">{{ round($item['percentage']) }}%</strong></span>
                                        <span>المتبقي <strong class="text-slate-700 dark:text-slate-200">{{ $item['remaining'] }}</strong></span>
                                    </div>
                                @endif
                                @if (!$item['is_boolean'] && ($item['grace_used'] ?? 0) > 0)
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-800/50 dark:bg-amber-950/20">
        <div class="flex items-center justify-between gap-3">
            <span class="text-xs font-bold text-amber-800 dark:text-amber-300">
                استهلاك فترة السماح
            </span>

            <span class="text-sm font-black text-amber-900 dark:text-amber-200">
                {{ $item['grace_used'] }}
            </span>
        </div>

        <p class="mt-1 text-xs text-amber-700 dark:text-amber-400">
            هذا الاستهلاك منفصل عن حصة خطتك المدفوعة.
        </p>
    </div>
@endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- قسم اختيار وترقية الخطط (مع دعم الفوترة الشهرية والسنوية والخطط الثلاث ومزاياها الفعلية) --}}
            <div x-data="planCheckout()" class="space-y-6">
                <div class="flex flex-col items-start justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-xl font-black text-slate-900 dark:text-white">الخطط والأسعار المتاحة</h3>
                        <p class="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">اختر الخطة التي تناسب حجم استخدامك وفريقك وتطور معك</p>
                    </div>

                    {{-- زر تبديل دورة الفوترة (شهري / سنوي) --}}
                    <div class="inline-flex items-center rounded-2xl border border-slate-200 bg-slate-100 p-1.5 dark:border-slate-700 dark:bg-slate-800">
                        <button type="button" @click="billingInterval = 'monthly'" :class="billingInterval === 'monthly' ? 'bg-white text-gray-900 shadow-sm font-bold' : 'text-gray-500 font-medium'" class="px-4 py-2 rounded-xl text-xs transition-all">
                            شهرياً
                        </button>
                        <button type="button" @click="billingInterval = 'yearly'" :class="billingInterval === 'yearly' ? 'bg-white text-gray-900 shadow-sm font-bold' : 'text-gray-500 font-medium'" class="px-4 py-2 rounded-xl text-xs transition-all">
                            سنوياً (وفر حتى 15%)
                        </button>
                    </div>
                </div>

                {{-- شبكة عرض الخطط الثلاث (مجانية، احترافية، الفرق) مع تمييز الاحترافية --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    @foreach ($plans as $plan)
                        @php
                            $monthlyPrice = $plan->prices->firstWhere('billing_interval', 'monthly');
                            $yearlyPrice = $plan->prices->firstWhere('billing_interval', 'yearly');
                            $isCurrentPlan = $activeSubscription && $activeSubscription->plan->id === $plan->id;
                            $isFreePlan = (!$monthlyPrice || $monthlyPrice->price == 0);
                            $isProPlan = ($plan->slug === 'pro' || $plan->is_featured);
                        @endphp

                         <div class="relative flex flex-col justify-between rounded-3xl border p-7 shadow-sm transition-all duration-300 dark:bg-slate-900 {{ $isProPlan ? 'border-indigo-500 bg-gradient-to-b from-indigo-50/40 to-white ring-2 ring-indigo-500/10 shadow-md dark:from-indigo-950/40 dark:to-slate-900' : 'border-slate-200 bg-white hover:border-slate-300 hover:shadow-md dark:border-slate-700 dark:hover:border-slate-600' }}"
                             x-show="!isYearly || {{ $yearlyPrice ? 'true' : 'false' }}">

                            @if ($isProPlan)
                                <span class="absolute -top-3.5 right-8 rounded-full bg-indigo-600 px-3.5 py-1 text-[11px] font-bold uppercase tracking-wider text-white shadow-sm">
                                    موصى بها للاستخدام الفردي المتقدم
                                </span>
                            @endif

                            @if ($isCurrentPlan)
                                <span class="absolute -top-3.5 left-8 rounded-full bg-emerald-600 px-3.5 py-1 text-[11px] font-bold uppercase tracking-wider text-white shadow-sm">
                                    الخطة الحالية
                                </span>
                            @endif

                            <div>
                                <h4 class="text-xl font-black text-slate-900 dark:text-white">{{ $plan->name }}</h4>
                                <p class="mt-2 min-h-[40px] text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $plan->description }}</p>

                                {{-- أسعار شهرية وسنوية ديناميكية عبر Alpine --}}
                                <div class="my-6">
                                    @if ($isFreePlan)
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="text-4xl font-black text-slate-900 dark:text-white">$0</span>
                                            <span class="text-slate-500 dark:text-slate-400 text-sm font-medium">/ مجاناً</span>
                                        </div>
                                    @else
                                        {{-- السعر الشهري --}}
                                        @if ($monthlyPrice)
                                            <div x-show="!isYearly" class="flex items-baseline gap-1.5">
                                               <span class="text-4xl font-black text-gray-900 dark:text-white">${{ number_format($monthlyPrice->price, 2) }}</span>
                                                <span class="text-slate-500 dark:text-slate-400 text-sm font-medium">/ شهرياً</span>
                                            </div>
                                        @endif

                                        {{-- السعر السنوي --}}
                                        @if ($yearlyPrice)
                                            <div x-show="isYearly" class="flex items-baseline gap-1.5" x-cloak>
                                               <span class="text-4xl font-black text-gray-900 dark:text-white">${{ number_format($yearlyPrice->price, 2) }}</span>
                                                <span class="text-gray-500 text-sm font-medium">/ سنوياً</span>
                                            </div>
                                        @endif
                                    @endif

                                    @php
                                        $trialDays = (!$isFreePlan && $monthlyPrice && $eligibleForTrial) ? (int) $monthlyPrice->trial_period_days : 0;
                                    @endphp
                                    @if ($trialDays > 0)
                                        <p class="text-xs font-bold text-indigo-600 mt-2">⚡ تجربة مجانية لمدة {{ $trialDays }} يوم (متاحة للفريق لأول مرة)</p>
                                    @endif
                                </div>

                                {{-- مزايا وحدود الخطة الفعلية --}}
                                <div class="mb-6 space-y-3 border-t border-slate-200 pt-5 dark:border-slate-700">
                                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200">ما تتضمنه هذه الخطة:</p>

<ul class="space-y-2 text-xs text-slate-600 dark:text-slate-300">
    @foreach ($plan->planFeatures as $pf)
        <li class="flex items-center gap-2">
            @if ($pf->is_enabled && (!$pf->feature->is_boolean || $pf->bool_value))
                <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            @else
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            @endif

            <span>
                {{ $pf->feature->name ?? $pf->feature->code }}:
                <strong class="font-bold text-slate-800 dark:text-slate-100">
                    @if (!$pf->is_enabled)
                        غير متاحة
                    @elseif ($pf->feature->is_boolean)
                        {{ $pf->bool_value ? 'متاحة' : 'غير متاحة' }}
                    @else
                        {{ $pf->limit_value === null ? 'غير محدود ∞' : $pf->limit_value }}
                    @endif
                </strong>
            </span>
        </li>
    @endforeach
</ul>

                                </div>
                            </div>

                            <div>
                                {{-- أزرار التفاعل حسب حالة الخطة --}}
                                @if ($isCurrentPlan)
                                    <button type="button" disabled class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-4 py-3 text-center text-sm font-bold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                                        خطتك الحالية ✓
                                    </button>
                                @elseif (!$isFreePlan && $activeSubscription && $hasBillingAccount)
                                    <a href="{{ route('billing.portal') }}" class="block w-full rounded-2xl border border-indigo-200 bg-white px-4 py-3 text-center text-sm font-bold text-indigo-700 transition-all hover:bg-indigo-50 dark:border-indigo-800 dark:bg-slate-800 dark:text-indigo-300 dark:hover:bg-indigo-950/50">
                                        تغيير الخطة من بوابة الدفع
                                    </a>
                                @elseif (!$isFreePlan)
                                    {{-- زر الدفع عبر Stripe --}}
                                    <button type="button"
                                            @click="startCheckout(isYearly ? {{ optional($yearlyPrice)->id ?? 'null' }} : {{ optional($monthlyPrice)->id ?? 'null' }}, $el)"
                                            class="group flex w-full items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition-all hover:bg-indigo-700 hover:shadow-indigo-200 active:scale-[0.98] disabled:opacity-60">
                                        <span x-text="loadingId === (isYearly ? {{ optional($yearlyPrice)->id ?? 0 }} : {{ optional($monthlyPrice)->id ?? 0 }}) ? 'جاري التحويل لصفحة الدفع...' : '{{ $trialDays > 0 ? "ابدأ تجربة مجانية {$trialDays} يوم" : "الاشتراك والدفع" }}'"></span>
                                        <svg class="w-4 h-4 rotate-180 group-hover:-translate-x-1 transition-transform fill-none stroke-currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                        </svg>
                                    </button>

<form action="{{ route('subscriptions.manual-payment') }}" method="POST" class="mt-3">
    @csrf

    <input
        type="hidden"
        name="plan_price_id"
        :value="isYearly
            ? {{ $yearlyPrice?->id ?? 'null' }}
            : {{ $monthlyPrice?->id ?? 'null' }}"
    >

    <button
        type="submit"
        class="flex w-full items-center justify-center gap-2 rounded-2xl border border-blue-300 bg-white px-4 py-3 text-sm font-bold text-blue-700 shadow-sm transition hover:bg-blue-50 dark:border-blue-800 dark:bg-slate-800 dark:text-blue-300 dark:hover:bg-blue-950/40"
    >
        الدفع اليدوي عبر PayPal
    </button>

    <p class="mt-2 text-center text-xs text-slate-500 dark:text-slate-400">
        بعد الدفع، ينتظر اشتراكك تأكيد مسؤول المنصة.
    </p>
</form>

                                @elseif ($monthlyPrice)
                                    {{-- تفعيل الخطة المجانية --}}
                                    <form action="{{ route('subscriptions.subscribe') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="plan_price_id" value="{{ $monthlyPrice->id }}">
                                        <button type="submit" class="w-full rounded-2xl bg-slate-900 px-4 py-3 text-sm font-bold text-white transition-all hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-700">
                                            تفعيل هذه الخطة مجاناً
                                        </button>
                                    </form>
                                @else
                                    <button type="button" disabled class="w-full py-3 px-4 bg-gray-100 text-gray-400 rounded-2xl font-bold text-sm cursor-not-allowed">
                                        غير متاح حالياً
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <p x-show="errorMessage" x-text="errorMessage" x-cloak class="text-sm text-rose-600 mt-4 text-center"></p>
            </div>

            {{-- سجل الفواتير والمدفوعات --}}
            <div x-data="invoicesData()" x-init="fetchInvoices()" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-8">
                <h3 class="mb-5 text-xl font-black text-slate-900 dark:text-white">سجل الفواتير والمدفوعات</h3>

                <div x-show="loading" class="py-5 text-sm text-slate-500 dark:text-slate-400">جاري تحميل الفواتير...</div>

<div x-show="!loading && errorMessage"
     x-cloak
     class="my-4 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-800/50 dark:bg-red-950/20">

    <div class="flex items-center justify-between gap-3 flex-wrap">
        <p class="text-sm font-medium text-red-700 dark:text-red-300"
           x-text="errorMessage"></p>

        <button type="button"
                @click="fetchInvoices()"
                class="rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700 transition">
            إعادة المحاولة
        </button>
    </div>
</div>


                <div x-show="!loading && invoices.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="bg-slate-50 px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">رقم الفاتورة</th>
                                <th class="bg-slate-50 px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">التاريخ</th>
                                <th class="bg-slate-50 px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">المبلغ</th>
                                <th class="bg-slate-50 px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">الحالة</th>
                                <th class="bg-slate-50 px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">التحميل</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white dark:divide-slate-700 dark:bg-slate-900">
                            <template x-for="invoice in invoices" :key="invoice.id">
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-bold text-slate-900 dark:text-slate-100" x-text="invoice.number"></td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600 dark:text-slate-300" x-text="invoice.date"></td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600 dark:text-slate-300" x-text="invoice.amount_paid + ' ' + invoice.currency"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
<span
    class="inline-flex rounded-full px-2 py-1 text-xs font-semibold leading-5"
    :class="{
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300': invoice.status === 'paid',
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300': invoice.status === 'pending',
        'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300': invoice.status === 'open',
        'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300': invoice.status === 'overdue'
    }"
    x-text="invoice.status">
</span>
</td>
<td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <template x-if="invoice.pdf_url">
<a :href="invoice.pdf_url" target="_blank" class="inline-flex rounded-lg bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-900/30 dark:text-indigo-300 dark:hover:bg-indigo-900/60">تحميل PDF</a>                                        </template>
                                        <template x-if="!invoice.pdf_url">
<span class="text-xs text-slate-400 dark:text-slate-500">غير متاح بعد</span>                                        </template>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div x-show="!loading && !errorMessage && invoices.length === 0"
             class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 py-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-800/40 dark:text-slate-400">
             لا توجد فواتير سابقة حتى الآن.
            </div>
            </div>

        </div>
    </div>

    <script>
        function planCheckout() {
            return {
                billingInterval: 'monthly',
                get isYearly() {
                    return this.billingInterval === 'yearly';
                },
                loadingId: null,
                errorMessage: '',
                async startCheckout(planPriceId, buttonEl) {
                    if (!planPriceId) {
                        this.errorMessage = 'معرف السعر غير متاح لهذه الخطة في الوقت الحالي.';
                        return;
                    }

                    this.loadingId = planPriceId;
                    this.errorMessage = '';

                    try {
                        const response = await fetch('{{ route("subscriptions.checkout") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ plan_price_id: planPriceId }),
                        });

                        const data = await response.json();

                        if (response.ok && data.checkout_url) {
                            window.location.href = data.checkout_url;
                            return;
                        }

                        this.errorMessage = data.message || 'تعذر بدء عملية الدفع، حاول لاحقاً.';
                    } catch (e) {
                        this.errorMessage = 'حصل خطأ بالاتصال، تأكد من اتصالك بالإنترنت.';
                    } finally {
                        this.loadingId = null;
                    }
                },
            };
        }



function invoicesData() {
    return {
        invoices: [],
        loading: true,
        errorMessage: '',

        fetchInvoices() {
            this.loading = true;
            this.errorMessage = '';

            fetch('{{ route("subscriptions.invoices") }}', {
                headers: { 'Accept': 'application/json' },
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('تعذر تحميل الفواتير.');
                    }

                    return response.json();
                })
                .then(data => {
                    if (data.status !== 'success') {
                        throw new Error(data.message || 'حدث خطأ أثناء تحميل الفواتير.');
                    }

                    this.invoices = data.invoices || [];
                })
                .catch(error => {
                    console.error('Error fetching invoices', error);
                    this.errorMessage = error.message || 'تعذر الاتصال بالخادم. حاول مرة أخرى.';
                })
                .finally(() => {
                    this.loading = false;
                });
        },
    };
}


    </script>
</x-app-layout>