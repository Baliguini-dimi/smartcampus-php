<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactor;
use App\Models\ActivityLog;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    public function setup(Request $request)
    {
        $user = $request->user();

        if ($user->two_factor_confirmed_at) {
            return redirect()->route('dashboard');
        }

        $secret = $this->twoFactor->prepare($user);

        return view('auth.two-factor-setup', ['secret' => $secret, 'qrCode' => $this->twoFactor->qrCode($user)]);
    }

    public function confirm(Request $request)
    {
        $user = $request->user();
        abort_if($user->two_factor_confirmed_at || ! $user->two_factor_secret, 409);
        $codes = $this->twoFactor->confirm($user, $this->code($request));

        if ($codes === null) {
            $this->refuse();
        }

        $this->open($request);
        ActivityLog::record('two_factor.enabled', 'Double authentification activée', $user->school_id);

        return view('auth.two-factor-codes', ['codes' => $codes]);
    }

    public function challenge(Request $request)
    {
        return $request->user()->two_factor_confirmed_at ? view('auth.two-factor-challenge') : redirect()->route('dashboard');
    }

    public function verify(Request $request)
    {
        $user = $request->user();
        abort_unless($user->two_factor_confirmed_at, 409);

        if (! $this->twoFactor->verify($user, $this->code($request))) {
            $this->refuse();
        }

        $this->open($request);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        abort_if($user->role->requiresTwoFactor(), 403, 'La double authentification est obligatoire pour ce compte.');
        $request->validateWithBag('twoFactor', ['current_password' => 'required|current_password']);
        $this->twoFactor->disable($user);
        ActivityLog::record('two_factor.disabled', 'Double authentification retirée', $user->school_id);

        return back()->with('success', 'Double authentification retirée.');
    }

    private function code(Request $request): string
    {
        return $request->validate(['code' => 'required|string|max:20'])['code'];
    }

    private function open(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put(EnsureTwoFactor::SESSION, $request->user()->id);
    }

    private function refuse(): never
    {
        throw ValidationException::withMessages(['code' => 'Ce code n\'est pas valable. Attendez le suivant et réessayez.']);
    }
}
