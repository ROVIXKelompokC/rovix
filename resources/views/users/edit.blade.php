@extends('layouts.app')

@section('title', 'Edit Pengguna & RBAC - ROVIX')
@section('header', 'Edit Data Profil, Peran RBAC, & Wilayah Tugas')
@section('subheader', 'Perbarui identitas akun, pengaturan ulang peran hak akses, serta zona wilayah penugasan personel')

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
            <div role="alert" class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-[13px] space-y-1">
                <p class="font-medium">Periksa kembali isian formulir:</p>
                <ul class="list-disc list-inside space-y-0.5 text-[12px] text-red-800">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="name" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                        Nama Lengkap Pengguna <span class="text-red-600">*</span>
                    </label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="150"
                        placeholder="Nama lengkap sesuai identitas"
                        class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('name') ? 'border-red-400' : 'border-slate-200' }} bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                    @error('name')
                        <p class="text-[12px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                        Alamat Email <span class="text-red-600">*</span>
                    </label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="100"
                        placeholder="nama@rovix.id"
                        class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-red-400' : 'border-slate-200' }} bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                    @error('email')
                        <p class="text-[12px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="phone_number" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                        Nomor Telepon / WhatsApp <span class="text-red-600">*</span>
                    </label>
                    <input id="phone_number" type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" required maxlength="20"
                        placeholder="0812xxxxxxxx"
                        class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('phone_number') ? 'border-red-400' : 'border-slate-200' }} bg-white text-[#101010] text-[13px] font-mono-tech focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                    @error('phone_number')
                        <p class="text-[12px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                        Peran Hak Akses (RBAC) <span class="text-red-600">*</span>
                    </label>
                    <select id="role" name="role" required
                        class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('role') ? 'border-red-400' : 'border-slate-200' }} text-[#101010] text-[13px] bg-white focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none cursor-pointer transition">
                        <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin Dinas PU (Pengelola Utama)</option>
                        <option value="petugas" {{ old('role', $user->role) === 'petugas' ? 'selected' : '' }}>Petugas Lapangan (Pelaksana SPK)</option>
                        <option value="warga" {{ old('role', $user->role) === 'warga' ? 'selected' : '' }}>Warga Pelapor (Akses Publik)</option>
                    </select>
                    <p class="text-[12px] text-slate-500 mt-1.5">Perubahan peran langsung mengatur ulang hak akses akun di sistem.</p>
                    @error('role')
                        <p class="text-[12px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <label for="district_id" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                    Zona Wilayah Tugas (Kecamatan)
                </label>
                <select id="district_id" name="district_id"
                    class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('district_id') ? 'border-red-400' : 'border-slate-200' }} text-[#101010] text-[13px] bg-white focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none cursor-pointer transition">
                    <option value="">-- Lintas Wilayah / Tanpa Spesifikasi Kecamatan --</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" {{ (string) old('district_id', $user->district_id) === (string) $d->id ? 'selected' : '' }}>
                            {{ $d->city_code }} - {{ $d->name }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[12px] text-slate-500 mt-1.5">Pilih zona kecamatan untuk penugasan regu petugas lapangan, atau kosongkan untuk lintas wilayah.</p>
                @error('district_id')
                    <p class="text-[12px] text-red-600 font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="password" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                        Kata Sandi Baru (Opsional)
                    </label>
                    <input id="password" type="password" name="password"
                        placeholder="Kosongkan jika tidak mengubah kata sandi"
                        class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-red-400' : 'border-slate-200' }} bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                    @error('password')
                        <p class="text-[12px] text-red-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[13px] font-medium text-[#101010] mb-1.5">
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <input id="password_confirmation" type="password" name="password_confirmation"
                        placeholder="Ulangi kata sandi baru"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-[#101010] text-[13px] focus:border-[#16A34A] focus:ring-2 focus:ring-[#16A34A]/15 outline-none transition">
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-3 text-[13px]">
                <div>
                    <p class="font-medium text-[#101010]">Catatan Metadata Akun</p>
                    <p class="text-slate-600 text-[12px] mt-0.5">
                        ID Akun #{{ str_pad((string) $user->id, 3, '0', STR_PAD_LEFT) }} •
                        Terakhir diperbarui:
                        <span class="font-mono-tech font-medium text-[#101010]">
                            {{ $user->updated_at ? $user->updated_at->format('d M Y, H:i') : '-' }}
                        </span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[12px]">
                    <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-[#101010] font-medium">
                        Role: {{ ucfirst($user->role) }}
                    </span>
                    <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-600">
                        Wilayah: {{ $user->district->name ?? 'Lintas Wilayah' }}
                    </span>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5">
                <a href="{{ route('admin.users.index') }}"
                    class="px-4 py-2 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium text-center transition">
                    Batal
                </a>
                <button type="submit"
                    class="px-5 py-2 bg-[#16A34A] hover:bg-[#15803D] text-white font-medium rounded-full text-[12px] transition text-center cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
