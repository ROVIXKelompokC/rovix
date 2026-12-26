@extends('layouts.app')

@section('title', 'Detail Verifikasi Tiket ' . $report->ticket_code . ' — ROVIX')
@section('header', 'Tinjauan & Verifikasi Tiket: ' . $report->ticket_code)
@section('subheader', 'Pemeriksaan bukti citra AI Vision, radius duplikasi 30m, dan keputusan verifikasi')

@section('content')
@php
    $photoSrc = str_starts_with((string) $report->photo_url, 'http')
        ? $report->photo_url
        : asset('storage/' . ltrim((string) $report->photo_url, '/'));
    $severity = (int) ($report->category->severity_level ?? 1);
    $canApprove = ! $report->is_archived && $report->status !== 'verified' && ! in_array($report->status, ['in_progress', 'resolved'], true) && ! $report->workOrder;
    $canReject = ! $report->is_archived && $report->status !== 'rejected' && ! in_array($report->status, ['in_progress', 'resolved'], true) && ! $report->workOrder;
    $canArchiveOrDelete = in_array($report->status, ['submitted', 'rejected'], true) && ! $report->workOrder;
    $canMergeNearby = ! $report->is_archived && ! in_array($report->status, ['in_progress', 'resolved', 'rejected'], true) && ! $report->workOrder;
    $defaultDecisionTab = $report->is_archived
        ? 'archive'
        : ((isset($errors) && $errors->has('reason') && $canReject)
            ? 'reject'
            : ($report->status === 'rejected'
                ? ($canArchiveOrDelete ? 'archive' : 'approve')
                : ($canApprove ? 'approve' : 'reject')));
@endphp

<div class="space-y-5">

    @if(isset($errors) && $errors->any())
        <div class="px-5 py-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-[13px]">
            <p class="font-medium mb-1">Validasi Gagal:</p>
            <ul class="list-disc list-inside space-y-0.5 text-[12px] text-red-800">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Toolbar Ringkas Atas -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.verification.index') }}"
                class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-600 hover:text-[#101010] transition mr-1">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Kembali ke Antrean</span>
            </a>

            <span class="px-2.5 py-1 rounded-full bg-[#0F172A] text-white font-mono-tech font-medium text-[12px]">
                {{ $report->ticket_code }}
            </span>

            @if($report->status === 'submitted')
                <span class="px-2.5 py-1 rounded-full font-medium text-[12px] bg-amber-50 text-amber-700">Submitted</span>
            @elseif($report->status === 'verified')
                <span class="px-2.5 py-1 rounded-full font-medium text-[12px] bg-sky-50 text-sky-700">Verified</span>
            @elseif($report->status === 'in_progress')
                <span class="px-2.5 py-1 rounded-full font-medium text-[12px] bg-[#0F172A] text-white">In Progress</span>
            @elseif($report->status === 'resolved')
                <span class="px-2.5 py-1 rounded-full font-medium text-[12px] bg-emerald-50 text-[#15803D]">Resolved</span>
            @else
                <span class="px-2.5 py-1 rounded-full font-medium text-[12px] bg-red-50 text-red-700">Rejected</span>
            @endif

            @if($report->parentReport)
                <a href="{{ route('admin.verification.show', $report->parentReport->id) }}"
                    class="px-2.5 py-1 rounded-full font-mono-tech font-medium text-[12px] bg-amber-50 text-amber-800 hover:underline">
                    Induk: {{ $report->parentReport->ticket_code }}
                </a>
            @endif

            <span class="text-[12px] font-mono-tech text-slate-500">
                {{ $report->created_at?->format('d/m/Y H:i') }} WIB
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(! $report->is_archived && ! in_array($report->status, ['in_progress', 'resolved'], true) && ! $report->workOrder)
                <a href="{{ route('admin.verification.edit', $report->id) }}"
                    class="px-3.5 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    <span>Ubah Status</span>
                </a>
            @endif
            <a target="_blank" rel="noopener"
                href="https://www.google.com/maps?q={{ $report->latitude }},{{ $report->longitude }}"
                class="px-3.5 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition inline-flex items-center gap-1.5">
                <span>Google Maps</span>
                <svg class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            </a>
        </div>
    </div>

    <!-- Grid Utama 2 Kolom: Kiri = Bukti & Histori, Kanan (Sticky) = Keputusan & Cek Lokasi -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- KOLOM KIRI (7 Kolom): BUKTI LAPORAN & AUDIT LOG -->
        <div class="lg:col-span-7 space-y-5">

            <!-- Kartu 1: Bukti Citra & Informasi Laporan -->
            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                    <h3 class="font-medium text-[#101010] text-[14px]">Bukti &amp; Informasi Laporan</h3>
                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium {{ $report->ai_validation ? 'text-[#15803D]' : 'text-amber-700' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $report->ai_validation ? 'bg-[#16A34A]' : 'bg-amber-500' }}"></span>
                        AI {{ $report->ai_validation ? 'Valid' : 'Perlu Cek' }} &bull;
                        <span class="font-mono-tech">{{ number_format((float) $report->ai_confidence, 1) }}%</span>
                    </span>
                </div>

                <div class="p-5 space-y-4">
                    <div class="relative w-full h-60 sm:h-64 rounded-xl overflow-hidden border border-slate-100 bg-slate-900 flex items-center justify-center">
                        <img src="{{ $photoSrc }}"
                            alt="Foto Kerusakan Jalan {{ $report->ticket_code }}"
                            class="w-full h-full object-cover"
                            onerror="this.style.display='none'; document.getElementById('fallbackRoadPreview').classList.remove('hidden');">

                        <div id="fallbackRoadPreview" class="hidden flex-col items-center justify-center text-center p-6 text-slate-200">
                            <div class="w-11 h-11 rounded-full bg-white/10 flex items-center justify-center mb-2.5">
                                <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 19L9 5"/><path d="M15 5L20 19"/><path d="M12 6V8"/><path d="M12 11V13"/><path d="M12 16V18"/>
                                </svg>
                            </div>
                            <p class="font-medium text-[13px] text-white">Pratinjau foto tidak tersedia ({{ $report->ticket_code }})</p>
                        </div>

                        <a href="{{ $photoSrc }}" target="_blank" rel="noopener"
                            class="absolute bottom-3 right-3 px-3 py-1 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white text-[11px] font-medium backdrop-blur-sm transition">
                            Lihat Ukuran Penuh
                        </a>
                    </div>

                    @if($report->workOrder && $report->workOrder->after_photo_url)
                        @php
                            $afterSrc = str_starts_with((string) $report->workOrder->after_photo_url, 'http')
                                ? $report->workOrder->after_photo_url
                                : asset('storage/' . ltrim((string) $report->workOrder->after_photo_url, '/'));
                        @endphp
                        <div class="pt-1 space-y-2">
                            <div class="flex items-center justify-between text-[12px]">
                                <span class="font-medium text-[#101010]">Foto Hasil Perbaikan ({{ $report->workOrder->spk_number }})</span>
                                <a href="{{ $afterSrc }}" target="_blank" rel="noopener" class="font-medium text-[#15803D] hover:underline">Perbesar &rarr;</a>
                            </div>
                            <img src="{{ $afterSrc }}" alt="Foto hasil perbaikan {{ $report->ticket_code }}"
                                class="w-full h-48 object-cover rounded-xl border border-slate-100" />
                            @if($report->workOrder->repair_notes)
                                <p class="text-[12px] text-slate-600">{{ $report->workOrder->repair_notes }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="divide-y divide-slate-100 text-[13px]">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pb-3.5">
                            <div>
                                <p class="text-[11px] text-slate-400">Kategori Kerusakan</p>
                                <p class="font-medium text-[#101010] mt-0.5">{{ $report->category->category_name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400">Tingkat Keparahan</p>
                                <p class="font-medium font-mono-tech text-[#101010] mt-0.5">Level {{ $severity }} / 5</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400">Validasi AI Vision</p>
                                <p class="font-medium text-[#101010] mt-0.5">
                                    {{ $report->ai_validation ? 'Terverifikasi' : 'Cek Manual' }}
                                    <span class="font-mono-tech text-slate-500">({{ number_format((float) $report->ai_confidence, 1) }}%)</span>
                                </p>
                            </div>
                        </div>

                        <div class="py-3.5">
                            <p class="text-[11px] text-slate-400">Deskripsi Aduan</p>
                            <p class="text-[#101010] leading-5 mt-0.5">{{ $report->description }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3.5">
                            <div>
                                <p class="text-[11px] text-slate-400">Pelapor</p>
                                <p class="font-medium text-[#101010] mt-0.5">{{ $report->user->name ?? 'Warga Pelapor' }}</p>
                                <p class="font-mono-tech text-[12px] text-slate-500">
                                    {{ $report->user->email ?? '-' }} &bull; {{ $report->user->phone_number ?? '-' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400">Wilayah &amp; Koordinat</p>
                                <p class="font-medium text-[#101010] mt-0.5">
                                    {{ $report->district->name ?? '-' }} ({{ $report->district->city_code ?? '-' }})
                                </p>
                                <p class="font-mono-tech text-[12px] text-slate-500">
                                    {{ $report->latitude }}, {{ $report->longitude }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kartu 2: Riwayat Audit Log Tiket -->
            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h4 class="font-medium text-[14px] text-[#101010]">Riwayat Audit Log</h4>
                    <span class="font-mono-tech text-[12px] text-slate-500">{{ $report->auditLogs->count() }} Log</span>
                </div>

                @if($report->auditLogs->isNotEmpty())
                    <div class="divide-y divide-slate-100 text-[13px]">
                        @foreach($report->auditLogs as $log)
                            <div class="px-5 py-3.5 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono-tech font-medium text-[#101010] text-[12px]">{{ $log->action_name }}</span>
                                    <span class="font-mono-tech text-[11px] text-slate-400">
                                        {{ $log->created_at ? \Illuminate\Support\Carbon::parse($log->created_at)->format('d/m/Y H:i') : '-' }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[12px]">
                                    <span class="text-slate-600">{{ $log->user->name ?? 'Sistem' }}</span>
                                    <div class="inline-flex items-center gap-1 text-[11px] font-medium">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $log->previous_status ?? 'none' }}</span>
                                        <span class="text-slate-400">&rarr;</span>
                                        <span class="px-2 py-0.5 rounded-full bg-[#0F172A] text-white">{{ $log->new_status }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="px-5 py-4 text-[12px] text-slate-400 text-center">Belum ada riwayat perubahan status.</p>
                @endif
            </div>

        </div>

        <!-- KOLOM KANAN STICKY (5 Kolom): PANEL AKSI VERIFIKATOR -->
        <div class="lg:col-span-5 lg:sticky lg:top-20 space-y-5">

            <!-- Kartu 1 (Teratas): Keputusan Verifikasi -->
            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-medium text-[#101010] text-[14px]">Keputusan Verifikasi</h3>

                    @if(!in_array($report->status, ['in_progress', 'resolved'], true))
                        <div class="inline-flex items-center gap-1 p-1 rounded-full bg-slate-100 text-[12px]" role="tablist">
                            @if($canApprove)
                                <button type="button" onclick="switchDecisionTab('approve')" data-decision-tab="approve"
                                    class="px-3 py-1 rounded-full font-medium transition-all duration-200 {{ $defaultDecisionTab === 'approve' ? 'bg-white text-[#101010] shadow-xs' : 'text-slate-600 hover:text-[#101010]' }}">
                                    Setujui
                                </button>
                            @endif
                            @if($canReject)
                                <button type="button" onclick="switchDecisionTab('reject')" data-decision-tab="reject"
                                    class="px-3 py-1 rounded-full font-medium transition-all duration-200 {{ $defaultDecisionTab === 'reject' ? 'bg-white text-red-700 shadow-xs' : 'text-slate-600 hover:text-[#101010]' }}">
                                    Tolak
                                </button>
                            @endif
                            @if($canArchiveOrDelete)
                                <button type="button" onclick="switchDecisionTab('archive')" data-decision-tab="archive"
                                    class="px-3 py-1 rounded-full font-medium transition-all duration-200 {{ $defaultDecisionTab === 'archive' ? 'bg-white text-[#101010] shadow-xs' : 'text-slate-600 hover:text-[#101010]' }}">
                                    {{ $report->trashed() ? 'Pulihkan' : ($report->is_archived ? 'Pulihkan / Hapus' : 'Arsip / Hapus') }}
                                </button>
                            @endif
                        </div>
                    @endif
                </div>

                @if($report->status === 'rejected')
                    <div class="px-5 py-2.5 bg-red-50/80 border-b border-red-100 flex items-center gap-2 text-[12px] text-red-900">
                        <span class="w-2 h-2 rounded-full bg-red-600 shrink-0"></span>
                        <span>Status saat ini: <strong>Ditolak</strong> &mdash; tinjau ulang lewat tab di atas bila perlu.</span>
                    </div>
                @elseif($report->status === 'verified')
                    <div class="px-5 py-2.5 bg-emerald-50/80 border-b border-emerald-100 flex items-center gap-2 text-[12px] text-emerald-900">
                        <span class="w-2 h-2 rounded-full bg-[#16A34A] shrink-0"></span>
                        <span>Status saat ini: <strong>Terverifikasi</strong> &mdash; siap diterbitkan SPK di Disposisi SPK Digital.</span>
                    </div>
                @endif

                @if($nearbyReports->isNotEmpty() && $canMergeNearby)
                    <div class="px-5 py-2.5 bg-amber-50/80 border-b border-amber-100 flex items-center gap-2 text-[12px] text-amber-900">
                        <svg class="w-4 h-4 text-amber-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <span>Terdeteksi <strong>{{ $nearbyReports->count() }} tiket</strong> lain di radius 30m &mdash; cek di bawah sebelum menyetujui.</span>
                    </div>
                @endif

                <div class="p-5 text-[13px]">
                    @if(in_array($report->status, ['in_progress', 'resolved'], true))
                        <p class="text-slate-700">
                            Laporan sudah masuk tahap SPK (<span class="font-medium text-[#101010]">{{ strtoupper($report->status) }}</span>)@if($report->workOrder) &bull;
                            <span class="font-mono-tech font-medium text-[#101010]">{{ $report->workOrder->spk_number }}</span>
                            ({{ $report->workOrder->officer->name ?? '-' }})@endif.
                        </p>
                    @else
                        <!-- Tab 1: Setujui -->
                        @if($canApprove)
                            <form id="decisionPanel-approve" action="{{ route('admin.verification.approve', $report->id) }}" method="POST"
                                data-confirm="Apakah Anda yakin ingin menyetujui dan memverifikasi laporan {{ $report->ticket_code }}?"
                                data-confirm-title="Konfirmasi Verifikasi"
                                data-confirm-label="Ya, Setujui"
                                data-confirm-tone="success"
                                class="{{ $defaultDecisionTab === 'approve' ? '' : 'hidden' }} space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                                        Catatan verifikasi <span class="font-normal text-slate-400">(opsional)</span>
                                    </label>
                                    <textarea name="notes" rows="2"
                                        placeholder="Tambahkan catatan untuk antrean SPK..."
                                        class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition"></textarea>
                                </div>
                                <div class="flex items-center justify-end">
                                    <button type="submit"
                                        class="px-4 py-2 bg-[#1E3A8A] hover:bg-[#172554] text-white font-medium rounded-full text-[12px] transition inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                        <span>Setujui Laporan</span>
                                    </button>
                                </div>
                            </form>
                        @endif

                        <!-- Tab 2: Tolak -->
                        @if($canReject)
                            <form id="decisionPanel-reject" action="{{ route('admin.verification.reject', $report->id) }}" method="POST"
                                data-confirm="Apakah Anda yakin ingin menolak laporan {{ $report->ticket_code }}?"
                                data-confirm-title="Konfirmasi Penolakan"
                                data-confirm-label="Ya, Tolak"
                                data-confirm-tone="danger"
                                class="{{ $defaultDecisionTab === 'reject' ? '' : 'hidden' }} space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                                        Alasan penolakan <span class="text-red-600">*</span>
                                    </label>
                                    <textarea name="reason" rows="2" required
                                        placeholder="Contoh: Foto bukan jalan rusak atau laporan duplikat..."
                                        class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition"></textarea>
                                </div>
                                <div class="flex items-center justify-end">
                                    <button type="submit"
                                        class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-full text-[12px] transition inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        <span>Tolak Laporan</span>
                                    </button>
                                </div>
                            </form>
                        @endif

                        <!-- Tab 3: Arsip / Pulihkan & Hapus -->
                        @if($canArchiveOrDelete)
                            <div id="decisionPanel-archive" class="{{ $defaultDecisionTab === 'archive' ? '' : 'hidden' }} space-y-4">
                                @if($report->is_archived)
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div>
                                            <p class="font-medium text-[#101010]">
                                                {{ $report->trashed() ? 'Tiket sedang berada di Sampah (Soft Deleted)' : 'Tiket sedang berada di Arsip' }}
                                            </p>
                                            <p class="text-[12px] text-slate-500 mt-0.5">
                                                {{ $report->archive_reason ?: 'Disembunyikan dari antrean aktif.' }}
                                                @if($report->trashed() && $report->deleted_at)
                                                    &bull; {{ $report->deleted_at->format('d/m/Y H:i') }}
                                                @elseif($report->archived_at)
                                                    &bull; {{ $report->archived_at->format('d/m/Y H:i') }}
                                                @endif
                                            </p>
                                        </div>
                                        <form action="{{ route('admin.verification.restore', $report->id) }}" method="POST"
                                            data-confirm="Apakah Anda yakin ingin memulihkan tiket {{ $report->ticket_code }} ke antrean?"
                                            data-confirm-title="Konfirmasi Pemulihan"
                                            data-confirm-label="Ya, Pulihkan"
                                            data-confirm-tone="primary">
                                            @csrf
                                            <button type="submit"
                                                class="px-4 py-2 rounded-full bg-[#0F172A] hover:bg-slate-800 text-white font-medium text-[12px] transition shrink-0">
                                                Pulihkan ke Antrean
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <form action="{{ route('admin.verification.archive', $report->id) }}" method="POST"
                                        data-confirm="Apakah Anda yakin ingin mengarsipkan tiket {{ $report->ticket_code }}?"
                                        data-confirm-title="Konfirmasi Pengarsipan"
                                        data-confirm-label="Ya, Arsipkan"
                                        data-confirm-tone="primary"
                                        class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                                                Catatan arsip <span class="font-normal text-slate-400">(opsional)</span>
                                            </label>
                                            <input type="text" name="reason"
                                                placeholder="Contoh: Duplikat atau laporan tidak relevan..."
                                                class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition">
                                        </div>
                                        <div class="flex items-center justify-end">
                                            <button type="submit"
                                                class="px-4 py-2 rounded-full bg-[#0F172A] hover:bg-slate-800 text-white font-medium text-[12px] transition">
                                                Arsipkan Tiket
                                            </button>
                                        </div>
                                    </form>
                                @endif

                                @if(! $report->trashed())
                                    <div class="pt-3.5 border-t border-slate-100 flex items-center justify-between gap-3">
                                        <span class="text-[12px] text-slate-500">Pindahkan tiket spam ke tab Sampah (Soft Delete).</span>
                                        <button type="button" onclick="openDetailDeleteModal()"
                                            class="px-3.5 py-1.5 rounded-full bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 font-medium text-[12px] transition shrink-0">
                                            Hapus Tiket
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Kartu 2 (Terpadu): Lokasi GPS & Duplikasi Terdekat (< 30m) -->
            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-medium text-[#101010] text-[14px]">Lokasi GPS &amp; Cek Duplikasi</h3>
                    @if($report->is_archived)
                        <span class="font-mono-tech text-[12px] font-medium text-slate-500">
                            {{ $report->trashed() ? 'Sampah (Nonaktif)' : 'Arsip (Nonaktif)' }}
                        </span>
                    @else
                        <span class="font-mono-tech text-[12px] font-medium {{ $nearbyReports->isNotEmpty() ? 'text-amber-700' : 'text-[#15803D]' }}">
                            {{ $nearbyReports->isNotEmpty() ? $nearbyReports->count() . ' Terdeteksi (< 30m)' : 'Aman (> 30m)' }}
                        </span>
                    @endif
                </div>

                <div class="p-3">
                    <div id="detailReportMap" class="w-full h-48 rounded-xl overflow-hidden border border-slate-100 z-0"></div>
                </div>

                <div class="border-t border-slate-100">
                    @if($nearbyReports->isNotEmpty())
                        <div class="divide-y divide-slate-100 text-[13px]">
                            @foreach($nearbyReports as $nearby)
                                <div class="px-5 py-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.verification.show', $nearby->id) }}"
                                                class="font-mono-tech font-medium text-[#101010] hover:text-[#1E3A8A] transition">
                                                {{ $nearby->ticket_code }}
                                            </a>
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-mono-tech text-[11px] font-medium">
                                                {{ $nearby->distance_meters }} m
                                            </span>
                                            <span class="text-[11px] text-slate-400">{{ ucfirst($nearby->status) }}</span>
                                        </div>
                                        <p class="text-[12px] text-slate-600 line-clamp-1 mt-0.5">{{ $nearby->description }}</p>
                                    </div>

                                    @if($canMergeNearby)
                                        <form action="{{ route('admin.verification.merge', $report->id) }}" method="POST"
                                            data-confirm="Gabungkan tiket ini sebagai duplikat ke {{ $nearby->ticket_code }}?"
                                            data-confirm-title="Gabungkan Duplikat"
                                            data-confirm-label="Ya, Gabungkan"
                                            data-confirm-tone="primary"
                                            class="shrink-0">
                                            @csrf
                                            <input type="hidden" name="target_report_id" value="{{ $nearby->id }}">
                                            <input type="hidden" name="notes" value="Duplikat lokasi dalam radius {{ $nearby->distance_meters }}m">
                                            <button type="submit"
                                                class="px-3 py-1.5 rounded-full bg-[#0F172A] hover:bg-slate-800 text-white text-[11px] font-medium transition">
                                                Gabungkan
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @elseif($report->is_archived)
                        <div class="px-5 py-3.5 text-[12px] text-slate-500">
                            Cek duplikasi dinonaktifkan karena tiket berada di {{ $report->trashed() ? 'Sampah' : 'Arsip' }}.
                        </div>
                    @else
                        <div class="px-5 py-3.5 text-[12px] text-slate-600 flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#16A34A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Tidak ada laporan aktif lain dalam radius 30 meter.</span>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>

@if($canArchiveOrDelete && ! $report->trashed())
    <!-- Modal Hapus Tiket pada Halaman Detail -->
    <div id="detailDeleteModal" class="fixed inset-0 z-[1200] hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-[20px] ring-1 ring-slate-900/10 max-w-md w-full p-5 sm:p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-slate-100">
                <div>
                    <h4 class="font-semibold text-[15px] text-[#101010]">Hapus Tiket Spam</h4>
                    <p class="font-mono-tech text-[12px] text-slate-500 mt-0.5">{{ $report->ticket_code }}</p>
                </div>
                <button type="button" onclick="closeDetailDeleteModal()" aria-label="Tutup" class="p-1.5 -mr-1 -mt-1 rounded-full text-slate-400 hover:text-[#101010] hover:bg-slate-100 transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form action="{{ route('admin.verification.destroy', $report->id) }}" method="POST" class="mt-4 space-y-3.5">
                @csrf
                @method('DELETE')
                <p class="text-[12px] text-slate-600 bg-slate-50 px-3.5 py-2.5 rounded-xl line-clamp-2">
                    {{ Str::limit($report->description, 100) }}
                </p>
                <div>
                    <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                        Alasan <span class="font-normal text-slate-400">(opsional)</span>
                    </label>
                    <textarea name="reason" rows="2" placeholder="Contoh: Tiket spam tidak valid..."
                        class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeDetailDeleteModal()"
                        class="px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-[12px] font-medium transition">
                        Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

<script>
    function switchDecisionTab(tabName) {
        ['approve', 'reject', 'archive'].forEach((name) => {
            const panel = document.getElementById(`decisionPanel-${name}`);
            if (!panel) return;
            const show = (name === tabName);
            panel.classList.toggle('hidden', !show);
            if (show) {
                panel.classList.remove('rovix-panel-enter');
                void panel.offsetWidth;
                panel.classList.add('rovix-panel-enter');
            }
        });

        document.querySelectorAll('[data-decision-tab]').forEach((btn) => {
            const isActive = btn.dataset.decisionTab === tabName;
            btn.classList.toggle('bg-white', isActive);
            btn.classList.toggle('shadow-xs', isActive);
            btn.classList.toggle('text-[#101010]', isActive && tabName !== 'reject');
            btn.classList.toggle('text-red-700', isActive && tabName === 'reject');
            btn.classList.toggle('text-slate-600', !isActive);
        });
    }

    function openDetailDeleteModal() {
        const m = document.getElementById('detailDeleteModal');
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    }
    function closeDetailDeleteModal() {
        const m = document.getElementById('detailDeleteModal');
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }

    document.getElementById('detailDeleteModal')?.addEventListener('click', (e) => {
        if (e.target.id === 'detailDeleteModal') closeDetailDeleteModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeDetailDeleteModal();
    });

    document.addEventListener('DOMContentLoaded', function () {
        const mapEl = document.getElementById('detailReportMap');
        if (!mapEl || typeof L === 'undefined') return;

        const lat = {{ (float) $report->latitude }};
        const lng = {{ (float) $report->longitude }};

        const map = L.map(mapEl).setView([lat, lng], 17);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.circle([lat, lng], {
            color: '#16A34A',
            fillColor: '#16A34A',
            fillOpacity: 0.14,
            weight: 2,
            radius: 30
        }).addTo(map);

        L.marker([lat, lng])
            .addTo(map)
            .bindPopup(`<b>{{ $report->ticket_code }}</b><br>{{ addslashes(Str::limit($report->description, 80)) }}<br>Radius Deteksi: 30m`)
            .openPopup();

        setTimeout(() => map.invalidateSize(), 150);
    });
</script>
@endsection
