<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceAdditionController extends Controller
{
    public function store(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        abort_unless($serviceOrder->customer_id === $request->user()->id, 403);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:240'],
        ], [], ['description' => 'Pekerjaan tambahan']);

        return DB::transaction(function () use ($serviceOrder, $data): RedirectResponse {
            $order = ServiceOrder::lockForUpdate()->findOrFail($serviceOrder->id);

            if (! $order->acceptsServiceAdditions()) {
                return back()->with('error', 'Permintaan tambahan hanya bisa dikirim sebelum pemeriksaan akhir SA.');
            }

            $order->serviceAdditions()->firstOrCreate(['description' => $data['description'], 'status' => 'pending']);

            return back()->with('success', "Permintaan tambahan untuk {$order->wo_number} dikirim ke SA.");
        });
    }

    public function review(Request $request, ServiceOrder $serviceOrder, int $addition): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);

        return DB::transaction(function () use ($serviceOrder, $addition, $data): RedirectResponse {
            $order = ServiceOrder::lockForUpdate()->findOrFail($serviceOrder->id);
            $requestItem = $order->serviceAdditions()->findOrFail($addition);

            if (! $order->acceptsServiceAdditions() || $requestItem->status !== 'pending') {
                return back()->with('error', 'Permintaan tambahan ini sudah diproses atau WO telah ditutup.');
            }

            $requestItem->update(['status' => $data['decision']]);

            if ($data['decision'] === 'rejected') {
                return back()->with('success', 'Permintaan tambahan ditolak. Keputusan tampil di portal pelanggan.');
            }

            if ($order->status === 'completed') {
                $order->update(['status' => 'working', 'actual_completion' => null]);
            }

            return back()->with('success', 'Pekerjaan tambahan diteruskan ke teknisi pada WO ini.');
        });
    }

    public function complete(Request $request, ServiceOrder $serviceOrder, int $addition): RedirectResponse
    {
        return DB::transaction(function () use ($request, $serviceOrder, $addition): RedirectResponse {
            $order = ServiceOrder::lockForUpdate()->findOrFail($serviceOrder->id);
            abort_unless($order->technician_id === $request->user()->id, 403);

            $requestItem = $order->serviceAdditions()->findOrFail($addition);
            if ($order->status !== 'working' || $requestItem->status !== 'approved') {
                return back()->with('error', 'Mulai pengerjaan WO dan pastikan tambahan telah dikonfirmasi SA.');
            }

            $requestItem->update(['status' => 'completed']);

            return back()->with('success', 'Pekerjaan tambahan selesai dan siap diperiksa SA.');
        });
    }
}
