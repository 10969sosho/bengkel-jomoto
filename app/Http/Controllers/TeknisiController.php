<?php

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Invoice;
use App\Models\ServiceAddition;
use App\Models\ServiceOrder;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeknisiController extends Controller
{
    public function index(): View
    {
        $orders = ServiceOrder::with(['customer', 'vehicle', 'items', 'workLogs', 'inspection', 'serviceAdditions'])
            ->where('technician_id', auth()->id())
            ->whereIn('status', ['draft', 'inspected', 'waiting_approval', 'approved', 'working'])
            ->orderByDesc('id')
            ->get()
            ->sortBy(fn (ServiceOrder $order) => array_search($order->status, ['working', 'approved', 'inspected', 'waiting_approval', 'draft']))
            ->values();

        return view('teknisi.dashboard', [
            'orders' => $orders,
            'pageTitle' => 'Tugas Saya',
            'pageSubtitle' => 'Antrian tugas aktif yang sedang atau belum selesai dikerjakan.',
        ]);
    }

    public function history(): View
    {
        $orders = ServiceOrder::with(['customer', 'vehicle', 'items', 'workLogs', 'inspection', 'serviceAdditions'])
            ->where('technician_id', auth()->id())
            ->whereIn('status', ['draft', 'inspected', 'waiting_approval', 'approved', 'working', 'completed'])
            ->orderByDesc('id')
            ->get();

        return view('teknisi.dashboard', [
            'orders' => $orders,
            'pageTitle' => 'Semua Tugas',
            'pageSubtitle' => 'Seluruh riwayat tugas yang pernah dan sedang dikerjakan.',
        ]);
    }

    public function inspect(ServiceOrder $serviceOrder): View
    {
        $this->guard($serviceOrder);

        $serviceOrder->load(['customer', 'vehicle', 'inspection']);

        return view('teknisi.inspect', [
            'order' => $serviceOrder,
            'checklistItems' => $serviceOrder->inspectionChecklist(),
        ]);
    }

    public function saveInspection(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $this->guard($serviceOrder);

        $data = $request->validate([
            'exterior' => ['nullable', 'array'],
            'exterior.*' => ['nullable', 'in:G,R'],
            'findings' => ['nullable', 'string', 'max:3000'],
            'recommendations' => ['nullable', 'string', 'max:3000'],
            'before_photos' => ['nullable', 'array', 'max:5'],
            'before_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'after_photos' => ['nullable', 'array', 'max:5'],
            'after_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $inspection = $serviceOrder->inspection;
        $existingExterior = $inspection?->exterior_checklist ?? [];
        $exteriorChecklist = [];
        foreach (Inspection::EXTERIOR_SECTIONS as $secName => $secItems) {
            foreach ($secItems as $itemKey => $itemLabel) {
                $defaultCond = $existingExterior[$itemKey]['condition'] ?? 'G';
                $cond = $data['exterior'][$itemKey] ?? $defaultCond;
                $exteriorChecklist[$itemKey] = [
                    'section' => $secName,
                    'label' => $itemLabel,
                    'condition' => $cond === 'R' ? 'R' : 'G',
                ];
            }
        }

        $beforePhotos = $inspection?->before_photos ?? [];
        $afterPhotos = $inspection?->after_photos ?? [];

        foreach ($data['before_photos'] ?? [] as $photo) {
            $beforePhotos[] = $photo->store('inspections', 'public');
        }
        foreach ($data['after_photos'] ?? [] as $photo) {
            $afterPhotos[] = $photo->store('inspections', 'public');
        }

        $serviceOrder->inspection()->updateOrCreate(
            ['service_order_id' => $serviceOrder->id],
            [
                'technician_id' => auth()->id(),
                'exterior_checklist' => $exteriorChecklist,
                'findings' => $data['findings'] ?? null,
                'recommendations' => $data['recommendations'] ?? null,
                'before_photos' => array_slice($beforePhotos, -10),
                'after_photos' => array_slice($afterPhotos, -10),
                'mechanic_confirmed_at' => $serviceOrder->inspection?->mechanic_confirmed_at ?? now(),
            ],
        );

        if ($serviceOrder->status === 'draft') {
            $serviceOrder->update(['status' => 'inspected']);
        }

        return redirect()->route('teknisi.index')
            ->with('success', "Lembar pemeriksaan {$serviceOrder->wo_number} tersimpan. Diteruskan ke Sales Adviser untuk estimasi.");
    }

    public function timer(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $this->guard($serviceOrder);

        $action = $request->input('action');
        $startedOrder = null;

        $response = DB::transaction(function () use ($request, $serviceOrder, $action, &$startedOrder): RedirectResponse {
            $order = ServiceOrder::lockForUpdate()->findOrFail($serviceOrder->id);
            $this->guard($order);

            if ($action === 'start') {
                $resuming = $order->status === 'working';
                if (! $resuming && ($order->status !== 'approved' || ! $order->inspection()->exists())) {
                    return back()->with('error', 'Timer hanya bisa dimulai setelah estimasi di-ACC customer dan pemeriksaan selesai.');
                }

                if (! $order->workLogs()->whereNull('stopped_at')->exists()) {
                    $order->workLogs()->create([
                        'technician_id' => auth()->id(),
                        'started_at' => now(),
                    ]);
                }

                if (! $resuming) {
                    $order->update([
                        'status' => 'working',
                        'work_start_time' => $order->work_start_time ?? now()->format('H:i:s'),
                    ]);
                    $startedOrder = $order;
                }

                return back()->with('success', $resuming ? 'Timer dilanjutkan kembali.' : 'Timer pengerjaan dimulai.');
            }

            if ($action === 'pause') {
                $openLog = $order->workLogs()->whereNull('stopped_at')->latest('id')->first();
                if ($order->status !== 'working' || ! $openLog) {
                    return back()->with('error', 'Timer sedang tidak berjalan, tidak ada yang bisa dijeda.');
                }

                $data = $request->validate([
                    'pause_reason' => ['required', 'string', 'min:5', 'max:500'],
                ]);

                $stoppedAt = now();
                $openLog->update([
                    'stopped_at' => $stoppedAt,
                    'duration_seconds' => $openLog->started_at->diffInSeconds($stoppedAt),
                    'pause_reason' => $data['pause_reason'],
                ]);

                return back()->with('success', 'Timer dijeda. Alasan jeda dicatat dalam riwayat pengerjaan.');
            }

            return back();
        });

        if ($startedOrder) {
            app(WhatsAppService::class)->notify(
                $startedOrder,
                'Teknisi ('.auth()->user()?->name.') telah mulai mengerjakan servis sepeda motor Anda.'
            );
        }

        return $response;
    }

    public function complete(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $this->guard($serviceOrder);

        if ($serviceOrder->status !== 'working') {
            return back()->with('error', 'Hanya WO berstatus sedang dikerjakan yang bisa diselesaikan.');
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'in:qris,cash'],
        ]);

        if (! empty($data['payment_method']) && $serviceOrder->location_type !== 'offsite') {
            return back()->with('error', 'Pembayaran langsung hanya tersedia untuk Home Service.');
        }

        DB::transaction(function () use ($data, $serviceOrder): void {
            $serviceOrder = ServiceOrder::lockForUpdate()->findOrFail($serviceOrder->id);
            $this->guard($serviceOrder);

            if ($serviceOrder->status !== 'working') {
                throw ValidationException::withMessages(['status' => 'WO ini sudah tidak dalam pengerjaan.']);
            }

            if ($serviceOrder->serviceAdditions()->whereIn('status', ServiceAddition::OPEN_STATUSES)->exists()) {
                throw ValidationException::withMessages(['status' => 'Tunggu keputusan SA dan selesaikan semua pekerjaan tambahan sebelum menutup pengerjaan WO.']);
            }

            if (! empty($data['payment_method']) && $serviceOrder->serviceAdditions()->where('status', 'completed')->exists()) {
                throw ValidationException::withMessages(['payment_method' => 'SA harus memeriksa dan menetapkan biaya akhir pekerjaan tambahan sebelum pembayaran.']);
            }

            $completedAt = now();
            foreach ($serviceOrder->workLogs()->whereNull('stopped_at')->get() as $openLog) {
                $openLog->update([
                    'stopped_at' => $completedAt,
                    'duration_seconds' => max(0, $openLog->started_at->diffInSeconds($completedAt)),
                    'notes' => $data['notes'] ?? $openLog->notes,
                ]);
            }

            $serviceOrder->update([
                'status' => 'completed',
                'actual_completion' => $completedAt,
            ]);

            if (! empty($data['odometer'])) {
                $serviceOrder->vehicle->update(['last_odometer' => $data['odometer']]);
            }

            if (! empty($data['payment_method'])) {
                $serviceOrder->loadMissing('items');
                $invoice = $serviceOrder->invoice ?? Invoice::createFromOrder($serviceOrder);
                if ($invoice->grand_total === 0) {
                    $invoice->closeFree();
                } elseif ($data['payment_method'] === 'cash') {
                    $invoice->markPaid('cash');
                }
                $serviceOrder->update(['status' => 'invoiced']);
            }
        });

        app(WhatsAppService::class)->notify(
            $serviceOrder->refresh(),
            'Pengerjaan sepeda motor Anda telah SELESAI oleh teknisi.'
        );

        if (! empty($data['payment_method']) && $serviceOrder->invoice()->where('grand_total', 0)->exists()) {
            return redirect()->route('teknisi.index')->with('success', 'Servis selesai. Invoice gratis ditutup tanpa pembayaran.');
        }
        if (($data['payment_method'] ?? null) === 'qris') {
            return redirect()->route('invoices.qris', $serviceOrder->invoice()->firstOrFail());
        }
        $message = ! empty($data['payment_method'])
            ? "{$serviceOrder->wo_number} selesai dan pembayaran {$data['payment_method']} tercatat."
            : "{$serviceOrder->wo_number} ditandai selesai. Menunggu pemeriksaan akhir SA dan konfirmasi customer.";

        return redirect()->route('teknisi.index')
            ->with('success', $message);
    }

    public function confirmInspection(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $this->guard($serviceOrder);

        $data = $request->validate([
            'mechanic_notes' => ['nullable', 'string', 'max:2000'],
            'findings' => ['nullable', 'string', 'max:3000'],
            'recommendations' => ['nullable', 'string', 'max:3000'],
        ]);

        $inspection = $serviceOrder->inspection;
        if (! $inspection) {
            $inspection = $serviceOrder->inspection()->create([
                'technician_id' => auth()->id(),
                'inspection_number' => Inspection::generateInspectionNumber(),
                'inspection_date' => now()->toDateString(),
            ]);
        }

        $inspection->update([
            'technician_id' => auth()->id(),
            'mechanic_confirmed_at' => now(),
            'mechanic_notes' => $data['mechanic_notes'] ?? $inspection->mechanic_notes,
            'findings' => $data['findings'] ?? $inspection->findings,
            'recommendations' => $data['recommendations'] ?? $inspection->recommendations,
        ]);

        return back()->with('success', "Pemeriksaan awal {$serviceOrder->wo_number} telah dikonfirmasi mekanik. Sales Adviser dapat melanjutkan pembuatan lembar estimasi biaya.");
    }

    private function guard(ServiceOrder $order): void
    {
        if ($order->technician_id !== auth()->id()) {
            abort(403, 'WO ini bukan tugas Anda.');
        }
    }
}
