@extends('layouts.app')

@section('title', 'Kelola '.$serviceOrder->wo_number)
@section('page_title', 'Kelola '.$serviceOrder->wo_number)
@section('page_icon', 'clipboard-pen-line')

@section('content')
<a href="{{ route('sa.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 transition hover:text-slate-800">
    <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke daftar WO
</a>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="font-mono text-xl font-extrabold text-slate-900">{{ $serviceOrder->wo_number }}</h1>
        <p class="mt-0.5 text-sm text-slate-500">
            {{ $serviceOrder->serviceTypeLabel() }} · {{ $serviceOrder->location_type === 'onsite' ? 'Di Bengkel' : 'Panggilan' }} ·
            Dibuat {{ $serviceOrder->created_at->format('d/m/Y H:i') }}
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if($serviceOrder->inspection)
            <a href="{{ route('sa.print.checkin', $serviceOrder) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 active:scale-[.98]">
                <i data-lucide="printer" class="h-4 w-4"></i> Cetak Check-in
            </a>
        @endif
        <a href="{{ route('sa.print.estimate', $serviceOrder) }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 active:scale-[.98]">
            <i data-lucide="printer" class="h-4 w-4"></i> Cetak Estimasi
        </a>
        @if($serviceOrder->spk_number)
            <a href="{{ route('sa.print.spk', $serviceOrder) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 active:scale-[.98]">
                <i data-lucide="printer" class="h-4 w-4"></i> Cetak SPK
            </a>
        @endif
        <span class="rounded-full px-3.5 py-1.5 text-sm font-semibold {{ $serviceOrder->statusColor() }}">{{ $serviceOrder->statusLabel() }}</span>
    </div>
</div>

<div class="mt-5">
    @include('partials.service-flow', ['order' => $serviceOrder])
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-3">
    {{-- Info ringkas --}}
    <div class="space-y-5 lg:col-span-1">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400">
                <i data-lucide="user-round" class="h-4 w-4"></i> Customer &amp; Motor
            </h2>
            <div class="text-sm">
                <div class="font-semibold text-slate-900">{{ $serviceOrder->customer?->name }}</div>
                <div class="text-slate-500">{{ $serviceOrder->customer?->email }}</div>
                <div class="mt-1 text-slate-500">WA: {{ $serviceOrder->customer?->whatsapp ?: $serviceOrder->customer?->phone ?: '—' }}</div>

                <div class="mt-4 rounded-2xl bg-slate-50 p-3.5">
                    <div class="font-semibold text-slate-800">{{ $serviceOrder->vehicle?->fullName() }}</div>
                    <div class="mt-1.5 grid grid-cols-2 gap-1.5 text-xs text-slate-500">
                        <span class="rounded-lg bg-white px-2 py-1">Plat: <b class="text-slate-700">{{ $serviceOrder->vehicle?->plate_number }}</b></span>
                        <span class="rounded-lg bg-white px-2 py-1">{{ $serviceOrder->vehicle?->fuelLabel() }}</span>
                        <span class="rounded-lg bg-white px-2 py-1">Tahun: {{ $serviceOrder->vehicle?->year }}</span>
                        <span class="rounded-lg bg-white px-2 py-1">Odo: {{ number_format($serviceOrder->vehicle?->last_odometer ?? 0) }} KM</span>
                    </div>
                </div>

                @if($serviceOrder->location_type === 'offsite')
                    <div class="mt-3 rounded-2xl border border-lime-200 bg-lime-50 p-3.5 text-sm">
                        <div class="font-bold text-lime-900">HOME SERVICE</div>
                        <div class="mt-1 text-lime-800">{{ $serviceOrder->offsite_address }}</div>
                        @if($serviceOrder->location_notes)<div class="mt-1 text-xs text-lime-700">Patokan: {{ $serviceOrder->location_notes }}</div>@endif
                        <div class="mt-1 text-xs font-semibold text-lime-700">Biaya kunjungan Rp {{ number_format($serviceOrder->visit_fee) }}</div>
                    </div>
                @endif

                <div class="mt-4">
                    <div class="text-xs font-bold uppercase tracking-wide text-slate-400">Keluhan</div>
                    <p class="mt-1 text-slate-700">{{ $serviceOrder->customer_complaint }}</p>
                </div>

                @if($serviceOrder->requestedServiceLabels($pricelistNames) !== [])
                    <div class="mt-3">
                        <div class="text-xs font-bold uppercase tracking-wide text-slate-400">Layanan Diminta Customer</div>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @foreach($serviceOrder->requestedServiceLabels($pricelistNames) as $serviceLabel)
                                <span class="rounded-lg bg-sky-50 px-2 py-1 text-[11px] font-semibold text-sky-700">{{ $serviceLabel }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($serviceOrder->stnkUrl())
                    <a href="{{ $serviceOrder->stnkUrl() }}" target="_blank" rel="noopener"
                       class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-100 active:scale-[.98]">
                        <i data-lucide="image" class="h-4 w-4"></i> Lihat Foto STNK
                    </a>
                @endif

                @if($serviceOrder->sa_diagnosis)
                    <div class="mt-3">
                        <div class="text-xs font-bold uppercase tracking-wide text-slate-400">Diagnosis SA</div>
                        <p class="mt-1 text-slate-700">{{ $serviceOrder->sa_diagnosis }}</p>
                    </div>
                @endif

                <a href="{{ $serviceOrder->waLink() }}" target="_blank" rel="noopener"
                   class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-600 active:scale-[.98]">
                    <i data-lucide="message-circle" class="h-4 w-4"></i> Kirim Reminder WhatsApp
                </a>
            </div>
        </div>

        {{-- Assign teknisi --}}
        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400">
                <i data-lucide="hard-hat" class="h-4 w-4"></i> Assign Teknisi
            </h2>
            <form method="POST" action="{{ route('sa.assign', $serviceOrder) }}" class="space-y-3">
                @csrf
                <select name="technician_id" required
                        class="w-full cursor-pointer rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none transition focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
                    <option value="">— Pilih teknisi —</option>
                    @foreach($technicians as $tech)
                        <option value="{{ $tech->id }}" @selected($serviceOrder->technician_id === $tech->id)>{{ $tech->name }}</option>
                    @endforeach
                </select>
                <input type="datetime-local" name="estimated_completion"
                       value="{{ optional($serviceOrder->estimated_completion)->format('Y-m-d\TH:i') }}"
                       placeholder="Target selesai"
                       class="w-full rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none transition focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
                <button class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700 active:scale-[.98]">
                    Simpan Assignment
                </button>
            </form>
            <div class="mt-3 text-sm text-slate-500">
                Teknisi aktif: <b class="text-slate-800">{{ $serviceOrder->technician?->name ?? 'Belum ada' }}</b>
                @if($serviceOrder->estimated_completion)
                    <br>Target selesai: <b>{{ $serviceOrder->estimated_completion->format('d/m/Y H:i') }}</b>
                @endif
            </div>
        </div>

        {{-- Inspeksi --}}
        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400">
                    <i data-lucide="clipboard-check" class="h-4 w-4"></i> Lembar Pemeriksaan
                </h2>
                @if($serviceOrder->inspection)
                    <a href="{{ route('sa.print.checkin', $serviceOrder) }}" target="_blank" class="font-mono text-xs font-bold text-slate-500 hover:text-slate-800">
                        {{ $serviceOrder->inspection->inspection_number }}
                    </a>
                @endif
            </div>

            @if($serviceOrder->inspection)
                <div class="mb-3">
                    @if($serviceOrder->inspection->mechanic_confirmed_at)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">
                            <i data-lucide="check-circle" class="h-3.5 w-3.5"></i> Dikonfirmasi Mekanik {{ $serviceOrder->inspection->mechanic_confirmed_at->format('d/m/Y H:i') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">
                            <i data-lucide="clock" class="h-3.5 w-3.5"></i> Menunggu Konfirmasi Mekanik
                        </span>
                    @endif
                </div>

                @if($serviceOrder->inspection->fuel_level)
                    <div class="mb-2 text-xs text-slate-500">
                        Bahan Bakar: <b>{{ $serviceOrder->inspection->fuel_level }}</b> · Odo Masuk: <b>{{ number_format($serviceOrder->odometer) }} KM</b>
                    </div>
                @endif

                @php($checklist = $serviceOrder->inspection->checklist ?? [])
                @if(!empty($checklist))
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($checklist as $item)
                            @php($color = $item['status'] === 'ok' ? 'bg-lime-50 text-lime-700' : (in_array($item['status'], ['p', 's', 'attention']) ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700'))
                            <span class="rounded-lg px-2 py-1 text-[11px] font-semibold {{ $color }}">{{ $item['label'] }}</span>
                        @endforeach
                    </div>
                @endif

                @if($serviceOrder->inspection->findings)
                    <p class="mt-3 text-sm text-slate-600"><b>Temuan:</b> {{ $serviceOrder->inspection->findings }}</p>
                @endif
                @if($serviceOrder->inspection->recommendations)
                    <p class="mt-1 text-sm text-slate-600"><b>Rekomendasi:</b> {{ $serviceOrder->inspection->recommendations }}</p>
                @endif
                @if($serviceOrder->inspection->mechanic_notes)
                    <p class="mt-1 text-sm text-slate-500"><b>Catatan Mekanik:</b> {{ $serviceOrder->inspection->mechanic_notes }}</p>
                @endif
            @else
                <p class="text-sm text-slate-400">Belum ada pemeriksaan awal.</p>
                <a href="{{ route('sa.checkin.create', ['booking_id' => $serviceOrder->id]) }}" class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-amber-600 hover:underline">
                    Isi Form Pemeriksaan Awal (Check-in) →
                </a>
            @endif
        </div>

        @if($serviceOrder->workLogs->isNotEmpty())
        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400">
                <i data-lucide="timer" class="h-4 w-4"></i> Riwayat Waktu Pengerjaan
            </h2>
            @foreach($serviceOrder->workLogs as $log)
                <div class="border-b border-slate-50 py-1.5 last:border-0">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">{{ $log->started_at->format('d/m/Y H:i') }}</span>
                        <span data-work-log="{{ $log->id }}" class="font-semibold {{ $serviceOrder->isWorkLogRunning($log) ? 'text-indigo-600' : 'text-slate-700' }}">
                            @if($serviceOrder->isWorkLogRunning($log)) ● Berjalan @else {{ gmdate('H:i:s', $serviceOrder->workLogSeconds($log)) }} @endif
                        </span>
                    </div>
                    @if($log->pause_reason)
                        <div class="mt-1 rounded-lg bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800">
                            Jeda: {{ $log->pause_reason }}
                        </div>
                    @endif
                </div>
            @endforeach
            <div class="mt-2 flex justify-between rounded-xl bg-slate-50 px-3 py-2 text-sm font-bold">
                <span class="text-slate-500">Total</span>
                <span class="font-mono text-slate-900" id="total-elapsed">{{ gmdate('H:i:s', $serviceOrder->elapsedSeconds()) }}</span>
            </div>
        </div>
        @endif
    </div>

    {{-- Kolom kanan: estimasi & invoice --}}
    <div class="space-y-5 lg:col-span-2">
        @if(in_array($serviceOrder->status, ['draft', 'inspected', 'waiting_approval', 'completed']))
            {{-- Lembar Estimasi Biaya --}}
            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="flex items-center gap-2 font-bold text-slate-900">
                            <span class="grid h-7 w-7 place-items-center rounded-lg bg-lime-300 text-black">
                                <i data-lucide="calculator" class="h-4 w-4"></i>
                            </span>
                            Lembar Estimasi Biaya
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">Tambahkan jasa, sub-material, atau item seperti oli dan sparepart.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="addRow('service')" class="rounded-xl bg-lime-50 px-3 py-2 text-xs font-bold text-lime-700 transition hover:bg-lime-100 active:scale-95">+ Jasa</button>
                        <button type="button" onclick="addRow('sub_material')" class="rounded-xl bg-amber-50 px-3 py-2 text-xs font-bold text-amber-700 transition hover:bg-amber-100 active:scale-95">+ Sub-Material</button>
                        <button type="button" onclick="addRow('sparepart')" class="rounded-xl bg-sky-50 px-3 py-2 text-xs font-bold text-sky-700 transition hover:bg-sky-100 active:scale-95">+ Item</button>
                    </div>
                </div>

                @if($serviceOrder->status === 'completed')
                    <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="max-w-xl">
                                <div class="font-bold text-emerald-900">Tahap 8 — Pemeriksaan Akhir: Sesuaikan Estimasi Biaya</div>
                                <p class="mt-0.5 text-xs text-emerald-700">
                                    Ubah rincian jasa, sub-material, item, atau diskon bila ada selisih hasil pemeriksaan.
                                    Subtotal, diskon, PPN, dan total dihitung ulang otomatis, lalu invoice diterbitkan dari estimasi terbaru.
                                </p>
                            </div>
                            <button type="button" id="toggle-estimate-editor" onclick="toggleEstimateEditor()"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700 active:scale-[.98]">
                                <i data-lucide="pencil" class="h-4 w-4"></i> Sesuaikan / Edit Estimasi Biaya
                            </button>
                        </div>
                    </div>
                @endif

                @if($serviceOrder->freeServiceClaim)
                    <div class="mb-4 rounded-xl bg-lime-50 p-3 text-sm">
                        <strong>Klaim Servis Gratis {{ $serviceOrder->freeServiceClaim->claim_number }}</strong>
                        @foreach($serviceOrder->items->where('category', 'Klaim Servis Gratis') as $claimItem)
                            <p>{{ $claimItem->item_name }} · Harga acuan Rp {{ number_format($claimItem->unit_price) }} · {{ $claimItem->is_free ? 'Gratis' : 'Rp '.number_format($claimItem->subtotal) }}</p>
                        @endforeach
                    </div>
                @endif
                @if($serviceOrder->promoVoucher)
                    <div class="my-3 rounded-xl bg-lime-50 p-3 text-sm text-lime-900">
                        <strong>Voucher {{ $serviceOrder->promoVoucher->code }}</strong>
                        <p>Pengecekan dan {{ $serviceOrder->promoVoucher->oil_name }} sudah masuk sebagai item gratis. Tambahkan selisih upgrade oli atau biaya perbaikan sebagai item terpisah.</p>
                    </div>
                @endif
                <div id="estimate-editor" @if($serviceOrder->status === 'completed') class="hidden" @endif>
                @if(! $serviceOrder->inspection)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-800">
                        Estimasi baru bisa dibuat setelah teknisi mengisi lembar pemeriksaan.
                    </div>
                @else
                {{-- Data Terhubung dari Pemeriksaan Awal --}}
                <div class="mb-4 rounded-2xl border border-slate-200/90 bg-slate-50/80 p-4 text-xs">
                    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                        <div class="flex items-center gap-2">
                            <span class="grid h-6 w-6 place-items-center rounded-lg bg-lime-300 text-slate-900 font-bold">
                                <i data-lucide="link-2" class="h-3.5 w-3.5"></i>
                            </span>
                            <span class="text-[11px] font-black uppercase tracking-wider text-slate-800">Data Terhubung dari Pemeriksaan Awal</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-slate-600">
                                Ref: {{ $serviceOrder->inspection?->inspection_number ?? '—' }}
                            </span>
                            @if($serviceOrder->estimate_number)
                                <span class="rounded-md bg-lime-100 px-2 py-0.5 font-mono text-[11px] font-bold text-lime-800">
                                    No: {{ $serviceOrder->estimate_number }}
                                </span>
                            @endif
                            <a href="{{ route('sa.print.estimate', $serviceOrder) }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-bold text-lime-300 transition hover:bg-slate-800">
                                <i data-lucide="printer" class="h-3 w-3"></i> Cetak Lembar Estimasi
                            </a>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Data Pelanggan</div>
                            <div class="font-bold text-slate-800">{{ $serviceOrder->customer?->name }}</div>
                            <div class="text-slate-500">{{ $serviceOrder->customer?->phone ?: ($serviceOrder->customer?->whatsapp ?: '—') }}</div>
                            <div class="truncate text-slate-500">{{ $serviceOrder->customer?->address ?: ($serviceOrder->offsite_address ?: '—') }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Petugas Bengkel</div>
                            <div>SA: <b class="text-slate-800">{{ $serviceOrder->inspection?->sa_name ?: ($serviceOrder->sa?->name ?? 'Sales Adviser') }}</b></div>
                            <div>Mekanik: <b class="text-sky-700">{{ $serviceOrder->technician?->name ?? '—' }}</b></div>
                            <div>Manager: <b class="text-slate-800">{{ $serviceOrder->inspection?->manager_name ?? 'ARTI DEWI' }}</b></div>
                        </div>
                        <div class="space-y-1 sm:col-span-2 lg:col-span-1">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Data Kendaraan &amp; Keluhan</div>
                            <div><b class="font-mono text-slate-900">{{ $serviceOrder->vehicle?->plate_number }}</b> · {{ $serviceOrder->vehicle?->brand }} {{ $serviceOrder->vehicle?->model }}</div>
                            <div class="text-slate-500">Odometer: <b class="text-slate-800">{{ number_format($serviceOrder->odometer ?: ($serviceOrder->vehicle?->last_odometer ?? 0)) }} KM</b></div>
                            <div class="text-[11px] text-slate-600"><b>Keluhan:</b> <span class="rounded bg-amber-100 px-1 py-0.2 font-bold text-amber-900">{{ $serviceOrder->complaint_category ?: 'Servis' }}</span> {{ Str::limit($serviceOrder->customer_complaint, 50) }}</div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('sa.estimate', $serviceOrder) }}" id="estimate-form">
                    @csrf
                    <div class="mb-4">
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">Diagnosis SA</label>
                        <textarea name="sa_diagnosis" rows="2"
                                  class="w-full rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none transition focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200"
                                  placeholder="Hasil analisa SA setelah melihat inspeksi teknisi...">{{ old('sa_diagnosis', $serviceOrder->sa_diagnosis) }}</textarea>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm" id="items-table">
                            <thead class="border-b border-slate-200 text-left text-[11px] font-bold uppercase tracking-wide text-slate-400">
                                <tr>
                                    <th class="pb-2 pr-2 text-center w-8">No</th>
                                    <th class="pb-2 pr-2">Jenis</th>
                                    <th class="pb-2 pr-2 w-40">Kategori</th>
                                    <th class="pb-2 pr-2 min-w-48">Nama Barang / Jasa</th>
                                    <th class="pb-2 pr-2 w-36">Layanan (P/S/G)</th>
                                    <th class="pb-2 pr-2 text-center w-16">Qty</th>
                                    <th class="pb-2 pr-2 text-right w-28">Harga Satuan</th>
                                    <th class="pb-2 pr-2 text-right w-24">Diskon</th>
                                    <th class="whitespace-nowrap pb-2 pr-2 text-center">Gratis</th>
                                    <th class="whitespace-nowrap pb-2 text-right w-28">Subtotal</th>
                                    <th class="w-8"></th>
                                </tr>
                            </thead>
                            <tbody id="items-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-2">
                            <div class="text-xs text-slate-400" id="empty-hint">Belum ada item — tambahkan minimal 1 jasa, sub-material, atau item.</div>
                            <div class="max-w-xs">
                                <label class="block text-xs font-semibold text-slate-600">Diskon Tambahan Global (Opsional)</label>
                                <div class="relative mt-1">
                                    <span class="absolute left-3 top-2 text-xs font-bold text-slate-400">Rp</span>
                                    <input type="number" name="estimate_discount" id="global-discount" min="0"
                                           value="{{ old('estimate_discount', max(0, (int) $serviceOrder->estimate_discount - (int) $serviceOrder->items->where('is_free', false)->sum('discount'))) }}"
                                           oninput="recalc()"
                                           class="w-full rounded-xl border-slate-200 bg-slate-50 py-1.5 pl-9 pr-3 text-sm outline-none focus:ring-2 focus:ring-lime-200">
                                </div>
                            </div>
                        </div>

                        {{-- Summary Kalkulasi: Total Biaya, Total Diskon, Total Setelah Diskon, PPN, Total Keseluruhan --}}
                        <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs space-y-1.5">
                            <div class="flex justify-between text-slate-600">
                                <span>Total Biaya (Sebelum Diskon):</span>
                                <span id="sum-total-biaya" class="font-bold text-slate-900">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-red-600 font-medium">
                                <span>Total Diskon:</span>
                                <span id="sum-total-diskon">-Rp 0</span>
                            </div>
                            <div class="flex justify-between text-slate-700 font-semibold border-t border-slate-200 pt-1">
                                <span>Total Setelah Diskon:</span>
                                <span id="sum-setelah-diskon" class="font-bold text-slate-900">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <span>PPN (11%):</span>
                                <span id="sum-ppn" class="font-medium text-slate-800">Rp 0</span>
                            </div>
                            <div class="mt-1 flex justify-between rounded-xl bg-slate-900 px-3.5 py-2.5 text-sm font-black text-white">
                                <span class="uppercase tracking-wide">Total Keseluruhan:</span>
                                <span id="sum-keseluruhan" class="font-mono text-lime-300">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Tanda Tangan (TTD) 3 Kolom --}}
                    <div class="mt-5 border-t border-slate-200 pt-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2.5 text-center">
                            Persetujuan Estimasi Biaya Pekerjaan (3 Kolom TTD)
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3 text-center text-xs">
                            <div class="rounded-xl border border-dashed border-slate-300 p-2.5 bg-white">
                                <div class="font-bold text-slate-700">Pelanggan</div>
                                <div class="h-12 flex items-center justify-center text-[11px] text-slate-400">
                                    @if($serviceOrder->estimate_approved_at)
                                        <span class="font-semibold text-emerald-700">✓ Disetujui</span>
                                    @else
                                        (Persetujuan Estimasi)
                                    @endif
                                </div>
                                <div class="border-t border-slate-300 pt-1 font-bold text-slate-800 truncate">{{ $serviceOrder->customer?->name }}</div>
                            </div>
                            <div class="rounded-xl border border-dashed border-slate-300 p-2.5 bg-white">
                                <div class="font-bold text-slate-700">Service Advisor (SA)</div>
                                <div class="h-12 flex items-center justify-center text-[11px] text-slate-400">
                                    <span class="font-semibold text-indigo-700">✓ SA Estimator</span>
                                </div>
                                <div class="border-t border-slate-300 pt-1 font-bold text-slate-800 truncate">{{ $serviceOrder->inspection?->sa_name ?: ($serviceOrder->sa?->name ?? 'Sales Adviser') }}</div>
                            </div>
                            <div class="rounded-xl border border-dashed border-slate-300 p-2.5 bg-white">
                                <div class="font-bold text-slate-700">Mekanik</div>
                                <div class="h-12 flex items-center justify-center text-[11px] text-slate-400">
                                    @if($serviceOrder->inspection?->mechanic_confirmed_at)
                                        <span class="font-semibold text-sky-700">✓ Konfirmasi Hasil</span>
                                    @else
                                        (Persetujuan Pengerjaan)
                                    @endif
                                </div>
                                <div class="border-t border-slate-300 pt-1 font-bold text-slate-800 truncate">{{ $serviceOrder->technician?->name ?? 'Mekanik Bengkel' }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <a href="{{ route('sa.print.estimate', $serviceOrder) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                            <i data-lucide="printer" class="h-4 w-4"></i> Cetak / Preview PDF
                        </a>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-lime-300 px-5 py-2.5 text-sm font-bold text-black shadow-sm transition hover:bg-lime-400 active:scale-[.98]">
                            <i data-lucide="send" class="h-4 w-4"></i>
                            @if($serviceOrder->status === 'completed')
                                Simpan Perubahan Estimasi Biaya
                            @else
                                Simpan Estimasi &amp; Minta Persetujuan
                            @endif
                        </button>
                    </div>
                </form>

                @endif
                </div>
            </div>
        @else
            {{-- Rincian item read-only --}}
            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h2 class="mb-4 font-bold text-slate-900">Rincian Biaya</h2>
                @if($serviceOrder->items->isEmpty())
                    <p class="text-sm text-slate-400">Belum ada rincian biaya.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-200 text-left text-[11px] font-bold uppercase tracking-wide text-slate-400">
                                <tr>
                                    <th class="pb-2">No</th>
                                    <th class="pb-2">Kategori</th>
                                    <th class="pb-2">Pekerjaan</th>
                                    <th class="pb-2 text-center">Jenis Layanan</th>
                                    <th class="pb-2 text-right">Harga</th>
                                    <th class="pb-2 text-center">Qty</th>
                                    <th class="pb-2 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($serviceOrder->items as $item)
                                    <tr>
                                        <td class="py-2.5">{{ $loop->iteration }}</td>
                                        <td class="py-2.5">{{ $item->categoryLabel() }}</td>
                                        <td class="py-2.5">
                                            {{ $item->item_name }}
                                            @if($item->is_free)
                                                <div class="text-xs text-emerald-600">GRATIS — {{ $item->free_reason }}</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 text-center">{{ $item->actionLabel() }}</td>
                                        <td class="py-2.5 text-right">Rp {{ number_format($item->unit_price) }}</td>
                                        <td class="py-2.5 text-center">{{ $item->quantity }}</td>
                                        <td class="py-2.5 text-right font-semibold {{ $item->is_free ? 'text-emerald-600' : '' }}">
                                            {{ $item->is_free ? 'Rp 0' : 'Rp '.number_format($item->subtotal) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        {{-- Aksi persetujuan / pemeriksaan akhir / invoice --}}
        @if($serviceOrder->status === 'waiting_approval')
            <div class="rounded-3xl border border-amber-200 bg-amber-50 p-5">
                <h3 class="flex items-center gap-2 font-bold text-amber-900">
                    <i data-lucide="hourglass" class="h-4 w-4"></i> Tahap 1 — Menunggu Persetujuan Estimasi
                </h3>
                <p class="mt-1 text-sm text-amber-700">
                    Customer menyetujui jenis pekerjaan, sparepart, dan estimasi biaya. Customer dapat menyetujui dari portalnya,
                    atau SA mencatat persetujuan yang disampaikan langsung.
                </p>
                <form method="POST" action="{{ route('sa.approve', $serviceOrder) }}" class="mt-3">
                    @csrf
                    <button class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-2.5 text-sm font-bold text-amber-950 transition hover:bg-amber-500 active:scale-[.98]">
                        <i data-lucide="check-check" class="h-4 w-4"></i> Catat Persetujuan Estimasi Customer
                    </button>
                </form>
            </div>
        @endif

        @if($serviceOrder->status === 'approved')
            <div class="rounded-3xl border border-sky-200 bg-sky-50 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="flex items-center gap-2 font-bold text-sky-900">
                            <i data-lucide="file-badge" class="h-4 w-4"></i> Tahap 5 — Penerbitan Surat Perintah Kerja (SPK)
                        </h3>
                        <p class="mt-1 text-sm text-sky-800">
                            Estimasi telah disetujui customer{{ $serviceOrder->estimate_approved_at ? ' pada '.$serviceOrder->estimate_approved_at->format('d/m/Y H:i') : '' }}.
                            @if($serviceOrder->spk_number)
                                SPK No: <b class="font-mono text-sky-950">{{ $serviceOrder->spk_number }}</b> diterbitkan {{ $serviceOrder->spk_issued_at?->format('d/m/Y H:i') }}. Mekanik dapat memulai pengerjaan (start timer).
                            @else
                                Terbitkan SPK resmi agar teknisi / mekanik dapat memulai pengerjaan servis (start timer).
                            @endif
                        </p>
                    </div>
                    <div>
                        @if($serviceOrder->spk_number)
                            <a href="{{ route('sa.print.spk', $serviceOrder) }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-sky-700 active:scale-[.98]">
                                <i data-lucide="printer" class="h-4 w-4"></i> Cetak SPK
                            </a>
                        @else
                            <form method="POST" action="{{ route('sa.spk.issue', $serviceOrder) }}">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-sky-700 active:scale-[.98]">
                                    <i data-lucide="file-check" class="h-4 w-4"></i> Terbitkan SPK Sekarang
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if($serviceOrder->serviceAdditions->isNotEmpty())
            <section id="servis-tambahan" class="scroll-mt-24 space-y-2 rounded-3xl border border-slate-200 bg-white p-4">
                <h3 class="font-bold text-slate-900">Servis Tambahan Customer</h3>
                @foreach($serviceOrder->serviceAdditions as $addition)
                    <div class="space-y-2 rounded-xl bg-slate-50 p-3 text-sm">
                        <div>
                            <p class="font-semibold">{{ $addition->description }}</p>
                            <p class="text-xs text-slate-600">{{ $addition->statusLabel() }}</p>
                        </div>
                        @if($addition->status === 'pending')
                            <form method="POST" action="{{ route('sa.additions.review', [$serviceOrder, $addition]) }}" class="grid grid-cols-2 gap-2">
                                @csrf
                                <button name="decision" value="rejected" class="min-h-11 rounded-xl border border-slate-300 bg-white px-2 font-semibold">Tolak</button>
                                <button name="decision" value="approved" class="min-h-11 rounded-xl bg-lime-300 px-2 font-bold text-slate-900">Teruskan ke Teknisi</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        @if($serviceOrder->status === 'completed')
            <div class="rounded-3xl border border-emerald-200 bg-emerald-50 p-5">
                <h3 class="flex items-center gap-2 font-bold text-emerald-900">
                    <i data-lucide="clipboard-check" class="h-4 w-4"></i> Tahap 8 — Pemeriksaan Akhir SA
                </h3>
                <p class="mt-1 text-sm text-emerald-700">Cek hasil kerja mekanik, lalu teruskan ke customer untuk konfirmasi hasil.</p>
                <form method="POST" action="{{ route('sa.finalCheck', $serviceOrder) }}" class="mt-3 space-y-2">
                    @csrf
                    @if($serviceOrder->serviceAdditions->contains('status', 'completed'))
                        <p class="text-sm text-emerald-800">Biaya tambahan di bawah ini masuk otomatis ke estimasi akhir WO.</p>
                    @endif
                    @foreach($serviceOrder->serviceAdditions->where('status', 'completed') as $addition)
                        <label class="block text-sm font-semibold text-emerald-900">
                            Biaya {{ $addition->description }} (Rp, isi 0 jika gratis)
                            <input type="number" name="addition_prices[{{ $addition->id }}]" value="{{ old('addition_prices.'.$addition->id) }}"
                                   min="0" max="100000000" required class="mt-1 w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-base">
                        </label>
                    @endforeach
                    <textarea name="final_check_notes" rows="3" required maxlength="2000"
                              placeholder="Hasil pemeriksaan akhir: kondisi part terpasang, tes jalan, kebersihan kendaraan, dsb."
                              class="w-full rounded-xl border-emerald-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-200">{{ old('final_check_notes') }}</textarea>
                    <button class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700 active:scale-[.98]">
                        <i data-lucide="badge-check" class="h-4 w-4"></i> Simpan &amp; Minta Konfirmasi Customer
                    </button>
                </form>
            </div>
        @endif

        @if($serviceOrder->status === 'waiting_confirmation')
            <div class="rounded-3xl border border-teal-200 bg-teal-50 p-5">
                <h3 class="flex items-center gap-2 font-bold text-teal-900">
                    <i data-lucide="badge-check" class="h-4 w-4"></i> Tahap 9 — Menunggu Konfirmasi Hasil Customer
                </h3>
                @if($serviceOrder->final_check_at)
                    <p class="mt-1 text-sm text-teal-700">
                        Pemeriksaan akhir SA {{ $serviceOrder->final_check_at->format('d/m/Y H:i') }}: {{ $serviceOrder->final_check_notes }}
                    </p>
                @endif
                <p class="mt-1 text-sm text-teal-700">
                    Customer mengonfirmasi hasil pengerjaan sudah sesuai sebelum invoice diterbitkan — dari portal customer
                    atau dicatat SA berdasarkan konfirmasi langsung.
                </p>
                <form method="POST" action="{{ route('sa.confirm', $serviceOrder) }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="text" name="result_confirmation_notes" maxlength="500"
                           placeholder="Catatan konfirmasi customer (opsional)"
                           class="w-full rounded-xl border-teal-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-200">
                    <button class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-teal-700 active:scale-[.98]">
                        <i data-lucide="check-check" class="h-4 w-4"></i> Catat Konfirmasi Customer
                    </button>
                </form>
            </div>
        @endif

        @if($serviceOrder->status === 'confirmed')
            <div class="rounded-3xl border border-emerald-200 bg-emerald-50 p-5">
                <h3 class="flex items-center gap-2 font-bold text-emerald-900">
                    <i data-lucide="receipt-text" class="h-4 w-4"></i> Tahap 10 — Siap Menerbitkan Invoice
                </h3>
                <p class="mt-1 text-sm text-emerald-700">
                    Hasil pengerjaan disetujui customer{{ $serviceOrder->result_confirmed_at ? ' pada '.$serviceOrder->result_confirmed_at->format('d/m/Y H:i') : '' }}.
                    Terbitkan invoice / kwitansi resmi untuk customer.
                </p>
                <form method="POST" action="{{ route('sa.invoice', $serviceOrder) }}" class="mt-3">
                    @csrf
                    <button class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700 active:scale-[.98]">
                        <i data-lucide="receipt" class="h-4 w-4"></i> Terbitkan Invoice / Kwitansi
                    </button>
                </form>
            </div>
        @endif

        @if($serviceOrder->invoice)
            @php($invoice = $serviceOrder->invoice)
            <div class="rounded-3xl border border-purple-200 bg-purple-50 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="flex items-center gap-2 font-bold text-purple-900">
                            <i data-lucide="receipt" class="h-4 w-4"></i> {{ $invoice->invoice_number }}
                        </h3>
                        <p class="mt-1 text-sm text-purple-700">
                            Grand total: <b>Rp {{ number_format($invoice->grand_total) }}</b> ·
                            Status:
                            <b class="rounded-full {{ $invoice->isPaid() ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white' }} px-2 py-0.5 text-[11px] uppercase">
                                {{ $invoice->grand_total===0 ? 'Gratis' : ($invoice->isPaid() ? 'Lunas' : 'Belum Bayar') }}
                            </b>
                        </p>
                    </div>
                    @if($invoice->grand_total===0 && !$invoice->isPaid())
                        @include('invoices.close-free')
                    @elseif($invoice->isPaid())
                        <a href="{{ route('invoices.print', $invoice) }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-purple-700 active:scale-[.98]">
                            <i data-lucide="printer" class="h-4 w-4"></i> Cetak Kwitansi
                        </a>
                    @else
                        <a href="{{ route('sa.payments.index', ['status' => 'unpaid', 'q' => $invoice->invoice_number]) }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-purple-700 active:scale-[.98]">
                            <i data-lucide="credit-card" class="h-4 w-4"></i> Proses di Kasir
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

{{-- Data untuk lembar estimasi --}}
@if($serviceOrder->inspection && in_array($serviceOrder->status, ['draft', 'inspected', 'waiting_approval', 'completed']))
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css">
<style>
    .est-ts { width: 100%; }
    .est-ts .ts-control {
        min-height: 2.15rem; padding: .35rem .6rem; border: 1px solid #e2e8f0; border-radius: .6rem;
        background: #f8fafc; font-size: .875rem; color: #0f172a; box-shadow: none;
    }
    .est-ts.focus .ts-control { border-color: #a3e635; box-shadow: 0 0 0 2px #ecfccb; }
    .est-ts .ts-placeholder { color: #94a3b8; }
    .ts-dropdown {
        border: 1px solid #e2e8f0; border-radius: .6rem; background: #fff; font-size: .875rem;
        box-shadow: 0 12px 24px -10px rgb(15 23 42 / .35); margin-top: 2px;
    }
    .ts-dropdown .ts-dropdown-content { max-height: 14rem; }
    .ts-dropdown .option { padding: .4rem .65rem; color: #334155; }
    .ts-dropdown .active, .ts-dropdown .active.create { background: #d9f99d; color: #0f172a; }
    .ts-dropdown .selected { font-weight: 700; color: #0f172a; }
    #items-table select.est-plain {
        width: 100%; cursor: pointer; border-radius: .5rem; border: 1px solid #e2e8f0;
        background: #f8fafc; padding: .4rem .5rem; font-size: .875rem; color: #0f172a;
        outline: none; transition: box-shadow .15s, border-color .15s;
    }
    #items-table select.est-plain:focus { border-color: #a3e635; box-shadow: 0 0 0 2px #ecfccb; }
    #items-table select.est-plain:disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; }
</style>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
<?php
    $pricelistData = $pricelists->map(function ($p) {
        return [
            'name' => $p->service_name,
            'price' => (int) $p->price,
            'category' => $p->category,
            'categoryLabel' => $p->categoryLabel(),
            'type' => $p->type ?? null,
            'actionPrices' => $p->actionPrices(),
        ];
    });
    $subMaterialsData = $subMaterials->map(function ($s) {
        return ['name' => $s->name, 'price' => (int) $s->default_price];
    });
    $existingItemsData = $serviceOrder->items->whereNotIn('category', [\App\Models\PromoVoucher::ITEM_CATEGORY, 'Klaim Servis Gratis'])->map(function ($i) {
        return [
            'item_type' => $i->item_type,
            'category' => $i->category,
            'item_name' => $i->item_name,
            'global_key' => $i->global_key,
            'action' => $i->service_action,
            'quantity' => $i->quantity,
            'unit_price' => $i->unit_price,
            'discount' => (int) ($i->discount ?? 0),
            'is_free' => $i->is_free,
            'free_reason' => $i->free_reason,
        ];
    })->values();
?>
    const pricelist = <?php echo json_encode($pricelistData); ?>;
    const subMaterials = <?php echo json_encode($subMaterialsData); ?>;
    const claimTotal = @js((int) $serviceOrder->items->where('category', 'Klaim Servis Gratis')->where('is_free', false)->sum('subtotal'));
    const existingItems = <?php echo json_encode($existingItemsData->isNotEmpty() ? $existingItemsData : $suggestedItems); ?>;
    const visitFee = {{ (int) $serviceOrder->visit_fee }};

    const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID');
    const body = document.getElementById('items-body');
    if (!body) throw new Error('no estimate form');

    const categoryLabels = Object.fromEntries(pricelist.map(p => [p.category, p.categoryLabel || p.category]));
    const catLabel = cat => categoryLabels[cat] || cat || '';

    // Harga P/S/G yang kosong / nol / strip tidak ditawarkan sebagai opsi layanan.
    function actionEntries(item) {
        return Object.entries(item?.actionPrices || {}).filter(([, price]) => Number(price) > 0);
    }

    const psgNames = { P: 'Pemeriksaan', S: 'Penyetelan/Pembersihan', G: 'Penggantian/Perbaikan' };
    const psgOption = (action, price, selected = false) =>
        `<option value="${action}" data-price="${price}"${selected ? ' selected' : ''}>${action} — ${psgNames[action] || action} (${rupiah(price)})</option>`;

    function initTs(el) {
        if (typeof TomSelect === 'undefined' || el.tomselect) return;
        new TomSelect(el, {
            allowEmptyOption: true,
            maxOptions: 150,
            dropdownParent: 'body',
            placeholder: el.dataset.ph || 'Pilih...',
        });
    }

    function setSelectHtml(el, html) {
        if (el.tomselect) el.tomselect.destroy();
        el.innerHTML = html;
        initTs(el);
    }

    function initRowTs(tr) {
        tr.querySelectorAll('select[data-ts]').forEach(initTs);
    }

    function serviceCells(idx, item) {
        const cats = [...new Set(pricelist.map(p => p.category))];
        const known = pricelist.find(p => p.name === item.item_name) || null;
        const cat = item.category || known?.category || '';
        const orphan = !!item.item_name && !known;

        const nameOptions = pricelist
                .filter(p => !cat || p.category === cat)
                .map(p => `<option value="${escapeHtml(p.name)}"${p.name === item.item_name ? ' selected' : ''}>${escapeHtml(p.name)} — ${rupiah(p.price)}</option>`)
                .join('')
            + (orphan ? `<option value="${escapeHtml(item.item_name)}" selected>${escapeHtml(item.item_name)}</option>` : '');

        const actions = actionEntries(known);
        let layanan;
        if (!item.item_name) {
            layanan = `<select name="items[${idx}][service_action]" data-role="action" onchange="onActionChange(this)" disabled class="est-plain"><option value="">—</option></select>`;
        } else {
            const selected = actions.length ? (actions.some(([a]) => a === item.action) ? item.action : actions[0][0]) : (item.action || '-');
            const opts = actions.length
                ? actions.map(([a, v]) => psgOption(a, v, a === selected)).join('')
                : `<option value="${escapeHtml(selected)}" selected>${escapeHtml(selected)}</option>`;
            layanan = `<select name="items[${idx}][service_action]" data-role="action" onchange="onActionChange(this)" class="est-plain">${opts}</select>`;
        }

        return `
            <td class="py-2 pr-2 align-top">
                <select name="items[${idx}][category]" data-ts data-ph="Pilih kategori"${orphan && !cat ? '' : ' required'} onchange="updateServiceDetails(this)" class="est-ts">
                    <option value="">— Pilih Kategori —</option>
                    ${cats.map(c => `<option value="${escapeHtml(c)}"${c === cat ? ' selected' : ''}>${escapeHtml(catLabel(c))}</option>`).join('')}
                </select>
            </td>
            <td class="py-2 pr-2 align-top">
                <select name="items[${idx}][item_name]" data-ts data-role="name" data-ph="Cari nama jasa" required onchange="onServiceNameChange(this)" class="est-ts">
                    <option value="">— Pilih Nama Jasa —</option>
                    ${nameOptions}
                </select>
                <input type="hidden" name="items[${idx}][free_reason]" class="free-reason" value="${escapeHtml(item.free_reason)}">
            </td>
            ${layanan}`;
    }

    function subMaterialCells(idx, item) {
        const master = subMaterials.find(s => s.name === item.item_name) || null;
        const options = subMaterials
                .map(s => `<option value="${escapeHtml(s.name)}"${s.name === item.item_name ? ' selected' : ''}>${escapeHtml(s.name)} — ${rupiah(s.price)}</option>`)
                .join('')
            + (item.item_name && !master ? `<option value="${escapeHtml(item.item_name)}" selected>${escapeHtml(item.item_name)}</option>` : '');

        return `
            <td class="py-2 pr-2 align-top text-center text-slate-400">-<input type="hidden" name="items[${idx}][category]" value="Sub-Material"></td>
            <td class="py-2 pr-2 align-top">
                <select name="items[${idx}][item_name]" data-ts data-role="name" data-ph="Cari sub-material" required onchange="onSubMaterialChange(this)" class="est-ts">
                    <option value="">— Cari Sub-Material —</option>
                    ${options}
                </select>
                <input type="hidden" name="items[${idx}][free_reason]" class="free-reason" value="${escapeHtml(item.free_reason)}">
            </td>
            <td class="py-2 pr-2 align-top text-center text-slate-400">-<input type="hidden" name="items[${idx}][service_action]" value="-"></td>`;
    }

    function sparepartCells(idx, item) {
        if (item.global_key || !item.item_name) {
            return `<td class="py-2 pr-2 align-top text-xs">GLOBAL</td>
                <td class="py-2 pr-2 align-top">
                    <input type="hidden" name="items[${idx}][item_name]" value="${escapeHtml(item.item_name || '')}">
                    <input type="hidden" class="free-reason" name="items[${idx}][free_reason]" value="${escapeHtml(item.free_reason || '')}">
                    <input type="search" class="global-search w-full rounded-lg border-slate-200 text-sm" placeholder="Cari nama, SKU atau merek">
                    <select required name="items[${idx}][global_key]" class="global-stock w-full rounded-lg border-slate-200 text-sm">
                        <option value="">Pilih item GLOBAL</option>
                    </select>
                    <div class="global-note text-xs text-slate-500" aria-live="polite"></div>
                </td><td class="py-2 pr-2 align-top">-</td>`;
        }
        return `
            <td class="py-2 pr-2 align-top text-center text-slate-400">-</td>
            <td class="py-2 pr-2 align-top">
                <input required name="items[${idx}][item_name]" value="${escapeHtml(item.item_name)}" placeholder="Nama item (contoh: Oli Mesin)"
                    class="w-full rounded-lg border-slate-200 bg-slate-50 px-2 py-1.5 text-sm outline-none focus:ring-2 focus:ring-lime-200">
                <input type="hidden" name="items[${idx}][free_reason]" class="free-reason" value="${escapeHtml(item.free_reason)}">
            </td>
            <td class="py-2 pr-2 align-top text-center text-slate-400">-</td>`;
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[char]));
    }

    function toggleEstimateEditor() {
        const editor = document.getElementById('estimate-editor');
        editor.classList.toggle('hidden');
        if (!editor.classList.contains('hidden')) editor.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function addRow(type, item = {}) {
        const editor = document.getElementById('estimate-editor');
        if (editor && editor.classList.contains('hidden')) editor.classList.remove('hidden');
        if (type === 'sub_material' && !item.item_name) item = {...item, item_name: subMaterials[0]?.name};

        const idx = body.children.length;
        const tr = document.createElement('tr');
        tr.dataset.type = type;

        const label = type === 'service' ? 'Jasa' : (type === 'sparepart' ? 'Item' : 'Sub-Material');
        const labelClass = type === 'service' ? 'bg-indigo-50 text-indigo-700'
            : (type === 'sparepart' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700');
        const cells = type === 'service' ? serviceCells(idx, item)
            : (type === 'sub_material' ? subMaterialCells(idx, item) : sparepartCells(idx, item));
        const presetPrice = item.unit_price ?? (type === 'sub_material'
            ? (subMaterials.find(s => s.name === item.item_name)?.price ?? 0)
            : 0);

        tr.innerHTML = `
            <td class="py-2 pr-2 align-top text-center font-mono text-xs text-slate-400 row-no">${idx + 1}</td>
            <td class="py-2 pr-2 align-top">
                <span class="rounded-md px-2 py-0.5 text-xs font-semibold ${labelClass}">${label}</span>
                <input type="hidden" name="items[${idx}][item_type]" value="${type}">
            </td>
            ${cells}
            <td class="py-2 pr-2 align-top">
                <input type="number" name="items[${idx}][quantity]" min="1" value="${item.quantity ?? 1}" oninput="recalc()"
                    class="w-16 rounded-lg border-slate-200 bg-slate-50 px-2 py-1.5 text-center text-sm outline-none focus:ring-2 focus:ring-lime-200">
            </td>
            <td class="py-2 pr-2 align-top text-right">
                <input type="number" name="items[${idx}][unit_price]" min="0" value="${presetPrice}" oninput="recalc()"
                    class="w-24 rounded-lg border-slate-200 bg-slate-50 px-2 py-1.5 text-right text-sm outline-none focus:ring-2 focus:ring-lime-200">
            </td>
            <td class="py-2 pr-2 align-top text-right">
                <input type="number" name="items[${idx}][discount]" min="0" value="${item.discount ?? 0}" oninput="recalc()" placeholder="0"
                    class="w-20 rounded-lg border-slate-200 bg-slate-50 px-2 py-1.5 text-right text-sm outline-none focus:ring-2 focus:ring-lime-200">
            </td>
            <td class="py-2 pr-2 align-top text-center">
                <input type="checkbox" name="items[${idx}][is_free]" value="1" ${item.is_free ? 'checked' : ''} onchange="recalc()"
                    class="h-4 w-4 rounded border-slate-300 text-lime-500 focus:ring-lime-400">
            </td>
            <td class="whitespace-nowrap py-2 align-top text-right font-bold text-slate-900 row-subtotal">Rp 0</td>
            <td class="py-2 align-top text-right">
                <button type="button" onclick="removeRow(this)"
                    class="text-xs font-bold text-red-400 transition hover:text-red-600">✕</button>
            </td>`;

        body.appendChild(tr);
        initRowTs(tr);
        if (tr.querySelector('.global-stock')) initGlobalStock(tr,item);

        if (item.is_free) {
            const reason = tr.querySelector('.free-reason');
            reason.type = 'text';
            if (!reason.value) reason.value = 'Tanpa biaya';
        }

        document.getElementById('empty-hint').style.display = 'none';
        recalc();
    }

    function removeRow(btn) {
        const tr = btn.closest('tr');
        tr.querySelectorAll('select').forEach(sel => sel.tomselect && sel.tomselect.destroy());
        tr.remove();
        reindex();
        recalc();
    }

    function onServiceNameChange(sel) {
        const row = sel.closest('tr');
        const actionSel = row.querySelector('select[name$="[service_action]"]');
        const priceEl = row.querySelector('input[name$="[unit_price]"]');
        const service = pricelist.find(p => p.name === sel.value) || null;
        const actions = service ? actionEntries(service) : [];

        if (actionSel) {
            if (!actions.length) {
                actionSel.disabled = true;
                actionSel.innerHTML = service
                    ? '<option value="">— Tidak ada jenis layanan —</option>'
                    : '<option value="">—</option>';
                if (priceEl && service) priceEl.value = service.price;
            } else {
                actionSel.disabled = false;
                actionSel.innerHTML = actions.map(([a, v]) => psgOption(a, v)).join('');
                if (priceEl) priceEl.value = actions[0][1];
            }
        }
        recalc();
    }

    function onSubMaterialChange(sel) {
        const row = sel.closest('tr');
        const priceEl = row.querySelector('input[name$="[unit_price]"]');
        const master = subMaterials.find(s => s.name === sel.value);
        if (priceEl && master) priceEl.value = master.price;
        recalc();
    }

    function onActionChange(actionSel) {
        const row = actionSel.closest('tr');
        const priceEl = row.querySelector('input[name$="[unit_price]"]');
        const price = actionSel.selectedOptions[0]?.dataset.price;
        if (priceEl && price !== undefined) priceEl.value = Number(price);
        recalc();
    }

    function updateServiceDetails(categorySel) {
        const row = categorySel.closest('tr');
        const itemNameSel = row.querySelector('select[name$="[item_name]"]');
        const actionSel = row.querySelector('select[name$="[service_action]"]');
        const priceEl = row.querySelector('input[name$="[unit_price]"]');
        const cat = categorySel.value;
        const items = cat ? pricelist.filter(p => p.category === cat) : pricelist;

        setSelectHtml(itemNameSel,
            '<option value="">— Pilih Nama Jasa —</option>' +
            items.map(p => `<option value="${escapeHtml(p.name)}">${escapeHtml(p.name)} — ${rupiah(p.price)}</option>`).join('')
        );

        if (actionSel) {
            actionSel.disabled = true;
            actionSel.innerHTML = '<option value="">—</option>';
        }
        if (priceEl) priceEl.value = 0;
        recalc();
    }

    function initGlobalStock(tr,item) {
        const search=tr.querySelector('.global-search');
        const select=tr.querySelector('.global-stock');
        const note=tr.querySelector('.global-note');
        const price=tr.querySelector('[name$="[unit_price]"]');
        const name=tr.querySelector('[name$="[item_name]"]');
        const qty=tr.querySelector('[name$="[quantity]"]');
        price.readOnly=true;
        let timer, seq=0;
        const reset=()=>{select.length=1;name.value='';price.value=0;qty.removeAttribute('max');recalc()};
        async function load(key='') {
            const current=++seq;
            note.textContent='Memuat stok…';
            try {
                const url=new URL(@js(route('sa.stock')));
                url.searchParams.set('q',search.value);
                if(key)url.searchParams.set('key',key);
                const res=await fetch(url,{headers:{Accept:'application/json'}});
                if(!res.ok)throw Error();
                const rows=await res.json();
                if(current!==seq)return;
                select.length=1;
                for(const row of rows){
                    const opt=new Option(row.name+' · '+row.sku+' · '+rupiah(row.price)+' · stok '+row.stock,row.key);
                    opt.disabled=row.stock<1;
                    opt.product=row;
                    select.add(opt);
                }
                note.textContent=rows.length?'':'Barang tidak ditemukan.';
                if(key){
                    select.value=key;
                    if(!select.selectedOptions[0]?.product?.stock){reset();note.textContent='Stok tidak tersedia. Pilih ulang.'}
                    else select.dispatchEvent(new Event('change'));
                }
            }catch{if(current===seq)note.textContent='Gagal memuat stok. Coba cari kembali.'}
        }
        select.addEventListener('change',()=>{
            const row=select.selectedOptions[0]?.product;
            name.value=row?.name||'';
            price.value=row?.price||0;
            qty.max=row?.stock||0;
            note.textContent=row?'Stok '+row.stock+' '+row.unit+' · '+rupiah(row.price):'';
            recalc();
        });
        search.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault()});
        search.addEventListener('input',()=>{seq++;clearTimeout(timer);reset();timer=setTimeout(()=>load(),250)});
        load(item.global_key);
    }

    function reindex() {
        [...body.children].forEach((tr, i) => {
            const noEl = tr.querySelector('.row-no');
            if (noEl) noEl.textContent = i + 1;
            tr.querySelector('[name$="[item_type]"]').name = `items[${i}][item_type]`;
            tr.querySelector('[name$="[item_name]"]').name = `items[${i}][item_name]`;
            tr.querySelector('[name$="[quantity]"]').name = `items[${i}][quantity]`;
            tr.querySelector('[name$="[unit_price]"]').name = `items[${i}][unit_price]`;
            tr.querySelector('[name$="[discount]"]').name = `items[${i}][discount]`;
            tr.querySelector('[name$="[is_free]"]').name = `items[${i}][is_free]`;
            tr.querySelector('.free-reason').name = `items[${i}][free_reason]`;
            const globalSelect=tr.querySelector('.global-stock');
            if(globalSelect)globalSelect.name=`items[${i}][global_key]`;
            const catEl = tr.querySelector('[name*="[category]"]'); if (catEl) catEl.name = 'items[' + i + '][category]';
            const actEl = tr.querySelector('[name*="[service_action]"]'); if (actEl) actEl.name = 'items[' + i + '][service_action]';
        });
        if (!body.children.length) document.getElementById('empty-hint').style.display = '';
    }

    function recalc() {
        let totalBiaya = visitFee + claimTotal;
        let totalItemDiscount = 0;

        [...body.children].forEach((tr, i) => {
            const noEl = tr.querySelector('.row-no');
            if (noEl) noEl.textContent = i + 1;

            const free = tr.querySelector('[name$="[is_free]"]')?.checked;
            const qty = Number(tr.querySelector('[name$="[quantity]"]')?.value || 0);
            const price = Number(tr.querySelector('[name$="[unit_price]"]')?.value || 0);
            const disc = Math.max(0, Number(tr.querySelector('[name$="[discount]"]')?.value || 0));

            const gross = qty * price;
            const subtotal = free ? 0 : Math.max(0, gross - disc);
            tr.querySelector('.row-subtotal').textContent = rupiah(subtotal);

            totalBiaya += free ? 0 : gross;
            totalItemDiscount += free ? 0 : disc;

            const reasonInput = tr.querySelector('.free-reason');
            if (reasonInput) {
                if (free) {
                    reasonInput.type = 'text';
                    if (!reasonInput.value) reasonInput.value = 'Tanpa biaya';
                } else {
                    reasonInput.value = '';
                }
            }
        });

        const globalDiscountInput = document.getElementById('global-discount');
        const globalDiscount = globalDiscountInput ? Math.max(0, Number(globalDiscountInput.value || 0)) : 0;
        const totalDiskon = totalItemDiscount + globalDiscount;

        const totalSetelahDiskon = Math.max(0, totalBiaya - totalDiskon);
        const ppn = Math.round(totalSetelahDiskon * 0.11);
        const totalKeseluruhan = totalSetelahDiskon + ppn;

        const elTotalBiaya = document.getElementById('sum-total-biaya');
        const elTotalDiskon = document.getElementById('sum-total-diskon');
        const elSetelahDiskon = document.getElementById('sum-setelah-diskon');
        const elPpn = document.getElementById('sum-ppn');
        const elKeseluruhan = document.getElementById('sum-keseluruhan');

        if (elTotalBiaya) elTotalBiaya.textContent = rupiah(totalBiaya);
        if (elTotalDiskon) elTotalDiskon.textContent = '- ' + rupiah(totalDiskon);
        if (elSetelahDiskon) elSetelahDiskon.textContent = rupiah(totalSetelahDiskon);
        if (elPpn) elPpn.textContent = rupiah(ppn);
        if (elKeseluruhan) elKeseluruhan.textContent = rupiah(totalKeseluruhan);
    }

    existingItems.forEach(item => addRow(item.item_type, item));

    document.getElementById('estimate-form').addEventListener('submit', e => {
        if (!body.children.length && !@js((bool) $serviceOrder->promo_voucher_id || $serviceOrder->freeServiceClaim()->exists())) {
            e.preventDefault();
            alert('Tambahkan minimal 1 item estimasi.');
        }
    });
</script>
@endif

@if($serviceOrder->status === 'working' && $serviceOrder->workLogs->isNotEmpty())
<script>
    {
        const url = @js(route('sa.workTimer', $serviceOrder));
        const formatDuration = seconds => [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
            .map(part => String(part).padStart(2, '0')).join(':');
        const updateTimer = async () => {
            try {
                if (!document.hidden) {
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (response.status === 401 || response.status === 403) return;
                    if (response.ok) {
                        const timer = await response.json();
                        document.getElementById('total-elapsed').textContent = formatDuration(timer.elapsed);
                        document.querySelectorAll('[data-work-log]').forEach(element => {
                            const log = timer.logs[element.dataset.workLog];
                            if (!log) return;
                            element.textContent = log.running ? '● Berjalan' : formatDuration(log.elapsed);
                            element.classList.toggle('text-indigo-600', log.running);
                            element.classList.toggle('text-slate-700', !log.running);
                        });
                        if (!timer.working) return;
                    }
                }
            } catch {
                // Keep the last server time visible while the connection recovers.
            }
            setTimeout(updateTimer, 3000);
        };
        setTimeout(updateTimer, 3000);
    }
</script>
@endif
@endsection
