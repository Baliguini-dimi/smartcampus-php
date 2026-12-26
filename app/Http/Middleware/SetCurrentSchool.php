<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Support\CurrentSchool;
use Closure;
use Illuminate\Http\Request;

/**
 * Decides which school the request works in, before any model is read from the URL.
 * Signed-in people always get the school of their account; the address never overrides it.
 */
class SetCurrentSchool
{
    public function __construct(private CurrentSchool $current) {}

    public function handle(Request $request, Closure $next, string $from = 'account')
    {
        if ($from === 'address') {
            $school = School::where('slug', (string) $request->route('school'))->where('is_active', true)->firstOrFail();
        } else {
            $school = $request->user()?->school;
            abort_unless($school?->is_active, 403, 'Ce compte n’est rattaché à aucune école ouverte.');
        }

        $this->current->set($school);
        view()->share('school', $school);

        return $next($request);
    }
}
