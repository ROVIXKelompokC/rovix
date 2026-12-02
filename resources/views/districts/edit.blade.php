@extends('layouts.app')

@section('title', 'Edit Wilayah Kecamatan — ROVIX')
@section('header', 'Perbarui Data Wilayah & Zonasi')
@section('subheader', 'Pembaruan kode zonasi administratif dan nama kecamatan operasional dinas')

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

    <form action="{{ route('admin.districts.update', $district->id) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-semibold text-[#263B36] mb-1.5">Kode Zonasi Wilayah (City Code)</label>
                <input type="text" name="city_code" value="{{ old('city_code', $district->city_code) }}" required
                    placeholder="Contoh: JKS-01"
                    class="w-full px-3.5 py-2 rounded border border-[#263B36]/25 bg-white text-[#353A37] text-sm font-mono-tech uppercase focus:border-[#C76B45] outline-none">
                <p class="text-[11px] text-[#353A37]/70 mt-1">Kode unik zonasi operasional (otomatis huruf kapital saat disimpan).</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#263B36] mb-1.5">Nama Wilayah Kecamatan</label>
                <input type="text" name="name" value="{{ old('name', $district->name) }}" required
                    placeholder="Contoh: Kecamatan Jagakarsa"
                    class="w-full px-3.5 py-2 rounded border border-[#263B36]/25 bg-white text-[#353A37] text-sm focus:border-[#C76B45] outline-none">
                <p class="text-[11px] text-[#353A37]/70 mt-1">Perubahan nama kecamatan akan otomatis memperbarui label pada seluruh laporan terkait.</p>
            </div>
        </div>

        <div class="p-4 rounded bg-[#E9E5DA] border border-[#263B36]/15 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div>
                <p class="font-bold font-mono-tech text-[11px] uppercase text-[#263B36]">Informasi Keterkaitan Data</p>
                <p class="text-[#353A37]/80 mt-0.5">Zona ID #{{ str_pad($district->id, 3, '0', STR_PAD_LEFT) }} • Terakhir diperbarui {{ $district->updated_at?->diffForHumans() ?? 'Baru saja' }}</p>
            </div>
            <div class="flex items-center gap-2 font-mono-tech text-[11px]">
                <span class="px-2.5 py-1 rounded bg-white border border-[#263B36]/15 text-[#263B36]">
                    {{ $district->users()->count() }} Personel
                </span>
                <span class="px-2.5 py-1 rounded bg-white border border-[#263B36]/15 text-[#C76B45] font-semibold">
                    {{ $district->reports()->count() }} Laporan
                </span>
            </div>
        </div>

        <div class="pt-4 border-t border-[#263B36]/10 flex flex-wrap items-center justify-end gap-2.5">
            <a href="{{ route('admin.districts.index') }}" class="px-4 py-2 bg-[#E9E5DA] hover:bg-[#A7B5A0]/40 text-[#263B36] border border-[#263B36]/15 rounded text-xs font-semibold text-center flex-1 sm:flex-none transition">
                Batal
            </a>
            <button type="submit" class="px-5 py-2 bg-[#C76B45] hover:bg-[#b25c39] text-white font-semibold rounded text-xs transition text-center flex-1 sm:flex-none cursor-pointer">
                Simpan Perubahan Wilayah
            </button>
        </div>
    </form>
</div>
@endsection