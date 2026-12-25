<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Response;

/**
 * Sends pages compressed under "php artisan serve", as Apache does on the live site (public/.htaccess), so speed
 * tests on this computer show what visitors get. Does nothing on any other server.
 */
class CompressLocalPages
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if (PHP_SAPI === 'cli-server' && $response instanceof Response && !$response->headers->has('Content-Encoding')
            && stripos((string) $response->headers->get('Content-Type'), 'text/html') === 0
            && stripos((string) $request->header('Accept-Encoding'), 'gzip') !== false && strlen($response->getContent()) > 1024) {
            $response->setContent(gzencode($response->getContent(), 6));
            $response->headers->set('Content-Encoding', 'gzip');
            $response->headers->set('Vary', 'Accept-Encoding', false);
            $response->headers->remove('Content-Length');
        }

        return $response;
    }
}
