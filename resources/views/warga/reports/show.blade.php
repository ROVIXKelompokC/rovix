@extends('layouts.app')

@section('title', 'Detail Tiket ' . $report->ticket_code . ' — ROVIX')
@section('header', 'Detail Status Tiket Laporan: ' . $report->ticket_code)
@section('subheader', 'Informasi pelacakan alur verifikasi, disposisi SPK teknis, dan bukti fisik penyelesaian perbaikan jalan')

@section('content')
<div class="w-full space-y-5">
    <!-- Breadcrumb & Navigasi Atas -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-[13px]">
            <a href="{{ route('warga.reports.index') }}" class="text-slate-600 hover:text-[#101010] font-medium flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Riwayat Laporan</span>
            </a>
            <span class="text-slate-300">/</span>
            <span class="font-mono-tech font-medium text-[#1E3A8A]">{{ $report->ticket_code }}</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[12px] font-mono-tech text-slate-500">Dibuat: {{ $report->created_at?->format('d/m/Y H:i') }} WIB</span>
            @if($report->updated_at && $report->created_at && $report->updated_at->gt($report->created_at))
                <span class="text-[12px] font-mono-tech text-[#1E3A8A] font-medium">• Diperbarui: {{ $report->updated_at->format('d/m/Y H:i') }} WIB</span>
            @endif
            @if($report->status === 'submitted' && (int) $report->user_id === (int) auth()->id())
                <a href="{{ route('warga.reports.edit', $report->id) }}" class="px-3.5 py-1.5 rounded-full text-[12px] font-medium bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 transition flex items-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    <span>Edit Laporan</span>
                </a>
                <button type="button"
                    onclick="openCancelReportModal({{ $report->id }}, @js($report->ticket_code), @js(\Illuminate\Support\Str::limit($report->description, 120)))"
                    class="px-3.5 py-1.5 rounded-full text-[12px] font-medium bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 transition flex items-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    <span>Batalkan Laporan</span>
                </button>
            @endif
            <a href="{{ route('warga.reports.create') }}" class="px-4 py-1.5 rounded-full text-[12px] font-medium bg-[#1E3A8A] hover:bg-[#172554] text-white transition flex items-center gap-1.5 shadow-sm">
                <svg class="w-3.5 h-3.5 text-[#F59E0B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Lapor Baru</span>
            </a>
        </div>
    </div>

    <!-- Banner Khusus Status Tiket Ditolak (Jika Ada) -->
    @if($report->status === 'rejected')
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-950">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-red-600 text-white flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                </div>
                <div>
                    <h4 class="font-medium text-[15px] text-red-900">Laporan Ditolak / Ditandai Sebagai Spam</h4>
                    <p class="text-[13px] leading-5 text-red-800 mt-1">
                        Tiket aduan ini telah ditolak oleh Admin Dinas PU setelah proses tinjauan manual. Foto atau objek yang dilaporkan tidak memenuhi kriteria kerusakan infrastruktur jalan atau terindikasi duplikasi/spam.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- 1. STEPPER PROGRESS STATUS PENANGANAN LAPORAN -->
    @php
        $statusOrder = [
            'submitted' => 1,
            'verified' => 2,
            'in_progress' => 3,
            'resolved' => 4,
            'rejected' => 0,
        ];
        $currentStep = $statusOrder[$report->status] ?? 1;
    @endphp
    <div class="rovix-card p-5 sm:p-6">
        <div class="flex items-center justify-between gap-2 mb-5">
            <h3 class="font-medium text-[15px] text-[#101010] tracking-[-0.01em]">
                Alur Progres Penanganan Tiket Aduan
            </h3>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-mono-tech text-[12px] font-medium">
                Tahap {{ $report->status === 'rejected' ? 'Ditolak' : $currentStep . ' / 4' }}
            </span>
        </div>

        <div class="relative">
            <!-- Garis Penghubung Stepper -->
            <div class="hidden sm:block absolute top-4 left-0 right-0 h-1 rounded-full bg-slate-100 z-0 mx-10 overflow-hidden">
                <div class="h-full rounded-full {{ $currentStep >= 4 ? 'bg-[#16A34A]' : 'bg-[#1E3A8A]' }} transition-all duration-500"
                    style="width: {{ $report->status === 'rejected' ? '0%' : (($currentStep - 1) / 3 * 100) }}%;"></div>
            </div>

            <!-- Titik-Titik Tahapan -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 relative z-10">
                <div class="flex flex-col items-center text-center">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-[12px] font-mono-tech font-medium border-2 transition
                        {{ $currentStep >= 1 ? 'bg-[#1E3A8A] text-white border-[#1E3A8A]' : 'bg-white text-slate-400 border-slate-200' }}">
                        @if($currentStep > 1)
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        @else
                            1
                        @endif
                    </div>
                    <span class="font-medium text-[13px] mt-2 text-[#101010]">1. Aduan Dikirim</span>
                    <span class="text-[12px] text-slate-500">Laporan Warga Masuk</span>
                </div>

                <div class="flex flex-col items-center text-center">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-[12px] font-mono-tech font-medium border-2 transition
                        {{ $currentStep >= 2 ? 'bg-[#1E3A8A] text-white border-[#1E3A8A]' : 'bg-white text-slate-400 border-slate-200' }}">
                        @if($currentStep > 2)
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        @else
                            2
                        @endif
                    </div>
                    <span class="font-medium text-[13px] mt-2 {{ $currentStep >= 2 ? 'text-[#101010]' : 'text-slate-400' }}">2. Verifikasi PU</span>
                    <span class="text-[12px] text-slate-500">Validasi Admin Dinas</span>
                </div>

                <div class="flex flex-col items-center text-center">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-[12px] font-mono-tech font-medium border-2 transition
                        {{ $currentStep >= 3 ? 'bg-[#1E3A8A] text-white border-[#1E3A8A]' : 'bg-white text-slate-400 border-slate-200' }}">
                        @if($currentStep > 3)
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        @else
                            3
                        @endif
                    </div>
                    <span class="font-medium text-[13px] mt-2 {{ $currentStep >= 3 ? 'text-[#101010]' : 'text-slate-400' }}">3. Perbaikan Jalan</span>
                    <span class="text-[12px] text-slate-500">Tindakan Petugas Lapangan</span>
                </div>

                <div class="flex flex-col items-center text-center">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-[12px] font-mono-tech font-medium border-2 transition
                        {{ $currentStep >= 4 ? 'bg-[#16A34A] text-white border-[#16A34A]' : 'bg-white text-slate-400 border-slate-200' }}">
                        @if($currentStep >= 4)
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        @else
                            4
                        @endif
                    </div>
                    <span class="font-medium text-[13px] mt-2 {{ $currentStep >= 4 ? 'text-[#15803D]' : 'text-slate-400' }}">4. Selesai (Resolved)</span>
                    <span class="text-[12px] text-slate-500">Hasil Tervalidasi</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. KONTEN UTAMA: 2 KOLOM (FOTO/AI & RINCIAN/PETA) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- KOLOM KIRI (5 Kolom): BUKTI FOTO & AI VISION -->
        <div class="lg:col-span-5 space-y-5">
            <!-- Card Foto Bukti Kerusakan Jalan -->
            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <h4 class="font-medium text-[14px] text-[#101010] tracking-[-0.01em]">Foto Kerusakan Jalan</h4>
                    <span class="text-[12px] text-slate-500">Dokumentasi Pelapor</span>
                </div>
                <div class="relative bg-slate-100 group">
                    <img src="{{ $report->photo_src }}" alt="{{ $report->ticket_code }}"
                        class="w-full h-64 sm:h-72 object-cover"
                        onerror="this.onerror=null; this.src='https://placehold.co/600x400/0F172A/FFFFFF?text=Foto+Kerusakan+Jalan';">
                    <div class="absolute bottom-3 left-3 right-3 flex items-center justify-between bg-slate-900/75 backdrop-blur-sm px-3.5 py-2 rounded-full text-white text-[12px]">
                        <span class="font-mono-tech truncate max-w-[180px]">{{ basename((string) $report->photo_url) }}</span>
                        <a href="{{ $report->photo_src }}" target="_blank" class="hover:underline flex items-center gap-1 font-medium text-white shrink-0">
                            <span>Perbesar</span>
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                        </a>
                    </div>
                </div>

                <!-- Panel Analisis AI Computer Vision -->
                <div class="p-5 bg-white">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="text-[13px] font-medium text-[#101010] flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-[#1E3A8A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m10 15 5-3-5-3v6z"/></svg>
                            <span>Analisis AI Vision ROVIX</span>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[12px] font-medium
                            {{ $report->ai_validation ? 'bg-[#EFF6FF] text-[#1E3A8A]' : 'bg-amber-100 text-amber-800' }}">
                            {{ $report->ai_validation ? 'Objek Valid Kerusakan Jalan' : 'Perlu Verifikasi Petugas' }}
                        </span>
                    </div>

                    <!-- Bar Confidence AI -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-[12px] font-mono-tech">
                            <span class="text-slate-500">Tingkat Keyakinan AI:</span>
                            <span class="font-semibold {{ $report->ai_validation ? 'text-[#1E3A8A]' : 'text-amber-700' }}">{{ number_format($report->ai_confidence, 2) }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500 {{ $report->ai_validation ? 'bg-[#1E3A8A]' : 'bg-amber-500' }}"
                                style="width: {{ min(100, max(0, $report->ai_confidence)) }}%;"></div>
                        </div>
                    </div>
                    <p class="text-[12px] leading-[18px] text-slate-500 mt-2.5">
                        {{ $report->ai_validation ? 'Citra telah dipindai otomatis oleh model Google Gemini Vision / modul heuristik lokal ROVIX dan terkonfirmasi memuat kerusakan jalan.' : 'Citra terdeteksi memiliki tingkat keyakinan rendah dan memerlukan validasi manual oleh tim verifikator.' }}
                    </p>
                </div>
            </div>

            <!-- Foto Bukti Hasil Selesai Diperbaiki (Jika Sudah Ada SPK Selesai) -->
            @if($report->workOrder && $report->workOrder->after_photo_url)
            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
                    <h4 class="font-medium text-[14px] text-[#101010] flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#16A34A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>Dokumentasi Selesai Diperbaiki</span>
                    </h4>
                    <span class="text-[12px] text-[#15803D] font-medium">Hasil Petugas</span>
                </div>
                @php
                    $afterPhotoSrc = str_starts_with((string) $report->workOrder->after_photo_url, 'http')
                        ? $report->workOrder->after_photo_url
                        : asset('storage/' . ltrim((string) $report->workOrder->after_photo_url, '/'));
                @endphp
                <div class="relative bg-slate-100">
                    <img src="{{ $afterPhotoSrc }}" alt="Hasil Perbaikan"
                        class="w-full h-64 object-cover"
                        onerror="this.onerror=null; this.src='https://placehold.co/600x400/0F172A/FFFFFF?text=Foto+Selesai+Diperbaiki';">
                </div>
                @if($report->workOrder->repair_notes)
                <div class="p-4 bg-white text-[13px] text-slate-700 border-t border-slate-100">
                    <p class="font-medium text-[12px] text-[#101010]">Catatan Teknis Petugas:</p>
                    <p class="text-[13px] text-slate-600 mt-1 leading-5">{{ $report->workOrder->repair_notes }}</p>
                </div>
                @endif
            </div>
            @endif

            <!-- Penilaian & Ulasan Warga (Rating) -->
            @if($report->rating)
            <div class="rovix-card p-5">
                <div class="flex items-center justify-between mb-2.5">
                    <h4 class="font-medium text-[14px] text-[#101010]">Ulasan Anda</h4>
                    <div class="flex items-center gap-0.5 text-amber-500">
                        @for($i = 1; $i <= 5; $i++)
                            <svg class="w-4 h-4 {{ $i <= $report->rating->score ? 'fill-current' : 'text-slate-200' }}" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        @endfor
                        <span class="font-mono-tech text-[12px] font-medium text-amber-700 ml-1">({{ $report->rating->score }}/5)</span>
                    </div>
                </div>
                <p class="text-[13px] leading-5 text-slate-700 italic bg-slate-50/70 p-3.5 rounded-2xl border border-slate-100">
                    "{{ $report->rating->review_text ?? 'Tidak ada ulasan teks.' }}"
                </p>
                <p class="text-[12px] font-mono-tech text-slate-400 mt-2 text-right">
                    Dinilai pada: {{ $report->rating->created_at?->format('d/m/Y H:i') }}
                </p>
            </div>
            @elseif($report->status === 'resolved' && auth()->id() === $report->user_id)
            <div class="rovix-card p-5 flex items-center justify-between gap-3">
                <div>
                    <h4 class="font-medium text-[14px] text-[#101010]">Berikan Penilaian Perbaikan</h4>
                    <p class="text-[12px] text-slate-600 mt-1">Perbaikan jalan telah selesai. Berikan rating 1–5 atas hasil pengerjaan petugas.</p>
                </div>
                <a href="{{ route('ratings.create', $report->id) }}"
                    class="px-4 py-2 rounded-full bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium transition shrink-0 shadow-sm">
                    Beri Rating
                </a>
            </div>
            @endif
        </div>

        <!-- KOLOM KANAN (7 Kolom): DETAIL TIKET, PETA GIS & TIMELINE AUDIT -->
        <div class="lg:col-span-7 space-y-5">
            <!-- Informasi Pokok Tiket Aduan -->
            <div class="rovix-card p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-4 border-b border-slate-100">
                    <div>
                        <span class="text-[12px] text-slate-500">Nomor Tiket Aduan</span>
                        <h3 class="text-[20px] font-semibold font-mono-tech text-[#101010] tracking-[-0.01em] mt-0.5">{{ $report->ticket_code }}</h3>
                    </div>

                    <div>
                        @if($report->status === 'resolved')
                            <span class="px-3 py-1 rounded-full text-[12px] font-medium bg-emerald-50 text-[#15803D]">
                                Selesai Diperbaiki
                            </span>
                        @elseif($report->status === 'in_progress')
                            <span class="px-3 py-1 rounded-full text-[12px] font-medium bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]">
                                Sedang Diperbaiki
                            </span>
                        @elseif($report->status === 'verified')
                            <span class="px-3 py-1 rounded-full text-[12px] font-medium bg-[#EFF6FF] text-[#1E3A8A] border border-[#BFDBFE]">
                                Terverifikasi
                            </span>
                        @elseif($report->status === 'rejected')
                            <span class="px-3 py-1 rounded-full text-[12px] font-medium bg-red-100 text-red-700">
                                Ditolak / Spam
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-full text-[12px] font-medium bg-amber-100 text-amber-800">
                                Menunggu Verifikasi
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Detail Grid Parameter -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3 text-[13px]">
                    <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-100">
                        <span class="text-[12px] text-slate-500">Jenis Kerusakan Jalan</span>
                        <p class="font-medium text-[#101010] mt-0.5">
                            {{ $report->category->category_name ?? '-' }}
                        </p>
                        <span class="inline-block mt-1.5 px-2.5 py-0.5 text-[12px] font-mono-tech font-medium rounded-full bg-amber-100 text-amber-800">
                            Tingkat Bahaya: Level {{ $report->category->severity_level ?? 1 }}/5
                        </span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-100">
                        <span class="text-[12px] text-slate-500">Wilayah Kecamatan</span>
                        <p class="font-medium text-[#101010] mt-0.5">
                            {{ $report->district->name ?? '-' }}
                        </p>
                        <span class="inline-block mt-1.5 px-2.5 py-0.5 text-[12px] font-mono-tech rounded-full bg-white text-slate-700 border border-slate-200">
                            Kode Wilayah: {{ $report->district->city_code ?? '-' }}
                        </span>
                    </div>
                </div>

                <!-- Deskripsi Lengkap -->
                <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-100">
                    <span class="text-[12px] text-slate-500 font-medium">Deskripsi & Patokan Lokasi:</span>
                    <p class="text-[13px] leading-5 text-[#101010] mt-1.5 whitespace-pre-line">
                        {{ $report->description }}
                    </p>
                </div>
            </div>

            <!-- Peta Lokasi Spasial GIS (Leaflet.js) -->
            <div class="rovix-card p-5 sm:p-6">
                <div class="flex items-center justify-between pb-3 mb-3.5 border-b border-slate-100">
                    <h4 class="font-medium text-[15px] text-[#101010] tracking-[-0.01em] flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#1E3A8A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>Peta Lokasi Kerusakan Jalan</span>
                    </h4>
                    <a href="https://www.google.com/maps?q={{ $report->latitude }},{{ $report->longitude }}" target="_blank"
                        class="px-3 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition flex items-center gap-1.5">
                        <span>Buka di Google Maps</span>
                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    </a>
                </div>

                <div id="reportMapShow" class="w-full h-56 rounded-2xl border border-slate-200 overflow-hidden z-10 mb-3"></div>

                <div class="flex items-center justify-between text-[12px] font-mono-tech text-slate-600 bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-100">
                    <span>Koordinat Presisi:</span>
                    <span class="font-medium font-mono text-[#101010]">{{ $report->latitude }}, {{ $report->longitude }}</span>
                </div>

                @if(isset($nearbyReports) && $nearbyReports->isNotEmpty())
                <div class="mt-3 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 text-[13px]">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-amber-900">Peringatan Kedekatan Lokasi (Radius 30m)</p>
                            <p class="text-[12px] text-amber-800 mt-0.5 leading-relaxed">
                                Terdapat {{ $nearbyReports->count() }} laporan aktif lain dalam radius &le; 30 meter:
                                @foreach($nearbyReports as $near)
                                    <span class="font-mono-tech font-medium">{{ $near->ticket_code }}</span> ({{ number_format((float) $near->distance_meters, 1) }}m){{ !$loop->last ? ', ' : '.' }}
                                @endforeach
                            </p>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Disposisi SPK Lapangan (Jika sudah ditugaskan) -->
            @if($report->workOrder)
            <div class="rovix-card p-5 sm:p-6">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <h4 class="font-medium text-[15px] text-[#101010] tracking-[-0.01em] flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#0F172A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>Disposisi SPK Digital Dinas PU</span>
                    </h4>
                    <span class="px-2.5 py-0.5 rounded-full text-[12px] font-medium
                        {{ $report->workOrder->work_status === 'completed' ? 'bg-emerald-50 text-[#15803D] border border-emerald-200' : 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]' }}">
                        SPK: {{ ucfirst($report->workOrder->work_status) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[13px]">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[12px] text-slate-500">Nomor SPK</span>
                        <p class="font-medium font-mono-tech text-[#101010] mt-0.5">{{ $report->workOrder->spk_number }}</p>
                    </div>

                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[12px] text-slate-500">Petugas Penanggung Jawab</span>
                        <p class="font-medium text-[#101010] mt-0.5">{{ $report->workOrder->officer->name ?? 'Regu Lapangan' }}</p>
                        @if($report->workOrder->officer?->phone_number)
                            <span class="text-[12px] font-mono-tech text-slate-500">Kontak: {{ $report->workOrder->officer->phone_number }}</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[12px] text-slate-500">Batas Waktu (Target SLA)</span>
                        <p class="font-medium font-mono-tech text-amber-700 mt-0.5">
                            {{ \Carbon\Carbon::parse($report->workOrder->target_sla)->format('d F Y') }}
                        </p>
                    </div>

                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[12px] text-slate-500">Waktu Selesai Pengerjaan</span>
                        <p class="font-medium font-mono-tech text-[#15803D] mt-0.5">
                            {{ $report->workOrder->resolved_at ? \Carbon\Carbon::parse($report->workOrder->resolved_at)->format('d/m/Y H:i') . ' WIB' : 'Dalam Proses Pengerjaan' }}
                        </p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Riwayat Jejak Audit Trail (Audit Logs) -->
            <div class="rovix-card p-5 sm:p-6">
                <h4 class="font-medium text-[15px] text-[#101010] tracking-[-0.01em] mb-4 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#0F172A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>Riwayat Aktivitas & Jejak Audit Tiket</span>
                </h4>

                <div class="flow-root">
                    <ul class="space-y-3.5">
                        @forelse($report->auditLogs as $log)
                        <li class="relative flex gap-3 text-[13px]">
                            <div class="flex-none w-2.5 h-2.5 rounded-full bg-[#1E3A8A] mt-1.5 ring-4 ring-slate-100"></div>
                            <div class="flex-auto">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-medium text-[#101010]">{{ $log->action_name }}</span>
                                    <span class="text-[12px] font-mono-tech text-slate-400">
                                        {{ $log->created_at?->format('d/m/Y H:i') }}
                                    </span>
                                </div>
                                <p class="text-[12px] text-slate-600 mt-0.5">
                                    Pelaku: <span class="font-medium text-slate-800">{{ $log->user->name ?? 'Sistem' }}</span>
                                    @if($log->new_status)
                                        • Status: <span class="font-medium text-[#1E3A8A]">{{ $log->new_status }}</span>
                                    @endif
                                </p>
                            </div>
                        </li>
                        @empty
                        <li class="text-[13px] text-slate-400 italic">
                            Belum ada rekam jejak aktivitas lain pada tiket ini.
                        </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script Peta Leaflet untuk Halaman Detail Show -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const reportLat = {{ (float) $report->latitude }};
        const reportLng = {{ (float) $report->longitude }};

        const mapShow = L.map('reportMapShow', {
            center: [reportLat, reportLng],
            zoom: 15,
            zoomControl: true,
            scrollWheelZoom: false,
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap | ROVIX GIS'
        }).addTo(mapShow);

        const customMarkerIcon = L.divIcon({
            className: 'custom-show-pin',
            html: `
                <div style="background-color: #1E3A8A; width: 30px; height: 30px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 3px 8px rgba(0,0,0,0.4);">
                    <div style="background-color: #F59E0B; width: 10px; height: 10px; border-radius: 50%;"></div>
                </div>
            `,
            iconSize: [30, 30],
            iconAnchor: [15, 30],
            popupAnchor: [0, -30]
        });

        const marker = L.marker([reportLat, reportLng], { icon: customMarkerIcon }).addTo(mapShow);
        marker.bindPopup(`
            <div style="font-family: 'Inter', sans-serif; font-size: 12px;">
                <strong style="color: #0F172A;">{{ $report->ticket_code }}</strong><br>
                <span>{{ $report->district->name ?? 'Kecamatan' }}</span><br>
                <span style="font-family: ui-monospace, monospace; font-size: 11px; color: #1E3A8A;">{{ $report->latitude }}, {{ $report->longitude }}</span>
            </div>
        `).openPopup();

        // Tambah lingkaran radius indikator 30m
        L.circle([reportLat, reportLng], {
            color: '#1E3A8A',
            fillColor: '#1E3A8A',
            fillOpacity: 0.14,
            radius: 30
        }).addTo(mapShow);

        window.addEventListener('resize', () => mapShow.invalidateSize());
    });
</script>

@include('warga.reports.partials.cancel-modal')
@endsection
