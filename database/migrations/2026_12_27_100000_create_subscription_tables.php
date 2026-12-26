<?php

use App\Support\SchoolBlueprint as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** What a school owes to the platform. Unrelated to "payments", which students make to their school. */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->date('trial_ends_on')->nullable();
            $table->boolean('is_pilot')->default(false);
        });

        S::create('subscription_invoices', function (Blueprint $table) {
            S::link($table, 'issued_by', 'users');
            // One sequence for the whole platform: these invoices all come from SmartCampus.
            $table->unsignedInteger('sequence')->unique();
            $table->string('number', 20)->unique();
            $table->unsignedInteger('students_count');
            $table->unsignedInteger('billed_students');
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('subscription_amount');
            $table->unsignedInteger('setup_amount');
            $table->unsignedInteger('total');
            $table->unsignedTinyInteger('instalments');
            $table->date('issued_on');
            $table->timestamp('cancelled_at')->nullable();
        });

        S::create('subscription_payments', function (Blueprint $table) {
            S::link($table, 'subscription_invoice_id', 'subscription_invoices');
            $table->unsignedTinyInteger('position');
            // Same as position once paid: the database refuses to count an instalment twice.
            $table->unsignedTinyInteger('settled_position')->nullable();
            $table->unsignedInteger('amount');
            $table->string('method', 20);
            $table->string('status', 20);
            $table->string('reference', 40)->unique();
            $table->string('provider_reference', 80)->nullable();
            $table->string('channel', 40)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->date('covers_from')->nullable();
            $table->date('covers_until')->nullable();
            // The platform has no school, so this is not a link inside the school.
            $table->foreignId('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->unique(['subscription_invoice_id', 'settled_position'], 'subscription_payments_settled_unique');
            $table->unique(['method', 'provider_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_invoices');
        Schema::table('schools', fn (Blueprint $table) => $table->dropColumn(['trial_ends_on', 'is_pilot']));
    }
};
