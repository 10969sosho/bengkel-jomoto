@extends('layouts.app')
@section('title', 'Master Tipe Motor')
@section('page_title', 'Master Tipe Motor')
@section('content')
<div class="mx-auto max-w-4xl space-y-3">
    <p class="text-sm text-slate-600">Biaya acuan disimpan pada saat klaim dibuat.</p>
    @foreach($motorTypes as $type)
        <form method="POST" action="{{ route('admin.motorTypes.update', $type) }}" class="grid gap-3 rounded-xl border bg-white p-4 sm:grid-cols-[1fr_10rem_10rem_auto] sm:items-end">
            @csrf @method('PATCH')
            <strong>{{ $type->name }}</strong>
            <label class="text-sm">Jasa (Rp)<input type="number" name="service_price" min="0" max="100000000" value="{{ $type->service_price }}" required class="mt-1 w-full rounded-lg border p-2"></label>
            <label class="text-sm">Oli (Rp)<input type="number" name="oil_price" min="0" max="100000000" value="{{ $type->oil_price }}" required class="mt-1 w-full rounded-lg border p-2"></label>
            <button class="min-h-11 rounded-lg bg-lime-300 px-4 font-bold">Simpan</button>
        </form>
    @endforeach
</div>
@endsection
