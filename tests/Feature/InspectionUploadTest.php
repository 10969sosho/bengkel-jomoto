<?php

namespace Tests\Feature;

use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InspectionUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_technician_can_see_all_service_advisor_checkin_photos(): void
    {
        $disk = Storage::fake('public');
        $advisor = User::factory()->create(['role' => 'sa']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $customer = User::factory()->create(['role' => 'customer']);
        $vehicle = $customer->vehicles()->create([
            'brand' => 'Honda',
            'model' => 'Beat',
            'plate_number' => 'L 1234 QA',
            'year' => 2024,
            'fuel_type' => 'gasoline',
            'last_odometer' => 1000,
        ]);

        $response = $this->actingAs($advisor)->post(route('sa.checkin.store'), [
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'technician_id' => $technician->id,
            'location_type' => 'onsite',
            'odometer' => 1200,
            'fuel_level' => '1/2',
            'customer_complaint' => 'Cek kondisi motor',
            'odometer_photo' => UploadedFile::fake()->image('odometer.jpg'),
            'fuel_photo' => UploadedFile::fake()->image('fuel.png'),
            'exterior_photos' => [
                UploadedFile::fake()->image('front.jpg'),
                UploadedFile::fake()->image('rear.jpg'),
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $order = ServiceOrder::sole();
        $response->assertRedirectToRoute('sa.show', $order);
        $inspection = $order->inspection;
        $this->assertModelExists($inspection);
        $this->assertCount(2, $inspection->exterior_photos);
        $view = $this->actingAs($technician)->get(route('teknisi.inspect', $order))
            ->assertOk()->assertSee('Foto Check-in SA');

        foreach ([$inspection->odometer_photo, $inspection->fuel_photo, ...$inspection->exterior_photos] as $path) {
            $disk->assertExists($path);
            $view->assertSee($disk->url($path));
        }
    }

    public function test_technician_uploads_before_and_after_inspection_photos(): void
    {
        Storage::fake('public');
        $customer = User::create([
            'name' => 'Customer Demo', 'email' => 'customer@example.test', 'password' => 'password', 'role' => 'customer',
        ]);
        $technician = User::create([
            'name' => 'Teknisi Demo', 'email' => 'technician@example.test', 'password' => 'password', 'role' => 'teknisi',
        ]);
        $vehicle = Vehicle::create([
            'user_id' => $customer->id, 'brand' => 'Honda', 'model' => 'Beat', 'plate_number' => 'L 1234 AB',
            'year' => 2024, 'fuel_type' => 'gasoline', 'last_odometer' => 1000,
        ]);
        $order = ServiceOrder::create([
            'wo_number' => 'WO-2611-0001', 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'technician_id' => $technician->id, 'customer_complaint' => 'Pemeriksaan motor', 'service_type' => 'regular',
            'location_type' => 'onsite', 'status' => 'working',
        ]);

        $response = $this->actingAs($technician)->post(route('teknisi.inspect.save', $order), [
            'before_photos' => [UploadedFile::fake()->image('before.jpg')],
            'after_photos' => [UploadedFile::fake()->image('after.jpg')],
        ]);

        $response->assertRedirectToRoute('teknisi.index');
        $inspection = $order->fresh()->inspection;
        $this->assertModelExists($inspection);
        Storage::disk('public')->assertExists($inspection->before_photos[0]);
        Storage::disk('public')->assertExists($inspection->after_photos[0]);
    }
}
