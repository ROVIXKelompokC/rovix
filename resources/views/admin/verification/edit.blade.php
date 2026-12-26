@extends('layouts.app')

@section('title', 'Ubah Status ' . $report->ticket_code . ' — ROVIX')
@section('header', 'Ubah Status Tiket: ' . $report->ticket_code)
@section('subheader', 'Perbarui keputusan verifikasi, klasifikasi kerusakan, dan catatan audit')

@section('content')
@php
    $photoSrc = str_starts_with((string) $report->photo_url, 'http')
        ? $report->photo_url
        : asset('storage/' . ltrim((string) $report->photo_url, '/'));
@endphp

<div class="space-y-5">
    @if(isset($errors) && $errors->any())
        <div class="px-5 py-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-[13px]">
            <p class="font-medium mb-1">Validasi Gagal:</p>
            <ul class="list-disc list-inside space-y-0.5 text-[12px] text-red-800">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Toolbar Ringkas Atas -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.verification.show', $report->id) }}"
                class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-600 hover:text-[#101010] transition mr-1">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Kembali ke Detail</span>
            </a>
            <span class="px-2.5 py-1 rounded-full bg-[#0F172A] text-white font-mono-tech font-medium text-[12px]">
                {{ $report->ticket_code }}
            </span>
            <span class="px-2.5 py-1 rounded-full font-medium text-[12px] bg-slate-100 text-slate-700">
                {{ ucfirst(str_replace('_', ' ', $report->status)) }}
            </span>
            <span class="text-[12px] text-slate-500">
                {{ $report->user->name ?? 'Warga Pelapor' }}
            </span>
        </div>

        <a href="{{ route('admin.verification.index') }}"
            class="px-3.5 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
            Daftar Antrean
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Kolom Kiri (7 Kolom) -->
        <div class="lg:col-span-7 space-y-5">
            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h3 class="font-medium text-[#101010] text-[14px]">Formulir Ubah Status Verifikasi</h3>
                </div>

                <form action="{{ route('admin.verification.update', $report->id) }}" method="POST" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-[12px] font-medium text-[#101010] mb-2">
                            Status verifikasi <span class="text-red-600">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <label class="cursor-pointer rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 has-[:checked]:bg-amber-50/70 has-[:checked]:border-amber-400 p-3 text-[13px] transition">
                                <div class="flex items-center gap-2 font-medium text-[#101010]">
                                    <input type="radio" name="status" value="submitted" class="accent-amber-600" {{ old('status', $report->status) === 'submitted' ? 'checked' : '' }}>
                                    <span>Submitted</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">Menunggu verifikasi</p>
                            </label>

                            <label class="cursor-pointer rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 has-[:checked]:bg-[#EFF6FF] has-[:checked]:border-[#1E3A8A] p-3 text-[13px] transition">
                                <div class="flex items-center gap-2 font-medium text-[#15803D]">
                                    <input type="radio" name="status" value="verified" class="accent-[#1E3A8A]" {{ old('status', $report->status) === 'verified' ? 'checked' : '' }}>
                                    <span>Verified</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">Siap diteruskan ke SPK</p>
                            </label>

                            <label class="cursor-pointer rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 has-[:checked]:bg-red-50/70 has-[:checked]:border-red-400 p-3 text-[13px] transition">
                                <div class="flex items-center gap-2 font-medium text-red-700">
                                    <input type="radio" name="status" value="rejected" class="accent-red-600" {{ old('status', $report->status) === 'rejected' ? 'checked' : '' }}>
                                    <span>Rejected</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">Spam atau duplikat</p>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                        <div>
                            <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                                Kategori kerusakan
                            </label>
                            <select name="category_id"
                                class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none">
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ (int) old('category_id', $report->category_id) === (int) $category->id ? 'selected' : '' }}>
                                        [Lv.{{ $category->severity_level }}] {{ $category->category_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                                Wilayah kecamatan
                            </label>
                            <select name="district_id"
                                class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none">
                                @foreach($districts as $district)
                                    <option value="{{ $district->id }}" {{ (int) old('district_id', $report->district_id) === (int) $district->id ? 'selected' : '' }}>
                                        {{ $district->name }} ({{ $district->city_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                            Kaitkan ke tiket induk <span class="font-normal text-slate-400">(opsional, jika duplikat)</span>
                        </label>
                        <select name="parent_report_id"
                            class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none">
                            <option value="">Tidak dikaitkan (bukan duplikat)</option>
                            @foreach($parentCandidates ?? [] as $candidate)
                                <option value="{{ $candidate->id }}" {{ (int) old('parent_report_id', $report->parent_report_id) === (int) $candidate->id ? 'selected' : '' }}>
                                    {{ $candidate->ticket_code }} &bull; {{ ucfirst(str_replace('_', ' ', $candidate->status)) }} &bull; {{ $candidate->district->name ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Jika memilih tiket induk, status otomatis menjadi <strong>Rejected</strong> (duplikat) dan catatan perubahan bersifat opsional.
                        </p>
                    </div>

                    <div>
                        <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                            Catatan perubahan <span class="text-red-600">*</span>
                            <span class="font-normal text-slate-400">(opsional jika mengaitkan tiket induk)</span>
                        </label>
                        <textarea name="notes" rows="2"
                            placeholder="Tuliskan alasan perubahan status atau penyesuaian data..."
                            class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition">{{ old('notes') }}</textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <a href="{{ route('admin.verification.show', $report->id) }}"
                            class="px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 text-[12px] font-medium transition">
                            Batal
                        </a>
                        <button type="submit"
                            class="px-4 py-2 rounded-full bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium transition">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>

            @if($nearbyReports->isNotEmpty())
                <div class="rovix-card overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h4 class="font-medium text-[14px] text-[#101010]">Duplikasi Terdekat (&lt; 30m)</h4>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 font-mono-tech text-[11px] font-medium">
                            {{ $nearbyReports->count() }} Kandidat
                        </span>
                    </div>

                    <form action="{{ route('admin.verification.merge', $report->id) }}" method="POST" class="p-5 space-y-3.5 text-[13px]">
                        @csrf
                        <div>
                            <label class="block text-[12px] font-medium text-[#101010] mb-1.5">Tiket induk</label>
                            <select name="target_report_id" required
                                class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010]">
                                @foreach($nearbyReports as $nearby)
                                    <option value="{{ $nearby->id }}">
                                        {{ $nearby->ticket_code }} &bull; {{ $nearby->distance_meters }} m &bull; {{ ucfirst($nearby->status) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-[#101010] mb-1.5">
                                Catatan <span class="font-normal text-slate-400">(opsional)</span>
                            </label>
                            <input type="text" name="notes" placeholder="Contoh: Titik lubang jalan yang sama..."
                                class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-white text-[13px] text-[#101010] focus:border-[#0F172A] outline-none transition">
                        </div>
                        <div class="flex justify-end">
                            <button type="submit"
                                class="px-4 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white font-medium text-[12px] transition">
                                Gabungkan Duplikat
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        <!-- Kolom Kanan (5 Kolom) -->
        <div class="lg:col-span-5 space-y-5">
            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h4 class="font-medium text-[14px] text-[#101010]">Ringkasan Bukti</h4>
                    <span class="font-mono-tech text-[12px] {{ $report->ai_validation ? 'text-[#15803D]' : 'text-amber-700' }}">
                        AI {{ number_format((float) $report->ai_confidence, 1) }}% ({{ $report->ai_validation ? 'Valid' : 'Cek Manual' }})
                    </span>
                </div>
                <div class="p-5 space-y-3.5 text-[13px]">
                    <div class="w-full h-44 rounded-xl overflow-hidden bg-slate-900 border border-slate-100">
                        <img src="{{ $photoSrc }}" alt="Foto {{ $report->ticket_code }}" class="w-full h-full object-cover"
                            onerror="this.style.display='none';">
                    </div>
                    <p class="text-[#101010] leading-5">{{ $report->description }}</p>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[12px] text-slate-500">
                        <span>Koordinat GPS</span>
                        <span class="font-mono-tech text-[#101010]">{{ $report->latitude }}, {{ $report->longitude }}</span>
                    </div>
                </div>
            </div>

            <div class="rovix-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h4 class="font-medium text-[14px] text-[#101010]">Koreksi Catatan Audit</h4>
                </div>
                @if($report->auditLogs->isNotEmpty())
                    <div class="divide-y divide-slate-100 text-[13px]">
                        @foreach($report->auditLogs as $log)
                            <div class="px-5 py-3.5 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono-tech font-medium text-[#101010] text-[12px]">{{ $log->action_name }}</span>
                                    <span class="font-mono-tech text-[11px] text-slate-400">{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                                </div>
                                <form action="{{ route('admin.verification.audit-logs.update', [$report->id, $log->id]) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="notes" required placeholder="Perbarui keterangan log ini..."
                                        class="flex-1 px-3 py-1.5 rounded-full border border-slate-200 bg-slate-50 focus:bg-white text-[12px] text-[#101010] focus:border-[#0F172A] outline-none transition">
                                    <button type="submit" class="px-3 py-1.5 rounded-full bg-[#0F172A] hover:bg-slate-800 text-white text-[12px] font-medium transition shrink-0">
                                        Perbarui
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="px-5 py-4 text-[12px] text-slate-400 text-center">Belum ada riwayat Audit Log.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
