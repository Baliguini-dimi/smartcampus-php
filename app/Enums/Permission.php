<?php

namespace App\Enums;

enum Permission: string
{
    case ViewPlatform = 'platform.view';
    case ManagePlatform = 'platform.manage';

    case ManageSchool = 'school.manage';
    case ManageTeam = 'team.manage';
    case ViewActivity = 'activity.view';
    case ManageBilling = 'billing.manage';

    case ManageCurriculum = 'curriculum.manage';
    case ViewCurriculum = 'curriculum.view';
    case ViewStudents = 'students.view';
    case ManageStudents = 'students.manage';
    case ManageTimetable = 'timetable.manage';
    case TakeAttendance = 'attendance.take';
    case ViewAttendance = 'attendance.view';
    case JustifyAbsences = 'attendance.justify';
    case IssueDocuments = 'documents.issue';

    case EnterGrades = 'grades.enter';
    case ViewGrades = 'grades.view';
    case ValidateGrades = 'grades.validate';
    case Deliberate = 'grades.deliberate';

    case ViewFinance = 'finance.view';
    case CollectPayments = 'finance.collect';
    case ApproveCancellations = 'finance.approve';

    case Announce = 'announcements.publish';
    case ViewOwnRecord = 'record.own';
    case ViewChildRecord = 'record.child';
}
