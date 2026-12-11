<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession;

class GlobalAccountSession extends AuthenticateSession
{
    public function handle($request, Closure $next)
    {
        return config('auth.global_accounts') ? parent::handle($request, $next) : $next($request);
    }
}
