<?php

namespace Tests\Feature;

use App\Models\ServiceOrder;
use App\Models\ServicePricelist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceAdditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_additional_work_requires_sa_and_technician_before_joining_the_same_invoice(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $sa = User::factory()->create(['role' => 'sa']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $vehicle = $customer->vehicles()->create([
            'brand' => 'Honda', 'model' => 'Beat', 'plate_number' => 'L 1234 AB',
            'year' => 2024, 'fuel_type' => 'gasoline', 'last_odometer' => 1000,
        ]);
        $order = ServiceOrder::create([
            'wo_number' => 'WO-2612-0001', 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'sa_id' => $sa->id, 'technician_id' => $technician->id, 'service_type' => 'regular',
            'location_type' => 'offsite', 'status' => 'working', 'customer_complaint' => 'Servis berkala',
            'estimate_discount' => 12000, 'visit_fee' => 50000,
        ]);
        $order->items()->create([
            'item_type' => 'service', 'item_name' => 'Servis awal', 'quantity' => 1,
            'unit_price' => 100000, 'discount' => 2000, 'subtotal' => 98000, 'is_free' => false,
        ]);

        $service = ServicePricelist::create([
            'service_name' => 'Setel rem belakang', 'category' => 'pengereman',
            'price' => 20000, 'is_active' => true,
        ]);
        $selection = ['addition_services' => [$service->id]];
        $this->actingAs($customer)->get(route('customer.index'))->assertOk()->assertSee($service->service_name);
        $this->post(route('customer.additions.store', $order), ['description' => 'Teks bebas'])
            ->assertSessionHasErrors('addition_services');
        $this->post(route('customer.additions.store', $order), ['addition_services' => [$service->id + 1]])
            ->assertSessionHasErrors('addition_services');

        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->post(route('customer.additions.store', $order), $selection)
            ->assertForbidden();
        $this->actingAs($customer)->post(route('customer.additions.store', $order), $selection)
            ->assertSessionHas('success');
        $this->post(route('customer.additions.store', $order), $selection)->assertSessionHas('success');
        $addition = $order->serviceAdditions()->sole();

        $this->actingAs($sa)->get(route('sa.index'))->assertSee('1 tambahan menunggu');
        $this->actingAs($technician)->get(route('teknisi.index'))->assertDontSee($service->service_name);
        $this->post(route('teknisi.additions.complete', [$order, $addition]))->assertSessionHas('error');
        $this->post(route('teknisi.complete', $order))->assertSessionHasErrors('status');

        $this->actingAs($sa)->post(route('sa.additions.review', [$order, $addition]), ['decision' => 'approved'])
            ->assertSessionHas('success');
        $this->actingAs($technician)->get(route('teknisi.index'))->assertSee($service->service_name);
        $this->post(route('teknisi.additions.complete', [$order, $addition]))->assertSessionHas('success');
        $this->post(route('teknisi.complete', $order), ['payment_method' => 'cash'])->assertSessionHasErrors('payment_method');
        $this->post(route('teknisi.complete', $order))->assertSessionHas('success');

        $check = ['final_check_notes' => 'Sudah dicek dan aman.'];
        $this->actingAs($sa)->post(route('sa.finalCheck', $order), $check)->assertSessionHas('error');
        $check['addition_prices'] = [$addition->id => 20000];
        $this->post(route('sa.finalCheck', $order), $check)->assertSessionHas('success');
        $this->post(route('sa.finalCheck', $order), $check)->assertSessionHas('error');
        $this->assertSame('finalized', $addition->fresh()->status);
        $this->assertSame(2, $order->items()->count());
        $this->assertSame(17380, (int) $order->fresh()->estimate_tax);

        $this->actingAs($customer)->get(route('customer.index'))->assertSee('Lihat Estimasi Akhir WO');
        $this->get(route('customer.orders.estimate', $order))->assertSee('Rp 175,380');
        $this->post(route('customer.additions.store', $order), $selection)->assertSessionHas('error');
        $this->post(route('customer.orders.confirm', $order), ['confirmation_note' => 'Hasil dan biaya sesuai.'])
            ->assertSessionHas('success');

        $this->actingAs($sa)->post(route('sa.invoice', $order))->assertRedirect();
        $this->post(route('sa.invoice', $order))->assertSessionHas('error');
        $this->assertDatabaseCount('service_orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertSame(175380, $order->fresh()->invoice->grand_total);
    }
}
