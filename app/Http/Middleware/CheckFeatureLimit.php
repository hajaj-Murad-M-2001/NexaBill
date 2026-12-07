<?php

namespace App\Http\Middleware;

use App\Models\Feature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeatureLimit
{
    public function handle(
        Request $request,
        Closure $next,
        string $featureCode
    ): Response {
        $user = $request->user();
        $team = $user?->currentTeam();

        if (! $team) {
            return response()->json([
                'message' => 'لم يتم العثور على الفريق.',
            ], 400);
        }

        if (! $team->hasActiveSubscription()) {
            return response()->json([
                'message' => 'لا يوجد اشتراك فعال لهذا الفريق.',
            ], 403);
        }

        if (! Feature::where('code', $featureCode)->exists()) {
            return response()->json([
                'message' => 'الميزة غير موجودة في النظام.',
            ], 404);
        }

        if (! $team->canUse($featureCode)) {
            return response()->json([
                'message' => 'لقد وصلت للحد الأقصى المسموح به، أو هذه الميزة غير متاحة في خطتك الحالية. يرجى ترقية الاشتراك.',
                'feature' => $featureCode,
            ], 403);
        }

        return $next($request);
    }
}
