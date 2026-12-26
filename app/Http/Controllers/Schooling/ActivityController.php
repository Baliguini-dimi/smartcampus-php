<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\CurrentSchool;

class ActivityController extends Controller
{
    public function __invoke(CurrentSchool $current)
    {
        // The log is shared with the platform, so it has no automatic school filter.
        return view('schooling.activity.index', [
            'entries' => ActivityLog::where('school_id', $current->id())->orderByDesc('id')->paginate(40),
        ]);
    }
}
