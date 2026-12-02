<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CorporatePortalAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if user is authenticated (has userid in session)
        if (!session()->has('userid')) {
            // Background requests (e.g. the AI search) get a 401 with the login page, so the page can send them there
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Please log in to continue.', 'login_url' => route('corporate.login')], 401);
            }
            // After logging in, back to the page they asked for (login checks it is a page on this site)
            $back = $request->isMethod('get') ? ['redirect' => $request->getRequestUri()] : [];
            return redirect()->route('corporate.login', $back)->with('info', 'Please log in to continue.');
        }

        return $next($request);
    }
}
