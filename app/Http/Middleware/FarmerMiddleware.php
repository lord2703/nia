<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class FarmerMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!Session::get('farmer_logged_in')) {
            return redirect()->route('farmer.login');
        }

        return $next($request);
    }
}