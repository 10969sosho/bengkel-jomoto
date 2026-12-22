<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\WorkshopQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkshopReconcileTest extends TestCase
{
    use RefreshDatabase;

    public function test_query_reconciles_once_and_only_admin_can_verify_deposit(): void
    {
        $customer = $this->user('Customer', 'customer');
        $sa = $this->user('Sa', 'sa');
        $admin = $this->user('Admin', 'admin');
        $order = $this->completedOrder($customer, $this->vehicle($customer), $sa, $this->user('Tech', 'teknisi'));
        $order->update(['status' => 'invoiced']);
        $invoice = Invoice::createFromOrder($order);
        DB::table('workshop_qrs')->insert(['invoice_id' => $invoice->id, 'partner' => '99', 'reference' => 'initial', 'external' => '123456789012345', 'date' => now()->format('Ymd'), 'amount' => $invoice->grand_total, 'qr' => 'abc', 'expires' => time() - 1, 'created_at' => now()->subMinutes(5)]);
        $this->app->instance(WorkshopQr::class, new class extends WorkshopQr
        {
            protected function bank(array $data): array
            {
                return ['paid' => true, 'issuer' => 'issuer1', 'reference' => 'confirmed', 'paid_at' => now()->subMinute()->toIso8601String()];
            }
        });
        $this->artisan('qris:reconcile')->assertSuccessful();
        $this->artisan('qris:reconcile')->assertSuccessful();
        $this->assertSame('confirmed', $invoice->refresh()->payment_reference);
        $this->assertNull($invoice->settlement_verified_at);
        $this->actingAs($sa)->get(route('sa.payments.index'))->assertOk()->assertSee('Menunggu settlement');
        $url = route('admin.settle', $invoice);
        $data = ['settlement_reference' => 'statement01', 'verified' => 1];
        $this->post($url, $data)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.workOrder', $order))->assertOk()->assertSee('Konfirmasi dana masuk');
        $this->post($url, [])->assertSessionHasErrors('verified');
        $this->post($url, $data)->assertRedirect();
        $this->assertEquals($admin->id, $invoice->refresh()->settlement_verified_by);
        $this->post($url, $data)->assertStatus(409);
        $this->actingAs($sa)->get(route('sa.payments.index'))->assertSee('Dana masuk');
        $second = $order->replicate();
        $second->wo_number = 'WO-2611-0102';
        $second->estimate_number = 'PW/11/2026/00002';
        $second->save();
        $other = $invoice->replicate();
        $other->service_order_id = $second->id;
        $other->invoice_number = 'INV-TEST-2';
        $other->payment_status = 'unpaid';
        $other->payment_reference = null;
        $other->save();
        DB::table('workshop_qrs')->insert(['invoice_id' => $other->id, 'partner' => '98', 'reference' => 'initial2', 'external' => '123456789012346', 'date' => now()->format('Ymd'), 'amount' => $other->grand_total, 'qr' => 'abc', 'expires' => time() - 1, 'created_at' => now()->subMinutes(5)]);
        $this->artisan('qris:reconcile')->assertFailed();
        $this->assertFalse($other->refresh()->isPaid());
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

    private function completedOrder(User $customer, Vehicle $vehicle, User $sa, User $technician): ServiceOrder
    {
        $order = ServiceOrder::create([
            'wo_number' => 'WO-2611-0101', 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'sa_id' => $sa->id, 'technician_id' => $technician->id,
            'customer_complaint' => 'Rem depan bunyi', 'service_type' => 'regular',
            'location_type' => 'onsite', 'status' => 'completed', 'odometer' => 1500,
            'estimate_number' => 'PW/11/2026/00001',
        ]);

        $order->inspection()->create([
            'technician_id' => $technician->id,
            'checklist' => [['key' => 'pengereman', 'label' => 'Sistem Pengereman', 'status' => 'g']],
            'findings' => 'Kampas rem depan tipis.',
        ]);

        $order->items()->create([
            'item_type' => 'service', 'item_name' => 'Servis Berkala Ringan', 'quantity' => 1,
            'unit_price' => 85000, 'subtotal' => 85000, 'is_free' => false,
        ]);

        return $order;
    }
}
