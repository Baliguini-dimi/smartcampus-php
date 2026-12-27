<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * The demo database is built once, with the image. At each start its dates come back to the present,
 * by whole weeks so that a Monday lesson stays on a Monday.
 */
class RefreshDemo extends Command
{
    protected $signature = 'demo:refresh';

    protected $description = 'Move the dates of the demo data to the present (SQLite demo only)';

    /** Lessons since the year started, when the data is built. */
    private const WEEKS = 11;

    /** More days than the demo data covers. */
    private const FAR = 36500;

    private const DAYS = [
        'schools' => ['subscription_expires_on', 'trial_ends_on'],
        'subscription_invoices' => ['issued_on'],
        'subscription_payments' => ['covers_from', 'covers_until'],
        'academic_years' => ['starts_on', 'ends_on'],
        'semesters' => ['starts_on', 'ends_on'],
        'enrolments' => ['enrolled_on'],
        'timetable_changes' => ['original_date', 'new_date'],
        'class_sessions' => ['held_on'],
        'assessments' => ['held_on'],
        'deliberations' => ['held_on'],
        'instalments' => ['due_on'],
        'announcements' => ['expires_on'],
    ];

    private const MOMENTS = [
        'subscription_payments' => ['paid_at', 'created_at'],
        'academic_years' => ['closed_at'],
        'semesters' => ['closed_at'],
        'student_files' => ['received_at'],
        'student_guardians' => ['granted_at'],
        'applications' => ['created_at'],
        'absences' => ['justified_at'],
        'assessments' => ['submitted_at', 'validated_at', 'published_at'],
        'grade_changes' => ['created_at'],
        'deliberations' => ['closed_at'],
        'issued_documents' => ['created_at'],
        'cash_sessions' => ['opened_at', 'closed_at'],
        'payments' => ['paid_at', 'created_at', 'cancel_requested_at', 'cancelled_at'],
        'payment_reminders' => ['created_at'],
        'announcements' => ['published_at', 'created_at'],
        'threads' => ['last_message_at'],
        'thread_members' => ['read_at'],
        'messages' => ['created_at'],
        'activity_logs' => ['created_at'],
    ];

    public function handle(): int
    {
        if (! config('app.demo') || DB::getDriverName() !== 'sqlite') {
            $this->error('Only for the demo.');

            return self::FAILURE;
        }

        $start = AcademicYear::withoutGlobalScope('school')->where('is_current', true)->orderBy('id')->value('starts_on');
        $weeks = $start ? (int) CarbonImmutable::parse($start)->diffInWeeks(today()->startOfWeek()->subWeeks(self::WEEKS)) : 0;

        if ($weeks > 0) {
            DB::transaction(function () use ($weeks) {
                $this->move(self::DAYS, 'date', $weeks * 7);
                $this->move(self::MOMENTS, 'datetime', $weeks * 7);
            });
        }

        $this->info("Demo moved by $weeks week(s).");

        return self::SUCCESS;
    }

    /**
     * In two steps, far away then back: SQLite checks unique dates row by row,
     * and a lesson moved by one week would meet the lesson that has not moved yet.
     */
    private function move(array $tables, string $function, int $days): void
    {
        foreach ($tables as $table => $columns) {
            $set = implode(', ', array_map(fn (string $column) => "$column = $function($column, ?)", $columns));

            foreach ([$days + self::FAR, -self::FAR] as $step) {
                DB::update("update $table set $set", array_fill(0, count($columns), sprintf('%+d days', $step)));
            }
        }
    }
}
