<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Closes the session of a blocked account at its next request, on every page. */
class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->is_active === false) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Ce compte est bloqué. Adressez-vous à votre responsable.']);
        }

        return $next($request);
    }
}
