<?php

namespace App\Http\Controllers;

use App\Models\FreeServiceClaim;
use App\Models\MotorType;
use App\Models\PromoVoucher;
use App\Models\ServiceOrder;
use App\Models\ServicePricelist;
use App\Models\Vehicle;
use App\Services\FreeService;
use App\Services\WhatsAppService;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $vehicles = $user->vehicles()
            ->with(['serviceOrders' => fn ($query) => $query->whereNotNull('coupon_milestone')->where('status', '!=', 'cancelled')])
            ->orderBy('plate_number')->get();

        $orders = $user->customerOrders()
            ->with(['vehicle', 'technician', 'sa', 'invoice', 'items', 'inspection', 'workLogs', 'serviceAdditions'])
            ->orderByDesc('id')
            ->get();

        $active = $orders->whereIn('status', [
            'draft', 'inspected', 'waiting_approval', 'approved', 'working', 'completed', 'waiting_confirmation', 'confirmed',
        ]);
        $history = $orders->whereIn('status', ['invoiced', 'cancelled']);

        $pricelistNames = ServicePricelist::pluck('service_name', 'id')->all();

        $additionPricelists = $active->contains(fn (ServiceOrder $order) => $order->acceptsServiceAdditions())
            ? ServicePricelist::serviceCategories()->active()->orderBy('category')->orderBy('service_name')->get()->groupBy('category')
            : collect();

        return view('customer.dashboard', compact(
            'user', 'vehicles', 'active', 'history', 'pricelistNames', 'additionPricelists',
        ));
    }

    /** Halaman mandiri: daftar kendaraan customer + form pendaftaran kendaraan baru. */
    public function vehicles(): View
    {
        $vehicles = auth()->user()->vehicles()
            ->with(['serviceOrders' => fn ($query) => $query->whereNotNull('coupon_milestone')->where('status', '!=', 'cancelled')])
            ->orderBy('plate_number')->get();

        return view('customer.vehicles', compact('vehicles'));
    }

    /** Halaman mandiri: booking servis baru oleh customer. */
    public function createBooking(): View
    {
        $vehicles = auth()->user()->vehicles()
            ->with(['serviceOrders' => fn ($query) => $query->whereNotNull('coupon_milestone')->where('status', '!=', 'cancelled')])
            ->orderBy('plate_number')->get();

        $pricelists = ServicePricelist::serviceCategories()->active()->orderBy('category')->orderBy('service_name')->get();

        $purchases = [];
        foreach ($vehicles as $vehicle) {
            try {
                $purchase = app(FreeService::class)->purchase($vehicle);
                if ($purchase) {
                    $purchases[$vehicle->id] = [
                        'date' => $purchase['date']?->format('Y-m-d'),
                        'name' => $purchase['type']?->name,
                        'oil_price' => $purchase['type']?->oil_price,
                        'used' => app(FreeService::class)->usedNumbers($vehicle, $purchase['order_id']),
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $types = MotorType::orderBy('name')->get();

        return view('customer.booking.create', compact('vehicles', 'pricelists', 'purchases', 'types'));
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate_number')],
            'engine_number' => ['nullable', 'string', 'max:100'],
            'chassis_number' => ['nullable', 'string', 'max:100'],
            'engine_cc' => ['nullable', 'string', 'max:20'],
            'fuel_type' => ['required', 'in:electric,gasoline'],
            'last_odometer' => ['required', 'integer', 'min:0'],
        ]);

        $request->user()->vehicles()->create($data + ['year' => now()->year]);

        return back()->with('success', 'Kendaraan berhasil didaftarkan.');
    }

    public function updateChassis(Request $request, Vehicle $vehicle): RedirectResponse
    {
        abort_unless($vehicle->user_id === $request->user()->id, 403);
        $data = $request->validate(['chassis_number' => ['required', 'string', 'max:100']]);
        $vehicle->update(['chassis_number' => trim($data['chassis_number'])]);

        return back()->with('success', 'Nomor rangka kendaraan diperbarui.');
    }

    public function storeOrder(Request $request, WhatsAppService $whatsapp): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')->where('user_id', $request->user()->id)],
            'customer_complaint' => ['required', 'string', 'max:2000'],
            'odometer' => ['required', 'integer', 'min:0'],
            'booking_date' => ['nullable', 'date', 'after_or_equal:today'],
            'need_tax_invoice' => ['nullable', 'boolean'],
            'location_type' => ['required', 'in:onsite,offsite'],
            'offsite_address' => ['required_if:location_type,offsite', 'nullable', 'string', 'max:1000'],
            'location_notes' => ['nullable', 'string', 'max:255'],
            'promo_code' => ['nullable', 'string', 'max:32', 'alpha_dash:ascii'],
            'free_service' => ['sometimes', 'accepted', 'prohibits:promo_code,requested_services'],
            'local_type' => ['nullable', 'integer', 'exists:motor_types,id'],
            'local_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'claim_number' => ['required_with:free_service', 'integer', 'between:1,3'],
            'claim_oil' => ['nullable', 'boolean'],
            'requested_services' => ['required_without_all:promo_code,free_service', 'prohibits:promo_code', 'array', 'min:1'],
            'requested_services.*' => ['integer', 'distinct', Rule::exists('service_pricelists', 'id')->where('is_active', true)],
            'stnk_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $vehicle = $request->user()->vehicles()->findOrFail($data['vehicle_id']);
        try {
            $order = DB::transaction(function () use ($data, $request, $vehicle): ServiceOrder {
                $voucher = null;
                if (! empty($data['promo_code'])) {
                    $voucher = PromoVoucher::where('code', strtoupper($data['promo_code']))->lockForUpdate()->first();
                    if (! $voucher || $voucher->expires_on->isBefore(today()) || $voucher->serviceOrder()->exists()) {
                        throw ValidationException::withMessages(['promo_code' => 'Kode promo tidak tersedia, sudah digunakan, atau kedaluwarsa.']);
                    }
                    if ($data['location_type'] !== 'onsite') {
                        throw ValidationException::withMessages(['promo_code' => 'Voucher hanya berlaku untuk servis di bengkel.']);
                    }
                }

                $vehicle = Vehicle::lockForUpdate()->findOrFail($vehicle->id);
                $purchase = null;
                if (! empty($data['free_service'])) {
                    $claimNumber = (int) $data['claim_number'];
                    $freeService = app(FreeService::class);
                    $purchase = $freeService->purchase($vehicle);
                    $purchase['type'] ??= MotorType::find($data['local_type'] ?? null);
                    if (! $purchase['date'] && ! empty($data['local_date'])) {
                        $purchase['date'] = CarbonImmutable::parse($data['local_date']);
                    }
                    if (! $purchase['type'] || ! in_array($claimNumber, $freeService->options($vehicle, $data['odometer'], $purchase), true)) {
                        throw ValidationException::withMessages(['claim_number' => 'Klaim belum tersedia atau sudah digunakan. Periksa tipe motor, usia dan kilometer.']);
                    }
                }
                $offsite = $data['location_type'] === 'offsite';
                $vehicle->update(['last_odometer' => $data['odometer']]);

                $order = ServiceOrder::create([
                    'promo_voucher_id' => $voucher?->id,
                    'wo_number' => ServiceOrder::generateWoNumber(),
                    'customer_id' => $request->user()->id,
                    'vehicle_id' => $vehicle->id,
                    'customer_complaint' => $data['customer_complaint'],
                    'requested_services' => array_values($data['requested_services'] ?? []),
                    'stnk_photo' => $request->file('stnk_photo')->store('stnk', 'public'),
                    'odometer' => $data['odometer'],
                    'booking_date' => $data['booking_date'] ?? null,
                    'need_tax_invoice' => (bool) ($data['need_tax_invoice'] ?? false),
                    'service_type' => $purchase ? 'free_atpm' : ($offsite ? 'home_service' : 'regular'),
                    'coupon_milestone' => null,
                    'location_type' => $data['location_type'],
                    'offsite_address' => $offsite ? $data['offsite_address'] : null,
                    'location_notes' => $offsite ? ($data['location_notes'] ?? null) : null,
                    'visit_fee' => 0,
                    'status' => 'draft',
                ]);
                if ($purchase) {
                    $number = (int) $data['claim_number'];
                    $oilSelected = $number === 1 || ! empty($data['claim_oil']);
                    FreeServiceClaim::create([
                        'vehicle_id' => $vehicle->id, 'service_order_id' => $order->id,
                        'motor_type_id' => $purchase['type']->id, 'center_order_id' => $purchase['order_id'],
                        'purchase_date' => $purchase['date'], 'claim_number' => $number,
                        'service_price' => $purchase['type']->service_price, 'oil_price' => $purchase['type']->oil_price,
                        'oil_selected' => $oilSelected, 'odometer' => $data['odometer'],
                    ]);
                    $order->items()->create([
                        'item_type' => 'service', 'item_name' => 'Jasa Servis Gratis '.$number,
                        'quantity' => 1, 'unit_price' => $purchase['type']->service_price, 'subtotal' => 0,
                        'is_free' => true, 'free_reason' => 'Klaim servis gratis '.$number, 'category' => 'Klaim Servis Gratis',
                    ]);
                    if ($oilSelected) {
                        $order->items()->create([
                            'item_type' => 'sparepart', 'item_name' => 'Oli '.$purchase['type']->name,
                            'quantity' => 1, 'unit_price' => $purchase['type']->oil_price,
                            'subtotal' => $number === 1 ? 0 : $purchase['type']->oil_price,
                            'is_free' => $number === 1, 'free_reason' => $number === 1 ? 'Klaim servis gratis 1' : null,
                            'category' => 'Klaim Servis Gratis',
                        ]);
                    }
                }
                if ($voucher) {
                    foreach ($voucher->benefits() as $benefit) {
                        $order->items()->create($benefit + [
                            'category' => PromoVoucher::ITEM_CATEGORY, 'quantity' => 1,
                            'unit_price' => 0, 'subtotal' => 0, 'is_free' => true, 'free_reason' => $voucher->code,
                        ]);
                    }
                }

                return $order;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! empty($data['free_service']) && FreeServiceClaim::where('vehicle_id', $vehicle->id)->where('claim_number', $data['claim_number'])->exists()) {
                throw ValidationException::withMessages(['claim_number' => 'Klaim ini sudah digunakan atau sedang diproses.']);
            }
            throw $exception;
        }

        $whatsapp->notify($order, "Halo {$order->customer?->name}! Booking servis Anda sudah kami terima dan sedang diproses Sales Adviser.");

        return redirect()->route('customer.index')->with('success', "Booking {$order->wo_number} berhasil dikirim ke Sales Adviser.");
    }

    public function approveEstimate(Request $request, ServiceOrder $serviceOrder, WhatsAppService $whatsapp): RedirectResponse
    {
        $this->guard($request, $serviceOrder);

        if ($serviceOrder->status !== 'waiting_approval') {
            return back()->with('error', 'Hanya estimasi yang masih menunggu persetujuan yang bisa disetujui.');
        }

        $spkNumber = $serviceOrder->spk_number ?? ServiceOrder::generateSpkNumber();
        $serviceOrder->update([
            'status' => 'approved',
            'estimate_approved_at' => now(),
            'spk_number' => $spkNumber,
            'spk_issued_at' => $serviceOrder->spk_issued_at ?? now(),
        ]);

        $whatsapp->notify($serviceOrder, "Terima kasih, estimasi disetujui. Surat Perintah Kerja (SPK) No: {$spkNumber} telah diterbitkan dan teknisi segera mengerjakan kendaraan Anda.");

        return back()->with('success', "Estimasi {$serviceOrder->wo_number} disetujui. Surat Perintah Kerja (SPK) No: {$spkNumber} telah diterbitkan dan teknisi mulai mengerjakan.");
    }

    /** Halaman detail lembar estimasi biaya (preview resmi) untuk customer pemilik WO. */
    public function showEstimate(Request $request, ServiceOrder $serviceOrder): View
    {
        $this->guard($request, $serviceOrder);

        $serviceOrder->load(['customer', 'vehicle', 'technician', 'sa', 'items', 'inspection']);

        return view('sa.print-estimate', [
            'serviceOrder' => $serviceOrder,
            'requestedServices' => $serviceOrder->requestedServiceLabels(ServicePricelist::pluck('service_name', 'id')->all()),
        ]);
    }

    public function confirmResult(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $this->guard($request, $serviceOrder);

        if ($serviceOrder->status !== 'waiting_confirmation') {
            return back()->with('error', 'Hanya hasil pengerjaan yang sudah diperiksa SA yang bisa dikonfirmasi.');
        }

        $data = $request->validate([
            'confirmation_note' => ['required', 'string', 'max:500'],
        ]);

        $serviceOrder->update([
            'status' => 'confirmed',
            'result_confirmed_at' => now(),
            'result_confirmation_notes' => $data['confirmation_note'],
        ]);

        return back()->with('success', "Terima kasih. Konfirmasi hasil pengerjaan {$serviceOrder->wo_number} tercatat, SA akan menerbitkan invoice.");
    }

    private function guard(Request $request, ServiceOrder $serviceOrder): void
    {
        abort_unless($serviceOrder->customer_id === $request->user()?->id, 403);
    }
}
