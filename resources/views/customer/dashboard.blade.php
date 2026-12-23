@extends('layouts.app')

@section('title', 'Customer Portal')
@section('page_title', 'Portal Servis Saya')
@section('page_icon', 'bike')

@section('content')
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Halo, {{ explode(' ', $user->name)[0] }} 👋</h1>
        <p class="text-sm text-slate-500">Pantau progress servis motor Anda, riwayat perawatan, dan unduh kwitansi.</p>
    </div>
    <div class="grid w-full grid-cols-2 gap-2 sm:w-auto">
        <a href="{{ route('customer.vehicles') }}"
           class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-center text-sm sm:px-4 font-bold text-slate-600 shadow-sm transition hover:bg-slate-50 active:scale-[.98]">
            <i data-lucide="bike" class="h-4 w-4 shrink-0"></i> Daftar Kendaraan
        </a>
        <a href="{{ route('customer.booking.create') }}"
           class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-lime-300 px-2 py-2.5 text-center text-sm sm:px-4 font-bold text-black shadow-sm transition hover:bg-lime-400 active:scale-[.98]">
            <i data-lucide="calendar-plus" class="h-4 w-4 shrink-0"></i> Booking Servis Baru
        </a>
    </div>
</div>

{{-- Motor saya --}}
<section class="mb-6">
    <h2 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400">
        <i data-lucide="bike" class="h-4 w-4"></i> Motor Saya
    </h2>
    <div class="grid gap-3 sm:grid-cols-3">
        @forelse($vehicles as $vehicle)
            <div class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between gap-2">
                    <span class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-black tracking-wider text-lime-300">{{ $vehicle->plate_number }}</span>
                    <span class="rounded-full bg-{{ $vehicle->fuel_type === 'electric' ? 'lime' : 'sky' }}-50 px-2.5 py-1 text-[11px] font-bold text-{{ $vehicle->fuel_type === 'electric' ? 'lime-700' : 'sky-700' }}">
                        {{ $vehicle->fuelLabel() }}
                    </span>
                </div>
                <div class="mt-2.5 font-bold text-slate-900">{{ $vehicle->fullName() }}</div>
                <div class="mt-1 text-xs text-slate-500">Tahun {{ $vehicle->year }} · {{ number_format($vehicle->last_odometer) }} KM</div>
            </div>
        @empty
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-400 sm:col-span-3">
                Belum ada motor terdaftar.
            </div>
        @endforelse
    </div>
</section>

{{-- Progress servis aktif --}}
<section class="mb-6">
    <h2 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400">
        <i data-lucide="activity" class="h-4 w-4"></i> Servis Aktif
    </h2>

    @forelse($active as $order)
        @php($progress = $order->progressPercent())
        <div class="mb-3 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-300 hover:shadow-md">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-sm font-extrabold text-slate-900">{{ $order->wo_number }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $order->statusColor() }}">{{ $order->statusLabel() }}</span>
                    </div>
                    <div class="mt-1.5 text-sm text-slate-600">
                        <b>{{ $order->vehicle?->fullName() }}</b> ({{ $order->vehicle?->plate_number }}) ·
                        {{ $order->serviceTypeLabel() }}
                    </div>
                    @if($order->location_type === 'offsite')
                        <div class="mt-2 rounded-xl bg-lime-50 px-3 py-2 text-xs font-semibold text-lime-800">
                            HOME SERVICE · {{ $order->offsite_address }} · Biaya kunjungan Rp {{ number_format($order->visit_fee) }}
                        </div>
                    @endif
                    <p class="mt-1 max-w-2xl text-sm text-slate-500">“{{ $order->customer_complaint }}”</p>
                    @php
                        $timelineStages = [
                            ['label' => 'Booking Servis', 'done' => true, 'date' => $order->created_at],
                            ['label' => 'Pemeriksaan Awal', 'done' => in_array($order->status, ['inspected', 'waiting_approval', 'approved', 'working', 'completed', 'waiting_confirmation', 'confirmed', 'invoiced'], true), 'date' => $order->inspection?->created_at],
                            ['label' => 'Estimasi Disetujui', 'done' => in_array($order->status, ['approved', 'working', 'completed', 'waiting_confirmation', 'confirmed', 'invoiced'], true), 'date' => $order->estimate_approved_at],
                            ['label' => 'Pengerjaan Servis', 'done' => in_array($order->status, ['working', 'completed', 'waiting_confirmation', 'confirmed', 'invoiced'], true), 'date' => $order->actual_start],
                            ['label' => 'Pengerjaan Selesai', 'done' => in_array($order->status, ['completed', 'waiting_confirmation', 'confirmed', 'invoiced'], true), 'date' => $order->actual_completion],
                            ['label' => 'WO Selesai', 'done' => $order->status === 'invoiced', 'date' => $order->invoice?->created_at],
                        ];
                        $timelineComplete = collect($timelineStages)->where('done', true)->count();
                    @endphp
@php($progressStages = collect($timelineStages)->filter(fn ($stage) => $stage['done'])->count())
                    <div class="mt-5 rounded-2xl border border-slate-100 bg-slate-50/60 p-4 sm:p-5">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <p class="text-sm font-bold text-slate-900">Timeline Servis</p>
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-800">{{ $order->progressPercent() }}% selesai</span>
                        </div>
                        <div class="mb-5 h-1.5 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $order->progressPercent() }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progress work order">
                            <div class="h-full rounded-full bg-blue-800 transition-all" style="width: {{ $order->progressPercent() }}%"></div>
                        </div>
                        <ol class="ml-3 border-l-2 border-slate-200" aria-label="Tahapan work order">
                            @foreach($timelineStages as $index => $stage)
                                @php($activeStage = $stage['done'] && $index === $progressStages - 1)
                                <li class="relative grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 {{ $loop->last ? '' : 'pb-5' }}">
                                    <span class="absolute -left-[13px] top-0 grid h-6 w-6 place-items-center rounded-full ring-4 ring-slate-50 {{ $stage['done'] ? 'bg-blue-800 text-white' : 'bg-white text-slate-400 ring-1 ring-slate-200' }}" aria-label="{{ $stage['done'] ? 'Selesai' : 'Menunggu' }}">
                                        @if($stage['done'])
                                            <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                        @else
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        @endif
                                    </span>
                                    <div class="min-w-0 pl-5">
                                        <p class="text-sm font-semibold leading-6 {{ $activeStage ? 'text-blue-900' : ($stage['done'] ? 'text-slate-800' : 'text-slate-400') }}">{{ $stage['label'] }}</p>
                                    </div>
                                    @if($stage['date'])
                                        <time datetime="{{ $stage['date']->toIso8601String() }}" class="text-right text-[11px] leading-5 text-slate-500 sm:text-xs">{{ $stage['date']->format('d M Y') }}<span class="block">{{ $stage['date']->format('H:i') }}</span></time>
                                    @else
                                        <span class="text-right text-[11px] text-slate-400">Menunggu</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    @if($order->requestedServiceLabels($pricelistNames) !== [])
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach($order->requestedServiceLabels($pricelistNames) as $serviceLabel)
                                <span class="rounded-lg bg-sky-50 px-2 py-1 text-[11px] font-semibold text-sky-700">{{ $serviceLabel }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if($order->stnkUrl())
                        <a href="{{ $order->stnkUrl() }}" target="_blank" rel="noopener"
                           class="mt-2 inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 underline decoration-dotted transition hover:text-slate-800">
                            <i data-lucide="image" class="h-3.5 w-3.5"></i> Lihat Foto STNK
                        </a>
                    @endif
                </div>
                <div class="rounded-2xl bg-slate-50 px-4 py-3 text-right text-sm">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Teknisi</div>
                    <div class="mt-0.5 font-semibold text-slate-700">{{ $order->technician?->name ?? 'Belum ditugaskan' }}</div>
                    @if($order->estimated_completion)
                        <div class="mt-1 text-xs text-slate-400">Target: {{ $order->estimated_completion->format('d/m/Y H:i') }}</div>
                    @endif
                </div>
            </div>

            @if($order->acceptsServiceAdditions() || $order->serviceAdditions->isNotEmpty())
                <section class="mt-4 space-y-2 rounded-2xl border border-slate-200 p-4">
                    <h3 class="text-sm font-bold text-slate-900">Servis Tambahan</h3>
                    @foreach($order->serviceAdditions as $addition)
                        <div class="rounded-xl bg-slate-50 px-3 py-2 text-sm">
                            <p>{{ $addition->description }}</p>
                            <p class="text-xs font-semibold text-slate-600">{{ $addition->statusLabel() }}</p>
                        </div>
                    @endforeach
                    @if($order->acceptsServiceAdditions())
                        <details @if($errors->hasAny(['addition_services', 'addition_services.*']) && old('addition_order') == $order->id) open @endif>
                            <summary class="cursor-pointer py-2 text-sm font-bold text-slate-900">Tambah Servis ke WO Ini</summary>
                            <form method="POST" action="{{ route('customer.additions.store', $order) }}" class="grid gap-2">
                                @csrf
                                <input type="hidden" name="addition_order" value="{{ $order->id }}">
                                <fieldset class="grid gap-2">
                                    <legend class="mb-2 text-sm font-semibold">Pilih layanan tambahan</legend>
                                    @forelse($additionPricelists as $services)
                                        <details class="rounded-xl border border-slate-200 bg-slate-50 p-2.5"
                                                 @if(old('addition_order') == $order->id && $services->pluck('id')->intersect((array) old('addition_services'))->isNotEmpty()) open @endif>
                                            <summary class="cursor-pointer text-sm font-semibold">{{ $services->first()->categoryLabel() }}</summary>
                                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                                @foreach($services as $service)
                                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-2.5 text-sm">
                                                        <input type="checkbox" name="addition_services[]" value="{{ $service->id }}"
                                                               @checked(old('addition_order') == $order->id && in_array($service->id, (array) old('addition_services')))
                                                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-lime-500">
                                                        <span>
                                                            <span class="block font-semibold">{{ $service->service_name }}</span>
                                                            <span class="block text-xs text-slate-500">Estimasi acuan: Rp {{ number_format($service->price) }}</span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </details>
                                    @empty
                                        <p class="text-sm text-slate-600">Belum ada layanan yang tersedia.</p>
                                    @endforelse
                                </fieldset>
                                @if(old('addition_order') == $order->id && $errors->hasAny(['addition_services', 'addition_services.*']))
                                    <p role="alert" class="text-sm text-rose-700">{{ $errors->first('addition_services') ?: $errors->first('addition_services.*') }}</p>
                                @endif
                                <button @disabled($additionPricelists->isEmpty()) class="min-h-11 rounded-xl bg-lime-300 px-3 text-center text-sm font-bold text-slate-900 disabled:opacity-50">Kirim Permintaan ke SA</button>
                            </form>
                        </details>
                    @endif
                </section>
            @endif

            <div class="mt-4">
                @include('partials.service-flow', ['order' => $order])
            </div>

            <div class="mt-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                <div class="mb-2 flex justify-between text-xs font-bold text-slate-500">
                    <span>Progres Pengerjaan</span>
                    <span class="rounded-full bg-slate-900 px-2 py-0.5 text-lime-300">{{ $progress }}%</span>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-gradient-to-r from-lime-300 to-lime-500 transition-all duration-700"
                         style="width: {{ $progress }}%"></div>
                </div>
                <div class="mt-2.5 flex flex-wrap justify-between gap-x-2 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                    <span class="{{ $progress >= 10 ? 'text-lime-600' : '' }}">Terdaftar</span>
                    <span class="{{ $progress >= 35 ? 'text-lime-600' : '' }}">Estimasi</span>
                    <span class="{{ $progress >= 50 ? 'text-lime-600' : '' }}">Disetujui</span>
                    <span class="{{ $progress >= 70 ? 'text-lime-600' : '' }}">Dikerjakan</span>
                    <span class="{{ $progress >= 85 ? 'text-lime-600' : '' }}">Selesai</span>
                    <span class="{{ $progress >= 90 ? 'text-lime-600' : '' }}">Konfirmasi</span>
                    <span class="{{ $progress >= 100 ? 'text-lime-600' : '' }}">Invoice</span>
                </div>
            </div>

            @if($order->status === 'waiting_approval')
                <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-amber-400 text-amber-950">
                            <i data-lucide="file-check-2" class="h-4 w-4"></i>
                        </span>
                        <h4 class="font-bold text-amber-900">Persetujuan Estimasi · Tahap 1 dari 2</h4>
                        @if($order->estimate_number)
                            <span class="font-mono text-xs font-bold text-amber-800 bg-amber-200/80 px-2 py-0.5 rounded-lg">No: {{ $order->estimate_number }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-amber-700">Setujui rincian jenis pekerjaan, sparepart, dan estimasi biaya sebelum pengerjaan teknisi dimulai.</p>

                    <div class="mt-3 overflow-x-auto rounded-xl bg-white">
                        <table class="w-full text-sm">
                            <thead class="text-left text-[11px] font-bold uppercase tracking-wide text-slate-400">
                                <tr>
                                    <th class="px-3 py-2">Item</th>
                                    <th class="px-3 py-2 text-center">Qty</th>
                                    <th class="px-3 py-2 text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($order->items as $item)
                                    <tr>
                                        <td class="px-3 py-2">
                                            {{ $item->item_name }}
                                            <span class="text-xs text-slate-400">({{ $item->typeLabel() }})</span>
                                            @if($item->is_free)
                                                <div class="text-xs text-emerald-600">GRATIS — {{ $item->free_reason }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-center">{{ $item->quantity }}</td>
                                        <td class="px-3 py-2 text-right font-semibold">
                                            {{ $item->is_free ? 'Rp 0' : 'Rp '.number_format($item->subtotal) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-3 py-4 text-center text-xs text-slate-400">Estimasi masih disiapkan oleh SA.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        <a href="{{ route('customer.orders.estimate', $order) }}" target="_blank"
                           class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-center text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 active:scale-[.98]">
                            <i data-lucide="file-text" class="h-4 w-4 text-slate-500"></i> Lihat Detail Lembar Estimasi Biaya
                        </a>
                        <form method="POST" action="{{ route('customer.orders.approve', $order) }}">
                            @csrf
                            <button class="inline-flex h-full min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-amber-500 px-3 py-2.5 text-center text-sm font-bold text-white transition hover:bg-amber-600 active:scale-[.98]">
                                <i data-lucide="check-check" class="h-4 w-4"></i> Setujui Estimasi &amp; Biaya
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            @if($order->status === 'waiting_confirmation')
                <div class="mt-4 rounded-2xl border border-teal-200 bg-teal-50 p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-teal-500 text-white">
                            <i data-lucide="badge-check" class="h-4 w-4"></i>
                        </span>
                        <h4 class="font-bold text-teal-900">Persetujuan Hasil Pengerjaan · Tahap 2 dari 2</h4>
                    </div>
                    <p class="mt-1 text-xs text-teal-700">Pengerjaan sudah diperiksa SA. Konfirmasi bahwa hasil servis sudah sesuai sebelum invoice diterbitkan.</p>

                    @if($order->serviceAdditions->contains('status', 'finalized'))
                        <a href="{{ route('customer.orders.estimate', $order) }}" target="_blank" rel="noopener"
                           class="mt-3 flex min-h-11 items-center justify-center rounded-xl border border-teal-200 bg-white px-3 text-center text-sm font-bold text-teal-900">
                            Lihat Estimasi Akhir WO
                        </a>
                    @endif

                    @if($order->final_check_at)
                        <div class="mt-3 rounded-xl bg-white p-3 text-xs text-slate-600">
                            <div class="font-bold text-slate-800">Pemeriksaan Akhir SA · {{ $order->final_check_at->format('d/m/Y H:i') }}</div>
                            <p class="mt-1">{{ $order->final_check_notes }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('customer.orders.confirm', $order) }}" class="mt-3 space-y-2">
                        @csrf
                        <textarea name="confirmation_note" rows="2" required maxlength="500"
                                  placeholder="Contoh: hasil pengerjaan sudah sesuai dan disetujui."
                                  class="w-full rounded-xl border-teal-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-200">{{ old('confirmation_note') }}</textarea>
                        <button class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-teal-700 active:scale-[.98]">
                            <i data-lucide="check-check" class="h-4 w-4"></i> Konfirmasi Hasil Sesuai
                        </button>
                    </form>
                </div>
            @endif

            @if($order->status === 'confirmed')
                <div class="mt-4 rounded-2xl border border-cyan-200 bg-cyan-50 p-4 text-sm text-cyan-900">
                    Hasil pengerjaan sudah dikonfirmasi{{ $order->result_confirmed_at ? ' pada '.$order->result_confirmed_at->format('d/m/Y H:i') : '' }} — SA akan menerbitkan invoice.
                    @if($order->result_confirmation_notes)
                        <div class="mt-1 text-xs text-cyan-700">Catatan: {{ $order->result_confirmation_notes }}</div>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-400">
            <i data-lucide="party-popper" class="mx-auto mb-2 h-8 w-8 text-lime-300"></i>
            Tidak ada servis yang sedang berjalan. 🎉
        </div>
    @endforelse
</section>

{{-- Riwayat --}}
<section id="riwayat" class="scroll-mt-28">
    <h2 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400">
        <i data-lucide="history" class="h-4 w-4"></i> Riwayat Servis
    </h2>
    <div class="space-y-4">
        @forelse($history->groupBy(fn ($order) => ($order->actual_completion ?? $order->created_at)->toDateString()) as $date => $orders)
            <div>
                <time datetime="{{ $date }}" class="mb-1.5 block text-xs font-semibold text-slate-500">{{ ($orders->first()->actual_completion ?? $orders->first()->created_at)->translatedFormat('j M Y') }}</time>
                <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($orders as $order)
                        <article class="flex min-w-0 flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-slate-600">{{ $order->wo_number }}</span>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $order->statusColor() }}">{{ $order->statusLabel() }}</span>
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-900">{{ $order->vehicle?->fullName() }}</h3>
                                <p class="text-sm text-slate-500">{{ $order->vehicle?->plate_number }}</p>
                            </div>
                            @if($order->status === 'invoiced')
                                @once
                                    <style>
                                        .wo-stars label:has(input:checked), .wo-stars label:has(~ label input:checked) { color: #d97706 }
                                        .wo-stars label:has(input:focus-visible) { outline: 2px solid #334155 }
                                    </style>
                                @endonce
                                <form id="rating-{{ $order->id }}" method="POST" action="{{ route('customer.rating', $order) }}" class="scroll-mt-24 rounded-xl bg-slate-50 p-3 text-center">
                                    @csrf
                                    @method('PATCH')
                                    <fieldset>
                                        <legend class="mx-auto text-sm font-bold">{{ $order->rating ? 'Rating Anda · '.$order->rating.'/5' : 'Bagaimana servis kami?' }}</legend>
                                        <div class="wo-stars mx-auto flex max-w-xs justify-center">
                                            @for($star = 1; $star <= 5; $star++)
                                                <label class="flex h-12 min-w-0 flex-1 items-center justify-center text-3xl {{ $star <= $order->rating ? 'text-amber-600' : 'cursor-pointer text-slate-300' }}">
                                                    <input type="radio" class="sr-only" name="rating" value="{{ $star }}" aria-label="{{ $star }} bintang" @disabled($star <= $order->rating) @checked($order->rating == $star && $star === 5) required>
                                                    <span aria-hidden="true">★</span>
                                                </label>
                                            @endfor
                                        </div>
                                    </fieldset>
                                    @if($order->rating < 5)
                                        <p class="mb-2 text-xs text-slate-600">Setelah disimpan, rating hanya bisa dinaikkan.</p>
                                        <button class="w-full rounded-xl bg-slate-900 px-3 py-3 text-sm font-bold text-white">{{ $order->rating ? 'Naikkan rating' : 'Simpan rating' }}</button>
                                    @else
                                        <p class="text-xs font-semibold">Terima kasih atas 5 bintangnya!</p>
                                    @endif
                                </form>
                            @endif
                            @if($order->invoice)
                                <a href="{{ route('invoices.print', $order->invoice) }}"
                                   class="mt-auto inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-purple-200 bg-purple-50 px-3 py-2 text-center text-xs font-bold text-purple-700 hover:bg-purple-100">
                                    <i data-lucide="printer" class="h-3.5 w-3.5 shrink-0"></i>
                                    Cetak Kwitansi · {{ $order->invoice->isPaid() ? 'Lunas' : 'Belum Bayar' }}
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-500">Belum ada riwayat servis.</div>
        @endforelse
    </div>
</section>

@endsection
