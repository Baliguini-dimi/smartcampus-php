<?php

use App\Support\SchoolBlueprint as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['instalments', 'cash_sessions', 'payments', 'payment_reminders', 'announcements', 'threads', 'thread_members', 'messages'];

    public function up(): void
    {
        S::create('instalments', function (Blueprint $table) {
            S::link($table, 'enrolment_id', 'enrolments');
            $table->string('label', 60);
            $table->unsignedInteger('amount');
            $table->date('due_on');
            $table->index(['school_id', 'due_on']);
        });

        S::create('cash_sessions', function (Blueprint $table) {
            S::link($table, 'user_id', 'users');
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('opening_amount')->default(0);
            $table->unsignedInteger('expected_amount')->nullable();
            $table->unsignedInteger('counted_amount')->nullable();
            $table->string('note')->nullable();
        });

        // A receipt is never deleted. One person asks for a cancellation, another confirms it.
        S::create('payments', function (Blueprint $table) {
            S::link($table, 'enrolment_id', 'enrolments');
            S::link($table, 'cash_session_id', 'cash_sessions', nullable: true);
            S::link($table, 'received_by', 'users');
            S::link($table, 'cancel_requested_by', 'users', nullable: true);
            S::link($table, 'cancelled_by', 'users', nullable: true);
            $table->unsignedInteger('receipt_sequence');
            $table->string('receipt_number', 30);
            // Printed as a QR code, to check that a receipt is real.
            $table->string('code', 40)->unique();
            $table->unsignedInteger('amount');
            $table->string('method', 20);
            $table->string('reference', 80)->nullable();
            // Normalised copy of the reference, emptied on cancellation so the same transfer can be entered again.
            $table->string('active_reference', 80)->nullable();
            // One token per displayed form: sending it twice creates one receipt.
            $table->string('submission_token', 40)->nullable();
            $table->timestamp('paid_at');
            $table->string('cancel_reason')->nullable();
            $table->timestamp('cancel_requested_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unique(['school_id', 'receipt_sequence']);
            $table->unique(['school_id', 'method', 'active_reference']);
            $table->unique(['school_id', 'submission_token']);
            $table->index(['school_id', 'paid_at']);
        });

        S::create('payment_reminders', function (Blueprint $table) {
            S::link($table, 'enrolment_id', 'enrolments');
            S::link($table, 'user_id', 'users', nullable: true);
            $table->string('channel', 20);
            $table->unsignedInteger('amount_due');
        });

        S::create('announcements', function (Blueprint $table) {
            S::link($table, 'author_id', 'users', nullable: true);
            S::link($table, 'program_id', 'programs', nullable: true);
            S::link($table, 'student_group_id', 'student_groups', nullable: true);
            $table->string('title', 150);
            $table->text('body');
            // everyone, team, students, guardians
            $table->string('audience', 20);
            $table->boolean('is_urgent')->default(false);
            $table->boolean('is_public')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->date('expires_on')->nullable();
            $table->index(['school_id', 'published_at']);
        });

        S::create('threads', function (Blueprint $table) {
            S::link($table, 'created_by', 'users');
            $table->string('subject', 150);
            $table->timestamp('last_message_at')->nullable();
        });

        S::create('thread_members', function (Blueprint $table) {
            S::link($table, 'thread_id', 'threads');
            S::link($table, 'user_id', 'users');
            $table->timestamp('read_at')->nullable();
            $table->unique(['thread_id', 'user_id']);
        });

        S::create('messages', function (Blueprint $table) {
            S::link($table, 'thread_id', 'threads');
            S::link($table, 'user_id', 'users');
            $table->text('body');
        });

        // The platform also writes here, without a school.
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('action', 60);
            $table->string('description');
            $table->timestamp('created_at')->nullable();
            $table->index(['school_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');

        foreach (array_reverse(self::TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
