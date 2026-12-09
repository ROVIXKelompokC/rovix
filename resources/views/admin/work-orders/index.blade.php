@extends('layouts.app')

@section('title', 'Disposisi SPK Digital — ROVIX')
@section('header', 'Disposisi Surat Perintah Kerja (SPK) Digital')
@section('subheader', 'Penerbitan SPK perbaikan jalan, pembagian beban kerja petugas, dan pemantauan target SLA')

@section('content')
<div class="space-y-6">
    <!-- Ringkasan SPK -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="rovix-card px-5 py-4 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Total SPK</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $stats['total'] }}</p>
        </div>
        <div class="rovix-card px-5 py-4 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Assigned</p>
            <p class="text-[22px] font-semibold font-mono-tech text-amber-600">{{ $stats['assigned'] }}</p>
        </div>
        <div class="rovix-card px-5 py-4 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">In Progress</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $stats['in_progress'] }}</p>
        </div>
        <div class="rovix-card px-5 py-4 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Completed</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#16A34A]">{{ $stats['completed'] }}</p>
        </div>
        <div class="rovix-card px-5 py-4 flex items-baseline justify-between gap-2 col-span-2 lg:col-span-1">
            <p class="text-[13px] font-medium text-slate-600">Siap Diterbitkan</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $stats['ready_to_dispatch'] }}</p>
        </div>
    </div>

    <!-- Daftar & Filter Terpadu SPK -->
    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Daftar SPK</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[12px] font-mono-tech font-medium">
                        {{ $workOrders->count() }}/{{ $workOrders->total() }}
                    </span>
                </div>

                <a href="{{ route('admin.work-orders.create') }}"
                    class="px-4 py-2 bg-[#1E3A8A] hover:bg-[#172554] text-white font-medium rounded-full text-[12px] transition inline-flex items-center justify-center gap-1.5 shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Terbitkan SPK Baru</span>
                </a>
            </div>

            <form action="{{ route('admin.work-orders.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-auto sm:flex-1 sm:min-w-[220px]">
                    <button type="submit" aria-label="Cari SPK" title="Cari (Enter)"
                        class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 hover:text-[#101010] transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari no. SPK, kode tiket, atau nama petugas... (Enter)"
                        class="w-full pl-10 pr-4 py-2 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[13px] focus:border-[#0F172A] outline-none transition">
                </div>

                <select name="work_status" data-rovix-select onchange="this.form.submit()" class="px-4 py-2 rounded-full border border-slate-200 text-[#101010] text-[13px] bg-slate-50 focus:bg-white focus:border-[#0F172A] outline-none transition">
                    <option value="">Semua Status SPK</option>
                    @foreach(['assigned' => 'Assigned', 'in_progress' => 'In Progress', 'completed' => 'Completed'] as $val => $label)
                        <option value="{{ $val }}" {{ request('work_status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>

                @if(request()->filled('search') || request()->filled('work_status'))
                    <a href="{{ route('admin.work-orders.index') }}" class="px-3.5 py-2 bg-slate-100 text-slate-700 rounded-full text-[12px] font-medium hover:bg-slate-200 transition">Reset</a>
                @endif
            </form>
        </div>

        <div>
            <table class="w-full text-left block md:table">
                <thead class="hidden md:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nomor SPK</th>
                        <th class="px-5 py-3 font-medium">Laporan & Lokasi</th>
                        <th class="px-5 py-3 font-medium">Petugas Pelaksana</th>
                        <th class="px-5 py-3 font-medium">Target SLA</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                    @forelse($workOrders as $wo)
                        @php
                            $overdue = $wo->work_status !== 'completed' && $wo->target_sla && $wo->target_sla->isPast() && ! $wo->target_sla->isToday();
                        @endphp
                        <tr class="block md:table-row p-4 md:p-0 space-y-2.5 md:space-y-0 hover:bg-slate-50/80 transition-colors">
                            <td class="block md:table-cell md:px-5 md:py-4 font-mono-tech font-medium text-[#101010] whitespace-nowrap">{{ $wo->spk_number }}</td>
                            <td class="block md:table-cell md:px-5 md:py-4">
                                <p class="font-medium text-[#101010]">{{ \Illuminate\Support\Str::limit($wo->report->description ?? '-', 70) }}</p>
                                <p class="text-[12px] text-slate-500 mt-0.5">
                                    <span class="font-mono-tech font-medium text-slate-700">{{ $wo->report->ticket_code ?? '-' }}</span>
                                    / {{ $wo->report->district->name ?? '-' }} / {{ $wo->report->category->category_name ?? '-' }}
                                </p>
                            </td>
                            <td class="block md:table-cell md:px-5 md:py-4">
                                <p class="font-medium text-[#101010]">{{ $wo->officer->name ?? '-' }}</p>
                                <p class="text-[12px] font-mono-tech text-slate-500">{{ $wo->officer->phone_number ?? '' }}</p>
                            </td>
                            <td class="inline-block md:table-cell md:px-5 md:py-4 font-mono-tech text-[12px] text-slate-700 whitespace-nowrap mr-2 md:mr-0">
                                <span class="md:hidden text-slate-400">SLA </span>{{ $wo->target_sla?->format('d/m/Y') }}
                                @if($overdue)
                                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-red-50 text-red-700 text-[11px] font-medium">Terlambat</span>
                                @endif
                            </td>
                            <td class="inline-block md:table-cell md:px-5 md:py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 text-[12px] font-medium rounded-full
                                    {{ $wo->work_status === 'completed' ? 'bg-emerald-50 text-[#15803D]' : ($wo->work_status === 'in_progress' ? 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]' : 'bg-amber-50 text-amber-700') }}">
                                    {{ ucfirst(str_replace('_', ' ', $wo->work_status)) }}
                                </span>
                            </td>
                            <td class="block md:table-cell md:px-5 md:py-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-4 border-t md:border-t-0 border-slate-100">
                                <div class="flex items-center md:justify-end gap-2">
                                    <a href="{{ route('admin.work-orders.show', $wo) }}"
                                        class="px-3.5 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">Detail</a>
                                    @if($wo->work_status !== 'completed')
                                    <form method="POST" action="{{ route('admin.work-orders.destroy', $wo) }}"
                                        data-confirm="Batalkan SPK {{ $wo->spk_number }}? Laporan akan kembali ke status VERIFIED."
                                        data-confirm-title="Batalkan SPK"
                                        data-confirm-label="Ya, Batalkan">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-3.5 py-1.5 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-full text-[12px] font-medium transition">Batalkan</button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="block md:table-row">
                            <td colspan="6" class="block md:table-cell px-5 py-10 text-center text-slate-400">
                                Belum ada SPK yang cocok. Klik <strong class="font-medium text-[#101010]">Terbitkan SPK Baru</strong> untuk membuat SPK dari laporan yang sudah terverifikasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($workOrders->hasPages())
            <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $workOrders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
