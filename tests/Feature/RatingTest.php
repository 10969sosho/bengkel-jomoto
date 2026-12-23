<?php

namespace Tests\Feature;

use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_rating_is_owned_monotonic_and_filterable(): void
    {
        $owner = $this->user('Owner', 'customer');
        $tech = $this->user('Tech', 'teknisi');
        $vehicle = $this->vehicle($owner);
        $order = $this->order($owner, $vehicle, $tech, 'WO-TEST-01');
        $url = route('customer.rating', $order);
        $this->actingAs($owner)->patch($url, ['rating' => 2])->assertStatus(409);
        $order->update(['status' => 'invoiced']);
        $this->actingAs($this->user('Other', 'customer'))->patch($url, ['rating' => 2])->assertForbidden();
        $this->actingAs($owner)->get(route('customer.index'))->assertOk()->assertSee('Simpan rating');
        foreach ([0, 6, 2.5] as $value) {
            $this->patch($url, ['rating' => $value])->assertSessionHasErrors('rating');
        }
        $this->patch($url, ['rating' => 2])->assertRedirect();
        $this->get(route('customer.index'))->assertSee('Naikkan rating');
        $this->patch($url, ['rating' => 1])->assertSessionHasErrors('rating');
        $this->assertEquals(2, $order->refresh()->rating);
        $this->patch($url, ['rating' => 5])->assertRedirect();
        $this->assertEquals(5, $order->refresh()->rating);
        $this->get(route('customer.index'))->assertSee('Terima kasih atas 5 bintangnya!');
        $this->get(route('admin.ratings'))->assertForbidden();
        $this->order($owner, $vehicle, $tech, 'WO-TEST-02')->update(['status' => 'invoiced']);
        $this->actingAs($this->user('Admin', 'admin'))->get(route('admin.ratings', ['rating' => 5]))->assertOk()->assertSee('5,00 / 5')->assertSee('WO-TEST-01')->assertDontSee('WO-TEST-02');
        $this->get(route('admin.ratings', ['rating' => 'empty']))->assertSee('WO-TEST-02')->assertDontSee('WO-TEST-01');
        $this->get(route('admin.index'))->assertSee('Evaluasi rating pelanggan');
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
            'brand' => 'Honda', 'model' => 'Beat', 'plate_number' => 'L 1234 AB', 'year' => 2024,
            'fuel_type' => 'gasoline', 'last_odometer' => 1000,
        ]);
    }

    private function order(User $customer, Vehicle $vehicle, User $technician, string $number): ServiceOrder
    {
        return ServiceOrder::create([
            'wo_number' => $number, 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'technician_id' => $technician->id, 'customer_complaint' => 'Servis', 'service_type' => 'regular',
            'location_type' => 'onsite', 'status' => 'approved',
        ]);
    }
}
