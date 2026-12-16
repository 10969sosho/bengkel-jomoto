@extends('layouts.app')
@section('title', 'List Customer Bengkel')
@section('page_title', 'List Customer Bengkel')
@section('content')
<div class="mx-auto max-w-4xl space-y-4">
    <form class="flex gap-2">
        <input name="q" value="{{ $search }}" aria-label="Cari pelanggan" placeholder="Nama atau nomor telepon" class="min-w-0 flex-1 rounded-xl border p-3">
        <button class="rounded-xl bg-lime-300 px-5 font-bold">Cari</button>
    </form>
    <div class="divide-y rounded-2xl border bg-white">
        @forelse($customers as $customer)
            <a href="{{ route('admin.customer', $customer) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-lime-50">
                <div><b>{{ $customer->name }}</b><p class="text-sm text-slate-500">{{ $customer->phone ?: $customer->whatsapp }}</p></div>
                <span class="shrink-0 text-sm">{{ $customer->customer_orders_count }} WO ›</span>
            </a>
        @empty
            <p class="p-5">Pelanggan tidak ditemukan.</p>
        @endforelse
    </div>
    {{ $customers->links() }}
</div>
@endsection
