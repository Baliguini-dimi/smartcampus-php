<?php

namespace App\Http\Middleware;

use App\Support\CurrentSchool;
use Closure;
use Illuminate\Http\Request;

/** An expired school can still read everything, but no longer writes. */
class EnsureSubscription
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe() || ! app(CurrentSchool::class)->get()->isExpired()) {
            return $next($request);
        }

        $message = 'L’abonnement de l’école est terminé. Les données restent lisibles, mais plus rien ne peut être modifié. La direction peut le renouveler dans « Abonnement ».';

        return $request->expectsJson() ? response()->json(['message' => $message], 402) : back()->withErrors(['subscription' => $message]);
    }
}
