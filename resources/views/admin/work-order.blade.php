@extends('layouts.app')
@section('title', $order->wo_number)
@section('page_title', $order->wo_number)
@section('content')
<div class="mx-auto max-w-4xl space-y-4 text-sm">
    <a href="{{ route('admin.index') }}">‹ Daftar Work Order</a>
    <section class="space-y-3 rounded-2xl border bg-white p-5">
        <h2 class="text-lg font-bold">{{ $order->wo_number }} · {{ $order->statusLabel() }}</h2>
        <a class="block font-semibold underline" href="{{ route('admin.customer', $order->customer_id) }}">{{ $order->customer?->name }} · {{ $order->customer?->phone }}</a>
        <p>{{ $order->vehicle?->fullName() }} · {{ $order->vehicle?->plate_number }} · {{ $order->odometer }} km</p>
        <p>{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->serviceTypeLabel() }} · {{ $order->offsite_address ?: 'Bengkel' }}</p>
        <p>SA {{ $order->sa?->name ?? '—' }} · Teknisi {{ $order->technician?->name ?? '—' }} · {{ gmdate('H:i:s', $order->elapsedSeconds()) }}</p>
        <p>Layanan yang diminta · {{ implode(', ', $order->requestedServiceLabels()) ?: $order->serviceTypeLabel() }}</p>
        @foreach(['Keluhan' => $order->customer_complaint, 'Diagnosis SA' => $order->sa_diagnosis, 'Temuan teknisi' => $order->inspection?->findings, 'Rekomendasi' => $order->inspection?->recommendations, 'Pemeriksaan akhir' => $order->final_check_notes] as $label => $value)
            <div><b>{{ $label }}</b><p class="whitespace-pre-line">{{ $value ?: '—' }}</p></div>
        @endforeach
        @foreach(['before_photos' => 'Sebelum perbaikan', 'after_photos' => 'Sesudah perbaikan'] as $field => $label)
            @if($order->inspection?->$field)
                <h3 class="font-semibold">{{ $label }}</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($order->inspection->$field as $file)
                        <a target="_blank" rel="noopener" href="{{ asset('storage/'.$file) }}"><img class="h-20 w-20 rounded-lg object-cover" src="{{ asset('storage/'.$file) }}" alt="{{ $label }}"></a>
                    @endforeach
                </div>
            @endif
        @endforeach
        @foreach($order->serviceAdditions as $addition)
            <p>Tambahan · {{ $addition->description }} · {{ $addition->statusLabel() }}</p>
        @endforeach
    </section>
    <section class="space-y-3 rounded-2xl border bg-white p-5">
        <h2 class="font-bold">Rincian pekerjaan dan biaya</h2>
        @forelse($order->items as $item)
            <div class="flex justify-between gap-3 border-t pt-2">
                <span>{{ $item->typeLabel() }} · {{ $item->item_name }} ({{ $item->actionLabel() }})<br>{{ $item->quantity }} × Rp {{ number_format($item->unit_price) }}</span>
                <b>{{ $item->is_free ? 'Gratis' : 'Rp '.number_format($item->subtotal) }}</b>
            </div>
        @empty
            <p>Belum ada rincian biaya.</p>
        @endforelse
        <p>Kunjungan Rp {{ number_format($order->visit_fee) }} · Diskon Rp {{ number_format($order->estimate_discount) }} · PPN Rp {{ number_format($order->estimate_tax) }}</p>
        @if($order->invoice)
            <p>{{ $order->invoice->invoice_number }} · {{ $order->invoice->isPaid() ? 'Lunas' : 'Belum dibayar' }} · Rp {{ number_format($order->invoice->grand_total) }}</p>
            <a href="{{ route('admin.downloadInvoice', $order) }}" class="block rounded-xl bg-lime-300 p-3 text-center font-bold">Unduh invoice</a>
        @endif
    </section>
</div>
@endsection
