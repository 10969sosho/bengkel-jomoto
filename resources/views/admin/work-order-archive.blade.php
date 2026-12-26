@extends('layouts.app')
@section('title', 'Arsip Work Order')
@section('page_title', 'Arsip Work Order')
@section('content')
<div class="mx-auto max-w-4xl space-y-4">
    <a href="{{ route('admin.index') }}" class="text-sm font-semibold">‹ Dashboard Admin</a>
    <h1 class="text-xl font-bold">Arsip WO yang dihapus</h1>
    @forelse($orders as $order)
        <article class="space-y-2 rounded-2xl border bg-white p-5 text-sm">
            <p class="font-bold">{{ $order->wo_number }} · {{ $order->customer?->name }} · {{ $order->vehicle?->plate_number }}</p>
            <p class="whitespace-pre-line">Alasan: {{ $order->administration_reason }}</p>
            <p class="text-xs text-slate-500">Dihapus {{ $order->administration_at }} · Admin #{{ $order->administration_user_id }}</p>
            <form method="POST" action="{{ route('admin.workOrder.restore', $order->id) }}" onsubmit="return confirm('Pulihkan WO ini?')">@csrf<button class="rounded-xl bg-slate-900 px-4 py-3 font-bold text-white">Pulihkan WO</button></form>
        </article>
    @empty
        <p class="rounded-2xl border bg-white p-5 text-sm">Belum ada WO yang dihapus.</p>
    @endforelse
    {{ $orders->links() }}
</div>
@endsection
