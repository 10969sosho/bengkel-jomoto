<?php

namespace Tests\Feature;

use App\Models\MotorType;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderAdministrationTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $status = 'draft'): ServiceOrder
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $vehicle = $customer->vehicles()->create(['brand' => 'Honda', 'model' => 'Beat', 'plate_number' => fake()->unique()->numerify('L #### AB'), 'year' => 2024, 'fuel_type' => 'gasoline', 'last_odometer' => 0]);

        return ServiceOrder::create(['wo_number' => fake()->unique()->numerify('WO-########'), 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id, 'customer_complaint' => 'Servis', 'service_type' => 'regular', 'location_type' => 'onsite', 'status' => $status]);
    }

    public function test_archived_numbers_are_reserved_for_the_month(): void
    {
        $this->freezeTime();
        $order = $this->order();
        $order->update(['wo_number' => 'WO-'.now()->format('ym').'-0008']);
        $order->delete();

        $this->assertSame('WO-'.now()->format('ym').'-0009', ServiceOrder::generateWoNumber());
    }

    public function test_only_admin_can_archive_a_new_order_and_reason_is_required(): void
    {
        $order = $this->order();
        $sa = User::factory()->create(['role' => 'sa']);
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('admin.workOrder.destroy', $order);
        $this->actingAs($sa)->delete($url, ['reason' => 'Data duplikat'])->assertForbidden();
        $this->delete('/sa/wo/'.$order->id, ['reason' => 'Data duplikat'])->assertStatus(405);
        $this->actingAs($admin)->get(route('admin.workOrder', $order))->assertOk()->assertSee('Hapus WO')->assertSee('Batalkan WO');
        $this->delete($url, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->delete($url, ['reason' => 'Data duplikat'])->assertRedirect(route('admin.index'));
        $this->assertSoftDeleted('service_orders', ['id' => $order->id, 'administration_reason' => 'Data duplikat', 'administration_user_id' => $admin->id]);
        $this->get(route('admin.workOrder', $order))->assertNotFound();
        $this->get(route('admin.workOrder.archive'))->assertOk()->assertSee($order->wo_number);
        $this->post(route('admin.workOrder.restore', $order->id))->assertRedirect();
        $this->assertNull($order->fresh()->deleted_at);
    }

    public function test_cancellation_retains_history_and_closes_timer(): void
    {
        $order = $this->order('working');
        $order->workLogs()->create(['started_at' => now()->subMinutes(3)]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->delete(route('admin.workOrder.destroy', $order), ['reason' => 'Tidak jadi servis'])->assertSessionHasErrors('reason');
        $this->post(route('admin.workOrder.cancel', $order), ['reason' => 'Tidak jadi servis'])->assertRedirect();
        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertNotNull($order->workLogs()->first()->stopped_at);
        $this->assertSame('Tidak jadi servis', $order->administration_reason);
        $this->post(route('admin.workOrder.cancel', $order), ['reason' => 'Tidak jadi servis'])->assertSessionHasErrors('reason');
    }

    public function test_unstarted_claim_is_released_with_a_snapshot_and_started_claim_remains(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach ([false, true] as $started) {
            $order = $this->order($started ? 'working' : 'approved');
            $type = MotorType::first();
            $claim = $order->freeServiceClaim()->create(['vehicle_id' => $order->vehicle_id, 'motor_type_id' => $type->id, 'center_order_id' => $order->id, 'purchase_date' => now()->subMonth(), 'claim_number' => 1, 'service_price' => 50000, 'oil_price' => 40000, 'oil_selected' => true, 'odometer' => 1000]);
            if ($started) {
                $order->workLogs()->create(['started_at' => now()->subMinute()]);
            }
            $this->actingAs($admin)->post(route('admin.workOrder.cancel', $order), ['reason' => 'Pelanggan batal'])->assertRedirect();
            if ($started) {
                $this->assertDatabaseHas('free_service_claims', ['id' => $claim->id]);
                $this->assertNull($order->refresh()->released_claim_snapshot);
            } else {
                $this->assertDatabaseMissing('free_service_claims', ['id' => $claim->id]);
                $this->assertSame($claim->id, json_decode($order->refresh()->released_claim_snapshot, true)['id']);
            }
        }
    }

    public function test_invoice_prevents_cancellation(): void
    {
        $order = $this->order('invoiced');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.workOrder.cancel', $order), ['reason' => 'Salah input invoice'])->assertSessionHasErrors('reason');
        $this->assertSame('invoiced', $order->refresh()->status);
    }
}
