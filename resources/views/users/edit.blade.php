@extends('layouts.app')

@section('title', 'Edit Pengguna & RBAC - ROVIX')
@section('header', 'Edit Data Profil, Peran RBAC, & Wilayah Tugas')
@section('subheader', 'Perbarui identitas akun, pengaturan ulang peran hak akses, serta zona wilayah penugasan personel')

@section('content')
<div class="w-full bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-5 sm:p-6">
    @if($errors->any())
        <div role="alert" class="mb-6 p-4 rounded bg-[#C76B45]/15 border-l-2 border-[#C76B45] text-[#263B36] text-xs space-y-1">
            <p class="font-bold">Periksa kembali isian formulir:</p>
            @foreach($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="block text-xs font-semibold text-[#263B36] mb-1.5">
                    Nama Lengkap Pengguna <span class="text-[#C76B45]">*</span>
                </label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="150"
                    placeholder="Nama lengkap sesuai identitas"
                    class="w-full px-3.5 py-2.5 rounded border {{ $errors->has('name') ? 'border-[#C76B45]' : 'border-[#263B36]/25' }} bg-white text-[#353A37] text-sm focus:border-[#C76B45] focus:ring-2 focus:ring-[#C76B45]/25 outline-none">
                @error('name')
                    <p class="text-[11px] text-[#C76B45] font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-[#263B36] mb-1.5">
                    Alamat Email <span class="text-[#C76B45]">*</span>
                </label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="100"
                    placeholder="nama@rovix.id"
                    class="w-full px-3.5 py-2.5 rounded border {{ $errors->has('email') ? 'border-[#C76B45]' : 'border-[#263B36]/25' }} bg-white text-[#353A37] text-sm focus:border-[#C76B45] focus:ring-2 focus:ring-[#C76B45]/25 outline-none">
                @error('email')
                    <p class="text-[11px] text-[#C76B45] font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="phone_number" class="block text-xs font-semibold text-[#263B36] mb-1.5">
                    Nomor Telepon / WhatsApp <span class="text-[#C76B45]">*</span>
                </label>
                <input id="phone_number" type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" required maxlength="20"
                    placeholder="0812xxxxxxxx"
                    class="w-full px-3.5 py-2.5 rounded border {{ $errors->has('phone_number') ? 'border-[#C76B45]' : 'border-[#263B36]/25' }} bg-white text-[#353A37] text-sm font-mono-tech focus:border-[#C76B45] focus:ring-2 focus:ring-[#C76B45]/25 outline-none">
                @error('phone_number')
                    <p class="text-[11px] text-[#C76B45] font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="role" class="block text-xs font-semibold text-[#263B36] mb-1.5">
                    Peran Hak Akses (RBAC) <span class="text-[#C76B45]">*</span>
                </label>
                <select id="role" name="role" required
                    class="w-full px-3.5 py-2.5 rounded border {{ $errors->has('role') ? 'border-[#C76B45]' : 'border-[#263B36]/25' }} text-[#353A37] text-sm bg-white focus:border-[#C76B45] focus:ring-2 focus:ring-[#C76B45]/25 outline-none cursor-pointer">
                    <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin Dinas PU (Pengelola Utama)</option>
                    <option value="petugas" {{ old('role', $user->role) === 'petugas' ? 'selected' : '' }}>Petugas Lapangan (Pelaksana SPK)</option>
                    <option value="warga" {{ old('role', $user->role) === 'warga' ? 'selected' : '' }}>Warga Pelapor (Akses Publik)</option>
                </select>
                <p class="text-[11px] text-[#353A37]/70 mt-1">Perubahan peran langsung mengatur ulang hak akses akun di sistem.</p>
                @error('role')
                    <p class="text-[11px] text-[#C76B45] font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="p-4 rounded bg-[#E9E5DA] border border-[#263B36]/15">
            <label for="district_id" class="block text-xs font-semibold text-[#263B36] mb-1.5">
                Zona Wilayah Tugas (Kecamatan)
            </label>
            <select id="district_id" name="district_id"
                class="w-full px-3.5 py-2.5 rounded border {{ $errors->has('district_id') ? 'border-[#C76B45]' : 'border-[#263B36]/25' }} text-[#353A37] text-sm bg-white focus:border-[#C76B45] focus:ring-2 focus:ring-[#C76B45]/25 outline-none cursor-pointer">
                <option value="">-- Lintas Wilayah / Tanpa Spesifikasi Kecamatan --</option>
                @foreach($districts as $d)
                    <option value="{{ $d->id }}" {{ (string) old('district_id', $user->district_id) === (string) $d->id ? 'selected' : '' }}>
                        {{ $d->city_code }} - {{ $d->name }}
                    </option>
                @endforeach
            </select>
            <p class="text-[11px] text-[#353A37]/75 mt-1.5">Pilih zona kecamatan untuk penugasan regu petugas lapangan, atau kosongkan untuk lintas wilayah.</p>
            @error('district_id')
                <p class="text-[11px] text-[#C76B45] font-medium mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="password" class="block text-xs font-semibold text-[#263B36] mb-1.5">
                    Kata Sandi Baru (Opsional)
                </label>
                <input id="password" type="password" name="password"
                    placeholder="Kosongkan jika tidak mengubah kata sandi"
                    class="w-full px-3.5 py-2.5 rounded border {{ $errors->has('password') ? 'border-[#C76B45]' : 'border-[#263B36]/25' }} bg-white text-[#353A37] text-sm focus:border-[#C76B45] focus:ring-2 focus:ring-[#C76B45]/25 outline-none">
                @error('password')
                    <p class="text-[11px] text-[#C76B45] font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-[#263B36] mb-1.5">
                    Konfirmasi Kata Sandi Baru
                </label>
                <input id="password_confirmation" type="password" name="password_confirmation"
                    placeholder="Ulangi kata sandi baru"
                    class="w-full px-3.5 py-2.5 rounded border border-[#263B36]/25 bg-white text-[#353A37] text-sm focus:border-[#C76B45] focus:ring-2 focus:ring-[#C76B45]/25 outline-none">
            </div>
        </div>

        <div class="p-4 rounded bg-[#E9E5DA] border border-[#263B36]/15 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div>
                <p class="font-bold font-mono-tech text-[11px] uppercase text-[#263B36]">Catatan Metadata Akun</p>
                <p class="text-[#353A37]/80 mt-0.5">
                    ID Akun #{{ str_pad((string) $user->id, 3, '0', STR_PAD_LEFT) }} &bull;
                    Terakhir diperbarui:
                    <span class="font-mono-tech font-medium text-[#263B36]">
                        {{ $user->updated_at ? $user->updated_at->format('d M Y, H:i') : '-' }}
                    </span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 font-mono-tech text-[11px]">
                <span class="px-2.5 py-1 rounded bg-white border border-[#263B36]/15 text-[#263B36] uppercase">
                    Role: {{ $user->role }}
                </span>
                <span class="px-2.5 py-1 rounded bg-white border border-[#263B36]/15 text-[#353A37]">
                    Wilayah: {{ $user->district->name ?? 'Lintas Wilayah' }}
                </span>
            </div>
        </div>

        <div class="pt-4 border-t border-[#263B36]/10 flex flex-wrap items-center justify-end gap-2.5">
            <a href="{{ route('admin.users.index') }}"
                class="px-4 py-2.5 bg-[#E9E5DA] hover:bg-[#A7B5A0]/40 text-[#263B36] border border-[#263B36]/15 rounded text-xs font-semibold text-center flex-1 sm:flex-none transition focus:outline-none focus:ring-2 focus:ring-[#263B36]/30">
                Batal
            </a>
            <button type="submit"
                class="px-5 py-2.5 bg-[#C76B45] hover:bg-[#b25c39] text-white font-semibold rounded text-xs transition text-center flex-1 sm:flex-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#C76B45]/40">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
