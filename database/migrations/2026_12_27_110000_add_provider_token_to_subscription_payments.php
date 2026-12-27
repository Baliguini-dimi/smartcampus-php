<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jèko finds a payment by its own identifier, not by our reference.
        Schema::table('subscription_payments', fn (Blueprint $table) => $table->string('provider_token', 100)->nullable()->after('reference'));
    }

    public function down(): void
    {
        Schema::table('subscription_payments', fn (Blueprint $table) => $table->dropColumn('provider_token'));
    }
};
