<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motor_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('service_price');
            $table->unsignedInteger('oil_price');
            $table->timestamps();
        });
        Schema::create('free_service_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('motor_type_id')->constrained();
            $table->unsignedBigInteger('center_order_id');
            $table->date('purchase_date');
            $table->unsignedTinyInteger('claim_number');
            $table->unsignedInteger('service_price');
            $table->unsignedInteger('oil_price');
            $table->boolean('oil_selected');
            $table->unsignedInteger('odometer');
            $table->timestamps();
            $table->unique(['vehicle_id', 'claim_number']);
            $table->unique(['center_order_id', 'claim_number']);
        });
        $types = [
            ['GY 150', 50000, 40000], ['SM CLASSIC', 50000, 40000], ['V16 / PLUS', 100000, 140000], ['SM3', 120000, 210000], ['GY 150 ARIES', 50000, 40000], ['SM MASTER', 50000, 40000], ['CF250-SR', 100000, 140000], ['CF250-12', 100000, 140000], ['CLX-250', 100000, 140000], ['CF650-3F', 120000, 210000], ['PAPIO XO-1 / XO-2', 50000, 80000], ['CF400-6', 120000, 210000], ['CF400-8', 120000, 210000], ['CF400-9', 120000, 210000], ['CF500-9', 120000, 210000], ['CF800-5', 120000, 210000], ['DRACO', 100000, 140000], ['GRETA', 50000, 40000], ['NEON 125', 50000, 40000], ['MT 450', 120000, 210000], ['CLC450', 120000, 210000], ['VELORA', 50000, 40000], ['MORBIUS', 100000, 140000], ['SWIFTBEE', 50000, 40000], ['CLC250', 100000, 140000], ['PORTER', 50000, 40000], ['ZONTES 368 E', 120000, 140000], ['ZONTES 368 K', 120000, 140000], ['ZONTES 368 G', 120000, 140000], ['LETBE ISLAND', 50000, 40000], ['FLYGON', 100000, 140000],
        ];
        foreach ($types as [$name, $service, $oil]) {
            DB::table('motor_types')->insert(['name' => $name, 'service_price' => $service, 'oil_price' => $oil, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('free_service_claims');
        Schema::dropIfExists('motor_types');
    }
};
