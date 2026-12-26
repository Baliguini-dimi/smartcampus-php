<?php

namespace App\Http\Controllers\Schooling;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Schooling\Phone;
use App\Services\Schooling\TeamService;
use App\Support\CurrentSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function __construct(private TeamService $team, private CurrentSchool $current) {}

    public function index()
    {
        $response = response()->view('schooling.team.index', [
            'members' => $this->current->get()->users()->whereIn('role', Role::team())->orderBy('name')->paginate(25),
        ]);

        // A page showing a password must never be kept on the device.
        return session()->has('credentials') ? $response->header('Cache-Control', 'no-store, private') : $response;
    }

    public function create()
    {
        return view('schooling.team.form', ['member' => null, 'roles' => $this->roles()]);
    }

    public function store(Request $request)
    {
        [$user, $password] = $this->team->create($this->validated($request));

        return $this->withPassword($user, $password);
    }

    public function edit(int $member)
    {
        return view('schooling.team.form', ['member' => $this->member($member), 'roles' => $this->roles()]);
    }

    public function update(Request $request, int $member)
    {
        $user = $this->member($member);
        $this->team->update($user, $this->validated($request, $user));

        return redirect()->route('team.index')->with('success', 'Compte enregistré.');
    }

    public function block(Request $request, int $member)
    {
        $active = $request->boolean('active');
        $this->team->setActive($request->user(), $this->member($member), $active);

        return back()->with('success', $active ? 'Compte débloqué.' : 'Compte bloqué.');
    }

    public function password(Request $request, int $member)
    {
        $user = $this->member($member);
        abort_if($user->is($request->user()), 403, 'Changez votre mot de passe depuis votre profil.');

        return $this->withPassword($user, $this->team->resetPassword($user));
    }

    private function withPassword(User $user, string $password)
    {
        return redirect()->route('team.index')->with('credentials', ['name' => $user->name, 'email' => $user->email, 'password' => $password]);
    }

    /** Accounts are not filtered by school: always read through the current one, team roles only. */
    private function member(int $id): User
    {
        return $this->current->get()->users()->whereIn('role', Role::team())->findOrFail($id);
    }

    private function roles()
    {
        return collect(Role::team())->mapWithKeys(fn (Role $role) => [$role->value => $role->label()]);
    }

    private function validated(Request $request, ?User $member = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member?->id)],
            'phone' => ['nullable', 'string', 'max:30', Phone::rule()],
            'role' => ['required', Rule::in(array_column(Role::team(), 'value'))],
        ], ['email.unique' => 'Cette adresse ne peut pas être utilisée.']);
        $data['phone'] = ! empty($data['phone']) ? Phone::normalize($data['phone']) : null;

        return $data;
    }
}
