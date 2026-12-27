<?php

namespace App\Http\Controllers\Public;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Support\CurrentSchool;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApplicationController extends Controller
{
    public function store(Request $request, CurrentSchool $current)
    {
        $school = $current->get();
        abort_unless($school->is_verified, 404);
        $back = redirect()->to(route('public.school', $school).'#preinscription');

        // Hidden field: only a robot fills it. It gets the usual answer and nothing is saved.
        if ($request->filled('website')) {
            return $back->with('application', 'reçue');
        }

        abort_if($school->isExpired(), 403, 'Les préinscriptions de cette école sont fermées pour le moment.');

        $validated = $request->validate([
            'program_id' => ['required', 'integer', InSchool::exists('programs')->where('is_open', true)],
            'last_name' => ['required', 'string', 'max:255'],
            'first_names' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{8,}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'last_diploma' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:1500'],
            'consent' => ['accepted'],
        ], ['consent.accepted' => 'Votre accord est nécessaire pour que l’école étudie la demande.'],
            ['program_id' => 'filière', 'last_name' => 'nom', 'first_names' => 'prénoms', 'phone' => 'téléphone', 'last_diploma' => 'dernier diplôme']);

        unset($validated['consent']);
        $application = Application::create($validated + [
            'reference' => 'P-'.Str::upper(Str::random(8)),
            'status' => ApplicationStatus::Received,
        ]);

        return $back->with('application', $application->reference);
    }
}
