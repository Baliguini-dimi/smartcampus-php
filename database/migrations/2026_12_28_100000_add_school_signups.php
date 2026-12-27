<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Schools opened by the platform, and all those already there, are verified.
        Schema::table('schools', fn (Blueprint $table) => $table->boolean('is_verified')->default(true)->after('is_active'));

        // A request, not yet a school: nothing is created before the address answers.
        Schema::create('school_signups', function (Blueprint $table) {
            $table->id();
            $table->string('school_name');
            $table->string('city');
            $table->string('director_name');
            $table->string('email')->index();
            $table->string('phone', 30);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_signups');
        Schema::table('schools', fn (Blueprint $table) => $table->dropColumn('is_verified'));
    }
};
