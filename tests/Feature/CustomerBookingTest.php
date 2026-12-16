<?php

namespace Tests\Feature;

use App\Models\ServiceOrder;
use App\Models\ServicePricelist;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_requires_service_selection_and_stnk_photo(): void
    {
        $customer = $this->user('Hendra Wijaya', 'customer');
        $vehicle = $this->vehicle($customer);

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'vehicle_id' => $vehicle->id,
            'customer_complaint' => 'Motor sering mati mendadak',
            'odometer' => 1500,
            'location_type' => 'onsite',
        ])->assertSessionHasErrors(['requested_services', 'stnk_photo']);

        $this->assertSame(0, ServiceOrder::count());
    }

    public function test_booking_rejects_unknown_service_option(): void
    {
        Storage::fake('public');
        $customer = $this->user('Siti Rahma', 'customer');
        $vehicle = $this->vehicle($customer);
        $pricelist = $this->pricelist('Servis Berkala Ringan', 85000);

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'vehicle_id' => $vehicle->id,
            'customer_complaint' => 'Ganti oli',
            'odometer' => 1600,
            'location_type' => 'onsite',
            'requested_services' => [$pricelist->id, 9999],
            'stnk_photo' => UploadedFile::fake()->image('stnk.jpg'),
        ])->assertSessionHasErrors('requested_services.1');

        $this->assertSame(0, ServiceOrder::count());
    }

    public function test_booking_service_choice_and_stnk_photo_are_received_by_service_adviser(): void
    {
        Storage::fake('public');
        $customer = $this->user('Citra Permata', 'customer');
        $sa = $this->user('Rina Wulandari', 'sa');
        $vehicle = $this->vehicle($customer);
        $reguler = $this->pricelist('Servis Berkala Ringan', 85000);
        $cvt = $this->pricelist('Servis CVT / Roller', 120000);

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'vehicle_id' => $vehicle->id,
            'customer_complaint' => 'CVT bunyi & ganti oli',
            'odometer' => 4100,
            'location_type' => 'onsite',
            'requested_services' => [$reguler->id, $cvt->id],
            'stnk_photo' => UploadedFile::fake()->image('stnk.jpg'),
        ])->assertRedirectToRoute('customer.index');

        $order = ServiceOrder::firstOrFail();
        $this->assertSame([$reguler->id, $cvt->id], $order->requested_services);
        $this->assertSame(['Servis Berkala Ringan', 'Servis CVT / Roller'], $order->requestedServiceLabels());
        Storage::disk('public')->assertExists($order->stnk_photo);

        $this->actingAs($customer)
            ->get(route('customer.index'))
            ->assertOk()
            ->assertSee('Servis Berkala Ringan')
            ->assertSee('Lihat Foto STNK');

        $this->actingAs($sa)
            ->get(route('sa.index'))
            ->assertOk()
            ->assertSee('Booking Service Masuk')
            ->assertSee('Servis CVT / Roller')
            ->assertSee('Foto STNK');

        $this->actingAs($sa)
            ->get(route('sa.show', $order))
            ->assertOk()
            ->assertSee('Layanan Diminta Customer')
            ->assertSee('Servis Berkala Ringan')
            ->assertSee('Lihat Foto STNK');
    }

    public function test_voucher_is_redeemed_once_and_keeps_both_free_items_in_the_estimate(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $sa = User::factory()->create(['role' => 'sa']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $vehicle = $this->vehicle($customer);

        $this->actingAs($admin)->post(route('admin.promo.store'), [
            'code' => 'jomoto-001', 'oil_name' => 'Oli Standar 10W-30',
            'expires_on' => today()->addWeek()->toDateString(),
        ])->assertSessionHas('success');

        $booking = [
            'vehicle_id' => $vehicle->id, 'customer_complaint' => 'Pengecekan promo',
            'odometer' => 1000, 'location_type' => 'onsite', 'promo_code' => 'jomoto-001',
            'stnk_photo' => UploadedFile::fake()->image('stnk.jpg'),
        ];

        $this->actingAs($customer)->post(route('customer.orders.store'), $booking)
            ->assertRedirectToRoute('customer.index');
        $this->post(route('customer.orders.store'), $booking)->assertSessionHasErrors('promo_code');

        $order = ServiceOrder::sole();
        $this->assertNull($order->coupon_milestone);
        $this->assertSame(2, $order->items()->where('is_free', true)->count());
        $order->inspection()->create(['technician_id' => $technician->id, 'checklist' => []]);

        $this->actingAs($sa)->post(route('sa.estimate', $order))->assertSessionHas('success');
        $this->post(route('sa.estimate', $order), ['items' => [[
            'item_type' => 'sparepart', 'item_name' => 'Selisih upgrade oli',
            'quantity' => 1, 'unit_price' => 30000,
        ]]])->assertSessionHas('success');

        $this->assertSame(3, $order->items()->count());
        $this->assertSame(2, $order->items()->where('is_free', true)->count());
        $this->assertSame(3300, (int) $order->fresh()->estimate_tax);
    }

    public function test_free_service_is_exclusive_and_requires_an_available_milestone(): void
    {
        Storage::fake('public');
        $customer = $this->user('Customer Gratis', 'customer');
        $vehicle = $this->vehicle($customer);
        $service = $this->pricelist('Reguler', 50000);
        $data = [
            'vehicle_id' => $vehicle->id, 'odometer' => 1000, 'free_service' => '1',
            'location_type' => 'onsite', 'customer_complaint' => 'Servis berkala',
            'stnk_photo' => UploadedFile::fake()->image('stnk.jpg'),
        ];
        $this->actingAs($customer)->post(route('customer.orders.store'), $data + ['requested_services' => [$service->id]])
            ->assertSessionHasErrors('free_service');
        $this->post(route('customer.orders.store'), $data)->assertRedirectToRoute('customer.index');
        $this->assertSame([], ServiceOrder::sole()->requested_services);
        $this->assertSame('free_atpm', ServiceOrder::sole()->service_type);
        $this->post(route('customer.orders.store'), $data)->assertSessionHasErrors('odometer');
    }

    public function test_walk_in_order_is_visible_to_admin_without_customer_registration(): void
    {
        $sa = $this->user('SA Manual', 'sa');
        $technician = $this->user('Mekanik Manual', 'teknisi');
        $this->actingAs($sa)->post(route('sa.checkin.store'), [
            'walk_in' => 1, 'customer_name' => 'Pelanggan Baru', 'customer_phone' => '08123456789',
            'technician_id' => $technician->id, 'vehicle_brand' => 'Honda', 'vehicle_model' => 'Beat',
            'plate_number' => 'L 1234 AA', 'vehicle_year' => 2022, 'fuel_type' => 'gasoline',
            'location_type' => 'onsite', 'odometer' => 2300, 'fuel_level' => 'F', 'customer_complaint' => 'Cek rem',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $order = ServiceOrder::sole();
        $this->assertSame($order->customer_id, $order->vehicle->user_id);
        $this->actingAs($this->user('Admin Manual', 'admin'))->get(route('admin.customers'))->assertOk()->assertSee('Pelanggan Baru');
        $this->get(route('admin.customer', $order->customer))->assertOk()->assertSee('628123456789');
        $this->get(route('admin.workOrder', $order))->assertOk()->assertSee('Cek rem');
    }

    private function user(string $name, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function vehicle(User $customer): Vehicle
    {
        return $customer->vehicles()->create([
            'brand' => 'Honda', 'model' => 'Beat', 'plate_number' => 'L 4192 CP', 'year' => 2024,
            'fuel_type' => 'gasoline', 'last_odometer' => 1000,
        ]);
    }

    private function pricelist(string $name, int $price): ServicePricelist
    {
        return ServicePricelist::create([
            'service_name' => $name,
            'category' => 'reguler',
            'price' => $price,
            'is_active' => true,
        ]);
    }
}
