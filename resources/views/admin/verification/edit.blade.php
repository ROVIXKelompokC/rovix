@extends('layouts.app')

@section('title', 'Ubah Status Verifikasi & Triage ' . $report->ticket_code . ' — ROVIX')
@section('header', 'Ubah Status Verifikasi & Triage: ' . $report->ticket_code)
@section('subheader', 'Koreksi keputusan verifikasi, penyesuaian klasifikasi kerusakan/wilayah, penggabungan duplikat, dan pembaruan catatan Audit Log (SCRUM-62)')

@section('content')
@php
    $photoSrc = str_starts_with((string) $report->photo_url, 'http')
        ? $report->photo_url
        : asset('storage/' . ltrim((string) $report->photo_url, '/'));
@endphp

<div class="space-y-4">
    @if(isset($errors) && $errors->any())
        <div class="px-4 py-3 rounded bg-[#C76B45]/15 border-l-4 border-[#C76B45] text-[#263B36] text-xs">
            <p class="font-bold mb-1">Validasi Gagal:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Bar Navigasi Atas -->
    <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="px-3 py-1 rounded bg-[#263B36] text-[#E9E5DA] font-mono-tech font-bold text-sm">
                {{ $report->ticket_code }}
            </span>
            <span class="px-2.5 py-1 rounded font-mono-tech font-semibold uppercase text-xs bg-[#E9E5DA] text-[#263B36] border border-[#263B36]/20">
                Status Saat Ini: {{ strtoupper($report->status) }}
            </span>
            <span class="text-xs text-[#353A37]/75">
                Pelapor: <strong>{{ $report->user->name ?? 'Warga Pelapor' }}</strong>
            </span>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.verification.show', $report->id) }}"
                class="px-3.5 py-1.5 bg-[#E9E5DA] hover:bg-[#A7B5A0]/35 text-[#263B36] border border-[#263B36]/20 rounded text-xs font-semibold transition">
                &larr; Kembali ke Detail Tiket
            </a>
            <a href="{{ route('admin.verification.index') }}"
                class="px-3.5 py-1.5 bg-[#263B36] hover:bg-[#1d2e2a] text-[#E9E5DA] rounded text-xs font-semibold transition">
                Daftar Antrean
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        <!-- Form Utama Ubah Status Verifikasi & Triage (7 Kolom) -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 overflow-hidden">
                <div class="px-4 py-3 border-b border-[#263B36]/15 flex items-center justify-between">
                    <h3 class="font-bold text-[#263B36] text-xs uppercase tracking-wider">
                        Formulir Ubah Status Verifikasi & Catatan Audit (SCRUM-62)
                    </h3>
                    <span class="font-mono-tech text-[10px] uppercase text-[#C76B45] font-semibold">
                        AUDIT TRAIL TRACKED
                    </span>
                </div>

                <form action="{{ route('admin.verification.update', $report->id) }}" method="POST" class="p-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-[#263B36] mb-1.5">
                            Status Verifikasi Tiket <span class="text-[#C76B45]">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <label class="cursor-pointer rounded-lg border p-3 text-xs transition {{ old('status', $report->status) === 'submitted' ? 'bg-[#C76B45]/15 border-[#C76B45]' : 'bg-white border-[#263B36]/20 hover:bg-[#E9E5DA]/60' }}">
                                <div class="flex items-center gap-2 font-bold text-[#263B36]">
                                    <input type="radio" name="status" value="submitted" {{ old('status', $report->status) === 'submitted' ? 'checked' : '' }}>
                                    <span>SUBMITTED</span>
                                </div>
                                <p class="text-[11px] text-[#353A37]/75 mt-1">Kembalikan ke antrean tunggu verifikasi ulang.</p>
                            </label>

                            <label class="cursor-pointer rounded-lg border p-3 text-xs transition {{ old('status', $report->status) === 'verified' ? 'bg-amber-500/15 border-amber-700' : 'bg-white border-[#263B36]/20 hover:bg-[#E9E5DA]/60' }}">
                                <div class="flex items-center gap-2 font-bold text-amber-900">
                                    <input type="radio" name="status" value="verified" {{ old('status', $report->status) === 'verified' ? 'checked' : '' }}>
                                    <span>VERIFIED</span>
                                </div>
                                <p class="text-[11px] text-[#353A37]/75 mt-1">Valid & layak diteruskan ke disposisi SPK PU.</p>
                            </label>

                            <label class="cursor-pointer rounded-lg border p-3 text-xs transition {{ old('status', $report->status) === 'rejected' ? 'bg-red-100 border-red-600' : 'bg-white border-[#263B36]/20 hover:bg-[#E9E5DA]/60' }}">
                                <div class="flex items-center gap-2 font-bold text-red-800">
                                    <input type="radio" name="status" value="rejected" {{ old('status', $report->status) === 'rejected' ? 'checked' : '' }}>
                                    <span>REJECTED</span>
                                </div>
                                <p class="text-[11px] text-[#353A37]/75 mt-1">Tolak karena indikasi spam, tidak relevan, atau duplikat.</p>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-[#263B36]/10">
                        <div>
                            <label class="block text-xs font-bold text-[#263B36] mb-1">
                                Penyesuaian Kategori Triage
                            </label>
                            <select name="category_id"
                                class="w-full px-3 py-2 rounded border border-[#263B36]/25 bg-white text-xs text-[#353A37] focus:border-[#263B36] outline-none">
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ (int) old('category_id', $report->category_id) === (int) $category->id ? 'selected' : '' }}>
                                        [Severity Lv.{{ $category->severity_level }}] {{ $category->category_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#263B36] mb-1">
                                Penyesuaian Zona Wilayah Kecamatan
                            </label>
                            <select name="district_id"
                                class="w-full px-3 py-2 rounded border border-[#263B36]/25 bg-white text-xs text-[#353A37] focus:border-[#263B36] outline-none">
                                @foreach($districts as $district)
                                    <option value="{{ $district->id }}" {{ (int) old('district_id', $report->district_id) === (int) $district->id ? 'selected' : '' }}>
                                        {{ $district->name }} ({{ $district->city_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#263B36] mb-1">
                            Pengaitan Tiket Induk / `parent_report_id` (Opsional — Khusus Merge Duplikat)
                        </label>
                        <select name="parent_report_id"
                            class="w-full px-3 py-2 rounded border border-[#263B36]/25 bg-white text-xs text-[#353A37] focus:border-[#263B36] outline-none">
                            <option value="">-- Tidak Dikaitkan (Bukan Duplikat) --</option>
                            @foreach($parentCandidates ?? [] as $candidate)
                                <option value="{{ $candidate->id }}" {{ (int) old('parent_report_id', $report->parent_report_id) === (int) $candidate->id ? 'selected' : '' }}>
                                    {{ $candidate->ticket_code }} ({{ strtoupper($candidate->status) }} • {{ $candidate->district->name ?? '-' }}) — {{ \Illuminate\Support\Str::limit($candidate->description, 55) }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-[#353A37]/70 mt-1">
                            Jika diisi, laporan ini otomatis berstatus <code class="font-mono-tech">REJECTED</code> dan terhubung ke <code class="font-mono-tech">parent_report_id</code> tiket induk terpilih (SCRUM-64).
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#263B36] mb-1">
                            Catatan Audit / Alasan Perubahan Verifikasi <span class="text-[#C76B45]">*</span>
                        </label>
                        <textarea name="notes" rows="3" required
                            placeholder="Tuliskan alasan perubahan status verifikasi atau pembaruan catatan triage..."
                            class="w-full px-3 py-2 rounded border border-[#263B36]/25 bg-white text-xs text-[#353A37] focus:border-[#263B36] outline-none">{{ old('notes') }}</textarea>
                        <p class="text-[11px] text-[#353A37]/70 mt-1">
                            Setiap perubahan status maupun koreksi triage dicatat otomatis ke tabel <code class="font-mono-tech">audit_logs</code> beserta identitas Admin Verifikator.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#263B36]/15">
                        <a href="{{ route('admin.verification.show', $report->id) }}"
                            class="px-4 py-2 rounded bg-[#E9E5DA] hover:bg-[#A7B5A0]/35 text-[#353A37] text-xs font-semibold transition">
                            Batal
                        </a>
                        <button type="submit"
                            class="px-5 py-2 rounded bg-[#263B36] hover:bg-[#1d2e2a] text-white text-xs font-semibold transition">
                            Simpan Perubahan Verifikasi & Audit Log
                        </button>
                    </div>
                </form>
            </div>

            <!-- Panel Merge Duplikat Spasial (< 30m) -->
            @if($nearbyReports->isNotEmpty())
                <div class="bg-[#F4F1EA] rounded-lg border border-amber-700/35 p-4 space-y-3">
                    <div class="flex items-center justify-between border-b border-[#263B36]/10 pb-2">
                        <h4 class="font-bold text-xs uppercase tracking-wider text-amber-900">
                            Penggabungan Laporan Duplikat (Merge Duplikat &lt; 30m)
                        </h4>
                        <span class="px-2 py-0.5 rounded bg-[#C76B45] text-white font-mono-tech text-[10px] font-bold">
                            {{ $nearbyReports->count() }} KANDIDAT
                        </span>
                    </div>

                    <form action="{{ route('admin.verification.merge', $report->id) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block font-semibold text-[#263B36] mb-1">Pilih Tiket Utama (Induk)</label>
                            <select name="target_report_id" required
                                class="w-full px-3 py-2 rounded border border-[#263B36]/25 bg-white text-xs text-[#353A37]">
                                @foreach($nearbyReports as $nearby)
                                    <option value="{{ $nearby->id }}">
                                        {{ $nearby->ticket_code }} ({{ $nearby->distance_meters }}m • {{ strtoupper($nearby->status) }}) — {{ \Illuminate\Support\Str::limit($nearby->description, 60) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-[#263B36] mb-1">Catatan Penggabungan (Opsional)</label>
                            <input type="text" name="notes" placeholder="Contoh: Titik lubang jalan identik pada ruas yang sama"
                                class="w-full px-3 py-2 rounded border border-[#263B36]/25 bg-white text-xs text-[#353A37]">
                        </div>
                        <button type="submit"
                            class="px-4 py-2 rounded bg-[#C76B45] hover:bg-[#b25c39] text-white font-semibold text-xs transition">
                            Gabungkan (Merge) sebagai Duplikat
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <!-- Ringkasan Bukti Laporan & Riwayat Audit Log (5 Kolom) -->
        <div class="lg:col-span-5 space-y-4">
            <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 space-y-3 text-xs">
                <h4 class="font-bold text-xs uppercase tracking-wider text-[#263B36] border-b border-[#263B36]/10 pb-2">
                    Ringkasan Bukti Tiket
                </h4>
                <div class="w-full h-48 rounded overflow-hidden bg-[#263B36] border border-[#263B36]/20">
                    <img src="{{ $photoSrc }}" alt="Foto {{ $report->ticket_code }}" class="w-full h-full object-cover"
                        onerror="this.style.display='none';">
                </div>
                <p class="text-[#353A37] leading-relaxed">{{ $report->description }}</p>
                <div class="font-mono-tech text-[11px] text-[#353A37]/80 bg-[#E9E5DA] p-2.5 rounded">
                    <div>Skor AI Vision: <strong>{{ number_format((float) $report->ai_confidence, 2) }}%</strong> ({{ $report->ai_validation ? 'Valid' : 'Perlu Cek Manual' }})</div>
                    <div>Koordinat: {{ $report->latitude }}, {{ $report->longitude }}</div>
                </div>
            </div>

            <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-4 space-y-2.5 text-xs">
                <h4 class="font-bold text-xs uppercase tracking-wider text-[#263B36] border-b border-[#263B36]/10 pb-2">
                    Riwayat Audit Log & Koreksi Catatan
                </h4>
                @forelse($report->auditLogs as $log)
                    <div class="p-3 rounded bg-[#E9E5DA] border border-[#263B36]/10 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono-tech font-bold text-[#263B36] text-[11px]">{{ $log->action_name }}</span>
                            <span class="font-mono-tech text-[10px] text-[#353A37]/70">{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <form action="{{ route('admin.verification.audit-logs.update', [$report->id, $log->id]) }}" method="POST" class="flex items-center gap-1.5 pt-1">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="notes" required placeholder="Perbarui keterangan log ini..."
                                class="flex-1 px-2.5 py-1 rounded border border-[#263B36]/20 bg-white text-[11px] text-[#353A37]">
                            <button type="submit" class="px-2.5 py-1 rounded bg-[#263B36] text-white text-[10px] font-semibold">
                                Perbarui
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-[#353A37]/60 text-center py-2">Belum ada riwayat Audit Log.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
