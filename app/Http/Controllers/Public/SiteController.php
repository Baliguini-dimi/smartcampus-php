<?php

namespace App\Http\Controllers\Public;

use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Enrolment;
use App\Models\Program;
use App\Models\School;
use App\Support\CurrentSchool;

class SiteController extends Controller
{
    public function __construct(private CurrentSchool $current) {}

    /** What SmartCampus is and what it costs. Each school keeps its own page at its own address. */
    public function home()
    {
        return view('public.product', [
            // The invented school shows what a school receives. A real one is never used as an example.
            'example' => config('app.demo') ? School::where('is_active', true)->where('is_verified', true)->orderBy('id')->first() : null,
            'prices' => [
                'student' => config('billing.student_price'),
                'minimum' => config('billing.minimum_students'),
                'setup' => config('billing.setup_fee'),
            ],
        ]);
    }

    public function show()
    {
        $school = $this->current->get();
        // Opened online: nobody has checked that this school is what it says.
        abort_unless($school->is_verified, 404);

        return $this->page($school);
    }

    private function page(School $school)
    {
        view()->share('school', $school);
        $programs = Program::where('is_open', true)->with(['levels' => fn ($query) => $query->orderBy('position')])->orderBy('name')->get();
        $year = AcademicYear::where('is_current', true)->with(['semesters' => fn ($query) => $query->orderBy('number')])->first();

        return view('public.school', [
            'school' => $school,
            'programs' => $programs->sortBy(fn (Program $program) => array_search($program->cycle->value, ['bts', 'licence', 'master'], true))->values(),
            'lowestFee' => $programs->flatMap->levels->where('annual_fee', '>', 0)->min('annual_fee'),
            'year' => $year,
            'students' => $year ? Enrolment::where('academic_year_id', $year->id)->where('status', EnrolmentStatus::Confirmed)->count() : 0,
            'teachers' => $school->users()->whereIn('role', [Role::Teacher, Role::ProgramHead])->where('is_active', true)->count(),
            'news' => Announcement::where('is_public', true)->where('published_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('expires_on')->orWhere('expires_on', '>=', today()))
                ->latest('published_at')->limit(3)->get(),
        ]);
    }
}
