@extends('layouts.app')

@section('title', 'Buat Laporan Kerusakan Jalan — ROVIX')
@section('header', 'Formulir Pengaduan Kerusakan Jalan')
@section('subheader', 'Unggah bukti foto kerusakan jalan, tentukan titik koordinat GPS akurat, dan validasi citra berbasis AI Vision')

@section('content')
<div class="w-full space-y-4">
    <!-- Navigasi Kembali -->
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('warga.reports.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#101010] font-medium transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Riwayat Laporan</span>
        </a>
    </div>

    <!-- Alert Notifikasi Error Validasi Global (jika ada) -->
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-[13px]">
            <div class="flex items-center gap-2 font-medium mb-1">
                <svg class="w-4 h-4 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>Mohon periksa kembali isian formulir:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-[12px] text-red-800">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('warga.reports.store') }}" method="POST" enctype="multipart/form-data" id="reportForm">
        @csrf

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <!-- KOLOM KIRI (7 Kolom): FOTO BUKTI, KATEGORI & DESKRIPSI -->
            <div class="xl:col-span-7 space-y-5">
                <!-- 1. KOTAK UNGGAH FOTO BUKTI & VALIDASI AI -->
                <div class="rovix-card p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-[#1E3A8A] text-white flex items-center justify-center font-mono-tech text-[12px] font-medium">1</span>
                            <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Foto Bukti Kerusakan Jalan</h3>
                            <span class="text-red-500 font-medium text-[13px]">*</span>
                        </div>
                        <div class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#EFF6FF] text-[#1E3A8A] text-[12px] font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>
                            <span>AI Vision Siap</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
                        <!-- Dropzone Input File -->
                        <div class="flex flex-col">
                            <label for="photoInput"
                                id="dropzoneLabel"
                                class="flex-1 flex flex-col items-center justify-center border-2 border-dashed border-slate-200 hover:border-[#1E3A8A] rounded-2xl p-6 bg-slate-50/60 hover:bg-[#EFF6FF]/40 cursor-pointer transition text-center group min-h-[210px]">
                                <div class="w-11 h-11 rounded-2xl bg-white text-[#1E3A8A] group-hover:bg-[#1E3A8A] group-hover:text-white flex items-center justify-center mb-3 shadow-sm transition">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                </div>
                                <p class="font-medium text-[13px] text-[#101010]">
                                    Klik untuk memilih foto atau seret ke sini
                                </p>
                                <p class="text-[12px] text-slate-500 mt-1">
                                    JPG, JPEG, PNG, atau WEBP (Maks. 10 MB)
                                </p>
                                <span class="mt-3.5 px-4 py-1.5 bg-[#1E3A8A] group-hover:bg-[#172554] text-white text-[12px] font-medium rounded-full shadow-sm transition">
                                    Pilih Berkas Foto
                                </span>
                                <input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden" required>
                            </label>

                            @error('photo')
                                <p class="text-red-600 text-[12px] mt-1.5 font-medium">{{ $message }}</p>
                            @enderror
                            @error('foto')
                                <p class="text-red-600 text-[12px] mt-1.5 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Pratinjau Foto & Info AI -->
                        <div class="flex flex-col justify-between gap-3">
                            <div id="previewContainer" class="hidden">
                                <p class="text-[13px] font-medium text-[#101010] mb-1.5 flex items-center justify-between">
                                    <span>Pratinjau Citra:</span>
                                    <span id="fileSizeBadge" class="text-[12px] font-mono-tech text-slate-500"></span>
                                </p>
                                <div class="relative w-full h-[155px] rounded-2xl overflow-hidden border border-slate-200 bg-slate-100">
                                    <img id="imagePreview" src="#" alt="Pratinjau Foto" class="w-full h-full object-cover">
                                    <button type="button" id="removePhotoBtn"
                                        class="absolute top-2.5 right-2.5 p-1.5 bg-slate-900/70 hover:bg-red-600 text-white rounded-full transition"
                                        title="Hapus foto">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div id="placeholderPreview" class="flex-1 min-h-[140px] rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 flex flex-col items-center justify-center text-center p-4">
                                <svg class="w-7 h-7 text-slate-300 mb-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                <p class="text-[13px] font-medium text-slate-500">Belum ada foto yang dipilih</p>
                                <p class="text-[12px] text-slate-400 mt-0.5">Pastikan fokus pada kerusakan jalan</p>
                            </div>

                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70 text-[12px] leading-[18px] text-slate-600 flex items-start gap-2">
                                <svg class="w-4 h-4 text-slate-500 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                <div>
                                    <span class="font-medium text-[#101010]">Verifikasi AI ROVIX:</span>
                                    Sistem memindai keabsahan kerusakan jalan & menyaring spam sebelum dikirim ke Dinas PU.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. KLASIFIKASI KATEGORI, WILAYAH & DESKRIPSI -->
                <div class="rovix-card p-5 sm:p-6 space-y-5">
                    <div class="flex items-center gap-2.5 pb-3.5 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-[#1E3A8A] text-white flex items-center justify-center font-mono-tech text-[12px] font-medium">2</span>
                        <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Klasifikasi & Detail Kerusakan</h3>
                        <span class="text-red-500 font-medium text-[13px]">*</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Dropdown Kategori Kerusakan -->
                        <div>
                            <label for="category_id" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                                Jenis Kerusakan Jalan <span class="text-red-500">*</span>
                            </label>
                            <select name="category_id" id="category_id" required
                                class="w-full px-3.5 py-2.5 text-[13px] leading-5 bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 text-[#101010] transition">
                                <option value="">-- Pilih Jenis Kerusakan --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->category_name }} (Tingkat Bahaya: Level {{ $cat->severity_level }}/5)
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[12px] text-slate-500 mt-1">
                                Mempengaruhi prioritas disposisi SPK perbaikan.
                            </p>
                            @error('category_id')
                                <p class="text-red-600 text-[12px] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Dropdown Wilayah Kecamatan -->
                        <div>
                            <label for="district_id" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                                Wilayah Kecamatan <span class="text-red-500">*</span>
                            </label>
                            <select name="district_id" id="district_id" required
                                class="w-full px-3.5 py-2.5 text-[13px] leading-5 bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 text-[#101010] transition">
                                <option value="">-- Pilih Wilayah Kecamatan --</option>
                                @foreach($districts as $dis)
                                    <option value="{{ $dis->id }}" {{ (old('district_id', $user->district_id) == $dis->id) ? 'selected' : '' }}>
                                        {{ $dis->name }} [Kode: {{ $dis->city_code }}]
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[12px] text-slate-500 mt-1">
                                Kecamatan tempat objek kerusakan jalan berada.
                            </p>
                            @error('district_id')
                                <p class="text-red-600 text-[12px] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Deskripsi Detail & Patokan Lokasi -->
                    <div class="pt-4 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="description" class="block text-[13px] font-medium text-[#101010]">
                                Uraian Kerusakan Jalan & Patokan Lokasi <span class="text-red-500">*</span>
                            </label>
                            <span id="charCounter" class="text-[12px] font-mono-tech text-slate-400">0 / 1000 karakter (min. 10)</span>
                        </div>
                        <textarea name="description" id="description" rows="4" required minlength="10" maxlength="1000"
                            placeholder="Contoh: Lubang jalan berdiameter ±60 cm dengan kedalaman 10 cm di depan minimarket dekat pertigaan jalan. Sangat membahayakan pengendara motor khususnya saat malam hari atau hujan tergenang air..."
                            class="w-full px-3.5 py-3 text-[13px] leading-5 bg-white border border-slate-200 rounded-2xl focus:outline-none focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 text-[#101010] placeholder:text-slate-400 transition">{{ old('description') }}</textarea>
                        <p class="text-[12px] text-slate-500 mt-1.5">
                            Sebutkan estimasi dimensi kerusakan serta patokan landmark terdekat agar regu teknis lapangan cepat menemukan lokasi.
                        </p>
                        @error('description')
                            <p class="text-red-600 text-[12px] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                        @error('deskripsi')
                            <p class="text-red-600 text-[12px] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN (5 Kolom, Sticky): PETA GIS, KOORDINAT & AKSI SUBMIT -->
            <div class="xl:col-span-5 space-y-5 xl:sticky xl:top-20">
                <!-- 3. TITIK KOORDINAT SPASIAL & PETA GIS LEAFLET -->
                <div class="rovix-card p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3.5 mb-3.5 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-[#1E3A8A] text-white flex items-center justify-center font-mono-tech text-[12px] font-medium">3</span>
                            <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Titik Koordinat Lokasi</h3>
                            <span class="text-red-500 font-medium text-[13px]">*</span>
                        </div>
                        <button type="button" id="btnDetectGPS"
                            class="px-3 py-1.5 bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium rounded-full transition flex items-center gap-1.5 shadow-sm">
                            <svg class="w-3.5 h-3.5 text-[#F59E0B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                            <span id="btnGpsText">Gunakan GPS Saya</span>
                        </button>
                    </div>

                    <p class="text-[13px] leading-5 text-slate-500 mb-3">
                        Klik pada peta atau geser pin untuk menandai titik kerusakan jalan secara presisi.
                    </p>

                    <div id="mapPicker" class="w-full h-72 rounded-2xl border border-slate-200 overflow-hidden z-10"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3.5">
                        <div>
                            <label for="latitude" class="block text-[13px] font-medium text-[#101010] mb-1">
                                Latitude <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-mono text-[10px] font-semibold">LAT</span>
                                <input type="number" step="any" name="latitude" id="latitude"
                                    value="{{ old('latitude', -6.30720000) }}" required
                                    class="w-full pl-10 pr-3 py-2 text-[13px] font-mono-tech bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 text-[#101010] transition">
                            </div>
                            @error('latitude')
                                <p class="text-red-600 text-[12px] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="longitude" class="block text-[13px] font-medium text-[#101010] mb-1">
                                Longitude <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-mono text-[10px] font-semibold">LNG</span>
                                <input type="number" step="any" name="longitude" id="longitude"
                                    value="{{ old('longitude', 106.83980000) }}" required
                                    class="w-full pl-10 pr-3 py-2 text-[13px] font-mono-tech bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 text-[#101010] transition">
                            </div>
                            @error('longitude')
                                <p class="text-red-600 text-[12px] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- 4. KONFIRMASI & TOMBOL KIRIM -->
                <div class="rovix-card p-5 space-y-3.5">
                    <p class="text-[13px] text-slate-600 leading-5">
                        Dengan menekan kirim, Anda menyatakan data foto, lokasi, dan deskripsi kerusakan jalan adalah benar.
                    </p>
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('warga.reports.index') }}"
                            class="px-4 py-2 rounded-full text-[12px] font-medium bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-center transition">
                            Batal
                        </a>
                        <button type="submit" id="btnSubmitReport"
                            class="flex-1 px-5 py-2 rounded-full text-[12px] font-medium bg-[#1E3A8A] hover:bg-[#172554] text-white transition flex items-center justify-center gap-2 shadow-sm">
                            <svg id="submitIcon" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            <span id="submitText">Kirim Aduan & Validasi AI</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Script Interaktif Leaflet GIS, Pratinjau Foto, & Deteksi GPS -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // --- 1. PREVIEW FOTO UPLOAD ---
        const photoInput = document.getElementById('photoInput');
        const previewContainer = document.getElementById('previewContainer');
        const placeholderPreview = document.getElementById('placeholderPreview');
        const imagePreview = document.getElementById('imagePreview');
        const fileSizeBadge = document.getElementById('fileSizeBadge');
        const removePhotoBtn = document.getElementById('removePhotoBtn');

        if (photoInput) {
            photoInput.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (file) {
                    // Validasi batas ukuran client 10MB
                    if (file.size > 10 * 1024 * 1024) {
                        rovixAlert('Ukuran foto melebihi batas maksimal 10 MB. Silakan pilih foto dengan ukuran lebih kecil.', { title: 'Ukuran Foto Terlalu Besar', tone: 'danger' });
                        photoInput.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function (event) {
                        imagePreview.src = event.target.result;
                        previewContainer.classList.remove('hidden');
                        placeholderPreview.classList.add('hidden');
                        const sizeKB = (file.size / 1024).toFixed(1);
                        fileSizeBadge.textContent = `${file.name} (${sizeKB} KB)`;
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        if (removePhotoBtn) {
            removePhotoBtn.addEventListener('click', function () {
                photoInput.value = '';
                imagePreview.src = '#';
                previewContainer.classList.add('hidden');
                placeholderPreview.classList.remove('hidden');
                fileSizeBadge.textContent = '';
            });
        }

        // --- 2. HITUNG KARAKTER DESKRIPSI ---
        const descInput = document.getElementById('description');
        const charCounter = document.getElementById('charCounter');
        if (descInput && charCounter) {
            const updateCount = () => {
                const len = descInput.value.length;
                charCounter.textContent = `${len} / 1000 karakter (min. 10)`;
                charCounter.className = len >= 10 ? 'text-[10px] font-mono-tech text-[#1E3A8A] font-medium' : 'text-[10px] font-mono-tech text-[#D97706]';
            };
            descInput.addEventListener('input', updateCount);
            updateCount();
        }

        // --- 3. PETA INTERAKTIF GIS LEAFLET & GPS PICKER ---
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');

        const initLat = parseFloat(latInput.value) || -6.30720000;
        const initLng = parseFloat(lngInput.value) || 106.83980000;

        const map = L.map('mapPicker', {
            center: [initLat, initLng],
            zoom: 14,
            zoomControl: true,
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors | ROVIX GIS'
        }).addTo(map);

        // Custom Icon Pin Infrastructure Navy & Safety Amber
        const customIcon = L.divIcon({
            className: 'custom-pin',
            html: `
                <div style="background-color: #1E3A8A; width: 28px; height: 28px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 2px 6px rgba(0,0,0,0.35);">
                    <div style="background-color: #F59E0B; width: 8px; height: 8px; border-radius: 50%;"></div>
                </div>
            `,
            iconSize: [28, 28],
            iconAnchor: [14, 28],
            popupAnchor: [0, -28]
        });

        let marker = L.marker([initLat, initLng], {
            draggable: true,
            icon: customIcon
        }).addTo(map);

        marker.bindPopup('<strong style="font-family:sans-serif;font-size:12px;">Lokasi Kerusakan Jalan</strong><br><span style="font-size:11px;font-family:monospace;">Geser pin atau klik peta untuk ubah titik</span>').openPopup();

        function updateInputs(lat, lng) {
            latInput.value = parseFloat(lat).toFixed(8);
            lngInput.value = parseFloat(lng).toFixed(8);
        }

        marker.on('dragend', function (e) {
            const coord = e.target.getLatLng();
            updateInputs(coord.lat, coord.lng);
        });

        map.on('click', function (e) {
            marker.setLatLng(e.latlng);
            updateInputs(e.latlng.lat, e.latlng.lng);
            map.panTo(e.latlng);
        });

        // Sinkronisasi input teks manual ke peta
        [latInput, lngInput].forEach(inp => {
            inp.addEventListener('change', function () {
                const lat = parseFloat(latInput.value);
                const lng = parseFloat(lngInput.value);
                if (!isNaN(lat) && !isNaN(lng)) {
                    marker.setLatLng([lat, lng]);
                    map.panTo([lat, lng]);
                }
            });
        });

        // --- 4. GEOLOCATION API DENGAN TOMBOL GPS ---
        const btnGPS = document.getElementById('btnDetectGPS');
        const btnGpsText = document.getElementById('btnGpsText');

        if (btnGPS) {
            btnGPS.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    rovixAlert('Peramban Anda tidak mendukung deteksi lokasi GPS otomatis.', { title: 'GPS Tidak Didukung', tone: 'warning' });
                    return;
                }

                btnGpsText.textContent = 'Mendeteksi GPS...';
                btnGPS.disabled = true;

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        const userLat = position.coords.latitude;
                        const userLng = position.coords.longitude;

                        marker.setLatLng([userLat, userLng]);
                        map.setView([userLat, userLng], 16);
                        updateInputs(userLat, userLng);
                        marker.openPopup();

                        btnGpsText.textContent = 'GPS Terkunci';
                        btnGPS.classList.remove('bg-[#1E3A8A]', 'hover:bg-[#172554]');
                        btnGPS.classList.add('bg-[#172554]');

                        setTimeout(() => {
                            btnGpsText.textContent = 'Gunakan GPS Saya';
                            btnGPS.classList.remove('bg-[#172554]');
                            btnGPS.classList.add('bg-[#1E3A8A]', 'hover:bg-[#172554]');
                            btnGPS.disabled = false;
                        }, 3000);
                    },
                    function (error) {
                        rovixAlert('Gagal mendeteksi koordinat GPS: ' + error.message + '. Silakan klik langsung titik lokasi pada peta.', { title: 'Deteksi GPS Gagal', tone: 'warning' });
                        btnGpsText.textContent = 'Gunakan GPS Saya Saat Ini';
                        btnGPS.disabled = false;
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            });
        }

        // --- 5. INDIKATOR LOADING SAAT SUBMIT FORM ---
        const form = document.getElementById('reportForm');
        const btnSubmit = document.getElementById('btnSubmitReport');
        const submitText = document.getElementById('submitText');
        const submitIcon = document.getElementById('submitIcon');

        if (form && btnSubmit) {
            form.addEventListener('submit', function () {
                btnSubmit.disabled = true;
                btnSubmit.classList.add('opacity-75', 'cursor-not-allowed');
                submitText.textContent = 'Memvalidasi AI & Mengirim Laporan...';
                if (submitIcon) {
                    submitIcon.innerHTML = '<circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" fill="none" stroke-dasharray="31.4 31.4" class="animate-spin" />';
                }
            });
        }

        // Invalidate map size saat window resize
        window.addEventListener('resize', () => map.invalidateSize());
    });
</script>
@endsection

