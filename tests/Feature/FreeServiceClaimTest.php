<?php

namespace Tests\Feature;

use App\Models\FreeServiceClaim;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Services\CenterCustomerData;
use App\Services\FreeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FreeServiceClaimTest extends TestCase
{
    use RefreshDatabase;

    private function centerSchema(): void
    {
        config(['database.connections.jomoto_main' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('jomoto_main');
        Schema::connection('jomoto_main')->create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('chassis_no')->nullable();
            $table->date('invoice_date')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('payment_status');
        });
        Schema::connection('jomoto_main')->create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('itemable_type');
            $table->string('name');
        });
    }

    public function test_claims_use_paid_motor_purchase_and_earlier_milestone(): void
    {
        $this->freezeTime();
        $this->centerSchema();
        $customer = User::factory()->create(['role' => 'customer', 'ecommerce_user_id' => 81]);
        $vehicle = $customer->vehicles()->create(['brand' => 'CF', 'model' => 'GRETA', 'plate_number' => 'L 999 AA', 'year' => 2026, 'fuel_type' => 'gasoline', 'last_odometer' => 0, 'chassis_number' => 'MATCH-123']);
        DB::connection('jomoto_main')->table('orders')->insert(['id' => 16, 'user_id' => 81, 'chassis_no' => 'MATCH-123', 'invoice_date' => now()->subMonths(2)->toDateString(), 'payment_status' => 'paid']);
        DB::connection('jomoto_main')->table('order_items')->insert(['order_id' => 16, 'itemable_type' => 'App\\Models\\ItemColor', 'name' => 'GRETA']);
        $service = app(FreeService::class);
        $this->assertSame([1], $service->options($vehicle, 500));
        $this->assertSame([1, 2], $service->options($vehicle, 3000));
        Storage::fake('public');
        $request = ['vehicle_id' => $vehicle->id, 'odometer' => 500, 'free_service' => '1', 'claim_number' => 1, 'location_type' => 'onsite', 'customer_complaint' => 'Servis berkala', 'stnk_photo' => UploadedFile::fake()->image('stnk.jpg')];
        $this->actingAs($customer)->post(route('customer.orders.store'), $request)->assertRedirectToRoute('customer.index');
        $this->get(route('customer.index'))->assertOk()->assertSee('Timeline Servis');
        $claim = FreeServiceClaim::sole();
        $this->assertSame(50000, (int) $claim->service_price);
        $this->assertSame(40000, (int) $claim->oil_price);
        $this->assertCount(2, ServiceOrder::sole()->items);
        $this->assertSame([2], $service->options($vehicle, 3000));
        $this->post(route('customer.orders.store'), $request)->assertSessionHasErrors('claim_number');
        $this->assertSame(1, FreeServiceClaim::count());
    }

    public function test_optional_oil_is_priced_and_preserved_when_sa_saves_estimate(): void
    {
        $this->centerSchema();
        $customer = User::factory()->create(['role' => 'customer', 'ecommerce_user_id' => 81]);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $sa = User::factory()->create(['role' => 'sa']);
        $vehicle = $customer->vehicles()->create(['brand' => 'CF', 'model' => 'GRETA', 'plate_number' => 'L 999 AA', 'year' => 2026, 'fuel_type' => 'gasoline', 'last_odometer' => 0, 'chassis_number' => 'MATCH-123']);
        DB::connection('jomoto_main')->table('orders')->insert(['id' => 16, 'user_id' => 81, 'chassis_no' => 'MATCH-123', 'invoice_date' => now()->subMonths(4)->toDateString(), 'payment_status' => 'paid']);
        DB::connection('jomoto_main')->table('order_items')->insert(['order_id' => 16, 'itemable_type' => 'App\\Models\\ItemColor', 'name' => 'GRETA']);
        Storage::fake('public');
        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'vehicle_id' => $vehicle->id, 'odometer' => 3000, 'free_service' => '1', 'claim_number' => 2,
            'claim_oil' => 1, 'location_type' => 'onsite', 'customer_complaint' => 'Servis berkala',
            'stnk_photo' => UploadedFile::fake()->image('stnk.jpg'),
        ])->assertRedirectToRoute('customer.index');
        $order = ServiceOrder::sole();
        $order->inspection()->create(['technician_id' => $technician->id, 'checklist' => []]);
        $this->actingAs($sa)->post(route('sa.estimate', $order))->assertSessionHas('success');
        $this->assertSame(40000, (int) $order->items()->sum('subtotal'));
        $this->assertSame(4400, (int) $order->fresh()->estimate_tax);
        $this->assertSame(2, $order->items()->where('category', 'Klaim Servis Gratis')->count());
        $this->get(route('sa.show', $order))->assertOk()->assertSee('Klaim Servis Gratis 2')->assertSee('Rp 40,000');
    }

    public function test_sa_receives_registered_customer_contact(): void
    {
        $this->centerSchema();
        Schema::connection('jomoto_main')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->nullable();
        });
        Schema::connection('jomoto_main')->create('addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('address_line1');
            $table->string('address_line2')->nullable();
            $table->string('village')->nullable();
            $table->string('district')->nullable();
            $table->string('city');
            $table->string('province');
            $table->string('postal_code');
            $table->boolean('is_default');
        });
        $customer = User::factory()->create(['role' => 'customer', 'ecommerce_user_id' => 81]);
        DB::connection('jomoto_main')->table('users')->insert(['id' => 81, 'phone' => '081234567890']);
        DB::connection('jomoto_main')->table('addresses')->insert(['user_id' => 81, 'address_line1' => 'Jl. Mawar', 'city' => 'Surabaya', 'province' => 'Jawa Timur', 'postal_code' => '60111', 'is_default' => true]);
        $contacts = app(CenterCustomerData::class)->contacts(collect([$customer]));
        $this->assertSame('081234567890', $contacts[$customer->id]['phone']);
        $this->assertSame('Jl. Mawar, Surabaya, Jawa Timur, 60111', $contacts[$customer->id]['address']);
    }

    public function test_local_vehicle_can_claim_without_matching_purchase(): void
    {
        $this->centerSchema();
        $customer = User::factory()->create(['role' => 'customer', 'ecommerce_user_id' => 81]);
        $vehicle = $customer->vehicles()->create(['brand' => 'CF', 'model' => 'GRETA', 'plate_number' => 'L 999 AA', 'year' => 2026, 'fuel_type' => 'gasoline', 'last_odometer' => 0, 'chassis_number' => 'MATCH-123']);
        DB::connection('jomoto_main')->table('orders')->insert(['user_id' => 81, 'chassis_no' => 'MATCH-123', 'invoice_date' => now()->subYear()->toDateString(), 'payment_status' => 'unpaid']);
        $this->assertSame([1, 2, 3], app(FreeService::class)->options($vehicle, 9000));
        Storage::fake('public');
        $this->actingAs($customer)->get(route('customer.booking.create'))->assertOk();
        $this->post(route('customer.orders.store'), ['vehicle_id' => $vehicle->id, 'odometer' => 1000, 'free_service' => '1', 'claim_number' => 1, 'location_type' => 'onsite', 'customer_complaint' => 'Servis berkala', 'stnk_photo' => UploadedFile::fake()->image('stnk.jpg')])->assertRedirectToRoute('customer.index');
        $this->assertNull(FreeServiceClaim::sole()->center_order_id);
        $this->assertSame([], app(FreeService::class)->options($vehicle, 1000));
    }
}
