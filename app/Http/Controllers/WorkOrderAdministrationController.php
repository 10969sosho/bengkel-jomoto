<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkOrderAdministrationController extends Controller
{
    public function archive(): View
    {
        $orders = ServiceOrder::onlyTrashed()->with(['customer', 'vehicle'])->latest('deleted_at')->paginate(20);

        return view('admin.work-order-archive', compact('orders'));
    }

    public function restore(int $serviceOrder): RedirectResponse
    {
        DB::transaction(function () use ($serviceOrder): void {
            $order = ServiceOrder::onlyTrashed()->whereKey($serviceOrder)->lockForUpdate()->firstOrFail();
            $order->restore();
        });

        return redirect()->route('admin.workOrder', $serviceOrder)->with('success', 'WO berhasil dipulihkan.');
    }

    public function destroy(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        DB::transaction(function () use ($request, $serviceOrder, $data): void {
            $order = ServiceOrder::whereKey($serviceOrder->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'draft' || $order->inspection()->exists() || $order->workLogs()->exists()
                || $order->invoice()->exists() || $order->freeServiceClaim()->exists() || $order->promo_voucher_id
                || $order->serviceAdditions()->exists() || $order->items()->whereNotNull('global_key')->exists()) {
                throw ValidationException::withMessages(['reason' => 'WO tidak memenuhi syarat untuk dihapus. Gunakan pembatalan jika tersedia.']);
            }
            $order->forceFill(['administration_reason' => $data['reason'], 'administration_user_id' => $request->user()->id, 'administration_at' => now()])->save();
            $order->delete();
        });

        return redirect()->route('admin.index')->with('success', 'WO dihapus dan disimpan dalam arsip.');
    }

    public function cancel(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        DB::transaction(function () use ($request, $serviceOrder, $data): void {
            $order = ServiceOrder::whereKey($serviceOrder->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'cancelled') {
                throw ValidationException::withMessages(['reason' => 'WO sudah dibatalkan.']);
            }
            if ($order->status === 'invoiced' || $order->invoice()->exists()) {
                throw ValidationException::withMessages(['reason' => 'WO sudah memiliki invoice. Selesaikan penanganan invoice dan pembayaran terlebih dahulu.']);
            }
            if ($order->items()->whereNotNull('global_key')->exists() && DB::connection('jomoto_global')->table('global_product_sales')->where('channel', 'bengkel')->where('reference', 'WO-'.$order->id)->where('reversed', 0)->exists()) {
                throw ValidationException::withMessages(['reason' => 'WO memiliki pergerakan stok yang perlu diperiksa sebelum pembatalan.']);
            }
            $hasStarted = $order->workLogs()->exists() || in_array($order->status, ['working', 'completed', 'waiting_confirmation', 'confirmed'], true);
            $claim = $order->freeServiceClaim()->lockForUpdate()->first();
            $snapshot = null;
            if ($claim && ! $hasStarted) {
                $snapshot = json_encode($claim->getAttributes(), JSON_THROW_ON_ERROR);
                $claim->delete();
            }
            foreach ($order->workLogs()->whereNull('stopped_at')->lockForUpdate()->get() as $log) {
                $stoppedAt = now();
                $log->update(['stopped_at' => $stoppedAt, 'duration_seconds' => max(0, (int) $log->started_at->diffInSeconds($stoppedAt))]);
            }
            // Update directly: no stock is posted before invoicing, and the audit data shares this transaction.
            ServiceOrder::whereKey($order->id)->update(['status' => 'cancelled', 'administration_reason' => $data['reason'], 'administration_user_id' => $request->user()->id, 'administration_at' => now(), 'released_claim_snapshot' => $snapshot]);
        });

        return redirect()->route('admin.workOrder', $serviceOrder)->with('success', 'WO berhasil dibatalkan.');
    }
}
