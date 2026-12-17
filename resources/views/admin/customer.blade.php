@extends('layouts.app')
@section('title', 'Detail Customer')
@section('page_title', 'Detail Customer')
@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <a href="{{ route('admin.customers') }}">‹ List Customer Bengkel</a>
    <section class="space-y-3 rounded-2xl border bg-white p-5">
        <h2 class="text-xl font-bold">{{ $customer->name }}</h2>
        <p>{{ str_ends_with($customer->email, '@walkin.invalid') ? 'Pelanggan tanpa akun' : $customer->email }}</p>
        <form method="POST" action="{{ route('admin.customer.update', $customer) }}" class="grid gap-3 text-sm">
            @csrf
            @method('PATCH')
            @foreach(['phone' => 'Telepon', 'whatsapp' => 'WhatsApp (jika berbeda)', 'address' => 'Alamat'] as $key => $label)
                <label>{{ $label }}
                    <input name="{{ $key }}" value="{{ old($key, $customer->$key) }}" @required($key === 'phone') class="mt-1 block w-full rounded-xl border p-3">
                    @error($key)<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
            @endforeach
            <button class="rounded-xl bg-slate-900 p-3 font-bold text-white">Simpan kontak</button>
        </form>
        <h3 class="font-bold">Pengingat WhatsApp</h3>
        <div class="grid gap-2 sm:grid-cols-2">
            @forelse($links as $label => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener" class="rounded-xl bg-lime-200 p-3 text-center text-sm font-bold">{{ $label }}</a>
            @empty
                <p>Isi nomor telepon untuk mengirim pengingat.</p>
            @endforelse
        </div>
    </section>
    <h2 class="font-bold">Hak dan riwayat servis gratis</h2>
    @foreach($vehicles as $vehicle)
        <section class="rounded-2xl border bg-white p-4 text-sm">
            <h3 class="font-bold">{{ $vehicle->fullName() }} · {{ $vehicle->plate_number }}</h3>
            @foreach([1, 2, 3] as $number)
                @php($claim = $vehicle->freeServiceClaims->firstWhere('claim_number', $number))
                @php($legacy = $vehicle->serviceOrders->where('service_type', 'free_atpm')->where('status', '!=', 'cancelled')->firstWhere('coupon_milestone', [1 => 1000, 2 => 4000, 3 => 7000][$number]))
                <div class="mt-2 border-t pt-2">
                    <b>Servis Gratis {{ $number }}</b> · {{ ($claim || $legacy) ? (($claim?->serviceOrder?->actual_completion || $legacy?->actual_completion) ? 'Sudah digunakan' : 'Sedang diproses') : 'Belum digunakan' }}
                    @if($legacy && ! $claim)
                        <p>Riwayat klaim lama · {{ ($legacy->actual_completion ?? $legacy->created_at)->format('d/m/Y') }} · {{ number_format($legacy->odometer) }} km · <a class="underline" href="{{ route('admin.workOrder', $legacy) }}">Lihat WO</a></p>
                    @endif
                    @if($claim)
                        <p>{{ $claim->motorType?->name }} · {{ ($claim->serviceOrder?->actual_completion ?? $claim->created_at)->format('d/m/Y') }} · {{ number_format($claim->odometer) }} km</p>
                        <p>Harga acuan jasa Rp {{ number_format($claim->service_price) }} · oli Rp {{ number_format($claim->oil_price) }}</p>
                        <p>Biaya klaim Rp {{ number_format($claim->oil_selected && $number !== 1 ? $claim->oil_price : 0) }} · <a class="underline" href="{{ route('admin.workOrder', $claim->service_order_id) }}">Lihat WO</a></p>
                    @endif
                </div>
            @endforeach
        </section>
    @endforeach
    <h2 class="font-bold">Riwayat servis</h2>
    @foreach($orders as $order)
        <article class="rounded-2xl border bg-white p-4 text-sm">
            <time>{{ $order->created_at->format('d/m/Y') }}</time>
            <a href="{{ route('admin.workOrder', $order) }}" class="my-1 block font-bold underline">{{ $order->wo_number }} · {{ $order->vehicle?->plate_number }}</a>
            <p>{{ $order->serviceTypeLabel() }} · {{ $order->statusLabel() }}</p>
            <p>{{ $order->customer_complaint }}</p>
            @if($order->invoice)
                <a class="mt-2 block font-bold text-indigo-700" href="{{ route('admin.downloadInvoice', $order) }}">Unduh invoice · Rp {{ number_format($order->invoice->grand_total) }}</a>
            @endif
        </article>
    @endforeach
    {{ $orders->links() }}
</div>
@endsection
