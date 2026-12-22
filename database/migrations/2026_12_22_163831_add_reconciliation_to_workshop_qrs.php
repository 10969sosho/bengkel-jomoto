<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('workshop_qrs', function (Blueprint $table) {
            $table->unique('external');
            $table->string('provider_reference', 100)->nullable()->unique();
            $table->string('issuer_reference', 100)->nullable()->unique();
            $table->timestamp('checked_at')->nullable();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('settlement_reference', 100)->nullable();
            $table->timestamp('settlement_verified_at')->nullable();
            $table->unsignedBigInteger('settlement_verified_by')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workshop_qrs', function (Blueprint $table) {
            $table->dropUnique(['external']);
            $table->dropUnique(['provider_reference']);
            $table->dropUnique(['issuer_reference']);
            $table->dropColumn(['provider_reference', 'issuer_reference', 'checked_at']);
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['settlement_reference', 'settlement_verified_at', 'settlement_verified_by']);
        });
    }
};
