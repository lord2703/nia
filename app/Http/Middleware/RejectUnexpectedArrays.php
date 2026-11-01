<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Added to every web request in bootstrap/app.php. The forms only ever send plain text, except the
// fields listed below. Anything else arriving as a list (e.g. ?search[]=x) is a tampered request,
// so it is refused here with 400 instead of reaching code that expects text.
class RejectUnexpectedArrays
{
    // Checkbox groups: tenurial status on the registration forms, collector areas on Users. The land table is
    // the one list of rows.
    const ARRAY_FIELDS = ['tenurial_status', 'areas', 'land_parcels'];
    const ROW_FIELDS = ['land_parcels'];

    public function handle(Request $request, Closure $next)
    {
        foreach (array_merge($request->query->all(), $request->request->all(), $request->json()->all()) as $key => $value) {
            if (is_array($value) && !in_array($key, self::ARRAY_FIELDS, true)) {
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => 'Invalid request.'], 400)
                    : response('Invalid request.', 400);
            }
            if (is_array($value) && !in_array($key, self::ROW_FIELDS, true) && array_filter($value, 'is_array')) {
                return response('Invalid request.', 400);
            }
        }

        return $next($request);
    }
}
