@extends('layouts.app')

@section('title', 'Terbitkan SPK Baru — ROVIX')
@section('header', 'Penerbitan SPK Digital Baru')
@section('subheader', 'Pilih laporan terverifikasi, tentukan petugas pelaksana, target SLA, dan catatan perbaikan')

@section('content')
<div class="w-full space-y-5">
    <div>
        <a href="{{ route('admin.work-orders.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#101010] font-medium transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Daftar SPK</span>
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

        @if($reports->isEmpty())
            <div class="p-8 text-center text-[13px] text-slate-600 space-y-3">
                <p class="font-medium text-[#101010] text-[15px]">Belum ada laporan yang siap dibuatkan SPK.</p>
                <p>Laporan harus berstatus <strong class="font-medium text-[#101010]">VERIFIED</strong> dan belum memiliki SPK. Verifikasi laporan terlebih dahulu di menu Verifikasi Laporan.</p>
                <a href="{{ route('admin.verification.index') }}" class="inline-block mt-2 px-4 py-2 bg-[#0F172A] hover:bg-slate-800 text-white rounded-full text-[12px] font-medium transition">Ke Verifikasi Laporan</a>
            </div>
        @else
        <form action="{{ route('admin.work-orders.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Nomor SPK</label>
                    <input type="text" name="spk_number" value="{{ old('spk_number', $nextSpkNumber) }}" required maxlength="50"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] font-mono-tech focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 outline-none transition">
                    <p class="text-[12px] text-slate-500 mt-1.5">Terisi otomatis, boleh diubah selama unik.</p>
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Laporan Terverifikasi</label>
                    <select name="report_id" id="report_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-[#101010] text-[13px] bg-white focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 outline-none transition">
                        @foreach($reports as $r)
                            <option value="{{ $r->id }}" data-severity="{{ $r->category->severity_level ?? 1 }}" {{ (string) old('report_id', $selectedReportId) === (string) $r->id ? 'selected' : '' }}>
                                {{ $r->ticket_code }} - {{ $r->district->name ?? '-' }} - {{ \Illuminate\Support\Str::limit($r->description, 60) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[13px] font-medium text-[#101010]">Prioritas Penanganan</p>
                    <p class="text-[12px] text-slate-500 mt-0.5">Otomatis dari tingkat keparahan kategori kerusakan pada laporan yang dipilih.</p>
                </div>
                <span id="priority_badge" class="px-3.5 py-1 rounded-full text-[12px] font-mono-tech font-medium bg-[#0F172A] text-white">-</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Petugas Pelaksana</label>
                    <select name="officer_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-[#101010] text-[13px] bg-white focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 outline-none transition">
                        <option value="">-- Otomatis (beban kerja paling ringan) --</option>
                        @foreach($officers as $i => $o)
                            <option value="{{ $o->id }}" {{ (string) old('officer_id') === (string) $o->id ? 'selected' : '' }}>
                                #{{ $i + 1 }} {{ $o->name }} - {{ $o->district->name ?? 'Lintas Wilayah' }}
                                ({{ $o->active_spk_count }} aktif, {{ $o->completed_spk_count }} selesai{{ $o->has_schedule_conflict ? ', jadwal terisi' : '' }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[12px] text-slate-500 mt-1.5">Urutan #1 = rekomendasi sistem (jadwal kosong, beban terendah).</p>
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Target SLA (Batas Penyelesaian)</label>
                    <input type="date" name="target_sla" value="{{ old('target_sla', $defaultSla) }}" min="{{ now()->toDateString() }}" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] font-mono-tech focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 outline-none transition">
                    <p class="text-[12px] text-slate-500 mt-1.5">Jika bentrok dengan jadwal petugas, tanggal otomatis digeser ke hari kosong terdekat.</p>
                </div>
            </div>

            <div>
                <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Catatan Perbaikan / Instruksi Kerja</label>
                <textarea name="repair_notes" rows="4" maxlength="1000"
                    placeholder="Contoh: Lakukan penambalan cold-mix aspal, utamakan jam non-puncak."
                    class="w-full px-3.5 py-3 rounded-2xl border border-slate-200 bg-white text-[#101010] text-[13px] leading-5 focus:border-[#1E3A8A] focus:ring-2 focus:ring-[#1E3A8A]/15 outline-none transition">{{ old('repair_notes') }}</textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('admin.work-orders.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium text-center transition">Batal</a>
                <button type="submit" class="px-5 py-2 bg-[#1E3A8A] hover:bg-[#172554] text-white font-medium rounded-full text-[12px] transition text-center shadow-sm">
                    Terbitkan SPK
                </button>
            </div>
        </form>
        @endif
    </div>
</div>

<script>
    (function () {
        var labels = {5: 'Kritis', 4: 'Tinggi', 3: 'Sedang', 2: 'Rendah', 1: 'Sangat Rendah'};
        var select = document.getElementById('report_id');
        var badge = document.getElementById('priority_badge');
        if (!select || !badge) return;
        function update() {
            var opt = select.options[select.selectedIndex];
            var sev = opt ? parseInt(opt.getAttribute('data-severity'), 10) : 0;
            badge.textContent = sev ? labels[sev] + ' (' + sev + '/5)' : '-';
        }
        select.addEventListener('change', update);
        update();
    })();
</script>
@endsection
