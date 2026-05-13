<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class CollectorMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!Session::get('admin_logged_in')) {
            return redirect()->route('login');
        }

        if (Session::get('admin_role') === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if (Session::get('admin_role') !== 'collector') {
            return redirect()->route('login');
        }

        return $next($request);
    }
}