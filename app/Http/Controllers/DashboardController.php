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

        $stats = [
            'projects' => $team->projects()->count(),

            'active_subscriptions' => $team->subscriptions()
                ->whereIn('status', ['active', 'trialing'])
                ->count(),

            'paid_invoices' => $team->invoices()
                ->where('status', 'paid')
                ->count(),

            'pending_invoices' => $team->invoices()
                ->whereIn('status', ['pending', 'open'])
                ->count(),
        ];

        $paidRevenue = $team->invoices()
            ->where('status', 'paid')
            ->sum('total');

        $recentInvoices = $team->invoices()
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'team',
            'subscription',
            'stats',
            'paidRevenue',
            'recentInvoices'
        ));
    }
}
