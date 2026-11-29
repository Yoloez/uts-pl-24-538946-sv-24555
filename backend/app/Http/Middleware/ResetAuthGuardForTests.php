<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResetAuthGuardForTests
{
    /**
     * Pastikan guard Sanctum tidak meng-cache user antar request yang memakai
     * Bearer token berbeda dalam satu method unit/feature test.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() && $request->bearerToken()) {
            Auth::forgetGuards();
        }

        return $next($request);
    }
}
