<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /** Demo accounts, one per role. The platform has none. */
    public const DEMO = ['director', 'registrar', 'program_head', 'accountant', 'teacher', 'student', 'guardian'];

    public function create(): View
    {
        return view('auth.login', ['demoRoles' => config('app.demo') ? array_map(fn ($role) => Role::from($role), self::DEMO) : []]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        return $this->enter($request);
    }

    /** Opens a demo account without a password. Exists only when the demo mode is on. */
    public function demo(Request $request, string $role): RedirectResponse
    {
        abort_unless(config('app.demo') && in_array($role, self::DEMO, true), 404);
        Auth::login(User::where('email', "$role@example.test")->firstOrFail());

        return $this->enter($request);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function enter(Request $request): RedirectResponse
    {
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
