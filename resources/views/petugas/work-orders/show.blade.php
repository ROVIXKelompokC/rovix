@extends('layouts.app')

@section('title', 'Detail SPK ' . $workOrder->spk_number . ' — ROVIX')
@section('header', 'Detail SPK ' . $workOrder->spk_number)
@section('subheader', 'Kondisi awal lokasi, batas waktu SLA, instruksi admin, dan pembaruan progres perbaikan')

@section('content')
@php
    $r = $workOrder->report;
    $photoSrc = $r && $r->photo_url
        ? (str_starts_with((string) $r->photo_url, 'http') ? $r->photo_url : asset('storage/' . ltrim((string) $r->photo_url, '/')))
        : null;
    $severity = (int) ($r->category->severity_level ?? 1);
    $priority = [5 => 'Kritis', 4 => 'Tinggi', 3 => 'Sedang', 2 => 'Rendah', 1 => 'Sangat Rendah'][$severity] ?? '-';
    $overdue = $workOrder->work_status !== 'completed' && $workOrder->target_sla && $workOrder->target_sla->isPast() && ! $workOrder->target_sla->isToday();
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('petugas.dashboard') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#101010] font-medium transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Daftar Tugas</span>
        </a>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1 bg-[#1E3A8A] text-white font-mono-tech font-medium text-[12px] rounded-full">{{ $workOrder->spk_number }}</span>
            <span class="px-3 py-1 text-[12px] font-medium rounded-full
                {{ $workOrder->work_status === 'completed' ? 'bg-emerald-50 text-[#15803D] border border-emerald-200' : ($workOrder->work_status === 'in_progress' ? 'bg-[#DBEAFE] text-[#1E40AF] border border-[#BFDBFE]' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                {{ ucfirst(str_replace('_', ' ', $workOrder->work_status)) }}
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Kolom Kiri (8 Kolom): Bukti Foto, Deskripsi, & Instruksi Admin -->
        <div class="lg:col-span-8 rovix-card p-5 sm:p-6 space-y-5">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[12px] font-medium text-slate-500">Foto Kondisi Awal (Before)</p>
                    @if($photoSrc)
                        <a href="{{ $photoSrc }}" target="_blank" rel="noopener"
                            class="text-[12px] font-medium text-[#1E3A8A] hover:text-[#172554] inline-flex items-center gap-1 transition">
                            <span>Perbesar</span>
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                        </a>
                    @endif
                </div>
                @if($photoSrc)
                    <img src="{{ $photoSrc }}" alt="Foto kondisi awal {{ $r->ticket_code }}"
                        class="w-full max-h-80 object-cover rounded-2xl border border-slate-200 bg-slate-100">
                @else
                    <div class="p-8 text-center text-[13px] text-slate-500 rounded-2xl border border-dashed border-slate-200 bg-slate-50">
                        Foto kondisi awal tidak tersedia.
                    </div>
                @endif
            </div>

            <div class="pt-4 border-t border-slate-100">
                <p class="text-[12px] font-medium text-slate-500">Deskripsi Kerusakan</p>
                <p class="text-[14px] font-medium text-[#101010] mt-1 leading-6">{{ $r->description ?? '-' }}</p>
                <p class="text-[13px] text-slate-600 mt-1.5">
                    Tiket <span class="font-mono-tech font-medium text-[#101010]">{{ $r->ticket_code ?? '-' }}</span>
                    / {{ $r->district->name ?? '-' }} / {{ $r->category->category_name ?? '-' }}
                </p>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <p class="text-[12px] font-medium text-slate-500 mb-1.5">Instruksi Admin &amp; Catatan Pengerjaan</p>
                <p class="text-[13px] leading-5 text-[#101010] p-4 rounded-2xl bg-slate-50 border border-slate-200/70 whitespace-pre-line">{{ $workOrder->repair_notes ?: 'Tidak ada instruksi khusus.' }}</p>
            </div>

            @if($workOrder->after_photo_url)
            @php
                $afterSrc = str_starts_with((string) $workOrder->after_photo_url, 'http')
                    ? $workOrder->after_photo_url
                    : asset('storage/' . ltrim((string) $workOrder->after_photo_url, '/'));
            @endphp
            <div class="pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[12px] font-medium text-slate-500">Foto Setelah Perbaikan (After)</p>
                    <a href="{{ $afterSrc }}" target="_blank" rel="noopener"
                        class="text-[12px] font-medium text-[#1E3A8A] hover:text-[#172554] inline-flex items-center gap-1 transition">
                        <span>Perbesar</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    </a>
                </div>
                <img src="{{ $afterSrc }}" alt="Foto setelah perbaikan {{ $r->ticket_code ?? '' }}"
                    class="w-full max-h-80 object-cover rounded-2xl border border-slate-200 bg-slate-100">
            </div>
            @endif
        </div>

        <!-- Kolom Kanan (4 Kolom Sticky): Form Update Progres & Info Lapangan -->
        <div class="lg:col-span-4 lg:sticky lg:top-20 space-y-5">
            {{-- SCRUM-86: Update progres SPK (hanya petugas pemilik / admin) --}}
            <div id="update-progres" class="rovix-card p-5 sm:p-6 space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Update Progres Pengerjaan</h3>
                    <p class="text-[12px] text-slate-500 mt-0.5">Perbarui status kerja lapangan dan dokumentasi</p>
                </div>

                @if($errors->any())
                    <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-[12px] text-red-700">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($workOrder->work_status === 'completed')
                    <div class="p-4 rounded-2xl bg-[#F3F7F2] border border-emerald-200/80 text-[13px] text-[#15803D] leading-5">
                        SPK ini sudah <strong class="font-semibold">selesai</strong>
                        @if($workOrder->resolved_at)
                            pada <span class="font-mono-tech">{{ $workOrder->resolved_at->format('d/m/Y H:i') }}</span>
                        @endif
                        dan tidak dapat diubah lagi.
                    </div>
                @else
                    @php $completing = $workOrder->work_status === 'in_progress'; @endphp
                    <form method="POST" action="{{ route('petugas.work-orders.update', $workOrder) }}" enctype="multipart/form-data" class="space-y-4" id="petugasProgressForm">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="work_status" value="{{ $completing ? 'completed' : 'in_progress' }}">

                        <div class="px-3.5 py-2.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2 text-[12px]">
                            <span class="text-slate-500">Langkah berikutnya</span>
                            <span class="font-medium text-[#101010]">{{ $completing ? 'Selesai (Completed)' : 'Mulai (In Progress)' }}</span>
                        </div>

                        <div>
                            <label for="repair_notes" class="block text-[12px] font-medium text-slate-600 mb-1.5">
                                Catatan Pengerjaan &amp; Material {!! $completing ? '<span class="text-red-600">*</span>' : '<span class="text-slate-400 font-normal">(opsional)</span>' !!}
                            </label>
                            <textarea id="repair_notes" name="repair_notes" rows="3" maxlength="1000"
                                placeholder="Contoh: Lubang ditambal cold-mix 2 karung, area dipadatkan dan dirapikan."
                                class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white text-[13px] text-[#101010] focus:border-[#1E3A8A] outline-none transition">{{ old('repair_notes') }}</textarea>
                        </div>

                        @if($completing)
                        <div>
                            <label for="after_photo" class="block text-[12px] font-medium text-slate-600 mb-1.5">
                                Foto Bukti Setelah Perbaikan (After) <span class="text-red-600">*</span>
                            </label>
                            <label for="after_photo"
                                class="flex flex-col items-center justify-center border-2 border-dashed border-slate-200 hover:border-[#1E3A8A] rounded-2xl p-4 bg-slate-50/70 hover:bg-[#EFF6FF]/40 cursor-pointer transition text-center">
                                <span class="w-9 h-9 rounded-2xl bg-white text-[#1E3A8A] flex items-center justify-center shadow-xs mb-2">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                </span>
                                <span id="afterPhotoLabel" class="text-[12px] font-medium text-[#101010]">Pilih foto setelah perbaikan</span>
                                <span class="text-[11px] text-slate-500 mt-0.5">JPG, PNG, WEBP (Maks. 2 MB)</span>
                                <input id="after_photo" type="file" name="after_photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                            </label>
                            <div id="afterPhotoPreviewWrap" class="hidden mt-2.5">
                                <img id="afterPhotoPreview" src="#" alt="Pratinjau foto selesai" class="w-full h-36 object-cover rounded-2xl border border-slate-200">
                            </div>
                        </div>
                        @endif

                        <button type="submit" id="btnUpdateProgres"
                            class="w-full px-4 py-2.5 rounded-full text-[13px] font-medium text-white transition bg-[#1E3A8A] hover:bg-[#172554]">
                            {{ $completing ? 'Tandai Selesai & Kirim Bukti' : 'Mulai Pengerjaan' }}
                        </button>
                    </form>
                @endif
            </div>

            <!-- Info SLA, Prioritas & Navigasi -->
            <div class="rovix-card p-5 sm:p-6 space-y-4 text-[13px]">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-[12px] font-medium text-slate-500">Batas Waktu (SLA)</p>
                        <p class="font-mono-tech font-medium text-[#101010] mt-1">
                            {{ $workOrder->target_sla?->format('d/m/Y') ?? '-' }}
                        </p>
                        @if($overdue)
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-red-50 text-red-700 text-[11px] font-medium">Terlambat</span>
                        @endif
                    </div>
                    <div>
                        <p class="text-[12px] font-medium text-slate-500">Prioritas</p>
                        <p class="font-medium text-[#101010] mt-1">{{ $priority }} ({{ $severity }}/5)</p>
                    </div>
                </div>

                @if($r)
                <div class="pt-4 border-t border-slate-100">
                    <p class="text-[12px] font-medium text-slate-500">Koordinat Lokasi</p>
                    <p class="font-mono-tech text-[12px] text-[#101010] mt-1">{{ $r->latitude }}, {{ $r->longitude }}</p>
                </div>
                @endif

                <div class="pt-4 border-t border-slate-100 flex flex-col gap-2">
                    @if($r)
                        <a target="_blank" rel="noopener"
                            href="https://www.google.com/maps/dir/?api=1&destination={{ $r->latitude }},{{ $r->longitude }}"
                            class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium text-center transition inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#1E3A8A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Navigasi Google Maps</span>
                        </a>
                    @endif
                    <a href="{{ route('petugas.dashboard') }}"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-[#101010] rounded-full text-[12px] font-medium text-center transition">
                        Kembali ke Daftar Tugas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const photoInput = document.getElementById('after_photo');
        const photoLabel = document.getElementById('afterPhotoLabel');
        const previewWrap = document.getElementById('afterPhotoPreviewWrap');
        const previewImg = document.getElementById('afterPhotoPreview');
        if (photoInput) {
            photoInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) return;
                if (file.size > 2 * 1024 * 1024) {
                    rovixAlert('Ukuran foto melebihi batas maksimal 2 MB.', { title: 'Gagal Mengunggah Foto', tone: 'danger' });
                    this.value = '';
                    if (photoLabel) photoLabel.textContent = 'Pilih foto setelah perbaikan';
                    if (previewWrap) previewWrap.classList.add('hidden');
                    return;
                }
                if (photoLabel) photoLabel.textContent = file.name;
                if (previewWrap && previewImg && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        previewImg.src = e.target.result;
                        previewWrap.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    })();
</script>
@endsection
