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
        Schema::table('free_service_claims', function (Blueprint $table) {
            $table->unsignedBigInteger('center_order_id')->nullable()->change();
            $table->date('purchase_date')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('free_service_claims', function (Blueprint $table) {
            $table->unsignedBigInteger('center_order_id')->nullable(false)->change();
            $table->date('purchase_date')->nullable(false)->change();
        });
    }
};
