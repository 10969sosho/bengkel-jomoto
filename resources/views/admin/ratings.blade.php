@extends('layouts.app')
@section('title', 'Evaluasi Servis')
@section('page_title', 'Evaluasi Servis')
@section('page_icon', 'star')
@section('content')
<div class="mx-auto max-w-4xl space-y-4">
    <a class="text-sm font-semibold" href="{{ route('admin.index') }}">‹ Dashboard Admin</a>
    <section class="rounded-2xl bg-slate-900 p-5 text-white">
        <h1 class="text-sm font-semibold">Rating pelanggan · Semua WO selesai</h1>
        <p class="my-2 text-3xl font-bold"><span class="text-amber-400">★</span> {{ $stats->rated ? number_format($stats->average_rating, 2, ',', '.') . ' / 5' : 'Belum ada rating' }}</p>
        <p class="text-sm">{{ $stats->rated }} dinilai · {{ $stats->total - $stats->rated }} belum dinilai</p>
    </section>
    <nav aria-label="Filter rating" class="flex flex-wrap gap-2">
        @foreach(['' => 'Semua', 1 => '1 ★', 2 => '2 ★', 3 => '3 ★', 4 => '4 ★', 5 => '5 ★', 'empty' => 'Belum dinilai'] as $key => $label)
            <a class="rounded-xl border px-3 py-3 text-sm font-bold {{ (string)$filter === (string)$key ? 'bg-lime-300 text-black' : 'bg-white text-slate-700' }}" href="{{ route('admin.ratings', $key ? ['rating' => $key] : []) }}">{{ $label }}</a>
        @endforeach
    </nav>
    @forelse($orders as $order)
        <a href="{{ route('admin.workOrder', $order) }}" class="block space-y-2 rounded-2xl border bg-white p-4 text-sm hover:border-slate-400">
            <div class="flex flex-wrap justify-between gap-2 font-bold">
                <span>{{ $order->wo_number }} ›</span>
                <span class="text-amber-700">{{ $order->rating ? str_repeat('★', $order->rating).' '.$order->rating.'/5' : 'Belum dinilai' }}</span>
            </div>
            <p>{{ $order->customer?->name }} · {{ $order->vehicle?->plate_number }} · {{ $order->vehicle?->fullName() }}</p>
            <p class="text-slate-600">Teknisi {{ $order->technician?->name ?? '—' }} · SA {{ $order->sa?->name ?? '—' }}</p>
            <p class="text-xs text-slate-500">{{ $order->rated_at ? 'Dinilai '.date('d/m/Y H:i', strtotime($order->rated_at)) : 'WO dibuat '.$order->created_at->format('d/m/Y') }}</p>
        </a>
    @empty
        <p class="rounded-xl bg-white p-5">Tidak ada WO untuk pilihan ini.</p>
    @endforelse
    {{ $orders->links() }}
</div>
@endsection
