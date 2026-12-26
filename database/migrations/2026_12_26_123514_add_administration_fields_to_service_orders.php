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
        Schema::table('service_orders', function (Blueprint $table) {
            $table->softDeletes();
            $table->text('administration_reason')->nullable();
            $table->foreignId('administration_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('administration_at')->nullable();
            $table->json('released_claim_snapshot')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('administration_user_id');
            $table->dropColumn(['deleted_at', 'administration_reason', 'administration_at', 'released_claim_snapshot']);
        });
    }
};
