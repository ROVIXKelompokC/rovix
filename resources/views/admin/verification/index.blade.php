@extends('layouts.app')

@section('title', 'Verifikasi Laporan & Web GIS — ROVIX')
@section('header', 'Verifikasi Laporan & Web GIS')
@section('subheader', 'Validasi aduan, deteksi duplikasi radius < 30m, dan pemetaan spasial')

@section('content')
<div class="space-y-4">

    @if(isset($errors) && $errors->any())
        <div class="px-4 py-3 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-[13px]">
            <p class="font-medium mb-1">Validasi Gagal:</p>
            <ul class="list-disc list-inside space-y-0.5 text-[12px] text-red-800">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Baris Ringkasan Metrik Verifikasi (Ramping & Padat) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rovix-card px-4 py-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[12px] font-medium text-slate-500 truncate">Total Tiket</p>
                <p class="text-[12px] text-slate-400 truncate"><span class="font-medium text-slate-700 font-mono-tech">{{ $stats['ai_valid'] }}</span> lolos AI</p>
            </div>
            <p class="text-[20px] font-semibold font-mono-tech text-[#101010] shrink-0">{{ $stats['total'] }}</p>
        </div>

        <div class="rovix-card px-4 py-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[12px] font-medium text-slate-500 truncate">Menunggu</p>
                <p class="text-[12px] text-amber-700 truncate">Perlu tinjauan</p>
            </div>
            <p class="text-[20px] font-semibold font-mono-tech text-amber-600 shrink-0">{{ $stats['submitted'] }}</p>
        </div>

        <div class="rovix-card px-4 py-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[12px] font-medium text-slate-500 truncate">Terverifikasi</p>
                <p class="text-[12px] text-slate-400 truncate"><span class="font-medium text-slate-700 font-mono-tech">{{ $stats['verified'] }}</span> siap SPK</p>
            </div>
            <p class="text-[20px] font-semibold font-mono-tech text-[#16A34A] shrink-0">{{ $stats['verified'] + $stats['in_progress'] + $stats['resolved'] }}</p>
        </div>

        <div class="rovix-card px-4 py-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[12px] font-medium text-slate-500 truncate">Ditolak / Spam</p>
                <p class="text-[12px] text-red-700/80 truncate">Rejected</p>
            </div>
            <p class="text-[20px] font-semibold font-mono-tech text-red-700 shrink-0">{{ $stats['rejected'] }}</p>
        </div>
    </div>

    <!-- SPLIT-VIEW 2 KOLOM: Kiri = Antrean Verifikasi & Tab Audit Log (~67%), Kanan = Peta Web GIS (~33%) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- KOLOM KIRI: ANTREAN VERIFIKASI & TAB AUDIT LOG -->
        <div id="verificationLeftColumn" class="lg:col-span-8 rovix-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    @php
                        $currentStatus = request('status');
                        $statusTabs = [
                            ['key' => 'all', 'label' => 'Semua', 'count' => $stats['total'], 'active' => (! $currentStatus || $currentStatus === 'all'), 'activeCls' => 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]', 'inactiveCls' => 'text-slate-600 hover:bg-slate-100 hover:text-[#101010]'],
                            ['key' => 'submitted', 'label' => 'Menunggu', 'count' => $stats['submitted'], 'active' => ($currentStatus === 'submitted'), 'activeCls' => 'bg-amber-600 text-white', 'inactiveCls' => 'text-slate-600 hover:bg-amber-50 hover:text-amber-800'],
                            ['key' => 'verified', 'label' => 'Verified', 'count' => $stats['verified'], 'active' => ($currentStatus === 'verified'), 'activeCls' => 'bg-[#1E3A8A] text-white', 'inactiveCls' => 'text-slate-600 hover:bg-[#EFF6FF] hover:text-[#1E3A8A]'],
                            ['key' => 'rejected', 'label' => 'Rejected', 'count' => $stats['rejected'], 'active' => ($currentStatus === 'rejected'), 'activeCls' => 'bg-red-600 text-white', 'inactiveCls' => 'text-slate-600 hover:bg-red-50 hover:text-red-700'],
                            ['key' => 'archived', 'label' => 'Arsip', 'count' => ($stats['archived'] ?? 0), 'active' => ($currentStatus === 'archived'), 'activeCls' => 'bg-slate-700 text-white', 'inactiveCls' => 'text-slate-600 hover:bg-slate-100 hover:text-[#101010]'],
                            ['key' => 'deleted', 'label' => 'Sampah', 'count' => ($stats['deleted'] ?? 0), 'active' => ($currentStatus === 'deleted'), 'activeCls' => 'bg-[#0F172A] text-white', 'inactiveCls' => 'text-slate-600 hover:bg-slate-100 hover:text-[#101010]'],
                        ];
                    @endphp
                    <div class="flex flex-wrap items-center gap-1 text-[12px]" role="tablist">
                        @foreach($statusTabs as $tab)
                            <a href="{{ route('admin.verification.index', array_merge(request()->except('page'), ['status' => $tab['key']])) }}"
                                data-verification-tab="queue"
                                data-is-current="{{ $tab['active'] ? '1' : '0' }}"
                                data-active-class="{{ $tab['activeCls'] }}"
                                data-inactive-class="{{ $tab['inactiveCls'] }}"
                                aria-selected="{{ $tab['active'] ? 'true' : 'false' }}"
                                class="px-3 py-1.5 rounded-full font-medium transition-all duration-200 ease-out active:scale-[0.97] {{ $tab['active'] ? $tab['activeCls'] : $tab['inactiveCls'] }}">
                                {{ $tab['label'] }} <span class="font-mono-tech opacity-75">({{ $tab['count'] }})</span>
                            </a>
                        @endforeach
                        <span class="h-4 w-px bg-slate-200 mx-1 hidden sm:inline-block"></span>
                        <button type="button" id="tabAuditLogBtn" onclick="toggleAuditLogTab()"
                            data-verification-tab="audit"
                            data-active-class="bg-[#0F172A] text-white"
                            data-inactive-class="text-slate-600 hover:bg-slate-100 hover:text-[#101010]"
                            aria-selected="false"
                            class="px-3 py-1.5 rounded-full font-medium transition-all duration-200 ease-out active:scale-[0.97] text-slate-600 hover:bg-slate-100 hover:text-[#101010] inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span>Audit Log <span class="font-mono-tech opacity-75">({{ $auditLogs->count() }})</span></span>
                        </button>
                    </div>

                    <button type="button" id="toggleMapPanelBtn" onclick="toggleMapPanel()"
                        class="px-3 py-1.5 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-3.5 h-3.5 text-[#16A34A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/></svg>
                        <span id="toggleMapPanelLabel">Sembunyikan Peta</span>
                    </button>
                </div>

                <!-- Form Pencarian & Filter Multi-Kriteria -->
                <form id="verificationFilterForm" action="{{ route('admin.verification.index') }}" method="GET"
                    class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    <div class="relative w-full sm:w-auto sm:flex-1 sm:min-w-[240px]">
                        <button type="submit" aria-label="Cari" title="Cari (Enter)"
                            class="text-slate-400 hover:text-[#101010] absolute left-3 top-1/2 -translate-y-1/2 p-0.5 rounded-full transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                        </button>
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Cari tiket, deskripsi, atau pelapor... (Enter)"
                            class="w-full pl-9 pr-3.5 py-2 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[13px] focus:border-[#0F172A] outline-none transition">
                    </div>

                    <select name="status" data-rovix-select onchange="this.form.submit()" class="px-3.5 py-2 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[12px] focus:border-[#0F172A] outline-none transition cursor-pointer">
                        <option value="all" {{ (!request('status') || request('status') === 'all') ? 'selected' : '' }}>Semua Status</option>
                        <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>Submitted</option>
                        <option value="verified" {{ request('status') === 'verified' ? 'selected' : '' }}>Verified</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Arsip</option>
                        <option value="deleted" {{ request('status') === 'deleted' ? 'selected' : '' }}>Sampah (Soft Deleted)</option>
                    </select>

                    <select name="district_id" data-rovix-select onchange="this.form.submit()" class="px-3.5 py-2 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[12px] focus:border-[#0F172A] outline-none transition cursor-pointer">
                        <option value="">Semua Wilayah</option>
                        @foreach($districts as $district)
                            <option value="{{ $district->id }}" {{ (string) request('district_id') === (string) $district->id ? 'selected' : '' }}>
                                {{ $district->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="category_id" data-rovix-select onchange="this.form.submit()" class="px-3.5 py-2 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[12px] focus:border-[#0F172A] outline-none transition cursor-pointer">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>
                                [Lv.{{ $category->severity_level }}] {{ $category->category_name }}
                            </option>
                        @endforeach
                    </select>

                    @if(request()->filled('search') || request()->filled('district_id') || request()->filled('category_id') || (request()->filled('status') && request('status') !== 'all'))
                        <a href="{{ route('admin.verification.index') }}"
                            class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-full text-[12px] font-medium transition text-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <!-- PANEL 1: TABEL ANTREAN VERIFIKASI (3 KOLOM LEGA) -->
            <div id="verificationQueuePanel">
                <div>
                    <table class="w-full text-left block md:table">
                        <thead class="hidden md:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                            <tr>
                                <th class="px-5 py-3 font-medium">Laporan</th>
                                <th class="px-4 py-3 font-medium whitespace-nowrap">Status &amp; AI</th>
                                <th class="px-5 py-3 font-medium text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="block md:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                            @forelse($reports as $report)
                                @php
                                    $photoSrc = str_starts_with((string) $report->photo_url, 'http')
                                        ? $report->photo_url
                                        : asset('storage/' . ltrim((string) $report->photo_url, '/'));
                                    $severity = (int) ($report->category->severity_level ?? 1);
                                    $duplicates = $report->nearby_duplicates ?? collect();
                                @endphp
                                <tr class="block md:table-row p-4 md:p-0 space-y-3 md:space-y-0 hover:bg-slate-50/70 align-top transition-colors">
                                    <!-- Kolom 1: Foto, Tiket, Deskripsi, Lokasi & Duplikasi -->
                                    <td class="block md:table-cell md:px-5 md:py-4">
                                        <div class="flex items-start gap-3.5">
                                            <a href="{{ route('admin.verification.show', $report->id) }}"
                                                class="w-12 h-12 rounded-xl border border-slate-200 bg-slate-100 overflow-hidden shrink-0 flex items-center justify-center mt-0.5">
                                                <img src="{{ $photoSrc }}"
                                                    alt="Foto {{ $report->ticket_code }}"
                                                    class="w-full h-full object-cover"
                                                    onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                                <div class="hidden flex-col items-center justify-center text-slate-400 p-1">
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                        <path d="M4 19L9 5"/><path d="M15 5L20 19"/><path d="M12 6V8"/><path d="M12 11V13"/><path d="M12 16V18"/>
                                                    </svg>
                                                </div>
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-1">
                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                    <a href="{{ route('admin.verification.show', $report->id) }}"
                                                        class="font-mono-tech font-semibold text-[#101010] hover:text-[#1E3A8A] transition text-[13px]">
                                                        {{ $report->ticket_code }}
                                                    </a>
                                                    <span class="text-slate-300">&bull;</span>
                                                    <span class="text-[12px] font-medium text-slate-700">
                                                        {{ $report->category->category_name ?? 'Kerusakan Jalan' }}
                                                    </span>
                                                    <span class="font-mono-tech text-[11px] font-medium {{ $severity >= 4 ? 'text-amber-700' : 'text-slate-500' }}">
                                                        Lv.{{ $severity }}/5
                                                    </span>
                                                </div>

                                                <p class="text-[#101010] line-clamp-2 leading-5">{{ $report->description }}</p>

                                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 pt-0.5 text-[12px] text-slate-500">
                                                    <span>{{ $report->user->name ?? 'Warga Pelapor' }}</span>
                                                    <span class="font-mono-tech text-[11px] text-slate-400">{{ $report->created_at?->format('d/m/Y H:i') }}</span>
                                                    <span class="text-slate-300">&bull;</span>
                                                    <span class="font-medium text-slate-700">{{ $report->district->name ?? '-' }}</span>
                                                    <button type="button"
                                                        onclick="focusReportMarker({{ $report->id }}, {{ (float) $report->latitude }}, {{ (float) $report->longitude }})"
                                                        class="inline-flex items-center gap-1 text-[#1E3A8A] hover:text-[#172554] font-medium hover:underline transition">
                                                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                                                        </svg>
                                                        Fokus Peta
                                                    </button>

                                                    @if(! $report->is_archived)
                                                        @if($duplicates->isNotEmpty())
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[11px] font-medium"
                                                                title="Terdeteksi {{ $duplicates->count() }} laporan lain dalam radius < 30m ({{ $duplicates->first()->ticket_code }}: {{ $duplicates->first()->distance_meters }}m)">
                                                                <svg class="w-3 h-3 text-amber-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                                                Duplikat {{ $duplicates->first()->distance_meters }}m
                                                            </span>
                                                        @else
                                                            <span class="text-[11px] text-slate-400">Aman (&gt;30m)</span>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Kolom 2: Status & Skor AI Vision -->
                                    <td class="block md:table-cell md:px-4 md:py-4 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1">
                                            @if($report->status === 'submitted')
                                                <span class="px-2.5 py-0.5 rounded-full font-medium text-[11px] bg-amber-50 text-amber-700">Submitted</span>
                                            @elseif($report->status === 'verified')
                                                <span class="px-2.5 py-0.5 rounded-full font-medium text-[11px] bg-sky-50 text-sky-700">Verified</span>
                                            @elseif($report->status === 'in_progress')
                                                <span class="px-2.5 py-0.5 rounded-full font-medium text-[11px] bg-[#0F172A] text-white">In Progress</span>
                                            @elseif($report->status === 'resolved')
                                                <span class="px-2.5 py-0.5 rounded-full font-medium text-[11px] bg-emerald-50 text-[#15803D]">Resolved</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full font-medium text-[11px] bg-red-50 text-red-700">Rejected</span>
                                            @endif
                                            @if($report->trashed())
                                                <span class="px-2 py-0.5 rounded-full bg-slate-800 text-white text-[11px] font-medium">Soft Deleted</span>
                                            @elseif($report->archived_at)
                                                <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[11px] font-medium">Diarsipkan</span>
                                            @endif
                                        </div>

                                        @if($report->parentReport)
                                            <a href="{{ route('admin.verification.show', $report->parentReport->id) }}"
                                                class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-mono-tech text-[11px] font-medium hover:underline">
                                                Merged &rarr; {{ $report->parentReport->ticket_code }}
                                            </a>
                                        @endif

                                        <div class="mt-2 inline-flex items-center gap-1.5 text-[11px] text-slate-600 font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $report->ai_validation ? 'bg-[#16A34A]' : 'bg-amber-500' }}"></span>
                                            <span>AI {{ $report->ai_validation ? 'Valid' : 'Manual' }}</span>
                                            <span class="font-mono-tech text-slate-500">{{ number_format((float) $report->ai_confidence, 1) }}%</span>
                                        </div>
                                    </td>

                                    <!-- Kolom 3: Tindakan Verifikasi (Primary + Dropdown Lainnya) -->
                                    <td class="block md:table-cell md:px-5 md:py-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-4 border-t md:border-t-0 border-slate-100">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if($report->is_archived)
                                                <a href="{{ route('admin.verification.show', $report->id) }}"
                                                    class="px-3 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                                                    Detail
                                                </a>
                                                <form action="{{ route('admin.verification.restore', $report->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                        class="px-3 py-1.5 bg-[#0F172A] hover:bg-slate-800 text-white rounded-full text-[12px] font-medium transition">
                                                        Pulihkan
                                                    </button>
                                                </form>
                                            @elseif($report->status === 'submitted')
                                                <button type="button"
                                                    onclick="openApproveModal({{ $report->id }}, '{{ $report->ticket_code }}', '{{ addslashes(Str::limit($report->description, 70)) }}')"
                                                    class="px-3 py-1.5 bg-[#1E3A8A] hover:bg-[#172554] text-white rounded-full text-[12px] font-medium transition">
                                                    Approve
                                                </button>
                                                <a href="{{ route('admin.verification.show', $report->id) }}"
                                                    class="px-3 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                                                    Detail
                                                </a>
                                                <div class="relative inline-block text-left">
                                                    <button type="button" onclick="toggleRowActionMenu(this)"
                                                        aria-haspopup="true" aria-expanded="false" title="Tindakan lainnya"
                                                        class="p-1.5 rounded-full bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 transition inline-flex items-center justify-center">
                                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.75"/><circle cx="12" cy="12" r="1.75"/><circle cx="19" cy="12" r="1.75"/></svg>
                                                    </button>
                                                    <div class="row-action-menu hidden fixed z-[1100] w-44 whitespace-normal rounded-2xl bg-white border border-slate-200/90 shadow-xl py-1.5 text-left">
                                                        <button type="button"
                                                            onclick="closeAllRowActionMenus(); openMergeModal({{ $report->id }}, '{{ $report->ticket_code }}', '{{ addslashes(Str::limit($report->description, 70)) }}', {{ $duplicates->first()->id ?? 'null' }})"
                                                            class="block w-full px-3.5 py-2 text-[12px] font-medium text-amber-800 hover:bg-amber-50 text-left transition">
                                                            Merge Duplikat
                                                        </button>
                                                        <button type="button"
                                                            onclick="closeAllRowActionMenus(); openRejectModal({{ $report->id }}, '{{ $report->ticket_code }}', '{{ addslashes(Str::limit($report->description, 70)) }}')"
                                                            class="block w-full px-3.5 py-2 text-[12px] font-medium text-red-700 hover:bg-red-50 text-left transition">
                                                            Reject Laporan
                                                        </button>
                                                        <div class="my-1 border-t border-slate-100"></div>
                                                        <button type="button"
                                                            onclick="closeAllRowActionMenus(); openDeleteSpamModal({{ $report->id }}, '{{ $report->ticket_code }}', '{{ addslashes(Str::limit($report->description, 70)) }}')"
                                                            class="block w-full px-3.5 py-2 text-[12px] font-medium text-slate-600 hover:bg-red-50 hover:text-red-700 text-left transition">
                                                            Hapus / Arsip Spam
                                                        </button>
                                                    </div>
                                                </div>
                                            @elseif(in_array($report->status, ['verified', 'rejected'], true) && !$report->workOrder)
                                                @if($report->status === 'rejected')
                                                    <button type="button"
                                                        onclick="openApproveModal({{ $report->id }}, '{{ $report->ticket_code }}', '{{ addslashes(Str::limit($report->description, 70)) }}')"
                                                        class="px-3 py-1.5 bg-[#1E3A8A] hover:bg-[#172554] text-white rounded-full text-[12px] font-medium transition">
                                                        Approve
                                                    </button>
                                                @endif
                                                <a href="{{ route('admin.verification.show', $report->id) }}"
                                                    class="px-3 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                                                    Detail
                                                </a>
                                                @if($report->status === 'verified')
                                                    <a href="{{ route('admin.verification.edit', $report->id) }}"
                                                        class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-[#101010] rounded-full text-[12px] font-medium transition">
                                                        Ubah Status
                                                    </a>
                                                @else
                                                    <div class="relative inline-block text-left">
                                                        <button type="button" onclick="toggleRowActionMenu(this)"
                                                            aria-haspopup="true" aria-expanded="false" title="Tindakan lainnya"
                                                            class="p-1.5 rounded-full bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 transition inline-flex items-center justify-center">
                                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.75"/><circle cx="12" cy="12" r="1.75"/><circle cx="19" cy="12" r="1.75"/></svg>
                                                        </button>
                                                        <div class="row-action-menu hidden fixed z-[1100] w-44 whitespace-normal rounded-2xl bg-white border border-slate-200/90 shadow-xl py-1.5 text-left">
                                                            <a href="{{ route('admin.verification.edit', $report->id) }}"
                                                                class="block w-full px-3.5 py-2 text-[12px] font-medium text-[#101010] hover:bg-slate-50 transition">
                                                                Ubah Status
                                                            </a>
                                                            <button type="button"
                                                                onclick="closeAllRowActionMenus(); openMergeModal({{ $report->id }}, '{{ $report->ticket_code }}', '{{ addslashes(Str::limit($report->description, 70)) }}', {{ $report->parent_report_id ?? ($duplicates->first()->id ?? 'null') }})"
                                                                class="block w-full px-3.5 py-2 text-[12px] font-medium text-amber-800 hover:bg-amber-50 text-left transition">
                                                                Merge Duplikat
                                                            </button>
                                                            <div class="my-1 border-t border-slate-100"></div>
                                                            <button type="button"
                                                                onclick="closeAllRowActionMenus(); openDeleteSpamModal({{ $report->id }}, '{{ $report->ticket_code }}', '{{ addslashes(Str::limit($report->description, 70)) }}')"
                                                                class="block w-full px-3.5 py-2 text-[12px] font-medium text-red-700 hover:bg-red-50 text-left transition">
                                                                Hapus / Arsip Spam
                                                            </button>
                                                        </div>
                                                    </div>
                                                @endif
                                            @else
                                                <a href="{{ route('admin.verification.show', $report->id) }}"
                                                    class="px-3 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                                                    Detail
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr class="block md:table-row">
                                    <td colspan="3" class="block md:table-cell px-5 py-10 text-center text-slate-400">
                                        Tidak ada laporan kerusakan jalan yang sesuai dengan filter pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($reports->hasPages())
                    <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                        {{ $reports->links() }}
                    </div>
                @endif
            </div>

            <!-- PANEL 2 (TAB): RIWAYAT AKTIVITAS & AUDIT LOG VERIFIKASI -->
            <div id="verificationAuditLogPanel" class="hidden">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex items-center justify-between gap-2">
                    <span class="text-[12px] text-slate-600">10 aktivitas verifikasi & pengarsipan terbaru</span>
                    <button type="button" onclick="toggleAuditLogTab(false)"
                        class="text-[12px] font-medium text-[#0F172A] hover:text-[#1E3A8A] transition">
                        &larr; Kembali ke Antrean
                    </button>
                </div>
                <div class="overflow-x-auto max-h-[420px] overflow-y-auto overscroll-contain">
                    <table class="w-full text-left">
                        <thead class="sticky top-0 z-10 bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                            <tr>
                                <th class="px-4 py-3 font-medium">Waktu Log</th>
                                <th class="px-4 py-3 font-medium">Tiket & Wilayah</th>
                                <th class="px-4 py-3 font-medium">Verifikator & Aksi</th>
                                <th class="px-4 py-3 font-medium">Transisi Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-[13px] leading-5">
                            @forelse($auditLogs as $log)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-4 py-3 font-mono-tech text-[12px] text-slate-500 whitespace-nowrap">
                                        {{ $log->created_at ? \Illuminate\Support\Carbon::parse($log->created_at)->format('d/m/Y H:i') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if($log->report)
                                            <a href="{{ route('admin.verification.show', $log->report->id) }}"
                                                class="font-mono-tech font-medium text-[#101010] hover:text-[#1E3A8A] transition">
                                                {{ $log->report->ticket_code }}
                                            </a>
                                            <span class="block text-[12px] text-slate-500">{{ $log->report->district->name ?? '-' }}</span>
                                        @else
                                            <span class="font-mono-tech text-slate-400">Tiket #{{ $log->report_id }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-[#101010]">{{ $log->user->name ?? 'Sistem ROVIX' }}</div>
                                        <span class="font-mono-tech text-[12px] text-slate-600">{{ $log->action_name }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5 text-[12px] font-medium">
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ $log->previous_status ?? 'none' }}</span>
                                            <span class="text-slate-400">&rarr;</span>
                                            <span class="px-2 py-0.5 rounded-full {{ $log->new_status === 'verified' ? 'bg-sky-50 text-sky-700' : ($log->new_status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]') }}">
                                                {{ $log->new_status }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-slate-400">
                                        Belum ada catatan aktivitas di dalam Audit Log.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (STICKY): PETA WEB GIS SEJAJAR DENGAN TABEL -->
        <div id="verificationMapPanel" class="lg:col-span-4 lg:sticky lg:top-20 rovix-card overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h3 class="font-medium text-[#101010] text-[14px] tracking-[-0.01em]">
                        Peta Sebaran Web GIS
                    </h3>
                    <span class="px-2.5 py-0.5 text-[11px] font-mono-tech font-medium bg-slate-100 text-slate-700 rounded-full">
                        {{ $mapReports->count() }} Titik
                    </span>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="resetMapBoundsBtn"
                        class="px-3 py-1 rounded-full bg-[#0F172A] text-white hover:bg-slate-800 text-[11px] font-medium transition">
                        Reset Fokus
                    </button>
                    <button type="button" onclick="toggleMapPanel(false)" title="Sembunyikan peta"
                        class="p-1.5 rounded-full text-slate-400 hover:text-[#101010] hover:bg-slate-100 transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            </div>

            <div class="p-3">
                <div id="verificationGisMap" class="w-full aspect-square min-h-[320px] max-h-[460px] rounded-xl overflow-hidden border border-slate-100 z-0"></div>
            </div>

            <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-[11px] text-slate-600">
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#C76B45]"></span> Submitted</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Verified</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#0F172A]"></span> In Progress</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#16A34A]"></span> Resolved</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-red-600"></span> Rejected</span>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI APPROVE -->
<div id="approveModal" class="fixed inset-0 z-[1200] hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-[20px] ring-1 ring-slate-900/10 max-w-md w-full p-5 sm:p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-slate-100">
            <div>
                <h4 class="font-semibold text-[15px] text-[#101010]">Verifikasi Laporan</h4>
                <p id="approveModalTicket" class="font-mono-tech text-[12px] text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeApproveModal()" aria-label="Tutup" class="p-1.5 -mr-1 -mt-1 rounded-full text-slate-400 hover:text-[#101010] hover:bg-slate-100 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="approveForm" method="POST" action="" class="mt-4 space-y-3.5">
            @csrf
            <p id="approveModalDesc" class="text-[12px] text-slate-600 bg-slate-50 px-3.5 py-2.5 rounded-xl line-clamp-2"></p>

            <div>
                <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                    Catatan <span class="font-normal text-slate-400">(opsional)</span>
                </label>
                <textarea name="notes" rows="2"
                    placeholder="Tambahkan catatan verifikasi..."
                    class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeApproveModal()"
                    class="px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-full bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium transition">
                    Setujui
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KONFIRMASI REJECT -->
<div id="rejectModal" class="fixed inset-0 z-[1200] hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-[20px] ring-1 ring-slate-900/10 max-w-md w-full p-5 sm:p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-slate-100">
            <div>
                <h4 class="font-semibold text-[15px] text-[#101010]">Tolak Laporan</h4>
                <p id="rejectModalTicket" class="font-mono-tech text-[12px] text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeRejectModal()" aria-label="Tutup" class="p-1.5 -mr-1 -mt-1 rounded-full text-slate-400 hover:text-[#101010] hover:bg-slate-100 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="rejectForm" method="POST" action="" class="mt-4 space-y-3.5">
            @csrf
            <p id="rejectModalDesc" class="text-[12px] text-slate-600 bg-slate-50 px-3.5 py-2.5 rounded-xl line-clamp-2"></p>

            <div class="space-y-2.5">
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" onclick="setRejectReason('Foto tidak menampilkan objek kerusakan jalan (Spam)')"
                        class="px-3 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-medium transition">
                        Foto bukan jalan rusak
                    </button>
                    <button type="button" onclick="setRejectReason('Laporan duplikat dengan tiket aktif dalam radius < 30 meter')"
                        class="px-3 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-medium transition">
                        Duplikat (&lt; 30m)
                    </button>
                    <button type="button" onclick="setRejectReason('Koordinat GPS tidak sesuai / berada di luar wilayah kerja Dinas PU')"
                        class="px-3 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-medium transition">
                        Koordinat tidak valid
                    </button>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                        Alasan penolakan <span class="text-red-600">*</span>
                    </label>
                    <textarea id="rejectReasonInput" name="reason" rows="2" required
                        placeholder="Tuliskan alasan penolakan..."
                        class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition"></textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeRejectModal()"
                    class="px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-[12px] font-medium transition">
                    Tolak
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PILIH TIKET INDUK UNTUK MERGE LAPORAN DUPLIKAT -->
<div id="mergeModal" class="fixed inset-0 z-[1200] hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-[20px] ring-1 ring-slate-900/10 max-w-md w-full p-5 sm:p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-slate-100">
            <div>
                <h4 class="font-semibold text-[15px] text-[#101010]">Gabungkan Duplikat</h4>
                <p id="mergeModalTicket" class="font-mono-tech text-[12px] text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeMergeModal()" aria-label="Tutup" class="p-1.5 -mr-1 -mt-1 rounded-full text-slate-400 hover:text-[#101010] hover:bg-slate-100 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="mergeForm" method="POST" action="" class="mt-4 space-y-3.5">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="rejected">
            <input type="hidden" name="redirect_to" value="index">

            <p id="mergeModalDesc" class="text-[12px] text-slate-600 bg-slate-50 px-3.5 py-2.5 rounded-xl line-clamp-2"></p>

            <div>
                <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                    Tiket Induk <span class="text-red-600">*</span>
                </label>
                <select id="mergeParentSelect" name="parent_report_id" required
                    class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition">
                    <option value="">Pilih tiket induk aktif...</option>
                    @foreach($parentCandidates ?? [] as $candidate)
                        <option value="{{ $candidate->id }}" data-candidate-id="{{ $candidate->id }}">
                            {{ $candidate->ticket_code }} &bull; {{ ucfirst(str_replace('_', ' ', $candidate->status)) }} &bull; {{ $candidate->district->name ?? '-' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                    Catatan <span class="font-normal text-slate-400">(opsional)</span>
                </label>
                <textarea name="notes" rows="2"
                    placeholder="Contoh: Laporan ganda pada titik yang sama..."
                    class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeMergeModal()"
                    class="px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-[12px] font-medium transition">
                    Gabungkan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS / ARSIP SPAM -->
<div id="deleteSpamModal" class="fixed inset-0 z-[1200] hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-[20px] ring-1 ring-slate-900/10 max-w-md w-full p-5 sm:p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-slate-100">
            <div>
                <h4 class="font-semibold text-[15px] text-[#101010]">Arsip / Hapus Tiket</h4>
                <p id="deleteSpamModalTicket" class="font-mono-tech text-[12px] text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeDeleteSpamModal()" aria-label="Tutup" class="p-1.5 -mr-1 -mt-1 rounded-full text-slate-400 hover:text-[#101010] hover:bg-slate-100 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="mt-4 space-y-3.5">
            <p id="deleteSpamModalDesc" class="text-[12px] text-slate-600 bg-slate-50 px-3.5 py-2.5 rounded-xl line-clamp-2"></p>

            <div>
                <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                    Alasan <span class="font-normal text-slate-400">(opsional)</span>
                </label>
                <textarea id="deleteSpamReasonInput" rows="2"
                    placeholder="Contoh: Tiket spam atau laporan ganda..."
                    class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition"></textarea>
                <p class="text-[11px] text-slate-500 mt-1.5">
                    Arsipkan memindahkan tiket ke tab Arsip; Hapus memindahkan tiket ke tab Sampah (Soft Delete). Keduanya tetap tercatat di Audit Log dan dapat dipulihkan.
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeDeleteSpamModal()"
                    class="px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                    Batal
                </button>

                <form id="archiveSpamForm" method="POST" action="" onsubmit="syncSpamReason('archiveReasonHidden')">
                    @csrf
                    <input type="hidden" id="archiveReasonHidden" name="reason" value="">
                    <button type="submit"
                        class="px-4 py-2 rounded-full bg-[#0F172A] hover:bg-slate-800 text-white text-[12px] font-medium transition">
                        Arsipkan
                    </button>
                </form>

                <form id="deleteSpamForm" method="POST" action="" onsubmit="syncSpamReason('deleteReasonHidden')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" id="deleteReasonHidden" name="reason" value="">
                    <button type="submit"
                        class="px-4 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-[12px] font-medium transition">
                        Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    const DEFAULT_MAP_CENTER = [-6.3338, 106.8236];
    const DEFAULT_MAP_ZOOM = 14;
    let verificationMap = null;
    let markerGroup = null;
    const markersById = {};

    function getStatusColor(status) {
        switch (status) {
            case 'submitted': return '#C76B45';
            case 'verified': return '#D97706';
            case 'in_progress': return '#0F172A';
            case 'resolved': return '#16A34A';
            case 'rejected': return '#DC2626';
            default: return '#0F172A';
        }
    }

    function resetMapFocus() {
        if (!verificationMap) return;
        if (markerGroup && markerGroup.getLayers().length > 0) {
            verificationMap.fitBounds(markerGroup.getBounds(), { padding: [40, 40], maxZoom: 16 });
        } else {
            verificationMap.setView(DEFAULT_MAP_CENTER, DEFAULT_MAP_ZOOM);
        }
    }

    function createCustomMarkerIcon(status, severity) {
        const bgColor = getStatusColor(status);
        return L.divIcon({
            className: 'custom-rovix-marker',
            html: `
                <div style="
                    width: 28px;
                    height: 28px;
                    border-radius: 9999px;
                    background: ${bgColor};
                    border: 2.5px solid #F4F1EA;
                    box-shadow: 0 2px 6px rgba(0,0,0,0.35);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    color: #FFFFFF;
                    font-family: 'JetBrains Mono', monospace;
                    font-size: 11px;
                    font-weight: 700;
                " title="Severity Lv.${severity}">${severity}</div>
            `,
            iconSize: [28, 28],
            iconAnchor: [14, 14],
            popupAnchor: [0, -14]
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const mapContainer = document.getElementById('verificationGisMap');
        if (!mapContainer || typeof L === 'undefined') return;

        verificationMap = L.map(mapContainer).setView(DEFAULT_MAP_CENTER, DEFAULT_MAP_ZOOM);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors • ROVIX Web GIS'
        }).addTo(verificationMap);

        markerGroup = L.featureGroup().addTo(verificationMap);
        const reportsData = @json($mapReports);

        reportsData.forEach(item => {
            if (item.latitude == null || item.longitude == null) return;

            const latLng = [item.latitude, item.longitude];
            const statusColor = getStatusColor(item.status);
            const marker = L.marker(latLng, {
                icon: createCustomMarkerIcon(item.status, item.severity_level)
            }).addTo(markerGroup);

            const popupHtml = `
                <div style="min-width: 230px; max-width: 260px; font-family: 'Plus Jakarta Sans', sans-serif; color: #353A37;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:6px; margin-bottom:6px;">
                        <span style="font-family:'JetBrains Mono',monospace; font-weight:700; font-size:12px; color:#263B36;">
                            ${item.ticket_code}
                        </span>
                        <span style="background:${statusColor}; color:#fff; font-family:'JetBrains Mono',monospace; font-size:9px; font-weight:700; padding:2px 6px; border-radius:4px; text-transform:uppercase;">
                            ${item.status}
                        </span>
                    </div>
                    <div style="font-size:11px; font-weight:600; color:#263B36; margin-bottom:4px;">
                        ${item.category_name} (Lv.${item.severity_level}/5)
                    </div>
                    <p style="font-size:11px; line-height:1.35; margin:0 0 6px 0; color:#353A37;">
                        ${item.description}
                    </p>
                    <div style="font-size:10px; color:#555; background:#E9E5DA; padding:5px 7px; border-radius:4px; margin-bottom:8px; font-family:'JetBrains Mono',monospace;">
                        <div>Wilayah: <b>${item.district_name}</b></div>
                        <div>Skor AI: <b>${item.ai_confidence}%</b> (${item.ai_validation ? 'VALID' : 'CEK MANUAL'})</div>
                        <div>Pelapor: ${item.reporter_name}</div>
                    </div>
                    <a href="${item.show_url}" style="display:block; text-align:center; background:#263B36; color:#E9E5DA; text-decoration:none; font-size:11px; font-weight:600; padding:6px 10px; border-radius:4px;">
                        Tinjau & Verifikasi Tiket &rarr;
                    </a>
                </div>
            `;

            marker.bindPopup(popupHtml);
            markersById[item.id] = marker;
        });

        resetMapFocus();

        const resetBtn = document.getElementById('resetMapBoundsBtn');
        if (resetBtn) {
            resetBtn.addEventListener('click', resetMapFocus);
        }

        setTimeout(() => verificationMap.invalidateSize(), 150);
        if (window.ResizeObserver) {
            new ResizeObserver(() => verificationMap.invalidateSize()).observe(mapContainer);
        }
    });

    function setMapPanelOpen(open) {
        const panel = document.getElementById('verificationMapPanel');
        const left = document.getElementById('verificationLeftColumn');
        const label = document.getElementById('toggleMapPanelLabel');
        if (!panel || !left) return;

        panel.classList.toggle('hidden', !open);
        if (open) {
            panel.classList.remove('rovix-panel-enter');
            void panel.offsetWidth;
            panel.classList.add('rovix-panel-enter');
        }
        left.classList.toggle('lg:col-span-8', open);
        left.classList.toggle('lg:col-span-12', !open);
        if (label) label.textContent = open ? 'Sembunyikan Peta' : 'Tampilkan Peta';

        if (open && verificationMap) {
            setTimeout(() => verificationMap.invalidateSize(), 150);
        }
    }

    function closeAllRowActionMenus() {
        document.querySelectorAll('.row-action-menu').forEach(menu => menu.classList.add('hidden'));
        document.querySelectorAll('[aria-expanded="true"][aria-haspopup="true"]').forEach(btn => btn.setAttribute('aria-expanded', 'false'));
    }

    function toggleRowActionMenu(btn) {
        const menu = btn?.nextElementSibling;
        if (!menu) return;
        const willOpen = menu.classList.contains('hidden');
        closeAllRowActionMenus();
        if (!willOpen) return;

        menu.classList.remove('hidden');
        btn.setAttribute('aria-expanded', 'true');

        const rect = btn.getBoundingClientRect();
        const menuHeight = menu.offsetHeight || 130;
        const openUpward = (window.innerHeight - rect.bottom) < menuHeight + 16;
        menu.style.top = openUpward ? `${Math.max(8, rect.top - menuHeight - 6)}px` : `${rect.bottom + 6}px`;
        menu.style.right = `${Math.max(8, window.innerWidth - rect.right)}px`;
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.row-action-menu') && !e.target.closest('[aria-haspopup="true"]')) {
            closeAllRowActionMenus();
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllRowActionMenus();
    });
    window.addEventListener('scroll', closeAllRowActionMenus, true);

    function toggleMapPanel(forceState) {
        const panel = document.getElementById('verificationMapPanel');
        if (!panel) return;
        const nextState = typeof forceState === 'boolean' ? forceState : panel.classList.contains('hidden');
        setMapPanelOpen(nextState);
    }

    function setTabVisualState(el, active) {
        if (!el) return;
        const activeCls = (el.dataset.activeClass || '').split(' ').filter(Boolean);
        const inactiveCls = (el.dataset.inactiveClass || '').split(' ').filter(Boolean);
        el.classList.remove(...(active ? inactiveCls : activeCls));
        el.classList.add(...(active ? activeCls : inactiveCls));
        el.setAttribute('aria-selected', active ? 'true' : 'false');
    }

    function toggleAuditLogTab(forceState) {
        const queue = document.getElementById('verificationQueuePanel');
        const audit = document.getElementById('verificationAuditLogPanel');
        const form = document.getElementById('verificationFilterForm');
        const btn = document.getElementById('tabAuditLogBtn');
        if (!queue || !audit || !btn) return;

        const showAudit = typeof forceState === 'boolean' ? forceState : audit.classList.contains('hidden');
        queue.classList.toggle('hidden', showAudit);
        if (form) form.classList.toggle('hidden', showAudit);
        audit.classList.toggle('hidden', !showAudit);

        const activePanel = showAudit ? audit : queue;
        activePanel.classList.remove('rovix-panel-enter');
        void activePanel.offsetWidth;
        activePanel.classList.add('rovix-panel-enter');

        document.querySelectorAll('[data-verification-tab="queue"]').forEach((tab) => {
            setTabVisualState(tab, !showAudit && tab.dataset.isCurrent === '1');
        });
        setTabVisualState(btn, showAudit);
    }

    function focusReportMarker(reportId, lat, lng) {
        if (!verificationMap) return;
        const panel = document.getElementById('verificationMapPanel');
        const wasHidden = Boolean(panel && panel.classList.contains('hidden'));
        if (wasHidden) {
            setMapPanelOpen(true);
        }
        // Only scroll to map on narrow screens where map stacks below the table
        if (window.innerWidth < 1024 && panel) {
            panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        setTimeout(() => {
            verificationMap.invalidateSize();
            verificationMap.flyTo([lat, lng], 17, { duration: 0.6 });
            if (markersById[reportId]) {
                markersById[reportId].openPopup();
            }
        }, wasHidden ? 160 : 0);
    }

    function openApproveModal(id, ticketCode, description) {
        const modal = document.getElementById('approveModal');
        const form = document.getElementById('approveForm');
        document.getElementById('approveModalTicket').textContent = ticketCode;
        document.getElementById('approveModalDesc').textContent = description;
        form.action = `/admin/verification/${id}/approve`;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeApproveModal() {
        const modal = document.getElementById('approveModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openRejectModal(id, ticketCode, description) {
        const modal = document.getElementById('rejectModal');
        const form = document.getElementById('rejectForm');
        document.getElementById('rejectModalTicket').textContent = ticketCode;
        document.getElementById('rejectModalDesc').textContent = description;
        document.getElementById('rejectReasonInput').value = '';
        form.action = `/admin/verification/${id}/reject`;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function setRejectReason(text) {
        const input = document.getElementById('rejectReasonInput');
        if (input) {
            input.value = text;
            input.focus();
        }
    }

    function openMergeModal(id, ticketCode, description, suggestedParentId = null) {
        const modal = document.getElementById('mergeModal');
        const form = document.getElementById('mergeForm');
        const select = document.getElementById('mergeParentSelect');
        document.getElementById('mergeModalTicket').textContent = ticketCode;
        document.getElementById('mergeModalDesc').textContent = description;
        form.action = `/admin/verification/${id}`;

        if (select) {
            Array.from(select.options).forEach(opt => {
                opt.disabled = (String(opt.value) === String(id));
            });
            select.value = suggestedParentId && String(suggestedParentId) !== String(id)
                ? String(suggestedParentId)
                : '';
            select.dispatchEvent(new Event('rovix:sync'));
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeMergeModal() {
        const modal = document.getElementById('mergeModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openDeleteSpamModal(id, ticketCode, description) {
        const modal = document.getElementById('deleteSpamModal');
        document.getElementById('deleteSpamModalTicket').textContent = ticketCode;
        document.getElementById('deleteSpamModalDesc').textContent = description;
        document.getElementById('deleteSpamReasonInput').value = '';
        document.getElementById('archiveSpamForm').action = `/admin/verification/${id}/archive`;
        document.getElementById('deleteSpamForm').action = `/admin/verification/${id}`;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDeleteSpamModal() {
        const modal = document.getElementById('deleteSpamModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function syncSpamReason(targetHiddenId) {
        const reason = document.getElementById('deleteSpamReasonInput')?.value || '';
        const hidden = document.getElementById(targetHiddenId);
        if (hidden) {
            hidden.value = reason;
        }
    }

    ['approveModal', 'rejectModal', 'mergeModal', 'deleteSpamModal'].forEach((id) => {
        const el = document.getElementById(id);
        el?.addEventListener('click', (e) => {
            if (e.target === el) {
                el.classList.add('hidden');
                el.classList.remove('flex');
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        ['approveModal', 'rejectModal', 'mergeModal', 'deleteSpamModal'].forEach((id) => {
            const el = document.getElementById(id);
            if (el && !el.classList.contains('hidden')) {
                el.classList.add('hidden');
                el.classList.remove('flex');
            }
        });
    });
</script>
@endsection
