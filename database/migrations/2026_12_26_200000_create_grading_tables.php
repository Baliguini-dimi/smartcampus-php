<?php

use App\Support\SchoolBlueprint as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['assessments', 'grades', 'grade_changes', 'deliberations', 'semester_results', 'issued_documents'];

    public function up(): void
    {
        S::create('assessments', function (Blueprint $table) {
            S::link($table, 'course_id', 'courses');
            S::link($table, 'submitted_by', 'users', nullable: true);
            S::link($table, 'validated_by', 'users', nullable: true);
            $table->string('type', 20);
            $table->string('title', 100);
            $table->unsignedSmallInteger('weight');
            $table->date('held_on')->nullable();
            $table->string('status', 20);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            // Why the reviewer sent the marks back to the teacher.
            $table->string('return_reason')->nullable();
            $table->index(['school_id', 'status']);
        });

        S::create('grades', function (Blueprint $table) {
            S::link($table, 'assessment_id', 'assessments');
            S::link($table, 'student_id', 'students');
            S::link($table, 'entered_by', 'users', nullable: true);
            // Hundredths of a point, out of 20. Null: absent or not marked yet.
            $table->unsignedSmallInteger('score')->nullable();
            $table->boolean('is_absent')->default(false);
            $table->boolean('is_excused')->default(false);
            $table->string('comment')->nullable();
            $table->unique(['assessment_id', 'student_id']);
        });

        S::create('grade_changes', function (Blueprint $table) {
            S::link($table, 'grade_id', 'grades');
            S::link($table, 'user_id', 'users', nullable: true);
            $table->string('old_value', 20);
            $table->string('new_value', 20);
            $table->string('reason')->nullable();
        });

        S::create('deliberations', function (Blueprint $table) {
            S::link($table, 'student_group_id', 'student_groups');
            S::link($table, 'semester_id', 'semesters');
            S::link($table, 'closed_by', 'users', nullable: true);
            $table->unsignedTinyInteger('session')->default(1);
            $table->date('held_on');
            $table->text('jury')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unique(['student_group_id', 'semester_id', 'session']);
        });

        // Never recalculated: the snapshot is what the jury saw. A correction adds a version.
        S::create('semester_results', function (Blueprint $table) {
            S::link($table, 'deliberation_id', 'deliberations');
            S::link($table, 'student_id', 'students');
            S::link($table, 'created_by', 'users', nullable: true);
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('is_latest')->default(true);
            $table->unsignedSmallInteger('average')->nullable();
            $table->unsignedSmallInteger('credits');
            $table->unsignedSmallInteger('credits_total');
            $table->string('decision', 20);
            $table->string('mention', 30)->nullable();
            $table->string('reason')->nullable();
            $table->json('snapshot');
            $table->unique(['deliberation_id', 'student_id', 'version']);
            $table->index(['student_id', 'is_latest']);
        });

        S::create('issued_documents', function (Blueprint $table) {
            S::link($table, 'student_id', 'students');
            S::link($table, 'issued_by', 'users', nullable: true);
            $table->string('kind', 30);
            $table->string('number', 40);
            $table->string('code', 40)->unique();
            $table->json('snapshot');
            $table->timestamp('revoked_at')->nullable();
            $table->unique(['school_id', 'number']);
        });
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
