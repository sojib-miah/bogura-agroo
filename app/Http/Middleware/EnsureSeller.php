<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureSeller
{
    public function handle(Request $request, Closure $next)
    {
        return $request->user()?->vendor ? $next($request) : redirect('/sell');
    }
}
