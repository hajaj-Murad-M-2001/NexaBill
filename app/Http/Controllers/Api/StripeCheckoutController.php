<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlanPrice;
use App\Services\Billing\StripeCheckoutGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Stripe\Exception\ApiErrorException;

class StripeCheckoutController extends Controller
{
    private const BLOCKING_STATUSES = [
        'trialing',
        'active',
        'past_due',
        'paused',
    ];

    public function checkout(
        Request $request,
        StripeCheckoutGateway $stripe
    ) {
        $request->validate([
            'plan_price_id' => [
                'required',
                Rule::exists('plan_prices', 'id')
                    ->where('is_active', true),
            ],
        ]);

        $user = $request->user();
        $team = $user->currentTeam();

        if (! $team) {
            return response()->json([
                'message' => 'لم يتم العثور على الفريق الحالي.',
            ], 404);
        }

        if (! $user->canManageBilling($team)) {
            return response()->json([
                'message' => 'ليس لديك صلاحية إدارة الفوترة لهذا الفريق.',
            ], 403);
        }

        // اشتراك Stripe القائم يمنع فتح Checkout جديد.
        // الاشتراك المحلي المجاني لا يمنع الترقية.
        if ($team->subscriptions()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->whereNotNull('gateway_subscription_id')
            ->exists()) {
            return response()->json([
                'message' => 'لديك اشتراك قائم. لتغيير الخطة أو تحديث وسيلة الدفع استخدم بوابة العملاء.',
                'billing_portal_url' => route('billing.portal'),
            ], 409);
        }

        $planPrice = PlanPrice::with('plan')->findOrFail(
            $request->plan_price_id
        );

        if (! $planPrice->plan?->is_active) {
            return response()->json([
                'message' => 'هذه الخطة غير متاحة حالياً.',
            ], 422);
        }

        if (! $planPrice->gateway_price_id) {
            return response()->json([
                'message' => 'هذه الخطة غير جاهزة للدفع حالياً، حاول لاحقاً.',
            ], 422);
        }

        // إعادة استخدام Customer الموجود للفريق إن وجد.
        $existingCustomerId = $team->subscriptions()
            ->where('gateway', 'stripe')
            ->whereNotNull('gateway_customer_id')
            ->latest('id')
            ->value('gateway_customer_id');

        $customerParams = $existingCustomerId
            ? ['customer' => $existingCustomerId]
            : ['customer_email' => $user->email];

        $params = [
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price' => $planPrice->gateway_price_id,
                'quantity' => 1,
            ]],
            'mode' => 'subscription',
            'success_url' => config('app.url')
                .'/subscriptions?checkout=success',
            'cancel_url' => config('app.url')
                .'/subscriptions?checkout=canceled',
            'client_reference_id' => (string) $team->id,
            'metadata' => [
                'team_id' => $team->id,
                'plan_price_id' => $planPrice->id,
            ],
        ];

        $trialDays = (int) $planPrice->trial_period_days;

        $isFirstSubscription = ! $team->subscriptions()
            ->withTrashed()
            ->whereNotNull('gateway_subscription_id')
            ->exists();

        if ($trialDays > 0 && $isFirstSubscription) {
            $params['subscription_data'] = [
                'trial_period_days' => $trialDays,
            ];

            $params['metadata']['trial_days'] = $trialDays;
        }

        $params += $customerParams;

        try {
            $checkoutUrl = $stripe->createSubscriptionSession($params);
        } catch (ApiErrorException $e) {
            report($e);

            return response()->json([
                'message' => 'تعذر بدء عملية الدفع، حاول لاحقاً.',
            ], 502);
        }

        return response()->json([
            'status' => 'success',
            'checkout_url' => $checkoutUrl,
        ]);
    }
}
