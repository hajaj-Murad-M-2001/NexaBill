<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ManualPaymentRequest;
use App\Models\PlanPrice;
use App\Models\Team;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManualPaymentController extends Controller
{
    public function create(Request $request)
    {
        $validated = $request->validate([
            'plan_price_id' => [
                'required',
                'integer',
                Rule::exists('plan_prices', 'id')
                    ->where('is_active', true),
            ],
        ]);

        $user = $request->user();
        $team = $user->currentTeam();

        if (! $team) {
            return back()->with('error', 'لم يتم العثور على الفريق الحالي.');
        }

        if (! $user->canManageBilling($team)) {
            abort(403, 'ليس لديك صلاحية إدارة الفوترة لهذا الفريق.');
        }

        $planPrice = PlanPrice::with('plan')
            ->findOrFail($validated['plan_price_id']);

        if (! $planPrice->plan?->is_active || $planPrice->price <= 0) {
            return back()->with('error', 'هذه الخطة غير متاحة للدفع.');
        }

        if ($planPrice->currency !== 'USD') {
            return back()->with('error', 'الدفع عبر PayPal متاح حالياً بالدولار الأمريكي فقط.');
        }

        $hasPaidSubscription = $team->subscriptions()
            ->withAccess()
            ->whereHas('planPrice', function ($query) {
                $query->where('price', '>', 0);
            })
            ->exists();

        if ($hasPaidSubscription) {
            return back()->with(
                'error',
                'لديك اشتراك مدفوع فعّال بالفعل. يرجى مراجعة إدارة الاشتراك أولاً.'
            );
        }

        $hasStripeSubscription = $team->subscriptions()
            ->withAccess()
            ->whereNotNull('gateway_subscription_id')
            ->exists();

        if ($hasStripeSubscription) {
            return back()->with(
                'error',
                'لديك اشتراك مرتبط بـ Stripe. يرجى إدارة اشتراكك الحالي أولاً.'
            );
        }

        $paypalMeUrl = config('services.paypal.me_url');

        if (! $paypalMeUrl) {
            return back()->with('error', 'رابط PayPal غير مضبوط حالياً.');
        }

        $paymentRequest = ManualPaymentRequest::create([
            'team_id' => $team->id,
            'requested_by' => $user->id,
            'plan_price_id' => $planPrice->id,
            'amount' => $planPrice->price,
            'currency' => $planPrice->currency,
            'billing_interval' => $planPrice->billing_interval,
            'gateway' => 'paypal',
            'status' => ManualPaymentRequest::STATUS_PENDING,
        ]);

        $amount = number_format((float) $paymentRequest->amount, 2, '.', '');

        $paypalUrl = rtrim($paypalMeUrl, '/').'/'.$amount.'USD';

        return redirect()->away($paypalUrl);
    }

    public function reject(Request $request, ManualPaymentRequest $manualPaymentRequest)
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $manualPaymentRequest, $validated) {
            $paymentRequest = ManualPaymentRequest::whereKey($manualPaymentRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $paymentRequest->isPending(),
                422,
                'طلب الدفع تمت مراجعته مسبقاً.'
            );

            $paymentRequest->update([
                'status' => ManualPaymentRequest::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'admin_note' => $validated['admin_note'] ?? null,
            ]);

            app(AuditLogService::class)->log(
                action: 'manual_payment.rejected',
                team: $paymentRequest->team,
                user: $request->user(),
                subject: $paymentRequest,
                description: 'تم رفض طلب الدفع اليدوي عبر PayPal.',
                properties: [
                    'amount' => $paymentRequest->amount,
                    'currency' => $paymentRequest->currency,
                    'plan_price_id' => $paymentRequest->plan_price_id,
                ],
                category: 'billing',
            );
        });

        return redirect()
            ->route('platform-admin.dashboard')
            ->with('success', 'تم رفض طلب الدفع بنجاح.');
    }

    public function approve(Request $request, ManualPaymentRequest $manualPaymentRequest)
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $manualPaymentRequest, $validated) {
            $paymentRequest = ManualPaymentRequest::whereKey($manualPaymentRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $paymentRequest->isPending(),
                422,
                'طلب الدفع تمت مراجعته مسبقاً.'
            );

            abort_unless(
                $paymentRequest->gateway === 'paypal'
                    && $paymentRequest->currency === 'USD'
                    && (float) $paymentRequest->amount > 0,
                422,
                'بيانات طلب الدفع غير صالحة.'
            );

            abort_unless(
                in_array($paymentRequest->billing_interval, ['monthly', 'yearly'], true),
                422,
                'فترة الفوترة غير مدعومة.'
            );

            $team = Team::whereKey($paymentRequest->team_id)
                ->lockForUpdate()
                ->firstOrFail();

            $planPrice = PlanPrice::with('plan')
                ->whereKey($paymentRequest->plan_price_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $planPrice->plan?->is_active,
                422,
                'الخطة المرتبطة بالطلب لم تعد نشطة.'
            );

            abort_unless(
                number_format((float) $paymentRequest->amount, 2, '.', '') ===
                    number_format((float) $planPrice->price, 2, '.', '')
                    && $paymentRequest->currency === $planPrice->currency
                    && $paymentRequest->billing_interval === $planPrice->billing_interval
                    && (float) $planPrice->price > 0
                    && $planPrice->currency === 'USD',
                422,
                'سعر الخطة تغير منذ إنشاء طلب الدفع. يجب إنشاء طلب جديد.'
            );
            $accessibleSubscriptions = $team->subscriptions()
                ->withAccess()
                ->with('planPrice')
                ->lockForUpdate()
                ->get();

            $hasPaidSubscription = $accessibleSubscriptions->contains(
                fn ($subscription) => (float) $subscription->planPrice->price > 0
            );

            abort_unless(
                ! $hasPaidSubscription,
                422,
                'الفريق لديه اشتراك مدفوع قائم بالفعل.'
            );

            $periodStart = now();

            $periodEnd = match ($paymentRequest->billing_interval) {
                'monthly' => $periodStart->copy()->addMonthNoOverflow(),
                'yearly' => $periodStart->copy()->addYearNoOverflow(),
            };
            $hasExternalSubscription = $accessibleSubscriptions->contains(
                fn ($subscription) => filled($subscription->gateway_subscription_id)
                    || $subscription->gateway === 'stripe'
            );

            abort_unless(
                ! $hasExternalSubscription,
                422,
                'لا يمكن استبدال اشتراك مرتبط ببوابة دفع خارجية.'
            );

            $subscriptionAttributes = [
                'plan_price_id' => $planPrice->id,
                'status' => 'active',
                'starts_at' => $periodStart,
                'current_period_start' => $periodStart,
                'ends_at' => $periodEnd,
                'trial_ends_at' => null,
                'canceled_at' => null,
                'past_due_since' => null,
                'gateway' => 'paypal',
                'gateway_customer_id' => null,
                'gateway_subscription_id' => null,
            ];

            foreach ($accessibleSubscriptions as $oldSubscription) {
                $oldSubscription->update([
                    'status' => 'expired',
                    'ends_at' => now(),
                ]);
            }

            $subscription = $team->subscriptions()->create(
                $subscriptionAttributes
            );

            $invoice = Invoice::create([
                'team_id' => $team->id,
                'subscription_id' => $subscription->id,
                'status' => 'paid',
                'currency' => $paymentRequest->currency,
                'subtotal' => $paymentRequest->amount,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'billing_period_start' => $periodStart,
                'billing_period_end' => $periodEnd,
                'paid_at' => now(),
                'gateway' => 'paypal',
            ]);

            $paymentRequest->update([
                'status' => ManualPaymentRequest::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'admin_note' => $validated['admin_note'] ?? null,
                'subscription_id' => $subscription->id,
                'invoice_id' => $invoice->id,
            ]);

            app(AuditLogService::class)->log(
                action: 'manual_payment.approved',
                team: $team,
                user: $request->user(),
                subject: $paymentRequest,
                description: 'تم تأكيد استلام دفعة PayPal وتفعيل الاشتراك.',
                properties: [
                    'amount' => $paymentRequest->amount,
                    'currency' => $paymentRequest->currency,
                    'plan_price_id' => $planPrice->id,
                    'subscription_id' => $subscription->id,
                    'invoice_id' => $invoice->id,
                ],
                category: 'billing',
            );
        });

        return redirect()
            ->route('platform-admin.dashboard')
            ->with('success', 'تم تأكيد الدفع وتفعيل الاشتراك بنجاح.');
    }
}
