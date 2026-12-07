<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $team = $user->currentTeam();

        abort_unless($team, 404, 'No associated team found.');

        $subscription = $team->activeSubscription;

        $invoices = $team->invoices();

        $stats = [
            'active_subscriptions' => $team->subscriptions()
                ->whereIn('status', ['active', 'trialing'])
                ->count(),

            'paid_invoices' => (clone $invoices)
                ->where('status', 'paid')
                ->count(),

            'paid_amount' => (clone $invoices)
                ->where('status', 'paid')
                ->sum('total'),

            'pending_invoices' => (clone $invoices)
                ->whereIn('status', ['pending', 'open'])
                ->count(),

            'pending_amount' => (clone $invoices)
                ->whereIn('status', ['pending', 'open'])
                ->sum('total'),

            'overdue_invoices' => (clone $invoices)
                ->where('status', 'overdue')
                ->count(),

            'overdue_amount' => (clone $invoices)
                ->where('status', 'overdue')
                ->sum('total'),
        ];
        $invoiceAmountsByStatus = (clone $invoices)
            ->whereIn('status', ['paid', 'pending', 'open', 'overdue'])
            ->selectRaw('status, currency, SUM(total) as amount')
            ->groupBy('status', 'currency')
            ->get()
            ->groupBy('status');

        $pendingAmountsByCurrency = (clone $invoices)
            ->whereIn('status', ['pending', 'open'])
            ->selectRaw('currency, SUM(total) as amount')
            ->groupBy('currency')
            ->get();

        $paidRevenue = $stats['paid_amount'];

        $recentInvoices = (clone $invoices)
            ->latest()
            ->limit(5)
            ->get();

        $upcomingRenewals = $team->subscriptions()
            ->with(['planPrice.plan'])
            ->active()
            ->endingWithin(30)
            ->orderBy('ends_at')
            ->get();

        $upcomingRenewalsCount = $upcomingRenewals->count();

        return view('dashboard', compact(
            'team',
            'subscription',
            'stats',
            'invoiceAmountsByStatus',
            'pendingAmountsByCurrency',
            'paidRevenue',
            'recentInvoices',
            'upcomingRenewals',
            'upcomingRenewalsCount'
        ));
    }
}
