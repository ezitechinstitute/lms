<?php

namespace App\Http\Middleware;

use Closure;

class PluginBundleLicenseCheck
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // Ye line license check ko bypass karke request agay bhej deti hai
        return $next($request);
    }
}