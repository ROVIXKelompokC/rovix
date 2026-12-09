@extends('layouts.app')

@section('title', 'Detail Pengguna — ROVIX')
@section('header', 'Detail Profil Pengguna')
@section('subheader', 'Informasi akun, wilayah tugas, dan riwayat aktivitas pengguna')

@section('content')
<div class="w-full space-y-5">
    <div class="rovix-card p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-[#0F172A] text-white font-mono-tech font-medium text-[15px] flex items-center justify-center shrink-0">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-[16px] font-medium text-[#101010]">{{ $user->name }}</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[12px] font-medium bg-slate-100 text-[#101010]">
                        {{ ucfirst($user->role) }}
                    </span>
                </div>
                <p class="text-[13px] font-mono-tech text-slate-600 mt-0.5">{{ $user->email }} / {{ $user->phone_number }}</p>
                <p class="text-[12px] text-slate-500 mt-0.5">
                    Wilayah Tugas: <strong class="font-medium text-[#101010]">{{ $user->district->name ?? 'Lintas Wilayah / Umum' }}</strong>
                    • Diperbarui: <span class="font-mono-tech">{{ $user->updated_at ? $user->updated_at->format('d M Y, H:i') : '-' }}</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('admin.users.edit', $user) }}" class="px-4 py-2 bg-[#1E3A8A] hover:bg-[#172554] text-white font-medium rounded-full text-[12px] text-center flex-1 sm:flex-none cursor-pointer transition">
                Edit Data
            </a>
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 font-medium rounded-full text-[12px] text-center flex-1 sm:flex-none transition">
                Kembali
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="rovix-card p-5">
            <div class="pb-3 mb-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <h4 class="font-medium text-[15px] text-[#101010]">Riwayat Laporan Aduan</h4>
                <span class="font-mono-tech text-[12px] text-slate-500">{{ $user->reports->count() }} Tiket</span>
            </div>
            <div class="space-y-2.5 text-[13px]">
                @forelse($user->reports as $r)
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex justify-between gap-3">
                        <div>
                            <span class="font-mono-tech font-medium text-[#101010] block">{{ $r->ticket_code }}</span>
                            <span class="text-slate-600 text-[12px]">{{ $r->description }}</span>
                        </div>
                        <span class="font-medium text-[12px] text-slate-700 shrink-0">{{ ucfirst($r->status) }}</span>
                    </div>
                @empty
                    <p class="text-slate-400 py-3">Tidak ada riwayat laporan aduan.</p>
                @endforelse
            </div>
        </div>

        <div class="rovix-card p-5">
            <div class="pb-3 mb-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <h4 class="font-medium text-[15px] text-[#101010]">Riwayat Penugasan SPK</h4>
                <span class="font-mono-tech text-[12px] text-slate-500">{{ $user->workOrders->count() }} SPK</span>
            </div>
            <div class="space-y-2.5 text-[13px]">
                @forelse($user->workOrders as $wo)
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex justify-between gap-3">
                        <div>
                            <span class="font-mono-tech font-medium text-[#101010] block">{{ $wo->spk_number }}</span>
                            <span class="text-slate-600 text-[12px]">{{ $wo->report->description ?? '-' }}</span>
                        </div>
                        <span class="font-medium text-[12px] text-slate-700 shrink-0">{{ ucfirst(str_replace('_', ' ', $wo->work_status)) }}</span>
                    </div>
                @empty
                    <p class="text-slate-400 py-3">Tidak ada riwayat penugasan SPK.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
