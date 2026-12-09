@extends('layouts.app')

@section('title', 'Manajemen Pengguna & RBAC — ROVIX')
@section('header', 'Pengguna & Hak Akses')
@section('subheader', 'Kelola akun Warga, Petugas Lapangan, dan Administrator Dinas PU')

@section('content')
<div class="space-y-5">
    <!-- Ringkasan Distribusi Peran -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Total Akun</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $roleCounts['all'] }}</p>
        </div>
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Admin Dinas</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#101010]">{{ $roleCounts['admin'] }}</p>
        </div>
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Petugas PU</p>
            <p class="text-[22px] font-semibold font-mono-tech text-amber-600">{{ $roleCounts['petugas'] }}</p>
        </div>
        <div class="rovix-card rovix-card-hover p-4 sm:p-5 flex items-baseline justify-between gap-2">
            <p class="text-[13px] font-medium text-slate-600">Warga</p>
            <p class="text-[22px] font-semibold font-mono-tech text-[#16A34A]">{{ $roleCounts['warga'] }}</p>
        </div>
    </div>

    <!-- Daftar & Filter Terpadu -->
    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Daftar Pengguna</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[12px] font-mono-tech font-medium">
                        {{ $users->count() }}/{{ $users->total() }}
                    </span>
                </div>

                <a href="{{ route('admin.users.create') }}"
                    class="px-4 py-2 bg-[#1E3A8A] hover:bg-[#172554] text-white font-medium rounded-full text-[12px] transition shrink-0 inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Tambah Pengguna</span>
                </a>
            </div>

            <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-auto sm:flex-1 sm:min-w-[220px]">
                    <button type="submit" aria-label="Cari pengguna" title="Cari (Enter)"
                        class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 hover:text-[#101010] transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama, email, atau nomor telepon... (Enter)"
                        class="w-full pl-10 pr-4 py-2 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[13px] focus:border-[#0F172A] outline-none transition">
                </div>

                <select name="role" data-rovix-select onchange="this.form.submit()" class="px-4 py-2 rounded-full border border-slate-200 text-[#101010] text-[13px] bg-slate-50 focus:bg-white focus:border-[#0F172A] outline-none transition">
                    <option value="">Semua Peran</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin Dinas PU</option>
                    <option value="petugas" {{ request('role') === 'petugas' ? 'selected' : '' }}>Petugas Lapangan</option>
                    <option value="warga" {{ request('role') === 'warga' ? 'selected' : '' }}>Warga Pelapor</option>
                </select>

                <select name="district_id" data-rovix-select onchange="this.form.submit()" class="px-4 py-2 rounded-full border border-slate-200 text-[#101010] text-[13px] bg-slate-50 focus:bg-white focus:border-[#0F172A] outline-none transition">
                    <option value="">Semua Wilayah</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" {{ (string) request('district_id') === (string) $d->id ? 'selected' : '' }}>
                            {{ $d->name }} ({{ $d->city_code }})
                        </option>
                    @endforeach
                </select>

                @if(request()->hasAny(['search', 'role', 'district_id']) && (request()->filled('search') || request()->filled('role') || request()->filled('district_id')))
                    <a href="{{ route('admin.users.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-full text-[12px] font-medium transition">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div>
            <table class="w-full text-left block md:table">
                <thead class="hidden md:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 font-medium">Pengguna</th>
                        <th class="px-5 py-3 font-medium">Wilayah &amp; Aktivitas</th>
                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                    @forelse($users as $u)
                    @php
                        $roleBadge = match($u->role) {
                            'admin' => ['Admin Dinas', 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]'],
                            'petugas' => ['Petugas PU', 'bg-amber-50 text-amber-800'],
                            default => ['Warga', 'bg-emerald-50 text-[#15803D]'],
                        };
                    @endphp
                    <tr class="block md:table-row p-4 md:p-0 space-y-2.5 md:space-y-0 hover:bg-slate-50/70 transition-colors">
                        <td class="block md:table-cell md:px-5 md:py-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.users.show', $u) }}" class="font-medium text-[#101010] hover:text-[#1E3A8A] transition">
                                    {{ $u->name }}
                                </a>
                                <span class="px-2 py-0.5 rounded-full font-medium text-[11px] {{ $roleBadge[1] }}">
                                    {{ $roleBadge[0] }}
                                </span>
                            </div>
                            <div class="font-mono-tech text-[12px] text-slate-500 mt-1 break-all sm:break-normal">
                                {{ $u->email }}
                                @if($u->phone_number)
                                    <span class="text-slate-300 mx-1">&bull;</span>{{ $u->phone_number }}
                                @endif
                            </div>
                        </td>
                        <td class="block md:table-cell md:px-5 md:py-4">
                            <div class="font-medium text-[#101010]">{{ $u->district->name ?? 'Lintas Wilayah' }}</div>
                            <div class="font-mono-tech text-slate-500 text-[12px] mt-1">
                                @if($u->district)
                                    {{ $u->district->city_code }}<span class="text-slate-300 mx-1">&bull;</span>
                                @endif
                                {{ $u->reports_count }} Laporan<span class="text-slate-300 mx-1">&bull;</span>{{ $u->work_orders_count }} SPK
                            </div>
                        </td>
                        <td class="block md:table-cell md:px-5 md:py-4 whitespace-nowrap text-left md:text-right pt-2 md:pt-4 border-t md:border-t-0 border-slate-100">
                            <div class="inline-flex items-center md:justify-end gap-1.5">
                                <a href="{{ route('admin.users.show', $u) }}"
                                    class="px-3 py-1.5 text-slate-600 hover:text-[#101010] hover:bg-slate-100 rounded-full text-[12px] font-medium transition">
                                    Detail
                                </a>
                                <a href="{{ route('admin.users.edit', $u) }}"
                                    class="px-3 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                                    Edit
                                </a>
                                @if(auth()->id() !== $u->id)
                                <button type="button"
                                    data-delete-user-trigger
                                    data-delete-url="{{ route('admin.users.destroy', $u) }}"
                                    data-user-name="{{ $u->name }}"
                                    data-user-email="{{ $u->email }}"
                                    data-user-role="{{ $u->role }}"
                                    data-user-district="{{ $u->district->name ?? 'Lintas Wilayah / Umum' }}"
                                    data-active-spk="{{ $u->active_work_orders_count ?? 0 }}"
                                    class="px-3 py-1.5 text-red-600 hover:bg-red-600 hover:text-white rounded-full text-[12px] font-medium cursor-pointer transition">
                                    Hapus
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr class="block md:table-row">
                        <td colspan="3" class="block md:table-cell px-5 py-10 text-center text-slate-500">
                            Tidak ada data pengguna yang sesuai dengan kriteria pencarian.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $users->links() }}
        </div>
        @endif
    </div>
</div>

@include('users.partials.delete-modal')
@endsection
