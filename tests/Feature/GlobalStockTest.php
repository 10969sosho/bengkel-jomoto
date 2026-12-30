<?php

namespace Tests\Feature;

use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\GlobalStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GlobalStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_catalog_estimate_invoice_and_reversal(): void
    {
        config(['database.connections.jomoto_global' => config('database.connections.sqlite')]);
        $db = DB::connection('jomoto_global');
        $db->statement('create table global_products(id text primary key, sku text,name text,brand text,kind text, stock integer,payload text,revision integer,active integer,bengkel integer)');
        $db->statement('create table global_product_changes(product_id text,previous_stock integer,stock integer,revision integer,movement text,document_ref text)');
        $db->statement('create table global_product_sales(channel text,reference text,entries text,reversed integer default 0,reversed_at text,primary key(channel,reference))');
        foreach ([1, 0] as $flag) {
            $db->table('global_products')->insert(['id' => 'g'.$flag, 'name' => 'Coolant'.$flag, 'sku' => 'sku'.$flag, 'brand' => 'MOTUL', 'kind' => 'item', 'stock' => 3, 'revision' => 0, 'active' => 1, 'bengkel' => $flag,
                'payload' => json_encode(['catalog' => ['price' => 400000, 'variants' => [['name' => 'Blue', 'id' => 'v', 'stock' => 3]]]])]);
        }
        $sa = $this->user('Sa', 'sa');
        $admin = $this->user('Admin', 'admin');
        $customer = $this->user('Customer', 'customer');
        $order = $this->completedOrder($customer, $this->vehicle($customer), $sa, $this->user('Tech', 'teknisi'));
        $this->actingAs($admin)->get('/admin/stok')->assertOk()->assertSee('Coolant1')->assertDontSee('Coolant0');
        $this->actingAs($sa)->get('/sa/stok')->assertOk()->assertJsonCount(1)->assertJsonPath('0.stock', 3);
        $this->get('/admin/stok')->assertForbidden();
        $line = ['item_type' => 'sparepart', 'global_key' => 'g1:v', 'item_name' => 'ignored', 'quantity' => 2, 'unit_price' => 400000];
        $this->post(route('sa.estimate', $order), ['items' => [$line, $line]])->assertSessionHasErrors('items');
        $this->post(route('sa.estimate', $order), ['items' => [$line]])->assertSessionHas('success');
        $this->assertSame('Coolant1 · Blue', $order->items()->first()->item_name);
        $row = $db->table('global_products')->where('id', 'g1');
        $this->assertSame(3, $row->value('stock'));
        $order->update(['status' => 'confirmed']);
        $this->post(route('sa.invoice', $order))->assertSessionHasNoErrors();
        $this->assertSame(1, $row->value('stock'));
        app(GlobalStock::class)->post($order, false);
        $this->assertSame(1, $row->value('stock'));
        $order->refresh()->update(['status' => 'cancelled']);
        $this->assertSame(3, $row->value('stock'));
        $this->assertSame(3, json_decode($row->value('payload'))->catalog->variants[0]->stock);
        $this->assertSame(['Penjualan BENGKEL', 'Pembatalan BENGKEL'], $db->table('global_product_changes')->orderBy('revision')->pluck('movement')->all());
        $this->assertSame(1, $db->table('global_product_sales')->value('reversed'));
    }

    public function test_technician_qris_redirect_does_not_settle_before_bank_confirmation(): void
    {
        $tech = $this->user('Tech', 'teknisi');
        $customer = $this->user('Customer', 'customer');
        $order = $this->completedOrder($customer, $this->vehicle($customer), $this->user('Sa', 'sa'), $tech);
        $order->update(['status' => 'working', 'location_type' => 'offsite']);

        $response = $this->actingAs($tech)->post(route('teknisi.complete', $order), ['payment_method' => 'qris']);
        $invoice = $order->refresh()->invoice;
        $this->assertNotNull($invoice);
        $response->assertRedirect(route('invoices.qris', $invoice));
        $this->assertFalse($invoice->isPaid());
        $this->assertTrue($invoice->markPaid('qris', 'verified-test'));
        $this->assertFalse($invoice->markPaid('cash'));
        $this->assertSame('qris', $invoice->refresh()->payment_method);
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
