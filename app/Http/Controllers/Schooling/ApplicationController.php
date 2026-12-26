<?php

namespace App\Http\Controllers\Schooling;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $status = ApplicationStatus::tryFrom((string) $request->query('status'));

        return view('schooling.applications.index', [
            'applications' => Application::with('program')->when($status, fn ($query) => $query->where('status', $status))
                ->latest()->orderByDesc('id')->paginate(20)->withQueryString(),
            'status' => $status,
            'statuses' => collect(ApplicationStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()]),
        ]);
    }

    public function update(Request $request, Application $application)
    {
        $application->update($request->validate(['status' => ['required', Rule::enum(ApplicationStatus::class)]]));
        ActivityLog::record('application.status', "Préinscription {$application->reference} : {$application->status->label()}.");

        return back()->with('success', 'Statut enregistré.');
    }
}
