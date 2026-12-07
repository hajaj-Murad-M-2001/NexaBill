<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isPlatformAdmin()) {
            abort(403, 'غير مصرح لك بالوصول إلى لوحة إدارة المنصة.');
        }

        return $next($request);
    }
}
