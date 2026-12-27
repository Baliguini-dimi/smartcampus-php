<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SchoolSignup;
use App\Notifications\ConfirmSchoolSignup;
use App\Services\Schooling\Phone;
use App\Services\SchoolOpening;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class SignupController extends Controller
{
    public function create()
    {
        return view('public.signup', ['isOpen' => $this->isOpen()]);
    }

    public function store(Request $request)
    {
        abort_unless($this->isOpen(), 403, 'L’ouverture en ligne n’est pas disponible pour le moment.');
        $sent = redirect()->route('signup.create')->with('signup-sent', true);

        // Hidden field: only a robot fills it. It gets the usual answer and nothing is saved.
        if ($request->filled('website')) {
            return $sent;
        }

        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'director_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30', Phone::rule()],
        ], [], ['school_name' => 'nom de l’école', 'city' => 'ville', 'director_name' => 'votre nom', 'phone' => 'téléphone']);

        $data['email'] = Str::lower($data['email']);
        $data['phone'] = Phone::normalize($data['phone']);
        SchoolSignup::where('expires_at', '<=', now())->delete();

        // The page answers the same thing in both cases. Only the owner of the address learns the difference.
        if (SchoolOpening::isKnown($data['email'])) {
            Notification::route('mail', $data['email'])->notify(new ConfirmSchoolSignup(null));

            return $sent;
        }

        $token = Str::random(64);
        SchoolSignup::create($data + ['token_hash' => SchoolSignup::fingerprint($token), 'expires_at' => now()->addHours(SchoolSignup::HOURS)]);
        $url = route('signup.confirm', $token);
        Notification::route('mail', $data['email'])->notify(new ConfirmSchoolSignup($url));

        // On a developer's computer no message leaves: the link is shown instead.
        return app()->isLocal() && $this->mailIsLogged() ? $sent->with('signup-link', $url) : $sent;
    }

    public function confirm(string $token)
    {
        $signup = SchoolSignup::usable($token)->first();

        return response()->view('public.signup-confirm', ['signup' => $signup, 'token' => $token], $signup ? 200 : 404);
    }

    public function open(Request $request, string $token, SchoolOpening $opening)
    {
        abort_unless($this->isOpen(), 403, 'L’ouverture en ligne n’est pas disponible pour le moment.');
        $data = $request->validate(['password' => ['required', 'string', 'confirmed', Password::defaults()]]);

        if (! $director = $opening->confirm($token, $data['password'])) {
            return redirect()->route('signup.confirm', $token);
        }

        Auth::login($director);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Votre école est ouverte.');
    }

    /** Closed in the demo, and wherever messages are only written to a file: nobody would receive the link. */
    private function isOpen(): bool
    {
        return ! config('app.demo') && (app()->isLocal() || ! $this->mailIsLogged());
    }

    private function mailIsLogged(): bool
    {
        return config('mail.default') === 'log';
    }
}
