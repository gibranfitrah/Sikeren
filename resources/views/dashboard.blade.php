@extends('layouts.app')



@section('title', 'Dashboard - Sikeren')

@section('header_title', 'Dashboard')



@push('styles')

<!-- FullCalendar CSS -->

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">

<style>

    /* FullCalendar Customizations */

    .fc .fc-toolbar-title {

        font-size: 1.15rem !important;

        font-weight: 700 !important;

        color: #0f172a !important;

    }

    .fc .fc-toolbar-chunk {
        display: flex !important;
        align-items: center !important;
        gap: 0.375rem !important;
    }

    .fc .fc-button-group {
        display: inline-flex !important;
        gap: 0.375rem !important;
    }

    /* Layout 2 Kolom Petugas Bertugas Hari Ini: Kiri = Petugas Layanan, Kanan = Satpam & CS */
    .petugas-hari-ini-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.5rem;
        align-items: start;
    }
    .petugas-hari-ini-kiri,
    .petugas-hari-ini-kanan {
        min-width: 0;
    }
    @media (min-width: 1024px) {
        .petugas-hari-ini-grid {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
        }
    }

    .fc .fc-button-group > .fc-button {
        margin: 0 !important;
        border-radius: 0.75rem !important;
    }

    .fc .fc-button-primary {

        background-color: #2563eb !important;

        border-color: #2563eb !important;

        border-radius: 0.75rem !important;

        font-size: 0.75rem !important;

        font-weight: 600 !important;

        padding: 0.45rem 0.9rem !important;

        text-transform: capitalize !important;

    }

    .fc .fc-button-primary:hover {

        background-color: #1d4ed8 !important;

        border-color: #1d4ed8 !important;

    }

    .fc .fc-button-primary:disabled {

        background-color: #94a3b8 !important;

        border-color: #94a3b8 !important;

    }

    .fc .fc-daygrid-day-number {

        font-size: 0.75rem !important;

        font-weight: 600 !important;

        color: #475569 !important;

        padding: 4px 6px !important;

    }

    .fc .fc-event {

        border-radius: 0.375rem !important;

        padding: 2px 6px !important;

        font-size: 0.72rem !important;

        font-weight: 500 !important;

        cursor: pointer !important;

    }

    .fc-theme-standard td, .fc-theme-standard th {

        border-color: #e2e8f0 !important;

    }

    .fc-col-header-cell-cushion {

        font-size: 0.75rem !important;

        font-weight: 700 !important;

        color: #475569 !important;

        text-transform: uppercase !important;

        padding: 8px 0 !important;

    }



    /* Dashboard Layout & Spacing Safeguards */

    .dashboard-container {

        display: flex;

        flex-direction: column;

        gap: 14px;

        padding-bottom: 36px;

        max-width: 1440px;

        margin: 0 auto;

    }



    .stat-cards-grid {

        display: grid;

        grid-template-columns: repeat(4, minmax(0, 1fr));

        gap: 12px;

    }



    .stat-card-box {

        background-color: #ffffff;

        border-radius: 16px;

        border: 1px solid #e2e8f0;

        padding: 12px 16px;

        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);

        display: flex;

        align-items: center;

        justify-content: space-between;

        transition: transform 0.2s ease, box-shadow 0.2s ease;

    }



    .stat-card-box:hover {

        transform: translateY(-2px);

        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.06), 0 4px 6px -2px rgba(0, 0, 0, 0.04);

    }



    .calendar-section-card {

        background-color: #ffffff;

        border-radius: 20px;

        border: 1px solid #e2e8f0;

        padding: 28px;

        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);

    }



    .tables-two-cols {

        display: grid;

        grid-template-columns: repeat(2, minmax(0, 1fr));

        gap: 24px;

    }



    .table-section-box {

        background-color: #ffffff;

        border-radius: 20px;

        border: 1px solid #e2e8f0;

        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);

        overflow: hidden;

        display: flex;

        flex-direction: column;

    }



    @media (max-width: 1200px) {

        .stat-cards-grid {

            grid-template-columns: repeat(2, minmax(0, 1fr));

            gap: 16px;

        }

    }



    @media (max-width: 640px) {

        .stat-cards-grid {

            grid-template-columns: 1fr;

            gap: 16px;

        }

        .tables-two-cols {

            grid-template-columns: 1fr;

            gap: 20px;

        }

    }

</style>

@endpush



@section('content')

<div class="dashboard-container">



    {{-- ========================================================
    {{-- ========================================================
        0. COMPACT WELCOME HERO & ACTION BAR (CLEAN & SLEEK)
    ========================================================= --}}
    @php
        $hour = (int) \Carbon\Carbon::now()->format('H');
        if ($hour >= 4 && $hour < 11) {
            $timeGreeting = 'Selamat Pagi';
            $timeIcon = 'sun';
        } elseif ($hour >= 11 && $hour < 15) {
            $timeGreeting = 'Selamat Siang';
            $timeIcon = 'sun';
        } elseif ($hour >= 15 && $hour < 18) {
            $timeGreeting = 'Selamat Sore';
            $timeIcon = 'sun';
        } else {
            $timeGreeting = 'Selamat Malam';
            $timeIcon = 'moon';
        }

        $currentUser = \App\Support\SsoAuth::user();
        $userName = $currentUser->nama_lengkap ?: ($currentUser->username ?: 'Pegawai');
        $userRole = $currentUser->role_label ?? 'Pegawai BPS';
    @endphp

    <div class="relative overflow-hidden rounded-2xl p-4 sm:p-5 text-white shadow-xs border border-blue-400/25"
         style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 50%, #2563eb 100%);">
        {{-- Subtle Grid Pattern --}}
        <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(rgba(255,255,255,0.5) 1px, transparent 1px); background-size: 20px 20px;"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            {{-- Left: Avatar & Greeting --}}
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-white/20 border border-white/30 flex items-center justify-center shadow-2xs shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/></svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-white/20 text-white border border-white/30 flex items-center gap-1 shadow-2xs">
                            @if($timeIcon === 'moon')
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0012 21.75a9.753 9.753 0 009.752-6.748z"/></svg>
                            @else
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/></svg>
                            @endif
                            <span>{{ $timeGreeting }}</span>
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white/15 text-blue-100 border border-white/25">
                            {{ $userRole }}
                        </span>
                    </div>

                    <h1 class="text-base sm:text-lg lg:text-xl font-bold text-white tracking-tight leading-tight truncate">
                        Hai, Selamat Datang <span class="text-yellow-300 font-extrabold">{{ $userName }}</span>!
                    </h1>
                    <p class="text-[11px] text-blue-100/90 font-normal leading-snug hidden sm:block truncate mt-0.5">
                        Pantau kalender jadwal kerja, rincian penugasan personal, dan aktivitas tim BPS secara terpadu.
                    </p>
                </div>
            </div>

            {{-- Right: Integrated Action Buttons --}}
            <div class="flex items-center gap-2 flex-wrap shrink-0">
                <a href="{{ route('ketua-tim.create') }}" 
                   class="px-3.5 py-2 rounded-xl bg-white hover:bg-blue-50 text-blue-900 text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
                    <svg class="w-3.5 h-3.5 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Buat Kegiatan</span>
                </a>
                <a href="{{ url('/rapat') }}" 
                   class="px-3.5 py-2 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold transition flex items-center gap-1.5 border border-white/30 shadow-xs">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Buat Rapat</span>
                </a>
                <a href="{{ route('time-schedule.index') }}" 
                   class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-medium transition flex items-center gap-1.5 border border-white/20">
                    <svg class="w-3.5 h-3.5 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span class="hidden sm:inline">Time Schedule</span>
                </a>
            </div>
        </div>
    </div>

    {{-- ========================================================
        0.0. BANNER PENUGASAN PENGGANTI PST LANGSUNG (KHUSUS PETUGAS YANG DIPILIH)
    ========================================================= --}}
    @if(!empty($myPstReplacementAssignments) && $myPstReplacementAssignments->isNotEmpty())
        <div class="space-y-2.5">
            @foreach($myPstReplacementAssignments as $repItem)
                <div class="p-3.5 sm:p-4 rounded-2xl text-white shadow-sm border flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                     style="background: linear-gradient(135deg, #4f46e5 0%, #6d28d9 55%, #7c3aed 100%); border-color: rgba(196, 181, 253, 0.55);">
                    <div class="flex items-start sm:items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-2xs"
                             style="background: rgba(255, 255, 255, 0.2); border: 1px solid rgba(255, 255, 255, 0.35);">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[11px] font-extrabold uppercase tracking-wider text-purple-100">
                                    Penugasan Pengganti {{ $repItem->kategori }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shadow-2xs"
                                      style="{{ $repItem->is_today ? 'background:#10b981;color:#ffffff;' : 'background:#ffffff;color:#4c1d95;' }}">
                                    {{ $repItem->is_today ? 'Bertugas Hari Ini' : $repItem->tanggal_label }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold"
                                      style="background:rgba(255,255,255,0.18);color:#ffffff;">
                                    Sesi {{ $repItem->sesi }} ({{ $repItem->jam_label }})
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-white font-semibold mt-1 leading-snug">
                                Anda ditunjuk untuk menggantikan <span class="underline font-extrabold text-yellow-200">{{ $repItem->nama_asal }}</span>
                                pada <span class="font-bold">{{ $repItem->tanggal_label }}</span>.
                            </p>
                            @if(!empty($repItem->keterangan) && stripos($repItem->keterangan, 'Digantikan oleh') === false)
                                <p class="text-[11px] text-purple-100/95 mt-0.5">Catatan: {{ $repItem->keterangan }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 self-start sm:self-center">
                        @if($repItem->is_today)
                            <a href="#petugas-bertugas-hari-ini"
                               class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1.5 shadow-2xs"
                               style="background:#ffffff;color:#4c1d95;">
                                <span>Lihat Jadwal Hari Ini &darr;</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if(!empty($myPstReplacedSchedules) && $myPstReplacedSchedules->isNotEmpty())
        <div class="space-y-2">
            @foreach($myPstReplacedSchedules as $origItem)
                <div class="p-3 sm:p-3.5 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
                     style="background:#fffbeb;border-color:#fcd34d;color:#78350f;">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0" style="background:#fef3c7;color:#b45309;">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <p class="text-xs font-medium leading-snug">
                            Jadwal <strong>{{ $origItem->kategori }}</strong> Anda pada <strong>{{ $origItem->tanggal_label }} (Sesi {{ $origItem->sesi }})</strong> telah digantikan oleh <strong class="underline">{{ $origItem->pengganti_nama }}</strong>.
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @php
        $myPstToday = collect($petugasHariIni['pst'] ?? [])->first(function($p) use ($currentUser) {
            if (!empty($p->pengganti_nama)) {
                return false;
            }
            $pNama = strtolower($p->nama ?? ($p->user->nama_lengkap ?? ''));
            $pNip  = trim((string)($p->niplama ?? ($p->user->niplama ?? '')));
            $uNama = strtolower(trim(explode(',', $currentUser->nama_lengkap ?? '')[0]));
            $uNip  = trim((string)($currentUser->niplama ?? ''));
            return ($uNip !== '' && $pNip !== '' && $uNip === $pNip)
                || ($uNama !== '' && (str_contains($pNama, $uNama) || str_contains($uNama, strtolower(trim(explode(',', $pNama)[0])))));
        });
    @endphp

    @if($myPstToday)
        <div class="p-3 sm:p-3.5 rounded-2xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 text-white shadow-xs border border-emerald-400/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3 animate-fade-in">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
                    PST
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold uppercase tracking-wide text-emerald-100">Jadwal Tugas Anda Hari Ini:</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-white text-emerald-900 shadow-2xs">
                            Sesi {{ $myPstToday->sesi }} ({{ $myPstToday->sesi == 1 ? (\Carbon\Carbon::now('Asia/Makassar')->isFriday() ? '08:00 - 11:30' : '08:00 - 12:00') : '13:00 - 15:30' }} WITA)
                        </span>
                    </div>
                    <p class="text-xs text-white/90 mt-0.5">
                        Anda dijadwalkan melayani di Ruang Pelayanan Statistik Terpadu (PST) BPS Prov Sultra.
                    </p>
                </div>
            </div>
            <a href="{{ url('/admin/simpati/jadwal', [], false) }}" 
               class="px-3.5 py-1.5 rounded-xl bg-white text-emerald-900 hover:bg-emerald-50 text-xs font-bold transition inline-flex items-center gap-1.5 self-start sm:self-auto shrink-0 shadow-2xs">
                <span>Kelola Kehadiran &rarr;</span>
            </a>
        </div>
    @endif

    {{-- ========================================================
        0.1. PEMBERITAHUAN PAKAIAN DINAS HARI INI (DRESS CODE BPS)
    ========================================================= --}}
    @php
        $dressCode = $dressCode ?? (class_exists(\App\Support\DressCodeHelper::class) 
            ? \App\Support\DressCodeHelper::getTodayDressCode($today ?? null) 
            : null);
        $todayDc = $dressCode['today'] ?? null;
    @endphp

    <div class="w-full mt-1 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-stretch">
        {{-- SISI KIRI: PEMBERITAHUAN PAKAIAN DINAS HARI INI (DRESS CODE BPS) --}}
        @php
            $weeklyRules = $dressCode['weekly_rules'] ?? \App\Support\DressCodeHelper::getWeeklySummary();
            $canManagePakaian = \App\Support\SsoAuth::user() && \App\Support\SimpatiRoles::canManageSdm(\App\Support\SsoAuth::user());
        @endphp

        @if($todayDc)
        <div x-data="{
                showPakaianModal: false,
                activePakaianTab: 'jadwal',
                saving: false,
                saveSuccessMsg: '',
                saveErrorMsg: '',
                todayHariName: '{{ addslashes($todayDc['hari'] ?? '') }}',
                todayHariKode: {{ (int) ($todayDc['hari_kode'] ?? \Carbon\Carbon::now('Asia/Makassar')->dayOfWeek) }},
                days: {{ json_encode($weeklyRules) }},
                selectedDayIndex: 0,
                form: {
                    id: {{ isset($weeklyRules[0]['id']) ? $weeklyRules[0]['id'] : 'null' }},
                    hari: '{{ addslashes($weeklyRules[0]['hari'] ?? '') }}',
                    hari_kode: {{ $weeklyRules[0]['hari_kode'] ?? 1 }},
                    kategori: '{{ addslashes($weeklyRules[0]['kategori'] ?? 'harian') }}',
                    atasan: '{{ addslashes($weeklyRules[0]['atasan'] ?? '') }}',
                    bawahan: '{{ addslashes($weeklyRules[0]['bawahan'] ?? '') }}',
                    deskripsi: '{{ addslashes($weeklyRules[0]['deskripsi'] ?? '') }}',
                    logo: '{{ addslashes($weeklyRules[0]['logo'] ?? 'bps') }}'
                },
                findTodayIndex() {
                    if (!this.days || !this.days.length) return 0;
                    let idx = this.days.findIndex(d => Number(d.hari_kode) === Number(this.todayHariKode));
                    if (idx >= 0) return idx;
                    const tLower = (this.todayHariName || '').toLowerCase().trim();
                    idx = this.days.findIndex(d => (d.hari || '').toLowerCase().trim() === tLower);
                    return idx >= 0 ? idx : 0;
                },
                openModal(tab = 'jadwal', dayIndex = null) {
                    this.activePakaianTab = tab;
                    this.saveSuccessMsg = '';
                    this.saveErrorMsg = '';
                    if (dayIndex !== null && this.days && this.days[dayIndex]) {
                        this.selectDay(dayIndex);
                    } else if (this.days && this.days.length > 0) {
                        this.selectDay(this.findTodayIndex());
                    }
                    this.showPakaianModal = true;
                },
                selectDay(idx) {
                    this.selectedDayIndex = idx;
                    const d = this.days[idx];
                    if (!d) return;
                    this.form.id = d.id || null;
                    this.form.hari = d.hari || '';
                    this.form.hari_kode = (d.hari_kode !== undefined && d.hari_kode !== null) ? d.hari_kode : (idx + 1);
                    this.form.kategori = d.kategori || ((this.form.hari_kode >= 0 && this.form.hari_kode <= 6) ? 'harian' : 'khusus');
                    this.form.atasan = d.atasan || '';
                    this.form.bawahan = d.bawahan || '';
                    this.form.deskripsi = d.deskripsi || '';
                    this.form.logo = d.logo || 'bps';
                },
                detectColor(text, fallbackHex) {
                    const t = (text || '').toLowerCase();
                    const palette = [
                        { keys: ['merah marun','merah maroon','maroon','marun','burgundy'], fill: '#881337', accent: '#be123c', light: false },
                        { keys: ['merah muda','pink','magenta','fusia'], fill: '#ec4899', accent: '#be185d', light: false },
                        { keys: ['biru dongker','dongker','navy','biru tua'], fill: '#1e3a8a', accent: '#172554', light: false },
                        { keys: ['biru muda','biru langit','sky','telur asin'], fill: '#38bdf8', accent: '#0284c7', light: false },
                        { keys: ['hijau tua','hijau army','army','hijau lumut','lumut'], fill: '#166534', accent: '#14532d', light: false },
                        { keys: ['hijau toska','hijau tosca','toska','tosca','teal','cyan'], fill: '#0d9488', accent: '#115e59', light: false },
                        { keys: ['hijau muda','mint','sage'], fill: '#34d399', accent: '#059669', light: false },
                        { keys: ['coklat tua','cokelat tua','moka','mocca'], fill: '#78350f', accent: '#451a03', light: false },
                        { keys: ['coklat muda','cokelat muda','khaki','krem','cream','beige'], fill: '#c2b280', accent: '#998a5e', light: true },
                        { keys: ['ungu muda','lilac','lavender'], fill: '#a78bfa', accent: '#7c3aed', light: false },
                        { keys: ['abu muda','silver','perak'], fill: '#94a3b8', accent: '#64748b', light: true },
                        { keys: ['putih','white'], fill: '#f8fafc', accent: '#cbd5e1', light: true },
                        { keys: ['hitam','black','gelap'], fill: '#111827', accent: '#374151', light: false, dark: true },
                        { keys: ['orange','oranye','oren','jingga','peach'], fill: '#ea580c', accent: '#c2410c', light: false },
                        { keys: ['merah','red','bata'], fill: '#dc2626', accent: '#991b1b', light: false },
                        { keys: ['kuning','yellow','emas','gold','mustard'], fill: '#eab308', accent: '#a16207', light: true },
                        { keys: ['hijau','green','emerald','olive'], fill: '#16a34a', accent: '#15803d', light: false },
                        { keys: ['jeans','denim'], fill: '#2b5b84', accent: '#1e3a5f', light: false },
                        { keys: ['biru','blue','indigo'], fill: '#2563eb', accent: '#1d4ed8', light: false },
                        { keys: ['ungu','purple','violet'], fill: '#7c3aed', accent: '#5b21b6', light: false },
                        { keys: ['coklat','cokelat','brown','tan'], fill: '#92400e', accent: '#78350f', light: false },
                        { keys: ['abu','grey','gray'], fill: '#64748b', accent: '#475569', light: false },
                        { keys: ['bebas','rapi','casual','kasual','sopan'], fill: '#475569', accent: '#94a3b8', light: false, neutralLabel: true }
                    ];
                    for (const p of palette) {
                        if (p.keys.some(k => t.includes(k))) return p;
                    }
                    return { fill: fallbackHex, accent: '#334155', light: fallbackHex === '#f8fafc', dark: fallbackHex === '#111827' };
                },
                previewShirtSvg() {
                    const t = (this.form.atasan || '').toLowerCase();
                    if (t.includes('korpri')) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M21 13L22.5 5.5C22.8 4.1 24 3 25.5 3H38.5C40 3 41.2 4.1 41.5 5.5L43 13C38 14.5 26 14.5 21 13Z' fill='#0f172a' stroke='#020617' stroke-width='1.5'/><path d='M20 20L8 28L13.5 35L19 30.5V59H45V30.5L50.5 35L56 28L44 20H37C37 23 35 25.2 32 25.2C29 25.2 27 23 27 20H20Z' fill='#1e3a8a' stroke='#0f172a' stroke-width='1.8'/><circle cx='24' cy='36' r='2' fill='#fbbf24'/><circle cx='40' cy='36' r='2' fill='#fbbf24'/><circle cx='32' cy='50' r='2.4' fill='#fbbf24'/></svg>`;
                    }
                    const isBatik = t.includes('batik') || t.includes('tenun') || t.includes('lurik');
                    const isAdat = t.includes('adat') || t.includes('kampurui');
                    if (isBatik && !isAdat) {
                        const batikColorCheck = this.detectColor(t, '__BATIK_IMG__');
                        if (batikColorCheck.fill === '__BATIK_IMG__' || batikColorCheck.neutralLabel) {
                            return `<img src='{{ asset('assets/img/dresscode/baju-batik.png') }}?v=4' alt='Batik' class='w-10 h-10 object-contain drop-shadow-sm' />`;
                        }
                    }
                    const isRompi = t.includes('rompi') || t.includes('lapangan');
                    const isJacket = t.includes('jaket') || t.includes('jacket') || t.includes('jas') || t.includes('blazer') || t.includes('hoodie');
                    const isTshirt = t.includes('kaos') || t.includes('kaus') || t.includes('t-shirt') || t.includes('jersey') || (t.includes('olahraga') && !isBatik);
                    const defCol = isAdat ? '#881337' : (isBatik ? '#991b1b' : (isRompi ? '#0284c7' : (isTshirt ? '#059669' : (isJacket ? '#111827' : '#3b82f6'))));
                    const c = this.detectColor(t, defCol);
                    const collarCol = (isBatik && c.fill === '#991b1b') ? '#7f1d1d' : (c.light ? '#e2e8f0' : c.accent);
                    const lineCol = c.dark ? '#94a3b8' : '#0f172a';
                    if (isTshirt) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M21 12L7 21L13 30L19 25V54H45V25L51 30L57 21L43 12H38C36.8 15.8 34.6 17.8 32 17.8C29.4 17.8 27.2 15.8 26 12H21Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><path d='M19 32H45' stroke='#ffffff' stroke-opacity='0.45' stroke-width='3'/></svg>`;
                    }
                    if (isJacket) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M20 12L8 20L12 31L18 27V55H46V27L52 31L56 20L44 12H37L32 28L27 12H20Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><path d='M27 12L32 28L37 12H27Z' fill='#f8fafc' stroke='#0f172a' stroke-width='1.2'/><line x1='32' y1='28' x2='32' y2='55' stroke='${lineCol}' stroke-width='1.6'/></svg>`;
                    }
                    if (isRompi) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M20 11H27L32 22L37 11H44L47 22C45 25 45 29 46 33V54H18V33C19 29 19 25 17 22L20 11Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><line x1='32' y1='22' x2='32' y2='54' stroke='${lineCol}' stroke-width='1.6'/></svg>`;
                    }
                    const motifCol = c.light ? '#b91c1c' : '#fde047';
                    const motif = isBatik ? `<circle cx='24.5' cy='28' r='2.6' fill='${motifCol}' opacity='0.85'/><circle cx='39.5' cy='28' r='2.6' fill='${motifCol}' opacity='0.85'/><circle cx='24.5' cy='45' r='2.6' fill='${motifCol}' opacity='0.85'/><circle cx='39.5' cy='45' r='2.6' fill='${motifCol}' opacity='0.85'/><path d='M27.5 36.5L32 32L36.5 36.5L32 41Z' fill='${motifCol}' opacity='0.92'/>` : '';
                    return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M20 12L7 21L13 29L19 24V54H45V24L51 29L57 21L44 12H37C37 15.5 35 18 32 18C29 18 27 15.5 27 12H20Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/>${motif}<path d='M27 12C27 16 29 19 32 19C35 19 37 16 37 12L34 8H30L27 12Z' fill='${collarCol}' stroke='${lineCol}' stroke-width='1.2'/><line x1='32' y1='19' x2='32' y2='54' stroke='${lineCol}' stroke-width='1.4' stroke-dasharray='1 3'/><circle cx='32' cy='26' r='1.3' fill='#ffffff' stroke='${lineCol}' stroke-width='0.8'/><circle cx='32' cy='36' r='1.3' fill='#ffffff' stroke='${lineCol}' stroke-width='0.8'/><circle cx='32' cy='46' r='1.3' fill='#ffffff' stroke='${lineCol}' stroke-width='0.8'/></svg>`;
                },
                previewPantsSvg() {
                    const t = (this.form.bawahan || '').toLowerCase();
                    const isRok = t.includes('rok') || t.includes('skirt') || t.includes('adat') || t.includes('sarung');
                    const isJeans = t.includes('jeans') || t.includes('denim');
                    const isSport = t.includes('olahraga') || t.includes('training') || t.includes('jogger');
                    const c = this.detectColor(t, isJeans ? '#2b5b84' : '#334155');
                    if (isRok) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M21 14H43L50 53H14L21 14Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><rect x='20' y='13' width='24' height='5' rx='1' fill='${c.accent}' stroke='#0f172a' stroke-width='1.2'/></svg>`;
                    }
                    if (isSport) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M18 13H46L44 54H34L32 28L30 54H20L18 13Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><line x1='20.5' y1='18' x2='22' y2='53' stroke='#ffffff' stroke-width='2'/><line x1='43.5' y1='18' x2='42' y2='53' stroke='#ffffff' stroke-width='2'/></svg>`;
                    }
                    return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M18 13H46L44 54H34L32 28L30 54H20L18 13Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><path d='M18 13H46V18H18V13Z' fill='${c.accent}' stroke='#0f172a' stroke-width='1.2'/><rect x='29' y='14' width='6' height='3' rx='0.8' fill='#fbbf24' stroke='#0f172a' stroke-width='0.8'/></svg>`;
                },
                async submitForm() {
                    this.saving = true;
                    this.saveSuccessMsg = '';
                    this.saveErrorMsg = '';
                    try {
                        const formData = new FormData();
                        formData.append('_token', '{{ csrf_token() }}');
                        formData.append('nama_hari', this.form.hari);
                        formData.append('hari_kode', this.form.hari_kode);
                        formData.append('kategori', this.form.kategori || ((this.form.hari_kode >= 0 && this.form.hari_kode <= 6) ? 'harian' : 'khusus'));
                        formData.append('atasan', this.form.atasan);
                        formData.append('bawahan', this.form.bawahan);
                        formData.append('deskripsi', this.form.deskripsi || '');
                        formData.append('logo', this.form.logo || 'bps');
                        formData.append('is_aktif', '1');

                        const endpoint = this.form.id
                            ? ('{{ url('/admin/pakaian-dinas/update') }}/' + this.form.id)
                            : '{{ url('/admin/pakaian-dinas/store') }}';

                        const response = await fetch(endpoint, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            body: formData
                        });

                        const result = await response.json();
                        if (response.ok && result.success) {
                            this.saveSuccessMsg = result.message || 'Pakaian dinas berhasil disimpan!';
                            setTimeout(() => {
                                window.location.reload();
                            }, 700);
                        } else {
                            this.saveErrorMsg = result.message || 'Gagal menyimpan perubahan pakaian.';
                        }
                    } catch (err) {
                        this.saveErrorMsg = 'Gagal terhubung ke server atau terjadi error.';
                    } finally {
                        this.saving = false;
                    }
                }
             }" 
             class="lg:col-span-5 flex flex-col">
            <div class="relative overflow-hidden rounded-2xl border border-blue-400/30 transition-all duration-300 shadow-sm bg-gradient-to-br from-[#1e51db] via-[#1c4cd4] to-[#1643ba] text-white flex-1 flex flex-col justify-between">
                {{-- Top Accent Line --}}
                <div class="h-1.5 w-full {{ $todayDc['is_korpri'] ? 'bg-gradient-to-r from-blue-600 via-indigo-500 to-amber-500' : ($todayDc['is_jumat'] ? 'bg-gradient-to-r from-emerald-500 via-teal-400 to-blue-500' : 'bg-gradient-to-r from-blue-600 via-indigo-500 to-orange-500') }}"></div>

                <div class="p-4 sm:p-5 flex-1 flex flex-col">
                    {{-- Header Row --}}
                    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-white/15 shrink-0">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 shadow-sm transition-transform hover:scale-105 {{ $todayDc['is_korpri'] ? 'bg-gradient-to-tr from-amber-500 to-yellow-400 text-blue-950 ring-2 ring-amber-300' : ($todayDc['is_jumat'] ? 'bg-gradient-to-tr from-emerald-500 to-teal-400 text-white shadow-emerald-500/20' : 'bg-gradient-to-tr from-blue-600 via-indigo-600 to-blue-700 text-white shadow-blue-500/20') }}" title="Ikon Resmi Pakaian Dinas BPS">
                                @if($todayDc['is_korpri'])
                                    <svg class="w-5 h-5 drop-shadow-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 21l-8-4.5v-9L12 3l8 4.5v9l-8 4.5zM12 8v8m-4-4h8" />
                                    </svg>
                                @elseif($todayDc['is_olahraga_now'])
                                    <svg class="w-5 h-5 drop-shadow-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                @else
                                    <svg class="w-5 h-5 drop-shadow-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 3h12l3 5-3 3-2-1v11H8V10L6 11 3 8l3-5z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3a3 3 0 0 0 6 0" />
                                    </svg>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-xs sm:text-sm font-black tracking-tight text-white">
                                        {{ $todayDc['tanggal_formatted'] }}
                                    </h3>
                                    @if($todayDc['is_korpri'])
                                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider bg-amber-400 text-blue-950 border border-amber-300 shadow-2xs">
                                            Wajib KORPRI
                                        </span>
                                    @elseif($todayDc['is_olahraga_now'])
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300 animate-pulse">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Olahraga
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[10.5px] text-blue-100 font-semibold mt-0.5">
                                    Pakaian Dinas BPS Hari Ini
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($canManagePakaian)
                                <button type="button" 
                                        @click="openModal('kelola')" 
                                        class="p-1.5 sm:px-2.5 sm:py-1 rounded-xl text-[11px] font-bold transition flex items-center gap-1 shadow-xs bg-amber-400 hover:bg-amber-300 text-blue-950 border border-amber-300 cursor-pointer"
                                        title="Kelola & Edit Pakaian Dinas">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span class="hidden sm:inline">Kelola</span>
                                </button>
                            @endif
                            <button type="button" 
                                    @click="openModal('jadwal')" 
                                    class="p-1.5 sm:px-2.5 sm:py-1 rounded-xl text-[11px] font-bold transition flex items-center gap-1 shadow-xs bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-sm cursor-pointer"
                                    title="Jadwal Lengkap Sepekan">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="hidden sm:inline">Jadwal</span>
                            </button>
                        </div>
                    </div>

                    {{-- Area Tengah: Icon Baju & Celana beserta Catatan/Pengingat (Jarak Presisi & Tidak Berjauhan) --}}
                    <div class="my-auto py-2.5 flex flex-col items-center justify-center space-y-3.5">
                        {{-- Dress Code: Tampilan Icon Baju, Celana, dan Atribut Khusus (Kampurui untuk Adat / Peci di atas Baju KORPRI) --}}
                        <div class="flex items-center justify-center gap-3.5 sm:gap-4">
                            @if(\App\Support\DressCodeHelper::isAdatDressCode($todayDc))
                                {{-- Icon Atribut Kampurui (Khusus Pakaian Adat Tradisional Sultra) --}}
                                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl flex items-center justify-center shrink-0 bg-white shadow-md border border-amber-300 p-2 overflow-hidden transition-transform hover:scale-105" title="Atribut Adat: Kampurui">
                                    {!! \App\Support\DressCodeHelper::renderKampuruiSvg('w-10 h-10 sm:w-11 sm:h-11') !!}
                                </div>
                            @endif
                            {{-- Icon Baju (Atasan — sudah termasuk Peci Hitam di atas baju bila KORPRI) --}}
                            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl flex items-center justify-center shrink-0 bg-white shadow-md border border-white/60 p-2 overflow-hidden transition-transform hover:scale-105" title="Atasan: {{ $todayDc['atasan'] }}{{ !empty($todayDc['is_korpri']) ? ' (dengan Peci Hitam)' : '' }}">
                                {!! \App\Support\DressCodeHelper::renderShirtSvg($todayDc, 'w-10 h-10 sm:w-11 sm:h-11') !!}
                            </div>
                            {{-- Icon Celana (Bawahan) --}}
                            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl flex items-center justify-center shrink-0 bg-white shadow-md border border-white/60 p-2 overflow-hidden transition-transform hover:scale-105" title="Bawahan: {{ $todayDc['bawahan'] }}">
                                {!! \App\Support\DressCodeHelper::renderPantsSvg($todayDc, 'w-10 h-10 sm:w-11 sm:h-11') !!}
                            </div>
                        </div>

                        {{-- Label Teks Pakaian Hari Ini (langsung menampilkan atasan & bawahan yang disimpan termasuk kustom) --}}
                        <div class="text-center px-2">
                            <p class="text-xs sm:text-sm font-extrabold text-white leading-snug">
                                {{ $todayDc['atasan'] }} <span class="text-blue-200 font-normal">&bull;</span> {{ $todayDc['bawahan'] }}
                            </p>
                            @if(!empty($todayDc['deskripsi']))
                                <p class="text-[11px] text-blue-100/90 mt-0.5 leading-snug">{{ $todayDc['deskripsi'] }}</p>
                            @endif
                        </div>

                        {{-- Special Condition Notes (Jarak pas & menyatu dengan ikon) --}}
                        <div class="w-full space-y-2">
                            {{-- Alert Khusus Hari Jumat --}}
                            @if($todayDc['is_jumat'])
                                <div class="p-2.5 sm:p-3 rounded-xl border flex items-start gap-2.5 text-xs shadow-2xs {{ $todayDc['is_olahraga_now'] ? 'bg-emerald-500/20 border-emerald-300/40 text-emerald-100' : 'bg-amber-400/20 border-amber-300/40 text-amber-100' }}">
                                    <div class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 mt-0.5 {{ $todayDc['is_olahraga_now'] ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white' }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div class="space-y-1 flex-1 min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <strong class="font-bold text-[11px] sm:text-xs">Ketentuan Jumat:</strong>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold shadow-xs border {{ $todayDc['is_olahraga_now'] ? 'bg-emerald-400 text-slate-950 border-emerald-300' : 'bg-amber-400 text-blue-950 border-amber-300' }}">
                                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                <span>07.30 - 10.00 WITA</span>
                                            </span>
                                        </div>
                                        <p class="text-[11px] leading-relaxed">
                                            Pagi bebas olahraga. Setelah pukul 10.00 WITA berganti seragam kerja <strong>atasan batik dan celana hitam</strong>.
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- Alert Peringatan Tanggal 17 / Hari Besar --}}
                            @if($todayDc['is_korpri'])
                                <div class="p-2.5 sm:p-3 rounded-xl bg-amber-400/20 border border-amber-300/50 backdrop-blur-sm text-white text-xs flex items-center gap-2.5 shadow-xs">
                                    <span class="relative flex h-4 w-4 shrink-0">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-80"></span>
                                        <span class="relative inline-flex rounded-full h-4 w-4 bg-amber-400 text-blue-950 font-black text-[10px] items-center justify-center shadow-xs">!</span>
                                    </span>
                                    <div class="flex-1 text-[11px] leading-snug">
                                        <strong class="font-extrabold text-amber-300">{{ $todayDc['badge_label'] ?? 'Hari Besar' }}:</strong>
                                        <span class="text-white/95 ml-1">Wajib mengenakan seragam <strong>Batik KORPRI</strong> lengkap.</span>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center gap-2 text-[11px] px-3 py-2 rounded-xl bg-white/95 text-slate-800 border border-white/40 shadow-xs">
                                    <div class="w-4 h-4 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-[10px] shrink-0" title="Pengingat">
                                        !
                                    </div>
                                    <span class="leading-snug">
                                        <strong class="text-blue-900">Pengingat:</strong> Wajib <strong>Batik KORPRI</strong> tiap <strong>tanggal 17</strong> & Hari Besar Nasional.
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        {{-- ========================================================
            MODAL POP-UP TERPADU: JADWAL & FORM KELOLA PAKAIAN DINAS
        ========================================================= --}}
        <div x-show="showPakaianModal" 
             x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto" 
             style="display: none;">
            {{-- Backdrop --}}
            <div x-show="showPakaianModal"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="showPakaianModal = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            {{-- Dialog Panel --}}
            <div class="flex min-h-full items-center justify-center p-3 sm:p-4 text-center">
                <div x-show="showPakaianModal"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     @click.stop
                     class="w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white text-left align-middle shadow-2xl transition-all border border-gray-100">
                    
                    {{-- Modal Header with Tabs (Background Solid Navy Blue BPS #1e3a8a Anti-Pudar/Putih) --}}
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3 flex-wrap shadow-md"
                         style="background-color: #1e3a8a !important; color: #ffffff !important; border-bottom: 2px solid #172554 !important;">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0"
                                 style="background-color: rgba(255, 255, 255, 0.18) !important; color: #ffffff !important;">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm sm:text-base font-bold tracking-tight" style="color: #ffffff !important;">Pakaian Dinas BPS</h3>
                                <p class="text-[10.5px]" style="color: #bfdbfe !important;">Panduan seragam harian &amp; formulir pengelolaan</p>
                            </div>
                        </div>

                        {{-- Tab Switcher in Header --}}
                        <div class="flex items-center gap-1.5">
                            <div class="inline-flex p-1 rounded-xl text-xs"
                                 style="background-color: rgba(15, 23, 42, 0.35) !important; border: 1px solid rgba(255, 255, 255, 0.25) !important;">
                                <button type="button" 
                                        @click="activePakaianTab = 'jadwal'"
                                        :style="activePakaianTab === 'jadwal' 
                                            ? 'background-color: #ffffff !important; color: #1e3a8a !important; font-weight: 800 !important; box-shadow: 0 1px 3px rgba(0,0,0,0.2) !important;' 
                                            : 'background-color: transparent !important; color: #e2e8f0 !important; font-weight: 600 !important;'"
                                        class="px-2.5 py-1 rounded-lg transition text-[11px] cursor-pointer flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                    <span>Jadwal Sepekan</span>
                                </button>
                                @if($canManagePakaian)
                                    <button type="button" 
                                            @click="openModal('kelola')"
                                            :style="activePakaianTab === 'kelola' 
                                                ? 'background-color: #f59e0b !important; color: #0f172a !important; font-weight: 800 !important; box-shadow: 0 1px 3px rgba(0,0,0,0.2) !important;' 
                                                : 'background-color: transparent !important; color: #e2e8f0 !important; font-weight: 600 !important;'"
                                            class="px-2.5 py-1 rounded-lg transition text-[11px] cursor-pointer flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        <span>Kelola / Edit</span>
                                    </button>
                                @endif
                            </div>
                            <button type="button" @click="showPakaianModal = false" 
                                    style="color: #ffffff !important;"
                                    class="p-1 rounded-lg hover:bg-white/15 transition cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- TAB 1: JADWAL SEPEKAN --}}
                    <div x-show="activePakaianTab === 'jadwal'" class="p-5 space-y-3 max-h-[70vh] overflow-y-auto">
                        @foreach($dressCode['weekly_rules'] ?? [] as $rule)
                            @php
                                $isCurrentDay = ($todayDc['is_korpri'] && $rule['hari_kode'] === 17) || (!$todayDc['is_korpri'] && isset($rule['hari']) && $rule['hari'] === $todayDc['hari']);
                                
                                $ruleName = strtolower(trim($rule['hari'] ?? ''));
                                $badgeLetter = mb_strtoupper(mb_substr($rule['hari'] ?? 'P', 0, 1));
                                
                                if (str_contains($ruleName, 'senin')) {
                                    $bgBadgeColor = '#1e3a8a';
                                    $badgeLetter = 'S';
                                } elseif (str_contains($ruleName, 'selasa')) {
                                    $bgBadgeColor = '#0f172a';
                                    $badgeLetter = 'S';
                                } elseif (str_contains($ruleName, 'rabu')) {
                                    $bgBadgeColor = '#c2410c';
                                    $badgeLetter = 'R';
                                } elseif (str_contains($ruleName, 'kamis')) {
                                    $bgBadgeColor = '#78350f';
                                    $badgeLetter = 'K';
                                } elseif (str_contains($ruleName, 'jumat')) {
                                    $bgBadgeColor = '#065f46';
                                    $badgeLetter = 'J';
                                } elseif (str_contains($ruleName, 'korpri')) {
                                    $bgBadgeColor = '#1e3a8a';
                                    $badgeLetter = 'H';
                                } elseif (str_contains($ruleName, 'adat')) {
                                    $bgBadgeColor = '#881337';
                                    $badgeLetter = 'B';
                                } elseif (str_contains($ruleName, 'khusus') || str_contains($ruleName, 'lapangan')) {
                                    $bgBadgeColor = '#0f172a';
                                    $badgeLetter = 'P';
                                } else {
                                    $bgBadgeColor = (!empty($rule['dot_color']) && str_starts_with($rule['dot_color'], '#')) ? $rule['dot_color'] : '#1e3a8a';
                                }
                            @endphp
                            <div class="p-3.5 rounded-xl border transition flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isCurrentDay ? 'bg-blue-50/70 border-blue-300 ring-2 ring-blue-500/20' : 'bg-gray-50/60 border-gray-200/80 hover:bg-gray-50' }}">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 mt-0.5 text-xs font-black text-white shadow-xs"
                                         style="background-color: {{ $bgBadgeColor }}; color: #ffffff;">
                                        {{ $badgeLetter }}
                                    </div>
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-xs sm:text-sm font-bold text-gray-900">
                                                {{ $rule['hari'] }}
                                            </h4>
                                            @if($isCurrentDay)
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-blue-600 text-white">
                                                    Hari Ini
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs font-medium text-gray-700">
                                            <span class="font-bold text-blue-950">Atasan:</span> {{ $rule['atasan'] }} &bull; <span class="font-bold text-blue-950">Celana:</span> {{ $rule['bawahan'] }}
                                        </p>
                                        @if(!empty($rule['keterangan']) && $rule['hari_kode'] === 5)
                                            <p class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 px-2 py-0.5 rounded-md inline-block mt-0.5">
                                                🏃 07.30 - 10.00 WITA: Bebas berolahraga (pakaian olahraga)
                                            </p>
                                        @elseif($rule['hari_kode'] === 17)
                                            <p class="text-[10px] text-amber-800 font-semibold bg-amber-50 px-2 py-0.5 rounded-md inline-block mt-0.5">
                                                🏛️ Tanggal 17, Hari Pahlawan (10 Nov), HUT KORPRI (29 Nov) & Hari Besar Nasional: Batik KORPRI + Peci Hitam
                                            </p>
                                        @elseif(\App\Support\DressCodeHelper::isAdatDressCode($rule))
                                            <p class="text-[10px] text-rose-800 font-semibold bg-rose-50 px-2 py-0.5 rounded-md inline-block mt-0.5 border border-rose-200">
                                                Atribut Wajib Adat Sultra: Kampurui (Ikat Kepala Adat)
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                                    @if(\App\Support\DressCodeHelper::isAdatDressCode($rule))
                                        {{-- Icon Kampurui (Atribut Adat Tradisional) --}}
                                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-rose-200 p-1 flex items-center justify-center shadow-2xs" title="Atribut Adat: Kampurui">
                                            {!! \App\Support\DressCodeHelper::renderKampuruiSvg('w-6 h-6 sm:w-7 sm:h-7') !!}
                                        </div>
                                    @endif
                                    {{-- Icon Baju (Atasan — sudah dengan Peci di atas baju untuk KORPRI) --}}
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-slate-200/90 p-1 flex items-center justify-center shadow-2xs" title="Atasan: {{ $rule['atasan'] }}">
                                        {!! \App\Support\DressCodeHelper::renderShirtSvg($rule, 'w-6 h-6 sm:w-7 sm:h-7') !!}
                                    </div>
                                    {{-- Icon Celana (Bawahan) --}}
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-slate-200/90 p-1 flex items-center justify-center shadow-2xs" title="Bawahan: {{ $rule['bawahan'] }}">
                                        {!! \App\Support\DressCodeHelper::renderPantsSvg($rule, 'w-6 h-6 sm:w-7 sm:h-7') !!}
                                    </div>
                                    {{-- Quick Edit Button --}}
                                    @if($canManagePakaian)
                                        <button type="button" 
                                                @click="openModal('kelola', {{ $loop->index }})"
                                                class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-[11px] font-bold transition flex items-center gap-1 cursor-pointer"
                                                title="Edit Pakaian {{ $rule['hari'] }}">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            <span>Edit</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- TAB 2: FORM KELOLA / EDIT PAKAIAN --}}
                    @if($canManagePakaian)
                    <div x-show="activePakaianTab === 'kelola'" class="p-4 sm:p-5 space-y-4 max-h-[72vh] overflow-y-auto">
                        {{-- Dropdown Pemilihan Hari / Ketentuan yang Ingin Diatur (Gambar 3 Diganti Dropdown) --}}
                        <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-blue-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>Pilih Hari / Ketentuan yang Ingin Diatur:</span>
                                </label>
                                <span class="text-[11px] font-bold text-blue-900 bg-blue-50 px-2.5 py-0.5 rounded-lg border border-blue-200 shadow-2xs">
                                    Aktif: <span x-text="form.hari"></span>
                                </span>
                            </div>
                            
                            <select x-model.number="selectedDayIndex" 
                                    @change="selectDay(selectedDayIndex)"
                                    style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                    class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-600 transition">
                                <template x-for="(d, idx) in days" :key="'day-opt-'+idx">
                                    <option :value="idx" 
                                            :selected="selectedDayIndex === idx"
                                            x-text="(d.hari_kode >= 1 && d.hari_kode <= 5 ? '📅 ' : '⭐ ') + d.hari + ' — [' + (d.atasan || '-') + ' / ' + (d.bawahan || '-') + ']'">
                                    </option>
                                </template>
                            </select>
                        </div>

                        {{-- Alert Feedback --}}
                        <div x-show="saveSuccessMsg" x-cloak class="p-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs font-bold flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span x-text="saveSuccessMsg"></span>
                        </div>
                        <div x-show="saveErrorMsg" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs font-bold flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span x-text="saveErrorMsg"></span>
                        </div>

                        {{-- Form Inputs Berbentuk Card Nyata & Berwarna Jelas --}}
                        <form @submit.prevent="submitForm()" class="space-y-3.5">
                            <input type="hidden" x-model="form.id">
                            <input type="hidden" x-model="form.hari">
                            <input type="hidden" x-model="form.hari_kode">
                            <input type="hidden" x-model="form.logo">

                            {{-- Card 2: Pakaian Atasan (Dropdown Rekomendasi & Input Kustom) --}}
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-blue-50/70 border border-blue-200 shadow-2xs space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-blue-950 flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                        <span>Pakaian Atasan</span>
                                    </label>
                                    <span class="text-[10.5px] text-blue-800 font-medium">Pilih dari dropdown atau ketik</span>
                                </div>
                                
                                {{-- Dropdown Pilihan Atasan --}}
                                <div>
                                    <select @change="if($event.target.value === 'custom') {
                                                form.atasan = '';
                                                $nextTick(() => $refs.atasanCustomInput && $refs.atasanCustomInput.focus());
                                            } else if($event.target.value) { 
                                                form.atasan = $event.target.value; 
                                                if($event.target.value.includes('KORPRI')) form.logo = 'korpri';
                                                else if($event.target.value.includes('Olahraga')) form.logo = 'olahraga';
                                                else if($event.target.value.includes('Batik')) form.logo = 'batik';
                                                else if($event.target.value.includes('Kemeja')) form.logo = 'bps';
                                            }"
                                            style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                            class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-500 transition mb-2">
                                        <option value="">-- Rekomendasi Dropdown Pakaian Atasan --</option>
                                        <option value="Kemeja Navy">Kemeja Navy</option>
                                        <option value="Kemeja Putih">Kemeja Putih</option>
                                        <option value="Kemeja Orange">Kemeja Orange</option>
                                        <option value="Batik Nusantara">Batik Nusantara</option>
                                        <option value="Batik Nusantara (Pagi Olahraga)">Batik Nusantara (Pagi Olahraga)</option>
                                        <option value="Batik KORPRI Lengkap">Batik KORPRI Lengkap</option>
                                        <option value="custom">Kustom / Ketik Manual Sendiri</option>
                                    </select>
                                </div>

                                <input type="text" 
                                       x-ref="atasanCustomInput"
                                       x-model="form.atasan" 
                                       placeholder="Ketik pakaian atasan (misal: Kemeja Merah, Kaos Hijau, Batik Biru, Jaket Hitam, dll)" 
                                       style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                       class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-500 transition" 
                                       required>

                                {{-- Quick Presets Atasan --}}
                                <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                                    <button type="button" @click="form.atasan = 'Kemeja Navy'; form.logo = 'bps'" 
                                            style="background-color: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Kemeja Navy</button>
                                    <button type="button" @click="form.atasan = 'Kemeja Putih'; form.logo = 'bps'" 
                                            style="background-color: #f8fafc; color: #334155; border: 1px solid #cbd5e1;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Kemeja Putih</button>
                                    <button type="button" @click="form.atasan = 'Kemeja Orange'; form.logo = 'bps'" 
                                            style="background-color: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Kemeja Orange</button>
                                    <button type="button" @click="form.atasan = 'Batik Nusantara'; form.logo = 'batik'" 
                                            style="background-color: #fefce8; color: #854d0e; border: 1px solid #fef08a;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Batik Nusantara</button>
                                    <button type="button" @click="form.atasan = 'Batik Nusantara (Pagi Olahraga)'; form.logo = 'olahraga'" 
                                            style="background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Batik + Olahraga</button>
                                    <button type="button" @click="form.atasan = 'Batik KORPRI Lengkap'; form.logo = 'korpri'" 
                                            style="background-color: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Batik KORPRI</button>
                                </div>
                            </div>

                            {{-- Card 3: Pakaian Bawahan / Celana (Dropdown Rekomendasi & Input Kustom) --}}
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-amber-50/60 border border-amber-200 shadow-2xs space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-amber-950 flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-amber-600"></span>
                                        <span>Pakaian Bawahan / Celana</span>
                                    </label>
                                    <span class="text-[10.5px] text-amber-800 font-medium">Pilih dari dropdown atau ketik</span>
                                </div>
                                
                                {{-- Dropdown Pilihan Bawahan --}}
                                <div>
                                    <select @change="if($event.target.value === 'custom') {
                                                form.bawahan = '';
                                                $nextTick(() => $refs.bawahanCustomInput && $refs.bawahanCustomInput.focus());
                                            } else if($event.target.value) {
                                                form.bawahan = $event.target.value;
                                            }"
                                            style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                            class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-amber-500 transition mb-2">
                                        <option value="">-- Rekomendasi Dropdown Pakaian Bawahan --</option>
                                        <option value="Celana Hitam">Celana Hitam</option>
                                        <option value="Celana Cream / Khaki">Celana Cream / Khaki</option>
                                        <option value="Celana Bebas Rapi">Celana Bebas Rapi</option>
                                        <option value="Celana Olahraga">Celana Olahraga</option>
                                        <option value="custom">Kustom / Ketik Manual Sendiri</option>
                                    </select>
                                </div>

                                <input type="text" 
                                       x-ref="bawahanCustomInput"
                                       x-model="form.bawahan" 
                                       placeholder="Contoh: Celana Hitam, Celana Jeans, Rok Navy, Celana Olahraga Abu, dll" 
                                       style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                       class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-amber-500 transition" 
                                       required>

                                {{-- Quick Presets Bawahan --}}
                                <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                                    <button type="button" @click="form.bawahan = 'Celana Hitam'" 
                                            style="background-color: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Celana Hitam</button>
                                    <button type="button" @click="form.bawahan = 'Celana Cream / Khaki'" 
                                            style="background-color: #fefce8; color: #854d0e; border: 1px solid #fef08a;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Celana Cream / Khaki</button>
                                    <button type="button" @click="form.bawahan = 'Celana Bebas Rapi'" 
                                            style="background-color: #f8fafc; color: #334155; border: 1px solid #cbd5e1;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Celana Bebas Rapi</button>
                                </div>
                            </div>

                            {{-- Pratinjau Otomatis Ikon Atasan & Bawahan dari Ketikan Kustom --}}
                            <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-indigo-950">Pratinjau Ikon Otomatis</p>
                                    <p class="text-[11px] text-indigo-800/90 mt-0.5 truncate">
                                        Atasan: <strong x-text="form.atasan || '-'"></strong> &bull; Bawahan: <strong x-text="form.bawahan || '-'"></strong>
                                    </p>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Ikon &amp; warna menyesuaikan ketikan Anda dan notifikasi akan terkirim ke seluruh pegawai saat disimpan.</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="w-12 h-12 rounded-xl bg-white border border-indigo-200 flex items-center justify-center shadow-2xs" title="Preview Atasan" x-html="previewShirtSvg()"></div>
                                    <div class="w-12 h-12 rounded-xl bg-white border border-indigo-200 flex items-center justify-center shadow-2xs" title="Preview Bawahan" x-html="previewPantsSvg()"></div>
                                </div>
                            </div>

                            {{-- Card 4: Catatan Tambahan (Card Terpisah) --}}
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-50 border border-slate-200 shadow-2xs space-y-2">
                                <label class="block text-xs font-bold text-slate-800">Catatan Tambahan / Jam Berlaku (Opsional)</label>
                                <textarea x-model="form.deskripsi" 
                                          rows="2" 
                                          placeholder="Contoh: Pagi 07.30 - 10.00 WITA bebas berolahraga; lanjut seragam kerja batik dan celana hitam..." 
                                          style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                          class="w-full text-xs font-semibold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-500 transition"></textarea>
                            </div>

                            <div class="pt-2 flex items-center justify-end gap-2">
                                <button type="button" 
                                        @click="activePakaianTab = 'jadwal'" 
                                        class="px-4 py-2 rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-100 text-xs font-bold transition cursor-pointer">
                                    Batal / Lihat Jadwal
                                </button>
                                <button type="submit" 
                                        :disabled="saving"
                                        class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-white text-xs font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                                    <svg x-show="saving" class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                    @endif

                    {{-- Modal Footer --}}
                    <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between flex-wrap gap-2">
                        <span class="text-[11px] text-gray-500">
                            Ketentuan berpakaian dinas BPS Provinsi Sulawesi Tenggara
                        </span>
                        <div class="flex items-center gap-2">
                            @if($canManagePakaian)
                                <template x-if="activePakaianTab === 'jadwal'">
                                    <button type="button" 
                                            @click="openModal('kelola')" 
                                            class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        <span>Kelola / Edit Form</span>
                                    </button>
                                </template>
                            @endif
                            <button type="button" 
                                    @click="showPakaianModal = false" 
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

        {{-- SISI KANAN: PAPAN NARASI & MAKLUMAT PELAYANAN BPS PROV. SULTRA --}}
        <div x-data="{ activeNarasiTab: 'kinerja' }" class="{{ $todayDc ? 'lg:col-span-7' : 'lg:col-span-12' }} flex flex-col">
            <div class="w-full bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex-1 flex flex-col justify-between">
                <div>
                    {{-- Header Tab Bar --}}
                    <div class="px-4 sm:px-5 py-3 bg-slate-50/90 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 tracking-tight truncate">
                                    Papan Narasi & Maklumat Pelayanan
                                </h3>
                                <p class="text-[10px] sm:text-[10.5px] text-slate-500 truncate">BPS Provinsi Sulawesi Tenggara</p>
                            </div>
                        </div>

                        {{-- Tab Selectors --}}
                        <div class="flex items-center gap-1 p-1 bg-white rounded-xl border border-slate-200/80 shadow-2xs shrink-0 self-start sm:self-auto">
                            <button type="button" 
                                    @click="activeNarasiTab = 'kinerja'"
                                    :class="activeNarasiTab === 'kinerja' ? 'bg-blue-600 text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                    class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">
                                Narasi Kinerja
                            </button>
                            <button type="button" 
                                    @click="activeNarasiTab = 'maklumat'"
                                    :class="activeNarasiTab === 'maklumat' ? 'bg-blue-600 text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                    class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">
                                Maklumat
                            </button>
                            <button type="button" 
                                    @click="activeNarasiTab = 'berakhlak'"
                                    :class="activeNarasiTab === 'berakhlak' ? 'bg-blue-600 text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                    class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">
                                Core Values
                            </button>
                        </div>
                    </div>

                    {{-- Tab Content --}}
                    <div class="p-4 sm:p-5">
                        {{-- Tab 1: Narasi Kinerja & Fokus Kerja --}}
                        <div x-show="activeNarasiTab === 'kinerja'" class="space-y-3">
                            <div class="flex items-start gap-2.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-blue-50 text-blue-700 border border-blue-200 shrink-0 mt-0.5">
                                    Visi BPS
                                </span>
                                <p class="text-xs sm:text-[12.5px] text-slate-700 leading-relaxed font-medium">
                                    <strong>"Penyedia Data Statistik Berkualitas untuk Indonesia Maju."</strong> Seluruh tim kerja BPS Provinsi Sulawesi Tenggara diimbau untuk senantiasa mengawal integritas metodologi sensus/survei, ketepatan waktu pengumpulan data lapangan, serta percepatan penyelesaian notulen rapat dan administrasi penugasan via SIKEREN.
                                </p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-slate-100 text-xs">
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block">Fokus Layanan</span>
                                    <strong class="text-slate-800 text-[11.5px] mt-0.5 block truncate">PST Terpadu</strong>
                                    <p class="text-[10.5px] text-slate-500 mt-0.5 leading-relaxed">8 petugas/hari bersiaga melayani konsultasi statistik, rekomendasi data, dan perpustakaan digital.</p>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block">Satu Data Indonesia</span>
                                    <strong class="text-slate-800 text-[11.5px] mt-0.5 block truncate">Metadata & Sektoral</strong>
                                    <p class="text-[10.5px] text-slate-500 mt-0.5 leading-relaxed">Memperkuat pembinaan statistik sektoral bagi OPD/instansi di seluruh Sulawesi Tenggara.</p>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block">Disiplin Administrasi</span>
                                    <strong class="text-slate-800 text-[11.5px] mt-0.5 block truncate">Notulen & SPJ Tepat</strong>
                                    <p class="text-[10.5px] text-slate-500 mt-0.5 leading-relaxed">Agenda rapat & kegiatan selesai wajib diunggah notulen, presensi QR, dan laporan kegiatan.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 2: Maklumat Pelayanan PST BPS --}}
                        <div x-show="activeNarasiTab === 'maklumat'" style="display: none;" class="space-y-3">
                            <div class="p-3.5 sm:p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 text-emerald-950">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                    <strong class="text-xs sm:text-sm font-bold uppercase tracking-wide text-emerald-900">Maklumat Pelayanan BPS Prov. Sultra:</strong>
                                </div>
                                <p class="text-xs sm:text-[12px] leading-relaxed text-emerald-900/90 italic">
                                    "Dengan ini, kami seluruh pimpinan dan pegawai BPS Provinsi Sulawesi Tenggara menyatakan sanggup menyelenggarakan pelayanan statistik sesuai standar pelayanan yang telah ditetapkan, dan apabila tidak menepati janji ini, kami siap menerima sanksi sesuai ketentuan peraturan perundang-undangan yang berlaku."
                                </p>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500 pt-0.5">
                                <span>📍 Ruang Pelayanan Statistik Terpadu (PST) Lantai 1 BPS Prov Sultra</span>
                                <a href="{{ url('/admin/simpati/jadwal', [], false) }}" class="text-blue-600 hover:underline font-bold text-[11px] inline-flex items-center gap-1">
                                    <span>Lihat Jadwal Piket Petugas PST Hari Ini</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>

                        {{-- Tab 3: Core Values ASN BerAKHLAK & Nilai Inti BPS --}}
                        <div x-show="activeNarasiTab === 'berakhlak'" style="display: none;" class="space-y-3">
                            <div class="flex items-start gap-2.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0 mt-0.5">
                                    Nilai Inti
                                </span>
                                <p class="text-xs sm:text-[12.5px] text-slate-700 leading-relaxed font-medium">
                                    Insan BPS memegang teguh nilai inti <strong>PIA (Profesional, Integritas, Amanah)</strong> serta berorientasi pada <strong>ASN BerAKHLAK</strong>:
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200"><strong>Ber</strong>orientasi Pelayanan</span>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200"><strong>A</strong>kuntabel</span>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200"><strong>K</strong>ompeten</span>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200"><strong>H</strong>armonis</span>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200"><strong>L</strong>oyal</span>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200"><strong>A</strong>daptif</span>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200"><strong>K</strong>olaboratif</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================
        1. STATS METRICS (4 COMPACT SLEEK CARDS)
    ========================================================= --}}
    <div class="stat-cards-grid">
        <!-- Card 1: Total Kegiatan -->
        <div class="stat-card-box" 
             x-data="{
                current: 0,
                target: {{ (int) $jumlah_kegiatan }},
                init() {
                    if (this.target <= 0) { this.current = 0; return; }
                    let start = 0, duration = 300, startTime = null;
                    const step = (timestamp) => {
                        if (!startTime) startTime = timestamp;
                        const progress = Math.min((timestamp - startTime) / duration, 1);
                        const easeOut = 1 - Math.pow(1 - progress, 3);
                        this.current = Math.floor(easeOut * this.target);
                        if (progress < 1) {
                            window.requestAnimationFrame(step);
                        } else {
                            this.current = this.target;
                        }
                    };
                    window.requestAnimationFrame(step);
                }
             }">
            <div class="space-y-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Kegiatan</span>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums leading-tight">
                    <span x-text="current">{{ $jumlah_kegiatan }}</span>
                </h3>
                <p class="text-[10px] text-blue-600 font-semibold bg-blue-50 px-2 py-0.5 rounded-md inline-block">
                    {{ $jumlah_kegiatan_tim ?? 80 }} Kegiatan &bull; {{ $jumlah_rapat ?? 19 }} Rapat
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shrink-0">
                <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
        </div>

        <!-- Card 2: Tugas Saya -->
        <div class="stat-card-box" 
             x-data="{
                current: 0,
                target: {{ (int) $jumlah_kegiatan_saya }},
                init() {
                    if (this.target <= 0) { this.current = 0; return; }
                    let start = 0, duration = 300, startTime = null;
                    const step = (timestamp) => {
                        if (!startTime) startTime = timestamp;
                        const progress = Math.min((timestamp - startTime) / duration, 1);
                        const easeOut = 1 - Math.pow(1 - progress, 3);
                        this.current = Math.floor(easeOut * this.target);
                        if (progress < 1) {
                            window.requestAnimationFrame(step);
                        } else {
                            this.current = this.target;
                        }
                    };
                    window.requestAnimationFrame(step);
                }
             }">
            <div class="space-y-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tugas Saya</span>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-indigo-600 tabular-nums leading-tight">
                    <span x-text="current">{{ $jumlah_kegiatan_saya }}</span>
                </h3>
                <p class="text-[10px] text-indigo-600 font-semibold bg-indigo-50 px-2 py-0.5 rounded-md inline-block">
                    Personal & Penugasan Anda
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 shrink-0">
                <svg class="w-5 h-5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
        </div>

        <!-- Card 3: Sedang Berjalan -->
        <div class="stat-card-box" 
             x-data="{
                current: 0,
                target: {{ (int) $jumlah_kegiatan_belum }},
                init() {
                    if (this.target <= 0) { this.current = 0; return; }
                    let start = 0, duration = 300, startTime = null;
                    const step = (timestamp) => {
                        if (!startTime) startTime = timestamp;
                        const progress = Math.min((timestamp - startTime) / duration, 1);
                        const easeOut = 1 - Math.pow(1 - progress, 3);
                        this.current = Math.floor(easeOut * this.target);
                        if (progress < 1) {
                            window.requestAnimationFrame(step);
                        } else {
                            this.current = this.target;
                        }
                    };
                    window.requestAnimationFrame(step);
                }
             }">
            <div class="space-y-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sedang Berjalan</span>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-amber-600 tabular-nums leading-tight">
                    <span x-text="current">{{ $jumlah_kegiatan_belum }}</span>
                </h3>
                <p class="text-[10px] text-amber-700 font-semibold bg-amber-50 px-2 py-0.5 rounded-md inline-block">
                    Dalam Proses Pelaksanaan
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <!-- Card 4: Kegiatan Selesai -->
        <div class="stat-card-box" 
             x-data="{
                current: 0,
                target: {{ (int) $jumlah_kegiatan_selesai }},
                init() {
                    if (this.target <= 0) { this.current = 0; return; }
                    let start = 0, duration = 300, startTime = null;
                    const step = (timestamp) => {
                        if (!startTime) startTime = timestamp;
                        const progress = Math.min((timestamp - startTime) / duration, 1);
                        const easeOut = 1 - Math.pow(1 - progress, 3);
                        this.current = Math.floor(easeOut * this.target);
                        if (progress < 1) {
                            window.requestAnimationFrame(step);
                        } else {
                            this.current = this.target;
                        }
                    };
                    window.requestAnimationFrame(step);
                }
             }">
            <div class="space-y-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kegiatan Selesai</span>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-emerald-600 tabular-nums leading-tight">
                    <span x-text="current">{{ $jumlah_kegiatan_selesai }}</span>
                </h3>
                <p class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 px-2 py-0.5 rounded-md inline-block">
                    Tuntas & Notulen Siap
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
    </div>

    {{-- 2. TUGAS SAYA & SUB KEGIATAN & DEADLINE (BERADA TEPAT DI BAWAH 4 STAT CARD) --}}

    <div class="tables-two-cols">

        

        <!-- Kotak 1: Tugas Saya -->

        <div class="table-section-box">

            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">

                <div class="flex items-center gap-2.5">

                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>

                    <div>

                        <h3 class="font-bold text-gray-900 text-sm sm:text-base">Tugas Saya</h3>

                    </div>

                </div>

                <a href="{{ url('/tugas-saya') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition">

                    Lihat Semua &rarr;

                </a>

            </div>

            <div class="overflow-x-auto max-h-[380px] overflow-y-auto">

                <table class="min-w-full divide-y divide-gray-100 text-xs text-left">

                    <thead class="bg-gray-50/80 sticky top-0">

                        <tr>

                            <th class="px-6 py-3.5 font-bold text-gray-500 uppercase tracking-wider">Nama Kegiatan</th>

                            <th class="px-6 py-3.5 font-bold text-gray-500 uppercase tracking-wider">Jadwal</th>

                            <th class="px-6 py-3.5 font-bold text-gray-500 uppercase tracking-wider">Status</th>

                        </tr>

                    </thead>

                    <tbody class="divide-y divide-gray-100 bg-white">

                        @forelse($kegiatansSaya->take(6) as $keg)

                        <tr class="hover:bg-blue-50/40 transition">

                            <td class="px-6 py-4">

                                <a href="{{ url('daftarkegiatan/' . $keg->id) }}" class="font-bold text-gray-900 hover:text-blue-600 truncate block max-w-[200px]">

                                    {{ $keg->text }}

                                </a>

                                <span class="text-[11px] text-gray-400 font-medium mt-0.5 block">{{ $keg->jenis }} • PJ: {{ $keg->penanggung_jawab ?: ($keg->pemimpin ?: '-') }}</span>

                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-gray-600 font-medium">

                                {{ $keg->start_date }}

                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">

                                @if($keg->status == 'Selesai' || $keg->notulen_selesai == 1)

                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">SELESAI</span>

                                @elseif($keg->status == 'Disetujui' || $keg->setuju_rapat == 1)

                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">DISETUJUI</span>

                                @else

                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">BERJALAN</span>

                                @endif

                            </td>

                        </tr>

                        @empty

                        <tr>

                            <td colspan="3" class="px-6 py-10 text-center text-gray-400 text-xs">

                                Belum ada kegiatan yang melibatkan akun Anda.

                            </td>

                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>



        <!-- Kotak 2: Sub Kegiatan & Deadline -->

        <div class="table-section-box">

            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">

                <div class="flex items-center gap-2.5">

                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>

                    <div>

                        <h3 class="font-bold text-gray-900 text-sm sm:text-base">Sub Kegiatan & Deadline</h3>

                    </div>

                </div>

                <a href="{{ route('sub-kegiatan.index') }}" class="text-xs font-bold text-amber-700 hover:text-amber-900 transition">

                    Kelola Sub &rarr;

                </a>

            </div>

            <div class="overflow-x-auto max-h-[380px] overflow-y-auto">

                <table class="min-w-full divide-y divide-gray-100 text-xs text-left">

                    <thead class="bg-gray-50/80 sticky top-0">

                        <tr>

                            <th class="px-6 py-3.5 font-bold text-gray-500 uppercase tracking-wider">Sub Kegiatan</th>

                            <th class="px-6 py-3.5 font-bold text-gray-500 uppercase tracking-wider">Deadline</th>

                            <th class="px-6 py-3.5 font-bold text-gray-500 uppercase tracking-wider">Progress</th>

                        </tr>

                    </thead>

                    <tbody class="divide-y divide-gray-100 bg-white">

                        @forelse($subKegiatansSaya->take(6) as $sub)

                        @php $dl = $sub->deadline_status; @endphp

                        <tr class="hover:bg-amber-50/40 transition">

                            <td class="px-6 py-4">

                                <span class="font-bold text-gray-900 block truncate max-w-[190px]">{{ $sub->nama_sub }}</span>

                                <span class="text-[11px] text-gray-400 truncate block mt-0.5">{{ $sub->task ? $sub->task->text : '-' }}</span>

                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">

                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold border {{ $dl['class'] }}">

                                    <span>{{ $dl['label'] }}</span>

                                </span>

                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">

                                <div class="flex items-center gap-2">

                                    <div class="w-16 bg-gray-200 rounded-full h-1.5 overflow-hidden">

                                        <div class="h-1.5 rounded-full {{ $sub->progress >= 100 ? 'bg-emerald-500' : 'bg-blue-600' }}" style="width: {{ $sub->progress }}%"></div>

                                    </div>

                                    <span class="font-bold text-gray-700 text-[10px]">{{ $sub->progress }}%</span>

                                </div>

                            </td>

                        </tr>

                        @empty

                        <tr>

                            <td colspan="3" class="px-6 py-10 text-center text-gray-400 text-xs">

                                Tidak ada sub kegiatan yang sedang ditugaskan.

                            </td>

                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>



    </div>

    {{-- 3. JADWAL RAPAT (RUANGAN & ZOOM) --}}

    <div class="w-full bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-5">

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-100">

                <div class="flex items-center gap-3">

                    <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0">

                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/></svg>

                    </div>

                    <div>

                        <h3 class="text-sm sm:text-base font-bold text-gray-900 leading-tight">Jadwal Rapat</h3>

                        <p class="text-[11px] text-gray-400">Jadwal dan status real-time ruangan rapat & akun Zoom hari ini</p>

                    </div>

                </div>



                <a href="{{ route('booking-ruangan.index') }}" 

                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold rounded-lg shadow-2xs transition shrink-0">

                    <span>Jadwal Rapat &rarr;</span>

                </a>

            </div>



            {{-- 1. RUANGAN RAPAT FISIK (3 Ruangan) --}}

            <div class="space-y-2.5">

                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">

                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center gap-1.5">

                        <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>

                        </svg>

                        Ruangan Rapat Fisik (3 Ruangan)

                    </span>

                    <span class="text-[10px] font-bold text-gray-400">Offline</span>

                </div>



                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">

                    @foreach($dashboardVenuesStatus as $vId => $vStat)

                        @php

                            $ven = $vStat['venue'];

                            $isUse = $vStat['is_in_use'];

                            $activeNow = $vStat['active_now'];

                            $nextBook = $vStat['next_booking'];

                            $tot = $vStat['total_today'];

                        @endphp

                        <div class="p-3 rounded-xl border flex flex-col justify-between transition {{ $isUse ? 'bg-rose-50/40 border-rose-200' : ($tot > 0 ? 'bg-amber-50/30 border-amber-200' : 'bg-gray-50/50 hover:bg-white border-gray-200') }}">

                            <div>

                                <div class="flex items-start justify-between gap-1 mb-1">

                                    <div>

                                        <h4 class="text-xs font-bold text-gray-900 truncate" title="{{ $ven->name }}">{{ $ven->name }}</h4>

                                        <p class="text-[10px] text-gray-400">Kapasitas: {{ $ven->capacity }} Orang</p>

                                    </div>

                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $isUse ? 'bg-rose-100 text-rose-700' : ($tot > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') }}">

                                        {{ $isUse ? 'Terpakai' : ($tot > 0 ? 'Ada Jadwal' : 'Kosong') }}

                                    </span>

                                </div>



                                @if($isUse && $activeNow)

                                    <div class="mt-1.5 p-1.5 bg-white rounded-lg border border-rose-200 text-[10px] space-y-0.5">

                                        <p class="font-bold text-rose-900 truncate">{{ $activeNow->nama_acara }}</p>

                                        <p class="text-rose-700">{{ substr($activeNow->start_time, 0, 5) }} - {{ substr($activeNow->end_time, 0, 5) }}</p>

                                    </div>

                                @elseif($nextBook)

                                    <div class="mt-1 text-[10px] text-amber-800 font-medium">

                                        Jadwal berikutnya: {{ substr($nextBook->start_time, 0, 5) }}

                                    </div>

                                @else

                                    <p class="mt-1 text-[10px] text-emerald-600 font-semibold">Tersedia hari ini</p>

                                @endif

                            </div>



                            <div class="mt-2 pt-1.5 border-t border-gray-100 flex items-center justify-between text-[10px]">

                                <span class="text-gray-400">{{ $tot }} Acara</span>

                                <a href="{{ route('booking-ruangan.index', ['date' => $today]) }}" class="font-bold text-blue-600 hover:underline">

                                    + Booking

                                </a>

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>



            {{-- 2. AKUN ZOOM MEETING DARING (2 Akun) --}}

            <div class="space-y-2.5 pt-1">

                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">

                    <span class="text-xs font-bold text-indigo-700 uppercase tracking-wider flex items-center gap-1.5">

                        <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>

                        </svg>

                        Zoom Meeting Daring (2 Akun)

                    </span>

                    <span class="text-[10px] font-bold text-indigo-400">Online</span>

                </div>



                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">

                    @foreach($dashboardZoomStatus as $zKey => $zStat)

                        @php

                            $zInfo = $zStat['info'];

                            $isUse = $zStat['is_in_use'];

                            $activeNow = $zStat['active_now'];

                        @endphp

                        <div class="p-3 rounded-xl border flex flex-col justify-between transition {{ $isUse ? 'bg-rose-50/40 border-rose-200' : 'bg-indigo-50/20 hover:bg-white border-indigo-100' }}">

                            <div>

                                <div class="flex items-start justify-between gap-1 mb-1">

                                    <h4 class="text-xs font-bold text-indigo-900 truncate" title="{{ $zInfo['name'] }}">{{ $zInfo['name'] }}</h4>

                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 {{ $isUse ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">

                                        {{ $isUse ? 'Digunakan' : 'Tersedia' }}

                                    </span>

                                </div>

                                <p class="text-[10px] text-gray-400 mb-1 truncate">ID: {{ $zInfo['meeting_id'] }}</p>



                                @if($isUse && $activeNow)

                                    <div class="p-1.5 bg-white rounded-lg border border-rose-200 text-[10px]">

                                        <p class="font-bold text-rose-900 truncate">{{ $activeNow->nama_acara }}</p>

                                        <p class="text-rose-700">{{ substr($activeNow->start_time, 0, 5) }} - {{ substr($activeNow->end_time, 0, 5) }}</p>

                                    </div>

                                @else

                                    <p class="text-[10px] text-indigo-700 font-semibold">Siap rapat online</p>

                                @endif

                            </div>



                            <div class="mt-2 pt-1.5 border-t border-gray-100 flex items-center justify-between text-[10px]">

                                <span class="text-gray-400">Zoom Daring</span>

                                <a href="{{ route('booking-ruangan.index', ['date' => $today]) }}" class="font-bold text-indigo-600 hover:underline">

                                    + Pakai Zoom

                                </a>

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>



    </div>



    {{-- ========================================================

        4. GANTT CHART: KETERSEDIAAN WAKTU LOWONG & JADWAL BPS (TERPISAH)

    ========================================================= --}}

    <div class="w-full bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-4" 

         x-data="{ 

             ganttDays: {{ json_encode($ganttDays) }},

             activeDayIndex: {{ $todayGanttIndex }},

             showDetailAgenda: false,

             showProyekTahunan: false,



             get currentDay() {

                 return (this.ganttDays && this.ganttDays.length > 0) 

                     ? (this.ganttDays[this.activeDayIndex] || this.ganttDays[0]) 

                     : null;

             },

             nextDay() {

                 if (this.activeDayIndex < this.ganttDays.length - 1) {

                     this.activeDayIndex++;

                     this.scrollActivePill();

                 }

             },

             prevDay() {

                 if (this.activeDayIndex > 0) {

                     this.activeDayIndex--;

                     this.scrollActivePill();

                 }

             },

             goToToday() {

                 this.activeDayIndex = {{ $todayGanttIndex }};

                 this.scrollActivePill();

             },

             selectDay(idx) {

                 this.activeDayIndex = idx;

                 this.scrollActivePill();

             },

             scrollActivePill() {

                 $nextTick(() => {

                     var el = document.getElementById('ganttDayPill_' + this.activeDayIndex);

                     if (el) el.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });

                 });

             }

         }">



        {{-- 1. HEADER CARD TERPADU: Judul, Navigasi Tanggal, & Stat Lowong --}}

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-gray-100">

            <!-- Judul & Info Jam Kerja -->

            <div class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 font-bold shadow-2xs">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>

                    </svg>

                </div>

                <div>

                    <div class="flex items-center gap-2">

                        <h3 class="text-sm sm:text-base font-bold text-gray-900 leading-tight">Gantt Chart: Ketersediaan Waktu Lowong BPS</h3>

                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black uppercase tracking-wider">Jam Lowong</span>

                    </div>

                    <p class="text-[11px] text-gray-500">Bagan alokasi waktu kerja & deteksi jam bebas (Senin - Kamis: 07:30 - 16:00 | Jumat: 07:30 - 16:30 WITA)</p>

                </div>

            </div>



            <!-- Kontrol Navigasi Tanggal & Status Cepat -->

            <div class="flex items-center gap-2 flex-wrap" x-show="currentDay">

                <!-- Navigasi Hari (< Tanggal >) -->

                <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl p-1 text-xs shadow-2xs">

                    <button type="button" 

                            @click="prevDay()" 

                            :disabled="activeDayIndex <= 0"

                            class="p-1 rounded-lg hover:bg-white text-slate-700 disabled:opacity-30 disabled:cursor-not-allowed transition cursor-pointer"

                            title="Hari Sebelumnya">

                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>

                    </button>

                    <div class="px-2.5 font-bold text-slate-800 flex items-center gap-1.5 whitespace-nowrap">

                        <span x-text="currentDay.full_date"></span>

                        <template x-if="currentDay.is_today">

                            <span class="px-1.5 py-0.2 rounded bg-blue-600 text-white text-[9px] font-extrabold uppercase">Hari Ini</span>

                        </template>

                    </div>

                    <button type="button" 

                            @click="nextDay()" 

                            :disabled="activeDayIndex >= ganttDays.length - 1"

                            class="p-1 rounded-lg hover:bg-white text-slate-700 disabled:opacity-30 disabled:cursor-not-allowed transition cursor-pointer"

                            title="Hari Berikutnya">

                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>

                    </button>

                </div>



                <!-- Badge Lowong & Terisi -->

                <div class="flex items-center gap-1.5 text-xs">

                    <span class="px-2.5 py-1 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-extrabold flex items-center gap-1">

                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>

                        <span x-text="currentDay.total_free_hours + ' Jam Lowong'"></span>

                    </span>

                    <span class="px-2.5 py-1 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 font-extrabold" x-text="currentDay.total_agendas + ' Agenda'"></span>

                </div>

            </div>

        </div>



        {{-- 2. STRIP TANGGAL HORIZONTAL (Pills Cepat Pilih Hari) --}}

        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-thin">

            <template x-for="(day, idx) in ganttDays" :key="day.date">

                <button type="button" 

                        :id="'ganttDayPill_' + idx"

                        @click="selectDay(idx)"

                        :class="activeDayIndex === idx 

                            ? 'bg-blue-600 text-white shadow-xs font-black ring-2 ring-blue-400/40' 

                            : (day.is_today ? 'bg-blue-50 text-blue-800 border-blue-300 font-bold' : 'bg-white hover:bg-slate-100 text-slate-700 border-slate-200')"

                        class="px-2.5 py-1.5 rounded-xl border text-xs shrink-0 transition flex flex-col items-center min-w-[62px] cursor-pointer">

                    <span class="text-[9px] uppercase font-bold opacity-80" x-text="day.day_name.substr(0, 3)"></span>

                    <span class="text-sm font-extrabold leading-tight" x-text="day.day_num"></span>

                    <div class="flex items-center gap-0.5 mt-0.5">

                        <template x-if="day.total_agendas > 0">

                            <span class="w-1.5 h-1.5 rounded-full" :class="activeDayIndex === idx ? 'bg-white' : 'bg-blue-500'"></span>

                        </template>

                        <template x-if="day.total_agendas === 0 && !day.is_weekend">

                            <span class="w-1.5 h-1.5 rounded-full" :class="activeDayIndex === idx ? 'bg-emerald-200' : 'bg-emerald-500'"></span>

                        </template>

                    </div>

                </button>

            </template>

        </div>



        {{-- 3. BAGAN BALOK GANTT TERPADU (TIDAK BERHAMBURAN) --}}

        <template x-if="currentDay">

            <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-2xs">

                {{-- Toolbar Kecil Bagan: Legenda Warna --}}

                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-[11px]">

                    <span class="font-bold text-slate-700 flex items-center gap-1.5">

                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>

                        <span>Timeline Alokasi Waktu Kerja (<span x-text="currentDay.work_hours_label"></span>)</span>

                    </span>

                    <div class="flex items-center gap-3">

                        <span class="flex items-center gap-1 text-emerald-800 font-bold">

                            <span class="w-2.5 h-2.5 rounded bg-emerald-500 inline-block shadow-2xs"></span>

                            <span>Waktu Lowong</span>

                        </span>

                        <span class="flex items-center gap-1 text-indigo-900 font-bold">

                            <span class="w-2.5 h-2.5 rounded bg-indigo-600 inline-block"></span>

                            <span>Rapat</span>

                        </span>

                        <span class="flex items-center gap-1 text-sky-900 font-bold">

                            <span class="w-2.5 h-2.5 rounded bg-sky-500 inline-block"></span>

                            <span>Kegiatan</span>

                        </span>

                    </div>

                </div>



                {{-- Canvas Timeline --}}

                <div class="overflow-x-auto p-4 space-y-3">

                    <div class="min-w-[780px] space-y-3">

                        

                        {{-- Skala Waktu (Ruler Dinamis: 07:30 - 16:00 / 16:30 WITA) - Jelas & Kontras Tinggi --}}

                        <div class="flex items-center bg-slate-100/90 rounded-xl border border-slate-200/80 py-1.5 px-2 shadow-2xs">

                            <div class="w-32 sm:w-36 shrink-0 text-slate-700 font-bold text-xs flex items-center justify-end gap-1.5 pr-4">

                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>

                                <span>Skala Jam:</span>

                            </div>

                            <div class="flex-1 relative h-6 select-none font-sans">

                                <template x-for="(tick, tIdx) in currentDay.ruler_ticks" :key="tIdx">

                                    <span class="absolute top-0 bg-white px-2 py-0.5 rounded-md border border-slate-300 text-slate-900 font-black text-xs shadow-2xs whitespace-nowrap"

                                          :class="tIdx === 0 ? 'left-0' : (tIdx === currentDay.ruler_ticks.length - 1 ? 'right-0' : '-translate-x-1/2')"

                                          :style="tIdx > 0 && tIdx < currentDay.ruler_ticks.length - 1 ? 'left: ' + tick.pct + '%;' : ''"

                                          x-text="tick.time"></span>

                                </template>

                            </div>

                        </div>



                        {{-- JALUR 1: BALOK WAKTU LOWONG --}}

                        <div class="flex items-center">

                            <div class="w-32 sm:w-36 shrink-0 text-right pr-4">

                                <span class="inline-flex items-center gap-1 text-xs font-black text-emerald-900 justify-end">

                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>

                                    <span>Waktu Lowong</span>

                                </span>

                            </div>

                            <div class="flex-1 relative h-10 bg-slate-50 rounded-xl border border-slate-200 p-0.5 flex items-center overflow-hidden">

                                <!-- Garis Grid Background Vertikal Dinamis Sinkron Ticks -->

                                <div class="absolute inset-0 pointer-events-none overflow-hidden">

                                    <template x-for="(tick, tIdx) in currentDay.ruler_ticks" :key="tIdx">

                                        <template x-if="tIdx > 0 && tIdx < currentDay.ruler_ticks.length - 1">

                                            <div class="absolute top-0 bottom-0 border-r border-slate-200/80"

                                                 :style="'left: ' + tick.pct + '%;'"></div>

                                        </template>

                                    </template>

                                </div>



                                <!-- Balok Full Lowong jika 0 agenda -->

                                <template x-if="currentDay.total_agendas === 0">

                                    <a :href="currentDay.url_buat_rapat"

                                       class="absolute inset-x-1 h-8 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white font-extrabold text-xs shadow-xs flex items-center justify-between gap-4 px-3 transition cursor-pointer border border-emerald-400 z-10 overflow-hidden">

                                        <div class="truncate min-w-0 flex items-center gap-2">

                                            <span class="w-2 h-2 rounded-full bg-white animate-ping shrink-0"></span>

                                            <span class="truncate">FULL LOWONG (<span x-text="currentDay.work_hours_label"></span>) • Bebas Agenda</span>

                                        </div>

                                        <div class="shrink-0 pl-3">

                                            <span class="bg-white text-emerald-800 text-[11px] px-3 py-1 rounded-md font-black shadow-2xs whitespace-nowrap inline-flex items-center gap-1 hover:bg-emerald-50 transition">

                                                + Jadwalkan Rapat

                                            </span>

                                        </div>

                                    </a>

                                </template>



                                <!-- Balok-Balok Hijau Slot Lowong -->

                                <template x-if="currentDay.total_agendas > 0">

                                    <template x-for="(fs, fIdx) in currentDay.free_slots" :key="fIdx">

                                        <a :href="currentDay.url_buat_rapat"

                                           :style="'left: ' + fs.left_pct + '%; width: ' + fs.width_pct + '%;'"

                                           :title="'Slot Lowong: ' + fs.start + ' - ' + fs.end + ' WITA (Klik untuk jadwalkan rapat)'"

                                           class="absolute h-8 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white font-extrabold text-[10px] shadow-xs flex items-center justify-between gap-1.5 px-2 transition z-10 cursor-pointer overflow-hidden border border-emerald-400 group">

                                            <span class="truncate min-w-0 flex items-center gap-1 font-mono">

                                                <span class="w-1.5 h-1.5 rounded-full bg-white shrink-0"></span>

                                                <span class="truncate" x-text="fs.start + ' - ' + fs.end"></span>

                                            </span>

                                            <span class="hidden sm:group-hover:inline text-[9px] bg-white text-emerald-800 px-1.5 py-0.5 rounded font-black shrink-0 whitespace-nowrap ml-1 shadow-2xs">

                                                + Buat

                                            </span>

                                        </a>

                                    </template>

                                </template>

                            </div>

                        </div>



                        {{-- JALUR 2+: BALOK AGENDA TERJADWAL --}}

                        <div class="space-y-1.5 pt-1 border-t border-slate-100">

                            <template x-if="currentDay.active_agendas.length === 0">

                                <div class="py-2.5 text-center text-xs text-slate-400 italic bg-slate-50/50 rounded-xl">

                                    Tidak ada agenda terjadwal pada hari ini. Seluruh waktu kerja dapat digunakan untuk menjadwalkan rapat baru.

                                </div>

                            </template>



                            <template x-for="item in currentDay.active_agendas" :key="item.id">

                                <div class="flex items-center">

                                    <!-- Label Kiri Ringkas -->

                                    <div class="w-32 sm:w-36 shrink-0 text-right pr-4">

                                        <div class="flex items-center gap-1 justify-end">

                                            <span :class="item.is_rapat ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700'" 

                                                  class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase shrink-0" 

                                                  x-text="item.jenis"></span>

                                            <span class="text-xs font-bold text-slate-800 truncate" x-text="item.text" :title="item.text"></span>

                                        </div>

                                    </div>



                                    <!-- Balok di Kanvas Timeline -->

                                    <div class="flex-1 relative h-9 bg-slate-50/50 rounded-xl border border-slate-200/60 p-0.5 flex items-center overflow-hidden">

                                        <!-- Garis Grid Background Vertikal Dinamis Sinkron Ticks -->

                                        <div class="absolute inset-0 pointer-events-none overflow-hidden">

                                            <template x-for="(tick, tIdx) in currentDay.ruler_ticks" :key="tIdx">

                                                <template x-if="tIdx > 0 && tIdx < currentDay.ruler_ticks.length - 1">

                                                    <div class="absolute top-0 bottom-0 border-r border-slate-200/60"

                                                         :style="'left: ' + tick.pct + '%;'"></div>

                                                </template>

                                            </template>

                                        </div>



                                        <!-- BALOK AGENDA -->

                                        <a :href="item.url"

                                           :style="'left: ' + item.left_pct + '%; width: ' + item.width_pct + '%;'"

                                           :title="item.text + ' (' + item.start_jam + ' - ' + item.end_jam + ' WITA)\nTempat: ' + item.tempat + '\nPJ: ' + item.pj"

                                           :class="item.is_rapat 

                                               ? 'bg-indigo-600 hover:bg-indigo-700 border-indigo-400 text-white shadow-xs' 

                                               : 'bg-sky-600 hover:bg-sky-700 border-sky-400 text-white shadow-xs'"

                                           class="absolute h-7.5 rounded-lg text-white font-bold text-[10px] shadow-xs flex items-center justify-between gap-2 px-2 transition hover:scale-[1.01] hover:shadow-md z-10 cursor-pointer overflow-hidden border">

                                            <span class="truncate min-w-0 font-extrabold flex items-center gap-1.5">

                                                <span class="w-1.5 h-1.5 rounded-full bg-white shrink-0"></span>

                                                <span class="truncate" x-text="item.text"></span>

                                            </span>

                                            <span class="ml-2 font-mono font-bold text-[9px] bg-black/25 px-1.5 py-0.5 rounded shrink-0 whitespace-nowrap" x-text="item.start_jam + ' - ' + item.end_jam"></span>

                                        </a>

                                    </div>

                                </div>

                            </template>

                        </div>



                    </div>

                </div>



                {{-- 4. FOOTER TERPADU: Slot Lowong & Tombol Aksi (TIDAK BERHAMBURAN) --}}

                <div class="px-4 py-3 bg-slate-50/90 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">

                    <!-- Slot Lowong Tersedia -->

                    <div class="flex items-center gap-2 flex-wrap">

                        <span class="font-bold text-slate-700 text-[11px] flex items-center gap-1 shrink-0">

                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>

                            <span>Jam Lowong Tersedia:</span>

                        </span>



                        <template x-if="currentDay.total_agendas === 0">

                            <span class="text-emerald-800 font-bold text-[11px]" x-text="'Full ' + currentDay.work_hours_label.replace(' WITA', '') + ' (' + currentDay.total_work_hours + ' Jam Bebas)'"></span>

                        </template>



                        <template x-if="currentDay.total_agendas > 0 && currentDay.free_slots.length > 0">

                            <div class="flex items-center gap-1.5 flex-wrap">

                                <template x-for="(fs, fIdx) in currentDay.free_slots" :key="fIdx">

                                    <a :href="currentDay.url_buat_rapat" 

                                       class="px-2 py-0.5 rounded-lg bg-white border border-emerald-300 hover:border-emerald-500 text-emerald-900 font-mono font-bold text-[11px] flex items-center gap-1 shadow-2xs transition">

                                        <span x-text="fs.start + ' - ' + fs.end"></span>

                                        <span class="text-[9px] text-emerald-600 font-sans font-extrabold">+ Jadwalkan</span>

                                    </a>

                                </template>

                            </div>

                        </template>



                        <template x-if="currentDay.total_agendas > 0 && currentDay.free_slots.length === 0">

                            <span class="text-slate-400 italic text-[11px]">Seluruh jam kerja telah terisi agenda.</span>

                        </template>

                    </div>



                    <!-- Tombol Buat Rapat & Toggle Rincian Agenda -->

                    <div class="flex items-center gap-2 shrink-0">

                        <template x-if="currentDay.total_agendas > 0">

                            <button type="button" 

                                    @click="showDetailAgenda = !showDetailAgenda"

                                    class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs transition cursor-pointer">

                                <span x-text="showDetailAgenda ? 'Tutup Daftar Agenda ▲' : 'Lihat ' + currentDay.total_agendas + ' Agenda ▼'"></span>

                            </button>

                        </template>



                        <a :href="currentDay.url_buat_rapat" 

                           class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs flex items-center gap-1 shadow-2xs transition cursor-pointer">

                            <span>+ Buat Rapat</span>

                        </a>

                    </div>

                </div>



                {{-- 5. PANEL DETAIL AGENDA TERJADWAL (Collapsible Rapi, tidak berhamburan) --}}

                <div x-show="showDetailAgenda" x-cloak class="p-4 bg-white border-t border-slate-200 space-y-2">

                    <h4 class="font-extrabold text-xs text-slate-800 flex items-center gap-1.5">

                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>

                        <span>Daftar Agenda Hari <span x-text="currentDay.full_date"></span></span>

                    </h4>

                    <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden text-xs">

                        <template x-for="ag in currentDay.active_agendas" :key="ag.id">

                            <div class="p-2.5 bg-slate-50/50 hover:bg-slate-50 flex items-center justify-between gap-3">

                                <div class="min-w-0 space-y-0.5">

                                    <div class="flex items-center gap-2">

                                        <span :class="ag.is_rapat ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700'" class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase" x-text="ag.jenis"></span>

                                        <span class="font-bold text-slate-900 truncate" x-text="ag.text"></span>

                                    </div>

                                    <p class="text-[11px] text-slate-500">

                                        <span class="font-mono font-bold text-slate-700" x-text="ag.start_jam + ' - ' + ag.end_jam + ' WITA'"></span>

                                        <span> • Tempat: </span><span x-text="ag.tempat"></span>

                                        <span> • PJ: </span><span x-text="ag.pj"></span>

                                    </p>

                                </div>

                                <a :href="ag.url" class="text-blue-600 hover:underline font-bold text-xs shrink-0">Detail &rarr;</a>

                            </div>

                        </template>

                    </div>

                </div>



            </div>

        </template>



        {{-- Accordion Proyek Tim Berjalan Tahun 2026 (Ringkas di bagian bawah) --}}

        <template x-if="currentDay && currentDay.total_proyek_tahunan > 0">

            <div class="pt-1">

                <button type="button" 

                        @click="showProyekTahunan = !showProyekTahunan" 

                        class="text-[11px] font-bold text-slate-500 hover:text-slate-800 flex items-center justify-between w-full p-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 transition cursor-pointer">

                    <span class="flex items-center gap-1.5">

                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>

                        <span>Proyek Tim Berjalan Tahun 2026 (<span x-text="currentDay.total_proyek_tahunan"></span> Proyek)</span>

                    </span>

                    <span class="text-[10px] text-blue-600 underline font-semibold" x-text="showProyekTahunan ? 'Tutup Proyek ▲' : 'Lihat Proyek ▼'"></span>

                </button>



                <div x-show="showProyekTahunan" class="mt-2 space-y-1.5 max-h-40 overflow-y-auto pr-1">

                    <template x-for="p in currentDay.proyek_tahunan" :key="p.id">

                        <div class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 flex items-center justify-between text-[11px]">

                            <div class="flex items-center gap-2 truncate">

                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>

                                <span class="truncate font-medium" x-text="p.text"></span>

                            </div>

                            <a :href="p.url" class="text-blue-600 hover:text-blue-800 font-semibold text-[10px] shrink-0 ml-2">Detail</a>

                        </div>

                    </template>

                </div>

            </div>

        </template>

    </div>



    {{-- ========================================================

        5. KALENDER BULANAN AGENDA BPS (TERPISAH SEBAGAI CARD SENDIRI)

    ========================================================= --}}

    <div class="w-full calendar-section-card bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-4"

         x-data="{ 

             calFilter: 'spesifik',

             setCalFilter(f) {

                 this.calFilter = f;

                 if (window.setCalendarFilter) {

                     window.setCalendarFilter(f);

                 }

             }

         }">



        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3.5 border-b border-gray-100" style="column-gap: 2rem;">

            <div class="flex items-center gap-3 min-w-0 flex-1">

                <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0 font-bold shadow-2xs">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>

                    </svg>

                </div>

                <div class="min-w-0">

                    <div class="flex items-center gap-2 flex-wrap">

                        <h3 class="text-sm sm:text-base font-bold text-gray-900 leading-tight">Kalender Bulanan Agenda BPS</h3>

                        @if(!empty($agendaRoleLabel))

                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">

                                {{ $agendaRoleLabel }}

                            </span>

                        @endif

                    </div>

                    <p class="text-[11px] text-gray-400 mt-0.5">Pantau seluruh agenda rapat dan kegiatan bulanan BPS Provinsi Sulawesi Tenggara sesuai hak akses role Anda</p>

                </div>

            </div>



            {{-- Filter Toolbar untuk Kalender Bulanan (Rata Kanan agar tidak dempet dengan judul/deskripsi) --}}

            <div class="flex flex-col items-end gap-2 shrink-0" style="margin-left: auto;">

                <div class="flex flex-wrap items-center gap-1 bg-gray-100 p-1 rounded-xl border border-gray-200 text-xs">

                    <button type="button" 

                            @click="setCalFilter('spesifik')"

                            :class="calFilter === 'spesifik' ? 'bg-white text-blue-700 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"

                            class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">

                        Agenda Terjadwal

                    </button>

                    <button type="button" 

                            @click="setCalFilter('rapat')"

                            :class="calFilter === 'rapat' ? 'bg-white text-indigo-700 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"

                            class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">

                        Hanya Rapat

                    </button>

                    <button type="button" 

                            @click="setCalFilter('all')"

                            :class="calFilter === 'all' ? 'bg-white text-emerald-700 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"

                            class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">

                        Termasuk Proyek 2026

                    </button>

                    @if($canViewKepalaBpsTab ?? false)

                        <button type="button" 

                                @click="setCalFilter('kepala_bps')"

                                :class="calFilter === 'kepala_bps' ? 'bg-white text-amber-800 font-bold shadow-xs ring-1 ring-amber-300' : 'text-slate-600 hover:text-amber-800'"

                                class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">

                            Agenda Kepala BPS

                        </button>

                    @endif

                </div>



                <div class="hidden sm:flex items-center justify-end gap-3 text-[11px] font-semibold text-slate-500">

                    <div class="flex items-center gap-1.5">

                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600 inline-block"></span>

                        <span>Rapat</span>

                    </div>

                    <div class="flex items-center gap-1.5">

                        <span class="w-2.5 h-2.5 rounded-full bg-sky-500 inline-block"></span>

                        <span>Kegiatan</span>

                    </div>

                    @if($canViewKepalaBpsTab ?? false)

                        <div class="flex items-center gap-1.5">

                            <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: #b45309;"></span>

                            <span>Kepala BPS</span>

                        </div>

                    @endif

                </div>

            </div>

        </div>



        {{-- FullCalendar Element --}}

        <div id="dashboardCalendar" class="min-h-[600px] bg-white rounded-xl p-1"></div>

    </div>



    {{-- ========================================================

        5. PETUGAS BERTUGAS HARI INI (SIMPATI & PELAYANAN BPS)

    ========================================================= --}}

    <div id="petugas-bertugas-hari-ini" class="w-full bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-gray-100">

            <div class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-2xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0">

                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />

                    </svg>

                </div>

                <div>

                    <div class="flex items-center gap-2">

                        <h3 class="text-base sm:text-lg font-bold text-gray-900 leading-tight">Petugas Bertugas Hari Ini</h3>

                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">

                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>

                            {{ \Carbon\Carbon::parse($today)->translatedFormat('l, d F Y') }}

                        </span>

                    </div>

                    <p class="text-xs text-gray-400 mt-0.5">Daftar petugas PST, PPID, Penjaga Kantor, serta Satpam & Cleaning Service yang bertugas</p>

                </div>

            </div>



            <div class="flex items-center gap-2">

                @if(\App\Support\SsoAuth::check() && \App\Support\SsoAuth::user()->canAccessSimpati())

                    <a href="{{ route('simpati.jadwal.index') }}" 

                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold rounded-xl border border-blue-200 transition">

                        <span>Kelola Jadwal SIMPATI &rarr;</span>

                    </a>

                @endif

            </div>

        </div>



        <div class="petugas-hari-ini-grid">

            {{-- =====================================================================
                KOLOM KIRI (7/12): PETUGAS LAYANAN (GABUNGAN PST SESI 1 & 2 + PPID)
            ====================================================================== --}}
            <div class="petugas-hari-ini-kiri rounded-2xl border border-blue-200/80 bg-blue-50/20 p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-blue-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-extrabold text-[11px] shadow-xs">
                            PL
                        </div>
                        <div>
                            <h4 class="text-sm font-black text-gray-900">Petugas Layanan</h4>
                            <p class="text-[11px] text-gray-500">Pelayanan Statistik Terpadu (PST 2 Sesi) &amp; Petugas PPID</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10.5px] font-bold text-blue-700 bg-blue-100 px-2.5 py-1 rounded-lg">
                            {{ count($petugasHariIni['pst'] ?? []) }} PST
                        </span>
                        <span class="text-[10.5px] font-bold text-indigo-700 bg-indigo-100 px-2.5 py-1 rounded-lg">
                            {{ count($petugasHariIni['ppid'] ?? []) }} PPID
                        </span>
                    </div>
                </div>

                {{-- Sesi 1 & Sesi 2 Berdampingan (Sesuai Sketsa: Kiri Sesi 1 + PPID di bawah, Kanan Sesi 2) --}}
                <div x-data="{
                    getTimeStr() {
                        const d = new Date();
                        return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
                    },
                    curTime: '',
                    isFriday: (new Date()).getDay() === 5,
                    init() {
                        this.curTime = this.getTimeStr();
                        this.isFriday = (new Date()).getDay() === 5;
                        setInterval(() => {
                            this.curTime = this.getTimeStr();
                            this.isFriday = (new Date()).getDay() === 5;
                        }, 10000);
                    },
                    get s1End() { return this.isFriday ? '11:30' : '12:00'; },
                    get isS1Active() { return this.curTime >= '08:00' && this.curTime < this.s1End; },
                    get isS1Done() { return this.curTime >= this.s1End; },
                    get isS2Active() { return this.curTime >= '13:00' && this.curTime <= '15:30'; },
                    get isS2Done() { return this.curTime > '15:30'; }
                }" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @php
                        $sortPstOfficers = function($collection) {
                            return $collection->sort(function($a, $b) {
                                $nipA = $a->niplama ?? ($a->petugas_bertugas->niplama ?? ($a->user->niplama ?? ''));
                                $namaA = $a->petugas_bertugas->nama_lengkap ?? ($a->nama ?? ($a->user->nama_lengkap ?? ''));
                                $nipB = $b->niplama ?? ($b->petugas_bertugas->niplama ?? ($b->user->niplama ?? ''));
                                $namaB = $b->petugas_bertugas->nama_lengkap ?? ($b->nama ?? ($b->user->nama_lengkap ?? ''));
                                
                                $isFlA = class_exists(\App\Support\PstRotationHelper::class)
                                    ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipA, $namaA)
                                    : false;
                                $isFlB = class_exists(\App\Support\PstRotationHelper::class)
                                    ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipB, $namaB)
                                    : false;
                                if ($isFlA !== $isFlB) {
                                    return $isFlA ? -1 : 1;
                                }
                                return strcasecmp($namaA, $namaB);
                            })->values();
                        };

                        $rawS1 = collect($petugasHariIni['pst'] ?? [])->filter(fn($p) => ($p->sesi ?? 1) == 1)->values();
                        $rawS2 = collect($petugasHariIni['pst'] ?? [])->filter(fn($p) => ($p->sesi ?? 1) == 2)->values();
                        $pstSesi1 = $sortPstOfficers($rawS1);
                        $pstSesi2 = $sortPstOfficers($rawS2);
                        $ppidAll = collect($petugasHariIni['ppid'] ?? []);
                        $ppidSesi1 = $ppidAll->first(fn($p) => (int)($p->sesi ?? 1) === 1);
                        $ppidSesi2 = $ppidAll->first(fn($p) => (int)($p->sesi ?? 1) === 2);
                        $authUser = \App\Support\SsoAuth::user();
                        $authUid = $authUser ? (int)$authUser->id : 0;
                        $authNip = $authUser ? trim((string)($authUser->niplama ?? '')) : '';
                        $authNamaFirst = $authUser ? trim(explode(',', $authUser->nama_lengkap ?? '')[0]) : '';
                        $isAdminPstOrSuper = $canManagePst ?? ($authUser && $authUser->isAdmin());
                    @endphp

                    {{-- KOLOM 1: SESI 1 (PAGI) — PST + PPID DI BAWAH --}}
                    <div :class="isS1Active ? 'bg-emerald-50/50 border-emerald-500 ring-2 ring-emerald-500/25 shadow-sm' : 'bg-white border-slate-200 shadow-2xs'"
                         class="rounded-2xl p-3.5 border transition-all duration-300 flex flex-col justify-between space-y-3">
                        <div class="space-y-2.5">
                            <div :class="isS1Active ? 'border-emerald-200' : 'border-slate-100'"
                                 class="border-b pb-2.5">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <template x-if="isS1Active">
                                        <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-black uppercase tracking-wider bg-emerald-600 text-white border border-emerald-600 shadow-xs shrink-0">
                                            Sesi 1 (Pagi)
                                        </span>
                                    </template>
                                    <template x-if="!isS1Active">
                                        <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-black uppercase tracking-wider bg-slate-100 text-slate-800 border border-slate-300 shadow-2xs shrink-0">
                                            Sesi 1 (Pagi)
                                        </span>
                                    </template>
                                    <template x-if="isS1Active">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 shrink-0 animate-pulse">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Aktif
                                        </span>
                                    </template>
                                    <template x-if="!isS1Active && isS1Done">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-600 text-white shrink-0">
                                            Selesai
                                        </span>
                                    </template>
                                    <template x-if="!isS1Active && !isS1Done">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 shrink-0">
                                            Mulai 08:00
                                        </span>
                                    </template>
                                </div>
                                <div :class="isS1Active ? 'text-emerald-800 font-bold' : 'text-slate-600 font-semibold'"
                                     class="flex items-center gap-1.5 text-[11px] font-mono">
                                    <svg :class="isS1Active ? 'text-emerald-600' : 'text-slate-500'"
                                         class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span x-text="isFriday ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA'">{{ \Carbon\Carbon::now('Asia/Makassar')->isFriday() ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA' }}</span>
                                </div>
                            </div>

                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-blue-700 px-0.5">Petugas PST (Sesi 1)</p>
                            <div class="space-y-2">
                                @forelse($pstSesi1 as $p)
                                    @php
                                        $u = $p->petugas_bertugas ?? $p->user ?? null;
                                        $namaP = $u->nama_lengkap ?? ($p->nama ?? 'Petugas');
                                        $nipP = trim((string)($p->niplama ?? ($u->niplama ?? '')));
                                        $isFrontliner = class_exists(\App\Support\PstRotationHelper::class)
                                            ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipP, $namaP)
                                            : false;
                                        $status = $p->status_ketersediaan ?? ($p->status ?? 'Bertugas');
                                        $statusLower = strtolower(trim($status));
                                        $isDiganti = in_array($statusLower, ['diganti', 'digantikan']);
                                        $isBerhalangan = in_array($statusLower, ['berhalangan', 'izin', 'cuti', 'sakit']);
                                        $isHadir = in_array($statusLower, ['hadir', 'selesai']);
                                        $penggantiNama = $p->pengganti_nama
                                            ?? (is_object($p->pengganti ?? null) ? ($p->pengganti->nama_lengkap ?? ($p->pengganti->nama ?? null)) : (is_string($p->pengganti ?? null) ? $p->pengganti : null));
                                        if ($isDiganti && empty($penggantiNama) && !empty($p->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $p->keterangan, $mPeng)) {
                                            $penggantiNama = trim($mPeng[1]);
                                        }
                                        $isOwnRow = ($authUid > 0 && (int)($p->user_id ?? 0) === $authUid)
                                            || ($authNip !== '' && $nipP !== '' && $authNip === $nipP)
                                            || ($authNamaFirst !== '' && stripos($namaP, $authNamaFirst) !== false);
                                        $hasReplacement = !empty($penggantiNama);
                                        $displayNama = $hasReplacement ? $penggantiNama : $namaP;
                                        $isMeReplacement = $hasReplacement && (
                                            ($authUid > 0 && (int)($p->pengganti_user_id ?? 0) === $authUid)
                                            || ($authNamaFirst !== '' && stripos($penggantiNama, $authNamaFirst) !== false)
                                        );
                                        $canReportAbsent = !empty($p->id) && !$hasReplacement && !$isBerhalangan && ($isOwnRow || $isAdminPstOrSuper);
                                        $canOpenClaim = !empty($p->id) && !$hasReplacement && ($isBerhalangan || !empty($p->klaim_dibuka)) && !$isOwnRow;
                                    @endphp
                                    <div class="p-2.5 rounded-xl transition border {{ $hasReplacement ? 'bg-amber-50/70 border-amber-300 ring-1 ring-amber-300/40' : (!$hasReplacement && $isBerhalangan ? 'bg-rose-50/80 border-rose-200' : ($isFrontliner ? 'bg-purple-50/80 border-purple-200 ring-1 ring-purple-300/30' : 'bg-white border-slate-200 shadow-2xs hover:border-slate-300')) }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <p class="text-xs font-black truncate text-slate-900">
                                                        {{ $displayNama }}
                                                    </p>
                                                    @if($isFrontliner)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-extrabold uppercase tracking-wider shadow-2xs shrink-0" style="background-color: #7c3aed; color: #ffffff; border: 1px solid #6d28d9;">FRONTLINER</span>
                                                    @endif
                                                    @if($isMeReplacement)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase shrink-0" style="background-color: #2563eb; color: #ffffff;">Tugas Anda</span>
                                                    @endif
                                                </div>
                                                <p class="text-[10px] font-medium {{ $isFrontliner ? 'text-purple-700 font-semibold' : 'text-slate-600' }} truncate mt-0.5">
                                                    {{ $isFrontliner ? 'Baris 1: Petugas Frontliner PST' : ($u->role_label ?? 'Petugas Layanan PST') }}
                                                </p>
                                                @if($hasReplacement)
                                                    <p class="text-[10px] font-bold text-amber-800 truncate mt-0.5">
                                                        Menggantikan: {{ $namaP }}
                                                    </p>
                                                @endif
                                            </div>
                                            @if($hasReplacement)
                                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border"
                                                      style="background-color: #fef3c7; color: #92400e; border-color: #f59e0b;">
                                                    Pengganti
                                                </span>
                                            @elseif($isBerhalangan)
                                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border bg-rose-100 text-rose-700 border-rose-300">
                                                    {{ ucfirst($status) }}
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border"
                                                      :style="isS1Active ? 'background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;' : 'background-color: #f1f5f9; color: #475569; border-color: #cbd5e1;'">
                                                    {{ ucfirst($status) }}
                                                </span>
                                            @endif
                                        </div>
                                        @if(!$hasReplacement && $canOpenClaim)
                                            <div class="mt-2 flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-rose-100/80 border border-rose-200">
                                                <span class="text-[10px] font-bold text-rose-800">Butuh pengganti!</span>
                                                <button type="button" onclick="window.openPstClaimPopup({{ (int)$p->id }}, null)"
                                                        class="px-2.5 py-1 rounded-md text-[10px] font-extrabold text-white transition cursor-pointer" style="background-color: #059669;">
                                                    Gantikan Sekarang
                                                </button>
                                            </div>
                                        @elseif(!$hasReplacement && $canReportAbsent)
                                            <div class="mt-1.5 flex justify-end">
                                                <button type="button" onclick="window.laporBerhalanganPst({{ (int)$p->id }}, '{{ addslashes($namaP) }}')"
                                                        class="text-[10px] font-bold text-rose-600 hover:text-rose-800 hover:underline cursor-pointer">
                                                    Berhalangan? Cari Pengganti &rarr;
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic py-2 text-center">Belum ada petugas Sesi 1</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- PPID Sesi 1 di Bagian Bawah Kolom 1 (1 Orang Pagi) --}}
                        <div class="border-t border-indigo-100" style="margin-top: 1.25rem; padding-top: 1rem;">
                            <div class="flex items-center justify-between" style="margin-bottom: 0.75rem;">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Petugas PPID (Sesi 1)</span>
                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold bg-indigo-100 text-indigo-700">1 Petugas</span>
                            </div>
                            @if($ppidSesi1)
                                @php
                                    $uPpid1 = $ppidSesi1->petugas_bertugas ?? $ppidSesi1->user ?? null;
                                    $stPpid1 = $ppidSesi1->status_ketersediaan ?? 'Bertugas';
                                    $namaPpid1 = !empty($ppidSesi1->pengganti_nama)
                                        ? $ppidSesi1->pengganti_nama
                                        : ($uPpid1->nama_lengkap ?? ($ppidSesi1->nama ?? 'Petugas PPID'));
                                    $asalPpid1 = $uPpid1->nama_lengkap ?? ($ppidSesi1->nama ?? '');
                                @endphp
                                <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-2.5">
                                    <div class="min-w-0">
                                        <p class="text-xs font-black text-indigo-950 truncate">{{ $namaPpid1 }}</p>
                                        @if(!empty($ppidSesi1->pengganti_nama))
                                            <p class="text-[10px] font-bold text-amber-800 truncate mt-0.5">Menggantikan: {{ $asalPpid1 }}</p>
                                        @else
                                            <p class="text-[10px] text-indigo-700/80 truncate mt-0.5">
                                                Layanan Informasi Publik &bull; {{ \Carbon\Carbon::now('Asia/Makassar')->isFriday() ? '08:00–11:30' : '08:00–12:00' }} WITA
                                            </p>
                                        @endif
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border shrink-0"
                                          :style="isS1Active ? 'background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;' : 'background-color: #f1f5f9; color: #475569; border-color: #cbd5e1;'">
                                        {{ ucfirst($stPpid1) }}
                                    </span>
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-400 italic text-center">
                                    Tidak ada jadwal PPID Sesi 1 hari ini.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- KOLOM 2: SESI 2 (SIANG) — PST --}}
                    <div :class="isS2Active ? 'bg-amber-50/50 border-amber-500 ring-2 ring-amber-500/25 shadow-sm' : 'bg-white border-slate-200 shadow-2xs'"
                         class="rounded-2xl p-3.5 border transition-all duration-300 flex flex-col justify-between space-y-3">
                        <div class="space-y-2.5">
                            <div :class="isS2Active ? 'border-amber-200' : 'border-slate-100'"
                                 class="border-b pb-2.5">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <template x-if="isS2Active">
                                        <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-black uppercase tracking-wider bg-amber-500 text-white border border-amber-500 shadow-xs shrink-0">
                                            Sesi 2 (Siang)
                                        </span>
                                    </template>
                                    <template x-if="!isS2Active">
                                        <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-black uppercase tracking-wider bg-slate-100 text-slate-800 border border-slate-300 shadow-2xs shrink-0">
                                            Sesi 2 (Siang)
                                        </span>
                                    </template>
                                    <template x-if="isS2Active">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300 shrink-0 animate-pulse">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                            Aktif
                                        </span>
                                    </template>
                                    <template x-if="!isS2Active && isS2Done">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-600 text-white shrink-0">
                                            Selesai
                                        </span>
                                    </template>
                                    <template x-if="!isS2Active && !isS2Done">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 shrink-0">
                                            Mulai 13:00
                                        </span>
                                    </template>
                                </div>
                                <div :class="isS2Active ? 'text-amber-800 font-bold' : 'text-slate-600 font-semibold'"
                                     class="flex items-center gap-1.5 text-[11px] font-mono">
                                    <svg :class="isS2Active ? 'text-amber-600' : 'text-slate-500'"
                                         class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>13:00 - 15:30 WITA</span>
                                </div>
                            </div>

                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-blue-700 px-0.5">Petugas PST (Sesi 2)</p>
                            <div class="space-y-2">
                                @forelse($pstSesi2 as $p)
                                    @php
                                        $u = $p->petugas_bertugas ?? $p->user ?? null;
                                        $namaP = $u->nama_lengkap ?? ($p->nama ?? 'Petugas');
                                        $nipP = trim((string)($p->niplama ?? ($u->niplama ?? '')));
                                        $isFrontliner = class_exists(\App\Support\PstRotationHelper::class)
                                            ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipP, $namaP)
                                            : false;
                                        $status = $p->status_ketersediaan ?? ($p->status ?? 'Bertugas');
                                        $statusLower = strtolower(trim($status));
                                        $isDiganti = in_array($statusLower, ['diganti', 'digantikan']);
                                        $isBerhalangan = in_array($statusLower, ['berhalangan', 'izin', 'cuti', 'sakit']);
                                        $isHadir = in_array($statusLower, ['hadir', 'selesai']);
                                        $penggantiNama = $p->pengganti_nama
                                            ?? (is_object($p->pengganti ?? null) ? ($p->pengganti->nama_lengkap ?? ($p->pengganti->nama ?? null)) : (is_string($p->pengganti ?? null) ? $p->pengganti : null));
                                        if ($isDiganti && empty($penggantiNama) && !empty($p->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $p->keterangan, $mPeng)) {
                                            $penggantiNama = trim($mPeng[1]);
                                        }
                                        $isOwnRow = ($authUid > 0 && (int)($p->user_id ?? 0) === $authUid)
                                            || ($authNip !== '' && $nipP !== '' && $authNip === $nipP)
                                            || ($authNamaFirst !== '' && stripos($namaP, $authNamaFirst) !== false);
                                        $hasReplacement = !empty($penggantiNama);
                                        $displayNama = $hasReplacement ? $penggantiNama : $namaP;
                                        $isMeReplacement = $hasReplacement && (
                                            ($authUid > 0 && (int)($p->pengganti_user_id ?? 0) === $authUid)
                                            || ($authNamaFirst !== '' && stripos($penggantiNama, $authNamaFirst) !== false)
                                        );
                                        $canReportAbsent = !empty($p->id) && !$hasReplacement && !$isBerhalangan && ($isOwnRow || $isAdminPstOrSuper);
                                        $canOpenClaim = !empty($p->id) && !$hasReplacement && ($isBerhalangan || !empty($p->klaim_dibuka)) && !$isOwnRow;
                                    @endphp
                                    <div class="p-2.5 rounded-xl transition border {{ $hasReplacement ? 'bg-amber-50/70 border-amber-300 ring-1 ring-amber-300/40' : (!$hasReplacement && $isBerhalangan ? 'bg-rose-50/80 border-rose-200' : ($isFrontliner ? 'bg-purple-50/80 border-purple-200 ring-1 ring-purple-300/30' : 'bg-white border-slate-200 shadow-2xs hover:border-slate-300')) }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <p class="text-xs font-black truncate text-slate-900">
                                                        {{ $displayNama }}
                                                    </p>
                                                    @if($isFrontliner)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-extrabold uppercase tracking-wider shadow-2xs shrink-0" style="background-color: #7c3aed; color: #ffffff; border: 1px solid #6d28d9;">FRONTLINER</span>
                                                    @endif
                                                    @if($isMeReplacement)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase shrink-0" style="background-color: #2563eb; color: #ffffff;">Tugas Anda</span>
                                                    @endif
                                                </div>
                                                <p class="text-[10px] font-medium {{ $isFrontliner ? 'text-purple-700 font-semibold' : 'text-slate-600' }} truncate mt-0.5">
                                                    {{ $isFrontliner ? 'Baris 1: Petugas Frontliner PST' : ($u->role_label ?? 'Petugas Layanan PST') }}
                                                </p>
                                                @if($hasReplacement)
                                                    <p class="text-[10px] font-bold text-amber-800 truncate mt-0.5">
                                                        Menggantikan: {{ $namaP }}
                                                    </p>
                                                @endif
                                            </div>
                                            @if($hasReplacement)
                                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border"
                                                      style="background-color: #fef3c7; color: #92400e; border-color: #f59e0b;">
                                                    Pengganti
                                                </span>
                                            @elseif($isBerhalangan)
                                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border bg-rose-100 text-rose-700 border-rose-300">
                                                    {{ ucfirst($status) }}
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border"
                                                      :style="isS2Active ? 'background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;' : 'background-color: #f1f5f9; color: #475569; border-color: #cbd5e1;'">
                                                    {{ ucfirst($status) }}
                                                </span>
                                            @endif
                                        </div>
                                        @if(!$hasReplacement && $canOpenClaim)
                                            <div class="mt-2 flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-rose-100/80 border border-rose-200">
                                                <span class="text-[10px] font-bold text-rose-800">Butuh pengganti!</span>
                                                <button type="button" onclick="window.openPstClaimPopup({{ (int)$p->id }}, null)"
                                                        class="px-2.5 py-1 rounded-md text-[10px] font-extrabold text-white transition cursor-pointer" style="background-color: #059669;">
                                                    Gantikan Sekarang
                                                </button>
                                            </div>
                                        @elseif(!$hasReplacement && $canReportAbsent)
                                            <div class="mt-1.5 flex justify-end">
                                                <button type="button" onclick="window.laporBerhalanganPst({{ (int)$p->id }}, '{{ addslashes($namaP) }}')"
                                                        class="text-[10px] font-bold text-rose-600 hover:text-rose-800 hover:underline cursor-pointer">
                                                    Berhalangan? Cari Pengganti &rarr;
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic py-2 text-center">Belum ada petugas Sesi 2</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- PPID Sesi 2 di Bagian Bawah Kolom 2 (1 Orang Siang) --}}
                        <div class="border-t border-indigo-100" style="margin-top: 1.25rem; padding-top: 1rem;">
                            <div class="flex items-center justify-between" style="margin-bottom: 0.75rem;">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Petugas PPID (Sesi 2)</span>
                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold bg-indigo-100 text-indigo-700">1 Petugas</span>
                            </div>
                            @if($ppidSesi2)
                                @php
                                    $uPpid2 = $ppidSesi2->petugas_bertugas ?? $ppidSesi2->user ?? null;
                                    $stPpid2 = $ppidSesi2->status_ketersediaan ?? 'Bertugas';
                                    $namaPpid2 = !empty($ppidSesi2->pengganti_nama)
                                        ? $ppidSesi2->pengganti_nama
                                        : ($uPpid2->nama_lengkap ?? ($ppidSesi2->nama ?? 'Petugas PPID'));
                                    $asalPpid2 = $uPpid2->nama_lengkap ?? ($ppidSesi2->nama ?? '');
                                @endphp
                                <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-2.5">
                                    <div class="min-w-0">
                                        <p class="text-xs font-black text-indigo-950 truncate">{{ $namaPpid2 }}</p>
                                        @if(!empty($ppidSesi2->pengganti_nama))
                                            <p class="text-[10px] font-bold text-amber-800 truncate mt-0.5">Menggantikan: {{ $asalPpid2 }}</p>
                                        @else
                                            <p class="text-[10px] text-indigo-700/80 truncate mt-0.5">Layanan Informasi Publik &bull; 13:00–15:30 WITA</p>
                                        @endif
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border shrink-0"
                                          :style="isS2Active ? 'background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;' : 'background-color: #f1f5f9; color: #475569; border-color: #cbd5e1;'">
                                        {{ ucfirst($stPpid2) }}
                                    </span>
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-400 italic text-center">
                                    Tidak ada jadwal PPID Sesi 2 hari ini.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- =====================================================================
                KOLOM KANAN (5/12): ATAS = SATPAM 2 SHIFT (12 JAM + ABSEN & EVALUASI)
                                    BAWAH = CLEANING SERVICE STANDBY PER LANTAI 1-4 & HALAMAN
            ====================================================================== --}}
            <div class="petugas-hari-ini-kanan space-y-5">

                {{-- 1. JADWAL SATPAM (2 SHIFT x 12 JAM + ABSENSI + EVALUASI) --}}
                @php
                    $satpamAll = collect($petugasHariIni['satpam'] ?? []);
                    $satpamShift1 = $satpamAll->filter(fn($s) => ($s->sesi ?? 1) == 1)->values();
                    $satpamShift2 = $satpamAll->filter(fn($s) => ($s->sesi ?? 1) == 2)->values();
                    $satpamHourNow = (int) \Carbon\Carbon::now('Asia/Makassar')->format('H');
                    $isSatpamShift1Active = ($satpamHourNow >= 8 && $satpamHourNow < 20);
                    $isSatpamShift2Active = ($satpamHourNow >= 20 || $satpamHourNow < 8);
                @endphp
                <div class="rounded-2xl border border-amber-200/90 bg-amber-50/25 p-4 sm:p-5 space-y-3.5">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-amber-100">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-amber-600 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-black text-gray-900 truncate">Jadwal Satpam (Shift 12 Jam)</h4>
                                <p class="text-[10.5px] text-gray-500">08:00–20:00 &amp; 20:00–08:00 WITA &bull; Wajib Absen</p>
                            </div>
                        </div>
                        @if($canManageSatpam ?? false)
                            <button type="button" onclick="window.openSatpamEvaluasiModal()"
                                    class="px-2.5 py-1.5 rounded-xl text-[10.5px] font-bold bg-amber-600 hover:bg-amber-700 text-white shadow-xs transition shrink-0 cursor-pointer">
                                Evaluasi Satpam
                            </button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- KOTAK 1: SHIFT 1 (08:00 - 20:00) --}}
                        <div class="rounded-xl bg-white border border-amber-200 p-3 space-y-2 shadow-2xs">
                            <div class="flex items-center justify-between pb-1.5 border-b border-amber-100">
                                <span class="text-[10.5px] font-black uppercase tracking-wider text-amber-900">Shift 1</span>
                                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800">08:00 - 20:00</span>
                            </div>
                            <div class="space-y-2">
                                @forelse($satpamShift1 as $sp)
                                    @php
                                        $stSp = $sp->status_ketersediaan ?? ($sp->status ?? 'Bertugas');
                                        $hasMasuk = !empty($sp->absen_masuk_at);
                                        $hasPulang = !empty($sp->absen_pulang_at);
                                    @endphp
                                    <div class="p-2 rounded-lg bg-slate-50/80 border border-slate-200/80 space-y-1.5">
                                        <div class="flex items-start justify-between gap-1.5">
                                            <div class="min-w-0">
                                                <p class="text-xs font-black text-slate-900 truncate">{{ $sp->nama }}</p>
                                                @if(!empty($sp->wa_link))
                                                    <a href="{{ $sp->wa_link }}" target="_blank" class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 hover:underline mt-0.5">
                                                        <span>&#128222; {{ $sp->no_wa }}</span>
                                                    </a>
                                                @else
                                                    <p class="text-[10px] text-slate-500">{{ $sp->no_wa ?? '-' }}</p>
                                                @endif
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 border"
                                                  style="{{ $stSp === 'Tidak Hadir' ? 'background-color: #ffe4e6; color: #be123c; border-color: #fda4af;' : ($isSatpamShift1Active && $stSp !== 'Selesai' ? 'background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;' : 'background-color: #f1f5f9; color: #475569; border-color: #cbd5e1;') }}">
                                                {{ $stSp }}
                                            </span>
                                        </div>
                                        @if(!empty($sp->id))
                                            <div class="flex items-center justify-between gap-1 pt-1 border-t border-slate-200/60">
                                                <span class="text-[9.5px] text-slate-500 font-mono">
                                                    @if($hasMasuk)
                                                        M: {{ \Carbon\Carbon::parse($sp->absen_masuk_at)->format('H:i') }}
                                                        @if($hasPulang) | P: {{ \Carbon\Carbon::parse($sp->absen_pulang_at)->format('H:i') }} @endif
                                                    @else
                                                        Belum absen
                                                    @endif
                                                </span>
                                                <div class="flex items-center gap-1">
                                                    @if($canAbsenSatpam ?? false)
                                                        @if(!$hasMasuk)
                                                            <button type="button" onclick="window.absenSatpam({{ (int)$sp->id }}, 'masuk', '{{ addslashes($sp->nama) }}')"
                                                                    class="px-2 py-0.5 rounded text-[9.5px] font-bold text-white cursor-pointer" style="background-color: #059669;">
                                                                Absen Masuk
                                                            </button>
                                                        @elseif(!$hasPulang)
                                                            <button type="button" onclick="window.absenSatpam({{ (int)$sp->id }}, 'pulang', '{{ addslashes($sp->nama) }}')"
                                                                    class="px-2 py-0.5 rounded text-[9.5px] font-bold text-white cursor-pointer" style="background-color: #2563eb;">
                                                                Absen Pulang
                                                            </button>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-[11px] text-slate-400 italic text-center py-2">Belum ada jadwal Shift 1</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- KOTAK 2: SHIFT 2 (20:00 - 08:00) --}}
                        <div class="rounded-xl bg-white border border-slate-300 p-3 space-y-2 shadow-2xs">
                            <div class="flex items-center justify-between pb-1.5 border-b border-slate-200">
                                <span class="text-[10.5px] font-black uppercase tracking-wider text-slate-900">Shift 2</span>
                                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-slate-800 text-white">20:00 - 08:00</span>
                            </div>
                            <div class="space-y-2">
                                @forelse($satpamShift2 as $sp)
                                    @php
                                        $stSp = $sp->status_ketersediaan ?? ($sp->status ?? 'Bertugas');
                                        $hasMasuk = !empty($sp->absen_masuk_at);
                                        $hasPulang = !empty($sp->absen_pulang_at);
                                    @endphp
                                    <div class="p-2 rounded-lg bg-slate-50/80 border border-slate-200/80 space-y-1.5">
                                        <div class="flex items-start justify-between gap-1.5">
                                            <div class="min-w-0">
                                                <p class="text-xs font-black text-slate-900 truncate">{{ $sp->nama }}</p>
                                                @if(!empty($sp->wa_link))
                                                    <a href="{{ $sp->wa_link }}" target="_blank" class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 hover:underline mt-0.5">
                                                        <span>&#128222; {{ $sp->no_wa }}</span>
                                                    </a>
                                                @else
                                                    <p class="text-[10px] text-slate-500">{{ $sp->no_wa ?? '-' }}</p>
                                                @endif
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 border"
                                                  style="{{ $stSp === 'Tidak Hadir' ? 'background-color: #ffe4e6; color: #be123c; border-color: #fda4af;' : ($isSatpamShift2Active && $stSp !== 'Selesai' ? 'background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;' : 'background-color: #f1f5f9; color: #475569; border-color: #cbd5e1;') }}">
                                                {{ $stSp }}
                                            </span>
                                        </div>
                                        @if(!empty($sp->id))
                                            <div class="flex items-center justify-between gap-1 pt-1 border-t border-slate-200/60">
                                                <span class="text-[9.5px] text-slate-500 font-mono">
                                                    @if($hasMasuk)
                                                        M: {{ \Carbon\Carbon::parse($sp->absen_masuk_at)->format('H:i') }}
                                                        @if($hasPulang) | P: {{ \Carbon\Carbon::parse($sp->absen_pulang_at)->format('H:i') }} @endif
                                                    @else
                                                        Belum absen
                                                    @endif
                                                </span>
                                                <div class="flex items-center gap-1">
                                                    @if($canAbsenSatpam ?? false)
                                                        @if(!$hasMasuk)
                                                            <button type="button" onclick="window.absenSatpam({{ (int)$sp->id }}, 'masuk', '{{ addslashes($sp->nama) }}')"
                                                                    class="px-2 py-0.5 rounded text-[9.5px] font-bold text-white cursor-pointer" style="background-color: #059669;">
                                                                Absen Masuk
                                                            </button>
                                                        @elseif(!$hasPulang)
                                                            <button type="button" onclick="window.absenSatpam({{ (int)$sp->id }}, 'pulang', '{{ addslashes($sp->nama) }}')"
                                                                    class="px-2 py-0.5 rounded text-[9.5px] font-bold text-white cursor-pointer" style="background-color: #2563eb;">
                                                                Absen Pulang
                                                            </button>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-[11px] text-slate-400 italic text-center py-2">Belum ada jadwal Shift 2</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. JADWAL CLEANING SERVICE (CS) STANDBY PER LANTAI (LANTAI 1-4 & HALAMAN) --}}
                @php
                    $csTodayList = collect($petugasHariIni['cs'] ?? []);
                    $areaOrder = [
                        'Lantai 1'        => 1,
                        'Lantai 2'        => 2,
                        'Lantai 3'        => 3,
                        'Lantai 2 & 3'    => 4,
                        'Lantai 4'        => 5,
                        'Halaman & Taman' => 6,
                        'Halaman / Taman' => 6,
                    ];
                    $csTodaySorted = $csTodayList->sortBy(fn($c) => $areaOrder[$c->area_tugas ?? ''] ?? 99)->values();
                @endphp
                <div class="rounded-2xl border border-teal-200/90 bg-teal-50/25 p-4 sm:p-5 space-y-3.5">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-teal-100">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-teal-600 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-15l1.5 1.5L14 8l-1.5-1.5L11 5zm5 5l1.5 1.5L19 12l-1.5-1.5L16 10zM9 15l1.5 1.5L12 18l-1.5-1.5L9 15z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-black text-gray-900 truncate">Jadwal Cleaning Service (CS)</h4>
                                <p class="text-[10.5px] text-gray-500">Penempatan Tetap Lantai 1–4 &amp; Halaman</p>
                            </div>
                        </div>
                        <span class="text-[10.5px] font-bold text-teal-800 bg-teal-100 px-2.5 py-1 rounded-lg shrink-0">
                            {{ $csTodaySorted->count() }} Area
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @forelse($csTodaySorted as $csItem)
                            @php
                                $csActiveName = !empty($csItem->pengganti_nama) ? $csItem->pengganti_nama : ($csItem->nama ?? 'Petugas CS');
                                $csActiveWa   = !empty($csItem->pengganti_nama) ? ($csItem->pengganti_wa ?: $csItem->no_wa) : ($csItem->no_wa ?? '-');
                                $csActiveLink = !empty($csItem->pengganti_nama) ? ($csItem->pengganti_wa_link ?: $csItem->wa_link) : ($csItem->wa_link ?? null);
                                $isCsDiganti  = !empty($csItem->pengganti_nama);
                            @endphp
                            <div class="p-2.5 rounded-xl bg-white border {{ $isCsDiganti ? 'border-amber-300 bg-amber-50/40' : 'border-teal-200/70' }} shadow-2xs space-y-1.5">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-teal-100 text-teal-900 border border-teal-200">
                                        {{ $csItem->area_tugas ?? 'Area Gedung' }}
                                    </span>
                                    @if(!empty($csItem->id) && ($canAbsenSatpam ?? false))
                                        <button type="button"
                                                onclick="window.openCsGantiModal({{ (int)$csItem->id }}, '{{ addslashes($csItem->area_tugas ?? 'Area') }}', '{{ addslashes($csItem->nama ?? '') }}')"
                                                class="text-[10px] font-bold text-slate-500 hover:text-teal-700 hover:underline cursor-pointer"
                                                title="Ganti dengan rekan CS lain">
                                            Ganti
                                        </button>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-xs font-black text-slate-900 truncate">{{ $csActiveName }}</p>
                                    @if($isCsDiganti)
                                        <p class="text-[9.5px] text-amber-800 truncate">Menggantikan: {{ $csItem->nama }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between gap-1.5 pt-1 border-t border-slate-100">
                                    @if(!empty($csActiveLink))
                                        <a href="{{ $csActiveLink }}" target="_blank"
                                           class="inline-flex items-center gap-1 text-[10.5px] font-bold text-emerald-700 hover:text-emerald-900 hover:underline truncate">
                                            <span>&#128222; {{ $csActiveWa }}</span>
                                        </a>
                                    @else
                                        <span class="text-[10px] text-slate-400">{{ $csActiveWa }}</span>
                                    @endif
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $isCsDiganti ? 'bg-amber-100 text-amber-800' : 'bg-teal-50 text-teal-700' }}">
                                        {{ $isCsDiganti ? 'Diganti' : 'Standby' }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="sm:col-span-2 bg-white rounded-xl p-4 text-center border border-gray-100 text-xs text-gray-400 italic">
                                Petugas Cleaning Service standby Lantai 1–4 dan Halaman.
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>

    </div>



    </div>



{{-- POP-UP MODAL DETAIL EVENT KALENDER --}}

<div id="calendarEventModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">

    <!-- Backdrop Blur -->

    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" onclick="closeCalendarModal()"></div>



    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">

        <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100">

            <!-- Header Modal -->

            <div id="modalHeaderBg" class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4 flex items-center justify-between text-white">

                <div class="flex items-center gap-2.5">

                    <div id="modalEventIcon" class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">

                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>

                    </div>

                    <div>

                        <span id="modalEventBadge" class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-white/20 text-white">Kegiatan</span>

                        <h3 class="text-sm font-bold leading-6 text-white truncate max-w-[280px] sm:max-w-[340px]" id="modalEventTitle">Detail Agenda</h3>

                    </div>

                </div>

                <button type="button" onclick="closeCalendarModal()" class="text-white/80 hover:text-white rounded-lg p-1 transition focus:outline-none">

                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>

                </button>

            </div>



            <!-- Body Modal -->

            <div class="p-6 space-y-4 text-xs">

                <!-- Agenda / Nama Acara Lengkap -->

                <div class="bg-gray-50 rounded-xl p-3.5 border border-gray-100">

                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Nama Agenda / Acara</p>

                    <p class="text-sm font-bold text-gray-900 leading-snug" id="modalEventAgenda">-</p>

                </div>



                <!-- Info Grid: Waktu, Lokasi, PJ, Tim, Status -->

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Tanggal & Jadwal</p>

                        <p class="font-bold text-gray-800" id="modalEventDate">-</p>

                        <p class="text-gray-500 font-medium mt-0.5" id="modalEventTime">-</p>

                    </div>



                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Tempat / Ruangan</p>

                        <p class="font-bold text-gray-800 truncate" id="modalEventPlace">-</p>

                    </div>



                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Penanggung Jawab (PJ)</p>

                        <p class="font-bold text-gray-800 truncate" id="modalEventPj">-</p>

                    </div>



                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Tim / Fungsi</p>

                        <p class="font-bold text-gray-800 truncate" id="modalEventTim">-</p>

                    </div>

                    <div class="bg-amber-50/70 p-3 rounded-xl border border-amber-200">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700 mb-1">Ditunjuk Oleh (PJ)</p>

                        <p class="font-bold text-amber-950 truncate" id="modalEventAssigner">-</p>

                    </div>

                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Dibuat Oleh</p>

                        <p class="font-bold text-gray-800 truncate" id="modalEventCreator">-</p>

                    </div>

                </div>



                <!-- Status Pelaksanaan -->

                <div class="flex items-center justify-between px-3.5 py-2.5 bg-blue-50/60 rounded-xl border border-blue-100">

                    <span class="font-medium text-blue-900">Status Pelaksanaan</span>

                    <span id="modalEventStatus" class="font-bold text-blue-700 bg-white px-2.5 py-0.5 rounded-lg border border-blue-200 shadow-2xs">-</span>

                </div>

            </div>



            <!-- Footer Modal -->

            <div class="bg-gray-50 px-6 py-3.5 flex items-center justify-end gap-2.5 border-t border-gray-100">

                <button type="button" onclick="closeCalendarModal()" class="px-4 py-2 bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 text-xs font-semibold rounded-xl transition">

                    Tutup

                </button>

                <a id="modalEventLink" href="#" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition">

                    <span>Buka Detail Kegiatan</span>

                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>

                </a>

            </div>

        </div>

    </div>

</div>

@endsection



@push('scripts')

<!-- FullCalendar JS -->

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/id.js"></script>

<script>

function openCalendarModal(event) {

    var props = event.extendedProps || {};

    var isRapat = props.jenis === 'Rapat';



    // Header styling based on jenis

    var headerBg = document.getElementById('modalHeaderBg');

    if (isRapat) {

        headerBg.className = 'bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4 flex items-center justify-between text-white';

    } else {

        headerBg.className = 'bg-gradient-to-r from-blue-600 to-sky-600 px-6 py-4 flex items-center justify-between text-white';

    }



    document.getElementById('modalEventBadge').textContent = props.jenis || (isRapat ? 'Rapat' : 'Kegiatan');

    document.getElementById('modalEventTitle').textContent = props.raw_title || event.title;

    document.getElementById('modalEventAgenda').textContent = props.agenda || props.raw_title || event.title;

    

    var dateStr = props.start_formatted || '-';

    if (props.end_formatted && props.end_formatted !== props.start_formatted && props.end_formatted !== '-') {

        dateStr += ' s.d. ' + props.end_formatted;

    }

    document.getElementById('modalEventDate').textContent = dateStr;

    document.getElementById('modalEventTime').textContent = props.jam || '-';

    document.getElementById('modalEventPlace').textContent = props.tempat || '-';

    document.getElementById('modalEventPj').textContent = props.pj || '-';

    document.getElementById('modalEventTim').textContent = props.tim || '-';

    var assignerEl = document.getElementById('modalEventAssigner');
    if (assignerEl) assignerEl.textContent = props.ditunjuk_oleh || props.pj || '-';

    var creatorEl = document.getElementById('modalEventCreator');
    if (creatorEl) creatorEl.textContent = props.dibuat_oleh || props.pj || '-';

    document.getElementById('modalEventStatus').textContent = props.status || 'Terjadwal';

    

    var linkBtn = document.getElementById('modalEventLink');

    if (event.url) {

        linkBtn.href = event.url;

        linkBtn.style.display = 'inline-flex';

    } else {

        linkBtn.style.display = 'none';

    }



    var modal = document.getElementById('calendarEventModal');

    modal.classList.remove('hidden');

}



function closeCalendarModal() {

    var modal = document.getElementById('calendarEventModal');

    if (modal) modal.classList.add('hidden');

}



document.addEventListener('keydown', function(e) {

    if (e.key === 'Escape') closeCalendarModal();

});



window.calendarRawEvents = {!! json_encode($calendarEvents) !!};

window.currentCalendarFilter = 'spesifik';



document.addEventListener("DOMContentLoaded", function() {

    var calendarEl = document.getElementById('dashboardCalendar');

    if (!calendarEl) return;



    var calendar = new FullCalendar.Calendar(calendarEl, {

        locale: 'id',

        initialView: 'dayGridMonth',

        headerToolbar: {

            left: 'prev,next today',

            center: 'title',

            right: 'dayGridMonth,timeGridWeek,listMonth'

        },

        buttonText: {

            today: 'Hari Ini',

            month: 'Bulan',

            week: 'Minggu',

            list: 'Daftar'

        },

        dayMaxEvents: 2,

        dayMaxEventRows: 2,

        moreLinkClick: 'popover',

        moreLinkText: function(num) {

            return '+' + num + ' lainnya';

        },

        height: 680,

        aspectRatio: 1.6,

        events: function(fetchInfo, successCallback, failureCallback) {

            var all = window.calendarRawEvents || [];

            var filter = window.currentCalendarFilter || 'spesifik';

            // Tentukan bulan aktif yang sedang ditampilkan (midpoint fetchInfo selalu berada di tengah bulan aktif)
            var midDate = new Date((fetchInfo.start.getTime() + fetchInfo.end.getTime()) / 2);
            var activeYm = midDate.getFullYear() + '-' + String(midDate.getMonth() + 1).padStart(2, '0');

            var filtered = all.filter(function(ev) {

                var props = ev.extendedProps || {};
                var evStartYm = props.start_ym || (typeof ev.start === 'string' ? ev.start.slice(0, 7) : '');

                if (filter === 'kepala_bps') {

                    // Tampilkan hanya agenda Kepala BPS (Rapat & Kegiatan) yang dimulai di bulan aktif (tidak mengambil kegiatan lintas/bulan kemarin)
                    return !!props.is_kepala_bps && !props.is_tahunan && evStartYm === activeYm;

                } else if (filter === 'rapat') {

                    return props.jenis === 'Rapat' && evStartYm === activeYm;

                } else if (filter === 'spesifik') {

                    // Hanya tampilkan agenda yang benar-benar dimulai pada bulan ini (jangan masukkan kegiatan dari bulan kemarin / proyek tahunan)
                    return !props.is_tahunan && evStartYm === activeYm;

                } else {

                    // Tab "Termasuk Proyek 2026": tampilkan semua termasuk proyek lintas bulan / tahunan
                    return true;

                }

            });

            successCallback(filtered);

        },

        eventClick: function(info) {

            info.jsEvent.preventDefault();

            openCalendarModal(info.event);

        },

        eventMouseEnter: function(info) {

            var props = info.event.extendedProps;

            var tip = info.event.title + '\nPJ: ' + (props.pj || '-') + '\nDibuat Oleh: ' + (props.dibuat_oleh || props.pj || '-') + '\nTim: ' + (props.tim || '-') + '\nTempat: ' + (props.tempat || '-') + '\nStatus: ' + (props.status || '-');

            info.el.setAttribute('title', tip);

        }

    });



    window.calendar = calendar;

    calendar.render();



    window.setCalendarFilter = function(filter) {

        window.currentCalendarFilter = filter;

        if (window.calendar) {

            window.calendar.refetchEvents();

        }

    };



    setTimeout(function() {

        calendar.updateSize();

    }, 150);



    window.addEventListener('resize', function() {

        calendar.updateSize();

    });

});

// =========================================================================
// INTERAKSI PETUGAS HARI INI: PST BERHALANGAN, ABSEN & EVALUASI SATPAM, CS
// =========================================================================
window.__csPoolList = @json($csPoolList ?? []);
window.__satpamOfficialList = @json(\App\Support\PstRotationHelper::OFFICIAL_SATPAM);

window.laporBerhalanganPst = async function(jadwalId, namaPetugas) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const res = await Swal.fire({
        title: 'Lapor Berhalangan & Cari Pengganti',
        html: '<p class="text-xs text-slate-600 mb-3">Notifikasi permintaan pengganti akan otomatis dikirim ke seluruh rekan se-kategori (<strong>Frontliner &rarr; Frontliner</strong> atau <strong>Petugas PST &rarr; Petugas PST</strong>). Siapa cepat dia yang menggantikan.</p>'
            + '<input id="swalAlasanPst" class="swal2-input !text-xs !m-0 !w-full" placeholder="Alasan berhalangan (misal: Dinas luar / Izin / Sakit)">',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Kirim Notifikasi Pengganti',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        preConfirm: () => document.getElementById('swalAlasanPst')?.value?.trim() || 'Berhalangan hadir'
    });
    if (!res.isConfirmed) return;

    Swal.fire({ title: 'Mengirim Notifikasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const r = await fetch('/api/simpati/jadwal/' + jadwalId + '/lapor-berhalangan', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({ alasan: res.value })
        });
        const data = await r.json();
        if (r.ok && data.success) {
            await Swal.fire({ icon: 'success', title: 'Notifikasi Terkirim!', text: data.message, confirmButtonColor: '#059669' });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal melaporkan berhalangan.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
};

window.absenSatpam = async function(jadwalId, tipe, namaSatpam) {
    if (!@json((bool)($canAbsenSatpam ?? false))) {
        Swal.fire({ icon: 'warning', title: 'Akses Dibatasi', text: 'Hanya Super Admin, Admin Satpam, atau Admin CS yang dapat melakukan absensi Satpam.' });
        return;
    }
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const label = tipe === 'masuk' ? 'Absen Masuk Shift' : 'Absen Pulang Shift';
    const res = await Swal.fire({
        title: label + ' — ' + namaSatpam,
        html: '<p class="text-xs text-slate-600 mb-2">Waktu absen akan tercatat otomatis (WITA) untuk memastikan kehadiran shift 12 jam.</p>'
            + '<input id="swalCatatanSatpam" class="swal2-input !text-xs !m-0 !w-full" placeholder="Catatan opsional (misal: Pos jaga aman / serah terima shift)">',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Catat ' + label,
        cancelButtonText: 'Batal',
        confirmButtonColor: tipe === 'masuk' ? '#059669' : '#2563eb',
        preConfirm: () => document.getElementById('swalCatatanSatpam')?.value?.trim() || ''
    });
    if (!res.isConfirmed) return;

    Swal.fire({ title: 'Menyimpan Absensi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const r = await fetch('{{ route("simpati.satpam.absen", [], false) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({ jadwal_id: jadwalId, tipe: tipe, catatan: res.value })
        });
        const data = await r.json();
        if (r.ok && data.success) {
            await Swal.fire({ icon: 'success', title: 'Absensi Tercatat!', text: data.message, confirmButtonColor: '#059669' });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal mencatat absensi.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
};

window.openSatpamEvaluasiModal = async function() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    let historyHtml = '<p class="text-[11px] text-slate-400 italic">Memuat riwayat evaluasi...</p>';
    try {
        const hRes = await fetch('{{ route("simpati.satpam.evaluasi.index", [], false) }}', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const hData = await hRes.json();
        if (hData.success && Array.isArray(hData.data) && hData.data.length > 0) {
            historyHtml = '<div class="max-h-36 overflow-y-auto space-y-1.5 text-left">' + hData.data.slice(0, 6).map(item =>
                '<div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px]">'
                + '<div class="flex items-center justify-between gap-2"><strong class="text-slate-900">' + item.nama_satpam + '</strong>'
                + '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">' + item.kategori + ' (Skor ' + item.skor + '/5)</span></div>'
                + '<p class="text-slate-600 mt-0.5">' + item.catatan + '</p>'
                + '<p class="text-[10px] text-slate-400 mt-0.5">' + item.tanggal + ' • ' + item.shift + ' • Oleh: ' + item.evaluator_nama + '</p>'
                + '</div>'
            ).join('') + '</div>';
        } else {
            historyHtml = '<p class="text-[11px] text-slate-400 italic">Belum ada catatan evaluasi Satpam.</p>';
        }
    } catch (e) {}

    const opts = (window.__satpamOfficialList || []).map(s => '<option value="' + s.nama + '">' + s.nama + ' (' + s.no_wa + ')</option>').join('');

    const res = await Swal.fire({
        title: 'Evaluasi Kinerja & Kedisiplinan Satpam',
        width: 560,
        html: '<div class="text-left space-y-2.5 text-xs">'
            + '<div><label class="block font-bold text-slate-700 mb-1">Pilih Satpam</label>'
            + '<select id="evalSatpamNama" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">' + opts + '</select></div>'
            + '<div class="grid grid-cols-2 gap-2">'
            + '<div><label class="block font-bold text-slate-700 mb-1">Shift</label>'
            + '<select id="evalSatpamShift" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">'
            + '<option value="1">Shift 1 (08:00 - 20:00)</option><option value="2">Shift 2 (20:00 - 08:00)</option></select></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Kategori Evaluasi</label>'
            + '<select id="evalSatpamKategori" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">'
            + '<option value="Kedisiplinan">Kedisiplinan</option>'
            + '<option value="Keterlambatan">Keterlambatan</option>'
            + '<option value="Tidak Hadir / Bolos">Tidak Hadir / Bolos</option>'
            + '<option value="Kelalaian Tugas">Kelalaian Tugas</option>'
            + '<option value="Kinerja Positif">Kinerja Positif</option></select></div></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Skor Penilaian (1 = Sangat Kurang, 5 = Sangat Baik)</label>'
            + '<select id="evalSatpamSkor" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">'
            + '<option value="5">5 — Sangat Baik</option><option value="4">4 — Baik</option><option value="3" selected>3 — Cukup</option><option value="2">2 — Kurang (Perlu Pembinaan)</option><option value="1">1 — Buruk (Peringatan)</option></select></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Catatan / Temuan Evaluasi *</label>'
            + '<textarea id="evalSatpamCatatan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Tuliskan detail temuan, keterlambatan, atau catatan kinerja..."></textarea></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Tindak Lanjut (Opsional)</label>'
            + '<input id="evalSatpamTindak" type="text" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Misal: Teguran lisan / Pembinaan / Apresiasi"></div>'
            + '<div class="pt-2 border-t border-slate-200"><p class="font-bold text-slate-700 mb-1.5">Riwayat Evaluasi Terbaru:</p>' + historyHtml + '</div>'
            + '</div>',
        showCancelButton: true,
        confirmButtonText: 'Simpan Evaluasi',
        cancelButtonText: 'Tutup',
        confirmButtonColor: '#d97706',
        preConfirm: () => {
            const catatan = document.getElementById('evalSatpamCatatan')?.value?.trim() || '';
            if (!catatan) {
                Swal.showValidationMessage('Catatan evaluasi wajib diisi.');
                return false;
            }
            return {
                nama_satpam: document.getElementById('evalSatpamNama')?.value,
                shift: document.getElementById('evalSatpamShift')?.value,
                kategori: document.getElementById('evalSatpamKategori')?.value,
                skor: document.getElementById('evalSatpamSkor')?.value,
                catatan: catatan,
                tindak_lanjut: document.getElementById('evalSatpamTindak')?.value?.trim() || ''
            };
        }
    });

    if (!res.isConfirmed) return;
    Swal.fire({ title: 'Menyimpan Evaluasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const r = await fetch('{{ route("simpati.satpam.evaluasi.store", [], false) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(res.value)
        });
        const data = await r.json();
        if (r.ok && data.success) {
            Swal.fire({ icon: 'success', title: 'Evaluasi Tersimpan!', text: data.message, confirmButtonColor: '#059669' });
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal menyimpan evaluasi.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
};

window.openCsGantiModal = async function(jadwalId, areaLabel, namaAsal) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const csOptions = (window.__csPoolList || [])
        .filter(c => (c.nama || '').toLowerCase() !== (namaAsal || '').toLowerCase())
        .map(c => '<option value="' + c.nama + '">' + c.nama + (c.no_wa ? ' (' + c.no_wa + ')' : '') + '</option>')
        .join('');

    const res = await Swal.fire({
        title: 'Ganti Petugas CS — ' + areaLabel,
        html: '<div class="text-left space-y-2.5 text-xs">'
            + '<p class="text-slate-600">Petugas terjadwal: <strong>' + namaAsal + '</strong></p>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Pilih Rekan CS Pengganti</label>'
            + '<select id="csPenggantiSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">' + csOptions + '</select></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Alasan (Opsional)</label>'
            + '<input id="csPenggantiAlasan" type="text" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Misal: Izin / Sakit / Tukar shift"></div>'
            + '</div>',
        showCancelButton: true,
        confirmButtonText: 'Simpan Pengganti CS',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0d9488',
        preConfirm: () => ({
            pengganti_nama: document.getElementById('csPenggantiSelect')?.value,
            alasan: document.getElementById('csPenggantiAlasan')?.value?.trim() || ''
        })
    });
    if (!res.isConfirmed || !res.value.pengganti_nama) return;

    Swal.fire({ title: 'Memperbarui Jadwal CS...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const r = await fetch('{{ route("simpati.cs.ganti", [], false) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                jadwal_id: jadwalId,
                pengganti_nama: res.value.pengganti_nama,
                alasan: res.value.alasan
            })
        });
        const data = await r.json();
        if (r.ok && data.success) {
            await Swal.fire({ icon: 'success', title: 'Berhasil Diganti!', text: data.message, confirmButtonColor: '#0d9488' });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal mengganti petugas CS.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
};

</script>

@endpush