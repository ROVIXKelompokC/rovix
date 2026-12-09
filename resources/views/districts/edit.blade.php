@extends('layouts.app')

@section('title', 'Edit Wilayah Kecamatan — ROVIX')
@section('header', 'Perbarui Data Wilayah & Zonasi')
@section('subheader', 'Pembaruan kode zonasi administratif dan nama kecamatan operasional dinas')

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

        <form action="{{ route('admin.districts.update', $district->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Kode Zonasi Wilayah (City Code)</label>
                    <input type="text" name="city_code" value="{{ old('city_code', $district->city_code) }}" required
                        placeholder="Contoh: JKS-01"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] font-mono-tech uppercase focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                    <p class="text-[12px] text-slate-500 mt-1.5">Kode unik zonasi operasional (otomatis huruf kapital saat disimpan).</p>
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Nama Wilayah Kecamatan</label>
                    <input type="text" name="name" value="{{ old('name', $district->name) }}" required
                        placeholder="Contoh: Kecamatan Jagakarsa"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                    <p class="text-[12px] text-slate-500 mt-1.5">Perubahan nama kecamatan akan otomatis memperbarui label pada seluruh laporan terkait.</p>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-3 text-[13px]">
                <div>
                    <p class="font-medium text-[#101010]">Informasi Keterkaitan Data</p>
                    <p class="text-slate-500 text-[12px] mt-0.5">Zona ID #{{ str_pad($district->id, 3, '0', STR_PAD_LEFT) }} • Terakhir diperbarui {{ $district->updated_at?->diffForHumans() ?? 'Baru saja' }}</p>
                </div>
                <div class="flex items-center gap-2 font-mono-tech text-[12px]">
                    <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-[#101010]">
                        {{ $district->users()->count() }} Personel
                    </span>
                    <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-amber-700 font-medium">
                        {{ $district->reports()->count() }} Laporan
                    </span>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5">
                <a href="{{ route('admin.districts.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium text-center transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2 bg-[#16A34A] hover:bg-[#15803D] text-white font-medium rounded-full text-[12px] transition text-center cursor-pointer">
                    Simpan Perubahan Wilayah
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
