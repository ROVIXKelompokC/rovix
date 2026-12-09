@extends('layouts.app')

@section('title', 'Dashboard Admin — ROVIX')
@section('header', 'Dashboard Admin & Pemantauan Peta GIS')
@section('subheader', 'Pemantauan titik kerusakan jalan, validasi AI, beban kerja petugas, dan penugasan SPK')

@section('content')
<div class="space-y-6">
    <!-- Baris 1: 4 Kartu Metrik Ringkas -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[13px] font-medium text-slate-600 tracking-[-0.01em] truncate">Total Laporan</p>
                <p class="text-[12px] text-slate-500 mt-1 truncate">
                    <span class="font-medium text-amber-700 font-mono-tech">{{ $stats['submitted_reports'] }}</span> menunggu verifikasi
                </p>
            </div>
            <p class="text-[24px] font-semibold font-mono-tech text-[#101010] tracking-[-0.01em] leading-8 shrink-0">{{ $stats['total_reports'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[13px] font-medium text-slate-600 tracking-[-0.01em] truncate">SPK Diproses</p>
                <p class="text-[12px] text-slate-500 mt-1 truncate">
                    <span class="font-medium text-[#101010] font-mono-tech">{{ $stats['total_officers'] }}</span> petugas lapangan
                </p>
            </div>
            <p class="text-[24px] font-semibold font-mono-tech text-[#101010] tracking-[-0.01em] leading-8 shrink-0">{{ $stats['in_progress_reports'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[13px] font-medium text-slate-600 tracking-[-0.01em] truncate">Perbaikan Selesai</p>
                <p class="text-[12px] text-slate-500 mt-1 truncate">
                    Rating rata-rata <span class="font-medium text-[#101010] font-mono-tech">{{ $stats['avg_rating'] }}/5.0</span>
                </p>
            </div>
            <p class="text-[24px] font-semibold font-mono-tech text-[#16A34A] tracking-[-0.01em] leading-8 shrink-0">{{ $stats['resolved_reports'] }}</p>
        </div>

        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[13px] font-medium text-slate-600 tracking-[-0.01em] truncate">Pengguna &amp; Role</p>
                <p class="text-[12px] text-slate-500 mt-1 truncate">
                    <span class="font-medium text-[#101010] font-mono-tech">{{ $stats['total_districts'] }}</span> wilayah aktif
                </p>
            </div>
            <p class="text-[24px] font-semibold font-mono-tech text-[#101010] tracking-[-0.01em] leading-8 shrink-0">{{ $stats['total_users'] }}</p>
        </div>
    </div>

    <!-- Baris 2: Kiri (7 Kolom) = Peta GIS, Kanan (5 Kolom) = Distribusi Beban Kerja Petugas -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <div class="lg:col-span-7 rovix-card overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Peta Sebaran Titik Kerusakan Jalan</h3>
                    <p class="text-[12px] text-slate-500 mt-0.5">Lokasi titik aduan terbaru berbasis Web GIS</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-[12px] font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span>
                    <span>GPS Aktif</span>
                </span>
            </div>
            <div id="adminMap" class="w-full z-0 flex-1 min-h-[260px] sm:min-h-[320px]"></div>
        </div>

        <div class="lg:col-span-5 rovix-card overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Distribusi Beban Kerja Petugas</h3>
                    <p class="text-[12px] text-slate-500 mt-0.5">Peringkat kesiapan regu lapangan</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[12px] font-medium shrink-0">Otomatis</span>
            </div>
            <div class="overflow-y-auto flex-1 max-h-[360px]">
                <table class="w-full text-left block sm:table">
                    <thead class="hidden sm:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100 sticky top-0">
                        <tr>
                            <th class="px-5 py-3 font-medium">Petugas & Wilayah</th>
                            <th class="px-4 py-3 font-medium text-center">Beban SPK</th>
                            <th class="px-5 py-3 font-medium text-right">Jadwal</th>
                        </tr>
                    </thead>
                    <tbody class="block sm:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                        @forelse($rankedOfficers as $index => $officer)
                        <tr class="block sm:table-row p-4 sm:p-0 space-y-2 sm:space-y-0 hover:bg-slate-50/80 transition-colors">
                            <td class="block sm:table-cell sm:px-5 sm:py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono-tech font-medium text-[12px] text-slate-400">#{{ $index + 1 }}</span>
                                    <span class="font-medium text-[#101010] truncate">{{ preg_replace('/\s*\(.*?\)/', '', $officer->name) }}</span>
                                    @if($index === 0)
                                        <span class="px-2 py-0.5 rounded-full bg-[#0F172A] text-white text-[11px] font-medium shrink-0">Prioritas</span>
                                    @endif
                                </div>
                                <p class="text-[12px] text-slate-500 mt-0.5">{{ $officer->district->name ?? 'Lintas Wilayah' }}</p>
                            </td>
                            <td class="inline-block sm:table-cell sm:px-4 sm:py-3.5 sm:text-center font-mono-tech text-[12px] whitespace-nowrap mr-3 sm:mr-0">
                                <span class="font-semibold text-[#101010]">{{ $officer->active_spk_count }}</span> Aktif
                                <span class="text-slate-300 mx-1">/</span>
                                <span class="text-slate-500">{{ $officer->completed_spk_count }} Selesai</span>
                            </td>
                            <td class="inline-block sm:table-cell sm:px-5 sm:py-3.5 sm:text-right whitespace-nowrap">
                                @if($officer->has_schedule_conflict)
                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-medium text-[12px]">
                                        Terjadwal
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-50 text-[#15803D] font-medium text-[12px]">
                                        Tersedia
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-slate-400 text-[13px]">Belum ada petugas terdaftar.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Baris 3: Kiri (7 Kolom) = Tiket Laporan Terbaru, Kanan (5 Kolom) = SPK Aktif -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <div class="lg:col-span-7 rovix-card overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Tiket Laporan Kerusakan Terbaru</h3>
                    <p class="text-[12px] text-slate-500 mt-0.5">5 laporan pengaduan terakhir yang masuk</p>
                </div>
                <a href="{{ route('admin.verification.index') }}" class="text-[13px] font-medium text-[#0F172A] hover:text-[#1E3A8A] transition inline-flex items-center gap-1 shrink-0">
                    <span>Lihat antrean</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
            <div class="flex-1">
                <table class="w-full text-left block sm:table">
                    <thead class="hidden sm:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 font-medium">Kode Tiket</th>
                            <th class="px-4 py-3 font-medium">Deskripsi & Lokasi</th>
                            <th class="px-4 py-3 font-medium">Skor AI</th>
                            <th class="px-5 py-3 font-medium text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="block sm:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                        @forelse($recentReports as $report)
                        <tr class="block sm:table-row p-4 sm:p-0 space-y-2 sm:space-y-0 hover:bg-slate-50/80 transition-colors">
                            <td class="block sm:table-cell sm:px-5 sm:py-3.5 font-mono-tech font-medium text-[#101010] whitespace-nowrap">
                                <a href="{{ route('admin.verification.show', $report->id) }}" class="hover:text-[#1E3A8A] transition">{{ $report->ticket_code }}</a>
                            </td>
                            <td class="block sm:table-cell sm:px-4 sm:py-3.5">
                                <p class="font-medium text-[#101010] line-clamp-1">{{ $report->description }}</p>
                                <p class="text-[12px] text-slate-500 mt-0.5">{{ $report->district->name ?? '-' }} / {{ $report->category->category_name ?? '-' }}</p>
                            </td>
                            <td class="inline-block sm:table-cell sm:px-4 sm:py-3.5 font-mono-tech whitespace-nowrap mr-2 sm:mr-0">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-medium text-[12px]">
                                    AI {{ $report->ai_confidence }}%
                                </span>
                            </td>
                            <td class="inline-block sm:table-cell sm:px-5 sm:py-3.5 sm:text-right whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full font-medium text-[12px]
                                    {{ $report->status === 'resolved' ? 'bg-emerald-50 text-[#15803D]' : ($report->status === 'in_progress' ? 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]' : ($report->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700')) }}">
                                    {{ ucfirst(str_replace('_', ' ', $report->status)) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-400">Belum ada data laporan masuk.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-5 rovix-card overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Surat Perintah Kerja (SPK) Aktif</h3>
                    <p class="text-[12px] text-slate-500 mt-0.5">Penugasan lapangan berjalan</p>
                </div>
                <a href="{{ route('admin.work-orders.index') }}" class="text-[13px] font-medium text-[#0F172A] hover:text-[#1E3A8A] transition inline-flex items-center gap-1 shrink-0">
                    <span>Kelola SPK</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
            <div class="flex-1">
                <table class="w-full text-left block sm:table">
                    <thead class="hidden sm:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nomor SPK</th>
                            <th class="px-4 py-3 font-medium">Petugas</th>
                            <th class="px-4 py-3 font-medium">SLA</th>
                            <th class="px-5 py-3 font-medium text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="block sm:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                        @forelse($activeWorkOrders as $wo)
                        <tr class="block sm:table-row p-4 sm:p-0 space-y-2 sm:space-y-0 hover:bg-slate-50/80 transition-colors">
                            <td class="block sm:table-cell sm:px-5 sm:py-3.5 font-mono-tech font-medium text-[#101010] whitespace-nowrap">
                                <a href="{{ route('admin.work-orders.show', $wo) }}" class="hover:text-[#1E3A8A] transition">{{ $wo->spk_number }}</a>
                            </td>
                            <td class="block sm:table-cell sm:px-4 sm:py-3.5">
                                <p class="font-medium text-[#101010]">{{ $wo->officer->name ?? '-' }}</p>
                                <p class="text-[12px] font-mono-tech text-slate-500">{{ $wo->officer->phone_number ?? '-' }}</p>
                            </td>
                            <td class="inline-block sm:table-cell sm:px-4 sm:py-3.5 font-mono-tech text-[12px] text-slate-600 whitespace-nowrap mr-2 sm:mr-0">
                                <span class="sm:hidden text-slate-400">SLA </span>{{ $wo->target_sla?->format('d/m/Y') }}
                            </td>
                            <td class="inline-block sm:table-cell sm:px-5 sm:py-3.5 sm:text-right whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full font-medium text-[12px] {{ $wo->work_status === 'completed' ? 'bg-emerald-50 text-[#15803D]' : 'bg-slate-100 text-slate-700' }}">
                                    {{ ucfirst(str_replace('_', ' ', $wo->work_status)) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-400">Belum ada SPK diterbitkan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const mapEl = document.getElementById('adminMap');
        const map = L.map(mapEl).setView([-6.3016, 106.8145], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const reports = @json($recentReports);
        reports.forEach(r => {
            if (r.latitude && r.longitude) {
                L.marker([r.latitude, r.longitude])
                    .addTo(map)
                    .bindPopup(`<b>${r.ticket_code}</b><br>${r.description}<br>Status: <b>${r.status.toUpperCase()}</b>`);
            }
        });

        setTimeout(() => map.invalidateSize(), 150);
        if (window.ResizeObserver) {
            new ResizeObserver(() => map.invalidateSize()).observe(mapEl);
        }
    });
</script>
@endsection
