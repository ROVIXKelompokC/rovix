@extends('layouts.app')

@section('title', 'Tambah Wilayah Kecamatan — ROVIX')
@section('header', 'Registrasi Master Wilayah & Zonasi')
@section('subheader', 'Penambahan kode wilayah administratif baru untuk pemetaan laporan dan penugasan petugas lapangan')

@section('content')
<div class="w-full bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-5 sm:p-6">
    @if($errors->any())
        <div class="mb-6 p-4 rounded bg-[#C76B45]/15 border-l-2 border-[#C76B45] text-[#263B36] text-xs space-y-1">
            <p class="font-bold">Periksa kembali isian formulir:</p>
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('admin.districts.store') }}" method="POST" class="space-y-5">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-semibold text-[#263B36] mb-1.5">Kode Zonasi Wilayah (City Code)</label>
                <input type="text" name="city_code" value="{{ old('city_code') }}" required
                    placeholder="Contoh: JKS-04"
                    class="w-full px-3.5 py-2 rounded border border-[#263B36]/25 bg-white text-[#353A37] text-sm font-mono-tech uppercase focus:border-[#C76B45] outline-none">
                <p class="text-[11px] text-[#353A37]/70 mt-1">Gunakan kode unik 3 huruf kota diikuti nomor urut zona (otomatis huruf kapital).</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#263B36] mb-1.5">Nama Wilayah Kecamatan</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                    placeholder="Contoh: Kecamatan Cilandak"
                    class="w-full px-3.5 py-2 rounded border border-[#263B36]/25 bg-white text-[#353A37] text-sm focus:border-[#C76B45] outline-none">
                <p class="text-[11px] text-[#353A37]/70 mt-1">Sertakan awalan "Kecamatan" agar konsisten dengan struktur laporan.</p>
            </div>
        </div>

        <div class="p-4 rounded bg-[#E9E5DA] border border-[#263B36]/15 text-xs text-[#263B36] space-y-1">
            <p class="font-bold font-mono-tech text-[11px] uppercase">Ketentuan Zonasi Operasional ROVIX</p>
            <p class="text-[#353A37]/85">Wilayah yang baru ditambahkan akan langsung tersedia pada pilihan penugasan akun Petugas Lapangan dan pengelompokan titik aduan infrastruktur warga.</p>
        </div>

        <div class="pt-4 border-t border-[#263B36]/10 flex flex-wrap items-center justify-end gap-2.5">
            <a href="{{ route('admin.districts.index') }}" class="px-4 py-2 bg-[#E9E5DA] hover:bg-[#A7B5A0]/40 text-[#263B36] border border-[#263B36]/15 rounded text-xs font-semibold text-center flex-1 sm:flex-none transition">
                Batal
            </a>
            <button type="submit" class="px-5 py-2 bg-[#C76B45] hover:bg-[#b25c39] text-white font-semibold rounded text-xs transition text-center flex-1 sm:flex-none cursor-pointer">
                Simpan Wilayah Baru
            </button>
        </div>
    </form>
</div>
@endsection