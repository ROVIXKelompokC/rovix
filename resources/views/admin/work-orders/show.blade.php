@extends('layouts.app')

@section('title', 'Detail SPK ' . $workOrder->spk_number . ' — ROVIX')
@section('header', 'Detail SPK ' . $workOrder->spk_number)
@section('subheader', 'Rincian penugasan, laporan terkait, dan lokasi perbaikan')

@section('content')
@php $r = $workOrder->report; @endphp
<div class="space-y-5">
    <div>
        <a href="{{ route('admin.work-orders.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#101010] font-medium transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Daftar SPK</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 rovix-card p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                <span class="font-mono-tech font-semibold text-[16px] text-[#101010]">{{ $workOrder->spk_number }}</span>
                <span class="px-3 py-1 text-[12px] font-medium rounded-full
                    {{ $workOrder->work_status === 'completed' ? 'bg-emerald-50 text-[#15803D]' : ($workOrder->work_status === 'in_progress' ? 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]' : 'bg-amber-50 text-amber-700') }}">
                    {{ ucfirst(str_replace('_', ' ', $workOrder->work_status)) }}
                </span>
            </div>

            <div>
                <p class="text-[12px] font-medium text-slate-500">Deskripsi Laporan</p>
                <p class="text-[14px] font-medium text-[#101010] mt-1 leading-6">{{ $r->description ?? '-' }}</p>
                <p class="text-[13px] text-slate-600 mt-1.5">
                    Tiket <span class="font-mono-tech font-medium text-[#101010]">{{ $r->ticket_code ?? '-' }}</span>
                    / {{ $r->district->name ?? '-' }} / {{ $r->category->category_name ?? '-' }}
                    @if($r?->category) / Prioritas: <strong class="font-medium text-[#101010]">{{ [5=>'Kritis',4=>'Tinggi',3=>'Sedang',2=>'Rendah',1=>'Sangat Rendah'][(int) $r->category->severity_level] ?? '-' }}</strong> ({{ $r->category->severity_level }}/5) @endif
                </p>
                @if($r)
                    <p class="text-[12px] text-slate-500 mt-1">Koordinat: <span class="font-mono text-[#101010]">{{ $r->latitude }}, {{ $r->longitude }}</span></p>
                @endif
            </div>

            <div>
                <p class="text-[12px] font-medium text-slate-500 mb-1.5">Catatan Perbaikan</p>
                <p class="text-[13px] leading-5 text-[#101010] p-4 rounded-2xl bg-slate-50 border border-slate-200/70 whitespace-pre-line">{{ $workOrder->repair_notes ?: 'Belum ada catatan.' }}</p>
            </div>

            @if($workOrder->after_photo_url)
            @php
                $afterPhotoSrc = str_starts_with((string) $workOrder->after_photo_url, 'http')
                    ? $workOrder->after_photo_url
                    : asset('storage/' . ltrim((string) $workOrder->after_photo_url, '/'));
            @endphp
            <div>
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[12px] font-medium text-slate-500">Bukti Foto Setelah Perbaikan</p>
                    <a href="{{ $afterPhotoSrc }}" target="_blank" rel="noopener" class="text-[12px] font-medium text-[#0F172A] hover:text-[#1E3A8A] inline-flex items-center gap-1 transition">
                        <span>Perbesar</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    </a>
                </div>
                <img src="{{ $afterPhotoSrc }}" alt="Bukti foto setelah perbaikan {{ $workOrder->spk_number }}"
                    class="w-full h-60 object-cover rounded-2xl border border-slate-200"
                    onerror="this.onerror=null; this.src='https://placehold.co/600x400/0F172A/FFFFFF?text=Foto+Selesai+Diperbaiki';">
                <p class="text-[12px] font-mono text-slate-400 mt-1.5">{{ $workOrder->after_photo_url }}</p>
            </div>
            @endif
        </div>

        <div class="lg:col-span-4 rovix-card p-6 space-y-5 text-[13px]">
            <div>
                <p class="text-[12px] font-medium text-slate-500">Petugas Pelaksana</p>
                <p class="font-medium text-[#101010] mt-1">{{ $workOrder->officer->name ?? '-' }}</p>
                <p class="font-mono-tech text-[12px] text-slate-600 mt-0.5">{{ $workOrder->officer->phone_number ?? '' }}</p>
                <p class="text-[12px] text-slate-500">{{ $workOrder->officer->district->name ?? 'Lintas Wilayah' }}</p>
            </div>

            <div class="grid grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                <div>
                    <p class="text-[12px] font-medium text-slate-500">Target SLA</p>
                    <p class="font-mono-tech font-medium text-[#101010] mt-1">{{ $workOrder->target_sla?->format('d/m/Y') }}</p>
                </div>
                <div>
                    <p class="text-[12px] font-medium text-slate-500">Diterbitkan</p>
                    <p class="font-mono-tech text-[#101010] mt-1">{{ $workOrder->created_at?->format('d/m/Y H:i') }}</p>
                </div>
            </div>

            @if($workOrder->resolved_at)
            <div class="pt-4 border-t border-slate-100">
                <p class="text-[12px] font-medium text-slate-500">Waktu Selesai</p>
                <p class="font-mono-tech font-medium text-[#15803D] mt-1">{{ $workOrder->resolved_at->format('d/m/Y H:i') }}</p>
            </div>
            @endif

            <div class="pt-4 border-t border-slate-100 flex flex-col gap-2.5">
                @if($r)
                <a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ $r->latitude }},{{ $r->longitude }}"
                    class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium text-center transition">Buka di Google Maps</a>
                @endif
                @if($workOrder->work_status !== 'completed')
                <form method="POST" action="{{ route('admin.work-orders.destroy', $workOrder) }}"
                    data-confirm="Batalkan SPK {{ $workOrder->spk_number }}? Laporan akan kembali ke status VERIFIED."
                    data-confirm-title="Batalkan SPK"
                    data-confirm-label="Ya, Batalkan">
                    @csrf
                    @method('DELETE')
                    <button type="submit" id="btnBatalkanSpk"
                        class="w-full px-4 py-2 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-full text-[12px] font-medium transition">
                        Batalkan SPK
                    </button>
                </form>
                @endif
                <a href="{{ route('admin.work-orders.index') }}" class="px-4 py-2 bg-[#0F172A] hover:bg-slate-800 text-white rounded-full text-[12px] font-medium text-center transition">Kembali ke Daftar SPK</a>
            </div>
        </div>
    </div>
</div>
@endsection
