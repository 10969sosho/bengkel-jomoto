<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice Bengkel {{ $invoice->invoice_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { margin:0; background:#f1f3f5; font-family:Arial,DejaVu Sans,sans-serif; color:#111; }
        .sheet { width:100%; max-width:1100px; margin:16px auto; background:white; font-size:11px; }
        .sheet table { width:100%; border-collapse:collapse; table-layout:fixed; }
        .sheet td,.sheet th { border:1px solid #333; padding:4px 5px; vertical-align:top; overflow-wrap:break-word; }
        .sheet th,.band { background:#e8e8e8; font-weight:bold; }
        .sheet .layout > tbody > tr > td { width:50%; padding:0; border:0; vertical-align:top; }
        .sheet .title { text-align:center; font-size:23px; font-weight:normal; letter-spacing:.05em; padding:9px; border:1px solid #333; }
        .sheet .band { text-align:center; padding:5px; border:1px solid #333; }
        .sheet .logo { display:block; width:100%; max-height:95px; object-fit:contain; }
        .sheet .label { width:37%; font-weight:bold; background:#f3f3f3; }
        .sheet .money { width:28%; text-align:right; white-space:nowrap; }
        .sheet .detail { min-height:70px; }
        .sheet .notes { min-height:75px; white-space:pre-line; }
        .sheet .sign { height:85px; text-align:center; vertical-align:bottom; color:#666; }
        .sheet .signhead { text-align:center; }
        .sheet .status { padding:6px; border:1px solid #333; font-weight:bold; }
        .sheet .small { font-size:9px; }
        @media screen and (max-width:700px) { .sheet { margin:0; font-size:12px; } .sheet .layout > tbody > tr > td { display:block; width:100%; } .sheet .title { font-size:20px; } }
        @media print { body { background:white; } .no-print { display:none !important; } .sheet { max-width:none; margin:0; font-size:9px; } .sheet .title { font-size:18px; padding:5px; } .sheet td,.sheet th { padding:3px; } .sheet .logo { max-height:68px; } .sheet tr { page-break-inside:avoid; } }
        @if($pdf ?? false)
        @page { size:A4 portrait; margin:8mm; }
        body { background:white; } .sheet { margin:0; font-size:9px; } .sheet .title { font-size:18px; padding:5px; } .sheet td,.sheet th { padding:3px; } .sheet .logo { max-height:68px; } .sheet tr { page-break-inside:avoid; }
        @endif
    </style>
</head>
<body>
@if(!($pdf ?? false))
    @include('partials.print-toolbar')
@endif
@php
    $order = $invoice->serviceOrder;
    $vehicle = $order->vehicle;
    $inspection = $order->inspection;
    $groups = ['service' => 'Pekerjaan Jasa', 'sparepart' => 'Sparepart / Item', 'sub_material' => 'Sub Order & Sub Material'];
    $totalAfterDiscount = $invoice->grand_total - $invoice->tax_amount;
    $logo = ($pdf ?? false) && is_file(public_path('images/kop-jomoto.jpg')) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents(public_path('images/kop-jomoto.jpg'))) : asset('images/kop-jomoto.jpg');
@endphp
<main class="sheet">
    <h1 class="title">INVOICE BENGKEL</h1>
    <table class="layout"><tbody><tr><td>
        <table><tbody>
            <tr><td colspan="2"><img class="logo" src="{{ $logo }}" alt="Jomoto Center"></td></tr>
            <tr><td class="label">Nama Service Advisor</td><td>{{ $inspection?->sa_name ?: $order->sa?->name ?: '—' }}</td></tr>
            <tr><td class="label">Nama Mekanik</td><td>{{ $order->technician?->name ?: '—' }}</td></tr>
            <tr><td class="label">Nama Manager</td><td>{{ $inspection?->manager_name ?: '—' }}</td></tr>
        </tbody></table>
        <div class="band">DATA KENDARAAN</div>
        <table><tbody>
            @foreach(['Merek' => $vehicle?->brand, 'Tipe / Model' => $vehicle?->model, 'Nomor Rangka' => $vehicle?->chassis_number, 'Nomor Mesin' => $vehicle?->engine_number ?: $vehicle?->serial_number, 'Tahun Rakitan' => $vehicle?->year, 'Transmisi' => $vehicle?->transmission, 'Jenis Mesin' => $vehicle?->fuelLabel()] as $label => $value)
                <tr><td class="label">{{ $label }}</td><td>{{ $value ?: '—' }}</td></tr>
            @endforeach
        </tbody></table>
        <div class="band">KATEGORI PEKERJAAN YANG DILAKUKAN</div>
        <table><thead><tr><th>Kategori</th><th>Pekerjaan</th><th>Tindakan</th></tr></thead><tbody>
            @forelse($order->items as $item)
                <tr><td>{{ $item->categoryLabel() }}</td><td>{{ $item->item_name }}</td><td>{{ $item->actionLabel() }}</td></tr>
            @empty
                <tr><td colspan="3">Belum ada pekerjaan tercatat.</td></tr>
            @endforelse
        </tbody></table>
        <div class="band">HAL-HAL YANG HARUS DIPERHATIKAN</div>
        <div class="notes" style="border:1px solid #333;padding:5px">{{ collect([$order->customer_complaint, $order->sa_diagnosis, $inspection?->findings, $inspection?->recommendations, $order->final_check_notes])->filter()->unique()->join("\n") ?: '—' }}</div>
    </td><td>
        <div class="band">PIHAK PELANGGAN</div>
        <table><tbody>
            <tr><td class="label">Nama</td><td>{{ $order->customer?->name ?: '—' }}</td></tr>
            <tr><td class="label">Alamat</td><td>{{ $order->customer?->address ?: $order->offsite_address ?: '—' }}</td></tr>
            <tr><td class="label">Nomor Kontak</td><td>{{ $order->customer?->phone ?: $order->customer?->whatsapp ?: '—' }}</td></tr>
            <tr><td class="label">Tanggal</td><td>{{ $invoice->created_at->format('d/m/Y') }}</td></tr>
        </tbody></table>
        <div class="status">{{ $invoice->grand_total == 0 ? 'Tanpa tagihan' : ($invoice->isPaid() ? 'LUNAS' : 'BELUM DIBAYAR') }}@if($invoice->isPaid() && $invoice->payment_method) · {{ strtoupper($invoice->payment_method) }}@endif</div>
        <table><tbody>
            <tr><td class="label">Nomor Invoice</td><td><b>{{ $invoice->invoice_number }}</b></td></tr>
            <tr><td class="label">Nomor WO</td><td>{{ $order->wo_number }}</td></tr>
            <tr><td class="label">Nomor Polisi</td><td>{{ $vehicle?->plate_number ?: '—' }}</td></tr>
            <tr><td class="label">Odometer saat inspeksi</td><td>{{ $order->odometer !== null ? number_format($order->odometer).' KM' : '—' }}</td></tr>
        </tbody></table>
        <div class="band">PERINCIAN BIAYA</div>
        <table><tbody>
            @foreach($groups as $type => $label)
                <tr><td colspan="2" class="band">{{ strtoupper($label) }}</td></tr>
                @forelse($order->items->where('item_type', $type) as $item)
                    <tr><td>{{ $item->item_name }}<br><span class="small">{{ $item->quantity }} × Rp {{ number_format($item->unit_price) }}@if($item->is_free) · Gratis{{ $item->free_reason ? ' ('.$item->free_reason.')' : '' }}@elseif($item->discount > 0) · Diskon Rp {{ number_format($item->discount) }}@endif</span></td><td class="money">Rp {{ number_format($item->is_free ? 0 : $item->subtotal) }}</td></tr>
                @empty
                    <tr><td>—</td><td class="money">Rp 0</td></tr>
                @endforelse
                @if($type === 'service' && $order->visit_fee > 0)
                    <tr><td>Biaya kunjungan teknisi</td><td class="money">Rp {{ number_format($order->visit_fee) }}</td></tr>
                @endif
                <tr><td style="text-align:right"><b>Subtotal {{ $label }}</b></td><td class="money"><b>Rp {{ number_format(match($type) {'service' => $invoice->total_services, 'sparepart' => $invoice->total_spareparts, default => $invoice->total_submaterials}) }}</b></td></tr>
            @endforeach
            <tr><td>Diskon tambahan</td><td class="money">− Rp {{ number_format($invoice->discount_amount) }}</td></tr>
            <tr><td><b>TOTAL SETELAH DISKON</b></td><td class="money"><b>Rp {{ number_format($totalAfterDiscount) }}</b></td></tr>
            <tr><td>PPN 11%</td><td class="money">Rp {{ number_format($invoice->tax_amount) }}</td></tr>
            <tr><td><b>TOTAL SETELAH PAJAK</b></td><td class="money"><b>Rp {{ number_format($invoice->grand_total) }}</b></td></tr>
        </tbody></table>
        <div style="border:1px solid #333;padding:5px" class="small"><b>Terbilang:</b> {{ \App\Models\Invoice::terbilang((int) $invoice->grand_total) }} rupiah</div>
        @if($invoice->isPaid() && ($invoice->payment_reference || $invoice->bank_account))
            <div style="border:1px solid #333;padding:5px" class="small">{{ $invoice->bank_account }} {{ $invoice->payment_reference ? '· Ref '.$invoice->payment_reference : '' }}</div>
        @endif
    </td></tr></tbody></table>
    <table><thead><tr><th>PELANGGAN</th><th colspan="2">PIHAK BENGKEL</th></tr></thead><tbody>
        <tr><td class="sign">{{ $order->customer?->name ?: 'Pelanggan' }}</td><td class="sign">{{ $order->sa?->name ?: 'Service Advisor' }}</td><td class="sign">{{ $inspection?->manager_name ?: 'Manager' }}</td></tr>
    </tbody></table>
</main>
</body>
</html>
