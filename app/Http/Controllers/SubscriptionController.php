<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Team;
use App\Services\AuditLogService;
use App\Services\Billing\SubscriptionCancellation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Stripe\BillingPortal\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;

class SubscriptionController extends Controller
{
    public function __construct(
        private AuditLogService $auditLogs
    ) {}

    public function index(Request $request)
    {
        $team = $request->user()->currentTeam();
        $activeSubscription = $team?->activeSubscription;

        $plans = Plan::with([
            'prices' => fn ($query) => $query->where('is_active', true),
            'planFeatures.feature',
        ])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $featuresUsage = $team
            ? $team->featuresUsageSummary()
            : collect();

        $hasBillingAccount = $team !== null

            && $this->stripeCustomerIdFor($team) !== null;

        $eligibleForTrial = $team !== null
            && ! $team->subscriptions()
                ->withTrashed()
                ->whereNotNull('gateway_subscription_id')
                ->exists();

        return view('subscriptions.index', compact(
            'team',
            'activeSubscription',
            'plans',
            'featuresUsage',
            'hasBillingAccount',
            'eligibleForTrial'
        ));
    }

    public function subscribe(Request $request)
    {
        $request->validate([
            'plan_price_id' => [
                'required',
                Rule::exists('plan_prices', 'id')->where('is_active', true),
            ],
        ]);

        $team = $this->billingTeam($request);

        $planPrice = PlanPrice::with('plan')
            ->findOrFail($request->plan_price_id);

        abort_if(
            (float) $planPrice->price > 0,
            403,
            'هذه الخطة مدفوعة، استخدم زر الاشتراك والدفع.'
        );

        $result = DB::transaction(function () use ($team, $planPrice) {
            $lockedTeam = Team::whereKey($team->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = $lockedTeam->activeSubscription;

            if ($existing && $existing->gateway_subscription_id) {
                return false;
            }

            $periodStart = now();

            $attributes = [
                'plan_price_id' => $planPrice->id,
                'status' => 'active',
                'starts_at' => $periodStart,
                'current_period_start' => $periodStart,
                'ends_at' => null,
                'trial_ends_at' => null,
                'canceled_at' => null,
                'past_due_since' => null,
            ];
            if ($existing) {
                $existing->update($attributes);
                $subscription = $existing->fresh();
            } else {
                $subscription = $lockedTeam->subscriptions()->create($attributes);
            }

            $this->auditLogs->log(
                action: 'subscription.activated',
                team: $lockedTeam,
                user: auth()->user(),
                subject: $subscription,
                description: 'تم تفعيل اشتراك جديد أو تغيير الخطة.',
                properties: [
                    'plan_price_id' => $planPrice->id,
                    'plan_name' => $planPrice->plan->name,
                    'billing_interval' => $planPrice->billing_interval,
                ],
                category: 'subscription',
            );

            return true;
        });

        if (! $result) {
            return redirect()
                ->route('subscriptions.index')
                ->with(
                    'error',
                    'لديك اشتراك مدفوع فعّال. ألغِه أولاً، وبعد انتهائه بتقدر تنتقل للخطة المجانية.'
                );
        }

        return redirect()
            ->route('subscriptions.index')
            ->with(
                'success',
                "تم تفعيل خطة {$planPrice->plan->name}."
            );
    }

    public function customerPortal(Request $request)
    {
        $team = $this->billingTeam($request);

        $customerId = $this->stripeCustomerIdFor($team);

        if (! $customerId) {
            return redirect()
                ->back()
                ->with('error', 'لا يوجد حساب دفع مرتبط بهذا الفريق.');
        }

        Stripe::setApiKey(config('services.stripe.secret'));

        try {
            $session = Session::create([
                'customer' => $customerId,
                'return_url' => route('subscriptions.index'),
            ]);
        } catch (ApiErrorException $e) {
            Log::error(
                'Stripe billing portal session failed: '.$e->getMessage()
            );

            return redirect()
                ->back()
                ->with(
                    'error',
                    'تعذّر فتح بوابة الدفع حالياً. حاول مرة ثانية.'
                );
        }

        return redirect()->away($session->url);
    }

    public function cancel(
        Request $request,
        SubscriptionCancellation $cancellation
    ) {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:150',
            'reason_details' => 'nullable|string|max:340',
        ]);

        $reason = collect([
            $validated['reason'] ?? null,
            $validated['reason_details'] ?? null,
        ])
            ->filter()
            ->implode(' - ') ?: null;

        $team = $this->billingTeam($request);
        $subscription = $team->activeSubscription;

        if (! $cancellation->canCancel($subscription)) {
            return redirect()
                ->route('subscriptions.index')
                ->with(
                    'error',
                    'لا يوجد اشتراك فعال لإلغائه.'
                );
        }

        try {
            $cancellation->schedule($subscription, $reason);

            $this->auditLogs->log(
                action: 'subscription.cancellation_scheduled',
                team: $team,
                user: $request->user(),
                subject: $subscription,
                description: 'تمت جدولة إلغاء الاشتراك.',
                properties: [
                    'reason' => $reason,
                    'ends_at' => $subscription->ends_at?->toDateTimeString(),
                    'gateway' => $subscription->gateway,
                ],
                category: 'subscription',
            );
        } catch (ApiErrorException $e) {
            report($e);

            return redirect()
                ->route('subscriptions.index')
                ->with(
                    'error',
                    'تعذّر إلغاء الاشتراك حالياً. حاول مرة ثانية.'
                );
        }

        return redirect()
            ->route('subscriptions.index')
            ->with(
                'success',
                'تم تسجيل طلب الإلغاء. سيبقى اشتراكك فعالاً حتى نهاية الفترة الحالية.'
            );
    }

    public function resume(
        Request $request,
        SubscriptionCancellation $cancellation
    ) {
        $team = $this->billingTeam($request);
        $subscription = $team->activeSubscription;

        if (! $cancellation->canResume($subscription)) {
            return redirect()
                ->route('subscriptions.index')
                ->with(
                    'error',
                    'لا يوجد اشتراك ملغي ضمن فترته المدفوعة لاستئنافه.'
                );
        }

        try {
            $cancellation->undo($subscription);

            $this->auditLogs->log(
                action: 'subscription.resumed',
                team: $team,
                user: $request->user(),
                subject: $subscription,
                description: 'تم استئناف الاشتراك وإلغاء طلب الإلغاء.',
                properties: [
                    'status' => $subscription->status,
                    'ends_at' => $subscription->ends_at?->toDateTimeString(),
                    'gateway' => $subscription->gateway,
                ],
                category: 'subscription',
            );
        } catch (ApiErrorException $e) {
            report($e);

            return redirect()
                ->route('subscriptions.index')
                ->with(
                    'error',
                    'تعذّر استئناف الاشتراك حالياً. حاول مرة ثانية.'
                );
        }

        return redirect()
            ->route('subscriptions.index')
            ->with(
                'success',
                'تم إعادة تفعيل اشتراكك بنجاح.'
            );
    }

    private function billingTeam(Request $request): Team
    {
        $user = $request->user();
        $team = $user->currentTeam();

        abort_unless($team, 404);

        abort_unless(
            $user->canManageBilling($team),
            403,
            'ليس لديك صلاحية إدارة الفوترة لهذا الفريق.'
        );

        return $team;
    }

    private function stripeCustomerIdFor(Team $team): ?string
    {
        return $team->subscriptions()
            ->where('gateway', 'stripe')
            ->whereNotNull('gateway_customer_id')
            ->latest('id')
            ->value('gateway_customer_id');
    }
}
