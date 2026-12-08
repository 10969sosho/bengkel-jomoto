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
        Schema::create('promo_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('oil_name', 120);
            $table->date('expires_on');
            $table->timestamps();
        });
        Schema::table('service_orders', function (Blueprint $table) {
            $table->foreignId('promo_voucher_id')->nullable()->unique()->constrained();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_voucher_id');
        });
        Schema::dropIfExists('promo_vouchers');
    }
};
