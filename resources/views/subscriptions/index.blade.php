<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-black text-2xl text-gray-900 leading-tight">
                    {{ __('إدارة الاشتراكات والاستهلاك') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">نظام إدارة الميزات والتجديد الآلي الخاص بحسابك</p>
            </div>
            <div class="flex items-center gap-2 bg-white px-4 py-2 rounded-2xl border border-gray-100 shadow-sm text-xs font-bold text-indigo-600">
                <span class="w-2 h-2 rounded-full bg-indigo-600 animate-pulse"></span>
                حساب مطور مُفعّل
            </div>
        </div>
    </x-slot>

    <div class="py-10 bg-gray-50/50 min-h-screen" dir="rtl">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- تنبيهات النجاح والخطأ --}}
            @if (session('success'))
                <div class="p-4 mb-4 text-sm text-emerald-800 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center gap-3 shadow-sm">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0 fill-currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 mb-4 text-sm text-rose-800 rounded-2xl bg-rose-50 border border-rose-200 flex items-center gap-3 shadow-sm">
                    <span class="font-medium">{{ session('error') }}</span>
                </div>
            @endif

            {{-- تنبيه فشل الدفع، والفريق لسا ضمن فترة السماح --}}
            @if ($team && $team->isInGracePeriod())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-sm">
                    <span class="text-sm text-rose-800">
                        تعذّر تجديد اشتراكك لأن عملية الدفع فشلت.
                        @if ($team->graceEndsAt())
                            بتقدر تستمر باستخدام خطتك لحد <strong>{{ $team->graceEndsAt()->translatedFormat('d F Y') }}</strong>، وبعدها بيتوقف الوصول إذا ما انحدّثت وسيلة الدفع.
                        @endif
                    </span>
                    @if ($hasBillingAccount)
                        <a href="{{ route('billing.portal') }}" class="whitespace-nowrap py-2 px-4 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-sm transition text-center">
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
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-sm">
                    <span class="text-sm text-amber-800">
                        تم إلغاء اشتراكك، وراح ينتهي بتاريخ
                        <strong>{{ $activeSubscription->ends_at->translatedFormat('d F Y') }}</strong>.
                        بتقدر تستمر باستخدام كل ميزات خطتك لحد هيك التاريخ.
                    </span>
                    <form action="{{ route('subscriptions.resume') }}" method="POST">
                        @csrf
                        <button type="submit" class="whitespace-nowrap py-2 px-4 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold text-sm transition">
                            استئناف الاشتراك
                        </button>
                    </form>
                </div>
            @endif

            {{-- فريق عنده حساب دفع بس بدون اشتراك فعّال --}}
            @if (! $activeSubscription && $hasBillingAccount)
                <div class="p-4 rounded-2xl bg-white border border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-sm">
                    <span class="text-sm text-gray-600">بتقدر تراجع فواتيرك وتحدّث وسيلة الدفع من بوابة العملاء.</span>
                    <a href="{{ route('billing.portal') }}" class="whitespace-nowrap py-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-sm transition text-center">
                        إدارة الدفع والفواتير
                    </a>
                </div>
            @endif

            {{-- قسم عرض لوحة الاستهلاك الحالي --}}
            @if ($activeSubscription)
                <div class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-gray-100 relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-2 h-full bg-indigo-600"></div>

                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8 pb-6 border-b border-gray-100">
                        <div>
                            <span class="text-xs font-bold tracking-wider text-indigo-600 uppercase bg-indigo-50 px-3 py-1 rounded-full">الاشتراك الفعّال</span>
                            <h3 class="text-2xl font-extrabold text-gray-900 mt-2">
                                خطة <span class="text-indigo-600">{{ $activeSubscription->plan->name }}</span>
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
                                <a href="{{ route('billing.portal') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 border border-indigo-200 hover:bg-indigo-50 px-3.5 py-1.5 rounded-full transition">
                                    إدارة الدفع والفواتير
                                </a>
                            @endif

                            @if (! $activeSubscription->isCanceled())
                                <div x-data="{ open: false }">
                                    <button @click="open = true" type="button" class="text-xs font-bold text-rose-600 hover:text-rose-800 border border-rose-200 hover:bg-rose-50 px-3.5 py-1.5 rounded-full transition">
                                        إلغاء الاشتراك
                                    </button>

                                    <div x-show="open" x-cloak class="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50">
                                        <div @click.outside="open = false" class="bg-white rounded-3xl shadow-xl max-w-md w-full p-7">
                                            <h4 class="text-lg font-black text-gray-900 mb-2">إلغاء الاشتراك</h4>
                                            <p class="text-sm text-gray-500 mb-5">
                                                راح تضل قادر تستخدم كل ميزات خطتك لغاية نهاية الدورة الحالية. حابين نعرف السبب لنتحسن؟
                                            </p>

                                            <form action="{{ route('subscriptions.cancel') }}" method="POST">
                                                @csrf

                                                <select name="reason" class="w-full border-gray-200 rounded-xl mb-3 text-sm">
                                                    <option value="السعر مرتفع">السعر مرتفع عليّ</option>
                                                    <option value="ميزات ناقصة">في ميزات محتاجها مش موجودة</option>
                                                    <option value="انتقلت لأداة تانية">انتقلت لأداة تانية</option>
                                                    <option value="ما بستخدمه كفاية">ما بستخدم الخدمة كفاية</option>
                                                    <option value="سبب آخر">سبب آخر</option>
                                                </select>

                                                <textarea name="reason_details" rows="2" placeholder="تفاصيل إضافية (اختياري)" class="w-full border-gray-200 rounded-xl mb-5 text-sm"></textarea>

                                                <div class="flex justify-end gap-2">
                                                    <button @click="open = false" type="button" class="py-2 px-4 rounded-xl text-sm font-bold text-gray-500 hover:bg-gray-100">
                                                        تراجع
                                                    </button>
                                                    <button type="submit" class="py-2 px-4 rounded-xl text-sm font-bold text-white bg-rose-600 hover:bg-rose-700">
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
                            <div class="p-5 bg-gray-50/80 rounded-2xl border border-gray-100 hover:border-indigo-100 transition-all hover:shadow-sm">
                                <div class="flex justify-between items-center mb-3">
                                    <span class="font-bold text-gray-800 text-sm">{{ $item['feature']->name ?? $item['feature']->code }}</span>

                                    @if ($item['is_boolean'])
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-lg {{ $item['enabled'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                            {{ $item['enabled'] ? 'مفعّلة ✓' : 'غير متاحة ✕' }}
                                        </span>
                                    @elseif ($item['used'] === null)
                                        <span class="px-2.5 py-1 text-xs font-bold bg-indigo-50 text-indigo-700 rounded-lg">
                                            {{ $item['limit'] === null ? 'غير محدود ∞' : $item['limit'] }}
                                        </span>
                                    @else
                                        <span class="text-xs font-semibold text-gray-500">
                                            <strong class="text-gray-900 font-bold">{{ $item['used'] }}</strong> / {{ $item['limit'] === null ? '∞' : $item['limit'] }}
                                        </span>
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

                                    <div class="w-full bg-gray-200/80 rounded-full h-2.5 overflow-hidden my-3">
                                        <div class="{{ $barColor }} h-2.5 rounded-full transition-all duration-500 ease-out" style="width: {{ $percentageVal }}%"></div>
                                    </div>
                                    <div class="flex justify-between items-center text-xs text-gray-500">
                                        <span>الاستهلاك <strong class="text-gray-700">{{ round($item['percentage']) }}%</strong></span>
                                        <span>المتبقي <strong class="text-gray-700">{{ $item['remaining'] }}</strong></span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- قسم اختيار وترقية الخطط (مع دعم الفوترة الشهرية والسنوية والخطط الثلاث ومزاياها الفعلية) --}}
            <div x-data="planCheckout()" class="space-y-6">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">الخطط والأسعار المتاحة</h3>
                        <p class="text-sm text-gray-500 mt-1">اختر الخطة التي تناسب حجم استخدامك وفريقك وتطور معك</p>
                    </div>

                    {{-- زر تبديل دورة الفوترة (شهري / سنوي) --}}
                    <div class="inline-flex items-center bg-gray-100 p-1.5 rounded-2xl">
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

                        <div class="bg-white rounded-3xl p-7 shadow-sm border transition-all duration-300 relative flex flex-col justify-between {{ $isProPlan ? 'border-indigo-500 ring-2 ring-indigo-500/10 shadow-md bg-gradient-to-b from-indigo-50/20 to-white' : 'border-gray-100 hover:border-gray-300 hover:shadow-md' }}"
                             x-show="!isYearly || {{ $yearlyPrice ? 'true' : 'false' }}">

                            @if ($isProPlan)
                                <span class="absolute -top-3.5 right-8 bg-indigo-600 text-white text-[11px] font-bold px-3.5 py-1 rounded-full uppercase tracking-wider shadow-sm">
                                    موصى بها للاستخدام الفردي المتقدم
                                </span>
                            @endif

                            @if ($isCurrentPlan)
                                <span class="absolute -top-3.5 left-8 bg-emerald-600 text-white text-[11px] font-bold px-3.5 py-1 rounded-full uppercase tracking-wider shadow-sm">
                                    الخطة الحالية
                                </span>
                            @endif

                            <div>
                                <h4 class="text-xl font-black text-gray-900">{{ $plan->name }}</h4>
                                <p class="text-gray-500 text-xs leading-relaxed mt-2 min-h-[40px]">{{ $plan->description }}</p>

                                {{-- أسعار شهرية وسنوية ديناميكية عبر Alpine --}}
                                <div class="my-6">
                                    @if ($isFreePlan)
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="text-4xl font-black text-gray-900">$0</span>
                                            <span class="text-gray-500 text-sm font-medium">/ مجاناً</span>
                                        </div>
                                    @else
                                        {{-- السعر الشهري --}}
                                        @if ($monthlyPrice)
                                            <div x-show="!isYearly" class="flex items-baseline gap-1.5">
                                                <span class="text-4xl font-black text-gray-900">${{ number_format($monthlyPrice->price, 2) }}</span>
                                                <span class="text-gray-500 text-sm font-medium">/ شهرياً</span>
                                            </div>
                                        @endif

                                        {{-- السعر السنوي --}}
                                        @if ($yearlyPrice)
                                            <div x-show="isYearly" class="flex items-baseline gap-1.5" x-cloak>
                                                <span class="text-4xl font-black text-gray-900">${{ number_format($yearlyPrice->price, 2) }}</span>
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
                                <div class="border-t border-gray-100 pt-5 space-y-3 mb-6">
                                    <p class="text-xs font-bold text-gray-700">ما تتضمنه هذه الخطة:</p>
                                    <ul class="space-y-2 text-xs text-gray-600">
                                        @foreach ($plan->planFeatures as $pf)
                                            <li class="flex items-center gap-2">
                                                <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>{{ $pf->feature->name ?? $pf->feature->code }}: <strong>{{ $pf->limit_value === null ? 'غير محدود ∞' : $pf->limit_value }}</strong></span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>

                            <div>
                                {{-- أزرار التفاعل حسب حالة الخطة --}}
                                @if ($isCurrentPlan)
                                    <button type="button" disabled class="w-full py-3 px-4 bg-gray-100 text-gray-400 rounded-2xl font-bold text-sm cursor-not-allowed text-center">
                                        خطتك الحالية ✓
                                    </button>
                                @elseif (!$isFreePlan && $activeSubscription && $hasBillingAccount)
                                    <a href="{{ route('billing.portal') }}" class="block w-full py-3 px-4 bg-white border border-indigo-200 hover:bg-indigo-50 text-indigo-700 rounded-2xl font-bold text-sm transition-all text-center">
                                        تغيير الخطة من بوابة الدفع
                                    </a>
                                @elseif (!$isFreePlan)
                                    {{-- زر الدفع عبر Stripe --}}
                                    <button type="button"
                                            @click="startCheckout(isYearly ? {{ optional($yearlyPrice)->id ?? 'null' }} : {{ optional($monthlyPrice)->id ?? 'null' }}, $el)"
                                            class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white rounded-2xl font-bold text-sm transition-all shadow-sm hover:shadow-indigo-200 flex items-center justify-center gap-2 group disabled:opacity-60">
                                        <span x-text="loadingId === (isYearly ? {{ optional($yearlyPrice)->id ?? 0 }} : {{ optional($monthlyPrice)->id ?? 0 }}) ? 'جاري التحويل لصفحة الدفع...' : '{{ $trialDays > 0 ? "ابدأ تجربة مجانية {$trialDays} يوم" : "الاشتراك والدفع" }}'"></span>
                                        <svg class="w-4 h-4 rotate-180 group-hover:-translate-x-1 transition-transform fill-none stroke-currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                        </svg>
                                    </button>
                                @elseif ($monthlyPrice)
                                    {{-- تفعيل الخطة المجانية --}}
                                    <form action="{{ route('subscriptions.subscribe') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="plan_price_id" value="{{ $monthlyPrice->id }}">
                                        <button type="submit" class="w-full py-3 px-4 bg-gray-900 hover:bg-gray-800 text-white rounded-2xl font-bold text-sm transition-all">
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
            <div x-data="invoicesData()" x-init="fetchInvoices()" class="bg-white shadow rounded-3xl p-6 sm:p-8 border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4">سجل الفواتير والمدفوعات</h3>

                <div x-show="loading" class="text-gray-500 text-sm py-4">جاري تحميل الفواتير...</div>

                <div x-show="!loading && invoices.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">رقم الفاتورة</th>
                                <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التاريخ</th>
                                <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المبلغ</th>
                                <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                                <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التحميل</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <template x-for="invoice in invoices" :key="invoice.id">
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900" x-text="invoice.number"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" x-text="invoice.date"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" x-text="invoice.amount_paid + ' ' + invoice.currency"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800" x-text="invoice.status"></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <template x-if="invoice.pdf_url">
                                            <a :href="invoice.pdf_url" target="_blank" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 px-3 py-1 rounded-md">تحميل PDF</a>
                                        </template>
                                        <template x-if="!invoice.pdf_url">
                                            <span class="text-gray-400 text-xs">غير متاح بعد</span>
                                        </template>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div x-show="!loading && invoices.length === 0" class="text-gray-500 text-sm py-4">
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
                fetchInvoices() {
                    fetch('{{ route("subscriptions.invoices") }}', {
                        headers: { 'Accept': 'application/json' },
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                this.invoices = data.invoices;
                            }
                            this.loading = false;
                        })
                        .catch(error => {
                            console.error('Error fetching invoices', error);
                            this.loading = false;
                        });
                },
            };
        }
    </script>
</x-app-layout>