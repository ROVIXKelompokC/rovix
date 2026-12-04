@extends('layouts.app')

@section('title', 'Manajemen Wilayah Kecamatan — ROVIX')
@section('header', 'Manajemen Wilayah & Zonasi Kecamatan')
@section('subheader', 'Pengelolaan zona operasional dinas, kode wilayah administratif, dan sebaran petugas')

@section('content')
@php
    $totalReportsAll = max($districts->sum('reports_count'), 1);
    $topDistrict = $districts->sortByDesc('reports_count')->first();
    $unassignedCount = $districts->where('users_count', 0)->count();

    $filteredDistricts = $districts->filter(function ($d) {
        if (request('status') === 'active') {
            return ($d->users_count ?? 0) > 0;
        }
        if (request('status') === 'empty') {
            return ($d->users_count ?? 0) === 0;
        }
        return true;
    });
@endphp

<!-- Ringkasan Statistik Wilayah (4 Kartu Sejajar) -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-[#F4F1EA] px-4 py-3 rounded-lg border border-[#263B36]/15">
        <div class="flex items-baseline justify-between">
            <p class="text-[10px] font-mono-tech text-[#353A37]/70 uppercase">Total Kecamatan</p>
            <p class="text-2xl font-bold font-mono-tech text-[#263B36]">{{ $totalDistricts ?? $districts->total() }}</p>
        </div>
        <p class="text-[10px] text-[#353A37]/65 mt-1">Zona administratif terdaftar</p>
    </div>

    <div class="bg-[#F4F1EA] px-4 py-3 rounded-lg border border-[#263B36]/15">
        <div class="flex items-baseline justify-between">
            <p class="text-[10px] font-mono-tech text-[#353A37]/70 uppercase">Personel Tugas</p>
            <p class="text-2xl font-bold font-mono-tech text-[#263B36]">{{ $districts->sum('users_count') }}</p>
        </div>
        <p class="text-[10px] text-[#353A37]/65 mt-1">Rata-rata {{ $districts->count() > 0 ? number_format($districts->sum('users_count') / $districts->count(), 1) : 0 }} petugas/zona</p>
    </div>

    <div class="bg-[#F4F1EA] px-4 py-3 rounded-lg border border-[#263B36]/15">
        <div class="flex items-baseline justify-between">
            <p class="text-[10px] font-mono-tech text-[#353A37]/70 uppercase">Titik Laporan</p>
            <p class="text-2xl font-bold font-mono-tech text-[#C76B45]">{{ $districts->sum('reports_count') }}</p>
        </div>
        <p class="text-[10px] text-[#353A37]/65 mt-1">Akumulasi aduan infrastruktur</p>
    </div>

    <div class="bg-[#F4F1EA] px-4 py-3 rounded-lg border border-[#263B36]/15">
        <div class="flex items-baseline justify-between">
            <p class="text-[10px] font-mono-tech text-[#353A37]/70 uppercase">Zona Siaga Aktif</p>
            <p class="text-2xl font-bold font-mono-tech text-[#353A37]">{{ $districts->where('users_count', '>', 0)->count() }}/{{ $districts->count() }}</p>
        </div>
        <p class="text-[10px] text-[#353A37]/65 mt-1">{{ $unassignedCount > 0 ? $unassignedCount . ' zona butuh penempatan' : 'Seluruh zona terisi petugas' }}</p>
    </div>
</div>

<!-- Bar Pencarian, Filter Status Operasional, & Tombol Tambah Wilayah -->
<div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-3.5 mb-4">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.districts.index') }}" class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 flex-1">
            <input type="text" name="search" value="{{ request('search') }}"
                placeholder="Cari nama kecamatan atau kode zonasi (misal: JKS-01)..."
                class="px-3 py-2 rounded border border-[#263B36]/25 bg-white text-[#353A37] text-xs w-full sm:w-64 focus:border-[#C76B45] outline-none">

            <select name="status" class="px-3 py-2 rounded border border-[#263B36]/25 text-[#353A37] text-xs bg-white w-full sm:w-auto focus:border-[#C76B45] outline-none">
                <option value="">Semua Status Operasional</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Siaga Aktif (Ada Petugas)</option>
                <option value="empty" {{ request('status') === 'empty' ? 'selected' : '' }}>Belum Ada Petugas</option>
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-3.5 py-2 bg-[#263B36] text-white rounded text-xs font-semibold hover:bg-[#1d2e2a] transition cursor-pointer">
                    Terapkan Filter
                </button>

                @if(request()->hasAny(['search', 'status']) && (request('search') || request('status')))
                    <a href="{{ route('admin.districts.index') }}" class="px-3 py-2 bg-[#A7B5A0]/30 text-[#263B36] rounded text-xs font-medium hover:bg-[#A7B5A0]/50 transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <a href="{{ route('admin.districts.create') }}"
            class="px-4 py-2 bg-[#C76B45] hover:bg-[#b25c39] text-white font-semibold rounded text-xs transition shrink-0 text-center w-full lg:w-auto">
            + Tambah Wilayah Baru
        </a>
    </div>
</div>

<!-- Tabel Daftar Wilayah Kecamatan -->
<div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 overflow-hidden mb-4">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#263B36] text-[#E9E5DA] font-mono-tech text-[10px] uppercase">
                <tr>
                    <th class="px-4 py-2.5">Kode Zonasi</th>
                    <th class="px-4 py-2.5">Wilayah Kecamatan</th>
                    <th class="px-4 py-2.5">Sebaran Personel</th>
                    <th class="px-4 py-2.5">Beban & Proporsi Laporan</th>
                    <th class="px-4 py-2.5">Status Operasional</th>
                    <th class="px-4 py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#263B36]/10">
                @forelse($filteredDistricts as $district)
                @php
                    $reportCount = $district->reports_count ?? 0;
                    $reportPercent = $districts->sum('reports_count') > 0
                        ? round(($reportCount / $totalReportsAll) * 100)
                        : 0;
                    $isProtected = ($district->users_count ?? 0) > 0 || $reportCount > 0;
                @endphp
                <tr class="hover:bg-[#E9E5DA]/60 transition">
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="px-2.5 py-1 rounded bg-[#263B36] text-[#E9E5DA] font-mono-tech font-semibold text-[11px] tracking-wide">
                            {{ $district->city_code }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-bold text-[#263B36]">{{ $district->name }}</div>
                        <div class="font-mono-tech text-[10px] text-[#353A37]/65">
                            ID Zona #{{ str_pad($district->id, 3, '0', STR_PAD_LEFT) }} • Update {{ $district->updated_at?->format('d M Y') ?? '-' }}
                        </div>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="px-2.5 py-0.5 rounded bg-[#E9E5DA] border border-[#263B36]/15 text-[#263B36] font-mono-tech text-[11px]">
                            {{ $district->users_count ?? 0 }} Personel
                        </span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2.5">
                            <span class="font-mono-tech text-[#353A37] text-[11px] w-24">
                                {{ $reportCount }} Lokasi ({{ $reportPercent }}%)
                            </span>
                            <div class="w-20 h-1.5 bg-[#E9E5DA] rounded-full overflow-hidden border border-[#263B36]/10">
                                <div class="h-full bg-[#C76B45] rounded-full" style="width: {{ $reportPercent }}%"></div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if(($district->users_count ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded bg-[#A7B5A0]/40 text-[#263B36] font-mono-tech font-semibold text-[10px] uppercase">
                                SIAGA AKTIF
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded bg-[#C76B45]/15 text-[#C76B45] font-mono-tech font-semibold text-[10px] uppercase">
                                BELUM ADA PETUGAS
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-1.5">
                            <a href="{{ route('admin.districts.show', $district->id) }}"
                                class="px-2.5 py-1 bg-[#E9E5DA] hover:bg-[#A7B5A0]/40 text-[#263B36] border border-[#263B36]/15 rounded font-medium transition">
                                Detail
                            </a>
                            <a href="{{ route('admin.districts.edit', $district->id) }}"
                                class="px-2.5 py-1 bg-[#263B36] hover:bg-[#1d2e2a] text-white rounded font-medium transition">
                                Edit
                            </a>
                            <form action="{{ route('admin.districts.destroy', $district->id) }}" method="POST" class="inline"
                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus wilayah {{ $district->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    title="{{ $isProtected ? 'Wilayah memiliki relasi aktif (diproteksi sistem)' : 'Hapus wilayah' }}"
                                    class="px-2.5 py-1 bg-[#C76B45] hover:bg-[#b25c39] text-white rounded font-medium transition cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-8 text-center text-[#353A37]/60">
                        Tidak ada data wilayah kecamatan yang sesuai dengan filter atau pencarian.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($districts->hasPages())
    <div class="px-4 py-2.5 border-t border-[#263B36]/10">
        {{ $districts->links() }}
    </div>
    @endif
</div>

<!-- Panel Informasi & Ringkasan Operasional Bawah -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
    <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 flex items-start justify-between gap-3">
        <div>
            <p class="text-[10px] font-mono-tech uppercase text-[#353A37]/70">Prioritas Pemantauan Wilayah</p>
            @if($topDistrict && ($topDistrict->reports_count ?? 0) > 0)
                <p class="text-sm font-bold text-[#263B36] mt-0.5">{{ $topDistrict->name }} ({{ $topDistrict->city_code }})</p>
                <p class="text-xs text-[#353A37]/80 mt-0.5">
                    Memiliki konsentrasi laporan tertinggi saat ini dengan <span class="font-mono-tech font-semibold text-[#C76B45]">{{ $topDistrict->reports_count }} titik aduan</span> ditangani oleh {{ $topDistrict->users_count }} personel.
                </p>
            @else
                <p class="text-sm font-bold text-[#263B36] mt-0.5">Belum Ada Konsentrasi Aduan</p>
                <p class="text-xs text-[#353A37]/80 mt-0.5">Seluruh wilayah kecamatan berada dalam kondisi normal tanpa penumpukan laporan.</p>
            @endif
        </div>
        <span class="px-2.5 py-1 rounded bg-[#E9E5DA] border border-[#263B36]/15 font-mono-tech text-[10px] font-bold text-[#263B36] shrink-0">
            INSIGHT ZONA
        </span>
    </div>

    <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 flex items-start justify-between gap-3">
        <div>
            <p class="text-[10px] font-mono-tech uppercase text-[#353A37]/70">Proteksi Integritas Master Data</p>
            <p class="text-sm font-bold text-[#263B36] mt-0.5">Validasi Relasi Penghapusan Aktif</p>
            <p class="text-xs text-[#353A37]/80 mt-0.5">
                Kecamatan yang masih terhubung dengan akun petugas lapangan atau riwayat laporan warga tidak dapat dihapus sebelum relasi dipindahkan.
            </p>
        </div>
        <span class="px-2.5 py-1 rounded bg-[#263B36] font-mono-tech text-[10px] font-bold text-[#E9E5DA] shrink-0">
            GUARD AKTIF
        </span>
    </div>
</div>
@endsection