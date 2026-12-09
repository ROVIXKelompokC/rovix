@extends('layouts.app')

@section('title', 'Riwayat Pengerjaan SPK — ROVIX')
@section('header', 'Riwayat Pengerjaan SPK')
@section('subheader', 'Daftar Surat Perintah Kerja (SPK) yang telah selesai dikerjakan di lapangan')

@section('content')
<div class="space-y-6">
    <!-- Baris 1: 3 Kartu Metrik Ringkas -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Total Selesai</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#16A34A]">{{ $stats['completed'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Sedang Dikerjakan</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $stats['in_progress'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">SPK Ditugaskan</p>
            <p class="text-[22px] font-semibold font-mono-tech text-amber-600">{{ $stats['assigned'] }}</p>
        </div>
    </div>

    <!-- Baris 2: Arsip Riwayat -->
    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Arsip Riwayat SPK Selesai</h3>
                <p class="text-[12px] text-slate-500 mt-0.5">Petugas: {{ auth()->user()->name }}</p>
            </div>
            <a href="{{ route('petugas.dashboard') }}"
                class="px-4 py-2 bg-[#0F172A] hover:bg-slate-800 text-white rounded-full text-[12px] font-medium transition inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Kembali ke Tugas Aktif</span>
            </a>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($historyWorkOrders as $wo)
                <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 hover:bg-slate-50/70 transition-colors">
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 bg-[#0F172A] text-white font-mono-tech font-medium text-[12px] rounded-full">{{ $wo->spk_number }}</span>
                            <span class="px-2.5 py-0.5 bg-emerald-50 text-[#15803D] font-medium text-[12px] rounded-full">Completed</span>
                            <span class="text-[12px] font-mono-tech text-slate-400">Selesai: {{ $wo->updated_at?->format('d/m/Y H:i') }}</span>
                        </div>

                        <p class="font-medium text-[#101010] text-[14px] leading-6">{{ $wo->report->description ?? '-' }}</p>

                        <p class="text-[12px] text-slate-500">
                            Tiket <span class="font-mono-tech font-medium text-slate-700">{{ $wo->report->ticket_code ?? '-' }}</span>
                            / {{ $wo->report->district->name ?? '-' }}
                            / {{ $wo->report->category->category_name ?? '-' }}
                        </p>

                        @if($wo->repair_notes)
                            <p class="text-[12px] text-slate-700 bg-slate-50 px-3.5 py-2.5 rounded-2xl border border-slate-200/70 whitespace-pre-line">
                                <strong class="font-medium text-[#101010]">Catatan Perbaikan:</strong> {{ $wo->repair_notes }}
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0 sm:pt-1">
                        @if($wo->report && $wo->report->rating)
                            <span class="px-3 py-1.5 rounded-full bg-[#F3F7F2] text-[#15803D] border border-emerald-200/70 font-mono-tech font-medium text-[12px]">
                                Rating Warga: {{ $wo->report->rating->score }}/5
                            </span>
                        @endif
                        <a href="{{ route('petugas.work-orders.show', $wo) }}"
                            class="px-3.5 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                            Detail
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-slate-500 text-[13px]">
                    Belum ada riwayat SPK yang diselesaikan.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
