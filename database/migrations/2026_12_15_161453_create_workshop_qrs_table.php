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
        Schema::create('workshop_qrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->string('partner', 20)->unique();
            $table->string('reference', 100)->unique();
            $table->string('external', 15);
            $table->string('date', 8);
            $table->unsignedBigInteger('amount');
            $table->text('qr');
            $table->unsignedBigInteger('expires');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workshop_qrs');
    }
};
