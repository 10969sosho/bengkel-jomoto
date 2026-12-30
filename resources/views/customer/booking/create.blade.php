@extends('layouts.app')

@section('title', 'Booking Servis Baru')
@section('page_title', 'Booking Servis Baru')
@section('page_icon', 'calendar-plus')

@section('content')
<style>
    #booking-form { touch-action: pan-x pan-y; }
    #booking-form [hidden] { display: none !important; }
</style>
<div class="mx-auto max-w-xl">
    <a href="{{ route('customer.index') }}" class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-slate-800">
        <i data-lucide="arrow-left" class="h-4 w-4"></i> Portal servis
    </a>

    <form id="booking-form" class="space-y-2" method="POST" action="{{ route('customer.orders.store') }}" enctype="multipart/form-data" data-prepare-photos>
            @csrf
            <div id="booking-progress" class="mb-2 text-sm font-semibold text-slate-600" aria-live="polite"></div>
            <p id="booking-step-error" class="mb-2 hidden rounded-xl bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-800" role="alert"></p>

            <section data-booking-step class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 tabindex="-1" class="text-lg font-bold text-slate-900">Kendaraan</h2>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Kendaraan <span class="text-red-500">*</span></label>
                    <select name="vehicle_id" id="booking-vehicle" required
                            class="w-full cursor-pointer rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none transition focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
                        <option value="">Pilih kendaraan</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)
                                    data-odometer="{{ $vehicle->last_odometer }}"
                                    data-claimed="{{ $vehicle->serviceOrders->pluck('coupon_milestone')->join(',') }}">
                                {{ $vehicle->fullName() }} · {{ $vehicle->plate_number }}
                            </option>
                        @endforeach
                    </select>
                    @if($vehicles->isEmpty())
                        <p class="mt-1.5 text-xs font-semibold text-amber-600">Belum ada motor — daftarkan dulu di menu Daftar Kendaraan.</p>
                    @endif
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">KM Saat Ini <span class="text-red-500">*</span></label>
                    <input type="number" min="0" name="odometer" id="booking-odometer" required
                           value="{{ old('odometer') }}" placeholder="KM saat ini"
                           class="w-full rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
                </div>

                <div id="booking-coupon" class="rounded-2xl border border-slate-200 p-3 text-sm sm:col-span-2">
                    <h3 class="font-bold">Pilihan Jenis Servis</h3>
                    <label class="mt-2 flex items-center gap-2"><input type="radio" name="service_choice" value="regular" @checked(!old('free_service'))> Servis Reguler</label>
                    <label id="free-choice" class="mt-2 flex items-center gap-2"><input type="radio" name="service_choice" value="free" @checked(old('free_service'))> Klaim Servis Gratis</label>
                    <input type="hidden" name="free_service" id="free-service" value="1" disabled>
                    <label hidden id="local-model">Tipe motor
                        <select name="local_type" disabled required class="w-full rounded-xl border p-2">
                            <option value="">Pilih tipe motor</option>
                            @foreach($types as $type)
                                <option value="{{ $type->id }}" data-price="{{ $type->oil_price }}" @selected(old('local_type') == $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label hidden id="local-purchase">Tanggal pembelian jika klaim berdasarkan usia
                        <input type="date" disabled name="local_date" max="{{ now()->toDateString() }}" value="{{ old('local_date') }}" class="w-full rounded-xl border p-2">
                    </label>
                    <label id="claim-selector" class="mt-3 block" hidden>Jenis klaim
                        <select name="claim_number" id="claim-number" disabled class="mt-1 w-full rounded-xl border p-2"></select>
                    </label>
                    <label id="oil-selector" class="mt-2 flex items-center gap-2" hidden><input type="checkbox" name="claim_oil" value="1" @checked(old('claim_oil')) disabled> Beli oli <span id="oil-price"></span></label>
                    <p id="claim-note" class="mt-2 text-xs text-slate-600">Pilih kendaraan untuk melihat klaim.</p>
                    @error('claim_number')<p class="text-red-700">{{ $message }}</p>@enderror
                </div>

            </section>

            <section data-booking-step class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 tabindex="-1" class="text-lg font-bold text-slate-900">Jadwal dan lokasi</h2>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Tanggal Booking Servis <span class="text-red-500">*</span></label>
                    <input type="date" name="booking_date" id="booking-date" required
                           min="{{ date('Y-m-d') }}" value="{{ old('booking_date', date('Y-m-d')) }}"
                           class="w-full rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
                    <p class="mt-1 text-[11px] text-slate-400">Tentukan jadwal servis yang diinginkan (bisa hari ini atau hari berikutnya).</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Lokasi Service</label>
                    <select name="location_type" id="booking-location"
                            class="w-full cursor-pointer rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none transition focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">
                        <option value="onsite" @selected(old('location_type', 'onsite') === 'onsite')>Service di Bengkel</option>
                        <option value="offsite" @selected(old('location_type') === 'offsite')>Service Panggilan (Home Service)</option>
                    </select>
                </div>

            </section>

            <section data-booking-step class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 tabindex="-1" class="text-lg font-bold text-slate-900">Faktur pajak</h2>
                <div class="sm:col-span-2 rounded-2xl border border-slate-200/80 bg-slate-50 p-4">
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Kebutuhan Faktur Pajak <span class="text-red-500">*</span></label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 text-xs font-semibold text-slate-700 transition hover:border-lime-400 has-[:checked]:border-lime-500 has-[:checked]:bg-lime-50/50">
                            <input type="radio" name="need_tax_invoice" value="0" @checked(old('need_tax_invoice', '0') === '0') class="h-4 w-4 text-lime-500 focus:ring-lime-400">
                            <div>
                                <span class="block text-slate-900 font-bold">Tidak Menggunakan Faktur Pajak</span>
                                <span class="text-[11px] text-slate-400 font-normal">Kuitansi / invoice standar bengkel</span>
                            </div>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 text-xs font-semibold text-slate-700 transition hover:border-lime-400 has-[:checked]:border-lime-500 has-[:checked]:bg-lime-50/50">
                            <input type="radio" name="need_tax_invoice" value="1" @checked(old('need_tax_invoice') === '1') class="h-4 w-4 text-lime-500 focus:ring-lime-400">
                            <div>
                                <span class="block text-slate-900 font-bold">Menggunakan Faktur Pajak</span>
                                <span class="text-[11px] text-slate-400 font-normal">Faktur pajak PPN untuk pembukuan / perusahaan</span>
                            </div>
                        </label>
                    </div>
                </div>

            </section>

            <section data-booking-step data-booking-home-step class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 tabindex="-1" class="text-lg font-bold text-slate-900">Alamat Home Service</h2>
                <div id="booking-home" class="hidden space-y-2 rounded-2xl border border-lime-200 bg-lime-50 p-4 sm:col-span-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-lime-900">Alamat Service Panggilan <span class="text-red-500">*</span></label>
                        <textarea name="offsite_address" id="booking-address" rows="2" placeholder="Alamat lengkap service"
                                  class="w-full rounded-xl border-lime-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:ring-2 focus:ring-lime-200">{{ old('offsite_address') }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-lime-900">Catatan Patokan Lokasi</label>
                        <input name="location_notes" value="{{ old('location_notes') }}" placeholder="Patokan lokasi / akses masuk"
                               class="w-full rounded-xl border-lime-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-lime-400 focus:ring-2 focus:ring-lime-200">
                    </div>
                    <p class="text-xs font-semibold text-lime-700">Biaya kunjungan ditentukan oleh Sales Adviser saat memproses booking Anda.</p>
                </div>

            </section>

            <section data-booking-step class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 tabindex="-1" class="text-lg font-bold text-slate-900">Keluhan motor</h2>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Keluhan Motor <span class="text-red-500">*</span></label>
                    <textarea name="customer_complaint" rows="3" required placeholder="Contoh: motor sering mati mendadak, rem depan bunyi..."
                              class="w-full rounded-2xl border-slate-200 bg-slate-50 px-3.5 py-3 text-sm outline-none transition focus:border-lime-400 focus:bg-white focus:ring-2 focus:ring-lime-200">{{ old('customer_complaint') }}</textarea>
                </div>
            </section>

            <section data-booking-step class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 tabindex="-1" class="text-lg font-bold text-slate-900">Voucher Promo</h2>
                <label class="block text-sm font-semibold">Kode promo (opsional)
                    <input id="promo-code" name="promo_code" maxlength="32" value="{{ old('promo_code') }}" autocomplete="off" autocapitalize="characters"
                           placeholder="Masukkan kode voucher" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-base uppercase">
                </label>
                <p class="text-xs text-slate-600">Voucher mencakup pengecekan dan satu oli standar gratis untuk booking di bengkel. Voucher dipakai sebagai layanan tersendiri.</p>
                @error('promo_code')
                    <p class="text-sm text-rose-700">{{ $message }}</p>
                @enderror

            </section>

            <section data-booking-step data-booking-services class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 tabindex="-1" class="text-lg font-bold text-slate-900">Pilih layanan servis</h2>
                <p class="mb-2 text-xs text-slate-400">Pilih layanan servis yang dibutuhkan pada kendaraan Anda. Estimasi biaya akhir akan dikonfirmasi lewat lembar estimasi oleh Sales Adviser.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @forelse($pricelists->groupBy('category') as $rows)
                        @foreach($rows->chunk(3) as $servicePage)
                        <div data-service-page class="rounded-2xl border border-slate-200/80 bg-slate-50 p-2.5 sm:col-span-2">
                            <div class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $rows->first()->categoryLabel() }}</div>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach($servicePage as $pricelist)
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200/80 bg-white p-2.5 text-xs text-slate-700 transition hover:border-lime-400 hover:ring-2 hover:ring-lime-100">
                                        <input type="checkbox" name="requested_services[]" value="{{ $pricelist->id }}"
                                               @checked(in_array((string) $pricelist->id, array_map('strval', old('requested_services', []))))
                                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-lime-500 focus:ring-lime-400">
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-bold text-slate-900 text-[13px]">{{ $pricelist->service_name }}</span>
                                            <span class="block text-[11px] text-slate-400 mt-0.5">Estimasi acuan: Rp {{ number_format($pricelist->price) }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    @empty
                        <p class="text-sm text-slate-600">Belum ada layanan yang tersedia.</p>
                    @endforelse
                </div>
                <div id="booking-catalog-nav" class="hidden flex-wrap items-center justify-between gap-2 text-sm">
                    <button type="button" id="booking-catalog-prev" class="rounded-lg border border-slate-200 px-2 py-2 disabled:opacity-40">‹ Sebelumnya</button>
                    <span id="booking-catalog-page" aria-live="polite"></span>
                    <button type="button" id="booking-catalog-next" class="rounded-lg border border-slate-200 px-2 py-2 disabled:opacity-40">Lainnya ›</button>
                </div>
                <p id="booking-services-count" class="text-xs font-semibold text-slate-600" aria-live="polite"></p>
                @error('requested_services')
                    <p class="mt-1.5 text-xs font-semibold text-red-500">{{ $message }}</p>
                @enderror
            </section>

            <section data-booking-step class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 tabindex="-1" class="text-lg font-bold text-slate-900">Foto STNK kendaraan</h2>

                <div data-photo-group class="flex flex-col sm:flex-row gap-2">
                    <input type="file" accept="image/*" capture="environment" id="stnk-camera-input" class="hidden" onchange="if (this.files.length) { const target = document.getElementById('stnk-file-input'); target.files = this.files; target.dispatchEvent(new Event('change')); }">
                    <input type="file" name="stnk_photo" accept="image/png,image/jpeg,image/webp" id="stnk-file-input" required
                           class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-lime-300">
                    <button type="button" onclick="document.getElementById('stnk-camera-input').click()"
                            class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-100">
                        <i data-lucide="camera" class="h-4 w-4 text-indigo-600"></i> Ambil Foto Kamera
                    </button>
                </div>
                <p class="mt-1 text-[11px] text-slate-400">Pilih dari galeri atau klik "Ambil Foto Kamera" langsung dari HP. Foto JPG, PNG, atau WebP akan disiapkan otomatis sebelum dikirim.</p>
                @error('stnk_photo')
                    <p class="mt-1 text-xs font-semibold text-red-500">{{ $message }}</p>
                @enderror
            </section>

            <div class="sticky bottom-[calc(3.75rem+env(safe-area-inset-bottom))] z-40 mt-3 grid w-full auto-cols-fr grid-flow-col gap-2 rounded-xl border border-slate-200 bg-white p-2 shadow-sm sm:bottom-0">
                <button type="button" id="booking-back" class="hidden min-h-11 min-w-0 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700">Kembali</button>
                <button type="button" id="booking-next" class="hidden min-h-11 min-w-0 rounded-xl bg-lime-300 px-3 py-2.5 text-sm font-bold text-black">Lanjut</button>
                <button type="submit" id="booking-submit" class="inline-flex min-h-11 min-w-0 items-center justify-center gap-2 rounded-xl bg-lime-300 px-5 py-2.5 text-sm font-bold text-black shadow-sm transition hover:bg-lime-400 active:scale-[.98]">
                    <i data-lucide="send" class="h-4 w-4"></i> Kirim Booking
                </button>
            </div>
    </form>
</div>

<script>
    const bookingVehicle = document.getElementById('booking-vehicle');
    const bookingOdometer = document.getElementById('booking-odometer');
    const bookingLocation = document.getElementById('booking-location');
    const bookingHome = document.getElementById('booking-home');
    const bookingAddress = document.getElementById('booking-address');
    const bookingCoupon = document.getElementById('booking-coupon');

    const purchases = @js($purchases);
    const freeChoice = bookingCoupon.querySelector('[value="free"]');
    const regularChoice = bookingCoupon.querySelector('[value="regular"]');
    const freeService = document.getElementById('free-service');
    const claimNumber = document.getElementById('claim-number');
    const claimSelector = document.getElementById('claim-selector');
    const oilSelector = document.getElementById('oil-selector');
    const oilInput = oilSelector.querySelector('input');
    const promoCode = document.getElementById('promo-code');
    const model = document.querySelector('[name="local_type"]');
    const purchaseDate = document.querySelector('[name="local_date"]');
    const syncServiceMode = () => {
        const info = purchases[bookingVehicle.value];
        model.disabled = model.parentElement.hidden = !freeChoice.checked || !!info?.name;
        purchaseDate.disabled = purchaseDate.parentElement.hidden = !freeChoice.checked || !!info?.date;
        claimNumber.required = freeChoice.checked;
        freeService.disabled = !freeChoice.checked;
        claimNumber.disabled = !freeChoice.checked;
        promoCode.disabled = freeChoice.checked;
        claimSelector.hidden = !freeChoice.checked;
        oilSelector.hidden = !freeChoice.checked || claimNumber.value === '1';
        oilInput.disabled = oilSelector.hidden;
        document.querySelectorAll('[name="requested_services[]"]').forEach(choice => {
            choice.disabled = freeChoice.checked || Boolean(promoCode.value.trim());
        });
    };
    freeChoice.addEventListener('change', syncServiceMode);
    regularChoice.addEventListener('change', syncServiceMode);
    claimNumber.addEventListener('change', syncServiceMode);
    promoCode.addEventListener('input', syncServiceMode);
    const updateCoupon = () => {
        const purchase = purchases[bookingVehicle.value];
        const km = Number(bookingOdometer.value);
        const current = new Date();
        const selected = claimNumber.value;
        const old = @js(old('claim_number'));
        const options = purchase ? [[1,1,1000],[2,3,3000],[3,6,6000]].filter(([number, months, distance]) => {
            const date = purchase.date || purchaseDate.value;
            if (!date) return !purchase.used.includes(number) && km >= distance;
            const [year, month, day] = date.split('-').map(Number);
            const endDay = new Date(year, month - 1 + months + 1, 0).getDate();
            const due = new Date(year, month - 1 + months, Math.min(day, endDay));
            return !purchase.used.includes(number) && (km >= distance || current >= due);
        }) : [];
        claimNumber.innerHTML = '';
        options.forEach(([number, months, distance]) => {
            const option = new Option(`Servis Gratis ${number} · ${months} bulan / ${distance.toLocaleString('id-ID')} km`, number);
            claimNumber.add(option);
        });
        if ([...claimNumber.options].some(option => option.value === (selected || String(old)))) claimNumber.value = selected || String(old);
        if (!options.length) claimNumber.add(new Option('Belum memenuhi usia atau kilometer', ''));
        freeChoice.disabled = !purchase || purchase.used.length >= 3;
        if (freeChoice.disabled) regularChoice.checked = true;
        document.getElementById('claim-note').textContent = !purchase ? 'Pilih kendaraan.' : freeChoice.disabled ? 'Semua klaim sudah digunakan.' : options.length ? 'Jasa gratis. Oli gratis pada servis pertama.' : 'Isi tanggal pembelian atau kilometer. Batas klaim 1, 3, 6 bulan atau 1.000, 3.000, 6.000 km.';
        const price = purchase?.oil_price ?? model.selectedOptions[0]?.dataset.price;
        document.getElementById('oil-price').textContent = price != null ? 'Rp '+Number(price).toLocaleString('id-ID') : '';
        syncServiceMode();
    };
    model.addEventListener('change', updateCoupon);
    purchaseDate.addEventListener('change', updateCoupon);
    bookingVehicle.addEventListener('change', () => {
        model.value = purchaseDate.value = '';
        bookingOdometer.value = bookingVehicle.selectedOptions[0]?.dataset.odometer || '';
        updateCoupon();
    });
    bookingOdometer.addEventListener('input', updateCoupon);
    bookingLocation.addEventListener('change', () => {
        const offsite = bookingLocation.value === 'offsite';
        bookingHome.classList.toggle('hidden', !offsite);
        bookingAddress.required = offsite;
    });

    const presetVehicle = new URLSearchParams(location.search).get('vehicle_id');
    if (presetVehicle && !@js(session()->hasOldInput('vehicle_id'))) {
        bookingVehicle.value = presetVehicle;
        bookingVehicle.dispatchEvent(new Event('change'));
    }
    updateCoupon();
    bookingLocation.dispatchEvent(new Event('change'));
    const bookingForm = document.getElementById('booking-form');
    const bookingSteps = Array.from(bookingForm.querySelectorAll('[data-booking-step]'));
    const bookingBack = document.getElementById('booking-back');
    const bookingNext = document.getElementById('booking-next');
    const bookingSubmit = document.getElementById('booking-submit');
    const bookingProgress = document.getElementById('booking-progress');
    const bookingStepError = document.getElementById('booking-step-error');
    const serviceChoices = Array.from(bookingForm.querySelectorAll('[name="requested_services[]"]'));
    const servicePages = Array.from(bookingForm.querySelectorAll('[data-service-page]'));
    const catalogPrev = document.getElementById('booking-catalog-prev');
    const catalogNext = document.getElementById('booking-catalog-next');
    let activeStep = bookingSteps[0];
    let catalogPage = 0;

    const availableSteps = () => bookingSteps.filter((step) =>
        (!step.hasAttribute('data-booking-home-step') || bookingLocation.value === 'offsite') &&
        !(freeChoice.checked && step.contains(promoCode)) &&
        !((freeChoice.checked || promoCode.value.trim()) && step.hasAttribute('data-booking-services'))
    );

    function showBookingStep(step, focusHeading = true) {
        const steps = availableSteps();
        const index = steps.indexOf(step);
        activeStep = step;
        bookingSteps.forEach((section) => { section.hidden = section !== step; });
        bookingBack.classList.toggle('hidden', index === 0);
        bookingNext.classList.toggle('hidden', index === steps.length - 1);
        bookingSubmit.hidden = index !== steps.length - 1;
        bookingProgress.textContent = 'Langkah ' + (index + 1) + ' dari ' + steps.length;
        bookingStepError.classList.add('hidden');
        if (focusHeading) {
            window.scrollTo(0, 0);
            step.querySelector('h2').focus({ preventScroll: true });
        }
    }

    function showCatalogPage(index) {
        catalogPage = index;
        servicePages.forEach((page, pageIndex) => { page.hidden = pageIndex !== index; });
        catalogPrev.disabled = index === 0;
        catalogNext.disabled = index >= servicePages.length - 1;
        document.getElementById('booking-catalog-page').textContent = (index + 1) + ' / ' + servicePages.length;
    }

    const updateServicesCount = () => {
        document.getElementById('booking-services-count').textContent =
            serviceChoices.filter((input) => input.checked).length + ' layanan dipilih';
    };
    serviceChoices.forEach((input) => input.addEventListener('change', updateServicesCount));
    updateServicesCount();
    if (servicePages.length > 1) {
        const catalogNav = document.getElementById('booking-catalog-nav');
        catalogNav.classList.replace('hidden', 'flex');
        catalogPrev.addEventListener('click', () => showCatalogPage(catalogPage - 1));
        catalogNext.addEventListener('click', () => showCatalogPage(catalogPage + 1));
        showCatalogPage(0);
    }

    function validateBookingStep(step) {
        const invalid = step.querySelector(':invalid');
        const missingService = step.hasAttribute('data-booking-services') &&
            !document.getElementById('promo-code').value.trim() && !serviceChoices.some((input) => input.checked);

        if (!invalid && !missingService) return true;

        if (step !== activeStep) showBookingStep(step);
        if (invalid) {
            invalid.reportValidity();
        } else {
            bookingStepError.textContent = 'Pilih minimal satu layanan servis sebelum melanjutkan.';
            bookingStepError.classList.remove('hidden');
        }
        return false;
    }

    bookingBack.addEventListener('click', () => {
        const steps = availableSteps();
        showBookingStep(steps[steps.indexOf(activeStep) - 1]);
    });
    bookingNext.addEventListener('click', () => {
        if (validateBookingStep(activeStep)) {
            const steps = availableSteps();
            showBookingStep(steps[steps.indexOf(activeStep) + 1]);
        }
    });
    bookingForm.addEventListener('submit', (event) => {
        if (activeStep !== availableSteps().at(-1)) {
            event.preventDefault();
            bookingNext.click();
        } else if (!availableSteps().every(validateBookingStep)) {
            event.preventDefault();
        }
    });

    const errorFields = @js(array_keys($errors->getMessages()));
    const firstErrorStep = availableSteps().find((step) =>
        Array.from(step.querySelectorAll('[name]')).some((field) =>
            errorFields.some((name) => name.split('.')[0] === field.name.replace(/\[\]$/, ''))
        )
    );
    bookingForm.noValidate = true;
    showBookingStep(firstErrorStep || activeStep, false);

    if (window.lucide) lucide.createIcons();
</script>
<script src="{{ asset('image-uploads.js') }}" defer></script>
@endsection
