<?php

namespace App\Http\Controllers\Platform;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SubscriptionMethod;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Enrolment;
use App\Models\Program;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use App\Support\CurrentSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The platform sees schools and figures, never a grade, a student payment or a student file. */
class SchoolController extends Controller
{
    public function index(Request $request)
    {
        return view('platform.schools', [
            'schools' => School::withCount('users')->orderBy('name')->paginate(25),
            'canManage' => $request->user()->hasPermission(Permission::ManagePlatform),
        ]);
    }

    public function show(Request $request, School $school, CurrentSchool $current)
    {
        ActivityLog::record('platform.viewed', 'Fiche de l’école consultée par la plateforme', $school->id);

        return view('platform.school', [
            'record' => $school,
            'canManage' => $request->user()->hasPermission(Permission::ManagePlatform),
            'figures' => $current->during($school, fn () => [
                'Filières' => Program::count(),
                'Inscriptions de l’année' => Enrolment::whereIn('academic_year_id', AcademicYear::where('is_current', true)->select('id'))->count(),
                'Comptes actifs' => $school->users()->where('is_active', true)->count(),
            ]),
            'invoices' => $current->during($school, fn () => SubscriptionInvoice::with('payments')->latest('id')->limit(10)->get()),
            'activity' => ActivityLog::where('school_id', $school->id)->where('action', 'like', 'platform.%')->orWhere(fn ($query) => $query->where('school_id', $school->id)->where('action', 'like', 'billing.%'))->latest('id')->limit(10)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:30',
            'city' => 'nullable|string|max:255',
            // Empty: the free trial.
            'subscription_expires_on' => 'nullable|date|after:today',
            'director_name' => 'required|string|max:255',
            'director_email' => 'required|email|max:255|unique:users,email',
        ]);
        $trialEnd = empty($data['subscription_expires_on']) ? today()->addDays(config('billing.trial_days')) : null;
        $isPilot = $request->boolean('is_pilot');
        $password = Str::password(14, symbols: false);

        $school = DB::transaction(function () use ($data, $password, $trialEnd, $isPilot) {
            $base = Str::slug($data['name']) ?: 'ecole';
            $school = School::create([
                ...collect($data)->only('name', 'short_name', 'city'),
                'subscription_expires_on' => $trialEnd ?? $data['subscription_expires_on'],
                'trial_ends_on' => $trialEnd,
                'is_pilot' => $isPilot,
                'slug' => School::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(5)) : $base,
            ]);
            $director = new User(['name' => $data['director_name'], 'email' => $data['director_email'], 'password' => $password]);
            $director->forceFill(['role' => Role::Director, 'school_id' => $school->id])->save();
            ActivityLog::record('platform.created', "École créée : {$school->name}", $school->id);

            return $school;
        });

        return redirect()->route('platform.schools.show', $school)->with('password', $password)->with('success', 'École créée.');
    }

    public function update(Request $request, School $school)
    {
        $school->update($data = [
            ...$request->validate(['subscription_expires_on' => 'required|date']),
            'is_active' => $request->boolean('is_active'),
            'is_pilot' => $request->boolean('is_pilot'),
        ]);
        ActivityLog::record('platform.updated', sprintf('Abonnement jusqu’au %s, école %s',
            $school->subscription_expires_on->format('d/m/Y'), $data['is_active'] ? 'ouverte' : 'fermée'), $school->id);

        return back()->with('success', 'École mise à jour.');
    }

    /** A transfer or cash received outside the online payment. */
    public function settle(Request $request, School $school, int $invoice, CurrentSchool $current, SubscriptionService $subscriptions)
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(SubscriptionMethod::manual()))],
            'reference' => ['required', 'string', 'max:80', Rule::unique('subscription_payments', 'provider_reference')->where('method', $request->input('method'))],
            'paid_on' => 'required|date|before_or_equal:today',
        ]);

        $current->during($school, fn () => $subscriptions->recordManually(
            SubscriptionInvoice::findOrFail($invoice), $request->user(),
            SubscriptionMethod::from($data['method']), $data['reference'], Carbon::parse($data['paid_on']),
        ));

        return back()->with('success', 'Paiement enregistré.');
    }
}
