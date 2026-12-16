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
                                <button type="button" onclick="openImageModal('{{ \Illuminate\Support\Facades\Storage::disk('public')->url($sp['path']) }}', '{{ $sp['label'] }}')" class="group relative block w-full text-left">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($sp['path']) }}" alt="{{ $sp['label'] }}" class="h-20 w-full rounded-xl object-cover transition group-hover:opacity-90">
                                    <span class="absolute bottom-1 left-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white">{{ $sp['label'] }}</span>
                                </button>
                            @endforeach
                            @foreach($extPhotos as $ep)
                                <button type="button" onclick="openImageModal('{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ep) }}', 'Eksterior')" class="group relative block w-full text-left">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ep) }}" alt="Eksterior" class="h-20 w-full rounded-xl object-cover transition group-hover:opacity-90">
                                    <span class="absolute bottom-1 left-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white">Eksterior</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" data-prepare-photos action="{{ route('teknisi.inspect.save', $order) }}" class="mt-5">
            @csrf

            <div class="mb-3 flex items-center gap-2">
                <span class="grid h-7 w-7 place-items-center rounded-lg bg-lime-300 text-black">
                    <i data-lucide="list-checks" class="h-4 w-4"></i>
                </span>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Kondisi Eksterior / Fisik Motor</h2>
            </div>

            @php($extData = $order->inspection?->exterior_checklist ?? [])
            <div class="space-y-4">
                @foreach(\App\Models\Inspection::EXTERIOR_SECTIONS as $secName => $secItems)
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-3.5">
                        <div class="mb-2.5 text-xs font-bold uppercase tracking-wider text-slate-500">{{ $secName }}</div>
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($secItems as $itemKey => $itemLabel)
                                @php($cond = old("exterior.$itemKey", $extData[$itemKey]['condition'] ?? 'G'))
                                <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2">
                                    <span class="text-xs font-medium text-slate-700">{{ $itemLabel }}</span>
                                    <div class="flex items-center gap-1">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="exterior[{{ $itemKey }}]" value="G" class="peer sr-only" @checked($cond === 'G')>
                                            <span class="inline-block rounded-md px-2 py-0.5 text-xs font-bold text-slate-400 transition peer-checked:bg-emerald-500 peer-checked:text-white">G</span>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="exterior[{{ $itemKey }}]" value="R" class="peer sr-only" @checked($cond === 'R')>
                                            <span class="inline-block rounded-md px-2 py-0.5 text-xs font-bold text-slate-400 transition peer-checked:bg-red-500 peer-checked:text-white">R</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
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
                        <label for="{{ $phase }}-inspection-photos" class="mb-2 block text-sm font-bold text-slate-700">{{ $label }}</label>
                        <input type="file" id="{{ $phase }}-inspection-photos" name="{{ $phase }}_photos[]" accept="image/jpeg,image/png,image/webp" data-max-photos="5" multiple
                               onchange="previewInspectionPhotos(this, 'preview-{{ $phase }}')"
                               class="w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-lime-100 file:px-3 file:py-2 file:font-bold file:text-lime-800">
                        <input type="file" id="{{ $phase }}-inspection-camera" accept="image/*" capture="environment" hidden
                               onchange="addInspectionCameraPhoto(this, '{{ $phase }}-inspection-photos')">
                        <button type="button" onclick="document.getElementById('{{ $phase }}-inspection-camera').click()"
                                class="mt-2 inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-lime-50"
                                aria-label="Ambil {{ strtolower($label) }} dengan kamera">
                            <i data-lucide="camera" class="h-4 w-4" aria-hidden="true"></i>
                            Ambil Foto
                        </button>
                        <div id="preview-{{ $phase }}" class="mt-3 grid grid-cols-3 gap-2">
                            @foreach($photos as $photo)
                                <button type="button" onclick="openImageModal('{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}', '{{ $label }}')" class="block w-full">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="{{ $label }}" class="h-20 w-full rounded-xl object-cover transition hover:opacity-90">
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="image-lightbox" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 p-4" onclick="closeImageModal(event)">
                <div class="relative max-h-[90vh] max-w-4xl" onclick="event.stopPropagation()">
                    <button type="button" onclick="closeImageModal()" class="absolute -right-2 -top-2 grid h-8 w-8 place-items-center rounded-full bg-white text-slate-900 shadow-lg hover:bg-slate-100">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                    <img id="image-lightbox-img" src="" alt="" class="max-h-[85vh] max-w-full rounded-2xl object-contain shadow-2xl">
                    <div id="image-lightbox-caption" class="mt-2 text-center text-xs font-semibold text-white/90"></div>
                </div>
            </div>

            <script>
                function openImageModal(src, caption = '') {
                    const modal = document.getElementById('image-lightbox');
                    const img = document.getElementById('image-lightbox-img');
                    const cap = document.getElementById('image-lightbox-caption');
                    if (!modal || !img) return;
                    img.src = src;
                    img.alt = caption;
                    if (cap) cap.textContent = caption;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }

                function closeImageModal() {
                    const modal = document.getElementById('image-lightbox');
                    if (!modal) return;
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }

                document.addEventListener('keydown', e => {
                    if (e.key === 'Escape') closeImageModal();
                });

                function addInspectionCameraPhoto(camera, inputId) {
                    const photo = camera.files[0];
                    if (!photo) return;
                    camera.value = '';

                    const input = document.getElementById(inputId);
                    const maxPhotos = Number(input.dataset.maxPhotos);
                    if (input.files.length >= maxPhotos) {
                        alert('Maksimal ' + maxPhotos + ' foto baru di bagian ini.');
                        return;
                    }

                    const selection = new DataTransfer();
                    for (const file of input.files) selection.items.add(file);
                    selection.items.add(photo);
                    input.files = selection.files;
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }

                let inspectionPreviewVersion = 0;

                function previewInspectionPhotos(input, containerId) {
                    const container = document.getElementById(containerId);
                    if (!container) return;
                    const version = String(++inspectionPreviewVersion);
                    container.dataset.previewVersion = version;
                    container.querySelectorAll('[data-preview-new="1"]').forEach(el => el.remove());
                    Array.from(input.files || []).forEach((file, index) => {
                        if (!file.type.startsWith('image/')) return;
                        const reader = new FileReader();
                        reader.onload = e => {
                            if (container.dataset.previewVersion !== version) return;
                            const wrap = document.createElement('div');
                            wrap.dataset.previewNew = '1';
                            wrap.className = 'relative w-full';
                            const preview = document.createElement('button');
                            preview.type = 'button';
                            preview.className = 'block w-full';
                            preview.onclick = () => openImageModal(e.target.result, file.name);
                            const image = document.createElement('img');
                            image.src = e.target.result;
                            image.alt = file.name;
                            image.className = 'h-20 w-full rounded-xl object-cover ring-2 ring-lime-400 transition hover:opacity-90';
                            preview.appendChild(image);
                            const remove = document.createElement('button');
                            remove.type = 'button';
                            remove.setAttribute('aria-label', 'Hapus foto ' + file.name);
                            remove.className = 'absolute right-1 top-1 grid h-7 w-7 place-items-center rounded-full bg-slate-900 text-white shadow';
                            remove.textContent = '×';
                            remove.onclick = () => {
                                const selection = new DataTransfer();
                                Array.from(input.files).forEach((selected, selectedIndex) => {
                                    if (selectedIndex !== index) selection.items.add(selected);
                                });
                                input.files = selection.files;
                                input.dispatchEvent(new Event('change', { bubbles: true }));
                            };
                            wrap.append(preview, remove);
                            container.appendChild(wrap);
                        };
                        reader.readAsDataURL(file);
                    });
                }
            </script>

            <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('teknisi.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</a>
                <button class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-lime-300 shadow-sm transition hover:bg-slate-700 active:scale-[.98]">
                    Simpan &amp; Konfirmasi Pemeriksaan
                </button>
            </div>
        </form>
    </div>
</div>
<script src="{{ asset('image-uploads.js') }}" defer></script>
@endsection
