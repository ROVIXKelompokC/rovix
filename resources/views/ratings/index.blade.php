@extends('layouts.app')

@section('title', 'Rating & Ulasan — ROVIX')
@section('header', 'Rating & Ulasan')
@section('subheader', 'Penilaian skala 1–5 dan ulasan atas perbaikan jalan yang telah selesai')

@section('content')
<div class="space-y-5">
    @if(isset($unratedResolvedReports) && $unratedResolvedReports->isNotEmpty())
    <div class="rovix-card p-5 space-y-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-medium text-[15px] text-[#101010] tracking-[-0.01em]">Menunggu Penilaian Anda</h3>
                <p class="text-[12px] text-slate-500 mt-0.5">Tiket laporan yang sudah selesai diperbaiki dan siap diberi rating.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-[#0F172A] text-white font-mono-tech text-[12px] font-medium">
                {{ $unratedResolvedReports->count() }} Tiket
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($unratedResolvedReports as $rep)
            <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-200/70 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="font-mono-tech font-medium text-[12px] text-[#101010]">{{ $rep->ticket_code }}</span>
                    <p class="text-[13px] font-medium text-[#101010] truncate mt-0.5">{{ $rep->description }}</p>
                    <p class="text-[12px] text-slate-500 mt-0.5">{{ $rep->district->name ?? '-' }} / {{ $rep->category->category_name ?? '-' }}</p>
                </div>
                <a href="{{ route('ratings.create', $rep->id) }}"
                    class="px-3.5 py-2 rounded-full bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium transition shrink-0">
                    Beri Rating
                </a>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="rovix-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
            <h3 class="font-medium text-[15px] text-[#101010] tracking-[-0.01em]">Ulasan Masuk</h3>
            <span class="px-2.5 py-1 rounded-full bg-slate-100 font-mono-tech text-[12px] font-medium text-slate-600">{{ $ratings->count() }} Ulasan</span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($ratings as $rating)
                @php
                    $canEdit = auth()->check() && auth()->user()->role === 'warga' && auth()->id() === $rating->user_id;
                    $canDelete = $canEdit;
                    $scoreCls = $rating->score >= 4
                        ? 'bg-[#F3F7F2] text-[#15803D] border-emerald-200/70'
                        : ($rating->score === 3 ? 'bg-amber-50 text-amber-700 border-amber-200/70' : 'bg-red-50 text-red-700 border-red-200/70');
                @endphp
                <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 hover:bg-slate-50/70 transition-colors">
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2 text-[12px]">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full border font-mono-tech font-medium {{ $scoreCls }}">
                                <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <span>{{ $rating->score }}/5</span>
                            </span>
                            <span class="font-mono-tech font-medium text-[#101010]">{{ $rating->report->ticket_code ?? '#' . $rating->report_id }}</span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="font-medium text-slate-700">{{ $rating->user->name ?? 'Warga Pelapor' }}</span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="font-mono-tech text-slate-400">{{ $rating->created_at?->format('d/m/Y H:i') ?? '-' }}</span>
                        </div>

                        <p class="text-[14px] text-[#101010] leading-6">
                            {{ $rating->review_text ?: '-' }}
                        </p>

                        <p class="text-[12px] text-slate-500 line-clamp-1">
                            {{ $rating->report->description ?? '-' }}
                        </p>
                    </div>

                    @if($canEdit || $canDelete)
                        <div class="flex items-center gap-1.5 shrink-0 sm:pt-0.5">
                            @if($canEdit)
                                <a href="{{ route('warga.ratings.edit', $rating->id) }}"
                                    class="px-3.5 py-1.5 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                                    Edit
                                </a>
                            @endif

                            @if($canDelete)
                                <form action="{{ route('warga.ratings.destroy', $rating->id) }}"
                                    method="POST"
                                    data-confirm="Yakin ingin menghapus ulasan penilaian ini?"
                                    data-confirm-title="Hapus Ulasan"
                                    data-confirm-label="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-3.5 py-1.5 rounded-full bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[12px] font-medium transition">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-5 py-10 text-center text-[13px] text-slate-500">
                    Belum ada ulasan yang dikirimkan.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
