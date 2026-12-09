<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ROVIX — Road Vigilance & Index')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: '#0F172A',
                        navy: '#1E3A8A',
                        'navy-dark': '#172554',
                        amber: {
                            safety: '#F59E0B',
                        },
                        ivory: '#F8FAFC',
                        surface: '#EFF6FF',
                        terracotta: '#1E3A8A',
                        sage: '#93C5FD',
                        charcoal: '#0F172A',
                    },
                    fontFamily: {
                        sans: ['"Inter"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Consolas', 'monospace'],
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            font-size: 13px;
            line-height: 20px;
            background-color: #FFFFFF;
            color: #101010;
            letter-spacing: -0.01em;
            font-feature-settings: "cv02", "cv03", "cv04", "cv09", "ss03";
            -webkit-font-smoothing: antialiased;
        }
        /* Konsisten & Ringan: Custom Scrollbar + Smooth Scroll */
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(100, 116, 139, 0.42) transparent;
        }
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background-color: rgba(100, 116, 139, 0.38);
            border-radius: 9999px;
            border: 2px solid transparent;
            background-clip: content-box;
        }
        ::-webkit-scrollbar-thumb:hover {
            background-color: rgba(30, 58, 138, 0.58);
        }
        ::-webkit-scrollbar-corner {
            background: transparent;
        }
        #sidebarDrawer,
        #sidebarDrawer * {
            scrollbar-color: rgba(148, 163, 184, 0.3) transparent;
        }
        #sidebarDrawer ::-webkit-scrollbar-thumb {
            background-color: rgba(148, 163, 184, 0.28);
        }
        #sidebarDrawer ::-webkit-scrollbar-thumb:hover {
            background-color: rgba(245, 158, 11, 0.55);
        }
        .rovix-main-scroll {
            scrollbar-gutter: stable;
            overscroll-behavior-y: contain;
            -webkit-overflow-scrolling: touch;
        }
        #sidebarDrawer nav,
        .rovix-select-menu {
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }
        .font-mono-tech {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.005em;
        }
        .rovix-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 20px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03), 0 6px 16px rgba(15, 23, 42, 0.02);
            transition: transform 0.35s cubic-bezier(0.2, 0.8, 0, 1), box-shadow 0.35s cubic-bezier(0.2, 0.8, 0, 1), border-color 0.25s ease;
        }
        .rovix-card-hover:hover {
            transform: translateY(-1px);
            border-color: #CBD5E1;
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.07);
        }
        .rovix-sidebar-shell {
            background-color: #0F172A;
            background-image: linear-gradient(180deg, #0F172A 0%, #172554 100%);
        }
        .rovix-sidebar-transition {
            transition: width 0.32s cubic-bezier(0.2, 0.8, 0, 1), transform 0.25s cubic-bezier(0.2, 0.8, 0, 1);
        }
        .rovix-nav-item {
            position: relative;
            transition: background-color 0.2s cubic-bezier(0.2, 0.8, 0, 1), color 0.2s ease, transform 0.15s ease;
        }
        .rovix-nav-item-active {
            background-color: #1E3A8A;
            color: #FFFFFF;
            font-weight: 600;
        }
        .rovix-nav-item-active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 6px;
            bottom: 6px;
            width: 3px;
            border-radius: 0 9999px 9999px 0;
            background-color: #F59E0B;
        }
        .rovix-nav-item-inactive {
            color: #CBD5E1;
            font-weight: 450;
        }
        .rovix-nav-item-inactive:hover {
            background-color: #1E293B;
            color: #FFFFFF;
        }
        .rovix-nav-item:active {
            transform: scale(0.98);
        }

        .rovix-dialog-overlay {
            background-color: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            z-index: 1250;
        }

        @keyframes rovixFadeSlideIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: none; }
        }
        @keyframes rovixPopIn {
            from { opacity: 0; transform: translateY(-4px) scale(0.98); }
            to { opacity: 1; transform: none; }
        }
        @keyframes rovixModalIn {
            from { opacity: 0; transform: translateY(8px) scale(0.98); }
            to { opacity: 1; transform: none; }
        }
        @keyframes rovixModalBounce {
            0% { opacity: 0; transform: scale(0.8) translateY(16px); }
            55% { opacity: 1; transform: scale(1.045) translateY(-3px); }
            78% { transform: scale(0.985) translateY(1px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes rovixVecPop {
            0% { opacity: 0; transform: scale(0.5); }
            65% { opacity: 1; transform: scale(1.12); }
            100% { opacity: 1; transform: scale(1); }
        }
        @keyframes rovixVecShake {
            0% { opacity: 0; transform: scale(0.55); }
            45% { opacity: 1; transform: scale(1.08); }
            65% { transform: translateX(-3px); }
            82% { transform: translateX(3px); }
            100% { opacity: 1; transform: translateX(0) scale(1); }
        }
        @keyframes rovixVecDraw {
            from { stroke-dashoffset: 100; }
            to { stroke-dashoffset: 0; }
        }
        @keyframes rovixInfinityFlow {
            from { stroke-dashoffset: 0; }
            to { stroke-dashoffset: -100; }
        }
        .rovix-infinity-flow {
            stroke-dashoffset: 0;
        }
        .rovix-dialog-bounce,
        .fixed[class*="backdrop-blur"]:not(.hidden) > div {
            animation: 0.42s cubic-bezier(0.22, 1, 0.36, 1) rovixModalBounce both;
        }
        .rovix-vec-badge {
            animation: 0.36s cubic-bezier(0.34, 1.56, 0.64, 1) rovixVecPop both;
        }
        .rovix-vec-badge-error {
            animation: 0.46s cubic-bezier(0.34, 1.56, 0.64, 1) rovixVecShake both;
        }
        .rovix-vec-circle {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: 0.4s ease-out rovixVecDraw forwards;
        }
        .rovix-vec-check {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: 0.28s ease-out 0.24s rovixVecDraw forwards;
        }
        .rovix-vec-cross-1 {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: 0.22s ease-out 0.2s rovixVecDraw forwards;
        }
        .rovix-vec-cross-2 {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: 0.22s ease-out 0.32s rovixVecDraw forwards;
        }

        @media (prefers-reduced-motion: no-preference) {
            html,
            .rovix-main-scroll,
            .rovix-select-menu,
            [class*="overflow-y-auto"] {
                scroll-behavior: smooth;
            }
            .rovix-infinity-flow {
                animation: rovixInfinityFlow 1.8s linear infinite;
            }
            .rovix-panel-enter {
                animation: 0.2s cubic-bezier(0.2, 0.8, 0, 1) rovixFadeSlideIn;
            }
            .rovix-select-menu:not(.hidden),
            .row-action-menu:not(.hidden) {
                animation: 0.15s cubic-bezier(0.2, 0.8, 0, 1) rovixPopIn;
            }
            .fixed[class*="backdrop-blur"]:not(.hidden) > div,
            #rovixDialogModal:not(.hidden) > #rovixDialogCard.rovix-dialog-bounce {
                animation: 0.42s cubic-bezier(0.22, 1, 0.36, 1) rovixModalBounce both;
            }
        }
        @media (min-width: 1024px) {
            html.rovix-sidebar-is-collapsed #sidebarDrawer {
                width: 68px !important;
            }
            html.rovix-sidebar-is-collapsed .sidebar-label,
            html.rovix-sidebar-is-collapsed .sidebar-brand-block,
            html.rovix-sidebar-is-collapsed .sidebar-user-meta {
                display: none;
            }
            html.rovix-sidebar-is-collapsed .sidebar-header-row,
            html.rovix-sidebar-is-collapsed .sidebar-user-row {
                justify-content: center;
            }
            html.rovix-sidebar-is-collapsed .sidebar-nav-link {
                justify-content: center;
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }
        }
    </style>
    <script>
        try {
            if (localStorage.getItem('rovix_sidebar_collapsed') === '1') {
                document.documentElement.classList.add('rovix-sidebar-is-collapsed');
            }
        } catch (_) {}
    </script>
</head>
<body class="@auth bg-[#0F172A] min-h-screen lg:h-screen lg:overflow-hidden @else bg-white min-h-screen @endauth text-slate-900 flex flex-col selection:bg-[#1E3A8A] selection:text-white">

    @auth
    <!-- Top Bar Khusus Layar Mobile / Tablet (< lg) -->
    <div class="lg:hidden sticky top-0 z-40 bg-[#0F172A] border-b border-white/10 text-white px-4 py-2.5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <button type="button" id="mobileMenuBtn" aria-label="Buka Navigasi"
                class="p-2 -ml-1 rounded-xl text-slate-200 hover:bg-white/10 transition focus:outline-none">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            <div class="flex items-center gap-2">
                <x-rovix-logo variant="dark" class="w-8 h-8" />
                <span class="font-bold text-sm tracking-tight text-white">ROVIX</span>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @if(auth()->user()->role === 'admin')
                <span class="px-2.5 py-0.5 text-[10px] font-mono-tech font-semibold uppercase rounded-full bg-[#1E3A8A] text-white border border-[#93C5FD]/30">ADMIN</span>
            @elseif(auth()->user()->role === 'petugas')
                <span class="px-2.5 py-0.5 text-[10px] font-mono-tech font-semibold uppercase rounded-full bg-white/15 text-slate-100">PETUGAS</span>
            @else
                <span class="px-2.5 py-0.5 text-[10px] font-mono-tech font-semibold uppercase rounded-full bg-[#1E3A8A]/70 text-[#FDE68A] border border-[#F59E0B]/40">WARGA</span>
            @endif
        </div>
    </div>

    <!-- Backdrop Overlay Drawer Mobile -->
    <div id="mobileMenuBackdrop" class="fixed inset-0 bg-black/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <!-- App Frame: Sheet-on-Shell (Dark Navy Shell + Clean Rounded Inset Main Canvas) -->
    <div class="flex flex-1 min-h-0 relative lg:overflow-hidden bg-[#0F172A]">
        <!-- Sidebar Navigasi Utama (228px / 68px saat collapsed) -->
        <aside id="sidebarDrawer"
            class="rovix-sidebar-shell fixed inset-y-0 left-0 z-50 w-60 lg:w-[228px] lg:h-full text-[#CBD5E1] flex flex-col shrink-0 transform -translate-x-full lg:translate-x-0 lg:static overflow-y-auto lg:overflow-hidden">

            <!-- Brand & Tombol Collapse Ctrl+B -->
            <div class="sidebar-header-row px-3.5 pt-4 pb-3 flex items-center justify-between gap-2">
                <div class="sidebar-brand-block flex items-center gap-2.5 min-w-0">
                    <x-rovix-logo variant="dark" class="w-9 h-9" />
                    <div class="min-w-0">
                        <h1 class="font-bold text-sm tracking-[-0.01em] leading-none text-[#FFFFFF] truncate">ROVIX</h1>
                        <p class="text-[11px] font-normal text-[#94A3B8] mt-0.5 truncate">Road Vigilance</p>
                    </div>
                </div>

                <button type="button" id="toggleSidebarCollapseBtn" title="Ciutkan / Lebarkan Sidebar (Ctrl+B)" aria-label="Toggle Sidebar"
                    class="hidden lg:inline-flex p-1.5 rounded-lg text-[#94A3B8] hover:text-white hover:bg-[#1E293B] transition shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <rect x="3" y="3" width="18" height="18" rx="3"/><line x1="9" y1="3" x2="9" y2="21"/>
                    </svg>
                </button>

                <button type="button" id="closeMobileMenuBtn" aria-label="Tutup Navigasi"
                    class="lg:hidden p-1.5 rounded-lg text-[#CBD5E1] hover:text-white hover:bg-[#1E293B]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <!-- Daftar Navigasi Utama -->
            <nav class="flex-1 min-h-0 px-2.5 py-2 space-y-0.5 text-[13px] leading-5 tracking-[-0.01em] overflow-y-auto">
                @if(auth()->user()->role === 'admin')
                    <div class="sidebar-label text-[11px] font-medium text-[#94A3B8] px-2.5 pt-2 pb-1">Menu utama</div>
                    <a href="{{ route('admin.dashboard') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                        <span class="sidebar-label truncate">Dashboard</span>
                    </a>
                    <a href="{{ route('admin.verification.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('admin.verifications.*', 'admin.verification.*') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/></svg>
                        <span class="sidebar-label truncate">Verifikasi Laporan</span>
                    </a>
                    <a href="{{ route('admin.work-orders.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('admin.work-orders.*') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span class="sidebar-label truncate">Disposisi SPK</span>
                    </a>
                    <a href="{{ route('admin.ratings.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('admin.ratings.*') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <span class="sidebar-label truncate">Rating &amp; Ulasan</span>
                    </a>

                    <div class="sidebar-label text-[11px] font-medium text-[#94A3B8] px-2.5 pt-4 pb-1">Master data</div>
                    <a href="{{ route('admin.categories.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('admin.categories.*') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                        <span class="sidebar-label truncate">Kategori Kerusakan</span>
                    </a>
                    <a href="{{ route('admin.districts.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('admin.districts.*') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span class="sidebar-label truncate">Wilayah Kecamatan</span>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('admin.users.*') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span class="sidebar-label truncate">Pengguna</span>
                    </a>
                @elseif(auth()->user()->role === 'petugas')
                    <div class="sidebar-label text-[11px] font-medium text-[#94A3B8] px-2.5 pt-2 pb-1">Tugas lapangan</div>
                    <a href="{{ route('petugas.dashboard') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('petugas.dashboard') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span class="sidebar-label truncate">Tugas Aktif</span>
                    </a>
                    <a href="{{ route('petugas.work-orders.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('petugas.work-orders.*') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        <span class="sidebar-label truncate">Update Progres</span>
                    </a>
                    <a href="{{ route('petugas.history') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('petugas.history') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span class="sidebar-label truncate">Riwayat Selesai</span>
                    </a>
                @else
                    <div class="sidebar-label text-[11px] font-medium text-[#94A3B8] px-2.5 pt-2 pb-1">Portal warga</div>
                    <a href="{{ route('warga.dashboard') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('warga.dashboard') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        <span class="sidebar-label truncate">Beranda</span>
                    </a>
                    <a href="{{ route('warga.reports.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('warga.reports.index', 'warga.reports.show', 'warga.reports.edit') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span class="sidebar-label truncate">Laporan Saya</span>
                    </a>
                    <a href="{{ route('warga.reports.create') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('warga.reports.create') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span class="sidebar-label truncate">Buat Laporan</span>
                    </a>
                    <a href="{{ route('warga.ratings.index') }}" class="sidebar-nav-link rovix-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-xl {{ request()->routeIs('warga.ratings.*', 'ratings.*') ? 'rovix-nav-item-active' : 'rovix-nav-item-inactive' }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <span class="sidebar-label truncate">Rating &amp; Ulasan</span>
                    </a>
                @endif
            </nav>

            <!-- Profil Pengguna & Logout Bawah -->
            @php
                $sidebarRoleLabel = match(auth()->user()->role) {
                    'admin' => 'Admin',
                    'petugas' => 'Petugas',
                    default => 'Warga',
                };
            @endphp
            <div class="p-3 border-t border-white/[0.1] space-y-2">
                <div class="sidebar-user-row flex items-center gap-2.5 px-1">
                    <div class="w-8 h-8 rounded-full bg-[#1E3A8A] border border-[#F59E0B] flex items-center justify-center font-mono-tech font-semibold text-xs text-white shrink-0">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                    <div class="sidebar-user-meta overflow-hidden">
                        <p class="text-[12px] font-medium truncate text-white">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-[#94A3B8] truncate">{{ $sidebarRoleLabel }} &bull; {{ auth()->user()->email }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="sidebar-nav-link w-full py-2 px-2.5 text-[#CBD5E1] hover:bg-red-500/15 hover:text-red-200 rounded-xl text-[12px] font-medium transition flex items-center gap-2.5">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span class="sidebar-label">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Inset Clean Workspace (Soft Cool Slate #F8FAFC) -->
        <div class="rovix-main-scroll flex-1 flex flex-col min-w-0 min-h-0 bg-[#F8FAFC] lg:my-1.5 lg:mr-1.5 lg:rounded-2xl overflow-y-auto shadow-[0_0_24px_rgba(0,0,0,0.2)]">
            <header class="bg-white border-b border-[#E2E8F0] px-4 sm:px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shrink-0 lg:sticky lg:top-0 z-20">
                <div>
                    <h2 class="text-[18px] sm:text-[20px] font-semibold text-[#0F172A] tracking-[-0.02em] leading-7">@yield('header', 'Dashboard ROVIX')</h2>
                    <p class="text-[13px] leading-5 font-normal text-slate-500">@yield('subheader', 'Sistem Informasi Pelaporan & Perbaikan Jalan')</p>
                </div>
                @if(auth()->user()->role === 'petugas' && auth()->user()->district)
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-[#EFF6FF] text-[#1E3A8A] border border-[#BFDBFE] rounded-full text-[12px] font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>
                        Wilayah Tugas: {{ auth()->user()->district->name }}
                    </span>
                </div>
                @endif
            </header>

            <main class="flex-1 px-4 py-4 sm:px-5 sm:py-5 pb-24 lg:pb-8">
                <div class="w-full">
                    @if(session('success'))
                        <div class="mb-4 px-4 py-3 rounded-2xl bg-[#EFF6FF] border border-[#BFDBFE] text-[#1E3A8A] text-[13px] font-medium flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-[#1E3A8A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="mb-4 px-4 py-3 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-[13px] font-medium flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-red-600 shrink-0"></span>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Bottom Navigation Bar Khusus Mobile (< lg) -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-[#0F172A] text-[#CBD5E1] border-t border-white/10 pb-[env(safe-area-inset-bottom)] {{ auth()->user()->role === 'petugas' ? 'grid grid-cols-3' : 'grid grid-cols-4' }} text-[11px]">
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('admin.dashboard') }}" class="py-2.5 px-1.5 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('admin.dashboard') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.verification.index') }}" class="py-2.5 px-1.5 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('admin.verifications.*', 'admin.verification.*') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/></svg>
                <span>Verifikasi</span>
            </a>
            <a href="{{ route('admin.work-orders.index') }}" class="py-2.5 px-1.5 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('admin.work-orders.*') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span>SPK</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="py-2.5 px-1.5 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('admin.users.*') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                <span>Pengguna</span>
            </a>
        @elseif(auth()->user()->role === 'petugas')
            <a href="{{ route('petugas.dashboard') }}" class="py-2.5 px-2 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('petugas.dashboard') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
                <span>Tugas</span>
            </a>
            <a href="{{ route('petugas.work-orders.index') }}" class="py-2.5 px-2 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('petugas.work-orders.*') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                <span>Progres</span>
            </a>
            <a href="{{ route('petugas.history') }}" class="py-2.5 px-2 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('petugas.history') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Riwayat</span>
            </a>
        @else
            <a href="{{ route('warga.dashboard') }}" class="py-2.5 px-1.5 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('warga.dashboard') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                <span>Beranda</span>
            </a>
            <a href="{{ route('warga.reports.index') }}" class="py-2.5 px-1.5 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('warga.reports.index', 'warga.reports.show', 'warga.reports.edit') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Laporan</span>
            </a>
            <a href="{{ route('warga.reports.create') }}" class="py-2.5 px-1.5 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('warga.reports.create') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Lapor</span>
            </a>
            <a href="{{ route('warga.ratings.index') }}" class="py-2.5 px-1.5 flex flex-col items-center justify-center gap-1 {{ request()->routeIs('warga.ratings.*', 'ratings.*') ? 'text-[#F59E0B] font-semibold' : 'text-[#94A3B8]' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Rating</span>
            </a>
        @endif
    </nav>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const openBtn = document.getElementById('mobileMenuBtn');
            const closeBtn = document.getElementById('closeMobileMenuBtn');
            const drawer = document.getElementById('sidebarDrawer');
            const backdrop = document.getElementById('mobileMenuBackdrop');
            const collapseBtn = document.getElementById('toggleSidebarCollapseBtn');

            function toggleDrawer(show) {
                if (!drawer || !backdrop) return;
                drawer.classList.toggle('-translate-x-full', !show);
                backdrop.classList.toggle('hidden', !show);
            }

            if (openBtn) openBtn.addEventListener('click', () => toggleDrawer(true));
            if (closeBtn) closeBtn.addEventListener('click', () => toggleDrawer(false));
            if (backdrop) backdrop.addEventListener('click', () => toggleDrawer(false));

            function setSidebarCollapsed(collapsed) {
                if (!drawer) return;
                drawer.classList.add('rovix-sidebar-transition');
                document.documentElement.classList.toggle('rovix-sidebar-is-collapsed', collapsed);
                try { localStorage.setItem('rovix_sidebar_collapsed', collapsed ? '1' : '0'); } catch (_) {}
            }

            requestAnimationFrame(() => drawer?.classList.add('rovix-sidebar-transition'));

            collapseBtn?.addEventListener('click', () => {
                setSidebarCollapsed(!document.documentElement.classList.contains('rovix-sidebar-is-collapsed'));
            });

            document.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                    const tag = (document.activeElement?.tagName || '').toLowerCase();
                    if (tag !== 'input' && tag !== 'textarea') {
                        e.preventDefault();
                        setSidebarCollapsed(!document.documentElement.classList.contains('rovix-sidebar-is-collapsed'));
                    }
                }
            });
        });
    </script>
    @else
        @yield('content')
    @endauth

    @php
        $flashSuccess = session('success');
        $validationError = (auth()->check() && $errors->any()) ? $errors->first() : null;
        $flashError = session('error') ?? $validationError;
        $hasFlashDialog = filled($flashSuccess) || filled($flashError);
        $isFlashError = filled($flashError) && blank($flashSuccess);
    @endphp
    <!-- Dialog Alert & Konfirmasi Terpadu (Pengganti Native Browser alert/confirm) -->
    <div id="rovixDialogModal" class="rovix-dialog-overlay fixed inset-0 {{ $hasFlashDialog ? 'flex rovix-flash-open' : 'hidden' }} items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="rovixDialogTitle">
        <div id="rovixDialogCard" class="rovix-dialog-bounce bg-white rounded-[20px] ring-1 ring-slate-900/10 max-w-md w-full p-5 sm:p-6 shadow-2xl">
            <div id="rovixDialogStandardState">
                <div class="flex items-start gap-3.5">
                    <div id="rovixDialogIconWrap" class="w-12 h-12 rounded-full {{ $isFlashError ? 'bg-red-50 text-red-600 ring-4 ring-red-500/10 rovix-vec-badge-error' : ($hasFlashDialog ? 'bg-emerald-50 text-[#16A34A] ring-4 ring-emerald-500/10 rovix-vec-badge' : 'bg-amber-50 text-amber-600') }} flex items-center justify-center shrink-0">
                        @if($isFlashError)
                            <svg id="rovixDialogIcon" class="w-7 h-7" viewBox="0 0 52 52" fill="none" stroke="currentColor">
                                <circle class="rovix-vec-circle" cx="26" cy="26" r="22" pathLength="100" stroke-width="3.2"/>
                                <path class="rovix-vec-cross-1" pathLength="100" d="M18.5 18.5 L33.5 33.5" stroke-width="3.8" stroke-linecap="round"/>
                                <path class="rovix-vec-cross-2" pathLength="100" d="M33.5 18.5 L18.5 33.5" stroke-width="3.8" stroke-linecap="round"/>
                            </svg>
                        @elseif($hasFlashDialog)
                            <svg id="rovixDialogIcon" class="w-7 h-7" viewBox="0 0 52 52" fill="none" stroke="currentColor">
                                <circle class="rovix-vec-circle" cx="26" cy="26" r="22" pathLength="100" stroke-width="3.2"/>
                                <path class="rovix-vec-check" pathLength="100" d="M16 26.5 L22.8 33.2 L36.5 18.8" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        @else
                            <svg id="rovixDialogIcon" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <h4 id="rovixDialogTitle" class="font-semibold text-[15px] text-[#0F172A] leading-6">{{ $hasFlashDialog ? ($isFlashError ? 'Gagal' : 'Berhasil') : 'Informasi' }}</h4>
                        <p id="rovixDialogMessage" class="text-[13px] text-slate-600 leading-5 mt-1">{{ $flashSuccess ?? $flashError ?? '' }}</p>
                    </div>
                    <button type="button" id="rovixDialogCloseBtn" aria-label="Tutup dialog"
                        class="p-1.5 -mt-1 -mr-1 rounded-full text-slate-400 hover:text-[#0F172A] hover:bg-slate-100 transition shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="flex items-center justify-end gap-2 mt-5 pt-3.5 border-t border-slate-100">
                    <button type="button" id="rovixDialogCancelBtn"
                        class="hidden px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-[#0F172A] border border-slate-200 text-[12px] font-medium transition">
                        Batal
                    </button>
                    <button type="button" id="rovixDialogConfirmBtn"
                        class="px-4 py-2 rounded-full {{ $isFlashError ? 'bg-red-600 hover:bg-red-700' : 'bg-[#1E3A8A] hover:bg-[#172554]' }} text-white text-[12px] font-medium transition">
                        Mengerti
                    </button>
                </div>
            </div>

            <!-- Loading State: Logo Infinity Road Minimalis -->
            <div id="rovixDialogLoadingState" class="hidden py-2 text-center space-y-3.5" role="status" aria-live="polite">
                <svg viewBox="0 0 180 88" class="w-44 h-[86px] mx-auto select-none" aria-hidden="true">
                    <path d="M 90 44 C 112 14, 162 14, 162 44 C 162 74, 112 74, 90 44 C 68 14, 18 14, 18 44 C 18 74, 68 74, 90 44 Z"
                        fill="none" stroke="#E2E8F0" stroke-width="14" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M 90 44 C 112 14, 162 14, 162 44 C 162 74, 112 74, 90 44 C 68 14, 18 14, 18 44 C 18 74, 68 74, 90 44 Z"
                        fill="none" stroke="#0F172A" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M 90 44 C 112 14, 162 14, 162 44 C 162 74, 112 74, 90 44 C 68 14, 18 14, 18 44 C 18 74, 68 74, 90 44 Z"
                        fill="none" stroke="#F59E0B" stroke-opacity="0.55" stroke-width="1.3" stroke-linecap="round" stroke-dasharray="4 5"/>
                    <path class="rovix-infinity-flow" pathLength="100"
                        d="M 90 44 C 112 14, 162 14, 162 44 C 162 74, 112 74, 90 44 C 68 14, 18 14, 18 44 C 18 74, 68 74, 90 44 Z"
                        fill="none" stroke="#1E3A8A" stroke-width="4.5" stroke-linecap="round" stroke-dasharray="26 74"/>
                    <path class="rovix-infinity-flow" pathLength="100"
                        d="M 90 44 C 112 14, 162 14, 162 44 C 162 74, 112 74, 90 44 C 68 14, 18 14, 18 44 C 18 74, 68 74, 90 44 Z"
                        fill="none" stroke="#F59E0B" stroke-width="2" stroke-linecap="round" stroke-dasharray="10 90"/>
                </svg>

                <div class="space-y-1">
                    <h4 id="rovixDialogLoadingTitle" class="font-medium text-[15px] text-[#101010] leading-6">Memproses...</h4>
                    <p id="rovixDialogLoadingStatus" class="text-[12px] text-slate-500">Mohon tunggu sebentar...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('rovixDialogModal');
            const dialogCard = document.getElementById('rovixDialogCard');
            const standardState = document.getElementById('rovixDialogStandardState');
            const loadingState = document.getElementById('rovixDialogLoadingState');
            const loadingTitleEl = document.getElementById('rovixDialogLoadingTitle');
            const loadingStatusEl = document.getElementById('rovixDialogLoadingStatus');
            const titleEl = document.getElementById('rovixDialogTitle');
            const msgEl = document.getElementById('rovixDialogMessage');
            const iconWrap = document.getElementById('rovixDialogIconWrap');
            const cancelBtn = document.getElementById('rovixDialogCancelBtn');
            const confirmBtn = document.getElementById('rovixDialogConfirmBtn');
            const closeBtn = document.getElementById('rovixDialogCloseBtn');
            let pendingConfirmAction = null;
            let isDialogLoading = false;
            const iconEl = document.getElementById('rovixDialogIcon');
            const errorToneStyle = {
                wrap: 'w-12 h-12 rounded-full bg-red-50 text-red-600 ring-4 ring-red-500/10 rovix-vec-badge-error flex items-center justify-center shrink-0',
                btn: 'px-4 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-[12px] font-medium transition',
                viewBox: '0 0 52 52',
                iconClass: 'w-7 h-7',
                svg: '<circle class="rovix-vec-circle" cx="26" cy="26" r="22" pathLength="100" stroke-width="3.2"/><path class="rovix-vec-cross-1" pathLength="100" d="M18.5 18.5 L33.5 33.5" stroke-width="3.8" stroke-linecap="round"/><path class="rovix-vec-cross-2" pathLength="100" d="M33.5 18.5 L18.5 33.5" stroke-width="3.8" stroke-linecap="round"/>'
            };
            const toneStyles = {
                warning: {
                    wrap: 'w-12 h-12 rounded-full bg-amber-50 text-amber-600 ring-4 ring-amber-500/10 rovix-vec-badge flex items-center justify-center shrink-0',
                    btn: 'px-4 py-2 rounded-full bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium transition',
                    viewBox: '0 0 24 24',
                    iconClass: 'w-6 h-6',
                    svg: '<circle cx="12" cy="12" r="10" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/><line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/>'
                },
                danger: errorToneStyle,
                error: errorToneStyle,
                primary: {
                    wrap: 'w-12 h-12 rounded-full bg-[#EFF6FF] text-[#1E3A8A] ring-4 ring-[#1E3A8A]/10 rovix-vec-badge flex items-center justify-center shrink-0',
                    btn: 'px-4 py-2 rounded-full bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium transition',
                    viewBox: '0 0 52 52',
                    iconClass: 'w-7 h-7',
                    svg: '<circle class="rovix-vec-circle" cx="26" cy="26" r="22" pathLength="100" stroke-width="3.2"/><path class="rovix-vec-check" pathLength="100" d="M16 26.5 L22.8 33.2 L36.5 18.8" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round"/>'
                },
                success: {
                    wrap: 'w-12 h-12 rounded-full bg-emerald-50 text-[#16A34A] ring-4 ring-emerald-500/10 rovix-vec-badge flex items-center justify-center shrink-0',
                    btn: 'px-4 py-2 rounded-full bg-[#1E3A8A] hover:bg-[#172554] text-white text-[12px] font-medium transition',
                    viewBox: '0 0 52 52',
                    iconClass: 'w-7 h-7',
                    svg: '<circle class="rovix-vec-circle" cx="26" cy="26" r="22" pathLength="100" stroke-width="3.2"/><path class="rovix-vec-check" pathLength="100" d="M16 26.5 L22.8 33.2 L36.5 18.8" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round"/>'
                }
            };

            function triggerBounce() {
                if (!dialogCard) return;
                dialogCard.classList.remove('rovix-dialog-bounce');
                void dialogCard.offsetWidth;
                dialogCard.classList.add('rovix-dialog-bounce');
            }

            function closeDialog(force = false) {
                if (!modal || (isDialogLoading && !force)) return;
                isDialogLoading = false;
                iconEl?.classList.remove('animate-spin');
                confirmBtn.disabled = false;
                closeBtn?.classList.remove('hidden');
                loadingState?.classList.add('hidden');
                standardState?.classList.remove('hidden');
                modal.classList.add('hidden');
                modal.classList.remove('flex', 'rovix-flash-open');
                pendingConfirmAction = null;
            }

            function openDialog({ title, message, tone = 'warning', confirmLabel = 'Mengerti', showCancel = false, onConfirm = null }) {
                if (!modal) return;
                isDialogLoading = false;
                loadingState?.classList.add('hidden');
                standardState?.classList.remove('hidden');
                modal.classList.remove('rovix-flash-open');
                const style = toneStyles[tone] || toneStyles.warning;
                titleEl.textContent = title || 'Informasi';
                msgEl.textContent = message || '';
                iconWrap.className = style.wrap;
                if (iconEl) {
                    iconEl.classList.remove('animate-spin');
                    iconEl.setAttribute('viewBox', style.viewBox || '0 0 24 24');
                    iconEl.setAttribute('class', style.iconClass || 'w-6 h-6');
                    iconEl.innerHTML = style.svg;
                }
                confirmBtn.disabled = false;
                confirmBtn.className = style.btn;
                confirmBtn.textContent = confirmLabel;
                cancelBtn.classList.toggle('hidden', !showCancel);
                closeBtn?.classList.remove('hidden');
                pendingConfirmAction = onConfirm;

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                triggerBounce();
                confirmBtn.focus();
            }

            function showDialogLoading(title = 'Memproses...', message = 'Mohon tunggu sebentar...') {
                if (!modal) return;
                isDialogLoading = true;
                pendingConfirmAction = null;
                standardState?.classList.add('hidden');
                loadingState?.classList.remove('hidden');
                if (loadingTitleEl) loadingTitleEl.textContent = title;
                if (loadingStatusEl) loadingStatusEl.textContent = message;

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                triggerBounce();
            }

            window.rovixAlert = function (message, options = {}) {
                openDialog({
                    title: options.title || 'Perhatian',
                    message: String(message ?? ''),
                    tone: options.tone || 'warning',
                    confirmLabel: options.confirmLabel || 'Mengerti',
                    showCancel: false
                });
            };

            window.rovixConfirm = function (message, onConfirm, options = {}) {
                openDialog({
                    title: options.title || 'Konfirmasi Tindakan',
                    message: String(message ?? ''),
                    tone: options.tone || 'danger',
                    confirmLabel: options.confirmLabel || 'Ya, Lanjutkan',
                    showCancel: true,
                    onConfirm
                });
            };

            // Fallback agar alert() native tidak lagi muncul jika masih terpanggil
            window.alert = (msg) => window.rovixAlert(msg);

            confirmBtn?.addEventListener('click', () => {
                if (isDialogLoading) return;
                const action = pendingConfirmAction;
                if (typeof action === 'function') {
                    action();
                } else {
                    closeDialog();
                }
            });
            cancelBtn?.addEventListener('click', () => closeDialog());
            closeBtn?.addEventListener('click', () => closeDialog());
            modal?.addEventListener('click', (e) => {
                if (e.target === modal) closeDialog();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeDialog();
                }
            });
            window.addEventListener('pageshow', (e) => {
                if (e.persisted && isDialogLoading) closeDialog(true);
            });

            document.addEventListener('submit', (e) => {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!(form instanceof HTMLFormElement)) return;
                const message = form.dataset?.confirm;
                if (message) {
                    e.preventDefault();
                    window.rovixConfirm(message, () => {
                        showDialogLoading('Memproses...', 'Mohon tunggu sebentar...');
                        form.submit();
                    }, {
                        title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
                        confirmLabel: form.dataset.confirmLabel || 'Ya, Lanjutkan',
                        tone: form.dataset.confirmTone || 'danger'
                    });
                    return;
                }

                const method = (form.getAttribute('method') || 'get').toLowerCase();
                if (method !== 'get' && !form.hasAttribute('data-no-loading') && form.target !== '_blank') {
                    showDialogLoading('Memproses...', 'Mohon tunggu sebentar...');
                }
            });
        })();

        // Popover Select Bulat Terpadu untuk Seluruh <select> Aplikasi
        (function () {
            function closeAllSelectMenus() {
                document.querySelectorAll('.rovix-select-menu').forEach(m => m.classList.add('hidden'));
                document.querySelectorAll('.rovix-select-trigger[aria-expanded="true"]').forEach(b => b.setAttribute('aria-expanded', 'false'));
            }

            function initRovixSelects() {
                document.querySelectorAll('select:not([data-native-select])').forEach((select) => {
                    if (select.dataset.rovixEnhanced) return;
                    select.dataset.rovixEnhanced = '1';

                    const fullOnMobile = select.classList.contains('w-full');
                    const isFullForm = fullOnMobile && !select.classList.contains('sm:w-auto');
                    select.classList.add('sr-only');
                    select.tabIndex = -1;

                    const trigger = document.createElement('button');
                    trigger.type = 'button';
                    trigger.disabled = select.disabled;
                    trigger.setAttribute('aria-haspopup', 'listbox');
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.className = isFullForm
                        ? 'rovix-select-trigger w-full inline-flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl border border-[#E2E8F0] bg-white hover:bg-slate-50/60 focus:border-[#1E3A8A] text-[#0F172A] text-[13px] transition cursor-pointer outline-none disabled:opacity-60 disabled:cursor-not-allowed'
                        : (fullOnMobile ? 'w-full sm:w-auto ' : '') +
                          'rovix-select-trigger inline-flex items-center justify-between gap-2 px-3.5 py-2 rounded-full border border-[#E2E8F0] bg-slate-50 hover:bg-white focus:bg-white focus:border-[#1E3A8A] text-[#0F172A] text-[12px] font-medium transition cursor-pointer outline-none max-w-full disabled:opacity-60 disabled:cursor-not-allowed';

                    const labelSpan = document.createElement('span');
                    labelSpan.className = isFullForm ? 'truncate text-left' : 'whitespace-nowrap';
                    const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    chevron.setAttribute('class', 'w-3.5 h-3.5 text-slate-400 shrink-0');
                    chevron.setAttribute('viewBox', '0 0 24 24');
                    chevron.setAttribute('fill', 'none');
                    chevron.setAttribute('stroke', 'currentColor');
                    chevron.setAttribute('stroke-width', '2');
                    chevron.innerHTML = '<polyline points="6 9 12 15 18 9"/>';
                    trigger.append(labelSpan, chevron);

                    const menu = document.createElement('div');
                    menu.setAttribute('role', 'listbox');
                    menu.className = 'rovix-select-menu hidden fixed z-[1300] min-w-[200px] max-w-[min(420px,calc(100vw-24px))] max-h-64 overflow-y-auto rounded-2xl bg-white border border-slate-200/90 shadow-xl p-1.5 space-y-0.5';

                    function renderMenu() {
                        const selectedOpt = select.options[select.selectedIndex];
                        labelSpan.textContent = selectedOpt ? selectedOpt.textContent.trim() : '';
                        labelSpan.classList.toggle('text-slate-400', Boolean(selectedOpt && selectedOpt.value === ''));
                        trigger.disabled = select.disabled;
                        menu.innerHTML = '';

                        Array.from(select.options).forEach((opt) => {
                            const isSelected = opt.selected;
                            const isDisabled = opt.disabled;
                            const item = document.createElement('button');
                            item.type = 'button';
                            item.disabled = isDisabled;
                            item.setAttribute('role', 'option');
                            item.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                            item.className = 'w-full px-3 py-2 rounded-xl text-[12px] flex items-center justify-between gap-3 text-left transition ' +
                                (isDisabled
                                    ? 'text-slate-300 cursor-not-allowed'
                                    : (isSelected ? 'bg-[#EFF6FF] text-[#1E3A8A] font-medium' : 'text-slate-700 hover:bg-slate-100/80 hover:text-[#0F172A]'));

                            const textSpan = document.createElement('span');
                            textSpan.textContent = opt.textContent.trim();
                            item.appendChild(textSpan);

                            if (isSelected && !isDisabled) {
                                const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                                check.setAttribute('class', 'w-3.5 h-3.5 text-[#1E3A8A] shrink-0');
                                check.setAttribute('viewBox', '0 0 24 24');
                                check.setAttribute('fill', 'none');
                                check.setAttribute('stroke', 'currentColor');
                                check.setAttribute('stroke-width', '2.5');
                                check.innerHTML = '<polyline points="20 6 9 17 4 12"/>';
                                item.appendChild(check);
                            }

                            if (!isDisabled) {
                                item.addEventListener('click', () => {
                                    const changed = select.value !== opt.value;
                                    select.value = opt.value;
                                    trigger.classList.remove('border-red-500');
                                    renderMenu();
                                    closeAllSelectMenus();
                                    if (changed) {
                                        select.dispatchEvent(new Event('change', { bubbles: true }));
                                    }
                                });
                            }

                            menu.appendChild(item);
                        });
                    }

                    renderMenu();
                    select.parentNode.insertBefore(trigger, select.nextSibling);
                    document.body.appendChild(menu);

                    select.addEventListener('rovix:sync', renderMenu);
                    select.addEventListener('change', renderMenu);
                    select.addEventListener('invalid', (e) => {
                        e.preventDefault();
                        trigger.classList.add('border-red-500');
                        trigger.focus();
                        if (menu.classList.contains('hidden')) {
                            trigger.click();
                        }
                    });

                    trigger.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (select.disabled) return;
                        const willOpen = menu.classList.contains('hidden');
                        closeAllSelectMenus();
                        if (!willOpen) return;

                        renderMenu();
                        menu.classList.remove('hidden');
                        trigger.setAttribute('aria-expanded', 'true');

                        const rect = trigger.getBoundingClientRect();
                        if (isFullForm) {
                            menu.style.width = `${rect.width}px`;
                        }
                        const menuW = Math.max(menu.offsetWidth, rect.width);
                        const menuH = menu.offsetHeight || 220;
                        const openUp = (window.innerHeight - rect.bottom) < menuH + 16 && rect.top > menuH;
                        menu.style.minWidth = `${Math.max(rect.width, 200)}px`;
                        menu.style.top = openUp ? `${Math.max(8, rect.top - menuH - 6)}px` : `${rect.bottom + 6}px`;
                        menu.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - menuW - 8))}px`;
                    });
                });
            }

            document.addEventListener('click', (e) => {
                if (!e.target.closest('.rovix-select-menu') && !e.target.closest('.rovix-select-trigger')) {
                    closeAllSelectMenus();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && document.querySelector('.rovix-select-menu:not(.hidden)')) {
                    e.stopPropagation();
                    closeAllSelectMenus();
                }
            }, true);
            window.addEventListener('scroll', (e) => {
                if (e.target && e.target.closest && e.target.closest('.rovix-select-menu')) return;
                closeAllSelectMenus();
            }, true);

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initRovixSelects);
            } else {
                initRovixSelects();
            }
        })();
    </script>

    @if($hasFlashDialog)
        <script>
            document.getElementById('rovixDialogConfirmBtn')?.focus();
        </script>
    @endif

</body>
</html>
