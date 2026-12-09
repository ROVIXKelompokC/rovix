@extends('layouts.app')

@section('title', 'Edit Rating Perbaikan Jalan — ROVIX')
@section('header', 'Edit Penilaian & Ulasan Perbaikan Jalan')
@section('subheader', 'Perbarui skor kepuasan atau isi ulasan Anda terhadap hasil perbaikan jalan')

@section('content')
<div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <div class="lg:col-span-5 rovix-card p-6 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <span class="px-2.5 py-1 rounded-full bg-[#0F172A] text-white font-mono-tech font-medium text-[12px]">
                {{ $rating->report->ticket_code ?? '-' }}
            </span>
            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-[#101010] font-mono-tech font-medium text-[12px]">
                Skor Saat Ini: {{ $rating->score }}/5
            </span>
        </div>
        <h3 class="text-[15px] font-medium text-[#101010] leading-[22px] tracking-[-0.01em]">{{ $rating->report->description ?? '-' }}</h3>
        <div class="pt-3 border-t border-slate-100 space-y-1.5 text-[13px] text-slate-600">
            <p><span class="text-slate-400">Wilayah:</span> <span class="font-medium text-[#101010]">{{ $rating->report->district->name ?? '-' }}</span></p>
            <p><span class="text-slate-400">Kategori:</span> <span class="font-medium text-[#101010]">{{ $rating->report->category->category_name ?? '-' }}</span></p>
        </div>
    </div>

    <div class="lg:col-span-7 rovix-card p-6 sm:p-7">
        <form action="{{ route('warga.ratings.update', $rating->id) }}" method="POST" class="space-y-4 text-[13px] leading-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-medium text-[#101010] mb-1.5">Skor Kepuasan Perbaikan (Skala 1 – 5)</label>
                <select name="score" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                    <option value="">-- Pilih Nilai Rating --</option>
                    <option value="5" {{ old('score', $rating->score) == '5' ? 'selected' : '' }}>5 / 5 — Sangat Puas (Perbaikan Rapi & Cepat)</option>
                    <option value="4" {{ old('score', $rating->score) == '4' ? 'selected' : '' }}>4 / 5 — Puas (Perbaikan Baik)</option>
                    <option value="3" {{ old('score', $rating->score) == '3' ? 'selected' : '' }}>3 / 5 — Cukup</option>
                    <option value="2" {{ old('score', $rating->score) == '2' ? 'selected' : '' }}>2 / 5 — Kurang Puas</option>
                    <option value="1" {{ old('score', $rating->score) == '1' ? 'selected' : '' }}>1 / 5 — Buruk</option>
                </select>
                @error('score')
                    <p class="text-red-600 text-[12px] mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block font-medium text-[#101010] mb-1.5">Ulasan / Masukan Warga</label>
                <textarea name="review_text" rows="5"
                    class="w-full px-3.5 py-3 rounded-2xl border border-slate-200 bg-white text-[#101010] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition"
                    placeholder="Tuliskan ulasan Anda mengenai kualitas hasil perbaikan jalan di lokasi tersebut...">{{ old('review_text', $rating->review_text) }}</textarea>
                @error('review_text')
                    <p class="text-red-600 text-[12px] mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                <a href="{{ route('warga.ratings.index') }}"
                    class="px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                    Batal
                </a>
                <button type="submit"
                    class="px-5 py-2 rounded-full bg-[#16A34A] hover:bg-[#15803D] text-white text-[12px] font-medium transition shadow-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
