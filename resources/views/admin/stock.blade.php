@extends('layouts.app')
@section('title', 'Stok Barang · Bengkel Jomoto')
@section('page_title', 'Stok Barang')
@section('page_icon', 'package')
@section('content')
<div class="space-y-4">
    <p class="text-sm text-slate-500">Stok aktif dari JOMOTO GLOBAL untuk Bengkel. Stok berkurang saat invoice terbit.</p>
    <form class="flex gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari barang, merek, SKU atau nomor part" class="min-w-0 flex-1 rounded-xl border-slate-200 text-sm">
        <button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white">Cari</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500"><tr><th class="p-4">Barang / SKU</th><th class="p-4">Merek</th><th class="p-4 text-right">Harga jual</th><th class="p-4 text-right">Stok</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($items as $item)
                <tr><td class="p-4"><strong>{{ $item['name'] }}</strong><div class="text-xs text-slate-500">{{ $item['sku'] }} · {{ ucfirst($item['kind']) }}</div></td>
                <td class="p-4">{{ $item['brand'] ?: '—' }}</td><td class="whitespace-nowrap p-4 text-right">Rp {{ number_format($item['price'],0,',','.') }}</td>
                <td class="whitespace-nowrap p-4 text-right font-bold">{{ $item['stock'] }} {{ $item['unit'] }}</td></tr>
            @empty
                <tr><td colspan="4" class="p-4">Barang tidak ditemukan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</div>
@endsection
