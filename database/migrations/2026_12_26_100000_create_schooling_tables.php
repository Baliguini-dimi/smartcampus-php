<?php

use App\Support\SchoolBlueprint as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'academic_years', 'semesters', 'programs', 'levels', 'student_groups', 'teaching_units', 'subjects', 'courses',
        'students', 'student_guardians', 'enrolments', 'student_files', 'applications', 'rooms', 'timetable_slots',
        'timetable_changes', 'class_sessions', 'absences',
    ];

    public function up(): void
    {
        S::create('academic_years', function (Blueprint $table) {
            $table->string('label', 20);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->timestamp('closed_at')->nullable();
            $table->unique(['school_id', 'label']);
        });

        S::create('semesters', function (Blueprint $table) {
            S::link($table, 'academic_year_id', 'academic_years');
            $table->unsignedTinyInteger('number');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamp('closed_at')->nullable();
            $table->unique(['academic_year_id', 'number']);
        });

        S::create('programs', function (Blueprint $table) {
            S::link($table, 'head_id', 'users', nullable: true);
            $table->string('name');
            $table->string('code', 12);
            $table->string('cycle', 20);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->boolean('is_open')->default(true);
            $table->unique(['school_id', 'code']);
        });

        S::create('levels', function (Blueprint $table) {
            S::link($table, 'program_id', 'programs');
            $table->string('name', 60);
            $table->unsignedTinyInteger('position');
            $table->unsignedInteger('annual_fee')->default(0);
            $table->unsignedInteger('assigned_fee')->default(0);
            $table->unsignedTinyInteger('instalments')->default(3);
            $table->unique(['program_id', 'position']);
        });

        S::create('student_groups', function (Blueprint $table) {
            S::link($table, 'level_id', 'levels');
            S::link($table, 'academic_year_id', 'academic_years');
            $table->string('name', 60);
            $table->unsignedSmallInteger('capacity')->default(50);
            $table->unique(['level_id', 'academic_year_id', 'name']);
        });

        S::create('teaching_units', function (Blueprint $table) {
            S::link($table, 'level_id', 'levels');
            $table->unsignedTinyInteger('semester_number');
            $table->string('code', 20);
            $table->string('name');
            $table->unsignedTinyInteger('credits');
            // major, minor or free: units compensate each other inside one category only.
            $table->string('category', 10)->default('major');
            $table->unique(['level_id', 'code']);
        });

        S::create('subjects', function (Blueprint $table) {
            S::link($table, 'teaching_unit_id', 'teaching_units');
            $table->string('code', 20);
            $table->string('name');
            $table->unsignedTinyInteger('coefficient')->default(1);
            $table->unsignedSmallInteger('hours')->default(0);
            $table->text('objectives')->nullable();
            $table->unique(['teaching_unit_id', 'code']);
        });

        S::create('courses', function (Blueprint $table) {
            S::link($table, 'subject_id', 'subjects');
            S::link($table, 'student_group_id', 'student_groups');
            S::link($table, 'semester_id', 'semesters');
            S::link($table, 'teacher_id', 'users', nullable: true);
            $table->unique(['subject_id', 'student_group_id', 'semester_id']);
        });

        S::create('students', function (Blueprint $table) {
            S::link($table, 'user_id', 'users', nullable: true);
            $table->string('matricule', 30);
            $table->string('last_name');
            $table->string('first_names');
            $table->date('birth_date')->nullable();
            $table->string('birth_note', 60)->nullable();
            $table->string('birth_place')->nullable();
            $table->string('gender', 1)->nullable();
            $table->string('nationality', 60)->nullable();
            $table->string('id_type', 60)->nullable();
            $table->string('id_number', 60)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('emergency_name')->nullable();
            $table->string('emergency_phone', 30)->nullable();
            $table->unique(['school_id', 'matricule']);
            $table->unique('user_id');
            $table->index(['school_id', 'last_name']);
        });

        S::create('student_guardians', function (Blueprint $table) {
            S::link($table, 'student_id', 'students');
            S::link($table, 'user_id', 'users');
            $table->string('relation', 40)->nullable();
            // An adult student opens or closes this access.
            $table->timestamp('granted_at')->nullable();
            $table->unique(['student_id', 'user_id']);
        });

        S::create('enrolments', function (Blueprint $table) {
            S::link($table, 'student_id', 'students');
            S::link($table, 'academic_year_id', 'academic_years');
            S::link($table, 'level_id', 'levels');
            S::link($table, 'student_group_id', 'student_groups', nullable: true);
            $table->string('kind', 20);
            $table->boolean('has_scholarship')->default(false);
            $table->string('status', 20);
            $table->unsignedInteger('discount')->default(0);
            $table->string('discount_reason')->nullable();
            $table->date('enrolled_on')->nullable();
            $table->unique(['student_id', 'academic_year_id']);
            $table->index(['academic_year_id', 'status']);
        });

        S::create('student_files', function (Blueprint $table) {
            S::link($table, 'student_id', 'students');
            $table->string('kind', 60);
            $table->string('path')->nullable();
            $table->string('original_name')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->unique(['student_id', 'kind']);
        });

        S::create('applications', function (Blueprint $table) {
            S::link($table, 'program_id', 'programs');
            $table->string('reference', 20)->unique();
            $table->string('last_name');
            $table->string('first_names');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('last_diploma')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20);
            $table->index(['school_id', 'status']);
        });

        S::create('rooms', function (Blueprint $table) {
            $table->string('name', 60);
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->unique(['school_id', 'name']);
        });

        S::create('timetable_slots', function (Blueprint $table) {
            S::link($table, 'course_id', 'courses');
            S::link($table, 'room_id', 'rooms', nullable: true);
            $table->unsignedTinyInteger('weekday');
            $table->string('starts_at', 5);
            $table->string('ends_at', 5);
            $table->string('kind', 10)->default('CM');
            $table->index(['school_id', 'weekday']);
        });

        S::create('timetable_changes', function (Blueprint $table) {
            S::link($table, 'timetable_slot_id', 'timetable_slots');
            S::link($table, 'room_id', 'rooms', nullable: true);
            $table->date('original_date');
            $table->boolean('is_cancelled')->default(false);
            $table->date('new_date')->nullable();
            $table->string('starts_at', 5)->nullable();
            $table->string('ends_at', 5)->nullable();
            $table->string('reason')->nullable();
            $table->unique(['timetable_slot_id', 'original_date']);
        });

        S::create('class_sessions', function (Blueprint $table) {
            S::link($table, 'course_id', 'courses');
            S::link($table, 'taken_by', 'users', nullable: true);
            $table->date('held_on');
            $table->string('starts_at', 5);
            $table->string('ends_at', 5);
            $table->unique(['course_id', 'held_on', 'starts_at']);
            $table->index(['school_id', 'held_on']);
        });

        S::create('absences', function (Blueprint $table) {
            S::link($table, 'class_session_id', 'class_sessions');
            S::link($table, 'student_id', 'students');
            S::link($table, 'justified_by', 'users', nullable: true);
            $table->boolean('is_late')->default(false);
            $table->unsignedSmallInteger('minutes');
            $table->string('justification')->nullable();
            $table->timestamp('justified_at')->nullable();
            $table->unique(['class_session_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
