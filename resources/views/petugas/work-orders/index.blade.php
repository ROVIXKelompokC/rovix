@extends('layouts.app')

@section('title', 'Update Progres SPK — ROVIX')
@section('header', 'Update Progres & Bukti Fisik')
@section('subheader', 'Perbarui status pengerjaan SPK dan unggah foto bukti setelah perbaikan')

@section('content')
<div class="space-y-6">
    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">SPK yang Perlu Diperbarui ({{ $workOrders->count() }})</h3>
                <p class="text-[12px] text-slate-500 mt-0.5">Pilih SPK untuk memulai pengerjaan atau mengunggah foto setelah perbaikan</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('petugas.dashboard') }}"
                    class="px-3.5 py-1.5 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                    Daftar Tugas Aktif
                </a>
                <a href="{{ route('petugas.history') }}"
                    class="px-3.5 py-1.5 rounded-full bg-[#0F172A] hover:bg-slate-800 text-white text-[12px] font-medium transition inline-flex items-center gap-1">
                    <span>Riwayat Selesai</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>

        <div>
            <table class="w-full text-left block md:table">
                <thead class="hidden md:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nomor SPK</th>
                        <th class="px-5 py-3 font-medium">Laporan &amp; Lokasi</th>
                        <th class="px-5 py-3 font-medium">Target SLA</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                    @forelse($workOrders as $wo)
                        @php
                            $overdue = $wo->target_sla && $wo->target_sla->isPast() && ! $wo->target_sla->isToday();
                        @endphp
                        <tr class="block md:table-row p-4 md:p-0 space-y-2.5 md:space-y-0 hover:bg-slate-50/80 transition-colors">
                            <td class="block md:table-cell md:px-5 md:py-4 font-mono-tech font-medium text-[#101010] whitespace-nowrap">{{ $wo->spk_number }}</td>
                            <td class="block md:table-cell md:px-5 md:py-4">
                                <p class="font-medium text-[#101010]">{{ \Illuminate\Support\Str::limit($wo->report->description ?? '-', 70) }}</p>
                                <p class="text-[12px] text-slate-500 mt-0.5">
                                    <span class="font-mono-tech font-medium text-slate-700">{{ $wo->report->ticket_code ?? '-' }}</span>
                                    / {{ $wo->report->district->name ?? '-' }}
                                    @if($wo->report?->category)
                                        / {{ $wo->report->category->category_name }}
                                    @endif
                                </p>
                            </td>
                            <td class="inline-block md:table-cell md:px-5 md:py-4 font-mono-tech text-[12px] text-slate-700 whitespace-nowrap mr-2 md:mr-0">
                                <span class="md:hidden text-slate-400">SLA </span>{{ $wo->target_sla?->format('d/m/Y') }}
                                @if($overdue)
                                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-red-50 text-red-700 text-[11px] font-medium">Terlambat</span>
                                @endif
                            </td>
                            <td class="inline-block md:table-cell md:px-5 md:py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 text-[12px] font-medium rounded-full
                                    {{ $wo->work_status === 'in_progress' ? 'bg-[#0F172A] text-white' : 'bg-amber-50 text-amber-700' }}">
                                    {{ ucfirst(str_replace('_', ' ', $wo->work_status)) }}
                                </span>
                            </td>
                            <td class="block md:table-cell md:px-5 md:py-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-4 border-t md:border-t-0 border-slate-100">
                                <a href="{{ route('petugas.work-orders.show', $wo) }}#update-progres"
                                    class="inline-flex items-center justify-center w-full md:w-auto px-4 py-2 md:py-1.5 rounded-full text-[12px] font-medium text-white transition
                                        {{ $wo->work_status === 'assigned' ? 'bg-[#0F172A] hover:bg-slate-800' : 'bg-[#16A34A] hover:bg-[#15803D]' }}">
                                    {{ $wo->work_status === 'assigned' ? 'Mulai Kerjakan' : 'Selesaikan' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="block md:table-row">
                            <td colspan="5" class="block md:table-cell px-5 py-12 text-center text-slate-500 text-[13px]">
                                Tidak ada SPK aktif yang perlu diperbarui. Cek
                                <a href="{{ route('petugas.history') }}" class="text-[#16A34A] font-medium hover:underline">Riwayat Pengerjaan</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
