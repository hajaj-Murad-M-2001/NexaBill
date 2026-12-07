<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\Billing\SubscriptionCancellation;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

class SubscriptionDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $team = $user->currentTeam();

        if (! $team) {
            return response()->json([
                'status' => 'error',
                'message' => 'No associated team or account found.',
            ], 404);
        }

        $subscription = $team->activeSubscription;

        $subscriptionData = null;

        if ($subscription) {
            $subscriptionData = [
                'id' => $subscription->id,
                'plan_id' => $subscription->plan->id,
                'plan_name' => $subscription->plan->name,
                'status' => $subscription->status,
                'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'canceled_at' => $subscription->canceled_at?->toIso8601String(),
                'on_grace_period' => $subscription->onGracePeriod(),
                'in_payment_grace' => $team->isInGracePeriod(),
                'payment_grace_ends_at' => $team->graceEndsAt()?->toIso8601String(),
            ];
        }

        $featuresUsage = $team->featuresUsageSummary()
            ->map(function (array $item) {
                return [
                    'feature_code' => $item['feature']->code,
                    'feature_name' => $item['feature']->name,
                    'is_boolean' => $item['is_boolean'],
                    'enabled' => $item['is_boolean'] ? $item['enabled'] : null,
                    'used' => $item['is_boolean'] ? null : $item['used'],
                    'grace_used' => $item['is_boolean'] ? null : ($item['grace_used'] ?? 0),
                    'limit' => $item['is_boolean'] ? null : $item['limit'],
                    'is_unlimited' => ! $item['is_boolean']
                        && $item['limit'] === null,
                    'usage_percent' => $item['is_boolean']
                        ? null
                        : $item['percentage'],
                ];
            })
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'team' => [
                    'id' => $team->id,
                    'name' => $team->name,
                ],
                'subscription' => $subscriptionData,
                'has_active_sub' => $team->hasActiveSubscription(),
                'features' => $featuresUsage,
            ],
        ]);
    }

    public function cancel(
        Request $request,
        SubscriptionCancellation $cancellation,
        AuditLogService $auditLogs
    ) {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $team = $user->currentTeam();

        if (! $team) {
            return response()->json([
                'message' => 'No associated team or account found.',
            ], 404);
        }

        if (! $user->canManageBilling($team)) {
            return response()->json([
                'message' => 'You are not authorized to manage billing for this team.',
            ], 403);
        }

        $subscription = $team->activeSubscription;

        if (! $cancellation->canCancel($subscription)) {
            return response()->json([
                'message' => 'No active subscription is available for cancellation.',
            ], 400);
        }

        try {
            $cancellation->schedule(
                $subscription,
                $request->input('reason')
            );
            $auditLogs->log(
                action: 'subscription.cancellation_scheduled',
                team: $team,
                user: $user,
                subject: $subscription,
                description: 'تمت جدولة إلغاء الاشتراك عبر API.',
                properties: [
                    'reason' => $request->input('reason'),
                    'ends_at' => $subscription->ends_at?->toDateTimeString(),
                    'gateway' => $subscription->gateway,
                    'source' => 'api',
                ],
                category: 'subscription',
            );
        } catch (ApiErrorException $e) {
            report($e);

            return response()->json([
                'message' => 'Unable to cancel the subscription at this time. Please try again.',
            ], 502);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Subscription cancellation has been scheduled successfully. Your subscription will remain active until the end of the current billing period.',
            'ends_at' => $subscription->ends_at?->toIso8601String(),
        ]);
    }

    public function resume(
        Request $request,
        SubscriptionCancellation $cancellation,
        AuditLogService $auditLogs
    ) {
        $user = $request->user();
        $team = $user->currentTeam();

        if (! $team) {
            return response()->json([
                'message' => 'No associated team or account found.',
            ], 404);
        }

        if (! $user->canManageBilling($team)) {
            return response()->json([
                'message' => 'You are not authorized to manage billing for this team.',
            ], 403);
        }

        $subscription = $team->activeSubscription;

        if (! $cancellation->canResume($subscription)) {
            return response()->json([
                'message' => 'No scheduled subscription cancellation is available to resume.',
            ], 400);
        }

        try {
            $cancellation->undo($subscription);
            $auditLogs->log(
                action: 'subscription.resumed',
                team: $team,
                user: $user,
                subject: $subscription,
                description: 'تم استئناف الاشتراك عبر API.',
                properties: [
                    'status' => $subscription->status,
                    'ends_at' => $subscription->ends_at?->toDateTimeString(),
                    'gateway' => $subscription->gateway,
                    'source' => 'api',
                ],
                category: 'subscription',
            );
        } catch (ApiErrorException $e) {
            report($e);

            return response()->json([
                'message' => 'Unable to resume the subscription at this time. Please try again.',
            ], 502);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Your subscription has been successfully resumed.',
            'subscription_status' => $subscription->status,
        ]);
    }
}
