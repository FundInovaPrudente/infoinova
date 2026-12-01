<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Modulo
{
    public function handle(Request $request, Closure $next, string $modulo)
    {
        abort_unless($request->user()?->pode($modulo), 403, 'Você não tem acesso a esta área.');

        return $next($request);
    }
}
