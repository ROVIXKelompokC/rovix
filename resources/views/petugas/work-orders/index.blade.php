@extends('layouts.app')

@section('title', 'Update Progres SPK — ROVIX')
@section('header', 'Update Progres & Bukti Fisik Perbaikan')
@section('subheader', 'Perbarui status pengerjaan SPK dan unggah foto setelah perbaikan')

@section('content')
<div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 overflow-hidden">
    <div class="px-4 py-3 border-b border-[#263B36]/10 flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-bold text-[#263B36] text-xs uppercase tracking-wider">SPK yang Perlu Diperbarui ({{ $workOrders->count() }})</h3>
        <a href="{{ route('petugas.history') }}" class="font-mono-tech text-xs text-[#C76B45] font-semibold hover:underline">Lihat Riwayat Selesai &rarr;</a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs min-w-[720px]">
            <thead class="bg-[#263B36] text-[#E9E5DA] font-mono-tech uppercase text-[10px] tracking-wider">
                <tr>
                    <th class="px-4 py-2.5">Nomor SPK</th>
                    <th class="px-4 py-2.5">Laporan & Lokasi</th>
                    <th class="px-4 py-2.5">Target SLA</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#263B36]/10">
                @forelse($workOrders as $wo)
                    @php
                        $overdue = $wo->target_sla && $wo->target_sla->isPast() && ! $wo->target_sla->isToday();
                    @endphp
                    <tr class="hover:bg-[#E9E5DA]/40">
                        <td class="px-4 py-3 font-mono-tech font-semibold text-[#263B36]">{{ $wo->spk_number }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-[#353A37]">{{ \Illuminate\Support\Str::limit($wo->report->description ?? '-', 70) }}</p>
                            <p class="text-[11px] text-[#353A37]/70 mt-0.5">
                                <span class="font-mono-tech">{{ $wo->report->ticket_code ?? '-' }}</span>
                                • {{ $wo->report->district->name ?? '-' }}
                            </p>
                        </td>
                        <td class="px-4 py-3 font-mono-tech">
                            {{ $wo->target_sla?->format('d/m/Y') }}
                            @if($overdue)
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-[#C76B45] text-white text-[9px] font-semibold">TERLAMBAT</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[10px] font-mono-tech font-semibold rounded uppercase
                                {{ $wo->work_status === 'in_progress' ? 'bg-[#263B36] text-white' : 'bg-[#C76B45]/20 text-[#C76B45]' }}">
                                {{ $wo->work_status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('petugas.work-orders.show', $wo) }}#update-progres"
                                class="px-3 py-1.5 bg-[#C76B45] hover:bg-[#b25c39] text-white rounded text-[11px] font-semibold">
                                {{ $wo->work_status === 'assigned' ? 'Mulai Kerjakan' : 'Selesaikan' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-[#353A37]/60">
                            Tidak ada SPK aktif yang perlu diperbarui. Cek <a href="{{ route('petugas.history') }}" class="text-[#C76B45] font-semibold underline">Riwayat Pengerjaan</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
