<?php

namespace App\Http\Middleware;

use App\Http\Middleware\Concerns\EnforcesSessionTimeout;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

// Registered as 'collector' in bootstrap/app.php for the /collector routes.
class CollectorMiddleware
{
    use EnforcesSessionTimeout;

    public function handle(Request $request, Closure $next)
    {
        if (!Session::get('admin_logged_in')) {
            return redirect()->route('login');
        }

        if ($this->sessionExpired($request)) {
            return $this->expiredResponse($request);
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
