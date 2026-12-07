<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ManualPaymentRequest;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;
use Illuminate\View\View;

class PlatformAdminController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'new_users' => User::where('created_at', '>=', now()->subDays(30))->count(),

            'total_teams' => Team::count(),
            'personal_teams' => Team::where('personal_team', true)->count(),
            'organization_teams' => Team::where('personal_team', false)->count(),

            'active_subscriptions' => Subscription::where('status', 'active')->count(),
            'trialing_subscriptions' => Subscription::where('status', 'trialing')->count(),
            'past_due_subscriptions' => Subscription::where('status', 'past_due')->count(),
            'canceled_subscriptions' => Subscription::where('status', 'canceled')->count(),
            'canceled_with_access' => Subscription::where('status', 'canceled')
                ->whereNotNull('ends_at')
                ->where('ends_at', '>', now())
                ->count(),
            'expired_subscriptions' => Subscription::where('status', 'expired')->count(),

            'total_invoices' => Invoice::count(),
            'paid_invoices' => Invoice::where('status', 'paid')->count(),
            'pending_invoices' => Invoice::where('status', 'pending')->count(),
            'unpaid_invoices' => Invoice::whereIn('status', ['pending', 'open'])->count(),
            'overdue_invoices' => Invoice::where('status', 'overdue')->count(),
            'failed_invoices' => Invoice::where('status', 'failed')->count(),
        ];

        $revenueByCurrency = Invoice::query()
            ->where('status', 'paid')
            ->selectRaw('currency, SUM(total) as amount')
            ->groupBy('currency')
            ->get();

        $recentUsers = User::latest()
            ->take(5)
            ->get(['id', 'name', 'email', 'created_at']);

        $recentSubscriptions = Subscription::with('team:id,name')
            ->latest()
            ->take(5)
            ->get();

        $recentInvoices = Invoice::with('team:id,name')
            ->latest()
            ->take(5)
            ->get();

        $pendingManualPaymentRequests = ManualPaymentRequest::with([
            'team:id,name',
            'requester:id,name,email',
            'planPrice.plan',
        ])
            ->where('status', ManualPaymentRequest::STATUS_PENDING)
            ->latest()
            ->get();

        return view('platform-admin.dashboard', compact(
            'stats',
            'revenueByCurrency',
            'recentUsers',
            'recentSubscriptions',
            'recentInvoices',
            'pendingManualPaymentRequests'
        ));
    }
}
