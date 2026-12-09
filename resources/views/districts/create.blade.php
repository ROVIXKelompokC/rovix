@extends('layouts.app')

@section('title', 'Tambah Wilayah Kecamatan — ROVIX')
@section('header', 'Registrasi Master Wilayah & Zonasi')
@section('subheader', 'Penambahan kode wilayah administratif baru untuk pemetaan laporan dan penugasan petugas lapangan')

@section('content')
<div class="w-full space-y-5">
    <div>
        <a href="{{ route('admin.districts.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#101010] font-medium transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Daftar Wilayah</span>
        </a>
    </div>

    <div class="rovix-card p-6 sm:p-7">
        @if($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-[13px] space-y-1">
                <p class="font-medium">Periksa kembali isian formulir:</p>
                <ul class="list-disc list-inside space-y-0.5 text-[12px] text-red-800">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.districts.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Kode Zonasi Wilayah (City Code)</label>
                    <input type="text" name="city_code" value="{{ old('city_code') }}" required
                        placeholder="Contoh: JKS-04"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] font-mono-tech uppercase focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 outline-none transition">
                    <p class="text-[12px] text-slate-500 mt-1.5">Gunakan kode unik 3 huruf kota diikuti nomor urut zona (otomatis huruf kapital).</p>
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Nama Wilayah Kecamatan</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        placeholder="Contoh: Kecamatan Cilandak"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 outline-none transition">
                    <p class="text-[12px] text-slate-500 mt-1.5">Sertakan awalan "Kecamatan" agar konsisten dengan struktur laporan.</p>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 text-[13px] text-[#101010] space-y-1">
                <p class="font-medium">Ketentuan Zonasi Operasional ROVIX</p>
                <p class="text-slate-600 text-[12px]">Wilayah yang baru ditambahkan akan langsung tersedia pada pilihan penugasan akun Petugas Lapangan dan pengelompokan titik aduan infrastruktur warga.</p>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5">
                <a href="{{ route('admin.districts.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium text-center transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2 bg-[#1E3A8A] hover:bg-[#172554] text-white font-medium rounded-full text-[12px] transition text-center cursor-pointer">
                    Simpan Wilayah Baru
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
