<?php

namespace App\Http\Middleware;

use App\Helpers\Surface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the front office and the back office on their own hosts (see App\Helpers\Surface).
 * Usage: ->middleware('surface:admin'), 'surface:web', or 'surface:any' for routes both hosts share (/, robots.txt).
 * A request for the other host, or for an unknown host, gets a 404. With the split off it does nothing.
 * It runs before "auth", so a signed-out visitor on the wrong host sees a 404 and not the login redirect.
 */
class EnsureSurface
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $surface = 'any'): Response
    {
        if (! Surface::isSplit()) {
            return $next($request);
        }

        $current = Surface::current($request);
        abort_unless($current !== null && ($surface === 'any' || $surface === $current), 404);

        $response = $next($request);

        // The back office is never for search engines
        if ($current === Surface::ADMIN) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
