@extends('layouts.app')

@section('title', 'Daftar Kendaraan')
@section('page_title', 'Daftar Kendaraan Saya')
@section('page_icon', 'bike')

@section('content')
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Daftar Kendaraan</h1>
        <p class="text-sm text-slate-500">Motor yang terdaftar di akun Anda beserta odometer terakhir.</p>
    </div>
    <div class="grid w-full grid-cols-2 gap-2 sm:w-auto">
        <a href="{{ route('customer.booking.create') }}"
           class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-2 py-2 text-center text-sm font-bold text-slate-700 shadow-sm sm:px-4">
            <i data-lucide="calendar-plus" class="h-4 w-4 shrink-0"></i> Booking Servis
        </a>
        <button type="button" id="add-vehicle"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-lime-300 px-2 py-2 text-center text-sm font-bold text-black shadow-sm sm:px-4">
            <i data-lucide="plus" class="h-4 w-4 shrink-0"></i> Tambah Kendaraan
        </button>
    </div>
</div>

<section>
        <h2 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400">
            <i data-lucide="bike" class="h-4 w-4"></i> Motor Saya
        </h2>
        <div class="grid gap-3 sm:grid-cols-2">
            @forelse($vehicles as $vehicle)
                <div class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-black tracking-wider text-lime-300">{{ $vehicle->plate_number }}</span>
                        <span class="rounded-full bg-{{ $vehicle->fuel_type === 'electric' ? 'lime' : 'sky' }}-50 px-2.5 py-1 text-[11px] font-bold text-{{ $vehicle->fuel_type === 'electric' ? 'lime-700' : 'sky-700' }}">
                            {{ $vehicle->fuelLabel() }}
                        </span>
                    </div>
                    <div class="mt-2.5 font-bold text-slate-900">{{ $vehicle->fullName() }}</div>
                    <div class="mt-1 text-xs text-slate-500">
                        Tahun {{ $vehicle->year }} @if($vehicle->engine_cc)· {{ $vehicle->engine_cc }} CC @endif· {{ number_format($vehicle->last_odometer) }} KM
                    </div>
                    @if($vehicle->engine_number || $vehicle->chassis_number)
                        <div class="mt-2 space-y-0.5 text-[11px] text-slate-400">
                            @if($vehicle->engine_number)<div>No. Mesin: {{ $vehicle->engine_number }}</div>@endif
                            @if($vehicle->chassis_number)<div>No. Rangka: {{ $vehicle->chassis_number }}</div>@endif
                        </div>
                    @endif
                    <details class="mt-3 text-sm">
                        <summary class="cursor-pointer font-semibold">Ubah nomor rangka</summary>
                        <form method="POST" action="{{ route('customer.vehicles.chassis', $vehicle) }}" class="mt-2 flex gap-2">
                            @csrf @method('PATCH')
                            <input name="chassis_number" value="{{ $vehicle->chassis_number }}" aria-label="Nomor rangka" required maxlength="100" class="min-w-0 flex-1 rounded-xl border p-2">
                            <button class="rounded-xl bg-lime-300 px-3 font-bold">Simpan</button>
                        </form>
                        <p class="mt-1 text-xs text-slate-500">Samakan dengan nomor rangka pembelian Jomoto Center.</p>
                    </details>
                    <a href="{{ route('customer.booking.create', ['vehicle_id' => $vehicle->id]) }}"
                       class="mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-100 active:scale-[.98]">
                        <i data-lucide="calendar-plus" class="h-3.5 w-3.5"></i> Booking Servis Motor Ini
                    </a>
                </div>
            @empty
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-400 sm:col-span-2">
                    Belum ada motor terdaftar. Ketuk Tambah Kendaraan untuk mendaftarkan motor.
                </div>
            @endforelse
        </div>
</section>

<dialog id="vehicle-dialog" aria-labelledby="vehicle-dialog-title"
        class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl bg-white p-4 text-slate-700 shadow-xl backdrop:bg-slate-950/60 sm:p-5">
    <h2 id="vehicle-dialog-title" class="mb-3 text-lg font-bold text-slate-900">Tambah Kendaraan</h2>
    @if($errors->any())
        <ul class="mb-3 list-inside list-disc rounded-lg bg-rose-50 p-2 text-sm text-rose-800" role="alert">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    <form method="POST" action="{{ route('customer.vehicles.store') }}" class="grid grid-cols-2 gap-2.5">
        @csrf
        <input name="brand" aria-label="Merek" required placeholder="Merk" value="{{ old('brand') }}"
               class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
        <input name="model" aria-label="Model" required placeholder="Model" value="{{ old('model') }}"
               class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
        <input name="plate_number" aria-label="Plat nomor" required placeholder="Plat nomor" value="{{ old('plate_number') }}"
               class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
        <input name="engine_number" aria-label="Nomor mesin" placeholder="Nomor mesin" value="{{ old('engine_number') }}"
               class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
        <input name="chassis_number" aria-label="Nomor rangka" placeholder="Nomor rangka" value="{{ old('chassis_number') }}"
               class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
        <input name="engine_cc" aria-label="Kapasitas mesin (CC)" placeholder="Kapasitas (CC)" value="{{ old('engine_cc') }}"
               class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
        <select name="fuel_type" aria-label="Jenis bahan bakar" required class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
            <option value="gasoline" @selected(old('fuel_type') === 'gasoline')>Bensin</option>
            <option value="electric" @selected(old('fuel_type') === 'electric')>Listrik</option>
        </select>
        <input type="number" min="0" name="last_odometer" aria-label="KM awal" required placeholder="KM awal" value="{{ old('last_odometer') }}"
               class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
        <div class="col-span-2 grid grid-cols-2 gap-2">
            <button type="button" id="close-vehicle-form" class="min-h-11 rounded-xl border border-slate-200 px-2 text-center text-sm font-semibold">Batal</button>
            <button type="submit" class="min-h-11 rounded-xl bg-slate-900 px-2 text-center text-sm font-bold text-lime-300">Simpan Kendaraan</button>
        </div>
    </form>
</dialog>

<script>
    const vehicleDialog = document.getElementById('vehicle-dialog');
    document.getElementById('add-vehicle').addEventListener('click', () => vehicleDialog.showModal());
    document.getElementById('close-vehicle-form').addEventListener('click', () => vehicleDialog.close());

    if (@js($errors->any())) vehicleDialog.showModal();
</script>
@endsection
