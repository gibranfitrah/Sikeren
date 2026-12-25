<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="300">
    <title>Portal Informasi Publik | SIKEREN BPS Provinsi Sulawesi Tenggara</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/favicon-32x32.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('build/assets/app-Cp0dssrh.css') }}">

    <style>
        :root {
            --bps-navy: #0B1E49;
            --bps-blue: #1D4ED8;
            --bps-sky: #0284C7;
            --surface-bg: #F4F7FC;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--surface-bg);
            background-image:
                radial-gradient(circle at 12% 0%, rgba(37, 99, 235, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 88% 8%, rgba(14, 165, 233, 0.08) 0%, transparent 38%);
            color: #0F172A;
            margin: 0;
        }

        .pub-container {
            width: 100%;
            max-width: 1280px;
            margin-left: auto;
            margin-right: auto;
            padding-left: 1rem;
            padding-right: 1rem;
        }
        @media (min-width: 640px) {
            .pub-container { padding-left: 1.5rem; padding-right: 1.5rem; }
        }
        @media (min-width: 1024px) {
            .pub-container { padding-left: 2rem; padding-right: 2rem; }
        }

        /* Navbar Glass */
        .pub-navbar {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(11, 30, 73, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 24px -10px rgba(11, 30, 73, 0.35);
        }

        /* Hero Banner */
        .pub-hero {
            position: relative;
            overflow: hidden;
            border-radius: 1.75rem;
            background: linear-gradient(135deg, #09183B 0%, #163A8A 52%, #0E63B8 100%);
            box-shadow: 0 22px 46px -18px rgba(15, 41, 107, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .pub-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(rgba(255, 255, 255, 0.14) 1px, transparent 1px);
            background-size: 24px 24px;
            opacity: 0.35;
            pointer-events: none;
        }
        .pub-hero-orb-1 {
            position: absolute;
            top: -80px;
            right: -60px;
            width: 340px;
            height: 340px;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.35) 0%, transparent 70%);
            pointer-events: none;
        }
        .pub-hero-orb-2 {
            position: absolute;
            bottom: -90px;
            left: -60px;
            width: 300px;
            height: 300px;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.32) 0%, transparent 70%);
            pointer-events: none;
        }
        .pub-hero-grid {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            align-items: center;
        }
        @media (min-width: 1024px) {
            .pub-hero-grid {
                grid-template-columns: minmax(0, 7.2fr) minmax(0, 4.8fr);
                gap: 2rem;
            }
        }
        .pub-hero-glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 1.35rem;
        }

        /* Explicit Vertical Rhythm & Stacks (tidak bergantung class Tailwind yang belum terbuild) */
        .pub-main {
            display: flex;
            flex-direction: column;
            gap: 1.75rem;
            padding-top: 1.75rem;
            padding-bottom: 2.5rem;
        }
        @media (min-width: 1024px) {
            .pub-main {
                gap: 2rem;
                padding-top: 2rem;
                padding-bottom: 3rem;
            }
        }
        .pub-stack-lg {
            display: flex;
            flex-direction: column;
            gap: 1.35rem;
        }
        .pub-stack-md {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }
        .pub-stack-sm {
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
        }
        .pub-scroll-section {
            scroll-margin-top: 5.5rem;
        }
        .pub-hero-pad {
            padding: 1.5rem;
        }
        @media (min-width: 640px) {
            .pub-hero-pad { padding: 2rem 2.25rem; }
        }
        @media (min-width: 1024px) {
            .pub-hero-pad { padding: 2.35rem 2.65rem; }
        }
        .pub-btn-glass {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #FFFFFF;
        }
        .pub-btn-glass:hover {
            background: rgba(255, 255, 255, 0.24);
        }

        /* Explicit Responsive Grids */
        .pub-kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (min-width: 1024px) {
            .pub-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.25rem; }
        }

        .pub-grid-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            align-items: stretch;
        }
        @media (min-width: 1024px) {
            .pub-grid-main { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: 1.65rem; }
        }

        .pub-grid-2 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
        }
        @media (min-width: 768px) {
            .pub-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.15rem; }
        }

        .pub-grid-3 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.25rem;
        }
        @media (min-width: 768px) {
            .pub-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.5rem; }
        }

        .pub-cs-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (min-width: 640px) {
            .pub-cs-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (min-width: 1024px) {
            .pub-cs-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        /* Card Polish & Micro-Interactions */
        .pub-card {
            background: #FFFFFF;
            border-radius: 1.5rem;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 4px 20px -6px rgba(15, 23, 42, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .pub-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px -10px rgba(29, 78, 216, 0.14);
            border-color: rgba(147, 197, 253, 0.85);
        }

        .pub-nav-link {
            color: rgba(219, 234, 254, 0.88);
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.45rem 0.85rem;
            border-radius: 9999px;
            transition: background 0.18s ease, color 0.18s ease;
            text-decoration: none;
        }
        .pub-nav-link:hover {
            background: rgba(255, 255, 255, 0.14);
            color: #FFFFFF;
        }

        .pub-officer-avatar {
            width: 2rem;
            height: 2rem;
            border-radius: 0.65rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        /* Animated Rotating Banner (Maklumat, Visi, Misi, BerAKHLAK) */
        .pub-rotator {
            position: relative;
            overflow: hidden;
            border-radius: 1.35rem;
            border: 1px solid rgba(191, 219, 254, 0.9);
            background: linear-gradient(100deg, #EFF6FF 0%, #FFFFFF 52%, #F0F9FF 100%);
            box-shadow: 0 6px 22px -10px rgba(29, 78, 216, 0.14);
            padding: 1.25rem 1.5rem 1.4rem;
        }
        .pub-rotator-slide {
            display: none;
            animation: pubSlideFadeIn 0.45s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .pub-rotator-slide.active {
            display: flex;
        }
        @keyframes pubSlideFadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .pub-rotator-tab {
            padding: 0.32rem 0.72rem;
            border-radius: 9999px;
            font-size: 0.68rem;
            font-weight: 700;
            color: #475569;
            background: rgba(255, 255, 255, 0.75);
            border: 1px solid #CBD5E1;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .pub-rotator-tab:hover {
            border-color: #93C5FD;
            color: #1D4ED8;
        }
        .pub-rotator-tab.active {
            background: #1D4ED8;
            border-color: #1D4ED8;
            color: #FFFFFF;
            box-shadow: 0 4px 10px -2px rgba(29, 78, 216, 0.35);
        }
        .pub-rotator-progress-track {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 3.5px;
            background: rgba(191, 219, 254, 0.45);
        }
        .pub-rotator-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #1D4ED8 0%, #0EA5E9 100%);
        }
        .pub-rotator-progress-bar.running {
            animation: pubProgressFill 6.5s linear forwards;
        }
        .pub-rotator:hover .pub-rotator-progress-bar.running {
            animation-play-state: paused;
        }
        @keyframes pubProgressFill {
            from { width: 0%; }
            to   { width: 100%; }
        }

        /* Modal Presensi Tamu */
        .pub-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 60;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .pub-modal-backdrop.open { display: flex; }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col">

    @php
        $todayDc = $dressCode['today'] ?? (is_array($dressCode) ? $dressCode : []);
        $dcHari = $todayDc['hari'] ?? $nowWita->copy()->locale('id')->translatedFormat('l');
        $dcIsWeekend = !empty($todayDc['is_weekend']) || $nowWita->isWeekend() || trim((string)($todayDc['atasan'] ?? '')) === '';
        $dcAtasan = !$dcIsWeekend ? ($todayDc['atasan'] ?? '') : '';
        $dcBawahan = !$dcIsWeekend ? ($todayDc['bawahan'] ?? '') : '';
        $dcDeskripsi = !$dcIsWeekend ? ($todayDc['deskripsi'] ?? ($todayDc['catatan'] ?? '')) : '';
        $dcAtasanHex = $todayDc['atasan_hex'] ?? '#1e3a8a';
        $dcBawahanHex = $todayDc['bawahan_hex'] ?? '#0f172a';

        $jamNow = $nowWita->format('H:i');
        $isWeekday = !$nowWita->isWeekend();
        $s1End = $nowWita->isFriday() ? '11:30' : '12:00';
        $isS1Active = $isWeekday && $jamNow >= '08:00' && $jamNow < $s1End;
        $isBreak = $isWeekday && $jamNow >= $s1End && $jamNow < '13:00';
        $isS2Active = $isWeekday && $jamNow >= '13:00' && $jamNow <= '15:30';
        $isServiceOpen = $isS1Active || $isS2Active;

        $isShift1Now = ($jamNow >= '08:00' && $jamNow < '20:00');

        $narasiJudul = $papanNarasi['judul'] ?? 'Maklumat Pelayanan BPS Provinsi Sulawesi Tenggara';
        $narasiIsi   = $papanNarasi['isi'] ?? 'Kami berkomitmen menyelenggarakan pelayanan statistik dan informasi publik secara profesional, transparan, akurat, dan tanpa biaya sesuai standar pelayanan.';
        $narasiLokasi = $papanNarasi['lokasi'] ?? 'Ruang Pelayanan Statistik Terpadu (PST) Lantai 1 BPS Prov. Sultra';
        $visiBadge    = $papanNarasi['visi_badge'] ?? 'Visi BPS';
        $visiJudul    = $papanNarasi['visi_judul'] ?? '"Penyedia Data Statistik Berkualitas untuk Indonesia Maju."';
        $visiTeks     = $papanNarasi['visi_teks'] ?? '';
        $nilaiBadge   = $papanNarasi['nilai_badge'] ?? 'Core Values PIA & BerAKHLAK';
        $nilaiTeks    = $papanNarasi['nilai_teks'] ?? 'Insan BPS memegang teguh nilai inti PIA (Profesional, Integritas, Amanah) serta berorientasi pada ASN BerAKHLAK:';
        $berakhlakItems = $papanNarasi['berakhlak_items'] ?? ['Berorientasi Pelayanan', 'Akuntabel', 'Kompeten', 'Harmonis', 'Loyal', 'Adaptif', 'Kolaboratif'];

        $getInitials = function ($name) {
            $clean = trim(preg_replace('/\b(Dr\.|Ir\.|H\.|Hj\.|S\.ST|SST|S\.Si|M\.Si|M\.E|M\.M|S\.E|S\.Pd|S\.Tr\.Stat|A\.Md|MA|SE|SP)\b\.?/i', '', (string) $name));
            $parts = preg_split('/\s+/', trim($clean));
            $a = isset($parts[0]) && $parts[0] !== '' ? strtoupper(substr($parts[0], 0, 1)) : 'P';
            $b = isset($parts[1]) && $parts[1] !== '' ? strtoupper(substr($parts[1], 0, 1)) : '';
            return $a . $b;
        };

        $availableRoomsCount = collect($ruanganStatus)->filter(fn($r) => !$r->is_in_use)->count();
        $totalRoomsCount = count($ruanganStatus);
    @endphp

    {{-- =================================================================
         1. FLOATING FROSTED TOP NAVBAR
    ================================================================== --}}
    <header class="pub-navbar text-white">
        <div class="pub-container py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('publik.index') }}" class="flex items-center gap-2.5 group">
                    <div class="w-10 h-10 rounded-xl bg-white/15 border border-white/25 p-1.5 flex items-center justify-center shrink-0 transition group-hover:bg-white/20">
                        <img src="{{ asset('assets/img/logo-sikeren-k-white.png') }}?v=5" alt="Logo K siKeren" class="w-full h-full object-contain drop-shadow-sm" onerror="this.style.display='none'">
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <img src="{{ asset('assets/img/logo-sikeren-white.png') }}?v=5" alt="siKeren" class="h-6 w-auto object-contain select-none">
                            <span class="px-2 py-0.5 rounded-full bg-emerald-400/20 text-emerald-200 border border-emerald-300/30 text-[9.5px] font-extrabold uppercase tracking-wider inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-pulse"></span>
                                Publik
                            </span>
                        </div>
                        <p class="text-[10.5px] text-blue-200/90 font-medium leading-tight mt-0.5">BPS Provinsi Sulawesi Tenggara</p>
                    </div>
                </a>
            </div>

            {{-- Quick Section Nav --}}
            <nav class="hidden lg:flex items-center gap-1 bg-white/10 border border-white/15 px-1.5 py-1 rounded-full">
                <a href="#pelayanan" class="pub-nav-link">Petugas Layanan</a>
                <a href="#agenda" class="pub-nav-link">Agenda &amp; Rapat</a>
                <a href="#ruangan" class="pub-nav-link">Status Ruangan</a>
                <a href="#informasi" class="pub-nav-link">Info &amp; Lokasi</a>
            </nav>

            {{-- Action Buttons --}}
            <div class="flex items-center gap-2.5">
                <button type="button" onclick="openTamuModal()"
                        class="pub-btn-glass px-3.5 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-sky-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span class="hidden sm:inline">Presensi Tamu</span>
                    <span class="sm:hidden">Tamu</span>
                </button>
                <a href="{{ route('login') }}"
                   class="px-4 py-2 rounded-xl bg-white text-blue-950 hover:bg-blue-50 text-xs font-extrabold shadow-sm transition inline-flex items-center gap-1.5 shrink-0">
                    <svg class="w-3.5 h-3.5 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                    <span>Masuk Pegawai</span>
                </a>
            </div>
        </div>
    </header>

    {{-- =================================================================
         MAIN CONTENT
    ================================================================== --}}
    <main class="pub-container pub-main flex-1">

        {{-- =============================================================
             2. EDITORIAL HERO BANNER + GLASS DRESS CODE & LIVE CLOCK CARD
        ============================================================== --}}
        <section class="pub-hero pub-hero-pad text-white">
            <div class="pub-hero-orb-1"></div>
            <div class="pub-hero-orb-2"></div>

            <div class="pub-hero-grid">
                {{-- Hero Left: Welcome & Dual-Audience CTA --}}
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-[11px] font-bold text-blue-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-300"></span>
                            Portal Layanan &amp; Informasi Publik
                        </span>
                        @if($isServiceOpen)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-400/20 border border-emerald-300/35 text-[11px] font-extrabold text-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-pulse"></span>
                                Layanan PST Buka ({{ $isS1Active ? 'Sesi 1' : 'Sesi 2' }})
                            </span>
                        @elseif($isBreak)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/20 border border-amber-300/35 text-[11px] font-extrabold text-amber-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-300"></span>
                                Jam Istirahat (Buka kembali 13:00 WITA)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[11px] font-bold text-slate-200">
                                Layanan PST Tutup (Sen–Jum 08:00–15:30 WITA)
                            </span>
                        @endif
                    </div>

                    <div class="space-y-2">
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-tight text-white">
                            Selamat Datang di <span class="text-sky-300">SIKEREN</span><br>
                            BPS Provinsi Sulawesi Tenggara
                        </h1>
                        <p class="text-xs sm:text-sm text-blue-100/90 leading-relaxed max-w-2xl">
                            Akses terbuka bagi <strong>masyarakat, tamu instansi luar, mitra statistik, maupun seluruh pegawai BPS</strong> untuk memantau petugas Pelayanan Statistik Terpadu (PST), PPID, jadwal ruangan pertemuan, serta agenda kantor secara real-time tanpa login.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <a href="{{ route('login') }}"
                           class="px-5 py-2.5 rounded-xl bg-white text-blue-950 hover:bg-blue-50 text-xs sm:text-sm font-extrabold shadow-md transition inline-flex items-center gap-2">
                            <svg class="w-4 h-4 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Masuk Pegawai (SSO BPS)</span>
                            <span>&rarr;</span>
                        </a>
                        <button type="button" onclick="openTamuModal()"
                                class="pub-btn-glass px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition inline-flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-sky-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Isi Presensi Tamu Luar</span>
                        </button>
                    </div>
                </div>

                {{-- Hero Right: Glass Live Clock & Pakaian Dinas Card --}}
                <div class="pub-hero-glass p-5 space-y-4">
                    <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-white/15">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-200 block">Waktu Lokal Kantor</span>
                            <div class="text-2xl sm:text-3xl font-black font-mono tracking-tight text-white leading-none mt-1" id="publicClockWita">
                                {{ $nowWita->format('H:i:s') }}
                            </div>
                            <span class="text-[11px] text-blue-100/90 font-medium block mt-1">{{ $todayLabel }} &bull; WITA</span>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-sky-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-sky-200">Pakaian Dinas Pegawai Hari Ini</span>
                            <span class="px-2 py-0.5 rounded-md bg-white/15 text-white text-[10px] font-bold">{{ $dcHari }}</span>
                        </div>
                        @if($dcIsWeekend)
                            <div class="p-3.5 rounded-xl bg-white/10 border border-white/20 text-center space-y-1">
                                <span class="text-xs font-extrabold text-white block">Tidak Ada Pakaian Dinas</span>
                                <span class="text-[11px] text-blue-100/90 block leading-relaxed">
                                    Hari Libur / Akhir Pekan ({{ $dcHari }}). Pakaian dinas hanya berlaku hari <strong>Senin s.d. Jumat</strong>.
                                </span>
                            </div>
                        @else
                            <div class="pub-grid-2" style="gap: 0.625rem;">
                                <div class="p-3 rounded-xl bg-white/10 border border-white/15">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="w-3 h-3 rounded-full border border-white/70 shrink-0 shadow-xs" style="background-color: {{ $dcAtasanHex }};"></span>
                                        <span class="text-[10px] font-bold text-blue-100 uppercase">Atasan</span>
                                    </div>
                                    <span class="text-xs font-extrabold text-white block leading-snug">{{ $dcAtasan }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-white/10 border border-white/15">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="w-3 h-3 rounded-full border border-white/70 shrink-0 shadow-xs" style="background-color: {{ $dcBawahanHex }};"></span>
                                        <span class="text-[10px] font-bold text-blue-100 uppercase">Bawahan</span>
                                    </div>
                                    <span class="text-xs font-extrabold text-white block leading-snug">{{ $dcBawahan }}</span>
                                </div>
                            </div>
                            @if(!empty($dcDeskripsi))
                                <p class="text-[11px] text-blue-100/85 leading-relaxed">{{ $dcDeskripsi }}</p>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- =============================================================
             3. KPI BENTO STRIP (4 RINGKASAN REAL-TIME)
        ============================================================== --}}
        <section class="pub-kpi-grid">
            <a href="#pelayanan" class="pub-card pub-card-hover p-4 flex items-center gap-3.5" style="text-decoration: none;">
                <div class="w-11 h-11 rounded-2xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider block">Petugas PST</span>
                    <p class="text-xl font-black text-slate-900 leading-tight mt-0.5">{{ $pstSesi1->count() + $pstSesi2->count() }} <span class="text-xs font-semibold text-slate-500">Petugas</span></p>
                    <span class="text-[10.5px] text-blue-600 font-semibold">2 Sesi Layanan</span>
                </div>
            </a>

            <a href="#pelayanan" class="pub-card pub-card-hover p-4 flex items-center gap-3.5" style="text-decoration: none;">
                <div class="w-11 h-11 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider block">Petugas PPID</span>
                    <p class="text-xl font-black text-slate-900 leading-tight mt-0.5">{{ ($ppidSesi1 ? 1 : 0) + ($ppidSesi2 ? 1 : 0) }} <span class="text-xs font-semibold text-slate-500">Petugas</span></p>
                    <span class="text-[10.5px] text-indigo-600 font-semibold">Informasi Publik</span>
                </div>
            </a>

            <a href="#agenda" class="pub-card pub-card-hover p-4 flex items-center gap-3.5" style="text-decoration: none;">
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider block">Agenda Hari Ini</span>
                    <p class="text-xl font-black text-slate-900 leading-tight mt-0.5">{{ $agendaHariIni->count() }} <span class="text-xs font-semibold text-slate-500">Agenda</span></p>
                    <span class="text-[10.5px] text-emerald-600 font-semibold">{{ $agendaMendatang->count() }} Mendatang</span>
                </div>
            </a>

            <a href="#ruangan" class="pub-card pub-card-hover p-4 flex items-center gap-3.5" style="text-decoration: none;">
                <div class="w-11 h-11 rounded-2xl bg-amber-50 border border-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider block">Ruang Pertemuan</span>
                    <p class="text-xl font-black text-slate-900 leading-tight mt-0.5">{{ $availableRoomsCount }}/{{ $totalRoomsCount }} <span class="text-xs font-semibold text-slate-500">Tersedia</span></p>
                    <span class="text-[10.5px] text-amber-700 font-semibold">Satpam: 2 Org/Shift (3 Shift)</span>
                </div>
            </a>
        </section>

        {{-- =============================================================
             4. BANNER BERJALAN INTERAKTIF: MAKLUMAT, VISI, MISI & BERAKHLAK
        ============================================================== --}}
        <section id="pubNarasiRotator" class="pub-rotator">
            {{-- Header Kontrol Slide --}}
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-blue-200/60">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-blue-900">Papan Informasi &amp; Nilai BPS</span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" class="pub-rotator-tab active" data-slide="0" onclick="goNarasiSlide(0)">Maklumat</button>
                    <button type="button" class="pub-rotator-tab" data-slide="1" onclick="goNarasiSlide(1)">Visi</button>
                    <button type="button" class="pub-rotator-tab" data-slide="2" onclick="goNarasiSlide(2)">Misi</button>
                    <button type="button" class="pub-rotator-tab" data-slide="3" onclick="goNarasiSlide(3)">BerAKHLAK</button>
                </div>
            </div>

            {{-- SLIDE 0: MAKLUMAT PELAYANAN --}}
            <div class="pub-rotator-slide active flex-col sm:flex-row items-start sm:items-center gap-4" data-slide-panel="0">
                <div class="w-11 h-11 rounded-2xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-blue-800">{{ $narasiJudul }}</h2>
                    <p class="text-xs sm:text-[13.5px] text-slate-700 leading-relaxed">{{ $narasiIsi }}</p>
                    @if(!empty($narasiLokasi))
                        <p class="text-[11px] font-semibold text-blue-700/90 pt-0.5">{{ $narasiLokasi }}</p>
                    @endif
                </div>
            </div>

            {{-- SLIDE 1: VISI BPS --}}
            <div class="pub-rotator-slide flex-col sm:flex-row items-start sm:items-center gap-4" data-slide-panel="1">
                <div class="w-11 h-11 rounded-2xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                    <span class="inline-block px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800 text-[10px] font-extrabold uppercase tracking-wider">{{ $visiBadge }}</span>
                    <p class="text-sm sm:text-base font-black text-slate-900 leading-snug">{{ $visiJudul }}</p>
                    @if(!empty($visiTeks))
                        <p class="text-xs sm:text-[13px] text-slate-600 leading-relaxed">{{ $visiTeks }}</p>
                    @endif
                </div>
            </div>

            {{-- SLIDE 2: MISI BPS --}}
            <div class="pub-rotator-slide flex-col sm:flex-row items-start gap-4" data-slide-panel="2">
                <div class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
                <div class="min-w-0 flex-1 space-y-1.5">
                    <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wider">Misi Badan Pusat Statistik</span>
                    <div class="pub-grid-3 pt-0.5" style="gap: 0.625rem;">
                        <div class="p-2.5 rounded-xl bg-white/85 border border-emerald-200/80 text-xs text-slate-700 leading-relaxed">
                            <strong class="text-emerald-800">1.</strong> Menyediakan statistik berkualitas yang berstandar nasional dan internasional.
                        </div>
                        <div class="p-2.5 rounded-xl bg-white/85 border border-emerald-200/80 text-xs text-slate-700 leading-relaxed">
                            <strong class="text-emerald-800">2.</strong> Membina K/L/D/I melalui Sistem Statistik Nasional yang berkesinambungan.
                        </div>
                        <div class="p-2.5 rounded-xl bg-white/85 border border-emerald-200/80 text-xs text-slate-700 leading-relaxed">
                            <strong class="text-emerald-800">3.</strong> Mewujudkan pelayanan prima &amp; membangun SDM unggul berlandaskan PIA (Profesional, Integritas, Amanah).
                        </div>
                    </div>
                </div>
            </div>

            {{-- SLIDE 3: CORE VALUES PIA & BERAKHLAK --}}
            <div class="pub-rotator-slide flex-col sm:flex-row items-start sm:items-center gap-4" data-slide-panel="3">
                <div class="w-11 h-11 rounded-2xl bg-purple-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                </div>
                <div class="min-w-0 flex-1 space-y-2">
                    <span class="inline-block px-2 py-0.5 rounded-md bg-purple-100 text-purple-800 text-[10px] font-extrabold uppercase tracking-wider">{{ $nilaiBadge }}</span>
                    <p class="text-xs sm:text-[13px] text-slate-700 leading-relaxed">{{ $nilaiTeks }}</p>
                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                        @foreach($berakhlakItems as $bItem)
                            <span class="px-2.5 py-1 rounded-full bg-white border border-purple-200 text-purple-800 text-[11px] font-bold shadow-2xs">{{ $bItem }}</span>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Progress Bar Animasi Berjalan --}}
            <div class="pub-rotator-progress-track">
                <div id="pubRotatorProgressBar" class="pub-rotator-progress-bar running"></div>
            </div>
        </section>

        {{-- =============================================================
             5. PETUGAS PELAYANAN PUBLIK HARI INI (PST, PPID, SATPAM, CS)
        ============================================================== --}}
        <section id="pelayanan" class="pub-grid-main pub-scroll-section">
            {{-- Kiri (7/12): Petugas PST & PPID --}}
            <div class="pub-card p-5 sm:p-6 space-y-5 flex flex-col justify-between">
                <div class="space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-xs shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900 leading-tight">Petugas Pelayanan Publik (PST &amp; PPID)</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Siap melayani konsultasi data statistik &amp; informasi publik hari ini</p>
                            </div>
                        </div>
                    </div>

                    <div class="pub-grid-2">
                        {{-- Sesi 1 --}}
                        <div class="rounded-2xl border p-4 space-y-3 flex flex-col justify-between transition {{ $isS1Active ? 'border-emerald-300 bg-emerald-50/30 ring-2 ring-emerald-200/50' : 'border-slate-200 bg-slate-50/50' }}">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b {{ $isS1Active ? 'border-emerald-200/70' : 'border-slate-200/70' }}">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-lg text-[10.5px] font-extrabold uppercase {{ $isS1Active ? 'bg-emerald-600 text-white' : 'bg-blue-600 text-white' }}">Sesi 1 (Pagi)</span>
                                        @if($isS1Active)
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[9.5px] font-extrabold inline-flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>Aktif
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-mono font-bold text-slate-600">{{ $nowWita->isFriday() ? '08:00–11:30' : '08:00–12:00' }}</span>
                                </div>

                                <div class="space-y-2">
                                    @forelse($pstSesi1 as $p)
                                        <div class="p-2.5 rounded-xl bg-white border {{ $p->is_frontliner ? 'border-purple-200 shadow-2xs' : 'border-slate-200/80' }} flex items-center gap-2.5">
                                            <div class="pub-officer-avatar {{ $p->is_frontliner ? 'bg-purple-100 text-purple-700 border border-purple-200' : 'bg-blue-50 text-blue-700 border border-blue-100' }}">
                                                {{ $getInitials($p->display_nama) }}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-xs font-bold text-slate-900 truncate">{{ $p->display_nama }}</p>
                                                <p class="text-[10px] {{ $p->is_frontliner ? 'text-purple-700 font-semibold' : 'text-slate-500' }}">
                                                    {{ $p->is_frontliner ? 'Frontliner PST (IPDS)' : 'Petugas Layanan PST' }}
                                                </p>
                                            </div>
                                            @if($p->is_frontliner)
                                                <span class="px-1.5 py-0.5 rounded-md bg-purple-600 text-white text-[9px] font-extrabold uppercase shrink-0">Frontliner</span>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-xs text-slate-400 italic text-center py-4">Tidak ada jadwal PST Sesi 1</p>
                                    @endforelse
                                </div>
                            </div>

                            <div class="pt-3 border-t border-indigo-200/60">
                                <span class="text-[10px] font-extrabold text-indigo-700 uppercase tracking-wider block mb-1.5">Petugas PPID (Sesi 1)</span>
                                <div class="p-2.5 rounded-xl bg-indigo-50/80 border border-indigo-200 flex items-center gap-2.5">
                                    @php $ppid1Nama = $ppidSesi1 ? (!empty($ppidSesi1->pengganti_nama) ? $ppidSesi1->pengganti_nama : $ppidSesi1->nama) : null; @endphp
                                    <div class="pub-officer-avatar bg-indigo-600 text-white">
                                        {{ $ppid1Nama ? $getInitials($ppid1Nama) : '-' }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-indigo-950 truncate">{{ $ppid1Nama ?: 'Tidak ada jadwal' }}</p>
                                        <p class="text-[10px] text-indigo-700/80">Layanan Informasi Publik</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Sesi 2 --}}
                        <div class="rounded-2xl border p-4 space-y-3 flex flex-col justify-between transition {{ $isS2Active ? 'border-emerald-300 bg-emerald-50/30 ring-2 ring-emerald-200/50' : 'border-slate-200 bg-slate-50/50' }}">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b {{ $isS2Active ? 'border-emerald-200/70' : 'border-slate-200/70' }}">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-lg text-[10.5px] font-extrabold uppercase {{ $isS2Active ? 'bg-emerald-600 text-white' : 'bg-indigo-600 text-white' }}">Sesi 2 (Siang)</span>
                                        @if($isS2Active)
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[9.5px] font-extrabold inline-flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>Aktif
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-mono font-bold text-slate-600">13:00–15:30</span>
                                </div>

                                <div class="space-y-2">
                                    @forelse($pstSesi2 as $p)
                                        <div class="p-2.5 rounded-xl bg-white border {{ $p->is_frontliner ? 'border-purple-200 shadow-2xs' : 'border-slate-200/80' }} flex items-center gap-2.5">
                                            <div class="pub-officer-avatar {{ $p->is_frontliner ? 'bg-purple-100 text-purple-700 border border-purple-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-100' }}">
                                                {{ $getInitials($p->display_nama) }}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-xs font-bold text-slate-900 truncate">{{ $p->display_nama }}</p>
                                                <p class="text-[10px] {{ $p->is_frontliner ? 'text-purple-700 font-semibold' : 'text-slate-500' }}">
                                                    {{ $p->is_frontliner ? 'Frontliner PST (IPDS)' : 'Petugas Layanan PST' }}
                                                </p>
                                            </div>
                                            @if($p->is_frontliner)
                                                <span class="px-1.5 py-0.5 rounded-md bg-purple-600 text-white text-[9px] font-extrabold uppercase shrink-0">Frontliner</span>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-xs text-slate-400 italic text-center py-4">Tidak ada jadwal PST Sesi 2</p>
                                    @endforelse
                                </div>
                            </div>

                            <div class="pt-3 border-t border-indigo-200/60">
                                <span class="text-[10px] font-extrabold text-indigo-700 uppercase tracking-wider block mb-1.5">Petugas PPID (Sesi 2)</span>
                                <div class="p-2.5 rounded-xl bg-indigo-50/80 border border-indigo-200 flex items-center gap-2.5">
                                    @php $ppid2Nama = $ppidSesi2 ? (!empty($ppidSesi2->pengganti_nama) ? $ppidSesi2->pengganti_nama : $ppidSesi2->nama) : null; @endphp
                                    <div class="pub-officer-avatar bg-indigo-600 text-white">
                                        {{ $ppid2Nama ? $getInitials($ppid2Nama) : '-' }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-indigo-950 truncate">{{ $ppid2Nama ?: 'Tidak ada jadwal' }}</p>
                                        <p class="text-[10px] text-indigo-700/80">Layanan Informasi Publik</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kanan (5/12): Satpam & Cleaning Service --}}
            <div class="pub-stack-lg">
                {{-- Satpam: 2 Petugas/Shift • 3 Shift (Shift 2 Kemarin, Shift 1, Shift 2) --}}
                @php
                    $pubSatpamBlocks = [
                        [
                            'num'      => 1,
                            'title'    => 'Shift 2 Kemarin',
                            'sub'      => $satpamPrevLabel ?? 'Kemarin',
                            'jam'      => '20:00–08:00',
                            'border'   => '#cbd5e1',
                            'headText' => '#334155',
                            'jamBg'    => '#475569',
                            'jamText'  => '#ffffff',
                            'items'    => $satpamShift2Kemarin ?? collect(),
                        ],
                        [
                            'num'      => 2,
                            'title'    => 'Shift 1' . ($isShift1Now ? ' • AKTIF' : ''),
                            'sub'      => 'Hari Ini',
                            'jam'      => '08:00–20:00',
                            'border'   => $isShift1Now ? '#f59e0b' : '#fde68a',
                            'headText' => '#92400e',
                            'jamBg'    => '#fef3c7',
                            'jamText'  => '#92400e',
                            'items'    => $satpamShift1 ?? collect(),
                        ],
                        [
                            'num'      => 3,
                            'title'    => 'Shift 2' . (!$isShift1Now ? ' • AKTIF' : ''),
                            'sub'      => 'Hari Ini',
                            'jam'      => '20:00–08:00',
                            'border'   => !$isShift1Now ? '#0f172a' : '#cbd5e1',
                            'headText' => '#0f172a',
                            'jamBg'    => '#0f172a',
                            'jamText'  => '#ffffff',
                            'items'    => $satpamShift2 ?? collect(),
                        ],
                    ];
                @endphp
                <div class="pub-card p-5 space-y-3">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                        <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-slate-900">Keamanan Kantor (Satpam)</h3>
                            <p class="text-[11px] text-slate-500">2 Petugas/Shift &bull; Pergantian hari 08:00 WITA ({{ $satpamOpLabel }})</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-[10px] font-bold px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80">
                        <span class="inline-flex items-center gap-1.5" style="color: #64748b;">
                            <span class="w-2 h-2 rounded-full inline-block" style="background-color: #94a3b8;"></span>
                            Abu-abu: Belum absen masuk
                        </span>
                        <span class="inline-flex items-center gap-1.5" style="color: #000000;">
                            <span class="w-2 h-2 rounded-full inline-block" style="background-color: #000000;"></span>
                            Hitam: Sudah absen masuk
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @foreach($pubSatpamBlocks as $pBlk)
                            <div class="p-3 rounded-2xl bg-white space-y-2" style="border: 1px solid {{ $pBlk['border'] }};">
                                <div class="flex items-center justify-between gap-2 text-[10px] font-extrabold pb-1.5 border-b border-slate-100">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="inline-flex items-center justify-center w-4 h-4 rounded-full text-[9px] font-black shrink-0"
                                              style="background-color: {{ $pBlk['jamBg'] }}; color: {{ $pBlk['jamText'] }};">
                                            {{ $pBlk['num'] }}
                                        </span>
                                        <span class="uppercase truncate" style="color: {{ $pBlk['headText'] }};">{{ $pBlk['title'] }}</span>
                                        <span class="text-[9.5px] font-semibold text-slate-400 hidden sm:inline">&bull; {{ $pBlk['sub'] }}</span>
                                    </div>
                                    <span class="font-mono px-2 py-0.5 rounded text-[9.5px] shrink-0"
                                          style="background-color: {{ $pBlk['jamBg'] }}; color: {{ $pBlk['jamText'] }};">
                                        {{ $pBlk['jam'] }}
                                    </span>
                                </div>
                                <div class="pub-grid-2" style="gap: 0.5rem;">
                                    @forelse($pBlk['items'] as $spItem)
                                        @php $spMasuk = !empty($spItem->absen_masuk_at); @endphp
                                        <div class="px-2.5 py-2 rounded-xl flex items-center justify-between gap-2"
                                             style="{{ $spMasuk ? 'background-color: #ffffff; border: 1.5px solid #0f172a;' : 'background-color: #f1f5f9; border: 1px solid #cbd5e1;' }}">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $spMasuk ? '#000000' : '#94a3b8' }};"></span>
                                                <span class="text-xs truncate" style="{{ $spMasuk ? 'color: #000000; font-weight: 900;' : 'color: #64748b; font-weight: 700;' }}">
                                                    {{ $spItem->nama }}
                                                </span>
                                            </div>
                                            <span class="text-[9px] font-mono font-bold shrink-0" style="{{ $spMasuk ? 'color: #000000;' : 'color: #94a3b8;' }}">
                                                {{ $spMasuk ? \Carbon\Carbon::parse($spItem->absen_masuk_at)->format('H:i') : 'Belum' }}
                                            </span>
                                        </div>
                                    @empty
                                        <p class="text-[11px] text-slate-400 italic">-</p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Cleaning Service --}}
                <div class="pub-card p-5 space-y-3.5 flex-1">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-slate-100">
                        <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Kebersihan (Cleaning Service)</h3>
                            <p class="text-[11px] text-slate-500">Penempatan standby tetap per area lantai &amp; halaman</p>
                        </div>
                    </div>
                    <div class="pub-cs-grid">
                        @foreach($csRoster as $cs)
                            <div class="p-2.5 rounded-xl bg-emerald-50/45 border border-emerald-200/70 hover:bg-emerald-50 transition">
                                <span class="text-[9.5px] font-extrabold uppercase tracking-wider text-emerald-700 block">{{ $cs->area }}</span>
                                <span class="text-xs font-bold text-slate-800 block mt-0.5 truncate">{{ $cs->officer->nama ?? '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- =============================================================
             6. AGENDA KANTOR & STATUS RUANGAN PERTEMUAN
        ============================================================== --}}
        <section class="pub-grid-main">
            {{-- Agenda & Rapat --}}
            <div id="agenda" class="pub-card p-5 sm:p-6 pub-stack-md pub-scroll-section">
                <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 leading-tight">Agenda &amp; Kegiatan Kantor</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Jadwal kegiatan dan rapat hari ini serta 7 hari ke depan</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @forelse($agendaHariIni as $ag)
                        @php $isR = strtolower((string)($ag->jenis ?? '')) === 'rapat'; @endphp
                        <div class="p-3.5 rounded-2xl border {{ $isR ? 'border-indigo-200/80 bg-indigo-50/35' : 'border-blue-200/80 bg-blue-50/30' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-extrabold uppercase {{ $isR ? 'bg-indigo-600 text-white' : 'bg-blue-600 text-white' }}">{{ $ag->jenis ?: 'Kegiatan' }}</span>
                                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md">Hari Ini</span>
                                </div>
                                <p class="text-xs sm:text-sm font-extrabold text-slate-900 leading-snug">{{ $ag->text }}</p>
                                <p class="text-[11px] text-slate-500 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span class="truncate">{{ $ag->tempat ?: 'Kantor BPS Prov. Sultra' }}{{ !empty($ag->tim) ? ' • ' . $ag->tim : '' }}</span>
                                </p>
                            </div>
                            <span class="text-xs font-mono font-extrabold text-slate-700 shrink-0 bg-white px-3 py-1.5 rounded-xl border border-slate-200 shadow-2xs self-start sm:self-center">
                                {{ $ag->start_jam ? substr($ag->start_jam, 0, 5) : '08:00' }} WITA
                            </span>
                        </div>
                    @empty
                        <div class="p-7 text-center rounded-2xl bg-slate-50 border border-dashed border-slate-200 space-y-1.5">
                            <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-400 flex items-center justify-center mx-auto">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <p class="text-xs font-bold text-slate-600">Tidak ada agenda rapat atau kegiatan hari ini</p>
                            <p class="text-[11px] text-slate-400">Layanan PST &amp; PPID tetap berjalan sesuai jadwal operasional.</p>
                        </div>
                    @endforelse
                </div>

                @if($agendaMendatang->isNotEmpty())
                    <div class="pt-3.5 border-t border-slate-100 space-y-2.5">
                        <h4 class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Agenda Mendatang (7 Hari ke Depan)</h4>
                        <div class="divide-y divide-slate-100">
                            @foreach($agendaMendatang as $up)
                                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-800 block truncate">{{ $up->text }}</span>
                                        <span class="text-[10.5px] text-slate-500 truncate block">{{ $up->tempat ?: 'Kantor BPS Prov. Sultra' }}</span>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-100 text-[11px] font-mono font-bold shrink-0">
                                        {{ \Carbon\Carbon::parse($up->start_date)->locale('id')->translatedFormat('d M') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Status Ruangan Pertemuan --}}
            <div id="ruangan" class="pub-card p-5 sm:p-6 pub-stack-md pub-scroll-section">
                <div class="flex items-center gap-3 pb-3.5 border-b border-slate-100">
                    <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center shadow-xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 leading-tight">Status Ruangan Pertemuan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Ketersediaan &amp; jadwal pemakaian ruang rapat hari ini</p>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($ruanganStatus as $rs)
                        <div class="p-4 rounded-2xl border transition {{ $rs->is_in_use ? 'border-rose-200 bg-rose-50/45' : ($rs->bookings->isNotEmpty() ? 'border-amber-200 bg-amber-50/35' : 'border-emerald-200 bg-emerald-50/35') }}">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs sm:text-sm font-extrabold text-slate-900">{{ $rs->name }}</p>
                                    <p class="text-[11px] text-slate-500">Kapasitas maks {{ $rs->capacity }} orang</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $rs->is_in_use ? 'bg-rose-100 text-rose-800 border border-rose-200' : ($rs->bookings->isNotEmpty() ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200') }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $rs->is_in_use ? 'bg-rose-500 animate-pulse' : ($rs->bookings->isNotEmpty() ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                                    {{ $rs->is_in_use ? 'Sedang Digunakan' : ($rs->bookings->isNotEmpty() ? $rs->bookings->count() . ' Jadwal' : 'Tersedia') }}
                                </span>
                            </div>
                            @if($rs->bookings->isNotEmpty())
                                <div class="mt-2.5 pt-2.5 border-t border-slate-200/70 space-y-1.5">
                                    @foreach($rs->bookings as $bk)
                                        <div class="flex items-center justify-between text-[11px] gap-2 bg-white/80 px-2.5 py-1.5 rounded-lg border border-slate-200/60">
                                            <span class="font-semibold text-slate-800 truncate">{{ $bk->nama_acara }}</span>
                                            <span class="font-mono text-slate-500 shrink-0 font-bold">{{ substr($bk->start_time, 0, 5) }}–{{ substr($bk->end_time, 0, 5) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if($customBookings->isNotEmpty())
                        <div class="p-4 rounded-2xl border border-amber-200 bg-amber-50/45 space-y-2">
                            <p class="text-xs font-extrabold text-amber-900">Ruangan Lainnya Hari Ini</p>
                            @foreach($customBookings as $cb)
                                <div class="flex items-center justify-between text-[11px] gap-2 bg-white/85 px-2.5 py-1.5 rounded-lg border border-amber-200/70">
                                    <span class="font-semibold text-slate-800 truncate"><strong>{{ $cb->nama_ruangan }}</strong> &mdash; {{ $cb->nama_acara }}</span>
                                    <span class="font-mono text-amber-800 shrink-0 font-bold">{{ substr($cb->start_time, 0, 5) }}–{{ substr($cb->end_time, 0, 5) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- =============================================================
             7. INFORMASI KUNJUNGAN, JAM LAYANAN & AKSES CEPAT (UNTUK PUBLIK & PEGAWAI)
        ============================================================== --}}
        <section id="informasi" class="pub-card p-5 sm:p-6 pub-scroll-section">
            <div class="pub-grid-3">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Alamat Kantor</h4>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            Jl. Boulevard No. 1, Kel. Mokoau, Kec. Kambu, Kota Kendari, Sulawesi Tenggara 93231
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Jam Layanan PST &amp; PPID</h4>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            Senin–Kamis: <strong>08:00–15:30 WITA</strong> (Istirahat 12:00–13:00)<br>
                            Jumat: <strong>08:00–15:30 WITA</strong> (Istirahat 11:30–13:00)
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-100 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Portal &amp; Layanan Digital</h4>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            <a href="https://sultra.bps.go.id" target="_blank" rel="noopener"
                               class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-[11px] font-bold transition">
                                sultra.bps.go.id &nearr;
                            </a>
                            <a href="{{ route('login') }}"
                               class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-bold transition">
                                Portal Pegawai SSO &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    {{-- =================================================================
         FOOTER
    ================================================================== --}}
    <footer class="border-t border-slate-200/80 bg-white/90 py-4 mt-4">
        <div class="pub-container flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} <strong class="text-slate-800">SIKEREN</strong> &mdash; Badan Pusat Statistik Provinsi Sulawesi Tenggara</span>
            <span>Portal Informasi Publik &bull; Diperbarui otomatis setiap 5 menit</span>
        </div>
    </footer>

    {{-- =================================================================
         MODAL PRESENSI TAMU RAPAT (UNTUK TAMU DARI LUAR KANTOR / INSTANSI)
    ================================================================== --}}
    <div id="tamuModalBackdrop" class="pub-modal-backdrop" onclick="if(event.target===this) closeTamuModal()">
        <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Presensi Tamu Undangan Luar</h3>
                        <p class="text-[11px] text-slate-500">Khusus tamu / perwakilan instansi luar BPS</p>
                    </div>
                </div>
                <button type="button" onclick="closeTamuModal()" class="text-slate-400 hover:text-slate-700 p-1 text-lg font-bold cursor-pointer">&times;</button>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed">
                Masukkan <strong>ID Rapat</strong> yang tertera pada undangan atau pindai langsung <strong>QR Code Ruangan Rapat</strong> di lokasi kegiatan untuk mengisi daftar hadir tanpa login.
            </p>

            <form onsubmit="submitTamuRapat(event)" class="space-y-3">
                <div>
                    <label for="inputIdRapatTamu" class="block text-xs font-bold text-slate-700 mb-1">ID Rapat</label>
                    <input type="text" id="inputIdRapatTamu" required placeholder="Contoh: 165"
                           class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                </div>
                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" onclick="closeTamuModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-extrabold shadow-xs cursor-pointer">Buka Form Hadir &rarr;</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const el = document.getElementById('publicClockWita');
            if (!el) return;
            setInterval(function () {
                const now = new Date();
                const opts = { timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
                el.textContent = new Intl.DateTimeFormat('id-ID', opts).format(now).replace(/\./g, ':');
            }, 1000);
        })();

        function openTamuModal() {
            const m = document.getElementById('tamuModalBackdrop');
            if (m) {
                m.classList.add('open');
                setTimeout(() => {
                    const inp = document.getElementById('inputIdRapatTamu');
                    if (inp) inp.focus();
                }, 80);
            }
        }
        function closeTamuModal() {
            const m = document.getElementById('tamuModalBackdrop');
            if (m) m.classList.remove('open');
        }
        function submitTamuRapat(e) {
            e.preventDefault();
            const val = (document.getElementById('inputIdRapatTamu')?.value || '').trim();
            if (!val) return;
            window.location.href = "{{ url('daftarhadir') }}/" + encodeURIComponent(val) + "?tipe=eksternal";
        }

        // Auto-Rotator Maklumat, Visi, Misi, & BerAKHLAK (berjalan otomatis tiap 6.5 detik & berhenti saat kursor di atasnya)
        (function () {
            const container = document.getElementById('pubNarasiRotator');
            const progressBar = document.getElementById('pubRotatorProgressBar');
            if (!container) return;

            const panels = container.querySelectorAll('[data-slide-panel]');
            const tabs = container.querySelectorAll('.pub-rotator-tab');
            const total = panels.length;
            let currentIdx = 0;
            let isPaused = false;
            let timerId = null;

            function restartProgress() {
                if (!progressBar) return;
                progressBar.classList.remove('running');
                void progressBar.offsetWidth;
                progressBar.classList.add('running');
            }

            window.goNarasiSlide = function (idx) {
                currentIdx = ((idx % total) + total) % total;
                panels.forEach((p, i) => p.classList.toggle('active', i === currentIdx));
                tabs.forEach((t, i) => t.classList.toggle('active', i === currentIdx));
                restartProgress();
                resetTimer();
            };

            function resetTimer() {
                if (timerId) clearInterval(timerId);
                timerId = setInterval(function () {
                    if (!isPaused) {
                        window.goNarasiSlide(currentIdx + 1);
                    }
                }, 6500);
            }

            container.addEventListener('mouseenter', () => { isPaused = true; });
            container.addEventListener('mouseleave', () => { isPaused = false; });

            resetTimer();
        })();
    </script>
</body>
</html>
