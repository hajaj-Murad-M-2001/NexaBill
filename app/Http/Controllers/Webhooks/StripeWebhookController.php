<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PlanPrice;
use App\Models\StripeWebhookEvent;
use App\Models\Subscription;
use App\Models\Team;
use App\Notifications\PaymentFailedNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\HttpFoundation\Response;

class StripeWebhookController extends Controller
{
    public function handleWebhook(Request $request): Response
    {
        $endpointSecret = config('services.stripe.webhook_secret');
        $signature = $request->header('Stripe-Signature');

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $signature,
                $endpointSecret
            );
        } catch (\UnexpectedValueException|SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature verification failed: '.$e->getMessage());

            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        Log::info("Stripe Webhook Received: {$event->type} ({$event->id})");

        // سجّل الحدث - لو موجود من قبل بيرجّع نفس الصف
        $record = StripeWebhookEvent::firstOrCreate(
            ['event_id' => $event->id],
            ['type' => $event->type]
        );

        try {
            $alreadyProcessed = DB::transaction(function () use ($event, $record) {
                // قفل الصف: لو وصل نفس الحدث مرتين بنفس اللحظة، الثاني بيستنى
                $locked = StripeWebhookEvent::whereKey($record->id)->lockForUpdate()->first();

                if ($locked->processed_at) {
                    return true;
                }

                match ($event->type) {
                    'checkout.session.completed' => $this->handleCheckoutSessionCompleted($event->data->object),
                    'invoice.payment_succeeded' => $this->handlePaymentSucceeded($event->data->object),
                    'invoice.payment_failed' => $this->handlePaymentFailed($event->data->object),
                    'customer.subscription.updated' => $this->handleSubscriptionUpdated($event->data->object),
                    'customer.subscription.deleted' => $this->handleSubscriptionCanceled($event->data->object),
                    default => Log::info("Unhandled Stripe event type: {$event->type}"),
                };

                $locked->update(['processed_at' => now(), 'error' => null]);

                return false;
            });
        } catch (\Throwable $e) {
            // برّا الـ transaction عشان تسجيل الخطأ ما ينعمله rollback
            $record->update(['error' => $e->getMessage()]);
            Log::error("Stripe webhook failed: {$event->type} ({$event->id}) - ".$e->getMessage());

            // 500 => Stripe بيعيد المحاولة
            return response()->json(['message' => 'Processing failed.'], 500);
        }

        return response()->json(['status' => $alreadyProcessed ? 'already_processed' : 'success']);
    }

    /**
     * أول نجاح Checkout - بينشئ صف الاشتراك المحلي لأول مرة باستخدام
     * team_id / plan_price_id من الـ metadata.
     */
    protected function handleCheckoutSessionCompleted(object $session): void
    {
        $teamId = $session->metadata->team_id ?? null;
        $planPriceId = $session->metadata->plan_price_id ?? null;
        $stripeSubscriptionId = $session->subscription ?? null;
        $stripeCustomerId = $session->customer ?? null;

        if (! $teamId || ! $planPriceId || ! $stripeSubscriptionId) {
            Log::warning('Stripe checkout.session.completed بدون team_id/plan_price_id/subscription كافيين - تم تجاهله.');

            return;
        }

        if (Subscription::where('gateway_subscription_id', $stripeSubscriptionId)->exists()) {
            return;
        }

        $team = Team::find($teamId);
        $planPrice = PlanPrice::find($planPriceId);

        if (! $team || ! $planPrice) {
            Log::warning("لم يتم إيجاد الفريق أو السعر المحلي المطابق لـ checkout session (team={$teamId}, plan_price={$planPriceId}).");

            return;
        }

        // [trial] الأيام التجريبية بتجي من الـ metadata اللي حطّيناها وقت إنشاء الجلسة (مش من العميل)
        $trialDays = (int) ($session->metadata->trial_days ?? 0);

        $subscription = $team->subscriptions()->create([
            'plan_price_id' => $planPrice->id,
            'status' => $trialDays > 0 ? 'trialing' : 'active',
            'starts_at' => now(),
            'trial_ends_at' => $trialDays > 0 ? now()->addDays($trialDays) : null,
            'gateway' => 'stripe',
            'gateway_subscription_id' => $stripeSubscriptionId,
            'gateway_customer_id' => $stripeCustomerId,
        ]);

        // [free-plan] لو الفريق كان على خطة مجانية محلية (بدون Stripe)، بننهيها: صار عنده اشتراك مدفوع
        $team->subscriptions()
            ->whereNull('gateway_subscription_id')
            ->whereIn('status', ['active', 'trialing'])
            ->where('id', '!=', $subscription->id)
            ->update(['status' => 'canceled', 'canceled_at' => now()]);

        Log::info("تم إنشاء اشتراك جديد رقم {$subscription->id} للفريق {$team->id} عبر Stripe Checkout.");
    }

    /**
     * نجاح دفع (أول دفعة أو تجديد) - تمديد الدورة، تأكيد active، وإنشاء فاتورة محلية.
     */
    protected function handlePaymentSucceeded(object $invoice): void
    {
        $stripeSubscriptionId = $this->extractSubscriptionId($invoice);

        if (! $stripeSubscriptionId) {
            Log::warning('Stripe invoice.payment_succeeded بدون subscription id - تم تجاهله.');

            return;
        }

        $subscription = Subscription::where('gateway_subscription_id', $stripeSubscriptionId)->first();

        if (! $subscription) {
            // أحياناً invoice.payment_succeeded بيوصل قبل checkout.session.completed.
            // بنرمي exception عشان الحدث ما يتعلّم "processed" وStripe يعيد المحاولة.
            throw new \RuntimeException("لم يتم إيجاد اشتراك محلي مطابق بعد لـ Stripe subscription: {$stripeSubscriptionId}");
        }

        $periodStart = isset($invoice->lines->data[0]->period->start)
            ? Carbon::createFromTimestamp($invoice->lines->data[0]->period->start)
            : $subscription->starts_at;

        $periodEnd = isset($invoice->lines->data[0]->period->end)
            ? Carbon::createFromTimestamp($invoice->lines->data[0]->period->end)
            : $subscription->ends_at;

        // لا نعيد تفعيل اشتراك انتهى فعلاً (حدث متأخر/غير مرتب).
        // canceled_at ما منلمسه هون: customer.subscription.updated هو المسؤول عنه
        // (دفعة تسوية proration مثلاً ما لازم تلغي "إلغاء بنهاية الفترة").
        if (! in_array($subscription->status, ['canceled', 'expired'], true)) {
            // [trial] فاتورة التجربة المجانية قيمتها صفر: لا تحوّل trialing لـ active.
            // الاشتراك بيصير active بأول دفعة فعلية، أو لما customer.subscription.updated يأكّد.
            $isFreeTrialInvoice = $subscription->status === 'trialing'
                && (int) ($invoice->amount_paid ?? 0) === 0;

            $updates = [
                'ends_at' => $periodEnd,
                'past_due_since' => null, // الدفع نجح: انتهت فترة السماح
            ];

            if (! $isFreeTrialInvoice) {
                $updates['status'] = 'active';
            }

            $subscription->update($updates);
        }

        if (! Invoice::withTrashed()->where('gateway_invoice_id', $invoice->id)->exists()) {
            Invoice::create([
                'team_id' => $subscription->team_id,
                'subscription_id' => $subscription->id,
                'status' => 'paid',
                'currency' => strtoupper($invoice->currency ?? 'usd'),
                'subtotal' => ($invoice->subtotal ?? $invoice->amount_paid ?? 0) / 100,
                'discount_amount' => ($invoice->total_discount_amounts[0]->amount ?? 0) / 100,
                'tax_amount' => ($invoice->tax ?? 0) / 100,
                'billing_period_start' => $periodStart,
                'billing_period_end' => $periodEnd,
                'paid_at' => now(),
                'gateway' => 'stripe',
                'gateway_invoice_id' => $invoice->id,
            ]);
        }

        Log::info("تم تجديد الاشتراك رقم {$subscription->id} بنجاح حتى {$periodEnd}.");
    }

    /**
     * فشل دفع - الحالة past_due + (لاحقاً) إشعار للمستخدم.
     */
    protected function handlePaymentFailed(object $invoice): void
    {
        $stripeSubscriptionId = $this->extractSubscriptionId($invoice);

        if (! $stripeSubscriptionId) {
            Log::warning('Stripe invoice.payment_failed بدون subscription id - تم تجاهله.');

            return;
        }

        $subscription = Subscription::where('gateway_subscription_id', $stripeSubscriptionId)->first();

        if (! $subscription) {
            Log::warning("لم يتم إيجاد اشتراك محلي مطابق لفشل الدفع لـ Stripe subscription: {$stripeSubscriptionId}");

            return;
        }

        // حدث متأخر لاشتراك انتهى: ما نحوّله لـ past_due
        if (in_array($subscription->status, ['canceled', 'expired'], true)) {
            return;
        }

        // الإيميل بس عند أول فشل بالدورة؛ إعادات المحاولة من Stripe ما بتكرره
        $isFirstFailure = $subscription->past_due_since === null;

        $subscription->update([
            'status' => 'past_due',
            // وقت أول فشل فقط؛ الفشل المتكرر ما بيمدّد فترة السماح
            'past_due_since' => $subscription->past_due_since ?? now(),
        ]);

        if ($isFirstFailure) {
            // الإشعار بينرسل بعد نجاح الـ transaction (afterCommit)، فلو المعالجة فشلت ما بيطلع إيميل
            Team::find($subscription->team_id)?->owner?->notify(new PaymentFailedNotification($subscription));
        }

        Log::warning("فشل الدفع للاشتراك رقم {$subscription->id} - تم تحويل الحالة إلى past_due.");
    }

    /**
     * أي تغيير على الاشتراك من جهة Stripe: ترقية/تخفيض، إلغاء بنهاية الفترة، تغيّر الحالة.
     * غيّر 'gateway_price_id' لاسم العمود الفعلي اللي بيخزّن Stripe price id عندك.
     */
    protected function handleSubscriptionUpdated(object $stripeSubscription): void
    {
        $subscription = Subscription::where('gateway_subscription_id', $stripeSubscription->id)->first();

        if (! $subscription) {
            Log::warning("لم يتم إيجاد اشتراك محلي مطابق لتحديث الاشتراك: {$stripeSubscription->id}");

            return;
        }

        // تحديث متأخر بعد انتهاء الاشتراك: تجاهله
        if (in_array($subscription->status, ['canceled', 'expired'], true)) {
            return;
        }

        $updates = [];

        // 1) تغيّر الخطة
        $stripePriceId = $stripeSubscription->items->data[0]->price->id ?? null;

        if ($stripePriceId) {
            $planPrice = PlanPrice::where('gateway_price_id', $stripePriceId)->first();

            if ($planPrice && $planPrice->id !== $subscription->plan_price_id) {
                $updates['plan_price_id'] = $planPrice->id;
            }
        }

        // 2) تغيّر الحالة (canceled بتتعامل معها customer.subscription.deleted)
        $status = match ($stripeSubscription->status ?? null) {
            'active' => 'active',
            'trialing' => 'trialing',
            'past_due', 'unpaid' => 'past_due',
            default => null,
        };

        if ($status) {
            $updates['status'] = $status;

            // فترة السماح: نسجّل أول لحظة past_due، ونصفّرها لما يرجع الاشتراك سليم
            $updates['past_due_since'] = $status === 'past_due'
                ? ($subscription->past_due_since ?? now())
                : null;
        }

        // 3) إلغاء بنهاية الفترة: الاشتراك بيضل فعّال لحد ends_at.
        // منحتفظ بوقت الإلغاء الأصلي بدل ما نحرّكه مع كل تحديث.
        $updates['canceled_at'] = ($stripeSubscription->cancel_at_period_end ?? false)
            ? ($subscription->canceled_at ?? now())
            : null;

        // 4) نهاية الدورة الحالية (الإصدارات الحديثة نقلتها لـ items)
        $periodEnd = $stripeSubscription->current_period_end
            ?? $stripeSubscription->items->data[0]->current_period_end
            ?? null;

        if ($periodEnd) {
            $updates['ends_at'] = Carbon::createFromTimestamp($periodEnd);
        }

        // [trial] نهاية التجربة الفعلية من Stripe (أدق من الحساب المحلي)
        if (isset($stripeSubscription->trial_end)) {
            $updates['trial_ends_at'] = Carbon::createFromTimestamp($stripeSubscription->trial_end);
        }

        $subscription->update($updates);

        Log::info("تم تحديث الاشتراك رقم {$subscription->id} من Stripe.", $updates);
    }

    protected function handleSubscriptionCanceled(object $stripeSubscription): void
{
    $subscription = Subscription::where(
        'gateway_subscription_id',
        $stripeSubscription->id
    )->first();

    if (! $subscription) {
        Log::warning(
            "لم يتم إيجاد اشتراك محلي مطابق لعملية الإلغاء: {$stripeSubscription->id}"
        );

        return;
    }

    $subscription->forceFill([
        'status' => 'canceled',
        'canceled_at' => $subscription->canceled_at ?? now(),
    ])->save();

    Log::info(
        "تم إلغاء الاشتراك رقم {$subscription->id} بناءً على إشعار Stripe."
    );
}
    protected function extractSubscriptionId(object $invoice): ?string
    {
        return $invoice->subscription
            ?? $invoice->parent->subscription_details->subscription
            ?? null;
    }
}