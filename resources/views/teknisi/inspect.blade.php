@extends('layouts.app')

@section('title', 'Lembar Pemeriksaan')
@section('page_title', 'Lembar Pemeriksaan')
@section('page_icon', 'clipboard-check')

@section('content')
<a href="{{ route('teknisi.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 transition hover:text-slate-800">
    <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke tugas saya
</a>

<div class="mx-auto mt-4 max-w-3xl">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div class="min-w-0">
                <h1 class="text-lg font-bold text-slate-900">Lembar Pemeriksaan Sepeda Motor</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    <span class="font-mono font-bold text-slate-700">{{ $order->wo_number }}</span> ·
                    <b>{{ $order->vehicle?->fullName() }}</b> ({{ $order->vehicle?->plate_number }})
                </p>
            </div>
            <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $order->statusColor() }}">{{ $order->statusLabel() }}</span>
        </div>

        <div class="mt-4 rounded-2xl border border-slate-100 bg-slate-50 p-4 text-sm">
            <div class="flex items-center gap-2 font-semibold text-slate-700">
                <i data-lucide="message-square-quote" class="h-4 w-4 text-slate-400"></i> Keluhan Customer
            </div>
            <p class="mt-1.5 text-slate-600">{{ $order->customer_complaint }}</p>
            <div class="mt-2.5 flex flex-wrap gap-3 text-xs font-medium text-slate-400">
                <span class="rounded-lg bg-white px-2 py-1">Odo: {{ number_format($order->vehicle?->last_odometer ?? 0) }} KM</span>
                <span class="rounded-lg bg-white px-2 py-1">{{ $order->vehicle?->fuelLabel() }}</span>
                <span class="rounded-lg bg-white px-2 py-1">Tahun {{ $order->vehicle?->year }}</span>
            </div>
            @if($order->location_type === 'offsite')
                <div class="mt-3 rounded-xl bg-lime-100 p-3 text-lime-900">
                    <b>HOME SERVICE · {{ $order->offsite_address }}</b>
                    @if($order->location_notes)<div class="text-xs">Patokan: {{ $order->location_notes }}</div>@endif
                </div>
            @endif
        </div>

        @if($order->inspection)
            <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <div class="text-xs font-bold uppercase tracking-wide text-slate-400">Hasil Check-in Sales Adviser</div>
                    <span class="font-mono text-xs font-bold text-slate-700">No: {{ $order->inspection->inspection_number }}</span>
                </div>
                <div class="mt-2.5 grid grid-cols-2 gap-2 text-xs text-slate-600 sm:grid-cols-4">
                    <div><span class="text-slate-400">BBM:</span> <b>{{ $order->inspection->fuel_level ?? "—" }}</b></div>
                    <div><span class="text-slate-400">Manager:</span> <b>{{ $order->inspection->manager_name ?? "ARTI DEWI" }}</b></div>
                    <div><span class="text-slate-400">Tanggal:</span> <b>{{ optional($order->inspection->inspection_date)->format('d/m/Y') ?? "—" }}</b></div>
                    <div>
                        <span class="text-slate-400">Status:</span>
                        @if($order->inspection->mechanic_confirmed_at)
                            <b class="text-emerald-700">Terkonfirmasi</b>
                        @else
                            <b class="text-amber-700">Menunggu ACC</b>
                        @endif
                    </div>
                </div>

                @if(!empty($order->inspection->documents_checklist))
                    <div class="mt-3 border-t border-slate-100 pt-3">
                        <div class="mb-1.5 text-[11px] font-bold uppercase tracking-wide text-slate-400">Kelengkapan Dokumen &amp; Kunci (SA)</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($order->inspection->documents_checklist as $doc)
                                @php($isAda = ($doc['status'] ?? '') === 'ada')
                                <span class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold {{ $isAda ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $doc['label'] ?? '' }}: {{ $isAda ? 'Ada' : 'Tidak' }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(!empty($order->inspection->exterior_checklist))
                    <div class="mt-3 border-t border-slate-100 pt-3">
                        <div class="mb-2 text-[11px] font-bold uppercase tracking-wide text-slate-400">Kondisi Eksterior / Fisik Motor (SA)</div>
                        @php($groupedExterior = collect($order->inspection->exterior_checklist)->groupBy(fn ($item) => $item['section'] ?? 'LAINNYA'))
                        <div class="space-y-3">
                            @foreach($groupedExterior as $sectionName => $items)
                                <div>
                                    <div class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $sectionName }}</div>
                                    <div class="grid gap-1.5 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach($items as $ext)
                                            @php($isGood = ($ext['condition'] ?? 'G') === 'G')
                                            <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50 px-2.5 py-1.5 text-xs">
                                                <span class="text-slate-700">{{ $ext['label'] ?? '' }}</span>
                                                <span class="rounded px-1.5 py-0.5 font-bold {{ $isGood ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                                    {{ $isGood ? 'G' : 'R' }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @php($saPhotos = array_filter([
                    $order->inspection->odometer_photo ? ['label' => 'Odometer', 'path' => $order->inspection->odometer_photo] : null,
                    $order->inspection->fuel_photo ? ['label' => 'BBM', 'path' => $order->inspection->fuel_photo] : null,
                ]))
                @php($extPhotos = $order->inspection->exterior_photos ?? [])
                @if(!empty($saPhotos) || !empty($extPhotos))
                    <div class="mt-3 border-t border-slate-100 pt-3">
                        <div class="mb-1.5 text-[11px] font-bold uppercase tracking-wide text-slate-400">Foto Check-in SA</div>
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                            @foreach($saPhotos as $sp)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($sp['path']) }}" target="_blank" rel="noopener" class="group relative block">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($sp['path']) }}" alt="{{ $sp['label'] }}" class="h-20 w-full rounded-xl object-cover">
                                    <span class="absolute bottom-1 left-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white">{{ $sp['label'] }}</span>
                                </a>
                            @endforeach
                            @foreach($extPhotos as $ep)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ep) }}" target="_blank" rel="noopener" class="group relative block">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ep) }}" alt="Eksterior" class="h-20 w-full rounded-xl object-cover">
                                    <span class="absolute bottom-1 left-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white">Eksterior</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ route('teknisi.inspect.save', $order) }}" class="mt-5">
            @csrf

            <div class="mb-3 flex items-center gap-2">
                <span class="grid h-7 w-7 place-items-center rounded-lg bg-lime-300 text-black">
                    <i data-lucide="list-checks" class="h-4 w-4"></i>
                </span>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Checklist Pemeriksaan</h2>
            </div>

            <div class="grid gap-2 sm:grid-cols-2">
                @foreach($checklistItems as $key => $label)
                    @php($current = $order->inspection && is_array($order->inspection->checklist)
                        ? (collect($order->inspection->checklist)->firstWhere('key', $key)['status'] ?? null)
                        : null)
                    <div class="flex items-center justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white px-3.5 py-3 transition hover:border-slate-300 hover:bg-slate-50">
                        <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                        <select name="status[{{ $key }}]"
                                class="cursor-pointer rounded-lg border-slate-200 px-2 py-1.5 text-xs font-bold outline-none transition focus:ring-2 focus:ring-lime-200
                                {{ ($current ?? 'ok') === 'ok' ? 'bg-lime-50 text-lime-700' : ((($current ?? 'ok') === 'p' || ($current ?? 'ok') === 's') ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') }}">
                            <option value="ok" @selected(($current ?? 'ok') === 'ok')>OK</option>
                            <option value="p" @selected($current === 'p')>P · Perlu Perhatian</option>
                            <option value="s" @selected($current === 's')>S · Perlu Servis</option>
                            <option value="g" @selected($current === 'g')>G · Perlu Ganti</option>
                        </select>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 space-y-4">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Temuan Teknisi</label>
                    <textarea name="findings" rows="3"
                              class="w-full rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none transition focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200"
                              placeholder="Contoh: kampas rem depan tersisa 2 mm, roller CVT aus...">{{ old('findings', $order->inspection?->findings) }}</textarea>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Rekomendasi Perbaikan</label>
                    <textarea name="recommendations" rows="3"
                              class="w-full rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none transition focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200"
                              placeholder="Contoh: ganti kampas rem, bersihkan CVT, tambah gemuk...">{{ old('recommendations', $order->inspection?->recommendations) }}</textarea>
                </div>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                @foreach(['before' => 'Foto Sebelum Perbaikan', 'after' => 'Foto Sesudah Perbaikan'] as $phase => $label)
                    @php($photos = $order->inspection?->{$phase.'_photos'} ?? [])
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <label class="mb-2 block text-sm font-bold text-slate-700">{{ $label }}</label>
                        <input type="file" name="{{ $phase }}_photos[]" accept="image/jpeg,image/png,image/webp" multiple
                               class="w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-lime-100 file:px-3 file:py-2 file:font-bold file:text-lime-800">
                        <div class="mt-3 grid grid-cols-3 gap-2">
                            @foreach($photos as $photo)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" target="_blank" rel="noopener">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="{{ $label }}" class="h-20 w-full rounded-xl object-cover">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('teknisi.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</a>
                <button class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-lime-300 shadow-sm transition hover:bg-slate-700 active:scale-[.98]">
                    Simpan &amp; Konfirmasi Pemeriksaan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
