<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->with([
                'prices' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('price'),
                'planFeatures.feature',
            ])
            ->orderBy('sort_order')
            ->get();

        $user = $request->user();
        $team = $user?->currentTeam();

        $currentSubscription = $team?->activeSubscription;

        return view('plans.index', compact(
            'plans',
            'currentSubscription'
        ));
    }
}
