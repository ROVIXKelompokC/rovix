@extends('layouts.app')

@section('title', 'Tambah Pengguna & RBAC — ROVIX')
@section('header', 'Registrasi Akun Pengguna & Hak Akses (RBAC)')
@section('subheader', 'Pendaftaran akun Administrator Dinas, Petugas Teknis Lapangan, atau Warga Pelapor')

@section('content')
<div class="w-full space-y-5">
    <div>
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#101010] font-medium transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Daftar Pengguna</span>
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

        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Nama Lengkap Pengguna</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        placeholder="Nama lengkap sesuai identitas"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                        placeholder="nama@rovix.id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone_number" value="{{ old('phone_number') }}" required
                        placeholder="0812xxxxxxxx"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] font-mono-tech focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Role Pengguna</label>
                    <select name="role" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-[#101010] text-[13px] bg-white focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                        <option value="petugas" {{ old('role') === 'petugas' ? 'selected' : '' }}>Petugas Lapangan (Pelaksana SPK)</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin Dinas PU (Pengelola Utama)</option>
                        <option value="warga" {{ old('role') === 'warga' ? 'selected' : '' }}>Warga Pelapor (Akses Publik)</option>
                    </select>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Penugasan Wilayah Kecamatan</label>
                <select name="district_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-[#101010] text-[13px] bg-white focus:border-[#16A34A] outline-none">
                    <option value="">-- Lintas Wilayah / Tanpa Spesifikasi Kecamatan --</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" {{ (string) old('district_id') === (string) $d->id ? 'selected' : '' }}>
                            {{ $d->city_code }} - {{ $d->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Kata Sandi</label>
                    <input type="password" name="password" required
                        placeholder="Minimal 6 karakter"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#101010] mb-1.5">Konfirmasi Kata Sandi</label>
                    <input type="password" name="password_confirmation" required
                        placeholder="Ulangi kata sandi"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5">
                <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium text-center transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2 bg-[#16A34A] hover:bg-[#15803D] text-white font-medium rounded-full text-[12px] transition text-center">
                    Simpan Akun Pengguna
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
