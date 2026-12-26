<?php

namespace App\Services\Billing;

use App\Enums\EnrolmentStatus;
use App\Enums\SubscriptionPaymentStatus;
use App\Models\AcademicYear;
use App\Models\Enrolment;
use App\Models\School;
use App\Models\SubscriptionPayment;

/** Price of one year for the current school. */
class SubscriptionPrice
{
    /** @return array{students_count:int, billed_students:int, unit_price:int, subscription_amount:int, setup_amount:int, total:int} */
    public function for(School $school): array
    {
        $isFirst = SubscriptionPayment::where('status', SubscriptionPaymentStatus::Paid)->doesntExist();
        $students = Enrolment::where('status', EnrolmentStatus::Confirmed)
            ->whereIn('academic_year_id', AcademicYear::where('is_current', true)->select('id'))->count();
        $billed = max($students, config('billing.minimum_students'));
        $unit = $school->is_pilot && $isFirst ? config('billing.pilot_price') : config('billing.student_price');
        $setup = $isFirst ? config('billing.setup_fee') : 0;

        return [
            'students_count' => $students,
            'billed_students' => $billed,
            'unit_price' => $unit,
            'subscription_amount' => $billed * $unit,
            'setup_amount' => $setup,
            'total' => $billed * $unit + $setup,
        ];
    }
}
