<x-app-layout>
    @php
        $user = auth()->user();
        $team = $user?->currentTeam();
        $canManageBilling = $team && $user->canManageBilling($team);

        $currentPlanId = $currentSubscription?->planPrice?->plan_id;
        $currentPriceId = $currentSubscription?->plan_price_id;

        $isArabic = app()->getLocale() === 'ar';
    @endphp

    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900">
                    {{ $isArabic ? 'خطط الاشتراك' : 'Subscription Plans' }}
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $isArabic
                        ? 'اختر الخطة المناسبة لفريقك واحتياجات عملك.'
                        : 'Choose the right plan for your team and business.' }}
                </p>
            </div>

            <a
                href="{{ route('subscriptions.index') }}"
                class="inline-flex items-center justify-center rounded-xl border border-gray-200
                       bg-white px-4 py-2.5 text-sm font-semibold text-gray-700
                       transition hover:bg-gray-50 focus:outline-none focus:ring-2
                       focus:ring-indigo-500 focus:ring-offset-2"
            >
                {{ $isArabic ? 'إدارة الاشتراك' : 'Manage subscription' }}
            </a>
        </div>
    </x-slot>

    <div class="min-h-screen bg-gray-50 py-10 sm:py-14" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- Introduction --}}
            <div class="mx-auto mb-10 max-w-2xl text-center">
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1
                           text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-100">
                    {{ $isArabic ? 'باقات مرنة' : 'Flexible plans' }}
                </span>

                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl">
                    {{ $isArabic ? 'ابدأ بما يناسبك' : 'Find your perfect plan' }}
                </h1>

                <p class="mt-4 text-base leading-7 text-gray-500">
                    {{ $isArabic
                        ? 'قارن الأسعار والميزات، واختر ما يناسب حجم فريقك.'
                        : 'Compare pricing and features to find the best fit for your team.' }}
                </p>
            </div>

            {{-- Current subscription --}}
            @if ($currentSubscription)
                <div class="mb-8 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5 sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor"
                                     viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M5 13l4 4L19 7" />
                                </svg>
                            </div>

                            <div>
                                <h3 class="font-bold text-gray-900">
                                    {{ $isArabic ? 'اشتراك فريقك الحالي' : 'Your current subscription' }}
                                </h3>

                                <p class="mt-1 text-sm text-gray-600">
                                    {{ $currentSubscription->planPrice?->plan?->name
                                        ?? ($isArabic ? 'الخطة الحالية' : 'Current plan') }}

                                    <span class="mx-1 text-gray-400">·</span>

                                    {{ $currentSubscription->statusLabel() }}
                                </p>
                            </div>
                        </div>

                        <a
                            href="{{ route('subscriptions.index') }}"
                            class="inline-flex items-center justify-center rounded-xl bg-white px-4 py-2.5
                                   text-sm font-semibold text-indigo-700 shadow-sm ring-1 ring-inset
                                   ring-indigo-200 transition hover:bg-indigo-100"
                        >
                            {{ $isArabic ? 'عرض تفاصيل الاشتراك' : 'View subscription details' }}
                        </a>
                    </div>
                </div>
            @endif

            {{-- Permission notice --}}
            @if (! $canManageBilling)
                <div role="status"
                     class="mb-8 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    {{ $isArabic
                        ? 'يمكنك استعراض الخطط، لكن تغيير الاشتراك متاح لمالك الفريق أو مدير الفريق أو مدير الفوترة.'
                        : 'You can browse plans, but only the team owner, an admin, or a billing manager can change the subscription.' }}
                </div>
            @endif

            {{-- Plans --}}
            @if ($plans->isEmpty())
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100">
                        <svg class="h-7 w-7 text-gray-400" fill="none" stroke="currentColor"
                             viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                  d="M12 8c-1.657 0-3 1.007-3 2.25S10.343 12.5 12 12.5s3 1.007 3 2.25S13.657 17 12 17m0-9V6m0 2v9m0 0v1m0-1c-1.2 0-2.266-.4-2.828-1M12 8c1.2 0 2.266.4 2.828 1M4 6h16M4 18h16" />
                        </svg>
                    </div>

                    <h3 class="mt-4 text-lg font-bold text-gray-900">
                        {{ $isArabic ? 'لا توجد خطط متاحة حاليًا' : 'No plans available yet' }}
                    </h3>

                    <p class="mt-2 text-sm text-gray-500">
                        {{ $isArabic
                            ? 'يرجى العودة لاحقًا للاطلاع على الخطط المتاحة.'
                            : 'Please check back later for available plans.' }}
                    </p>
                </div>
            @else
                <div class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($plans as $plan)
                        @php
                            $isCurrentPlan = $currentPlanId !== null
                                && (int) $currentPlanId === (int) $plan->id;

                            $enabledFeatures = $plan->planFeatures
                                ->filter(fn ($item) => $item->is_enabled && $item->feature)
                                ->values();
                        @endphp

                        <article
                            class="relative flex flex-col overflow-hidden rounded-2xl border bg-white
                                   shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg
                                   {{ $isCurrentPlan
                                       ? 'border-indigo-400 ring-2 ring-indigo-100'
                                       : 'border-gray-200' }}"
                        >
                            @if ($isCurrentPlan)
                                <div class="bg-indigo-600 px-5 py-2 text-center text-xs font-bold text-white">
                                    {{ $isArabic ? 'خطتك الحالية' : 'CURRENT PLAN' }}
                                </div>
                            @endif

                            <div class="flex flex-1 flex-col p-6 sm:p-7">
                                {{-- Plan heading --}}
                                <div>
                                    <div class="flex items-start justify-between gap-3">
                                        <h3 class="text-xl font-extrabold text-gray-900">
                                            {{ $plan->name }}
                                        </h3>

                                        @if ($plan->prices->contains(fn ($price) => (float) $price->price <= 0))
                                            <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1
                                                         text-xs font-semibold text-emerald-700">
                                                {{ $isArabic ? 'مجانية' : 'Free' }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-3 min-h-12 text-sm leading-6 text-gray-500">
                                        {{ $plan->description
                                            ?? ($isArabic
                                                ? 'كل ما تحتاجه لمساعدة فريقك على إنجاز المزيد.'
                                                : 'Everything your team needs to get started.') }}
                                    </p>
                                </div>

                                {{-- Pricing options --}}
                                <div class="mt-6 space-y-3">
                                    @forelse ($plan->prices as $price)
                                        @php
                                            $isFree = (float) $price->price <= 0;
                                            $isCurrentPrice = $currentPriceId !== null
                                                && (int) $currentPriceId === (int) $price->id;

                                            $intervalLabel = match ($price->billing_interval) {
                                                'monthly' => $isArabic ? 'شهريًا' : 'month',
                                                'yearly' => $isArabic ? 'سنويًا' : 'year',
                                                default => $price->billing_interval,
                                            };

                                            $currency = strtoupper($price->currency ?: 'USD');
                                            $formattedPrice = number_format((float) $price->price, 2);
                                            $canCheckout = $isFree || filled($price->gateway_price_id);
                                        @endphp

                                        <div class="rounded-xl border border-gray-100 bg-gray-50/80 p-4">
                                            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                                                <span class="text-2xl font-extrabold tracking-tight text-gray-900">
                                                    {{ $formattedPrice }}
                                                </span>

                                                <span class="text-sm font-semibold text-gray-500">
                                                    {{ $currency }}
                                                </span>

                                                @if (! $isFree)
                                                    <span class="text-sm text-gray-500">
                                                        / {{ $intervalLabel }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if ($price->trial_period_days > 0 && ! $isFree)
                                                <p class="mt-2 text-xs font-medium text-emerald-700">
                                                    {{ $isArabic
                                                        ? 'فترة تجريبية تصل إلى ' . $price->trial_period_days . ' يومًا للمشتركين المؤهلين'
                                                        : $price->trial_period_days . '-day trial for eligible first-time subscribers' }}
                                                </p>
                                            @endif

                                            @if ($isCurrentPrice)
                                                <p class="mt-2 text-xs font-semibold text-indigo-700">
                                                    {{ $isArabic ? 'هذا هو سعر اشتراكك الحالي' : 'Your current subscription price' }}
                                                </p>
                                            @endif

                                            @if ($isCurrentPlan && ! $isCurrentPrice)
                                                <p class="mt-2 text-xs text-gray-500">
                                                    {{ $isArabic
                                                        ? 'سعر آخر ضمن خطتك الحالية'
                                                        : 'Another price option for your current plan' }}
                                                </p>
                                            @endif

                                            {{-- Subscription action --}}
                                            <div class="mt-4">
                                                @if (! $canManageBilling)
                                                    <button type="button" disabled
                                                        class="w-full cursor-not-allowed rounded-xl bg-gray-100 px-4 py-2.5
                                                               text-sm font-semibold text-gray-400">
                                                        {{ $isArabic ? 'غير متاح لدورك' : 'Not available for your role' }}
                                                    </button>

                                                @elseif ($isCurrentPrice)
                                                    <button type="button" disabled
                                                        class="w-full cursor-not-allowed rounded-xl bg-gray-100 px-4 py-2.5
                                                               text-sm font-semibold text-gray-500">
                                                        {{ $isArabic ? 'مشترك حاليًا' : 'Current subscription' }}
                                                    </button>

                                                @elseif (! $canCheckout)
                                                    <button type="button" disabled
                                                        class="w-full cursor-not-allowed rounded-xl bg-gray-100 px-4 py-2.5
                                                               text-sm font-semibold text-gray-400">
                                                        {{ $isArabic ? 'غير متاحة للدفع حاليًا' : 'Currently unavailable' }}
                                                    </button>

                                                @elseif ($isFree)
                                                    <form action="{{ route('subscriptions.subscribe') }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="plan_price_id" value="{{ $price->id }}">
                                                        <button type="submit"
                                                            class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5
                                                                   text-sm font-bold text-gray-700 transition hover:border-indigo-300
                                                                   hover:bg-indigo-50 hover:text-indigo-700
                                                                   focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                                            {{ $isArabic ? 'اختيار الخطة المجانية' : 'Choose free plan' }}
                                                        </button>
                                                    </form>

                                                @else
                                                    <form
                                                        action="{{ route('subscriptions.checkout') }}"
                                                        method="POST"
                                                        data-stripe-checkout
                                                        data-error-message="{{ $isArabic
                                                            ? 'تعذر بدء عملية الدفع. يرجى المحاولة مرة أخرى.'
                                                            : 'Could not start checkout. Please try again.' }}"
                                                    >
                                                        @csrf
                                                        <input type="hidden" name="plan_price_id" value="{{ $price->id }}">

                                                        <button type="submit"
                                                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl
                                                                   bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white
                                                                   shadow-sm transition hover:bg-indigo-700
                                                                   focus:outline-none focus:ring-2 focus:ring-indigo-500
                                                                   focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60">
                                                            <span data-button-label>
                                                                {{ $isArabic ? 'الاشتراك والدفع' : 'Subscribe and pay' }}
                                                            </span>

                                                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                                 viewBox="0 0 24 24" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                        stroke-width="2"
      d="{{ $isArabic ? 'M19 12H5m7 7-7-7 7-7' : 'M5 12h14m-7-7 7 7-7 7' }}" />
                                                            </svg>
                                                        </button>

                                                        <p data-checkout-error role="alert"
                                                          class="mt-2 hidden text-sm text-red-600"></p>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="rounded-xl border border-dashed border-gray-200 p-4 text-sm text-gray-500">
                                            {{ $isArabic
                                                ? 'لا توجد أسعار نشطة لهذه الخطة حاليًا.'
                                                : 'No active prices are configured for this plan.' }}
                                        </div>
                                    @endforelse
                                </div>

                                {{-- Features --}}
                                <div class="my-6 border-t border-gray-100"></div>

                                <div>
                                    <h4 class="text-sm font-bold text-gray-900">
                                        {{ $isArabic ? 'الميزات المتضمنة' : 'What is included' }}
                                    </h4>

                                    @if ($enabledFeatures->isNotEmpty())
                                        <ul class="mt-4 space-y-3">
                                            @foreach ($enabledFeatures as $planFeature)
                                                <li class="flex items-start gap-3 text-sm text-gray-600">
                                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-50">
                                                        <svg class="h-3.5 w-3.5 text-emerald-600"
                                                             fill="none" stroke="currentColor"
                                                             viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                    </span>

                                                    <span class="min-w-0 flex-1">
                                                        <span class="font-medium text-gray-800">
                                                            {{ $planFeature->feature->name }}
                                                        </span>

                                                        @if (! $planFeature->feature->is_boolean)
                                                            <span class="mt-0.5 block text-xs text-gray-500">
                                                                {{ $isArabic ? 'الحد:' : 'Limit:' }}

                                                                <strong class="font-semibold text-gray-700">
                                                                    {{ $planFeature->limit_value ?? ($isArabic ? 'غير محدود' : 'Unlimited') }}
                                                                </strong>
                                                            </span>
                                                        @endif
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="mt-3 text-sm text-gray-400">
                                            {{ $isArabic
                                                ? 'لم تُضف ميزات لهذه الخطة بعد.'
                                                : 'No features have been configured for this plan yet.' }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            {{-- Footer --}}
            <div class="mt-10 text-center">
                <p class="text-sm text-gray-500">
                    {{ $isArabic
                        ? 'تتم معالجة المدفوعات عبر بوابة الدفع المهيأة في النظام.'
                        : 'Payments are processed through the payment gateway configured for this application.' }}
                </p>

                <a href="{{ route('subscriptions.index') }}"
                   class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                    {{ $isArabic ? 'العودة إلى صفحة الاشتراك' : 'Back to subscriptions' }}

                    <svg class="h-4 w-4" fill="none" stroke="currentColor"
                         viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>
    </div>

    <script 
        id="app-config" 
        data-is-arabic="{{ $isArabic ? '1' : '0' }}"
        data-preparing-text="{{ $isArabic ? 'جارٍ تجهيز الدفع...' : 'Preparing checkout...' }}"
        data-portal-text="{{ $isArabic ? 'فتح بوابة الفوترة' : 'Open billing portal' }}"
    ></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const config = document.getElementById('app-config').dataset;
            const isArabic = config.isArabic === '1';
            const preparingCheckoutText = config.preparingText;
            const portalText = config.portalText;

            document.querySelectorAll('[data-stripe-checkout]').forEach((form) => {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    const button = form.querySelector('button[type="submit"]');
                    const label = form.querySelector('[data-button-label]');
                    const error = form.querySelector('[data-checkout-error]');
                    const originalLabel = label.textContent;

                    button.disabled = true;
                    label.textContent = preparingCheckoutText;
                    error.textContent = '';
                    error.classList.add('hidden');

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                        });

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            if (response.status === 409 && data.billing_portal_url) {
                                error.replaceChildren();

                                const message = document.createElement('span');
                                message.textContent = data.message || form.dataset.errorMessage;
                                error.appendChild(message);

                                const portalLink = document.createElement('a');
                                portalLink.href = data.billing_portal_url;
                                portalLink.textContent = portalText;
                                portalLink.className = 'mt-2 inline-flex items-center font-semibold underline underline-offset-4';

                                error.appendChild(document.createElement('br'));
                                error.appendChild(portalLink);
                                error.classList.remove('hidden');
                            } else {
                                const validationMessage = data.errors
                                    ? Object.values(data.errors).flat().join(' ')
                                    : '';

                                error.textContent = data.message || validationMessage || form.dataset.errorMessage;
                                error.classList.remove('hidden');
                            }

                            return;
                        }

                        if (!data.checkout_url) {
                            throw new Error('Missing checkout URL');
                        }

                        window.location.assign(data.checkout_url);
                    } catch (exception) {
                        error.textContent = form.dataset.errorMessage;
                        error.classList.remove('hidden');
                    } finally {
                        button.disabled = false;
                        label.textContent = originalLabel;
                    }
                });
            });
        });
    </script>
</x-app-layout>