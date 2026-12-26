<?php

namespace App\Http\Controllers\Schooling;

use App\Enums\Cycle;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Support\CurrentSchool;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgramController extends Controller
{
    public function __construct(private CurrentSchool $current) {}

    public function index(Request $request)
    {
        return view('schooling.programs.index', [
            'programs' => Program::visibleTo($request->user())->with('head')->withCount('levels')->orderBy('name')->paginate(20),
        ]);
    }

    public function show(Request $request, Program $program)
    {
        abort_unless(Program::visibleTo($request->user())->whereKey($program->id)->exists(), 403);

        return view('schooling.programs.show', ['program' => $program->load(['head', 'levels' => fn ($query) => $query->orderBy('position')])]);
    }

    public function create()
    {
        return view('schooling.programs.form', ['program' => new Program(['is_open' => true]), 'heads' => $this->heads()]);
    }

    public function store(Request $request)
    {
        $program = Program::create($this->validated($request));

        return redirect()->route('programs.show', $program)->with('success', 'Filière créée.');
    }

    public function edit(Program $program)
    {
        return view('schooling.programs.form', ['program' => $program, 'heads' => $this->heads()]);
    }

    public function update(Request $request, Program $program)
    {
        $program->update($this->validated($request, $program));

        return redirect()->route('programs.show', $program)->with('success', 'Filière enregistrée.');
    }

    private function heads()
    {
        return $this->current->get()->users()->where('role', Role::ProgramHead)->where('is_active', true)->orderBy('name')->pluck('name', 'id');
    }

    private function validated(Request $request, ?Program $program = null): array
    {
        $unique = InSchool::unique('programs', 'code');

        return $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:12', $program ? $unique->ignore($program->id) : $unique],
            'cycle' => ['required', Rule::enum(Cycle::class)],
            'head_id' => ['nullable', InSchool::exists('users')->where('role', Role::ProgramHead->value)],
            'description' => 'nullable|string|max:5000',
            'capacity' => 'nullable|integer|min:1|max:10000',
        ]) + ['is_open' => $request->boolean('is_open')];
    }
}
