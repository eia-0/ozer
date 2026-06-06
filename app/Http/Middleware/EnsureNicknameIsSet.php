<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureNicknameIsSet
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && is_null(auth()->user()->nickname)) {
            return redirect()->route('nickname.set');
        }

        return $next($request);
    }
}