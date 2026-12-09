@extends('layouts.app')

@section('title', 'Detail Wilayah ' . $district->name . ' — ROVIX')
@section('header', 'Detail Informasi Wilayah')
@section('subheader', 'Ringkasan zonasi operasional, sebaran petugas, dan jumlah titik laporan kecamatan')

@section('content')
<div class="w-full space-y-5">
    <div>
        <a href="{{ route('admin.districts.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#101010] font-medium transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Daftar Wilayah</span>
        </a>
    </div>

    <div class="rovix-card p-6 sm:p-7 max-w-2xl space-y-5">
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
            <div>
                <span class="text-[12px] text-slate-500">Kode Wilayah (City Code)</span>
                <p class="text-[20px] font-semibold font-mono-tech text-[#101010] mt-0.5">{{ $district->city_code }}</p>
            </div>
            <a href="{{ route('admin.districts.edit', $district->id) }}"
                class="px-4 py-2 rounded-full bg-[#0F172A] hover:bg-slate-800 text-white text-[12px] font-medium transition">
                Edit Wilayah
            </a>
        </div>

        <div>
            <span class="text-[12px] text-slate-500">Nama Kecamatan</span>
            <p class="text-[16px] font-medium text-[#101010] mt-0.5">{{ $district->name }}</p>
        </div>

        <div class="grid grid-cols-2 gap-4 pt-2">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <span class="text-[12px] text-slate-500 font-medium">Petugas Aktif</span>
                <p class="text-[22px] font-semibold font-mono-tech text-[#101010] mt-1">{{ $district->users_count ?? 0 }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <span class="text-[12px] text-slate-500 font-medium">Titik Laporan</span>
                <p class="text-[22px] font-semibold font-mono-tech text-[#16A34A] mt-1">{{ $district->reports_count ?? 0 }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
