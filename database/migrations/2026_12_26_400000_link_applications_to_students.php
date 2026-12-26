<?php

use App\Support\SchoolBlueprint as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The file opened from an accepted application, so nobody enrols the same person twice. */
    public function up(): void
    {
        Schema::table('applications', fn (Blueprint $table) => S::link($table, 'student_id', 'students', nullable: true));
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['school_id', 'student_id']);
            $table->dropIndex(['student_id']);
            $table->dropColumn('student_id');
        });
    }
};
