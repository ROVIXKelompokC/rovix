@extends('layouts.app')

@section('title', 'Tugas SPK Petugas — ROVIX')
@section('header', 'Tugas SPK Lapangan')
@section('subheader', 'Daftar Surat Perintah Kerja (SPK) aktif, target SLA, dan navigasi ke lokasi perbaikan')

@section('content')
<div class="space-y-6">
    <!-- Baris 1: 3 Kartu Metrik Ringkas -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[13px] font-medium text-slate-600 truncate">SPK Ditugaskan</p>
                <p class="text-[12px] text-slate-500 mt-0.5 truncate">Siap dimulai di lapangan</p>
            </div>
            <p class="text-[24px] font-semibold font-mono-tech text-amber-600 shrink-0">{{ $stats['assigned'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[13px] font-medium text-slate-600 truncate">Sedang Dikerjakan</p>
                <p class="text-[12px] text-slate-500 mt-0.5 truncate">Perlu foto bukti selesai</p>
            </div>
            <p class="text-[24px] font-semibold font-mono-tech text-[#1D4ED8] shrink-0">{{ $stats['in_progress'] }}</p>
        </div>

        <a href="{{ route('petugas.history') }}" class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-center justify-between gap-3 group">
            <div class="min-w-0">
                <p class="text-[13px] font-medium text-slate-600 truncate">Selesai (Riwayat)</p>
                <p class="text-[12px] text-slate-500 group-hover:text-[#0F172A] mt-0.5 truncate transition">Lihat arsip riwayat</p>
            </div>
            <p class="text-[24px] font-semibold font-mono-tech text-[#16A34A] shrink-0">{{ $stats['completed'] }}</p>
        </a>
    </div>

    <!-- Baris 2: Daftar Tugas SPK Aktif -->
    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Daftar Tugas SPK Aktif</h3>
                <p class="text-[12px] text-slate-500 mt-0.5">Petugas: {{ auth()->user()->name }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('petugas.work-orders.index') }}"
                    class="px-3.5 py-1.5 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                    Update Bukti Fisik
                </a>
                <a href="{{ route('petugas.history') }}"
                    class="px-3.5 py-1.5 rounded-full bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium transition inline-flex items-center gap-1">
                    <span>Riwayat Selesai</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>

        <div class="p-5 space-y-5">
            <!-- Filter Status & Pencarian Tugas -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="relative flex-1 sm:max-w-sm">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input type="text" id="spk-search" placeholder="Cari no. SPK, kode tiket, atau deskripsi..."
                        class="w-full pl-9 pr-4 py-2 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[13px] focus:border-[#1E3A8A] outline-none transition">
                </div>
                <select id="spk-status" class="px-4 py-2 rounded-full border border-slate-200 text-[#101010] text-[13px] bg-slate-50 focus:bg-white w-full sm:w-auto focus:border-[#1E3A8A] outline-none transition">
                    <option value="">Semua Status</option>
                    <option value="assigned">Assigned</option>
                    <option value="in_progress">In Progress</option>
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="spk-list">
                @forelse($myWorkOrders as $wo)
                    @php
                        $overdue = $wo->target_sla && $wo->target_sla->isPast() && ! $wo->target_sla->isToday();
                    @endphp
                    <div class="spk-card rounded-[20px] border border-slate-200/80 bg-slate-50/50 hover:bg-white hover:border-slate-300/80 p-5 flex flex-col justify-between gap-4 transition"
                        data-status="{{ $wo->work_status }}"
                        data-search="{{ strtolower($wo->spk_number . ' ' . ($wo->report->ticket_code ?? '') . ' ' . ($wo->report->description ?? '')) }}">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono-tech font-semibold text-[13px] text-[#101010]">{{ $wo->spk_number }}</span>
                                <div class="flex items-center gap-1.5">
                                    @if($overdue)
                                        <span class="px-2.5 py-0.5 rounded-full bg-red-50 text-red-700 text-[11px] font-medium">Terlambat</span>
                                    @endif
                                    <span class="px-2.5 py-0.5 text-[12px] font-medium rounded-full
                                        {{ $wo->work_status === 'in_progress' ? 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ ucfirst(str_replace('_', ' ', $wo->work_status)) }}
                                    </span>
                                </div>
                            </div>

                            <p class="font-medium text-[#101010] text-[14px] leading-6 line-clamp-2">{{ $wo->report->description ?? '-' }}</p>

                            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-200/70 text-[12px] text-slate-600">
                                <div>
                                    <span class="text-slate-400 block">Tiket &amp; Wilayah</span>
                                    <span class="font-mono-tech font-medium text-[#101010]">{{ $wo->report->ticket_code ?? '-' }}</span>
                                    <span class="block text-slate-600 truncate">{{ $wo->report->district->name ?? '-' }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">Kategori &amp; SLA</span>
                                    <span class="text-[#101010] font-medium truncate block">{{ $wo->report->category->category_name ?? '-' }}</span>
                                    <span class="font-mono-tech {{ $overdue ? 'text-red-700 font-medium' : 'text-slate-600' }}">SLA {{ $wo->target_sla?->format('d/m/Y') ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-200/70 flex flex-wrap items-center justify-end gap-2">
                            @if($wo->report)
                                <a target="_blank" rel="noopener"
                                    href="https://www.google.com/maps/dir/?api=1&destination={{ $wo->report->latitude }},{{ $wo->report->longitude }}"
                                    class="px-3.5 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition text-center flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-[#1E3A8A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span>Navigasi Google Maps</span>
                                </a>
                            @endif
                            <a href="{{ route('petugas.work-orders.show', $wo) }}"
                                class="px-4 py-2 bg-[#1E3A8A] hover:bg-[#172554] text-white rounded-full text-[12px] font-medium transition text-center flex-1 sm:flex-none">
                                Detail SPK
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-2 text-center py-10 px-4 rounded-2xl bg-slate-50 border border-slate-100 text-slate-500 text-[13px]">
                        Tidak ada tugas SPK aktif saat ini. Cek
                        <a href="{{ route('petugas.history') }}" class="text-[#1E3A8A] font-medium hover:underline">Riwayat Pengerjaan</a>
                        untuk melihat SPK yang telah selesai.
                    </div>
                @endforelse
            </div>
            <p id="spk-empty" class="hidden text-center py-8 text-slate-500 text-[13px]">Tidak ada SPK yang cocok dengan pencarian atau filter.</p>
        </div>
    </div>
</div>

<script>
    (function () {
        var search = document.getElementById('spk-search');
        var status = document.getElementById('spk-status');
        var empty = document.getElementById('spk-empty');
        var cards = document.querySelectorAll('.spk-card');
        function apply() {
            var q = search.value.trim().toLowerCase();
            var st = status.value;
            var shown = 0;
            cards.forEach(function (c) {
                var ok = (!st || c.dataset.status === st) && (!q || c.dataset.search.indexOf(q) !== -1);
                c.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });
            empty.classList.toggle('hidden', shown > 0 || cards.length === 0);
        }
        search.addEventListener('input', apply);
        status.addEventListener('change', apply);
    })();
</script>
@endsection
