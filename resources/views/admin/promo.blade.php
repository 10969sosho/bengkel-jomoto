@extends('layouts.app')

@section('title', 'Voucher Promo')
@section('page_title', 'Voucher Promo')
@section('page_icon', 'ticket')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
        <h2 class="text-lg font-bold text-slate-900">Terbitkan Voucher</h2>
        <p class="mt-1 text-sm text-slate-600">Satu kode untuk satu booking di bengkel, dengan pengecekan dan satu oli standar gratis.</p>
        <form method="POST" action="{{ route('admin.promo.store') }}" class="mt-4 grid gap-3 sm:grid-cols-3">
            @csrf
            <label class="text-sm font-semibold">Kode voucher
                <input name="code" required minlength="4" maxlength="32" value="{{ old('code') }}" placeholder="Contoh: JOMOTO-001" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-base uppercase">
            </label>
            <label class="text-sm font-semibold">Oli standar
                <input name="oil_name" required maxlength="120" value="{{ old('oil_name') }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-base">
            </label>
            <label class="text-sm font-semibold">Berlaku sampai
                <input type="date" name="expires_on" required min="{{ today()->toDateString() }}" value="{{ old('expires_on') }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-base">
            </label>
            <button class="min-h-11 rounded-xl bg-lime-300 px-4 text-sm font-bold text-slate-900 sm:col-span-3">Terbitkan Voucher</button>
        </form>
    </section>
    <section class="space-y-2">
        <h2 class="text-lg font-bold text-slate-900">Daftar Voucher</h2>
        @forelse($vouchers as $voucher)
            <article class="flex flex-wrap items-start justify-between gap-2 rounded-xl border border-slate-200 bg-white p-4">
                <div>
                    <p class="font-mono font-bold text-slate-900">{{ $voucher->code }}</p>
                    <p class="text-sm text-slate-600">Pengecekan dan {{ $voucher->oil_name }}</p>
                    <p class="text-xs text-slate-500">Sampai {{ $voucher->expires_on->translatedFormat('j M Y') }}</p>
                </div>
                <span class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-semibold">
                    {{ $voucher->serviceOrder ? 'Terpakai · '.$voucher->serviceOrder->wo_number : ($voucher->expires_on->isBefore(today()) ? 'Kedaluwarsa' : 'Tersedia') }}
                </span>
            </article>
        @empty
            <p class="text-sm text-slate-600">Belum ada voucher.</p>
        @endforelse
        {{ $vouchers->links() }}
    </section>
</div>
@endsection
