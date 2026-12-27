<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Visitors of the public demo share its accounts: they may play a school day, nothing else.
 * What is not listed here is refused, so a new form is closed until someone opens it.
 */
class ProtectDemo
{
    private const ALLOWED = [
        'logout', 'demo.login', 'public.apply',
        'attendance.store', 'absences.justify',
        'assessments.store', 'grades.store', 'assessments.submit', 'assessments.validate', 'assessments.return', 'assessments.publish',
        'cash.open', 'cash.close', 'payments.store', 'payments.cancel', 'payments.confirm', 'reminders.store',
        'timetable.change',
        // Always simulated in the demo: no money moves.
        'billing.issue', 'billing.cancel', 'billing.pay', 'billing.check', 'billing.simulate',
    ];

    private const MESSAGE = 'La démonstration ne permet pas cette action.';

    /** Lets a page announce that its form will be refused. */
    public static function refuses(string $route): bool
    {
        return config('app.demo') && ! in_array($route, self::ALLOWED, true);
    }

    public function handle(Request $request, Closure $next)
    {
        if (! config('app.demo')) {
            return $next($request);
        }

        if ($request->is('login', 'forgot-password', 'reset-password*') && ! $request->isMethodSafe()) {
            return redirect()->route('login')->with('status', self::MESSAGE);
        }

        if ($request->isMethodSafe() || $request->routeIs(...self::ALLOWED)) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => self::MESSAGE], 403)
            : back()->withErrors(['demo' => self::MESSAGE]);
    }
}
