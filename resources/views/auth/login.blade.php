@extends('layouts.app')

@section('title', 'Masuk — ROVIX Road Vigilance & Index')

@section('content')
<div class="min-h-screen rovix-sidebar-shell lg:p-3 flex">
    <div class="flex-1 bg-white lg:rounded-2xl overflow-hidden grid lg:grid-cols-12 text-slate-900 shadow-[0_0_24px_rgba(0,0,0,0.2)]">
        <!-- Kolom Kiri: Panel Ilustrasi Petugas Berhelm Kontraktor -->
        @include('auth.partials.illustration-panel')

    <!-- Kolom Kanan: Form Login Minimalis -->
    <div class="lg:col-span-6 flex flex-col justify-between px-6 py-8 sm:px-12">
        <div class="flex items-center justify-end gap-2.5">
            <x-rovix-logo class="w-8 h-8 shadow-xs" />
            <div class="leading-tight">
                <span class="font-semibold text-sm tracking-tight text-[#101010] block">ROVIX</span>
                <span class="text-[11px] text-slate-400 block">Road Vigilance</span>
            </div>
        </div>

        <div class="max-w-sm w-full mx-auto my-auto py-8">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold tracking-tight text-[#101010]">Selamat Datang!</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed">
                    Pantau laporan jalan rusak dan tindak lanjut perbaikan dengan <strong class="font-semibold text-[#101010]">ROVIX</strong>.
                </p>
            </div>

            @if($errors->any())
                <div class="mb-4 px-4 py-3 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            @if(session('success'))
                <div class="mb-4 px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif

            <form id="loginForm" action="{{ route('login.submit') }}" method="POST" class="space-y-4" novalidate>
                @csrf
                <div>
                    <label for="loginEmail" class="block text-xs font-medium text-slate-700 mb-1.5 ml-1">Alamat Email</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                            </svg>
                        </span>
                        <input id="loginEmail" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                            class="w-full pl-11 pr-5 py-3 rounded-full border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 outline-none transition"
                            placeholder="Masukkan email Anda">
                    </div>
                    <p id="loginEmailHint" class="hidden text-[11px] text-red-600 mt-1 ml-2"></p>
                </div>

                <div>
                    <label for="loginPassword" class="block text-xs font-medium text-slate-700 mb-1.5 ml-1">Kata Sandi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input id="loginPassword" type="password" name="password" required autocomplete="current-password"
                            class="w-full pl-11 pr-12 py-3 rounded-full border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 outline-none transition"
                            placeholder="Masukkan kata sandi">
                        <button type="button" onclick="togglePasswordVisibility('loginPassword', this)"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <p id="loginPasswordHint" class="hidden text-[11px] text-red-600 mt-1 ml-2"></p>
                </div>

                <div class="flex items-center justify-between px-1 text-xs text-slate-600">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                        <span>Ingat saya</span>
                    </label>
                    <span class="font-mono-tech text-[11px] text-slate-400">Dinas PU</span>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-3.5 px-6 rounded-full bg-[#0F172A] hover:bg-[#1E293B] text-white text-sm font-semibold transition shadow-sm">
                        Masuk
                    </button>
                </div>
            </form>
        </div>

        <p class="text-center text-xs text-slate-500">
            Belum punya akun warga?
            <a href="{{ route('register') }}" class="font-semibold text-[#0F172A] hover:text-[#16A34A] hover:underline transition">Daftar sekarang</a>
        </p>
    </div>
    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.classList.toggle('text-slate-900', isHidden);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('loginForm');
        const email = document.getElementById('loginEmail');
        const emailHint = document.getElementById('loginEmailHint');
        const password = document.getElementById('loginPassword');
        const passwordHint = document.getElementById('loginPasswordHint');

        function validateField(el, hint, msg) {
            el.classList.remove('border-slate-300', 'border-red-400');
            if (msg) {
                el.classList.add('border-red-400');
                hint.textContent = msg;
                hint.classList.remove('hidden');
                return false;
            }
            el.classList.add('border-slate-300');
            hint.classList.add('hidden');
            return true;
        }

        const checkEmail = () => validateField(
            email,
            emailHint,
            /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim()) ? '' : 'Format email harus lengkap dengan domain (contoh: nama@email.com).'
        );

        const checkPassword = () => validateField(
            password,
            passwordHint,
            password.value.length > 0 ? '' : 'Kata sandi wajib diisi.'
        );

        email?.addEventListener('blur', checkEmail);
        password?.addEventListener('input', checkPassword);

        form?.addEventListener('submit', function (e) {
            if (!checkEmail() || !checkPassword()) {
                e.preventDefault();
            }
        });
    });
</script>
@endsection
