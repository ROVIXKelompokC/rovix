@extends('layouts.app')

@section('title', 'Buat Akun Warga — ROVIX')

@section('content')
<div class="min-h-screen rovix-sidebar-shell lg:p-3 flex">
    <div class="flex-1 bg-white lg:rounded-2xl overflow-hidden grid lg:grid-cols-12 text-slate-900 shadow-[0_0_24px_rgba(0,0,0,0.2)]">
        <!-- Kolom Kiri: Panel Ilustrasi Petugas Berhelm Kontraktor -->
        @include('auth.partials.illustration-panel')

    <!-- Kolom Kanan: Form Buat Akun Warga -->
    <div class="lg:col-span-6 flex flex-col justify-between px-6 py-8 sm:px-12">
        <div class="flex items-center justify-end gap-2.5">
            <x-rovix-logo class="w-8 h-8 shadow-xs" />
            <div class="leading-tight">
                <span class="font-semibold text-sm tracking-tight text-[#101010] block">ROVIX</span>
                <span class="text-[11px] text-slate-400 block">Road Vigilance</span>
            </div>
        </div>

        <div class="max-w-sm w-full mx-auto my-auto py-4">
            <div class="text-center mb-6">
                <h1 class="text-3xl font-bold tracking-tight text-[#101010]">Buat Akun</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed">
                    Daftar sebagai warga pelapor untuk mengirim aduan kerusakan jalan di <strong class="font-semibold text-[#101010]">ROVIX</strong>.
                </p>
            </div>

            @if($errors->any())
                <div class="mb-4 px-4 py-3 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <form id="registerForm" action="{{ route('register.submit') }}" method="POST" class="space-y-3.5" novalidate>
                @csrf
                <div>
                    <label for="regName" class="block text-xs font-medium text-slate-700 mb-1.5 ml-1">Nama Lengkap</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <input id="regName" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                            class="w-full pl-11 pr-5 py-2.5 rounded-full border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 outline-none transition"
                            placeholder="Masukkan nama lengkap">
                    </div>
                    <p id="regNameHint" class="hidden text-[11px] text-red-600 mt-1 ml-2"></p>
                </div>

                <div>
                    <label for="regEmail" class="block text-xs font-medium text-slate-700 mb-1.5 ml-1">Alamat Email</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                            </svg>
                        </span>
                        <input id="regEmail" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                            class="w-full pl-11 pr-5 py-2.5 rounded-full border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 outline-none transition"
                            placeholder="nama@email.com">
                    </div>
                    <p id="regEmailHint" class="hidden text-[11px] text-red-600 mt-1 ml-2"></p>
                </div>

                <div>
                    <label for="regPhone" class="block text-xs font-medium text-slate-700 mb-1.5 ml-1">No. Telepon / WhatsApp</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                        </span>
                        <input id="regPhone" type="tel" inputmode="numeric" name="phone_number" value="{{ old('phone_number') }}" required autocomplete="tel"
                            class="w-full pl-11 pr-5 py-2.5 rounded-full border border-slate-300 bg-white text-sm font-mono-tech text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 outline-none transition"
                            placeholder="0812xxxxxxxx">
                    </div>
                    <p id="regPhoneHint" class="hidden text-[11px] text-red-600 mt-1 ml-2"></p>
                </div>

                <div>
                    <label for="regPassword" class="block text-xs font-medium text-slate-700 mb-1.5 ml-1">Kata Sandi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input id="regPassword" type="password" name="password" required autocomplete="new-password"
                            class="w-full pl-11 pr-12 py-2.5 rounded-full border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 outline-none transition"
                            placeholder="Minimal 6 karakter">
                        <button type="button" onclick="toggleRegPassword('regPassword', this)"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <p id="regPasswordHint" class="hidden text-[11px] text-red-600 mt-1 ml-2"></p>
                </div>

                <div>
                    <label for="regPasswordConfirm" class="block text-xs font-medium text-slate-700 mb-1.5 ml-1">Konfirmasi Kata Sandi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input id="regPasswordConfirm" type="password" name="password_confirmation" required autocomplete="new-password"
                            class="w-full pl-11 pr-12 py-2.5 rounded-full border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 outline-none transition"
                            placeholder="Ulangi kata sandi">
                        <button type="button" onclick="toggleRegPassword('regPasswordConfirm', this)"
                            aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <p id="regConfirmHint" class="hidden text-[11px] text-red-600 mt-1 ml-2"></p>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-3.5 px-6 rounded-full bg-[#0F172A] hover:bg-[#1E293B] text-white text-sm font-semibold transition shadow-sm">
                        Daftarkan Akun
                    </button>
                </div>
            </form>
        </div>

        <p class="text-center text-xs text-slate-500 pt-2">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-[#0F172A] hover:text-[#16A34A] hover:underline transition">Masuk sekarang</a>
        </p>
    </div>
    </div>
</div>

<script>
    function toggleRegPassword(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.classList.toggle('text-slate-900', isHidden);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('registerForm');
        const fields = {
            name: { el: document.getElementById('regName'), hint: document.getElementById('regNameHint') },
            email: { el: document.getElementById('regEmail'), hint: document.getElementById('regEmailHint') },
            phone: { el: document.getElementById('regPhone'), hint: document.getElementById('regPhoneHint') },
            password: { el: document.getElementById('regPassword'), hint: document.getElementById('regPasswordHint') },
            confirm: { el: document.getElementById('regPasswordConfirm'), hint: document.getElementById('regConfirmHint') },
        };

        function setFieldState(field, errorMsg) {
            if (!field.el || !field.hint) return true;
            field.el.classList.remove('border-slate-300', 'border-red-400', 'border-emerald-500', 'focus:border-slate-900', 'focus:ring-slate-900');

            if (errorMsg) {
                field.el.classList.add('border-red-400');
                field.hint.textContent = errorMsg;
                field.hint.classList.remove('hidden');
                return false;
            }

            field.el.classList.add(field.el.value.trim() ? 'border-emerald-500' : 'border-slate-300', 'focus:border-slate-900', 'focus:ring-slate-900');
            field.hint.textContent = '';
            field.hint.classList.add('hidden');
            return true;
        }

        const validators = {
            name: () => {
                const v = fields.name.el.value.trim();
                return setFieldState(fields.name, v.length < 2 ? 'Nama lengkap minimal 2 karakter.' : '');
            },
            email: () => {
                const v = fields.email.el.value.trim();
                const ok = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);
                return setFieldState(fields.email, ok ? '' : 'Format email harus lengkap dengan domain (contoh: nama@email.com).');
            },
            phone: () => {
                const raw = fields.phone.el.value.trim();
                const ok = /^(\+62|62|0)[0-9]{8,14}$/.test(raw);
                return setFieldState(fields.phone, ok ? '' : 'Gunakan 10–15 digit angka yang diawali 08 atau 62 (tanpa huruf/spasi).');
            },
            password: () => {
                const v = fields.password.el.value;
                return setFieldState(fields.password, v.length < 6 ? `Kata sandi minimal 6 karakter (saat ini ${v.length}/6).` : '');
            },
            confirm: () => {
                const v = fields.confirm.el.value;
                const p = fields.password.el.value;
                return setFieldState(fields.confirm, (!v || v !== p) ? 'Konfirmasi kata sandi belum cocok.' : '');
            },
        };

        // Izinkan hanya angka dan tanda + di awal untuk kolom telepon
        fields.phone.el?.addEventListener('input', function () {
            this.value = this.value.replace(/(?!^\+)[^0-9]/g, '');
            validators.phone();
        });

        fields.name.el?.addEventListener('blur', validators.name);
        fields.email.el?.addEventListener('input', () => { if (fields.email.el.value.trim()) validators.email(); });
        fields.email.el?.addEventListener('blur', validators.email);
        fields.phone.el?.addEventListener('blur', validators.phone);
        fields.password.el?.addEventListener('input', () => {
            validators.password();
            if (fields.confirm.el.value) validators.confirm();
        });
        fields.confirm.el?.addEventListener('input', validators.confirm);

        form?.addEventListener('submit', function (e) {
            const results = ['name', 'email', 'phone', 'password', 'confirm'].map((k) => validators[k]());
            const firstInvalidIdx = results.indexOf(false);
            if (firstInvalidIdx !== -1) {
                e.preventDefault();
                const keys = ['name', 'email', 'phone', 'password', 'confirm'];
                fields[keys[firstInvalidIdx]].el.focus();
            }
        });
    });
</script>
@endsection
