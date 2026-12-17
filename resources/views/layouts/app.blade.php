<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sikeren - Sistem Kegiatan Terencana')</title>
    
    <!-- Favicon Resmi BPS -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/img/favicon-16x16.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/apple-icon.png') }}?v=2">
    
    <!-- Google Fonts (display=swap to prevent font popping) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Vite for Tailwind CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Custom Head Content -->
    @stack('styles')
    
    <!-- Instant Sidebar Pre-paint Script (Stops layout shift & jarring navbar flicker) -->
    <script>
        (function() {
            try {
                if (localStorage.getItem('sikeren_sidebar_collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    <style>
        [x-cloak] { display: none !important; }
        
        /* Spacing for FullCalendar Navigation and View Buttons */
        .fc .fc-toolbar-chunk {
            display: flex !important;
            align-items: center !important;
            gap: 0.375rem !important;
        }
        .fc .fc-button-group {
            display: inline-flex !important;
            gap: 0.375rem !important;
        }
        .fc .fc-button-group > .fc-button {
            margin: 0 !important;
            border-radius: 0.75rem !important;
        }
        
        /* Modern System Font Fallback to prevent font shift */
        body { 
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
        }

        /* Stable scrollbar gutter so page content does not jump horizontally on navigation */
        html {
            scrollbar-gutter: stable;
        }
        
        main#main-content {
            scrollbar-gutter: stable;
        }
        
        /* Completely hide scrollbars in sidebar while preserving scrolling capability */
        .sidebar-scroll {
            scrollbar-width: none !important;
            -ms-overflow-style: none !important;
        }
        .sidebar-scroll::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }

        /* =====================================================================
           ZERO-LAYOUT-SHIFT SIDEBAR RULES
           Enforces widths synchronously so the navbar never jitters/resizes on page load
        ====================================================================== */
        html.sidebar-collapsed aside#app-sidebar {
            width: 4.5rem !important; /* 72px */
        }
        html.sidebar-collapsed #app-sidebar .sidebar-text,
        html.sidebar-collapsed #app-sidebar .sidebar-heading,
        html.sidebar-collapsed #app-sidebar .sidebar-chevron {
            display: none !important;
        }
        html.sidebar-collapsed #app-sidebar .sidebar-divider {
            display: block !important;
        }
        html.sidebar-collapsed #app-sidebar .sidebar-nav-item {
            justify-content: center !important;
            padding: 0.625rem 0 !important;
        }
        html.sidebar-collapsed #app-sidebar .sidebar-nav-item svg {
            margin-right: 0 !important;
        }
        
        html:not(.sidebar-collapsed) aside#app-sidebar {
            width: 16rem !important; /* 256px - comfortable and spacious */
        }
        html:not(.sidebar-collapsed) #app-sidebar .sidebar-divider {
            display: none !important;
        }

        /* Sidebar Footer Responsive Rules */
        html.sidebar-collapsed #app-sidebar .sidebar-footer-full {
            display: none !important;
        }
        html.sidebar-collapsed #app-sidebar .sidebar-footer-mini {
            display: block !important;
        }
        html:not(.sidebar-collapsed) #app-sidebar .sidebar-footer-mini {
            display: none !important;
        }
        html:not(.sidebar-collapsed) #app-sidebar .sidebar-footer-full {
            display: block !important;
        }

        /* Smooth transition ONLY when user clicks toggle (never during page navigation) */
        aside#app-sidebar.sidebar-interactive {
            transition: width 220ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* =====================================================================
           MODERN SAAS SIDEBAR TYPOGRAPHY & INTERACTIVE STATES (Fluid, not stiff)
        ====================================================================== */
        #app-sidebar {
            background-color: #0f172a !important; /* Modern deep slate */
        }

        #app-sidebar .sidebar-heading {
            font-size: 10px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.08em !important;
            color: #64748b !important;
            line-height: 1rem !important;
            padding: 0 12px !important;
            margin-top: 18px !important;
            margin-bottom: 6px !important;
        }

        #app-sidebar a.sidebar-nav-item,
        #app-sidebar button.sidebar-nav-item {
            font-size: 13px !important;
            font-weight: 500 !important;
            line-height: 1.25rem !important;
            outline: none !important;
            color: #94a3b8 !important;
            transition: all 150ms cubic-bezier(0.4, 0, 0.2, 1) !important;
        }

        #app-sidebar a.sidebar-nav-item:hover,
        #app-sidebar button.sidebar-nav-item:hover {
            background-color: rgba(255, 255, 255, 0.06) !important;
            color: #f8fafc !important;
        }

        #app-sidebar a.sidebar-nav-item:hover svg,
        #app-sidebar button.sidebar-nav-item:hover svg {
            color: #93c5fd !important;
        }

        /* Clean standard active menu item (Seperti biasa, tanpa border lengkung ganda) */
        #app-sidebar a.sidebar-nav-item.sidebar-active,
        #app-sidebar button.sidebar-nav-item.sidebar-active {
            background-color: #2563eb !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            border: none !important;
            box-shadow: none !important;
        }
        #app-sidebar a.sidebar-nav-item.sidebar-active svg,
        #app-sidebar button.sidebar-nav-item.sidebar-active svg {
            color: #ffffff !important;
        }

        #app-sidebar button.sidebar-nav-item:focus,
        #app-sidebar button.sidebar-nav-item:focus-visible,
        #app-sidebar a.sidebar-nav-item:focus,
        #app-sidebar a.sidebar-nav-item:focus-visible {
            outline: none !important;
            box-shadow: none !important;
        }

        #app-sidebar .sidebar-text {
            font-size: 13px !important;
        }

        #app-sidebar .sidebar-subnav a {
            font-size: 12px !important;
            font-weight: 500 !important;
            line-height: 1.25rem !important;
            outline: none !important;
            color: #94a3b8 !important;
            transition: all 150ms ease !important;
        }
        #app-sidebar .sidebar-subnav a:hover {
            background-color: rgba(255, 255, 255, 0.05) !important;
            color: #f1f5f9 !important;
        }

        #app-sidebar .sidebar-subnav a span {
            font-size: 12px !important;
        }

        /* =====================================================================
           NAVBAR USER AVATAR BOX (Explicit styling to guarantee crisp display)
        ====================================================================== */
        .navbar-avatar-box {
            background-color: #eff6ff !important;
            border: 1.5px solid #bfdbfe !important;
            color: #1d4ed8 !important;
            font-weight: 800 !important;
            display: inline-flex;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
        }
        .group:hover .navbar-avatar-box {
            background-color: #dbeafe !important;
            border-color: #93c5fd !important;
            color: #1e40af !important;
        }
    </style>
</head>
<body class="text-slate-800 antialiased h-screen flex overflow-hidden bg-slate-50"
      x-data="{
          sidebarCollapsed: localStorage.getItem('sikeren_sidebar_collapsed') === 'true',
          isInteractive: false,
          toggleSidebar() {
              this.isInteractive = true;
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('sikeren_sidebar_collapsed', this.sidebarCollapsed);
              if (this.sidebarCollapsed) {
                  document.documentElement.classList.add('sidebar-collapsed');
              } else {
                  document.documentElement.classList.remove('sidebar-collapsed');
              }
          }
      }">
    
    <!-- =========================================================================
         SIDEBAR (Rock-solid width, zero layout shift)
    ========================================================================== -->
    <aside id="app-sidebar"
           :class="{ 'sidebar-interactive': isInteractive }"
           class="bg-slate-900 shadow-xl shrink-0 flex flex-col z-30 relative select-none">
        
        <!-- Sidebar Header (Fixed Height 16 = 64px) -->
        <div class="h-16 shrink-0 flex items-center px-3.5 border-b border-slate-800/80 bg-slate-950/40">
            <a href="/dashboard" class="flex items-center gap-2.5 group w-full overflow-hidden" :title="sidebarCollapsed ? 'siKeren Dashboard' : ''">
                <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0 p-1.5 group-hover:scale-105 transition-transform duration-200">
                    <img src="{{ asset('assets/img/logo-sikeren-k-white.png') }}?v=4" alt="Logo K siKeren"
                         class="w-full h-full object-contain drop-shadow-sm"
                         onerror="this.style.display='none'">
                </div>
                <div class="sidebar-text flex flex-col justify-center min-w-0">
                    <img src="{{ asset('assets/img/logo-sikeren-white.png') }}?v=4" alt="siKeren"
                         class="h-7 w-auto object-contain select-none" style="max-width: 130px; object-position: left center;">
                    <span class="text-[9.5px] font-semibold text-slate-400 tracking-wider uppercase leading-none mt-1">
                        BPS PROV SULTRA
                    </span>
                </div>
            </a>
        </div>
        
        <!-- Sidebar Nav Links -->
        <div id="sidebar-scroll-container" class="flex-1 overflow-y-auto py-3 px-2.5 space-y-1 sidebar-scroll">
            
            @php
                $currentRoute = request()->path();
                $isDashboard = $currentRoute == 'dashboard' || $currentRoute == '/';
                $isDaftar = $currentRoute == 'daftar_kegiatan' || $currentRoute == 'kelola-kegiatan' || $currentRoute == 'ketua-tim';
                $isSubKegiatan = str_starts_with($currentRoute, 'sub-kegiatan');
                $isKegiatanSaya = $currentRoute == 'kegiatan-saya' || $currentRoute == 'tugas-saya';
                $isRapat = $currentRoute == 'rapat';
                $isBooking = str_starts_with($currentRoute, 'booking-ruangan') || str_starts_with($currentRoute, 'booking_ruangan');
                $isTimeSchedule = str_starts_with($currentRoute, 'time-schedule') || str_starts_with($currentRoute, 'time_schedule');
                $isSurat = str_starts_with($currentRoute, 'surat-masuk') || str_starts_with($currentRoute, 'disposisi');
                $isBmn = $currentRoute == 'bmn' || $currentRoute == 'pemeliharaan_bmn';
                $isQr = $currentRoute == 'qr';
                $isReport = $currentRoute == 'report';
                $isAbsen = $currentRoute == 'absen-kantor';
                $isSimpati = str_starts_with($currentRoute, 'admin/simpati');
            @endphp

            <!-- Menu Group: Utama -->
            <p class="sidebar-heading px-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 mt-2 whitespace-nowrap">Utama</p>
            <div class="sidebar-divider my-1.5 border-t border-slate-800/80"></div>
            
            <a href="/dashboard"
               :title="sidebarCollapsed ? 'Dashboard' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isDashboard ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Dashboard</span>
            </a>
            
            <!-- Menu Group: Kegiatan & Proyek Tim -->
            <p class="sidebar-heading px-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 mt-4 whitespace-nowrap">Kegiatan & Proyek Tim</p>
            <div class="sidebar-divider my-1.5 border-t border-slate-800/80"></div>
            
            <!-- Kelola Kegiatan -->
            <a href="/daftar_kegiatan"
               :title="sidebarCollapsed ? 'Kelola Kegiatan' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isDaftar ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Kelola Kegiatan</span>
            </a>

            <!-- Agenda & Rapat PJ / Ketua Tim (Hanya tampil untuk PJ/Ketua Tim, Madya, Kepala BPS, Sekretaris, & Super Admin) -->
            @if(\App\Support\SsoAuth::check() && \App\Support\SsoAuth::user()->canAccessAgendaPj())
            <a href="{{ route('agenda.pj.index') }}"
               :title="sidebarCollapsed ? 'Agenda & Rapat PJ' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $currentRoute === 'agenda-pj' ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Agenda &amp; Rapat PJ</span>
            </a>
            @endif

            <!-- Sub Kegiatan -->
            <a href="/sub-kegiatan"
               :title="sidebarCollapsed ? 'Sub Kegiatan' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isSubKegiatan ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Sub Kegiatan</span>
            </a>

            <!-- Tugas Saya -->
            <a href="/tugas-saya"
               :title="sidebarCollapsed ? 'Tugas Saya' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isKegiatanSaya ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Tugas Saya</span>
            </a>

            <!-- Menu Group: Rapat & Sarpras -->
            <p class="sidebar-heading px-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 mt-4 whitespace-nowrap">Rapat & Sarpras</p>
            <div class="sidebar-divider my-1.5 border-t border-slate-800/80"></div>

            <!-- Agenda Rapat -->
            <a href="/rapat"
               :title="sidebarCollapsed ? 'Agenda Rapat' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isRapat ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Agenda Rapat</span>
            </a>

            <!-- Booking Ruangan & Zoom -->
            <a href="{{ route('booking-ruangan.index') }}"
               :title="sidebarCollapsed ? 'Booking Ruangan & Zoom' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isBooking ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Booking Ruangan & Zoom</span>
            </a>

            <!-- Time Schedule -->
            <a href="{{ route('time-schedule.index') }}"
               :title="sidebarCollapsed ? 'Time Schedule' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isTimeSchedule ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Time Schedule</span>
            </a>

            <!-- Menu Group: Persuratan & BMN -->
            <p class="sidebar-heading px-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 mt-4 whitespace-nowrap">Persuratan & BMN</p>
            <div class="sidebar-divider my-1.5 border-t border-slate-800/80"></div>
            
            <a href="{{ route('surat-masuk.index') }}"
               :title="sidebarCollapsed ? 'Surat Masuk & Disposisi' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isSurat ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Surat & Disposisi</span>
            </a>

            <a href="/bmn"
               :title="sidebarCollapsed ? 'BMN' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isBmn ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">BMN</span>
            </a>

            <!-- Menu Group: Presensi -->
            <p class="sidebar-heading px-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 mt-4 whitespace-nowrap">Presensi</p>
            <div class="sidebar-divider my-1.5 border-t border-slate-800/80"></div>
            
            <a href="/qr"
               :title="sidebarCollapsed ? 'QR Code' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isQr ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">QR Code</span>
            </a>
            <a href="/report"
               :title="sidebarCollapsed ? 'Report Presensi' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isReport ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Report Presensi</span>
            </a>
            <a href="/absen-kantor"
               :title="sidebarCollapsed ? 'Presensi' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px] {{ $isAbsen ? 'sidebar-active' : '' }}">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Presensi</span>
            </a>
            <a href="{{ route('publik.index') }}"
               target="_blank"
               :title="sidebarCollapsed ? 'Halaman Publik' : ''"
               class="sidebar-nav-item flex items-center px-3 py-2 rounded-xl text-[13px]">
                <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="sidebar-text whitespace-nowrap overflow-hidden text-ellipsis">Halaman Publik</span>
            </a>
            
            <!-- Menu Group: Sistem & Integrasi -->
            @if(\App\Support\SsoAuth::check() && \App\Support\SsoAuth::user()->canAccessSimpati())
            @php
                $u = \App\Support\SsoAuth::user();
                $isSuperAdmin = \App\Support\SimpatiRoles::isSuperAdmin($u);
                $canManageSimpatiAdmins = \App\Support\SimpatiRoles::canManageAdmins($u);
                $canManageSdm = \App\Support\SimpatiRoles::canManageSdm($u);
                $canManageRuangan = \App\Support\SimpatiRoles::canManageRuangan($u);
                $canManageZoom = \App\Support\SimpatiRoles::canManageZoom($u);
                $manageableGrups = \App\Support\SimpatiRoles::manageableGrups($u);
                $activeRouteName = request()->route() ? request()->route()->getName() : '';
                $currentGrup = request('grup') ?: request('tab');
                $simpatiOpen = str_starts_with((string) $activeRouteName, 'simpati')
                    || str_starts_with((string) $activeRouteName, 'admin.pakaian')
                    || $activeRouteName === 'pegawai.qr.directory';

                $simpatiSub = [];

                if ($isSuperAdmin) {
                    // Super Admin (Fatchur Rochman, Muhammad Rizal Karim, Administrator): akses penuh semua menu SIMPATI
                    $simpatiSub[] = ['route' => 'simpati.dashboard', 'params' => [], 'label' => 'Dashboard'];
                    $simpatiSub[] = ['route' => 'simpati.petugas.index', 'params' => ['tab' => 'pst'], 'label' => 'Petugas Layanan'];
                    $simpatiSub[] = ['route' => 'simpati.jadwal.index', 'params' => ['grup' => 'pst'], 'label' => 'Jadwal Layanan PST'];
                    $simpatiSub[] = ['route' => 'simpati.upacara.index', 'params' => [], 'label' => 'Petugas Upacara'];
                    $simpatiSub[] = ['route' => 'simpati.jadwal.index', 'params' => [], 'label' => 'Kelola Jadwal'];
                    $simpatiSub[] = ['route' => 'simpati.jadwal.rekap', 'params' => [], 'label' => 'Rekap Kehadiran'];
                    $simpatiSub[] = ['route' => 'admin.pakaian.index', 'params' => [], 'label' => 'Pakaian Dinas & Hari Besar'];
                    $simpatiSub[] = ['route' => 'pegawai.qr.directory', 'params' => [], 'label' => 'Link & QR Pegawai'];
                    if ($canManageSimpatiAdmins) {
                        $simpatiSub[] = ['route' => 'simpati.admins.index', 'params' => [], 'label' => 'Kelola Admin'];
                    }
                    $simpatiSub[] = ['route' => 'simpati.index', 'params' => [], 'label' => 'Integrasi SIMPATI'];
                } else {
                    // Admin per bidang (strict sesuai role yang dipegang)
                    if (!empty($manageableGrups)) {
                        foreach ($manageableGrups as $gKey) {
                            $gUp = strtoupper($gKey);
                            $simpatiSub[] = ['route' => 'simpati.petugas.index', 'params' => ['tab' => $gKey], 'label' => 'Petugas ' . $gUp];
                            $simpatiSub[] = ['route' => 'simpati.jadwal.index', 'params' => ['grup' => $gKey], 'label' => 'Jadwal ' . $gUp];
                            $simpatiSub[] = ['route' => 'simpati.jadwal.rekap', 'params' => ['grup' => $gKey], 'label' => 'Rekap ' . $gUp];
                        }
                    }
                    if ($canManageSdm) {
                        $simpatiSub[] = ['route' => 'simpati.upacara.index', 'params' => [], 'label' => 'Petugas Upacara'];
                        $simpatiSub[] = ['route' => 'admin.pakaian.index', 'params' => [], 'label' => 'Pakaian Dinas & Hari Besar'];
                        $simpatiSub[] = ['route' => 'pegawai.qr.directory', 'params' => [], 'label' => 'Link & QR Pegawai'];
                    }
                    if ($canManageRuangan || $canManageZoom) {
                        $simpatiSub[] = [
                            'route' => 'booking-ruangan.index',
                            'params' => [],
                            'label' => ($canManageRuangan && $canManageZoom) ? 'Ruangan & Zoom' : ($canManageRuangan ? 'Kelola Ruangan' : 'Kelola Zoom'),
                        ];
                    }
                    if (\App\Support\SimpatiRoles::isSekretaris($u)) {
                        $simpatiSub[] = [
                            'route' => 'time-schedule.index',
                            'params' => [],
                            'label' => 'Agenda Kepala BPS',
                        ];
                    }
                    if (empty($simpatiSub)) {
                        $simpatiSub[] = ['route' => 'simpati.dashboard', 'params' => [], 'label' => 'Dashboard'];
                    }
                }
            @endphp
            <p class="sidebar-heading px-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 mt-4 whitespace-nowrap">Administrasi &amp; Sistem</p>
            <div class="sidebar-divider my-1.5 border-t border-slate-800/80"></div>

            <div x-data="{
                    simpatiOpen: {{ $simpatiOpen ? 'true' : 'false' }},
                    scrollAdminToEnd() {
                        const doScroll = () => {
                            const nav = document.getElementById('sidebar-scroll-container');
                            if (nav) {
                                nav.scrollTo({ top: nav.scrollHeight, behavior: 'smooth' });
                            }
                            if (this.$refs.adminSubnavEnd) {
                                this.$refs.adminSubnavEnd.scrollIntoView({ behavior: 'smooth', block: 'end' });
                            }
                        };
                        this.$nextTick(() => {
                            doScroll();
                            setTimeout(doScroll, 120);
                        });
                    },
                    toggleAdminMenu() {
                        if (sidebarCollapsed) {
                            toggleSidebar();
                            this.simpatiOpen = true;
                            setTimeout(() => this.scrollAdminToEnd(), 240);
                        } else {
                            this.simpatiOpen = !this.simpatiOpen;
                            if (this.simpatiOpen) {
                                this.scrollAdminToEnd();
                            }
                        }
                    }
                 }"
                 x-init="if (simpatiOpen && !sidebarCollapsed) { setTimeout(() => scrollAdminToEnd(), 120); }">
                <button type="button"
                        @click="toggleAdminMenu()"
                        :title="sidebarCollapsed ? 'Admin' : ''"
                        class="sidebar-nav-item w-full flex items-center px-3 py-2 rounded-xl text-[13px] {{ $simpatiOpen ? 'sidebar-active' : '' }} focus:outline-none">
                    <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span class="sidebar-text flex-1 text-left whitespace-nowrap">Admin</span>
                    <svg class="sidebar-chevron w-3.5 h-3.5 transition-transform duration-200 shrink-0" :class="simpatiOpen ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </button>
                <div x-show="simpatiOpen && !sidebarCollapsed" x-cloak class="sidebar-subnav mt-1 ml-3 space-y-0.5 border-l border-slate-800 pl-2.5">
                    @foreach($simpatiSub as $sub)
                        @php
                            $isSubActive = ($activeRouteName === $sub['route']);
                            if (isset($sub['params']['grup'])) {
                                $isSubActive = $isSubActive && ($currentGrup === $sub['params']['grup']);
                            } elseif (isset($sub['params']['tab'])) {
                                $isSubActive = $isSubActive && ($currentGrup === $sub['params']['tab'] || ($isSuperAdmin && empty($currentGrup)));
                            } elseif ($sub['route'] === 'simpati.jadwal.index' && $currentGrup === 'pst') {
                                $isSubActive = false;
                            }
                        @endphp
                        <a href="{{ route($sub['route'], $sub['params'] ?? []) }}"
                           class="flex items-center px-2.5 py-1.5 rounded-lg text-xs {{ $isSubActive ? 'bg-blue-600 text-white font-semibold' : 'text-slate-400 hover:bg-slate-800 hover:text-white font-medium' }}">
                            <span class="w-1.5 h-1.5 rounded-full mr-2.5 shrink-0 {{ $isSubActive ? 'bg-white shadow-sm' : 'bg-slate-600' }}"></span>
                            <span class="whitespace-nowrap">{{ $sub['label'] }}</span>
                        </a>
                    @endforeach
                    <span x-ref="adminSubnavEnd" class="block h-1"></span>
                </div>
            </div>
            @endif

        </div>

        <!-- Sidebar Footer: Copyright (Konsisten dengan Identitas Resmi BPS Sultra) -->
        <div class="sidebar-footer shrink-0 py-3 px-3 border-t border-slate-800/80 bg-slate-950/60 select-none">
            <div class="sidebar-footer-full text-center">
                <p class="text-[11px] font-semibold text-slate-300 tracking-tight leading-snug">
                    &copy; {{ date('Y') }} SIKEREN
                </p>
                <p class="text-[10px] text-slate-400 font-medium">BPS Provinsi Sulawesi Tenggara</p>
            </div>
            <div class="sidebar-footer-mini hidden text-center" title="&copy; {{ date('Y') }} SIKEREN • BPS Provinsi Sulawesi Tenggara">
                <span class="text-xs font-bold text-slate-500">&copy;</span>
            </div>
        </div>
    </aside>

    <!-- =========================================================================
         MAIN CONTENT WRAPPER
    ========================================================================== -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden min-w-0">
        
        <!-- =====================================================================
             TOP NAVBAR (Fixed Height 16 = 64px, Zero Layout Shift)
        ====================================================================== -->
        <header class="h-16 shrink-0 bg-white shadow-2xs border-b border-slate-200/80 flex items-center justify-between px-4 sm:px-6 z-20 select-none">
            
            <!-- Left: Toggle & Breadcrumb / Page Title (shrink-0 to prevent jumping) -->
            <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                <!-- Toggle Button for Sidebar in Top Navbar -->
                <button @click="toggleSidebar()" type="button"
                        class="p-2 -ml-1 rounded-xl text-slate-500 hover:text-blue-600 hover:bg-slate-100 transition-colors focus:outline-none shrink-0"
                        :title="sidebarCollapsed ? 'Perbesar Sidebar' : 'Perkecil Sidebar'">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Page Context (Clean single line, no giant duplicate H1) -->
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-slate-400 hidden sm:inline">Sikeren</span>
                    <svg class="w-3 h-3 text-slate-300 hidden sm:inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <span class="text-sm font-bold text-slate-800 tracking-tight">@yield('header_title', 'Dashboard')</span>
                </div>
            </div>

            <!-- Right Utility Controls (shrink-0 to prevent layout wrap) -->
            <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                
                <!-- Live Date Indicator (xl screens - Default Bahasa Indonesia) -->
                <div class="hidden xl:flex items-center gap-1.5 text-xs text-slate-600 bg-slate-50 border border-slate-200/80 px-3 py-1.5 rounded-xl font-semibold shrink-0 shadow-2xs">
                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                </div>

                @php
                    $roleTesterUser = \App\Support\SsoAuth::user();
                    $canSwitchTestRole = \App\Support\SimpatiRoles::isTesterAccount($roleTesterUser);
                    $activeTestRoleKey = \App\Support\SimpatiRoles::activeTestRole($roleTesterUser);
                    $activeTestRoleLabel = $activeTestRoleKey ? (\App\Support\SimpatiRoles::TEST_ROLES[$activeTestRoleKey] ?? $activeTestRoleKey) : 'Mode Asli';
                @endphp
                @if($canSwitchTestRole)
                <!-- =====================================================
                    MODE UJI ROLE (KHUSUS AKUN TESTER / SUPER ADMIN)
                ====================================================== -->
                <div class="relative shrink-0" x-data="{ roleOpen: false }">
                    <button @click="roleOpen = !roleOpen"
                            type="button"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition focus:outline-none cursor-pointer"
                            style="{{ $activeTestRoleKey ? 'background:#fef3c7;border:1px solid #f59e0b;color:#92400e;' : 'background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;' }}"
                            title="Ganti Role untuk Uji Coba Hak Akses">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        <span class="inline max-w-[140px] truncate">{{ $activeTestRoleKey ? $activeTestRoleLabel : 'Uji Role' }}</span>
                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="roleOpen"
                         @click.away="roleOpen = false"
                         x-cloak
                         class="absolute right-0 mt-2.5 w-72 bg-white rounded-2xl shadow-2xl border border-slate-200 p-2 z-50">
                        <div class="px-3 py-2 border-b border-slate-100 mb-1">
                            <p class="text-xs font-extrabold text-slate-800">Mode Uji Role (Tester)</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">Uji semua role admin &amp; agenda langsung dari akun Anda.</p>
                        </div>
                        <div class="max-h-72 overflow-y-auto space-y-0.5 py-1">
                            @foreach(\App\Support\SimpatiRoles::TEST_ROLES as $rKey => $rLabel)
                                <form action="{{ route('sso.switch_role') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role" value="{{ $rKey }}">
                                    <button type="submit"
                                            class="w-full text-left flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs transition cursor-pointer"
                                            style="{{ $activeTestRoleKey === $rKey ? 'background:#eff6ff;color:#1d4ed8;font-weight:700;' : 'color:#334155;font-weight:500;' }}">
                                        <span class="truncate">{{ $rLabel }}</span>
                                        @if($activeTestRoleKey === $rKey)
                                            <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded" style="background:#dbeafe;color:#1e40af;">Aktif</span>
                                        @endif
                                    </button>
                                </form>
                            @endforeach
                        </div>
                        @if($activeTestRoleKey)
                            <div class="pt-1.5 mt-1 border-t border-slate-100">
                                <form action="{{ route('sso.switch_role') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role" value="reset">
                                    <button type="submit"
                                            class="w-full text-center py-2 px-3 rounded-xl text-xs font-bold cursor-pointer transition"
                                            style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;">
                                        Reset ke Mode Asli
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                <!-- =====================================================
                    NOTIFICATIONS DROPDOWN (Professional Container)
                ====================================================== -->
                <div class="relative shrink-0" x-data="{
                    notifOpen: false,
                    unreadCount: {{ (int)($jumlah_notif ?? 0) }},
                    markingAll: false,
                    cleared: false,
                    async markAllRead() {
                        if (this.markingAll) return;
                        this.markingAll = true;
                        try {
                            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '{{ csrf_token() }}';
                            const res = await fetch('{{ route('notification.markAllRead', [], false) }}', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': token,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                },
                                credentials: 'same-origin'
                            });
                            if (res.ok) {
                                this.unreadCount = 0;
                                this.cleared = true;
                            } else if (this.$refs.markAllForm) {
                                this.$refs.markAllForm.submit();
                            }
                        } catch (e) {
                            if (this.$refs.markAllForm) {
                                this.$refs.markAllForm.submit();
                            }
                        } finally {
                            this.markingAll = false;
                        }
                    }
                }">

                    {{-- Tombol Lonceng dengan Container Modern --}}
                    <button @click="notifOpen = !notifOpen"
                            type="button"
                            class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/90 text-slate-600 hover:text-blue-600 transition flex items-center justify-center focus:outline-none shrink-0"
                            title="Notifikasi">
                        
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                            </path>
                        </svg>

                        {{-- Badge Notifikasi --}}
                        <span x-show="unreadCount > 0" x-cloak class="absolute -top-1 -right-1 flex h-4 w-4">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-4 w-4 bg-rose-500 text-[9px] text-white font-extrabold items-center justify-center shadow-xs"
                                  x-text="unreadCount > 9 ? '9+' : unreadCount">
                                {{ ($jumlah_notif ?? 0) > 9 ? '9+' : ($jumlah_notif ?? 0) }}
                            </span>
                        </span>

                    </button>

                    {{-- Menu Pop-up Daftar Notifikasi --}}
                    <div x-show="notifOpen"
                         @click.away="notifOpen = false"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                         class="absolute right-0 mt-3 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-100 p-4 z-50">

                        {{-- Header Notifikasi --}}
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 px-1">
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm">Notifikasi Masuk</h4>
                                <span class="text-[11px] font-semibold text-blue-600" x-text="unreadCount + ' Belum Dibaca'">
                                    {{ $jumlah_notif ?? 0 }} Belum Dibaca
                                </span>
                            </div>
                            <form x-ref="markAllForm" x-show="unreadCount > 0" action="{{ route('notification.markAllRead', [], false) }}" method="POST" class="inline" @submit.prevent="markAllRead()">
                                @csrf
                                <button type="submit" :disabled="markingAll" class="text-[11px] font-bold text-slate-500 hover:text-blue-600 transition cursor-pointer disabled:opacity-50">
                                    <span x-text="markingAll ? 'Memproses...' : 'Tandai Semua Dibaca'">Tandai Semua Dibaca</span>
                                </button>
                            </form>
                        </div>

                        {{-- Isi Notifikasi --}}
                        <div class="mt-2 space-y-1.5 max-h-80 overflow-y-auto">

                            <div x-show="!cleared">
                                @forelse($notifications ?? [] as $notif)
                                    @php
                                        $nData = is_array($notif->data) ? $notif->data : (json_decode($notif->data ?? '{}', true) ?: []);
                                        $nJudul = $nData['judul'] ?? ($notif->judul ?? 'Pemberitahuan');
                                        $nPesan = $nData['pesan'] ?? ($notif->pesan ?? '-');
                                        $nUrl   = route('notification.read', $notif->id);
                                        $isUnread = is_null($notif->read_at);
                                    @endphp

                                    @php
                                        $isPakaianNotif = ($notif->type === 'App\Notifications\InformasiPakaianNotification')
                                            || stripos($nJudul, 'pakaian') !== false
                                            || stripos($nJudul, 'seragam') !== false
                                            || stripos($nJudul, 'korpri') !== false
                                            || stripos($nJudul, 'batik') !== false;
                                        $isPstClaimNotif = ($notif->type === 'App\Notifications\PstPenggantiRequestNotification')
                                            || (($nData['action_type'] ?? '') === 'claim_pst_pengganti');
                                        $isPstReplaceInfoNotif = in_array($notif->type, [
                                            'App\Notifications\PstPenggantiAssignedNotification',
                                            'App\Notifications\PstPenggantiConfirmedNotification',
                                            'App\Notifications\PstPenggantiInfoNotification',
                                        ], true) || stripos($nJudul, 'pengganti') !== false || stripos($nJudul, 'pergantian') !== false;
                                        $claimJadwalId = $nData['jadwal_id'] ?? null;
                                    @endphp

                                    @if($isPstClaimNotif && $claimJadwalId)
                                        <button type="button"
                                                @click="notifOpen = false; window.openPstClaimPopup({{ (int)$claimJadwalId }}, '{{ $notif->id }}')"
                                                class="w-full text-left flex items-start gap-3 p-2.5 rounded-xl hover:bg-purple-50 transition-colors {{ $isUnread ? 'bg-purple-50/70 border border-purple-200/70' : '' }} cursor-pointer">
                                            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5 shadow-2xs" style="background-color: #7c3aed; color: #ffffff;" title="Permintaan Pengganti PST">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                                </svg>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $nJudul }}</p>
                                                </div>
                                                <p class="text-xs text-slate-600 mt-0.5 line-clamp-2 leading-relaxed">{{ $nPesan }}</p>
                                                <div class="flex items-center justify-between gap-2 mt-1.5">
                                                    <span class="text-[10px] text-slate-400 font-medium">
                                                        {{ \Carbon\Carbon::parse($notif->created_at)->diffForHumans() }}
                                                    </span>
                                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold" style="background-color: #ede9fe; color: #6d28d9;">
                                                        Konfirmasi Gantikan &rarr;
                                                    </span>
                                                </div>
                                            </div>
                                            @if($isUnread)
                                                <span class="w-2 h-2 rounded-full bg-purple-600 mt-2 shrink-0" title="Belum dibaca"></span>
                                            @endif
                                        </button>
                                    @else
                                    <a href="{{ $nUrl }}"
                                       class="flex items-start gap-3 p-2.5 rounded-xl hover:bg-slate-50 transition-colors {{ $isUnread ? ($isPakaianNotif ? 'bg-amber-50/60' : ($isPstReplaceInfoNotif ? 'bg-purple-50/60' : 'bg-blue-50/50')) : '' }}">
                                        
                                        @if($isPakaianNotif)
                                            <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-amber-500 to-yellow-400 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-2xs" title="Pemberitahuan Pakaian Dinas">
                                                {{-- Ikon Khusus Pakaian Dinas / Seragam BPS --}}
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4.5v2.25M15 4.5v2.25M3.75 8.25L7.5 4.5h9l3.75 3.75-2.25 3.75-2.25-1.5v9.75H8.25v-9.75l-2.25 1.5L3.75 8.25z"/>
                                                </svg>
                                            </div>
                                        @elseif($isPstReplaceInfoNotif)
                                            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5 shadow-2xs" style="background-color: #7c3aed; color: #ffffff;" title="Pergantian Petugas PST">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                                </svg>
                                            </div>
                                        @else
                                            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 mt-0.5">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </div>
                                        @endif

                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold text-slate-900 truncate">{{ $nJudul }}</p>
                                            <p class="text-xs text-slate-600 mt-0.5 line-clamp-2 leading-relaxed">{{ $nPesan }}</p>
                                            <span class="text-[10px] text-slate-400 mt-1 block font-medium">
                                                {{ \Carbon\Carbon::parse($notif->created_at)->diffForHumans() }}
                                            </span>
                                        </div>

                                        @if($isUnread)
                                            <span class="w-2 h-2 rounded-full bg-blue-500 mt-2 shrink-0" title="Belum dibaca"></span>
                                        @endif

                                    </a>
                                    @endif

                                @empty

                                    <div class="py-8 text-center text-slate-400">
                                        <div class="w-10 h-10 rounded-xl bg-slate-50 flex items-center justify-center mx-auto mb-2 text-slate-300">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                            </svg>
                                        </div>
                                        <p class="text-xs font-medium">Tidak ada notifikasi baru</p>
                                    </div>

                                @endforelse
                            </div>

                            <div x-show="cleared" x-cloak class="py-8 text-center text-slate-400">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 flex items-center justify-center mx-auto mb-2 text-emerald-500">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-semibold text-slate-600">Semua notifikasi telah dibaca</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Tidak ada notifikasi baru</p>
                            </div>

                        </div>

                    </div>

                </div>
                
                <!-- Divider -->
                <div class="h-6 w-px bg-slate-200 shrink-0"></div>

                <!-- =====================================================
                    PROFESSIONAL USER PROFILE PILL & DROPDOWN MENU
                ====================================================== -->
                <div class="relative shrink-0" x-data="{ userMenuOpen: false }">
                    <button @click="userMenuOpen = !userMenuOpen"
                            type="button"
                            class="flex items-center gap-2.5 p-1 sm:p-1.5 sm:pr-2.5 rounded-xl hover:bg-slate-100/90 transition-all border border-transparent hover:border-slate-200 focus:outline-none group shrink-0">
                        
                        <!-- Foto Profil (Kustom unggahan sendiri -> SSO BPS -> Avatar default bersih) -->
                        @php
                            $navSsoFoto = \App\Support\SsoAuth::avatarUrl();
                            $navDisplayName = session('sso_user.nama') ?: (\App\Support\SsoAuth::user()->nama_lengkap ?? 'User');
                            $navDisplayRole = session('sso_user.jabatan') ?: (\App\Support\SsoAuth::user()->role_label ?: 'Pegawai BPS');
                            $navFallbackFoto = \App\Support\SsoAuth::defaultAvatarDataUri();
                        @endphp
                        <img src="{{ $navSsoFoto }}"
                             alt="{{ $navDisplayName }}"
                             referrerpolicy="no-referrer"
                             onerror="if(this.src !== '{{ $navFallbackFoto }}'){ this.src = '{{ $navFallbackFoto }}'; }"
                             class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl object-cover border border-slate-200 shadow-2xs shrink-0"
                             style="width: 36px; height: 36px; object-fit: cover; border-radius: 0.75rem;">

                        <!-- Info Pegawai: Nama & Jabatan (dari Session SSO / Auth) -->
                        <div class="hidden sm:flex flex-col text-left leading-tight shrink-0">
                            <span class="text-xs font-bold text-slate-800 group-hover:text-blue-600 transition truncate max-w-[150px]">
                                {{ $navDisplayName }}
                            </span>
                            <span class="text-[10px] font-medium text-slate-500 mt-0.5 truncate max-w-[150px]">
                                {{ $navDisplayRole }}
                            </span>
                        </div>

                        <!-- Dropdown Chevron -->
                        <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-slate-600 transition-transform duration-200 shrink-0 ml-0.5"
                             :class="userMenuOpen ? 'rotate-180' : ''"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Profile Dropdown Menu Card -->
                    <div x-show="userMenuOpen"
                         @click.away="userMenuOpen = false"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                         class="absolute right-0 mt-2.5 w-64 bg-white rounded-2xl shadow-xl border border-slate-100 p-2 z-50">
                        
                        <!-- Header Detail Akun -->
                        <div class="p-3 border-b border-slate-100 bg-slate-50/70 rounded-xl mb-1 flex items-center gap-3">
                            <img src="{{ $navSsoFoto }}"
                                 alt="{{ $navDisplayName }}"
                                 referrerpolicy="no-referrer"
                                 onerror="if(this.src !== '{{ $navFallbackFoto }}'){ this.src = '{{ $navFallbackFoto }}'; }"
                                 class="w-10 h-10 rounded-xl object-cover border border-slate-200 shadow-2xs shrink-0"
                                 style="width: 40px; height: 40px; object-fit: cover; border-radius: 0.75rem;">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ \App\Support\SsoAuth::user()->nama_lengkap }}</p>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ \App\Support\SsoAuth::user()->email ?: (\App\Support\SsoAuth::user()->username . '@bps.go.id') }}</p>
                                <div class="flex items-center gap-1.5 mt-1.5 pt-1 border-t border-slate-200/60 text-[10px] text-slate-500 flex-wrap">
                                    <span class="px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-700 font-bold border border-blue-100">
                                        {{ \App\Support\SsoAuth::user()->role_label ?: 'Pegawai BPS' }}
                                    </span>
                                    @if(\App\Support\SsoAuth::user()->niplama)
                                        <span class="font-mono text-slate-400">NIP: {{ \App\Support\SsoAuth::user()->niplama }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Menu Pintasan Cepat -->
                        <div class="py-1 space-y-0.5">
                            <a href="{{ route('sso.account') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-blue-700 hover:bg-blue-50 transition">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>Profil, Foto &amp; Token SSO</span>
                            </a>
                            <a href="/tugas-saya" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>Tugas & Profil Saya</span>
                            </a>
                            <a href="/absen-kantor" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Riwayat Presensi</span>
                            </a>
                            @if(\App\Support\SsoAuth::check() && \App\Support\SsoAuth::user()->canAccessSimpati())
                            <a href="{{ route('simpati.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Dashboard SIMPATI</span>
                            </a>
                            @endif
                        </div>

                        <!-- Tombol Logout -->
                        <div class="pt-1.5 border-t border-slate-100 mt-1">
                            <a href="{{ route('actionlogout') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                <div class="w-6 h-6 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                </div>
                                <span class="font-bold">Keluar (Logout)</span>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </header>

        <!-- Main Content (Padding responsif dan luas) -->
        <main id="main-content" class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-4 sm:p-6">
            <div class="max-w-7xl mx-auto">
                @if(!empty($canSwitchTestRole) && !empty($activeTestRoleKey))
                    <div class="mb-4 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-3"
                         style="background:#fffbeb;border:1px solid #fcd34d;color:#92400e;">
                        <div class="flex items-center gap-2 text-xs sm:text-sm font-semibold">
                            <svg class="w-4 h-4 shrink-0" style="color:#d97706;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                            <span>Mode Uji Role Aktif: <strong>{{ $activeTestRoleLabel }}</strong> — hak akses &amp; menu sedang disimulasikan sesuai role ini.</span>
                        </div>
                        <form action="{{ route('sso.switch_role') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="role" value="reset">
                            <button type="submit" class="px-3 py-1 rounded-lg text-xs font-bold cursor-pointer" style="background:#ffffff;border:1px solid #f59e0b;color:#92400e;">
                                Reset ke Mode Asli
                            </button>
                        </form>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        window.confirmAction = function(options) {
            var title = options.title || 'Konfirmasi';
            var text = options.text || 'Apakah anda yakin ingin menghapus data ini?';
            var icon = options.icon || 'warning';
            var confirmButtonText = options.confirmButtonText || 'Ya, Hapus';
            var cancelButtonText = options.cancelButtonText || 'Batal';
            var formId = options.formId || null;
            var onConfirm = options.onConfirm || null;

            if (window.Swal) {
                Swal.fire({
                    title: title,
                    text: text,
                    icon: icon,
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: confirmButtonText,
                    cancelButtonText: cancelButtonText,
                    reverseButtons: true,
                    focusCancel: true,
                    customClass: {
                        popup: 'rounded-2xl shadow-xl',
                        confirmButton: 'rounded-xl text-xs font-bold px-4 py-2.5',
                        cancelButton: 'rounded-xl text-xs font-semibold px-4 py-2.5'
                    }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        if (formId) {
                            var formEl = document.getElementById(formId);
                            if (formEl) formEl.submit();
                        } else if (typeof onConfirm === 'function') {
                            onConfirm();
                        }
                    }
                });
            } else {
                if (confirm(text)) {
                    if (formId) {
                        var formEl = document.getElementById(formId);
                        if (formEl) formEl.submit();
                    } else if (typeof onConfirm === 'function') {
                        onConfirm();
                    }
                }
            }
        };

        // Pop-up Konfirmasi Klaim Pengganti Petugas PST (Siapa Cepat Dia Dapat)
        window.openPstClaimPopup = async function(jadwalId, notifId) {
            if (!jadwalId) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            if (window.Swal) {
                Swal.fire({
                    title: 'Memeriksa Ketersediaan Slot...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
            }

            try {
                const res = await fetch('/api/simpati/jadwal/' + jadwalId + '/claim-status', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                const data = await res.json();

                if (!res.ok || !data.success) {
                    return Swal.fire({
                        icon: 'error',
                        title: 'Gagal Memuat Data',
                        text: data.message || 'Jadwal tidak ditemukan.'
                    });
                }

                if (!data.available) {
                    return Swal.fire({
                        icon: 'info',
                        title: 'Slot Pengganti Sudah Diisi',
                        html: '<div class="text-left text-sm space-y-1.5 bg-amber-50 border border-amber-200 rounded-xl p-3">'
                            + '<p><strong>Petugas Berhalangan:</strong> ' + (data.nama_asal || '-') + '</p>'
                            + '<p><strong>Tanggal / Sesi:</strong> ' + (data.tanggal || '-') + ' • ' + (data.sesi || '-') + '</p>'
                            + '<p class="text-amber-800 font-bold pt-1">Sudah digantikan oleh: ' + (data.pengganti_nama || 'Petugas lain') + '</p>'
                            + '</div><p class="text-xs text-slate-500 mt-3">Slot ini sudah terisi lebih dulu sehingga tidak dapat diambil lagi.</p>',
                        confirmButtonText: 'Tutup',
                        confirmButtonColor: '#2563eb'
                    });
                }

                if (!data.can_claim) {
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Tidak Dapat Mengambil Slot',
                        text: data.reason_blocked || 'Anda tidak memenuhi syarat menggantikan jadwal ini.',
                        confirmButtonText: 'Mengerti',
                        confirmButtonColor: '#64748b'
                    });
                }

                const badgeColor = data.is_frontliner ? '#7c3aed' : '#2563eb';
                const confirmRes = await Swal.fire({
                    title: 'Bersedia Menggantikan Tugas PST?',
                    html: '<div class="text-left text-xs space-y-2 bg-slate-50 border border-slate-200 rounded-xl p-3.5">'
                        + '<div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">'
                        + '<span class="font-bold text-slate-500 uppercase">Kategori</span>'
                        + '<span class="px-2 py-0.5 rounded-md font-extrabold text-white" style="background:' + badgeColor + '">' + (data.kategori || 'Petugas PST') + '</span>'
                        + '</div>'
                        + '<p><strong>Petugas Berhalangan:</strong> ' + (data.nama_asal || '-') + '</p>'
                        + '<p><strong>Tanggal:</strong> ' + (data.tanggal || '-') + '</p>'
                        + '<p><strong>Sesi:</strong> ' + (data.sesi || '-') + '</p>'
                        + '<p><strong>Keterangan:</strong> ' + (data.alasan || 'Berhalangan hadir') + '</p>'
                        + '</div>'
                        + '<p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 mt-3 font-semibold">'
                        + 'Sistem Siapa Cepat Dia Dapat: Jika Anda menekan Ya, nama Anda akan langsung tampil di Dashboard Pelayanan PST hari ini.'
                        + '</p>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Saya Bersedia Menggantikan',
                    cancelButtonText: 'Tidak Bisa',
                    confirmButtonColor: '#059669',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true
                });

                if (confirmRes.isConfirmed) {
                    Swal.fire({ title: 'Memproses Penggantian...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                    const claimRes = await fetch('/api/simpati/jadwal/' + jadwalId + '/claim', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ notification_id: notifId || null })
                    });
                    const claimData = await claimRes.json();
                    if (claimRes.ok && claimData.success) {
                        await Swal.fire({
                            icon: 'success',
                            title: 'Berhasil Menggantikan!',
                            text: claimData.message,
                            confirmButtonColor: '#059669'
                        });
                        window.location.href = '/dashboard';
                    } else {
                        Swal.fire({
                            icon: claimData.already_filled ? 'info' : 'error',
                            title: claimData.already_filled ? 'Sudah Diisi Rekan Lain' : 'Gagal Menggantikan',
                            text: claimData.message || 'Tidak dapat memproses klaim pengganti.',
                            confirmButtonColor: '#2563eb'
                        });
                    }
                }
            } catch (err) {
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Terjadi Kesalahan', text: 'Gagal menghubungi server.' });
                }
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            const params = new URLSearchParams(window.location.search);
            const claimId = params.get('claim_pst');
            if (claimId) {
                window.openPstClaimPopup(claimId, null);
            }
        });
    </script>
    @stack('scripts')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</body>
</html>
