@extends('layouts.app')

@section('title', 'Edit Kategori Kerusakan — ROVIX')
@section('header', 'Edit Kategori Kerusakan')
@section('subheader', 'Ubah nama kategori atau tingkat keparahannya (skala 1–5)')

@section('content')
<div class="max-w-xl mx-auto space-y-5">
    <div>
        <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#101010] font-medium transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Daftar Kategori</span>
        </a>
    </div>

    <div class="rovix-card p-6 sm:p-7">
        <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="category_name" class="block text-[13px] font-medium text-[#101010] mb-1.5">Nama Kategori</label>
                <input type="text" id="category_name" name="category_name"
                    value="{{ old('category_name', $category->category_name) }}"
                    class="px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[13px] w-full focus:border-[#0F172A] outline-none transition">
                @error('category_name')
                    <p class="mt-1.5 text-[12px] text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="severity_level" class="block text-[13px] font-medium text-[#101010] mb-1.5">Tingkat Keparahan (1–5)</label>
                <select id="severity_level" name="severity_level"
                    class="px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white text-[#101010] text-[13px] w-full focus:border-[#0F172A] outline-none transition">
                    <option value="">Pilih tingkat keparahan</option>
                    @for($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}" {{ (string) old('severity_level', $category->severity_level) === (string) $i ? 'selected' : '' }}>Level {{ $i }}</option>
                    @endfor
                </select>
                @error('severity_level')
                    <p class="mt-1.5 text-[12px] text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2 bg-[#16A34A] hover:bg-[#15803D] text-white font-medium rounded-full text-[12px] transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
