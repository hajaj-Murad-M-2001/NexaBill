<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $team = $user?->currentTeam();

        if (! $team || ! $team->hasActiveSubscription()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'لا يوجد اشتراك فعال لهذا الفريق.',
                ], 403);
            }

            return redirect()
                ->route('subscriptions.index')
                ->with(
                    'error',
                    'يجب أن يكون لديك اشتراك نشط للوصول إلى هذه الصفحة.'
                );
        }

        return $next($request);
    }
}
