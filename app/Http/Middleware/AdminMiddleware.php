<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!Session::get('admin_logged_in')) {
            return redirect()->route('login');
        }

        if (Session::get('admin_role') === 'collector') {
            return redirect()->route('collector.dashboard');
        }

        if (Session::get('admin_role') === 'farmer') {
            return redirect()->route('farmer.dashboard');
        }

        return $next($request);
    }
}