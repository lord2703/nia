<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Added to every web response in bootstrap/app.php.
class SecurityHeaders
{
    // Where pages may load things from. Scripts and styles are only the site's own files (plus Chart.js
    // from cdnjs on the admin dashboard). 'unsafe-inline' is needed because the pages use onclick="..."
    // handlers and style="..." attributes; everything else (other domains, plugins, <base> tricks,
    // forms posting elsewhere, framing by other sites) is blocked.
    const CONTENT_SECURITY_POLICY = "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; "
        . "style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data: blob:; "
        . "font-src 'self' data:; "
        . "connect-src 'self'; "
        . "object-src 'none'; "
        . "base-uri 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'self'";

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Stops other sites from showing these pages inside a frame (clickjacking).
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Browsers must use the declared file type instead of guessing it.
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Other sites only see the domain, not the full page address with filters or IDs.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // The system never uses the camera, microphone or location.
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', self::CONTENT_SECURITY_POLICY
            . ($request->secure() ? '; upgrade-insecure-requests' : ''));

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Don't advertise the PHP version (PHP adds this header itself).
        $response->headers->remove('X-Powered-By');
        if (!headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
