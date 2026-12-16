<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kwitansi {{ $invoice->invoice_number }} — Bengkel Jomoto</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .print-card { overflow-wrap: anywhere; }
        .receipt-totals > div { display: flex; justify-content: space-between; gap: .75rem; }
        .receipt-totals dd { text-align: right; }
        #paper-custom:not(.hidden) { display: flex; flex-wrap: wrap; }
        @media screen and (max-width: 639px) {
            .receipt-print-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%; text-align: center; }
            .receipt-print-actions > a { grid-column: 1 / -1; }
            .no-print select, .no-print input { font-size: 16px; }
        }
        @media print {
            .no-print { display: none !important; }
            body { min-height: 0 !important; background: #fff !important; padding: 0 !important; }
            .print-card { max-width: none !important; box-shadow: none !important; border: 0 !important; padding: 0 !important; }
            .receipt-items li, .receipt-totals, .receipt-payment, .receipt-signature { break-inside: avoid; }
            body.paper-narrow .receipt-info, body.paper-narrow .receipt-signature { grid-template-columns: minmax(0, 1fr); }
            body.paper-narrow .receipt-logo { height: auto; max-width: 100%; }
            body.paper-narrow .receipt-header, body.paper-narrow .receipt-items li { display: block; }
            body.paper-narrow .receipt-header-details { margin-top: .5rem; text-align: left; }
            body.paper-narrow .receipt-item-price { margin-top: .25rem; text-align: left; }
            body.paper-narrow .print-card { font-size: 11px; }
            body.paper-narrow .print-card :is(.text-sm, .text-base, .text-lg) { font-size: inherit; line-height: 1.4; }
            body.paper-narrow .receipt-totals > div { gap: .25rem; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 p-3 sm:p-8">

@if($pdf ?? false)
    <style>
        body { font: 11px DejaVu Sans, sans-serif; color: #172033; }
        .receipt-logo { width: 360px; }
        .receipt-header, .receipt-payment, .receipt-items li { border-bottom: 1px solid #ddd; padding: 6px 0; }
        .receipt-items li, .receipt-payment, .receipt-totals { page-break-inside: avoid; }
        .receipt-item-price, dd { text-align: right; font-weight: bold; }
        dd { margin-top: -15px; }
        .receipt-totals { margin-left: 42%; }
    </style>
@else
    @include('partials.print-toolbar')
@endif

<div class="print-card mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-8">

    {{-- Header --}}
    <div class="receipt-header flex flex-wrap items-center justify-between gap-3 border-b-2 border-slate-900 pb-4">
        <div>
            <img src="{{ ($pdf ?? false) && is_file(public_path('images/kop-jomoto.jpg')) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents(public_path('images/kop-jomoto.jpg'))) : asset('images/kop-jomoto.jpg') }}" alt="CV. JOWIMAR MANDIRI MAKMUR" class="receipt-logo h-auto max-h-16 max-w-full object-contain">
        </div>
        <div class="receipt-header-details text-left sm:text-right">
            <h1 class="text-xs font-bold uppercase tracking-widest text-slate-500">Kwitansi Servis</h1>
            <div class="text-lg font-black text-slate-900">{{ $invoice->invoice_number }}</div>
            <div class="mt-1 text-xs text-slate-500">Tanggal: {{ $invoice->created_at->format('d/m/Y') }}</div>
        </div>
    </div>

    {{-- Info WO & customer --}}
    @php($order = $invoice->serviceOrder)
    <div class="receipt-info mt-4 grid gap-2 sm:grid-cols-2 print:grid-cols-2">
        <div class="rounded-xl bg-slate-50 p-4 text-sm">
            <div class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">Diterima dari</div>
            <div class="font-bold text-slate-900">{{ $order->customer?->name }}</div>
            <div class="text-slate-600">{{ $order->customer?->email }}</div>
            <div class="text-slate-600">WA: {{ $order->customer?->whatsapp ?: $order->customer?->phone ?: '—' }}</div>
            <div class="mt-2 text-xs text-slate-400">No. WO: <b class="text-slate-600">{{ $order->wo_number }}</b></div>
        </div>
        <div class="rounded-xl bg-slate-50 p-4 text-sm">
            <div class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">Kendaraan</div>
            <div class="font-bold text-slate-900">{{ $order->vehicle?->fullName() }}</div>
            <div class="text-slate-600">Plat: {{ $order->vehicle?->plate_number }} · {{ $order->vehicle?->fuelLabel() }}</div>
            <div class="text-slate-600">Tahun {{ $order->vehicle?->year }} · Odo {{ number_format($order->vehicle?->last_odometer ?? 0) }} KM</div>
            <div class="mt-2 text-xs text-slate-400">Teknisi: <b class="text-slate-600">{{ $order->technician?->name ?? '—' }}</b></div>
        </div>
    </div>

    @if($order->customer_complaint)
        <div class="mt-4 rounded-xl border border-slate-100 p-4 text-sm">
            <div class="text-xs font-bold uppercase tracking-wide text-slate-400">Keluhan / Pekerjaan</div>
            <p class="mt-1 text-slate-700">{{ $order->customer_complaint }}</p>
            @if($order->sa_diagnosis)
                <p class="mt-1 text-slate-600"><b>Diagnosis:</b> {{ $order->sa_diagnosis }}</p>
            @endif
        </div>
    @endif

    <section class="mt-5" aria-labelledby="receipt-items-heading">
        <h2 id="receipt-items-heading" class="border-b border-slate-300 pb-2 text-sm font-bold text-slate-900">Rincian Biaya</h2>
        <ul class="receipt-items divide-y divide-slate-200 text-sm">
            @foreach($order->items as $item)
                <li class="grid gap-1 py-2.5 sm:grid-cols-[minmax(0,1fr)_auto] print:grid-cols-[minmax(0,1fr)_auto]">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $item->item_name }}</div>
                        <div class="text-xs text-slate-500">{{ $item->typeLabel() }} · {{ $item->categoryLabel() }} · {{ $item->actionLabel() }}</div>
                        @if($item->is_free)
                            <div class="text-xs font-semibold text-emerald-700">Gratis{{ $item->free_reason ? ' · '.$item->free_reason : '' }}</div>
                        @endif
                    </div>
                    <div class="receipt-item-price flex flex-wrap items-baseline justify-between gap-x-2 sm:block sm:text-right print:block print:text-right">
                        <span class="block text-xs text-slate-500">{{ $item->quantity }} × Rp {{ number_format($item->unit_price) }}</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($item->is_free ? 0 : $item->subtotal) }}</span>
                    </div>
                </li>
            @endforeach
            @if($order->visit_fee > 0)
                <li class="grid gap-1 py-2.5 sm:grid-cols-[minmax(0,1fr)_auto] print:grid-cols-[minmax(0,1fr)_auto]">
                    <div>
                        <div class="font-semibold text-slate-900">Biaya kunjungan teknisi</div>
                        <div class="text-xs text-slate-500">Home Service</div>
                    </div>
                    <div class="receipt-item-price font-bold text-slate-900 sm:text-right print:text-right">Rp {{ number_format($order->visit_fee) }}</div>
                </li>
            @endif
        </ul>
    </section>

    {{-- Total --}}
    <div class="mt-4 flex justify-end">
        <dl class="receipt-totals w-full space-y-2 rounded-xl bg-slate-50 p-3 text-sm sm:max-w-xs print:max-w-xs">
            <div><dt class="text-slate-500">Total Jasa</dt><dd class="font-semibold">Rp {{ number_format($invoice->total_services) }}</dd></div>
            <div><dt class="text-slate-500">Total Item</dt><dd class="font-semibold">Rp {{ number_format($invoice->total_spareparts) }}</dd></div>
            <div><dt class="text-slate-500">Total Sub-Material</dt><dd class="font-semibold">Rp {{ number_format($invoice->total_submaterials) }}</dd></div>
            @if($invoice->discount_amount > 0)
                <div class="text-emerald-700"><dt>Diskon</dt><dd class="font-semibold">- Rp {{ number_format($invoice->discount_amount) }}</dd></div>
            @endif
            <div><dt class="text-slate-500">Pajak PPN 11%</dt><dd class="font-semibold">Rp {{ number_format($invoice->tax_amount) }}</dd></div>
            <div class="border-t-2 border-slate-900 pt-2 text-base font-black text-slate-900">
                <dt>Total Tagihan</dt>
                <dd>Rp {{ number_format($invoice->grand_total) }}</dd>
            </div>
        </dl>
    </div>

    <div class="receipt-payment mt-4 rounded-xl border border-slate-200 p-3 text-sm">
        <div class="mb-1 inline-block rounded-md px-2 py-1 text-xs font-bold {{ $invoice->isPaid() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
            {{ $invoice->isPaid() ? 'Lunas' : 'Belum Dibayar' }}
        </div>
        <div class="text-slate-700">
            {{ $invoice->isPaid() ? strtoupper($invoice->payment_method).' · '.$invoice->paid_at?->format('d/m/Y H:i') : 'Pembayaran melalui SA via QRIS, tunai, atau transfer.' }}
        </div>
        @if($invoice->isPaid() && ($invoice->payment_reference || $invoice->bank_account))
            <div class="mt-1 text-xs text-slate-500">{{ $invoice->bank_account }}{{ $invoice->payment_reference ? ' · Ref '.$invoice->payment_reference : '' }}</div>
        @endif
    </div>

    {{-- Terbilang & tanda tangan --}}
    <div class="receipt-signature mt-5 grid gap-4 text-sm sm:grid-cols-2 print:grid-cols-2">
        <div>
            <div class="text-xs font-bold uppercase tracking-wide text-slate-400">Terbilang</div>
            <div class="mt-1 font-semibold italic text-slate-700">{{ \App\Models\Invoice::terbilang((int) $invoice->grand_total) }} rupiah</div>
            <div class="mt-4 text-xs text-slate-400">No. Faktur: <b class="text-slate-600">{{ $invoice->invoice_number }}</b></div>
        </div>
        <div class="text-center">
            <div class="text-xs font-bold uppercase tracking-wide text-slate-400">Hormat kami,</div>
            <div class="mt-4 inline-block border-t border-slate-400 pt-1 font-semibold text-slate-700">
                {{ $order->sa?->name ?? 'Sales Adviser' }}
                <div class="text-xs font-normal text-slate-400">Sales Adviser · Jomoto Center</div>
            </div>
        </div>
    </div>

    <div class="mt-5 border-t border-slate-100 pt-3 text-center text-[11px] text-slate-400">
        Kwitansi ini sah tanpa tanda tangan basah. Terima kasih telah mempercayakan servis motor Anda di Jomoto Center.
    </div>
</div>

</body>
</html>
