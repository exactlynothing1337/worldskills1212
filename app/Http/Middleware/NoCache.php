<?php
namespace App\Http\Middleware;

class NoCache
{
    // Prevents the browser "Back" button from showing admin pages after sign out
    public function handle($request, \Closure $next)
    {
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        return $response;
    }
}
