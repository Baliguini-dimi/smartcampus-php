<?php

namespace App\Http\Controllers\Communication;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Program;
use App\Models\StudentGroup;
use App\Models\User;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AnnouncementController extends Controller
{
    public const AUDIENCES = ['everyone' => 'Tout le monde', 'team' => 'L’équipe', 'students' => 'Les étudiants', 'guardians' => 'Les parents'];

    public function index(Request $request)
    {
        $user = $request->user();

        return view('communication.announcements.index', [
            'announcements' => Announcement::visibleTo($user)->with(['author', 'program', 'group'])
                ->orderByDesc('published_at')->orderByDesc('id')->paginate(15),
            'audiences' => self::AUDIENCES,
            'canPublish' => $user->hasPermission(Permission::Announce),
            'seesAll' => $this->seesAll($user),
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();

        return view('communication.announcements.create', [
            'audiences' => self::AUDIENCES,
            'seesAll' => $this->seesAll($user),
            'programs' => Program::visibleTo($user)->orderBy('name')->pluck('name', 'id'),
            'groups' => $this->groups($user)->with('level.program')->orderBy('name')->get()
                ->mapWithKeys(fn (StudentGroup $group) => [$group->id => "{$group->name} ({$group->level->program->code})"]),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:5000',
            'audience' => 'required|in:'.implode(',', array_keys(self::AUDIENCES)),
            'program_id' => ['nullable', InSchool::exists('programs')],
            'student_group_id' => ['nullable', InSchool::exists('student_groups')],
            'expires_on' => 'nullable|date|after_or_equal:today',
        ]);
        $program = $data['program_id'] ?? null;
        $group = $data['student_group_id'] ?? null;

        if ($program && $group) {
            throw ValidationException::withMessages(['student_group_id' => 'Choisissez une filière ou un groupe, pas les deux.']);
        }

        if (! $this->seesAll($user)) {
            // A program head speaks to his own programs only.
            $allowed = $program ? Program::visibleTo($user)->whereKey($program)->exists() : ($group && $this->groups($user)->whereKey($group)->exists());

            if (! $allowed) {
                throw ValidationException::withMessages(['program_id' => 'Choisissez l’une de vos filières ou l’un de leurs groupes.']);
            }
        }

        $isPublic = $request->boolean('is_public');

        if ($isPublic && (! $this->seesAll($user) || $data['audience'] !== 'everyone' || $program || $group)) {
            throw ValidationException::withMessages(['is_public' => 'Seule une annonce de la direction ou de la scolarité, adressée à tout le monde, peut être publique.']);
        }

        Announcement::create([
            ...$data, 'author_id' => $user->id, 'is_urgent' => $request->boolean('is_urgent'),
            'is_public' => $isPublic, 'published_at' => now(),
        ]);
        ActivityLog::record('announcement.publish', "Annonce publiée : {$data['title']}");

        return redirect()->route('announcements.index')->with('success', 'Annonce publiée.');
    }

    public function destroy(Request $request, Announcement $announcement)
    {
        abort_unless($this->seesAll($request->user()) || $announcement->author_id === $request->user()->id, 403);
        $announcement->delete();
        ActivityLog::record('announcement.delete', "Annonce retirée : {$announcement->title}");

        return back()->with('success', 'Annonce retirée.');
    }

    private function seesAll(User $user): bool
    {
        return in_array($user->role, [Role::Director, Role::Registrar], true);
    }

    private function groups(User $user)
    {
        return StudentGroup::where('academic_year_id', AcademicYear::current()?->id)
            ->when($user->role === Role::ProgramHead, fn ($query) => $query->whereHas('level.program', fn ($program) => $program->where('head_id', $user->id)));
    }
}
