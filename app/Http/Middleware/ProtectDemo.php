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
    ];

    private const MESSAGE = 'La démonstration ne permet pas cette action.';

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
