@extends('layouts.app')

@section('title', 'Manajemen Wilayah Kecamatan — ROVIX')
@section('header', 'Wilayah Kecamatan')
@section('subheader', 'Kelola zona operasional dinas, kode wilayah, dan sebaran petugas')

@section('content')
@php
    $totalReportsAll = max($districts->sum('reports_count'), 1);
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

<div class="space-y-5">
    <!-- Ringkasan Statistik Wilayah -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Total Kecamatan</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $totalDistricts ?? $districts->total() }}</p>
        </div>
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Personel Tugas</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $districts->sum('users_count') }}</p>
        </div>
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Titik Laporan</p>
            <p class="text-[22px] font-semibold font-mono-tech text-amber-600">{{ $districts->sum('reports_count') }}</p>
        </div>
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Zona Siaga</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#16A34A]">{{ $districts->where('users_count', '>', 0)->count() }}/{{ $districts->count() }}</p>
        </div>
    </div>

    <!-- Daftar & Filter Terpadu -->
    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Daftar Wilayah</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[12px] font-mono-tech font-medium">
                        {{ $filteredDistricts->count() }} Zona
                    </span>
                </div>

                <a href="{{ route('admin.districts.create') }}"
                    class="px-4 py-2 bg-[#16A34A] hover:bg-[#15803D] text-white font-medium rounded-full text-[12px] transition shrink-0 inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Tambah Wilayah</span>
                </a>
            </div>

            <form method="GET" action="{{ route('admin.districts.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-auto sm:flex-1 sm:min-w-[220px]">
                    <button type="submit" aria-label="Cari wilayah" title="Cari (Enter)"
                        class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 hover:text-[#101010] transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama kecamatan atau kode zonasi... (Enter)"
                        class="w-full pl-10 pr-4 py-2 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[13px] focus:border-[#0F172A] outline-none transition">
                </div>

                <select name="status" data-rovix-select onchange="this.form.submit()" class="px-4 py-2 rounded-full border border-slate-200 text-[#101010] text-[13px] bg-slate-50 focus:bg-white focus:border-[#0F172A] outline-none transition">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Siaga Aktif</option>
                    <option value="empty" {{ request('status') === 'empty' ? 'selected' : '' }}>Belum Ada Petugas</option>
                </select>

                @if(request()->hasAny(['search', 'status']) && (request('search') || request('status')))
                    <a href="{{ route('admin.districts.index') }}" class="px-3.5 py-2 bg-slate-100 text-slate-700 rounded-full text-[12px] font-medium hover:bg-slate-200 transition">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div>
            <table class="w-full text-left block md:table">
                <thead class="hidden md:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 font-medium">Wilayah Kecamatan</th>
                        <th class="px-5 py-3 font-medium">Personel &amp; Laporan</th>
                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                    @forelse($filteredDistricts as $district)
                    @php
                        $reportCount = $district->reports_count ?? 0;
                        $reportPercent = $districts->sum('reports_count') > 0
                            ? round(($reportCount / $totalReportsAll) * 100)
                            : 0;
                        $hasOfficers = ($district->users_count ?? 0) > 0;
                    @endphp
                    <tr class="block md:table-row p-4 md:p-0 space-y-2.5 md:space-y-0 hover:bg-slate-50/70 transition-colors">
                        <td class="block md:table-cell md:px-5 md:py-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full bg-[#0F172A] text-white font-mono-tech font-medium text-[11px]">
                                    {{ $district->city_code }}
                                </span>
                                <a href="{{ route('admin.districts.show', $district->id) }}" class="font-medium text-[#101010] hover:text-[#16A34A] transition">
                                    {{ $district->name }}
                                </a>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium {{ $hasOfficers ? 'bg-emerald-50 text-[#15803D]' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $hasOfficers ? 'Siaga Aktif' : 'Belum Ada Petugas' }}
                                </span>
                            </div>
                            <div class="font-mono-tech text-[12px] text-slate-400 mt-1">
                                ID Zona #{{ str_pad($district->id, 3, '0', STR_PAD_LEFT) }} &bull; Update {{ $district->updated_at?->format('d M Y') ?? '-' }}
                            </div>
                        </td>
                        <td class="block md:table-cell md:px-5 md:py-4">
                            <div class="flex items-center gap-3">
                                <span class="font-mono-tech text-[12px] text-[#101010]">
                                    {{ $district->users_count ?? 0 }} Personel
                                </span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-mono-tech text-[12px] text-slate-600">
                                    {{ $reportCount }} Lokasi ({{ $reportPercent }}%)
                                </span>
                            </div>
                            <div class="w-full sm:w-40 h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1.5">
                                <div class="h-full bg-[#16A34A] rounded-full" style="width: {{ $reportPercent }}%"></div>
                            </div>
                        </td>
                        <td class="block md:table-cell md:px-5 md:py-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-4 border-t md:border-t-0 border-slate-100">
                            <div class="inline-flex items-center md:justify-end gap-1.5">
                                <a href="{{ route('admin.districts.show', $district->id) }}"
                                    class="px-3 py-1.5 text-slate-600 hover:text-[#101010] hover:bg-slate-100 rounded-full text-[12px] font-medium transition">
                                    Detail
                                </a>
                                <a href="{{ route('admin.districts.edit', $district->id) }}"
                                    class="px-3 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                                    Edit
                                </a>
                                <form action="{{ route('admin.districts.destroy', $district->id) }}" method="POST" class="inline"
                                    data-confirm="Apakah Anda yakin ingin menghapus wilayah {{ $district->name }}?"
                                    data-confirm-title="Hapus Wilayah Kecamatan"
                                    data-confirm-label="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-3 py-1.5 text-red-600 hover:bg-red-600 hover:text-white rounded-full text-[12px] font-medium transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr class="block md:table-row">
                        <td colspan="3" class="block md:table-cell px-5 py-10 text-center text-slate-500">
                            Tidak ada data wilayah kecamatan yang sesuai dengan filter atau pencarian.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($districts->hasPages())
        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $districts->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
