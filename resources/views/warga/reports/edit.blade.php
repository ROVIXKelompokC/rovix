@extends('layouts.app')

@section('title', 'Edit Laporan ' . $report->ticket_code . ' — ROVIX')
@section('header', 'Edit Laporan Kerusakan Jalan: ' . $report->ticket_code)
@section('subheader', 'Perbarui deskripsi, kategori, patokan lokasi, titik koordinat peta, atau foto bukti selama laporan masih menunggu verifikasi')

@section('content')
<div class="max-w-4xl mx-auto">
    <!-- Breadcrumb & Navigasi Cepat -->
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-xs min-w-0">
            <a href="{{ route('warga.reports.show', $report->id) }}" class="inline-flex items-center gap-1.5 text-[#263B36] hover:text-[#C76B45] font-semibold transition">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Kembali ke Detail Tiket</span>
            </a>
            <span class="text-[#353A37]/40">/</span>
            <span class="font-mono-tech font-bold text-[#C76B45] truncate">{{ $report->ticket_code }}</span>
        </div>
        <span class="text-[11px] font-mono-tech text-[#353A37]/70">Edit Laporan Warga (SCRUM-54)</span>
    </div>

    <!-- Banner Informasi Status Menunggu Verifikasi -->
    <div class="mb-4 p-3.5 rounded-lg bg-[#F4F1EA] border border-[#C76B45]/35 flex items-start gap-3 shadow-sm">
        <div class="w-7 h-7 rounded-full bg-[#C76B45]/15 text-[#C76B45] flex items-center justify-center shrink-0 mt-0.5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        </div>
        <div class="min-w-0 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-bold text-[#263B36]">Mode Perbaikan Data Aduan</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono-tech font-bold uppercase bg-[#C76B45]/20 text-[#C76B45] border border-[#C76B45]/30">
                    Menunggu Verifikasi
                </span>
            </div>
            <p class="text-[11px] text-[#353A37]/80 mt-0.5 leading-relaxed">
                Laporan ini belum diverifikasi Admin Dinas PU sehingga Anda masih dapat memperbaiki deskripsi, patokan lokasi, kategori, titik koordinat, maupun mengganti foto bukti.
            </p>
        </div>
    </div>

    <!-- Alert Notifikasi Error Validasi Global -->
    @if($errors->any())
        <div class="mb-4 p-4 rounded-lg bg-red-50 border-l-4 border-red-500 text-red-900 text-xs shadow-sm">
            <div class="flex items-center gap-2 font-bold mb-1">
                <svg class="w-4 h-4 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>Mohon periksa kembali isian formulir:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-[11px] text-red-800">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('warga.reports.update', $report->id) }}" method="POST" enctype="multipart/form-data" id="editReportForm" class="space-y-4">
        @csrf
        @method('PUT')

        <!-- 1. FOTO BUKTI KERUSAKAN JALAN (OPSIONAL GANTI) -->
        <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 sm:p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#263B36]/10 pb-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-[#263B36] text-white flex items-center justify-center font-mono-tech text-xs font-bold shrink-0">1</span>
                    <h3 class="font-bold text-[#263B36] text-sm tracking-tight">Foto Bukti Kerusakan Jalan</h3>
                    <span class="px-2 py-0.5 rounded bg-[#263B36]/10 text-[#263B36] text-[10px] font-mono-tech font-semibold">Opsional Diganti</span>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-mono-tech font-bold">
                    AI Saat Ini: {{ number_format($report->ai_confidence, 1) }}%
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <!-- Foto Saat Ini / Pratinjau Baru -->
                <div>
                    <p class="text-xs font-semibold text-[#263B36] mb-1.5 flex items-center justify-between gap-2">
                        <span id="photoPreviewLabel">Foto Bukti Saat Ini:</span>
                        <span id="fileSizeBadge" class="text-[10px] font-mono-tech text-[#353A37]/70 truncate">{{ basename((string) $report->photo_url) }}</span>
                    </p>
                    <div class="relative w-full h-[200px] rounded-lg overflow-hidden border border-[#263B36]/20 bg-black/5">
                        <img id="imagePreview"
                            src="{{ $report->photo_src }}"
                            data-original-src="{{ $report->photo_src }}"
                            data-original-name="{{ basename((string) $report->photo_url) }}"
                            alt="Foto Laporan {{ $report->ticket_code }}"
                            class="w-full h-full object-cover"
                            onerror="this.onerror=null; this.src='https://placehold.co/600x400/263B36/E9E5DA?text=Foto+Kerusakan+Jalan';">
                        <button type="button" id="resetPhotoBtn"
                            class="hidden absolute top-2 right-2 px-2.5 py-1 bg-black/70 hover:bg-red-600 text-white text-[10px] font-semibold rounded transition">
                            Kembalikan Foto Lama
                        </button>
                    </div>
                </div>

                <!-- Dropzone Ganti Foto -->
                <div>
                    <label for="photoInput"
                        class="flex flex-col items-center justify-center border-2 border-dashed border-[#263B36]/30 hover:border-[#C76B45] rounded-lg p-5 bg-white/60 hover:bg-white cursor-pointer transition text-center group min-h-[200px]">
                        <div class="w-11 h-11 rounded-full bg-[#263B36]/10 group-hover:bg-[#C76B45]/15 text-[#263B36] group-hover:text-[#C76B45] flex items-center justify-center mb-2 transition">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        </div>
                        <p class="font-bold text-xs text-[#263B36] group-hover:text-[#C76B45]">
                            Klik jika ingin mengganti foto bukti
                        </p>
                        <p class="text-[11px] text-[#353A37]/70 mt-1">
                            Biarkan kosong apabila foto lama sudah sesuai (JPG, PNG, WEBP maks. 10 MB)
                        </p>
                        <span class="mt-3 px-3 py-1.5 bg-[#263B36] group-hover:bg-[#C76B45] text-white text-[11px] font-semibold rounded shadow-sm transition">
                            Pilih Foto Pengganti
                        </span>
                        <input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden">
                    </label>

                    @error('photo')
                        <p class="text-red-600 text-xs mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                    @error('foto')
                        <p class="text-red-600 text-xs mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- 2. KLASIFIKASI KATEGORI & WILAYAH KECAMATAN -->
        <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 sm:p-5 shadow-sm">
            <div class="flex items-center gap-2 border-b border-[#263B36]/10 pb-3 mb-4">
                <span class="w-6 h-6 rounded-full bg-[#263B36] text-white flex items-center justify-center font-mono-tech text-xs font-bold shrink-0">2</span>
                <h3 class="font-bold text-[#263B36] text-sm tracking-tight">Kategori & Wilayah Administrasi</h3>
                <span class="text-red-500 font-bold text-xs">*</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category_id" class="block text-xs font-bold text-[#263B36] mb-1.5">
                        Jenis Kerusakan Jalan <span class="text-red-500">*</span>
                    </label>
                    <select name="category_id" id="category_id" required
                        class="w-full px-3 py-2.5 text-xs bg-white border border-[#263B36]/25 rounded focus:outline-none focus:ring-1 focus:ring-[#C76B45] text-[#353A37]">
                        <option value="">-- Pilih Jenis Kerusakan --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (int) old('category_id', $report->category_id) === (int) $cat->id ? 'selected' : '' }}>
                                {{ $cat->category_name }} (Tingkat Bahaya: Level {{ $cat->severity_level }}/5)
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="district_id" class="block text-xs font-bold text-[#263B36] mb-1.5">
                        Wilayah Kecamatan <span class="text-red-500">*</span>
                    </label>
                    <select name="district_id" id="district_id" required
                        class="w-full px-3 py-2.5 text-xs bg-white border border-[#263B36]/25 rounded focus:outline-none focus:ring-1 focus:ring-[#C76B45] text-[#353A37]">
                        <option value="">-- Pilih Wilayah Kecamatan --</option>
                        @foreach($districts as $dis)
                            <option value="{{ $dis->id }}" {{ (int) old('district_id', $report->district_id) === (int) $dis->id ? 'selected' : '' }}>
                                {{ $dis->name }} [Kode: {{ $dis->city_code }}]
                            </option>
                        @endforeach
                    </select>
                    @error('district_id')
                        <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- 3. TITIK KOORDINAT SPASIAL & PETA GIS LEAFLET -->
        <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 sm:p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#263B36]/10 pb-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-[#263B36] text-white flex items-center justify-center font-mono-tech text-xs font-bold shrink-0">3</span>
                    <h3 class="font-bold text-[#263B36] text-sm tracking-tight">Perbaiki Titik Koordinat Lokasi (Peta GIS & GPS)</h3>
                    <span class="text-red-500 font-bold text-xs">*</span>
                </div>
                <button type="button" id="btnDetectGPS"
                    class="px-3 py-2 bg-[#263B36] hover:bg-[#1e302b] text-white text-xs font-bold rounded transition flex items-center gap-1.5 shadow-sm self-start sm:self-auto">
                    <svg class="w-3.5 h-3.5 text-[#A7B5A0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                    <span id="btnGpsText">Gunakan GPS Saya Saat Ini</span>
                </button>
            </div>

            <p class="text-[11px] text-[#353A37]/75 mb-2.5">
                Geser pin merah pada peta atau klik titik baru untuk memperbaiki koordinat lokasi kerusakan jalan.
            </p>

            <!-- FR-04: Peringatan Kedekatan Radius Laporan (< 30m Proximity Alert) -->
            <div id="proximityAlertBox" class="{{ isset($nearbyReports) && $nearbyReports->isNotEmpty() ? '' : 'hidden' }} mb-3 p-3 rounded-lg bg-amber-50 border border-amber-300 text-amber-950 text-xs">
                <div class="flex items-start gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-amber-900">Peringatan Kedekatan Lokasi (Radius 30m)</p>
                        <p id="proximityAlertList" class="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                            @if(isset($nearbyReports) && $nearbyReports->isNotEmpty())
                                Terdeteksi {{ $nearbyReports->count() }} laporan aktif berdekatan:
                                @foreach($nearbyReports as $near)
                                    <span class="font-mono-tech font-bold">{{ $near->ticket_code }}</span> ({{ number_format((float) $near->distance_meters, 1) }}m){{ !$loop->last ? ', ' : '.' }}
                                @endforeach
                                Pastikan laporan Anda bukan duplikasi di titik yang sama.
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <div id="mapPickerEdit" class="w-full h-72 sm:h-80 rounded-lg border border-[#263B36]/25 shadow-inner z-10"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                <div>
                    <label for="latitude" class="block text-xs font-bold text-[#263B36] mb-1">
                        Lintang (Latitude) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#353A37]/50 font-mono-tech text-xs">LAT</span>
                        <input type="number" step="any" name="latitude" id="latitude"
                            value="{{ old('latitude', number_format((float) $report->latitude, 8, '.', '')) }}" required
                            class="w-full pl-12 pr-3 py-2.5 text-xs font-mono-tech bg-white border border-[#263B36]/25 rounded focus:outline-none focus:ring-1 focus:ring-[#C76B45] text-[#353A37]">
                    </div>
                    @error('latitude')
                        <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="longitude" class="block text-xs font-bold text-[#263B36] mb-1">
                        Bujur (Longitude) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#353A37]/50 font-mono-tech text-xs">LNG</span>
                        <input type="number" step="any" name="longitude" id="longitude"
                            value="{{ old('longitude', number_format((float) $report->longitude, 8, '.', '')) }}" required
                            class="w-full pl-12 pr-3 py-2.5 text-xs font-mono-tech bg-white border border-[#263B36]/25 rounded focus:outline-none focus:ring-1 focus:ring-[#C76B45] text-[#353A37]">
                    </div>
                    @error('longitude')
                        <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- 4. DESKRIPSI & PATOKAN LOKASI -->
        <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 sm:p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#263B36]/10 pb-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-[#263B36] text-white flex items-center justify-center font-mono-tech text-xs font-bold shrink-0">4</span>
                    <h3 class="font-bold text-[#263B36] text-sm tracking-tight">Deskripsi Detail & Patokan Lokasi</h3>
                    <span class="text-red-500 font-bold text-xs">*</span>
                </div>
                <span id="charCounter" class="text-[10px] font-mono-tech text-[#353A37]/60">0 / 1000 karakter (min. 10)</span>
            </div>

            <div>
                <label for="description" class="block text-xs font-bold text-[#263B36] mb-1.5">
                    Uraian Kerusakan Jalan & Patokan Lokasi <span class="text-red-500">*</span>
                </label>
                <textarea name="description" id="description" rows="4" required minlength="10" maxlength="1000"
                    placeholder="Sebutkan deskripsi kerusakan jalan dan patokan lokasi terdekat secara jelas..."
                    class="w-full px-3.5 py-2.5 text-xs bg-white border border-[#263B36]/25 rounded-lg focus:outline-none focus:ring-1 focus:ring-[#C76B45] text-[#353A37]">{{ old('description', $report->description) }}</textarea>
                <p class="text-[10px] text-[#353A37]/65 mt-1">
                    Pastikan deskripsi dan patokan lokasi sudah akurat agar petugas lapangan dapat mengidentifikasi titik kerusakan dengan tepat.
                </p>
                @error('description')
                    <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                @enderror
                @error('deskripsi')
                    <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- 5. TOMBOL AKSI SIMPAN PERUBAHAN -->
        <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 flex flex-col sm:flex-row items-center justify-between gap-3 shadow-sm">
            <p class="text-[11px] text-[#353A37]/70 text-center sm:text-left">
                Waktu pembaruan terakhir akan otomatis tercatat pada sistem dan jejak audit tiket.
            </p>
            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <a href="{{ route('warga.reports.show', $report->id) }}"
                    class="flex-1 sm:flex-none px-4 py-2.5 rounded text-xs font-semibold bg-white hover:bg-[#263B36]/10 text-[#263B36] border border-[#263B36]/25 text-center transition">
                    Batal
                </a>
                <button type="submit" id="btnSubmitEdit"
                    class="flex-1 sm:flex-none px-5 py-2.5 rounded text-xs font-bold bg-[#C76B45] hover:bg-[#a95734] text-white transition flex items-center justify-center gap-2 shadow-sm">
                    <svg id="submitEditIcon" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    <span id="submitEditText">Simpan Perubahan</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // --- 1. PRATINJAU GANTI FOTO ---
        const photoInput = document.getElementById('photoInput');
        const imagePreview = document.getElementById('imagePreview');
        const photoPreviewLabel = document.getElementById('photoPreviewLabel');
        const fileSizeBadge = document.getElementById('fileSizeBadge');
        const resetPhotoBtn = document.getElementById('resetPhotoBtn');

        if (photoInput && imagePreview) {
            photoInput.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (!file) return;

                if (file.size > 10 * 1024 * 1024) {
                    alert('Ukuran foto melebihi batas maksimal 10 MB. Silakan pilih foto dengan ukuran lebih kecil.');
                    photoInput.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    imagePreview.src = event.target.result;
                    if (photoPreviewLabel) photoPreviewLabel.textContent = 'Pratinjau Foto Baru:';
                    if (fileSizeBadge) {
                        const sizeKB = (file.size / 1024).toFixed(1);
                        fileSizeBadge.textContent = `${file.name} (${sizeKB} KB)`;
                    }
                    if (resetPhotoBtn) resetPhotoBtn.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            });
        }

        if (resetPhotoBtn && imagePreview && photoInput) {
            resetPhotoBtn.addEventListener('click', function () {
                photoInput.value = '';
                imagePreview.src = imagePreview.dataset.originalSrc || '';
                if (photoPreviewLabel) photoPreviewLabel.textContent = 'Foto Bukti Saat Ini:';
                if (fileSizeBadge) fileSizeBadge.textContent = imagePreview.dataset.originalName || '';
                resetPhotoBtn.classList.add('hidden');
            });
        }

        // --- 2. HITUNG KARAKTER DESKRIPSI ---
        const descInput = document.getElementById('description');
        const charCounter = document.getElementById('charCounter');
        if (descInput && charCounter) {
            const updateCount = () => {
                const len = descInput.value.length;
                charCounter.textContent = `${len} / 1000 karakter (min. 10)`;
                charCounter.className = len >= 10
                    ? 'text-[10px] font-mono-tech text-emerald-700'
                    : 'text-[10px] font-mono-tech text-[#C76B45]';
            };
            descInput.addEventListener('input', updateCount);
            updateCount();
        }

        // --- 3. PETA INTERAKTIF GIS LEAFLET ---
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const initLat = parseFloat(latInput.value) || -6.30720000;
        const initLng = parseFloat(lngInput.value) || 106.83980000;

        const map = L.map('mapPickerEdit', {
            center: [initLat, initLng],
            zoom: 15,
            zoomControl: true,
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors | ROVIX GIS'
        }).addTo(map);

        const customIcon = L.divIcon({
            className: 'custom-pin-edit',
            html: `
                <div style="background-color: #C76B45; width: 28px; height: 28px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 2px 6px rgba(0,0,0,0.35);">
                    <div style="background-color: #ffffff; width: 8px; height: 8px; border-radius: 50%;"></div>
                </div>
            `,
            iconSize: [28, 28],
            iconAnchor: [14, 28],
            popupAnchor: [0, -28]
        });

        const marker = L.marker([initLat, initLng], {
            draggable: true,
            icon: customIcon
        }).addTo(map);

        marker.bindPopup('<strong style="font-family:sans-serif;font-size:12px;">Titik Lokasi Aduan</strong><br><span style="font-size:11px;font-family:monospace;">Geser pin atau klik peta untuk perbaiki lokasi</span>').openPopup();

        const activePoints = @json($activePointsForProximity ?? []);
        const proximityBox = document.getElementById('proximityAlertBox');
        const proximityList = document.getElementById('proximityAlertList');

        function haversineMeters(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
                + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180)
                * Math.sin(dLon / 2) * Math.sin(dLon / 2);
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function checkProximity(lat, lng) {
            if (!proximityBox || !proximityList || !Array.isArray(activePoints)) return;
            const matches = activePoints
                .map(p => ({ ...p, dist: haversineMeters(lat, lng, parseFloat(p.latitude), parseFloat(p.longitude)) }))
                .filter(p => !isNaN(p.dist) && p.dist <= 30)
                .sort((a, b) => a.dist - b.dist);

            if (matches.length > 0) {
                const summary = matches.map(m => `${m.ticket_code} (${m.dist.toFixed(1)}m)`).join(', ');
                proximityList.textContent = `Terdeteksi ${matches.length} laporan aktif berdekatan: ${summary}. Pastikan laporan Anda bukan duplikasi di titik yang sama.`;
                proximityBox.classList.remove('hidden');
            } else {
                proximityBox.classList.add('hidden');
            }
        }

        function updateInputs(lat, lng) {
            const parsedLat = parseFloat(lat);
            const parsedLng = parseFloat(lng);
            latInput.value = parsedLat.toFixed(8);
            lngInput.value = parsedLng.toFixed(8);
            checkProximity(parsedLat, parsedLng);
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

        // --- 4. DETEKSI GPS ---
        const btnGPS = document.getElementById('btnDetectGPS');
        const btnGpsText = document.getElementById('btnGpsText');

        if (btnGPS) {
            btnGPS.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    alert('Peramban Anda tidak mendukung deteksi lokasi GPS otomatis.');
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

                        btnGpsText.textContent = 'GPS Terkunci ✓';
                        btnGPS.classList.remove('bg-[#263B36]');
                        btnGPS.classList.add('bg-emerald-700');

                        setTimeout(() => {
                            btnGpsText.textContent = 'Gunakan GPS Saya Saat Ini';
                            btnGPS.classList.remove('bg-emerald-700');
                            btnGPS.classList.add('bg-[#263B36]');
                            btnGPS.disabled = false;
                        }, 3000);
                    },
                    function (error) {
                        alert('Gagal mendeteksi koordinat GPS: ' + error.message + '. Silakan klik langsung titik lokasi pada peta.');
                        btnGpsText.textContent = 'Gunakan GPS Saya Saat Ini';
                        btnGPS.disabled = false;
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            });
        }

        // --- 5. INDIKATOR SUBMIT ---
        const form = document.getElementById('editReportForm');
        const btnSubmit = document.getElementById('btnSubmitEdit');
        const submitText = document.getElementById('submitEditText');
        const submitIcon = document.getElementById('submitEditIcon');

        if (form && btnSubmit) {
            form.addEventListener('submit', function () {
                btnSubmit.disabled = true;
                btnSubmit.classList.add('opacity-75', 'cursor-not-allowed');
                submitText.textContent = 'Menyimpan Perubahan...';
                if (submitIcon) {
                    submitIcon.innerHTML = '<circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" fill="none" stroke-dasharray="31.4 31.4" class="animate-spin" />';
                }
            });
        }

        window.addEventListener('resize', () => map.invalidateSize());
    });
</script>
@endsection
