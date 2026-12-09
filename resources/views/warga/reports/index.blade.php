@extends('layouts.app')

@section('title', 'Riwayat Laporan Saya — ROVIX')
@section('header', 'Riwayat Laporan Saya')
@section('subheader', 'Pantau progres verifikasi, pengerjaan, dan hasil perbaikan aduan Anda')

@section('content')
<div class="space-y-5">
    <!-- Ringkasan Statistik Status Laporan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Total Laporan</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $stats['total'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Menunggu</p>
            <p class="text-[22px] font-semibold font-mono-tech text-amber-600">{{ $stats['submitted'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Diproses</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#1D4ED8]">{{ $stats['in_progress'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Selesai</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#16A34A]">{{ $stats['resolved'] }}</p>
        </div>
    </div>

    <!-- Daftar & Filter Terpadu -->
    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Daftar Tiket</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[12px] font-mono-tech font-medium">
                        {{ $reports->count() }}/{{ $reports->total() }}
                    </span>
                </div>

                <a href="{{ route('warga.reports.create') }}"
                    class="px-4 py-2 rounded-full text-[12px] font-medium bg-[#1E3A8A] hover:bg-[#172554] text-white transition inline-flex items-center gap-1.5 shadow-xs shrink-0">
                    <svg class="w-3.5 h-3.5 text-[#F59E0B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Buat Laporan Baru</span>
                </a>
            </div>

            <form action="{{ route('warga.reports.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-auto sm:flex-1 sm:min-w-[220px]">
                    <button type="submit" aria-label="Cari laporan" title="Cari (Enter)"
                        class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 hover:text-[#101010] transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari kode tiket atau deskripsi... (Enter)"
                        class="w-full pl-10 pr-4 py-2 text-[13px] leading-5 bg-slate-50 border border-slate-200 rounded-full focus:bg-white focus:outline-none focus:border-[#1E3A8A] text-[#101010] transition">
                </div>

                <select name="status" data-rovix-select onchange="this.form.submit()"
                    class="px-4 py-2 text-[13px] leading-5 bg-slate-50 border border-slate-200 rounded-full focus:bg-white focus:outline-none focus:border-[#1E3A8A] text-slate-700 transition">
                    <option value="all" {{ request('status') == 'all' || !request('status') ? 'selected' : '' }}>Semua Status</option>
                    <option value="submitted" {{ request('status') == 'submitted' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                    <option value="verified" {{ request('status') == 'verified' ? 'selected' : '' }}>Terverifikasi</option>
                    <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>Sedang Diperbaiki</option>
                    <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Selesai Diperbaiki</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Ditolak / Spam</option>
                </select>

                @if(request()->filled('search') || (request()->filled('status') && request('status') !== 'all'))
                    <a href="{{ route('warga.reports.index') }}" class="px-3.5 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-[12px] text-slate-700 font-medium transition">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($reports as $report)
            @php
                $statusBadge = match($report->status) {
                    'resolved' => ['Selesai Diperbaiki', 'bg-emerald-50 text-[#15803D] border border-emerald-200'],
                    'in_progress' => ['Sedang Diperbaiki', 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]'],
                    'verified' => ['Terverifikasi', 'bg-[#EFF6FF] text-[#1E3A8A] border border-[#BFDBFE]'],
                    'rejected' => ['Ditolak / Spam', 'bg-red-50 text-red-700 border border-red-200'],
                    default => ['Menunggu Verifikasi', 'bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A]'],
                };
            @endphp
            <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50/70 transition-colors">
                <div class="flex items-start gap-3.5 min-w-0 flex-1">
                    <a href="{{ route('warga.reports.show', $report->id) }}"
                        class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-slate-100 border border-slate-200/80 overflow-hidden shrink-0 block">
                        <img src="{{ $report->photo_src }}" alt="{{ $report->ticket_code }}"
                            class="w-full h-full object-cover"
                            onerror="this.onerror=null; this.src='https://placehold.co/160x160/0F172A/FFFFFF?text=Foto+Jalan';">
                    </a>

                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12px]">
                            <a href="{{ route('warga.reports.show', $report->id) }}"
                                class="font-mono-tech font-semibold text-[#101010] hover:text-[#1E3A8A] transition text-[13px]">
                                {{ $report->ticket_code }}
                            </a>
                            <span class="text-slate-300">&bull;</span>
                            <span class="text-slate-600 font-medium">{{ $report->district->name ?? 'Kecamatan' }}</span>
                            @if($report->category)
                                <span class="text-slate-300">&bull;</span>
                                <span class="text-slate-500">{{ $report->category->category_name }}</span>
                            @endif
                        </div>

                        <p class="font-medium text-[#101010] text-[14px] leading-5 line-clamp-1 sm:line-clamp-2">
                            {{ $report->description }}
                        </p>

                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[12px] text-slate-500">
                            <span class="font-mono-tech">{{ $report->created_at?->format('d/m/Y H:i') }}</span>
                            <span>&bull;</span>
                            <span class="font-mono-tech {{ $report->ai_validation ? 'text-[#1E3A8A] font-medium' : 'text-amber-700' }}">
                                AI {{ number_format($report->ai_confidence, 1) }}%
                            </span>
                            @if($report->workOrder)
                                <span>&bull;</span>
                                <span class="font-mono-tech text-slate-700">SPK {{ $report->workOrder->spk_number }}</span>
                            @endif
                            @if($report->rating)
                                <span>&bull;</span>
                                <span class="font-mono-tech text-amber-700">Rating {{ $report->rating->score }}/5</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-2 shrink-0">
                    <span class="px-2.5 py-1 rounded-full text-[12px] font-medium {{ $statusBadge[1] }}">
                        {{ $statusBadge[0] }}
                    </span>

                    <a href="{{ route('warga.reports.show', $report->id) }}"
                        class="px-3.5 py-1.5 rounded-full text-[12px] font-medium bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 transition inline-flex items-center gap-1">
                        <span>Detail</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                    </a>
                </div>
            </div>
            @empty
            <div class="p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-600 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <h4 class="font-medium text-[15px] text-[#101010]">Belum Ada Laporan Ditemukan</h4>
                <p class="text-[13px] text-slate-500 mt-1 max-w-sm mx-auto">
                    @if(request()->filled('search') || (request()->filled('status') && request('status') !== 'all'))
                        Tidak ada laporan yang cocok dengan filter pencarian Anda.
                    @else
                        Anda belum memiliki laporan aduan kerusakan jalan.
                    @endif
                </p>
                <div class="mt-4 flex items-center justify-center gap-2">
                    @if(request()->filled('search') || (request()->filled('status') && request('status') !== 'all'))
                        <a href="{{ route('warga.reports.index') }}" class="px-4 py-2 text-[12px] font-medium rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                            Reset Filter
                        </a>
                    @endif
                    <a href="{{ route('warga.reports.create') }}" class="px-4 py-2 text-[12px] font-medium rounded-full bg-[#0F172A] hover:bg-slate-800 text-white transition inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Buat Laporan Sekarang</span>
                    </a>
                </div>
            </div>
            @endforelse
        </div>

        @if($reports->hasPages())
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
            {{ $reports->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
