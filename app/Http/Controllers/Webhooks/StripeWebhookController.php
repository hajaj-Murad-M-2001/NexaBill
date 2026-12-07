<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PlanPrice;
use App\Models\StripeWebhookEvent;
use App\Models\Subscription;
use App\Models\Team;
use App\Notifications\PaymentFailedNotification;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\HttpFoundation\Response;

class StripeWebhookController extends Controller
{
    public function __construct(
        private AuditLogService $auditLogs
    ) {}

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
        $this->auditLogs->log(
            action: 'subscription.activated',
            team: $team,
            user: $team->owner,
            subject: $subscription,
            description: 'تم إنشاء اشتراك جديد عبر Stripe Checkout.',
            properties: [
                'plan_price_id' => $planPrice->id,
                'plan_name' => $planPrice->plan->name,
                'billing_interval' => $planPrice->billing_interval,
                'gateway' => 'stripe',
                'trial_days' => $trialDays,
            ],
            category: 'subscription',
        );

        // [free-plan] لو الفريق كان على خطة مجانية محلية (بدون Stripe)، بننهيها: صار عنده اشتراك مدفوع
        $team->subscriptions()
            ->whereNull('gateway_subscription_id')
            ->whereIn('status', ['active', 'trialing'])
            ->where('id', '!=', $subscription->id)
            ->update(['status' => 'canceled', 'canceled_at' => now()]);

        Log::info("تم إنشاء اشتراك جديد رقم {$subscription->id} للفريق {$team->id} عبر Stripe Checkout.");
    }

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
            throw new \RuntimeException("لم يتم إيجاد اشتراك محلي مطابق بعد لـ Stripe subscription: {$stripeSubscriptionId}");
        }

        $periodLine = collect($invoice->lines->data ?? [])->first(
            function ($line) {
                $isProration = $line->parent->subscription_item_details->proration
                    ?? $line->proration
                    ?? false;

                return $isProration !== true;
            }
        );

        $linePeriodStart = $periodLine?->period?->start;
        $linePeriodEnd = $periodLine?->period?->end;

        $periodStart = $linePeriodStart
            ? Carbon::createFromTimestamp($linePeriodStart)
            : $subscription->starts_at;

        $periodEnd = $linePeriodEnd
            ? Carbon::createFromTimestamp($linePeriodEnd)
            : $subscription->ends_at;

        if (! in_array($subscription->status, ['canceled', 'expired'], true)) {
            $isFreeTrialInvoice = $subscription->status === 'trialing'
                && (int) ($invoice->amount_paid ?? 0) === 0;

            $updates = [
                'ends_at' => $periodEnd,
                'past_due_since' => null,
            ];

            if ($linePeriodStart) {
                $updates['current_period_start'] = $periodStart;
            }

            if (! $isFreeTrialInvoice) {
                $updates['status'] = 'active';
            }

            $subscription->update($updates);
        }

        $invoiceAlreadyRecorded = Invoice::withTrashed()
            ->where('gateway_invoice_id', $invoice->id)
            ->exists();

        if (! $invoiceAlreadyRecorded) {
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

            $this->auditLogs->log(
                action: 'subscription.payment_succeeded',
                team: $subscription->team,
                user: $subscription->team->owner,
                subject: $subscription,
                description: 'تم استلام دفعة اشتراك بنجاح عبر Stripe.',
                properties: [
                    'stripe_invoice_id' => $invoice->id,
                    'amount_paid' => ($invoice->amount_paid ?? 0) / 100,
                    'currency' => strtoupper($invoice->currency ?? 'usd'),
                    'billing_period_start' => $periodStart?->toDateTimeString(),
                    'billing_period_end' => $periodEnd?->toDateTimeString(),
                ],
                category: 'subscription',
            );
        }

        Log::info("تم تجديد الاشتراك رقم {$subscription->id} بنجاح حتى {$periodEnd}.");
    }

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
            $this->auditLogs->log(
                action: 'subscription.payment_failed',
                team: $subscription->team,
                user: null,
                subject: $subscription,
                description: 'فشلت عملية دفع اشتراك عبر Stripe.',
                properties: [
                    'stripe_invoice_id' => $invoice->id,
                    'amount_due' => ($invoice->amount_due ?? 0) / 100,
                    'currency' => strtoupper($invoice->currency ?? 'usd'),
                    'gateway' => 'stripe',
                ],
                category: 'subscription',
            );

            // الإشعار يُرسل بعد نجاح المعاملة
            Team::find($subscription->team_id)?->owner?->notify(
                new PaymentFailedNotification($subscription)
            );
        }
        Log::warning("فشل الدفع للاشتراك رقم {$subscription->id} - تم تحويل الحالة إلى past_due.");
    }

    protected function handleSubscriptionUpdated(object $stripeSubscription): void
    {
        $subscription = Subscription::where('gateway_subscription_id', $stripeSubscription->id)->first();

        if (! $subscription) {
            Log::warning("لم يتم إيجاد اشتراك محلي مطابق لتحديث الاشتراك: {$stripeSubscription->id}");

            return;
        }
        $oldValues = [
            'status' => $subscription->status,
            'plan_price_id' => $subscription->plan_price_id,
            'canceled_at' => $subscription->canceled_at?->toDateTimeString(),
            'trial_ends_at' => $subscription->trial_ends_at?->toDateTimeString(),
            'past_due_since' => $subscription->past_due_since?->toDateTimeString(),
            'current_period_start' => $subscription->current_period_start?->toDateTimeString(),
            'ends_at' => $subscription->ends_at?->toDateTimeString(),
        ];

        if (in_array($subscription->status, ['canceled', 'expired'], true)) {
            return;
        }

        $updates = [];

        $stripePriceId = $stripeSubscription->items->data[0]->price->id ?? null;

        if ($stripePriceId) {
            $planPrice = PlanPrice::where('gateway_price_id', $stripePriceId)->first();

            if ($planPrice && $planPrice->id !== $subscription->plan_price_id) {
                $updates['plan_price_id'] = $planPrice->id;
            }
        }

        $status = match ($stripeSubscription->status ?? null) {
            'active' => 'active',
            'trialing' => 'trialing',
            'past_due', 'unpaid' => 'past_due',
            default => null,
        };

        if ($status) {
            $updates['status'] = $status;

            $updates['past_due_since'] = $status === 'past_due'
                ? ($subscription->past_due_since ?? now())
                : null;
        }

        $updates['canceled_at'] = ($stripeSubscription->cancel_at_period_end ?? false)
            ? ($subscription->canceled_at ?? now())
            : null;
        $subscriptionItem = $stripeSubscription->items->data[0] ?? null;

        $periodStart = $stripeSubscription->current_period_start
            ?? $subscriptionItem?->current_period_start
            ?? null;

        $periodEnd = $stripeSubscription->current_period_end
            ?? $subscriptionItem?->current_period_end
            ?? null;

        if ($periodStart) {
            $updates['current_period_start'] = Carbon::createFromTimestamp($periodStart);
        }

        if ($periodEnd) {
            $updates['ends_at'] = Carbon::createFromTimestamp($periodEnd);
        }
        if (isset($stripeSubscription->trial_end)) {
            $updates['trial_ends_at'] = Carbon::createFromTimestamp($stripeSubscription->trial_end);
        }

        $subscription->update($updates);
        $newValues = [
            'status' => $subscription->status,
            'plan_price_id' => $subscription->plan_price_id,
            'canceled_at' => $subscription->canceled_at?->toDateTimeString(),
            'trial_ends_at' => $subscription->trial_ends_at?->toDateTimeString(),
            'past_due_since' => $subscription->past_due_since?->toDateTimeString(),
            'current_period_start' => $subscription->current_period_start?->toDateTimeString(),
            'ends_at' => $subscription->ends_at?->toDateTimeString(),
        ];
        if ($oldValues !== $newValues) {
            $this->auditLogs->log(
                action: 'subscription.updated',
                team: $subscription->team,
                user: null,
                subject: $subscription,
                description: 'تم تحديث بيانات الاشتراك من Stripe.',
                properties: [
                    'old_values' => $oldValues,
                    'new_values' => $newValues,
                    'gateway' => 'stripe',
                ],
                category: 'subscription',
            );
        }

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

        $oldStatus = $subscription->status;
        $shouldLog = $subscription->status !== 'canceled'
        || $subscription->canceled_at === null;

        $subscription->forceFill([
            'status' => 'canceled',
            'canceled_at' => $subscription->canceled_at ?? now(),
        ])->save();

        if ($shouldLog) {
            $this->auditLogs->log(
                action: 'subscription.canceled',
                team: $subscription->team,
                user: null,
                subject: $subscription,
                description: 'تم إلغاء الاشتراك نهائيًا بناءً على إشعار Stripe.',
                properties: [
                    'old_status' => $oldStatus,
                    'new_status' => 'canceled',
                    'gateway' => 'stripe',
                ],
                category: 'subscription',
            );
        }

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
