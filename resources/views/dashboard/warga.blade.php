@extends('layouts.app')

@section('title', 'Portal Pelapor — ROVIX')
@section('header', 'Beranda Pelapor')
@section('subheader', 'Pantau progres tindak lanjut laporan kerusakan jalan secara transparan')

@section('content')
<div class="space-y-5">
    <!-- Hero Action Strip (Clean White Card) -->
    <div class="rovix-card px-5 py-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#EFF6FF] text-[#1E3A8A] text-[11px] font-bold tracking-wide">
                Portal Publik Dinas PU
            </span>
            <h3 class="text-[18px] sm:text-[20px] font-semibold text-[#0F172A] tracking-[-0.02em] leading-7 mt-1.5">
                Halo, {{ auth()->user()->name }}
            </h3>
            <p class="text-[13px] leading-5 text-slate-500 mt-0.5">
                Pantau progres verifikasi hingga penyelesaian perbaikan jalan dari akun Anda.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('warga.reports.index') }}"
                class="px-4 py-2 rounded-full text-[12px] font-medium leading-4 tracking-[-0.01em] bg-white hover:bg-[#EFF6FF] text-[#1E3A8A] border border-[#CBD5E1] transition">
                Lihat Semua Riwayat
            </a>
            <a href="{{ route('warga.reports.create') }}"
                class="px-4 py-2 rounded-full text-[12px] font-medium leading-4 tracking-[-0.01em] bg-[#1E3A8A] hover:bg-[#172554] text-white transition inline-flex items-center gap-1.5 shadow-xs">
                <svg class="w-3.5 h-3.5 text-[#F59E0B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Buat Laporan</span>
            </a>
        </div>
    </div>

    <!-- 4 Kartu Metrik Ringkas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Total Laporan</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#0F172A]">{{ $stats['total'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Menunggu</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#D97706]">{{ $stats['submitted'] }}</p>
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

    <!-- Feed Tiket Terbaru -->
    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-semibold text-[#0F172A] text-[15px] tracking-[-0.01em] leading-[22px]">Riwayat & Status Tiket Laporan</h3>
                <p class="text-[13px] text-slate-500 mt-0.5">Daftar pengaduan terbaru dari akun Anda</p>
            </div>
            <a href="{{ route('warga.reports.index') }}" class="text-[13px] font-semibold text-[#1E3A8A] hover:text-[#D97706] transition inline-flex items-center gap-1">
                <span>Semua tiket</span>
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
            </a>
        </div>

        <div class="divide-y divide-[#E2E8F0]/80">
            @forelse($myReports as $report)
                <a href="{{ route('warga.reports.show', $report->id) }}"
                    class="group p-4 sm:px-5 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#F8FAFC] transition-colors">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="px-2.5 py-0.5 bg-[#1E3A8A] text-white font-mono-tech font-medium text-[12px] rounded-full">{{ $report->ticket_code }}</span>
                            <span class="text-[12px] font-mono-tech text-slate-400">{{ $report->created_at?->format('d/m/Y H:i') }}</span>
                            <span class="px-2.5 py-0.5 text-[12px] font-mono-tech rounded-full bg-slate-100 text-slate-600 border border-[#E2E8F0]">
                                Skor AI: <span class="font-semibold text-[#1E3A8A]">{{ $report->ai_confidence }}%</span>
                            </span>
                        </div>
                        <h4 class="font-medium text-[#0F172A] text-[13px] leading-5 truncate">{{ $report->description }}</h4>
                        <p class="text-[12px] text-slate-500 mt-1 break-words">
                            {{ $report->district->name ?? '-' }} / {{ $report->category->category_name ?? '-' }} /
                            <span class="font-mono text-[11px]">{{ $report->latitude }}, {{ $report->longitude }}</span>
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5 self-start sm:self-center shrink-0">
                        @php
                            $statusBadgeClass = match($report->status) {
                                'resolved' => 'bg-emerald-50 text-[#15803D] border border-emerald-200',
                                'in_progress' => 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]',
                                'verified' => 'bg-[#EFF6FF] text-[#1E3A8A] border border-[#BFDBFE]',
                                'rejected' => 'bg-red-50 text-red-700 border border-red-200',
                                default => 'bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A]',
                            };
                        @endphp
                        <span class="px-3 py-1 rounded-full text-[12px] font-medium {{ $statusBadgeClass }}">
                            {{ ucfirst(str_replace('_', ' ', $report->status)) }}
                        </span>
                        <span class="w-8 h-8 rounded-full border border-[#E2E8F0] bg-white text-[#1E3A8A] group-hover:bg-[#EFF6FF] group-hover:border-[#BFDBFE] flex items-center justify-center transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                        </span>
                    </div>
                </a>
            @empty
                <div class="p-10 text-center space-y-3">
                    <p class="text-[13px] text-slate-500">Anda belum memiliki riwayat laporan kerusakan jalan.</p>
                    <a href="{{ route('warga.reports.create') }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#1E3A8A] text-white text-[12px] font-medium hover:bg-[#172554] transition">
                        Buat Laporan Pertama
                    </a>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
