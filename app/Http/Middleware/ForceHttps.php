<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Added to every web request in bootstrap/app.php. In production a plain http:// address is
// sent to the https:// one, so passwords and member data never travel unencrypted.
// /up is left alone: hosts call it over plain HTTP from inside their network as a health check.
class ForceHttps
{
    public function handle(Request $request, Closure $next)
    {
        if (app()->isProduction() && !$request->secure() && !$request->is('up')) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
