<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        session(['locale' => 'pt']);
        app()->setLocale('pt');

        return $next($request);
    }

}
