@extends('layouts.app')
@section('title', $order->wo_number)
@section('page_title', $order->wo_number)
@section('content')
<div class="mx-auto max-w-4xl space-y-4 text-sm">
    <a href="{{ route('admin.index') }}">‹ Daftar Work Order</a>
    @if($order->administration_at)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <p class="font-bold">WO dibatalkan</p>
            <p class="mt-1 whitespace-pre-line">Alasan: {{ $order->administration_reason }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $order->administration_at }} · Admin #{{ $order->administration_user_id }}</p>
            @if($order->released_claim_snapshot)<p class="mt-2">Hak klaim servis gratis dikembalikan.</p>@endif
        </section>
    @elseif($order->status !== 'cancelled')
        <section class="space-y-3 rounded-2xl border border-red-200 bg-white p-5">
            <h2 class="font-bold">Hapus atau batalkan WO</h2>
            @if($order->invoice || $order->status === 'invoiced')
                <p>WO sudah memiliki invoice. Penanganan invoice dan pembayaran perlu diselesaikan terlebih dahulu.</p>
            @else
                <form method="POST" class="space-y-3" onsubmit="return confirm('Lanjutkan tindakan untuk WO ini?')">
                    @csrf
                    <label class="block font-semibold" for="wo-reason">Alasan penghapusan atau pembatalan</label>
                    <textarea id="wo-reason" name="reason" required minlength="5" maxlength="1000" class="w-full rounded-xl border border-slate-300 p-3" rows="3">{{ old('reason') }}</textarea>
                    @error('reason')<p class="text-red-700">{{ $message }}</p>@enderror
                    <p class="text-xs text-slate-600">Pembatalan menyimpan riwayat WO. Klaim servis gratis dikembalikan jika pekerjaan belum dimulai.</p>
                    <div class="flex flex-wrap gap-3">
                        <button formaction="{{ route('admin.workOrder.cancel', $order) }}" class="rounded-xl border border-red-600 px-4 py-3 font-bold text-red-700">Batalkan WO</button>
                        @if($order->status === 'draft' && !$order->inspection && !$order->workLogs->count() && !$order->freeServiceClaim()->exists() && !$order->promo_voucher_id && !$order->serviceAdditions->count() && !$order->items->whereNotNull('global_key')->count())
                            <button formaction="{{ route('admin.workOrder.destroy', $order) }}" name="_method" value="DELETE" class="rounded-xl bg-red-700 px-4 py-3 font-bold text-white">Hapus WO</button>
                        @endif
                    </div>
                </form>
            @endif
        </section>
    @endif
    <section class="space-y-3 rounded-2xl border bg-white p-5">
        <h2 class="text-lg font-bold">{{ $order->wo_number }} · {{ $order->statusLabel() }}</h2>
        @if($order->status === 'invoiced')
            <a href="{{ route('admin.ratings') }}" class="block font-bold text-amber-700">Rating pelanggan · {{ $order->rating ? '★ '.$order->rating.'/5' : 'Belum dinilai' }} ›</a>
        @endif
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
            @if($order->invoice->isPaid() && $order->invoice->payment_method === 'qris')
                <p>QRIS · Ref {{ $order->invoice->payment_reference }} · Rp {{ number_format($order->invoice->grand_total, 0, ',', '.') }}</p>
                @if($order->invoice->settlement_verified_at)
                    <p>Dana masuk · {{ $order->invoice->settlement_reference }} · diverifikasi {{ $order->invoice->settlement_verified_at }}</p>
                @else
                    <form method="POST" action="{{ route('admin.settle', $order->invoice) }}" class="space-y-3">
                        @csrf
                        <strong>Menunggu settlement</strong>
                        <label class="block">Referensi laporan settlement atau mutasi OCBC
                            <input class="w-full rounded-xl border p-3" name="settlement_reference" required minlength="4" maxlength="100">
                        </label>
                        @error('settlement_reference') <p>{{ $message }}</p> @enderror
                        <label class="block"><input type="checkbox" required name="verified" value="1"> Saya sudah mencocokkan transaksi dan memastikan dana masuk ke rekening.</label>
                        <button class="rounded-xl bg-slate-900 p-3 font-bold text-white">Konfirmasi dana masuk</button>
                    </form>
                @endif
            @endif
            <a href="{{ route('admin.downloadInvoice', $order) }}" class="block rounded-xl bg-lime-300 p-3 text-center font-bold">Unduh invoice</a>
        @endif
    </section>
</div>
@endsection
