<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UpdateCustomerActivity
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('customer')->check()) {
            $customer = Auth::guard('customer')->user();
            if (!$customer->last_active_at || $customer->last_active_at->diffInSeconds(now()) >= 20) {
                $customer->forceFill([
                    'last_active_at' => now(),
                    'is_online' => true,
                ])->saveQuietly();
            }
        }

        return $next($request);
    }
}

