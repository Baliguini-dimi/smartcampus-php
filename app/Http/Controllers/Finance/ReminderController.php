<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Enrolment;
use App\Models\PaymentReminder;
use App\Services\Finance\ReminderService;
use App\Support\InSchool;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function __construct(private ReminderService $reminders) {}

    public function store(Request $request)
    {
        $data = $request->validate(['enrolment_id' => ['required', 'integer', InSchool::exists('enrolments')]]);

        $reminder = $this->reminders->record(Enrolment::findOrFail($data['enrolment_id']), $request->user());

        // The security policy stops a form from leading to another site: WhatsApp opens from a link.
        return redirect()->route('reminders.show', $reminder);
    }

    public function show(PaymentReminder $reminder)
    {
        $reminder->load('enrolment.student');

        return view('finance.reminder', [
            'reminder' => $reminder,
            'message' => $this->reminders->message($reminder),
            'link' => $this->reminders->link($reminder),
        ]);
    }
}
