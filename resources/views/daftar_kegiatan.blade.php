@extends('layouts.app')

@section('title', 'Kelola Kegiatan - Sikeren')
@section('header_title', 'Kelola Kegiatan')

@section('content')
@php
    $totalKegiatan = count($kegiatans) + count($kegiatans2);
    $menungguApprove = 0;
    $berjalan = 0;
    $selesai = 0;

    foreach ($kegiatans as $k) {
        if ($k->setuju_rapat == 0) {
            $menungguApprove++;
        } elseif ($k->setuju_rapat == 1) {
            if (!empty($k->notulen) || ($k->notulen_selesai ?? 0) == 1) {
                $selesai++;
            } else {
                $berjalan++;
            }
        }
    }
    foreach ($kegiatans2 as $k2) {
        if ($k2->status == 'Selesai') {
            $selesai++;
        } elseif ($k2->setuju_rapat == 3 || $k2->status == 'Ditolak' || $k2->status_pemimpin == 'Ditolak') {
            // ditolak
        } elseif ($k2->setuju_rapat == 1 || $k2->status == 'Disetujui' || $k2->status_pemimpin == 'Disetujui') {
            $berjalan++;
        } else {
            $menungguApprove++;
        }
    }

    $currentUser = \App\Support\SsoAuth::user();
    $isPjUser = $currentUser && ($currentUser->isKetuaTimOrPj() || $currentUser->isAdmin());
@endphp

<style>
    .meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        color: #475569;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 3px 8px;
        border-radius: 6px;
        white-space: nowrap;
    }
</style>

<div class="space-y-6 pb-12 max-w-7xl mx-auto" x-data="{ 
    expandedSub: null, 
    openPstModal: false,
    showPstRow: true,
    pstTab: 'today',
    pstSearch: '',
    approvalModal: { open: false, id: null, text: '', pj: '', jenis: 'Kegiatan' },
    statusModal: { open: false, id: null, text: '', currentStatus: 'Sedang Berjalan', newStatus: 'Sedang Berjalan', alasan: '' },
    petugasModal: { open: false, kegiatan: '', tanggal: '', jam: '', tempat: '', petugas: [] }
}" @close-sub.window="expandedSub = null">

    {{-- HEADER SECTION & ACTION BUTTONS --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="min-w-0">
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100 whitespace-nowrap">
                    Pengelolaan Tim
                </span>
                <span class="text-xs text-slate-300">•</span>
                <span class="text-xs text-slate-500 font-medium whitespace-nowrap font-bold uppercase tracking-wider text-slate-600">BPS PROV SULTRA</span>
            </div>
            <h2 class="text-lg sm:text-xl font-black text-slate-800 tracking-tight leading-tight">
                Kelola Kegiatan & Sub Kegiatan
            </h2>
        </div>
        <div class="flex items-center gap-2 flex-wrap shrink-0">
            @if($isPjUser)
                <a href="{{ route('ketua-tim.create') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all duration-150 whitespace-nowrap">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Kegiatan Baru</span>
                </a>
                <a href="{{ url('/rapat') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl shadow-2xs hover:border-slate-300 transition-all duration-150 whitespace-nowrap">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span>Buat Rapat</span>
                </a>
                <a href="{{ route('sub-kegiatan.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl shadow-2xs hover:border-slate-300 transition-all duration-150 whitespace-nowrap">
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <span>Sub Kegiatan</span>
                </a>
            @endif
            <a href="{{ route('agenda.downloadWord') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 text-xs font-semibold rounded-xl transition-all duration-150 whitespace-nowrap">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Unduh Agenda (.docx)</span>
            </a>
        </div>
    </div>

    {{-- ALERT NOTIFICATIONS --}}
    @if (session('success'))
    <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div>
                <h4 class="text-xs font-bold text-emerald-900">Operasi Berhasil</h4>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    </div>
    @endif

    @if (session('error_access'))
    <div class="bg-amber-50 border border-amber-200 p-4 rounded-xl shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <h4 class="text-xs font-bold text-amber-900">Akses Dibatasi</h4>
                <p class="text-xs text-amber-700 mt-0.5">{{ session('error_access') }}</p>
            </div>
        </div>
    </div>
    @endif

    {{-- KPI STATS SUMMARY CARDS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs hover:shadow-xs transition flex items-center justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Total Kegiatan</p>
                <h3 class="text-2xl font-black text-slate-800 tracking-tight mt-0.5">{{ $totalKegiatan }}</h3>
                <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md mt-1 inline-block border border-blue-100">Semua Agenda</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs hover:shadow-xs transition flex items-center justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Sedang Berjalan</p>
                <h3 class="text-2xl font-black text-sky-600 tracking-tight mt-0.5">{{ $berjalan }}</h3>
                <span class="text-[10px] font-semibold text-sky-700 bg-sky-50 px-2 py-0.5 rounded-md mt-1 inline-block border border-sky-100">Proses</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0 border border-sky-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs hover:shadow-xs transition flex items-center justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Menunggu Persetujuan</p>
                <h3 class="text-2xl font-black text-amber-600 tracking-tight mt-0.5">{{ $menungguApprove }}</h3>
                <span class="text-[10px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md mt-1 inline-block border border-amber-100">Review</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs hover:shadow-xs transition flex items-center justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Kegiatan Selesai</p>
                <h3 class="text-2xl font-black text-emerald-600 tracking-tight mt-0.5">{{ $selesai }}</h3>
                <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md mt-1 inline-block border border-emerald-100">Tuntas</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
    </div>

    {{-- MAIN TABS & FILTERABLE TABLES --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        
        {{-- Tab Navigation & Controls --}}
        <div class="border-b border-gray-200 px-6 pt-4 pb-0 bg-gray-50/40 flex flex-col md:flex-row md:items-center justify-between gap-4">
            
            <div class="flex items-center gap-2 -mb-px">
                <button type="button" 
                        onclick="switchTab('tab-kegiatan')" 
                        id="btn-tab-kegiatan" 
                        class="tab-btn active px-4 py-3 text-xs font-bold border-b-2 border-blue-600 text-blue-600 flex items-center gap-2 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                    <span>Daftar Kegiatan Penugasan</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 ml-1">
                        {{ count($kegiatans2) + 1 }}
                    </span>
                </button>
            </div>

            <div class="pb-3 flex items-center gap-2.5 flex-wrap sm:flex-nowrap">
                <div class="relative min-w-[220px]">
                    <input type="text" 
                           id="tableSearchInput" 
                           onkeyup="filterTable()" 
                           placeholder="Cari kegiatan, tim, PJ..." 
                           class="w-full pl-8 pr-3 py-2 text-xs rounded-xl border border-gray-200 bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                    <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- ==========================================
            TAB 1: TABEL DAFTAR KEGIATAN PENUGASAN DENGAN DROPDOWN SUB KEGIATAN
        =========================================== --}}
        <div id="panel-tab-kegiatan" class="tab-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left" id="kegiatanTable">
                    <thead class="bg-gray-50/80 text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="px-4 sm:px-5 py-3">Nama Kegiatan & Tim</th>
                            <th scope="col" class="px-4 sm:px-5 py-3">Rentang Waktu</th>
                            <th scope="col" class="px-4 sm:px-5 py-3">Wilayah / Lokasi</th>
                            <th scope="col" class="px-4 sm:px-5 py-3">PJ & Sub Kegiatan</th>
                            <th scope="col" class="px-4 sm:px-5 py-3">Status Persetujuan</th>
                            <th scope="col" class="px-4 sm:px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-xs">
                        {{-- ==============================================================
                            BARIS TUNGGAL KHUSUS PELAYANAN STATISTIK TERPADU (PST)
                        =============================================================== --}}
                        @php
                            $pstFirst = (isset($pstTasks) && $pstTasks->isNotEmpty()) ? $pstTasks->sortBy('start_date')->first() : null;
                            $pstLast = (isset($pstTasks) && $pstTasks->isNotEmpty()) ? $pstTasks->sortByDesc('start_date')->first() : null;
                            $pstEarliest = $pstFirst ? \Carbon\Carbon::parse($pstFirst->start_date)->translatedFormat('d M Y') : 'Setiap Hari Kerja';
                            $pstLatest = $pstLast ? \Carbon\Carbon::parse($pstLast->start_date)->translatedFormat('d M Y') : 'Bulan Berjalan';
                            $activePstList = isset($pstHariIni) ? $pstHariIni : collect();
                        @endphp
                        <tr x-show="showPstRow" class="hover:bg-blue-50/50 transition-colors kegiatan-row bg-blue-50/20 border-l-4 border-l-blue-600">
                            <td class="px-4 sm:px-5 py-3.5">
                                <div class="space-y-1.5 max-w-md">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                            Diseminasi & Layanan
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            Pelayanan Publik BPS
                                        </span>
                                    </div>
                                    <button type="button" 
                                            @click="openPstModal = true; pstTab = 'today'" 
                                            class="font-extrabold text-blue-800 hover:text-blue-950 text-sm block text-left hover:underline cursor-pointer group flex items-center gap-1.5">
                                        <span>Pelayanan Statistik Terpadu (PST)</span>
                                        <svg class="w-3.5 h-3.5 text-blue-600 opacity-60 group-hover:opacity-100 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </button>
                                    <p class="text-[11px] text-slate-500 font-medium line-clamp-1">
                                        Layanan Konsultasi Statistik, Rekomendasi ROMANTIK, & Perpustakaan Terpadu
                                    </p>
                                </div>
                            </td>

                            <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap text-gray-600">
                                <div class="font-bold text-gray-900 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>Setiap Hari Kerja</span>
                                </div>
                                <div class="text-[11px] text-gray-500 mt-1 space-y-0.5 font-mono">
                                    <div>S1: 08:00 - 12:00 WITA</div>
                                    <div>S2: 13:00 - 15:30 WITA</div>
                                </div>
                            </td>

                            <td class="px-4 sm:px-5 py-3.5">
                                <div class="space-y-1">
                                    <span class="meta-chip font-semibold text-blue-900 bg-blue-50/80 border-blue-200">
                                        <svg class="w-3 h-3 text-blue-600 inline mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Ruang PST BPS Prov. Sultra
                                    </span>
                                    <p class="text-[10px] text-gray-400">Gedung Pelayanan Lt. 1</p>
                                </div>
                            </td>

                            <td class="px-4 sm:px-5 py-3.5">
                                <div class="space-y-2">
                                    <div class="font-medium text-gray-800 text-xs">
                                        PJ: <span class="font-bold text-slate-900">Ketua Tim PST</span>
                                    </div>

                                    {{-- Preview 8 Petugas Bertugas Hari Ini --}}
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1 flex-wrap max-w-xs">
                                            @forelse($activePstList->take(4) as $pPreview)
                                                @php
                                                    $pNama = $pPreview->petugas_bertugas->nama_lengkap ?? ($pPreview->nama ?? ($pPreview->user->nama_lengkap ?? 'Petugas'));
                                                    $shortName = explode(' ', trim($pNama))[0];
                                                @endphp
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-slate-100 text-slate-700 border border-slate-200" title="{{ $pNama }}">
                                                    {{ $shortName }}
                                                </span>
                                            @empty
                                                <span class="text-[10px] text-slate-400 italic">Rotasi 8 Petugas Harian</span>
                                            @endforelse
                                            @if($activePstList->count() > 4)
                                                <span class="text-[10px] text-blue-600 font-bold">+{{ $activePstList->count() - 4 }} lainnya</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 sm:px-5 py-3.5">
                                <div class="space-y-1">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span>Operasional Berjalan</span>
                                    </span>
                                    <div class="text-[10.5px] text-slate-500 font-medium">
                                        2 Sesi Bersamaan
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap text-right text-xs">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" 
                                            @click="openPstModal = true; pstTab = 'today'"
                                            class="px-3.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold rounded-xl border border-blue-200 text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer"
                                            title="Buka Detail Petugas PST">
                                        <span>Detail</span>
                                    </button>
                                    @if($pstFirst)
                                        <form id="form-delete-pst-{{ $pstFirst->id }}" action="{{ route('ketua-tim.destroy', $pstFirst->id, false) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                    onclick="confirmAction({
                                                        title: 'Hapus Kegiatan PST',
                                                        text: 'Apakah anda ingin menghapus kegiatan PST ini?',
                                                        confirmButtonText: 'Ya, Hapus',
                                                        formId: 'form-delete-pst-{{ $pstFirst->id }}'
                                                    })"
                                                    class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-xl border border-rose-200 text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer" 
                                                    title="Hapus Kegiatan">
                                                <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" 
                                                @click="if(confirm('Apakah anda yakin ingin menghapus / menyembunyikan kegiatan Pelayanan Statistik Terpadu (PST) ini dari daftar?')) { showPstRow = false; }"
                                                class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-xl border border-rose-200 text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer" 
                                                title="Hapus Kegiatan">
                                            <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            <span>Hapus</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        @forelse($kegiatans2 as $item)
                        @php
                            $isPst = $item->is_pst;
                            $petugasList = $isPst ? $item->petugas_list : [];
                            $petugasDetailList = [];
                            if ($isPst) {
                                foreach ($item->penugasans as $p) {
                                    $petugasDetailList[] = [
                                        'nama' => $p->peserta,
                                        'nip' => (!empty($p->niplama) && $p->niplama !== '-') ? $p->niplama : null,
                                        'keterangan' => $p->keterangan ?: 'Petugas PST',
                                        'status' => $p->status_kehadiran ?: 'Bertugas'
                                    ];
                                }
                                if (empty($petugasDetailList)) {
                                    foreach ($petugasList as $pName) {
                                        $petugasDetailList[] = [
                                            'nama' => $pName,
                                            'nip' => null,
                                            'keterangan' => 'Petugas PST',
                                            'status' => 'Bertugas'
                                        ];
                                    }
                                }
                            }
                            $subs = $item->subKegiatans;
                            $subCount = count($subs);
                            $wilayahList = $item->wilayah_list;
                            $canAccessThis = $currentUser && $currentUser->canAccessDetailKegiatan($item);
                            $isPjOfThis = $currentUser && (
                                strcasecmp($currentUser->nama_lengkap ?? '', $item->penanggung_jawab ?? '') === 0 ||
                                strcasecmp($currentUser->username ?? '', $item->penanggung_jawab ?? '') === 0 ||
                                strcasecmp($currentUser->nama_lengkap ?? '', $item->pemimpin ?? '') === 0 ||
                                (isset($currentUser->level) && strtolower($currentUser->level) === 'admin')
                            );
                            $st = strtolower(trim($item->status ?? ''));
                            $isDone     = ($st === 'selesai' || (!empty($item->notulen) && ($item->notulen_selesai ?? 0) == 1));
                            $isDelayed  = ($st === 'tertunda');
                            $isInactive = ($st === 'tidak berjalan' || $st === 'dibatalkan');
                            $isApproved = ($item->setuju_rapat == 1 || $st === 'disetujui' || $st === 'sedang berjalan' || $isDone || $isDelayed || $isInactive);
                            $isRejected = ($item->setuju_rapat == 3 || $st === 'ditolak');
                            $isPending  = ($item->setuju_rapat == 0 && !$isApproved && !$isRejected && in_array($st, ['menunggu', 'menunggu persetujuan', 'belum', '']));

                            $isRapat = ($item->jenis === 'Rapat');
                            $itemEnd = $item->date_akhir ?: ($item->start_date ?: date('Y-m-d'));
                            $itemJamClean = trim($item->end_jam ?: '23:59:59');
                            if (strlen($itemJamClean) === 5) {
                                $itemJamClean .= ':00';
                            }
                            $isPastDateTime = false;
                            try {
                                $isPastDateTime = \Carbon\Carbon::now()->greaterThan(\Carbon\Carbon::parse($itemEnd . ' ' . $itemJamClean));
                            } catch (\Exception $e) {}

                            $isExpiredRapat = false;
                            if ($isRapat && !$isDone && $item->setuju_rapat != 3 && $st !== 'ditolak') {
                                $isExpiredRapat = $isPastDateTime;
                            }

                            // Untuk kegiatan (baik PST maupun kegiatan umum/tim): jika kegiatan periode Januari s.d September 2026 atau sudah melewati tanggal/waktu, status otomatis Selesai
                            $isJanSep2026 = (!empty($item->start_date) && $item->start_date <= '2026-09-30');
                            if (!$isRapat && ($isPastDateTime || $isJanSep2026) && $item->setuju_rapat != 3 && $st !== 'ditolak') {
                                $isDone = true;
                                $isDelayed = false;
                                $isInactive = false;
                                $isPending = false;
                                $isApproved = true;
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors kegiatan-row">
                            <td class="px-4 sm:px-5 py-3">
                                <div class="space-y-1 max-w-md">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                             {{ $item->tim ?: 'Umum' }}
                                        </span>
                                        <span class="text-xs text-gray-400 font-mono">#{{ $item->id }}</span>
                                    </div>
                                    @if($canAccessThis)
                                        <a href="{{ url('daftarkegiatan/' . $item->id) }}" class="font-bold text-gray-900 hover:text-blue-600 text-sm block">
                                             {{ $item->text }}
                                        </a>
                                    @else
                                        <span class="font-bold text-gray-900 text-sm block" title="Mode pantau agenda">
                                            {{ $item->text }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 sm:px-5 py-3 whitespace-nowrap text-gray-600">
                                <div class="font-semibold text-gray-800">
                                    {{ $item->start_date ? \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y') : '-' }}
                                </div>
                                @if($item->date_akhir && $item->date_akhir != $item->start_date)
                                    <div class="text-[11px] text-gray-500 mt-0.5">
                                        s.d {{ \Carbon\Carbon::parse($item->date_akhir)->translatedFormat('d M Y') }}
                                    </div>
                                @endif
                                @if(!$isDone && $item->date_akhir)
                                    @php
                                        $dLeft = \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($item->date_akhir), false);
                                    @endphp
                                    @if($dLeft < 0)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                Lewat {{ abs($dLeft) }} hr
                                            </span>
                                        </div>
                                    @elseif($dLeft <= 3)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300 animate-pulse">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Sisa {{ $dLeft }} hr
                                            </span>
                                        </div>
                                    @endif
                                @endif
                            </td>

                            <td class="px-4 sm:px-5 py-3">
                                @if(!empty($wilayahList))
                                    <div class="flex flex-wrap gap-1 max-w-[220px]">
                                        @foreach(array_slice($wilayahList, 0, 3) as $w)
                                            <span class="meta-chip">{{ $w }}</span>
                                        @endforeach
                                        @if(count($wilayahList) > 3)
                                            <span class="text-[10px] text-gray-400 font-bold">+{{ count($wilayahList) - 3 }} lainnya</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-600 font-medium text-xs">{{ $item->tempat ?: '-' }}</span>
                                @endif
                            </td>

                            {{-- PJ & Dropdown Sub Kegiatan Button --}}
                            <td class="px-4 sm:px-5 py-3">
                                <div class="space-y-2">
                                    <div class="font-medium text-gray-800">
                                        PJ: <span class="font-bold">{{ $item->penanggung_jawab ?: ($isPst ? 'Ketua Tim PST' : '-') }}</span>
                                    </div>
                                    
                                    {{-- Dropdown Sub Kegiatan Trigger --}}
                                    <button type="button" 
                                            @click="expandedSub = (expandedSub === {{ $item->id }} ? null : {{ $item->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold transition {{ $subCount > 0 ? 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200' : 'bg-gray-100 text-gray-500 hover:bg-gray-200' }}">
                                        <svg class="w-3.5 h-3.5 transition-transform" :class="expandedSub === {{ $item->id }} ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                        <span>Sub Kegiatan ({{ $subCount }})</span>
                                    </button>
                                </div>
                            </td>

                            {{-- Status Persetujuan & Pelaksanaan --}}
                            <td class="px-4 sm:px-5 py-3">
                                @if($isDone)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span>Selesai</span>
                                    </span>
                                @elseif($isExpiredRapat)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                        <span>Lewat Waktu / Batal</span>
                                    </span>
                                @elseif($isDelayed)
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-300">
                                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                            <span>Tertunda</span>
                                        </span>
                                        @if(!empty($item->alasan_status))
                                            <p class="text-[10px] text-amber-700 italic max-w-[180px] truncate" title="{{ $item->alasan_status }}">{{ $item->alasan_status }}</p>
                                        @endif
                                    </div>
                                @elseif($isInactive)
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 border border-slate-300">
                                            <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                                            <span>Tidak Berjalan</span>
                                        </span>
                                        @if(!empty($item->alasan_status))
                                            <p class="text-[10px] text-slate-600 italic max-w-[180px] truncate" title="{{ $item->alasan_status }}">{{ $item->alasan_status }}</p>
                                        @endif
                                    </div>
                                @elseif($isApproved)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                        <span>Sedang Berjalan</span>
                                    </span>
                                @elseif($isRejected)
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                            <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                            <span>Ditolak</span>
                                        </span>
                                        @if(!empty($item->alasan_status))
                                            <p class="text-[10px] text-red-600 italic max-w-[180px] truncate" title="{{ $item->alasan_status }}">{{ $item->alasan_status }}</p>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>Menunggu Persetujuan</span>
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 sm:px-5 py-3 whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    {{-- Tombol Persetujuan Cepat untuk PJ (Saat Menunggu) --}}
                                    @if($isPjOfThis && $isPending)
                                        <button type="button" 
                                                @click="approvalModal = { open: true, id: {{ $item->id }}, text: '{{ addslashes($item->text) }}', pj: '{{ addslashes($item->penanggung_jawab ?: ($item->pemimpin ?: '-')) }}', jenis: 'Kegiatan' }" 
                                                class="px-2.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-xl text-xs transition inline-flex items-center gap-1 shadow-xs cursor-pointer" 
                                                title="Tinjau dan Berikan Persetujuan">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>Persetujuan</span>
                                        </button>
                                    @elseif($isPjOfThis)
                                        {{-- Tombol Update Status Pelaksanaan untuk PJ (Saat Sudah Disetujui/Berjalan/Tertunda) --}}
                                        <button type="button" 
                                                @click="statusModal = { open: true, id: {{ $item->id }}, text: '{{ addslashes($item->text) }}', currentStatus: '{{ addslashes($item->status ?? 'Sedang Berjalan') }}', newStatus: '{{ addslashes($item->status ?? 'Sedang Berjalan') }}', alasan: '{{ addslashes($item->alasan_status ?? '') }}' }" 
                                                class="px-2.5 py-1.5 bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-bold rounded-xl border border-slate-200 hover:border-blue-200 text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer" 
                                                title="Update Status Pelaksanaan Kegiatan">
                                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Status</span>
                                        </button>
                                    @endif

                                    @if($canAccessThis)
                                        <a href="{{ route('sub-kegiatan.index', ['task_id' => $item->id]) }}" class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold rounded-xl border border-amber-200 text-xs transition inline-flex items-center gap-1" title="Tambah Sub Kegiatan">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                            </svg>
                                            <span>Sub</span>
                                        </a>

                                        <a href="{{ url('daftarkegiatan/' . $item->id) }}" class="px-3.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold rounded-xl border border-blue-200 text-xs transition">
                                            Detail
                                        </a>

                                        @if($canAccessThis || $isPjOfThis || (isset(\App\Support\SsoAuth::user()->level) && strtolower(\App\Support\SsoAuth::user()->level) === 'admin'))
                                            <form id="form-delete-kegiatan-{{ $item->id }}" action="{{ route('ketua-tim.destroy', $item->id, false) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" 
                                                        onclick="confirmAction({
                                                            title: 'Hapus Kegiatan',
                                                            text: 'Apakah anda ingin menghapus kegiatan ini?',
                                                            confirmButtonText: 'Ya, Hapus',
                                                            formId: 'form-delete-kegiatan-{{ $item->id }}'
                                                        })"
                                                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-xl border border-rose-200 text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer" 
                                                        title="Hapus Kegiatan Beserta Sub Kegiatannya">
                                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    <span>Hapus</span>
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 text-gray-400 font-semibold text-[11px] cursor-not-allowed select-none border border-gray-200" title="{{ $isPst ? 'Detail kegiatan hanya dapat dibuka oleh Petugas PST' : 'Detail kegiatan hanya dapat dibuka oleh PJ / Ketua Tim' }}">
                                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            <span>{{ $isPst ? 'Hanya Petugas' : 'Hanya PJ' }}</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- EXPANDED SUB KEGIATAN ACCORDION / DROPDOWN PANEL --}}
                        <tr x-show="expandedSub === {{ $item->id }}" x-cloak class="bg-indigo-50/30 sub-kegiatan-row">
                            <td colspan="6" class="px-8 py-4 border-t border-b border-indigo-100">
                                <div class="bg-white rounded-2xl p-4 border border-indigo-100 shadow-2xs space-y-3">
                                    <div class="flex items-center justify-between">
                                        <h4 class="font-bold text-gray-900 text-xs flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                            Daftar Sub Kegiatan di bawah "{{ $item->text }}"
                                        </h4>
                                        @if($canAccessThis)
                                            <a href="{{ route('sub-kegiatan.index', ['task_id' => $item->id]) }}" class="text-[11px] font-bold text-blue-600 hover:underline">
                                                + Tambah Sub Kegiatan Baru
                                            </a>
                                        @endif
                                    </div>

                                    @if($subCount > 0)
                                        <div class="divide-y divide-gray-100">
                                            @foreach($subs as $sub)
                                                @php $dl = $sub->deadline_status; @endphp
                                                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                                    <div class="space-y-1">
                                                        <span class="font-bold text-gray-800">{{ $sub->nama_sub }}</span>
                                                        <div class="flex items-center gap-2 text-[11px] text-gray-500">
                                                            <span>PJ: {{ $sub->pj ?: '-' }}</span>
                                                            <span>•</span>
                                                            <span>Waktu: {{ $sub->start_date }} s.d {{ $sub->end_date }}</span>
                                                        </div>
                                                        @if(!empty($sub->anggota_list))
                                                            <div class="flex flex-wrap items-center gap-1 pt-0.5">
                                                                <span class="text-[10px] font-semibold text-slate-500">Petugas:</span>
                                                                @foreach($sub->anggota_list as $ang)
                                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                                        {{ $ang }}
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>

                                                    <div class="flex items-center gap-3">
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $dl['class'] }}">
                                                            <span class="w-1.5 h-1.5 rounded-full {{ $dl['dot'] }}"></span>
                                                            <span>{{ $dl['label'] }}</span>
                                                        </span>

                                                        <div class="w-24 bg-gray-200 rounded-full h-1.5">
                                                            <div class="h-1.5 rounded-full {{ $sub->progress >= 100 ? 'bg-emerald-500' : 'bg-blue-600' }}" style="width: {{ $sub->progress }}%"></div>
                                                        </div>
                                                        <span class="text-[10px] font-bold text-gray-600">{{ $sub->progress }}%</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="py-3 text-center text-gray-400 text-xs">
                                            Belum ada sub kegiatan untuk kegiatan ini. 
                                            <a href="{{ route('sub-kegiatan.index', ['task_id' => $item->id]) }}" class="text-blue-600 font-bold hover:underline ml-1">Tambah sekarang</a>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center text-gray-400">
                                <div class="max-w-xs mx-auto text-center space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-gray-50 text-gray-300 flex items-center justify-center mx-auto">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                        </svg>
                                    </div>
                                    <p class="text-xs font-medium text-gray-500">Belum ada kegiatan penugasan.</p>
                                    <a href="{{ route('ketua-tim.create') }}" class="inline-flex items-center px-3 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-xl hover:bg-blue-700">
                                        Buat Kegiatan Sekarang
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Pagination untuk Kegiatan Penugasan --}}
            <div id="pagination-kegiatan" class="px-6 py-3.5 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-3 text-gray-500">
                    <span id="kegiatan-page-info" class="font-medium text-slate-700">Menampilkan 1 - 5 dari {{ count($kegiatans2) + (isset($pstTasks) && $pstTasks->isNotEmpty() ? 1 : 0) }} kegiatan</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[11px] text-gray-400">Tampilkan:</span>
                        <select id="kegiatan-per-page" onchange="changePerPage('kegiatan', this.value)" class="bg-white border border-gray-200 rounded-lg px-2 py-1 text-xs font-semibold text-gray-700 focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="5" selected>5</option>
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-1" id="kegiatan-page-buttons"></div>
            </div>
        </div>

        {{-- ==========================================
            TAB 2: TABEL AGENDA RAPAT
        =========================================== --}}
        <div id="panel-tab-rapat" class="tab-panel hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left" id="rapatTable">
                    <thead class="bg-gray-50/80 text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="px-4 sm:px-5 py-3">Topik & Informasi Rapat</th>
                            <th scope="col" class="px-4 sm:px-5 py-3">Petugas Rapat</th>
                            <th scope="col" class="px-4 sm:px-5 py-3">Tahapan Alur Rapat</th>
                            <th scope="col" class="px-4 sm:px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-xs">
                        @forelse ($kegiatans as $post)
                        @php
                            $statusKey = 'menunggu';
                            if ($post->setuju_rapat == 3) {
                                $statusKey = 'ditolak';
                            } elseif ($post->setuju_rapat == 1) {
                                if (!empty($post->notulen) || ($post->notulen_selesai ?? 0) == 1) {
                                    $statusKey = 'selesai';
                                } else {
                                    $statusKey = 'presensi';
                                }
                            }
                            $canAccessRapat = $currentUser && $currentUser->canAccessDetailKegiatan($post);
                            $isPemimpinThisRapat = $currentUser && (
                                strcasecmp($currentUser->nama_lengkap ?? '', $post->pemimpin ?? '') === 0 ||
                                strcasecmp($currentUser->username ?? '', $post->pemimpin ?? '') === 0 ||
                                (isset($currentUser->level) && strtolower($currentUser->level) === 'admin')
                            );
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors rapat-row">
                            <td class="px-4 sm:px-5 py-3">
                                <div class="space-y-2 max-w-lg">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 shrink-0">
                                            #{{ $post->id_kegiatan ?? $post->id }}
                                        </span>
                                        @if($canAccessRapat)
                                            <a href="{{ url('daftarkegiatan/' . ($post->id_kegiatan ?? $post->id)) }}" class="font-bold text-gray-900 hover:text-blue-600 transition-colors text-sm line-clamp-1">
                                                {{ $post->text }}
                                            </a>
                                        @else
                                            <span class="font-bold text-gray-900 text-sm line-clamp-1" title="Mode pantau agenda">
                                                {{ $post->text }}
                                            </span>
                                        @endif
                                    </div>
                                    
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="meta-chip">
                                            <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>{{ \Carbon\Carbon::parse($post->start_date)->translatedFormat('d M Y') }}</span>
                                        </span>

                                        <span class="meta-chip font-mono">
                                            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>{{ substr($post->start_jam, 0, 5) }} - {{ !empty($post->end_jam) ? substr($post->end_jam, 0, 5) . ' WITA' : 'Selesai' }}</span>
                                        </span>

                                        <span class="meta-chip" title="{{ $post->tempat }}">
                                            <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            </svg>
                                            <span class="truncate max-w-[200px]">{{ $post->tempat ?? 'Aula / Kantor BPS' }}</span>
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 sm:px-5 py-3 whitespace-nowrap text-xs">
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-5 h-5 rounded-md bg-blue-100 text-blue-700 text-[10px] font-bold flex items-center justify-center shrink-0" title="Pemimpin Rapat">P</span>
                                        <span class="font-semibold text-gray-800 truncate max-w-[160px]">{{ $post->pemimpin ?? '-' }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="w-5 h-5 rounded-md bg-emerald-100 text-emerald-700 text-[10px] font-bold flex items-center justify-center shrink-0" title="Notulis Rapat">N</span>
                                        <span class="text-gray-600 font-medium truncate max-w-[160px]">{{ $post->notulis ?? '-' }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 sm:px-5 py-3">
                                @if($post->setuju_rapat == 1 && (!empty($post->notulen) || ($post->notulen_selesai ?? 0) == 1))
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span>Tahap 4: Notulen Selesai</span>
                                    </span>
                                @elseif($post->setuju_rapat == 1)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                        <span>Tahap 3: Presensi QR Aktif</span>
                                    </span>
                                @elseif($post->setuju_rapat == 3)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                        <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                        <span>Tahap 2: Ditolak</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>Tahap 2: Menunggu Persetujuan</span>
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 sm:px-5 py-3 whitespace-nowrap text-right text-xs">
                                <div class="flex items-center justify-end gap-2">
                                    {{-- Tombol Persetujuan Cepat untuk Pemimpin Rapat --}}
                                    @if($isPemimpinThisRapat && $post->setuju_rapat == 0)
                                        <button type="button" 
                                                @click="approvalModal = { open: true, id: {{ $post->id_kegiatan ?? $post->id }}, text: '{{ addslashes($post->text) }}', pj: '{{ addslashes($post->pemimpin ?? '-') }}', jenis: 'Rapat' }" 
                                                class="px-2.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-xl text-xs transition inline-flex items-center gap-1 shadow-xs" 
                                                title="Tinjau dan Berikan Persetujuan Rapat">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>Persetujuan</span>
                                        </button>
                                    @endif

                                    @if($canAccessRapat)
                                        <a href="{{ url('daftarkegiatan/' . ($post->id_kegiatan ?? $post->id)) }}" class="px-3.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold rounded-xl border border-blue-200 text-xs transition">
                                            Detail
                                        </a>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-gray-100 text-gray-400 font-semibold text-[11px] cursor-not-allowed select-none border border-gray-200" title="Detail rapat hanya dapat dibuka oleh Pemimpin / Notulis / PJ">
                                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            <span>Hanya PJ</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-16 text-center text-gray-400">
                                <p class="text-xs font-medium text-gray-500">Belum ada agenda rapat yang terdaftar.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Pagination untuk Agenda Rapat --}}
            <div id="pagination-rapat" class="px-6 py-3.5 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-3 text-gray-500">
                    <span id="rapat-page-info" class="font-medium text-slate-700">Menampilkan 1 - 5 dari {{ count($kegiatans) }} agenda rapat</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[11px] text-gray-400">Tampilkan:</span>
                        <select id="rapat-per-page" onchange="changePerPage('rapat', this.value)" class="bg-white border border-gray-200 rounded-lg px-2 py-1 text-xs font-semibold text-gray-700 focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="5" selected>5</option>
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-1" id="rapat-page-buttons"></div>
            </div>
        </div>

    </div>

    {{-- ==========================================
        MODAL PERSETUJUAN KEGIATAN & RAPAT
    =========================================== --}}
    <div x-show="approvalModal.open" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100 space-y-5"
             @click.away="approvalModal.open = false">
            
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm" x-text="'Persetujuan ' + approvalModal.jenis"></h3>
                        <p class="text-[11px] text-gray-400">Tentukan status persetujuan agenda</p>
                    </div>
                </div>
                <button type="button" @click="approvalModal.open = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-3 text-xs bg-slate-50 p-4 rounded-2xl border border-slate-100">
                <div>
                    <span class="text-gray-400 text-[10px] uppercase font-bold tracking-wider">Nama Agenda:</span>
                    <p class="font-bold text-gray-900 text-sm mt-0.5" x-text="approvalModal.text"></p>
                </div>
                <div class="flex items-center justify-between text-gray-600 pt-1 border-t border-slate-200/60">
                    <span>Penanggung Jawab / Pemimpin:</span>
                    <span class="font-bold text-gray-800" x-text="approvalModal.pj"></span>
                </div>
            </div>

            <p class="text-xs text-gray-500 leading-relaxed">
                Sebagai Ketua Tim / PJ / Pemimpin, silakan tentukan apakah agenda ini disetujui untuk dilaksanakan atau ditolak.
            </p>

            <div class="flex items-center gap-3 pt-2">
                {{-- Form Tolak --}}
                <form action="{{ url('/setuju_rapat') }}" method="POST" class="flex-1">
                    @csrf
                    <input type="hidden" name="id" :value="approvalModal.id">
                    <input type="hidden" name="setuju_rapat" value="3">
                    <button type="submit" 
                            onclick="return confirm('Apakah Anda yakin ingin menolak agenda ini?')" 
                            class="w-full py-2.5 px-4 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold rounded-xl text-xs transition flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Tolak</span>
                    </button>
                </form>

                {{-- Form Setujui --}}
                <form action="{{ url('/setuju_rapat') }}" method="POST" class="flex-1">
                    @csrf
                    <input type="hidden" name="id" :value="approvalModal.id">
                    <input type="hidden" name="setuju_rapat" value="1">
                    <button type="submit" 
                            class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition shadow-md shadow-emerald-600/20 flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Setujui</span>
                    </button>
                </form>
            </div>

        </div>
    </div>

    {{-- =========================================================================
        MODAL UPDATE STATUS PELAKSANAAN (SELESAI, TERTUNDA, TIDAK BERJALAN, SEDANG BERJALAN)
    ========================================================================== --}}
    <div x-show="statusModal.open" 
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
        <div class="bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-lg p-6 space-y-4 my-8"
             @click.away="statusModal.open = false">
            
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <div>
                        <h3 class="font-black text-gray-900 text-base">Update Status Kegiatan</h3>
                        <p class="text-xs text-gray-400">Atur progres & kelanjutan pelaksanaan agenda</p>
                    </div>
                </div>
                <button type="button" @click="statusModal.open = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold">
                    &times;
                </button>
            </div>

            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 space-y-1">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Nama Kegiatan</span>
                <h4 class="font-bold text-gray-900 text-xs" x-text="statusModal.text"></h4>
            </div>

            <form :action="'/kegiatan/' + statusModal.id + '/status'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                        Pilih Status Pelaksanaan <span class="text-rose-500">*</span>
                    </label>
                    <div class="space-y-2">
                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition hover:bg-emerald-50/50" :class="statusModal.newStatus === 'Selesai' ? 'bg-emerald-50 border-emerald-300 ring-1 ring-emerald-500' : 'border-gray-200'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="status" value="Selesai" x-model="statusModal.newStatus" class="text-emerald-600 focus:ring-emerald-500">
                                <div>
                                    <span class="text-xs font-bold text-gray-900 block">Selesai (Tuntas 100%)</span>
                                    <span class="text-[11px] text-gray-500 block">Seluruh target dan sub kegiatan telah tuntas dikerjakan</span>
                                </div>
                            </div>
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                        </label>

                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition hover:bg-blue-50/50" :class="statusModal.newStatus === 'Sedang Berjalan' ? 'bg-blue-50 border-blue-300 ring-1 ring-blue-500' : 'border-gray-200'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="status" value="Sedang Berjalan" x-model="statusModal.newStatus" class="text-blue-600 focus:ring-blue-500">
                                <div>
                                    <span class="text-xs font-bold text-gray-900 block">Sedang Berjalan</span>
                                    <span class="text-[11px] text-gray-500 block">Kegiatan aktif berjalan sesuai jadwal dan penugasan</span>
                                </div>
                            </div>
                            <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                        </label>

                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition hover:bg-amber-50/50" :class="statusModal.newStatus === 'Tertunda' ? 'bg-amber-50 border-amber-300 ring-1 ring-amber-500' : 'border-gray-200'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="status" value="Tertunda" x-model="statusModal.newStatus" class="text-amber-600 focus:ring-amber-500">
                                <div>
                                    <span class="text-xs font-bold text-gray-900 block">Tertunda (Pending)</span>
                                    <span class="text-[11px] text-gray-500 block">Pelaksanaan ditunda sementara waktu dengan alasan khusus</span>
                                </div>
                            </div>
                            <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                        </label>

                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition hover:bg-rose-50/50" :class="statusModal.newStatus === 'Tidak Berjalan' ? 'bg-rose-50 border-rose-300 ring-1 ring-rose-500' : 'border-gray-200'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="status" value="Tidak Berjalan" x-model="statusModal.newStatus" class="text-rose-600 focus:ring-rose-500">
                                <div>
                                    <span class="text-xs font-bold text-gray-900 block">Tidak Berjalan / Dibatalkan</span>
                                    <span class="text-[11px] text-gray-500 block">Kegiatan tidak dapat dilaksanakan atau dibatalkan</span>
                                </div>
                            </div>
                            <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                        </label>
                    </div>
                </div>

                <div x-show="statusModal.newStatus === 'Tertunda' || statusModal.newStatus === 'Tidak Berjalan'" x-cloak class="space-y-1">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                        Alasan / Catatan Status <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="alasan_status" x-model="statusModal.alasan" rows="2" placeholder="Contoh: Menunggu pencairan anggaran DIPA / Pergeseran jadwal lapangan..." class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                    <button type="button" @click="statusModal.open = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs transition shadow-xs cursor-pointer">
                        Simpan Perubahan Status
                    </button>
                </div>
            </form>

        </div>
    </div>

    {{-- =========================================================================
        MODAL POPUP DAFTAR PETUGAS PST
    ========================================================================== --}}
    <div x-show="petugasModal.open" 
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
        <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-lg p-6 space-y-4 my-8 transition-all transform"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             @click.away="petugasModal.open = false">
            
            {{-- Modal Header --}}
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold shrink-0 shadow-2xs border border-indigo-100">
                        <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="font-black text-slate-900 text-base">Daftar Petugas PST</h3>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200" x-text="(petugasModal.petugas ? petugasModal.petugas.length : 0) + ' Petugas'"></span>
                        </div>
                        <p class="text-xs text-slate-500 font-medium truncate max-w-xs sm:max-w-sm" x-text="petugasModal.kegiatan"></p>
                    </div>
                </div>
                <button type="button" @click="petugasModal.open = false" class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 p-1.5 rounded-xl transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Info Waktu & Tempat --}}
            <div class="p-3.5 bg-indigo-50/50 rounded-2xl border border-indigo-100 space-y-1.5 text-xs">
                <div class="flex items-center gap-2 text-indigo-900 font-semibold">
                    <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span x-text="petugasModal.tanggal"></span>
                    <template x-if="petugasModal.jam">
                        <span class="text-indigo-400">•</span>
                    </template>
                    <span x-show="petugasModal.jam" x-text="petugasModal.jam" class="font-bold"></span>
                </div>
                <div class="flex items-center gap-2 text-slate-600 text-[11px]">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span x-text="petugasModal.tempat"></span>
                </div>
            </div>

            {{-- List Petugas --}}
            <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                <template x-for="(p, index) in petugasModal.petugas" :key="index">
                    <div class="p-3 rounded-2xl bg-slate-50 hover:bg-indigo-50/30 border border-slate-200/70 hover:border-indigo-200 transition flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-black text-xs shadow-xs shrink-0"
                                 x-text="p.nama ? p.nama.substring(0, 1).toUpperCase() : 'P'">
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-bold text-slate-900 text-xs truncate" x-text="p.nama"></h4>
                                <p class="text-[11px] text-slate-500 font-medium truncate">
                                    <template x-if="p.nip">
                                        <span x-text="'NIP: ' + p.nip"></span>
                                    </template>
                                    <template x-if="p.nip && p.keterangan">
                                        <span> • </span>
                                    </template>
                                    <span x-text="p.keterangan"></span>
                                </p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 text-[10px] font-bold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span x-text="p.status || 'Petugas'"></span>
                        </span>
                    </div>
                </template>
            </div>

            {{-- Modal Footer --}}
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-400 font-medium" x-text="'Total ' + (petugasModal.petugas ? petugasModal.petugas.length : 0) + ' petugas'"></span>
                <button type="button" 
                        @click="petugasModal.open = false" 
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                    Tutup
                </button>
            </div>

        </div>
    </div>

    {{-- =========================================================================
        MODAL POPUP SELURUH KEGIATAN & PETUGAS PELAYANAN STATISTIK TERPADU (PST)
    ========================================================================== --}}
    <div x-show="openPstModal" 
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
        <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-4xl p-6 sm:p-7 space-y-4 my-8 transition-all transform max-h-[90vh] flex flex-col"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             @click.away="openPstModal = false">
            
            {{-- Modal Header --}}
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center font-extrabold text-xs shadow-xs shrink-0">
                        PST
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-black text-slate-900 text-base sm:text-lg">Pelayanan Statistik Terpadu (PST)</h3>
                            <span class="text-[11px] font-bold text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-lg">
                                {{ isset($pstHariIni) && $pstHariIni->count() ? $pstHariIni->count() : 8 }} Terjadwal
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-500 font-medium">8 Petugas / Hari &bull; 2 Sesi Bersamaan &bull; BPS Provinsi Sulawesi Tenggara</p>
                    </div>
                </div>
                <button type="button" @click="openPstModal = false" class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 p-2 rounded-xl transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Tabs Internal Modal: Petugas Hari Ini & Riwayat Jadwal --}}
            <div class="flex items-center gap-2 shrink-0 border-b border-slate-100 pb-2">
                <button type="button" 
                        @click="pstTab = 'today'"
                        :class="pstTab === 'today' ? 'bg-blue-600 text-white shadow-xs font-bold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 font-semibold'"
                        class="px-3.5 py-1.5 rounded-xl text-xs transition cursor-pointer flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Petugas Bertugas Hari Ini (8 Petugas)</span>
                </button>
                <button type="button" 
                        @click="pstTab = 'history'"
                        :class="pstTab === 'history' ? 'bg-blue-600 text-white shadow-xs font-bold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 font-semibold'"
                        class="px-3.5 py-1.5 rounded-xl text-xs transition cursor-pointer flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Riwayat & Jadwal Tanggal Lain</span>
                </button>
            </div>

            {{-- TAB 1: PETUGAS BERTUGAS HARI INI (PERSIS SEPERTI GAMBAR PENGGUNA) --}}
            <div x-show="pstTab === 'today'" class="overflow-y-auto flex-1 space-y-4 pr-1">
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
                }" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">

                    @php
                        $listS1 = isset($pstSesi1) ? $pstSesi1 : collect();
                        $listS2 = isset($pstSesi2) ? $pstSesi2 : collect();
                    @endphp

                    {{-- SESI 1 (PAGI) --}}
                    <div :class="isS1Active ? 'bg-emerald-50/40 border-emerald-500 ring-2 ring-emerald-500/20' : 'bg-white border-slate-200 shadow-2xs'"
                         class="rounded-2xl p-4 border transition-all duration-300 space-y-3">
                        <div class="border-b border-slate-100 pb-2.5">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="px-3 py-1 rounded-lg text-[11px] font-black uppercase tracking-wider bg-slate-100 text-slate-800 border border-slate-300 shadow-2xs shrink-0">
                                    SESI 1 (PAGI)
                                </span>
                                
                                {{-- Badge Status Sesi 1 --}}
                                <template x-if="isS1Active">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-2xs shrink-0 animate-pulse">
                                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                        Sedang Berjalan
                                    </span>
                                </template>
                                <template x-if="!isS1Active && isS1Done">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-slate-600 text-white shadow-2xs shrink-0" title="Sesi pagi telah selesai dilaksanakan">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Selesai
                                    </span>
                                </template>
                                <template x-if="!isS1Active && !isS1Done">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 shrink-0">
                                        Mulai 08:00
                                    </span>
                                </template>
                            </div>
                            <div class="flex items-center gap-1.5 text-xs font-mono text-slate-600 font-semibold">
                                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="isFriday ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA'">{{ \Carbon\Carbon::now('Asia/Makassar')->isFriday() ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA' }}</span>
                            </div>
                        </div>

                        {{-- 4 Petugas Sesi 1 --}}
                        <div class="space-y-2">
                            @forelse($listS1 as $p)
                                @php
                                    $u = $p->petugas_bertugas ?? $p->user ?? null;
                                    $namaP = $u->nama_lengkap ?? ($p->nama ?? 'Petugas');
                                    $nipP = $p->niplama ?? ($u->niplama ?? '');
                                    $isFrontliner = class_exists(\App\Support\PstRotationHelper::class)
                                        ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipP, $namaP)
                                        : false;
                                    $status = $p->status ?? 'Bertugas';
                                    $statusLower = strtolower(trim($status));
                                    $isDiganti = in_array($statusLower, ['diganti', 'digantikan']);
                                    $isBerhalangan = in_array($statusLower, ['berhalangan', 'izin', 'cuti', 'sakit']);
                                    $isHadir = in_array($statusLower, ['hadir', 'selesai']);
                                    $penggantiNama = $p->pengganti_nama
                                        ?? (is_object($p->pengganti ?? null) ? ($p->pengganti->nama_lengkap ?? ($p->pengganti->nama ?? null)) : (is_string($p->pengganti ?? null) ? $p->pengganti : null));
                                    if ($isDiganti && empty($penggantiNama) && !empty($p->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*(.+)/i', $p->keterangan, $mPeng)) {
                                        $penggantiNama = trim($mPeng[1]);
                                    }
                                    $hasReplacement = !empty($penggantiNama);
                                    $displayNama = $hasReplacement ? $penggantiNama : $namaP;
                                @endphp
                                <div class="p-2.5 rounded-xl transition border {{ !$hasReplacement && $isBerhalangan ? 'bg-rose-50/80 border-rose-200' : ($isFrontliner ? 'bg-purple-50/80 border-purple-200 ring-1 ring-purple-300/30' : 'bg-white border-slate-200 shadow-2xs hover:border-slate-300') }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <p class="text-xs font-black text-slate-900 truncate">
                                                    {{ $displayNama }}
                                                </p>
                                                @if($isFrontliner)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9.5px] font-extrabold uppercase tracking-wider shadow-2xs shrink-0" style="background-color: #7c3aed; color: #ffffff; border: 1px solid #6d28d9;">FRONTLINER</span>
                                                @endif
                                            </div>
                                            <p class="text-[10.5px] font-medium {{ $isFrontliner ? 'text-purple-700 font-semibold' : 'text-slate-600' }} truncate mt-0.5">
                                                {{ $isFrontliner ? 'Baris 1: Petugas Frontliner PST' : ($p->role_label ?? ($u->role_label ?? 'Statistisi Ahli Pertama')) }}
                                            </p>
                                            @if($hasReplacement)
                                                <p class="text-[10px] font-medium text-amber-700 truncate mt-0.5">
                                                    Menggantikan {{ $namaP }}
                                                </p>
                                            @endif
                                        </div>
                                        @if($hasReplacement)
                                            <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border" style="background-color: #ecfdf5; color: #047857; border-color: #a7f3d0;">
                                                Pengganti
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border {{ $isBerhalangan ? 'bg-rose-100 text-rose-700 border-rose-300' : ($isHadir ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-100 text-slate-700 border-slate-300') }}">
                                                {{ ucfirst($status) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-400 italic py-2 text-center">Belum ada data petugas Sesi 1</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- SESI 2 (SIANG) --}}
                    <div :class="isS2Active ? 'bg-amber-50/40 border-amber-500 ring-2 ring-amber-500/20' : 'bg-white border-slate-200 shadow-2xs'"
                         class="rounded-2xl p-4 border transition-all duration-300 space-y-3">
                        <div class="border-b border-slate-100 pb-2.5">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="px-3 py-1 rounded-lg text-[11px] font-black uppercase tracking-wider bg-slate-100 text-slate-800 border border-slate-300 shadow-2xs shrink-0">
                                    SESI 2 (SIANG)
                                </span>
                                
                                {{-- Badge Status Sesi 2 --}}
                                <template x-if="isS2Active">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs shrink-0 animate-pulse">
                                        <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                                        Sedang Berjalan
                                    </span>
                                </template>
                                <template x-if="!isS2Active && isS2Done">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-slate-600 text-white shadow-2xs shrink-0" title="Sesi siang telah selesai dilaksanakan">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Selesai
                                    </span>
                                </template>
                                <template x-if="!isS2Active && !isS2Done">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 shrink-0">
                                        Mulai 13:00
                                    </span>
                                </template>
                            </div>
                            <div class="flex items-center gap-1.5 text-xs font-mono text-slate-600 font-semibold">
                                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>13:00 - 15:30 WITA</span>
                            </div>
                        </div>

                        {{-- 4 Petugas Sesi 2 --}}
                        <div class="space-y-2">
                            @forelse($listS2 as $p)
                                @php
                                    $u = $p->petugas_bertugas ?? $p->user ?? null;
                                    $namaP = $u->nama_lengkap ?? ($p->nama ?? 'Petugas');
                                    $nipP = $p->niplama ?? ($u->niplama ?? '');
                                    $isFrontliner = class_exists(\App\Support\PstRotationHelper::class)
                                        ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipP, $namaP)
                                        : false;
                                    $status = $p->status ?? 'Bertugas';
                                    $statusLower = strtolower(trim($status));
                                    $isDiganti = in_array($statusLower, ['diganti', 'digantikan']);
                                    $isBerhalangan = in_array($statusLower, ['berhalangan', 'izin', 'cuti', 'sakit']);
                                    $isHadir = in_array($statusLower, ['hadir', 'selesai']);
                                    $penggantiNama = $p->pengganti_nama
                                        ?? (is_object($p->pengganti ?? null) ? ($p->pengganti->nama_lengkap ?? ($p->pengganti->nama ?? null)) : (is_string($p->pengganti ?? null) ? $p->pengganti : null));
                                    if ($isDiganti && empty($penggantiNama) && !empty($p->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*(.+)/i', $p->keterangan, $mPeng)) {
                                        $penggantiNama = trim($mPeng[1]);
                                    }
                                    $hasReplacement = !empty($penggantiNama);
                                    $displayNama = $hasReplacement ? $penggantiNama : $namaP;
                                @endphp
                                <div class="p-2.5 rounded-xl transition border {{ !$hasReplacement && $isBerhalangan ? 'bg-rose-50/80 border-rose-200' : ($isFrontliner ? 'bg-purple-50/80 border-purple-200 ring-1 ring-purple-300/30' : 'bg-white border-slate-200 shadow-2xs hover:border-slate-300') }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <p class="text-xs font-black text-slate-900 truncate">
                                                    {{ $displayNama }}
                                                </p>
                                                @if($isFrontliner)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9.5px] font-extrabold uppercase tracking-wider shadow-2xs shrink-0" style="background-color: #7c3aed; color: #ffffff; border: 1px solid #6d28d9;">FRONTLINER</span>
                                                @endif
                                            </div>
                                            <p class="text-[10.5px] font-medium {{ $isFrontliner ? 'text-purple-700 font-semibold' : 'text-slate-600' }} truncate mt-0.5">
                                                {{ $isFrontliner ? 'Baris 1: Petugas Frontliner PST' : ($p->role_label ?? ($u->role_label ?? 'Statistisi Ahli Pertama')) }}
                                            </p>
                                            @if($hasReplacement)
                                                <p class="text-[10px] font-medium text-amber-700 truncate mt-0.5">
                                                    Menggantikan {{ $namaP }}
                                                </p>
                                            @endif
                                        </div>
                                        @if($hasReplacement)
                                            <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border" style="background-color: #ecfdf5; color: #047857; border-color: #a7f3d0;">
                                                Pengganti
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold shrink-0 border {{ $isBerhalangan ? 'bg-rose-100 text-rose-700 border-rose-300' : ($isHadir ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-100 text-slate-700 border-slate-300') }}">
                                                {{ ucfirst($status) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-400 italic py-2 text-center">Belum ada data petugas Sesi 2</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: RIWAYAT & JADWAL TANGGAL LAIN (TABEL OPERASIONAL LENGKAP) --}}
            <div x-show="pstTab === 'history'" class="overflow-y-auto flex-1 space-y-3 pr-1">
                {{-- Live Search Filter inside PST --}}
                <div class="shrink-0 flex items-center gap-3">
                    <div class="relative flex-1">
                        <input type="text" 
                               x-model="pstSearch"
                               placeholder="Cari tanggal PST atau nama petugas..." 
                               class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                {{-- Scrollable Table of PST Schedules --}}
                <div class="border border-gray-100 rounded-2xl overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 text-[11px] font-bold text-gray-600 uppercase tracking-wider sticky top-0 z-10 shadow-2xs">
                            <tr>
                                <th class="px-4 py-3">Tanggal Kegiatan</th>
                                <th class="px-4 py-3">Sesi Pelayanan</th>
                                <th class="px-4 py-3">Petugas Bertugas</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @if(isset($pstJadwalHistory) && $pstJadwalHistory->isNotEmpty())
                                @foreach($pstJadwalHistory as $tglKey => $groupItems)
                                    @php
                                        $dObj = \Carbon\Carbon::parse($tglKey);
                                        $dateFormatted = $dObj->translatedFormat('l, d F Y');
                                        $s1Items = $groupItems->where('sesi', 1);
                                        $s2Items = $groupItems->where('sesi', 2);
                                        $namesArr = $groupItems->pluck('nama')->filter()->all();
                                        $searchHaystack = strtolower($dateFormatted . ' ' . implode(' ', $namesArr));
                                    @endphp
                                    <tr class="hover:bg-blue-50/30 transition-colors"
                                        x-show="!pstSearch || '{{ addslashes($searchHaystack) }}'.includes(pstSearch.toLowerCase())">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="font-bold text-gray-900">{{ $dateFormatted }}</div>
                                            <span class="text-[10px] text-gray-400 font-mono">{{ $groupItems->count() }} Petugas Terjadwal</span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="space-y-0.5 text-gray-700">
                                                <div class="font-medium text-slate-800">Sesi 1: 08:00 - 12:00 WITA ({{ $s1Items->count() }})</div>
                                                <div class="font-medium text-slate-800">Sesi 2: 13:00 - 15:30 WITA ({{ $s2Items->count() }})</div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-1 max-w-md">
                                                @foreach($groupItems as $gPetugas)
                                                    @php
                                                        $gPengganti = $gPetugas->pengganti_nama ?? ($gPetugas->pengganti->nama_lengkap ?? null);
                                                    @endphp
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold {{ $gPengganti ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200' }} border">
                                                        <span>{{ $gPetugas->nama }}</span>
                                                        @if($gPengganti)
                                                            <span class="text-[9.5px] font-bold" style="color: #b45309;">(&rarr; {{ $gPengganti }})</span>
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>{{ $dObj->isPast() ? 'Selesai' : 'Terjadwal' }}</span>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            @elseif(isset($pstTasks) && $pstTasks->isNotEmpty())
                                @foreach($pstTasks->sortBy('start_date') as $idx => $pstItem)
                                    @php
                                        $petugasNames = $pstItem->penugasans->pluck('peserta')->filter()->unique()->values();
                                        if ($petugasNames->isEmpty() && !empty($pstItem->petugas_list)) {
                                            $petugasNames = collect($pstItem->petugas_list);
                                        }
                                        $dateFormatted = \Carbon\Carbon::parse($pstItem->start_date)->translatedFormat('l, d F Y');
                                        $searchHaystack = strtolower($dateFormatted . ' ' . $petugasNames->implode(' '));
                                    @endphp
                                    <tr class="hover:bg-blue-50/30 transition-colors"
                                        x-show="!pstSearch || '{{ addslashes($searchHaystack) }}'.includes(pstSearch.toLowerCase())">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="font-bold text-gray-900">{{ $dateFormatted }}</div>
                                            <span class="text-[10px] text-gray-400 font-mono">ID #{{ $pstItem->id }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="space-y-0.5 text-gray-700">
                                                <div class="font-medium text-slate-800">Sesi 1: 08:00 - 12:00 WITA</div>
                                                <div class="font-medium text-slate-800">Sesi 2: 13:00 - 16:00 WITA</div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-1 max-w-md">
                                                @foreach($petugasNames as $pName)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                        {{ $pName }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Selesai</span>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-400 italic">
                                        Belum ada riwayat jadwal tambahan. Petugas aktif hari ini dapat dilihat pada tab "Petugas Bertugas Hari Ini".
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs text-slate-500 shrink-0">
                <span class="font-medium">Total: <strong class="text-slate-800">8 Petugas</strong> Terjadwal Hari Ini • Rotasi 53 Pegawai BPS Provinsi Sulawesi Tenggara</span>
                <div class="flex items-center gap-2">
                    <a href="{{ url('/simpati/jadwal?grup=pst') }}" 
                       class="px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold rounded-xl border border-indigo-200 transition">
                        Buka Kalender SIMPATI
                    </a>
                    <button type="button" @click="openPstModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const paginationState = {
    kegiatan: {
        currentPage: 1,
        perPage: 5
    },
    rapat: {
        currentPage: 1,
        perPage: 5
    }
};

let currentTab = 'tab-kegiatan';

function switchTab(tabId) {
    window.dispatchEvent(new CustomEvent('close-sub'));
    currentTab = tabId;

    document.querySelectorAll('.tab-panel').forEach(function(el) {
        el.classList.add('hidden');
    });

    document.querySelectorAll('.tab-btn').forEach(function(btn) {
        btn.classList.remove('border-blue-600', 'text-blue-600');
        btn.classList.add('border-transparent', 'text-gray-500');
    });

    const targetPanel = document.getElementById('panel-' + tabId);
    if (targetPanel) {
        targetPanel.classList.remove('hidden');
    }

    const targetBtn = document.getElementById('btn-' + tabId);
    if (targetBtn) {
        targetBtn.classList.remove('border-transparent', 'text-gray-500');
        targetBtn.classList.add('border-blue-600', 'text-blue-600');
    }

    // Refresh pagination for active tab
    if (tabId === 'tab-kegiatan') {
        renderPagination('kegiatan');
    } else if (tabId === 'tab-rapat') {
        renderPagination('rapat');
    }
}

function filterTable() {
    window.dispatchEvent(new CustomEvent('close-sub'));
    // When searching, reset to page 1 for both
    paginationState.kegiatan.currentPage = 1;
    paginationState.rapat.currentPage = 1;
    renderPagination('kegiatan');
    renderPagination('rapat');
}

function changePerPage(type, val) {
    window.dispatchEvent(new CustomEvent('close-sub'));
    paginationState[type].perPage = parseInt(val, 10) || 5;
    paginationState[type].currentPage = 1;
    renderPagination(type);
}

function goToPage(type, page) {
    window.dispatchEvent(new CustomEvent('close-sub'));
    paginationState[type].currentPage = page;
    renderPagination(type);
}

function renderPagination(type) {
    const isKegiatan = (type === 'kegiatan');
    const rowClass = isKegiatan ? '.kegiatan-row' : '.rapat-row';
    const infoEl = document.getElementById(type + '-page-info');
    const btnsEl = document.getElementById(type + '-page-buttons');
    const searchVal = (document.getElementById('tableSearchInput')?.value || '').toLowerCase().trim();

    const allRows = Array.from(document.querySelectorAll(rowClass));
    if (allRows.length === 0) return;

    // Filter matching rows
    const matchingRows = allRows.filter(function(row) {
        if (!searchVal) return true;
        return row.innerText.toLowerCase().includes(searchVal);
    });

    const total = matchingRows.length;
    const perPage = paginationState[type].perPage;
    const totalPages = Math.max(1, Math.ceil(total / perPage));

    if (paginationState[type].currentPage > totalPages) {
        paginationState[type].currentPage = totalPages;
    }
    if (paginationState[type].currentPage < 1) {
        paginationState[type].currentPage = 1;
    }
    const curPage = paginationState[type].currentPage;

    const startIdx = (curPage - 1) * perPage;
    const endIdx = startIdx + perPage;

    // Apply visibility to rows
    allRows.forEach(function(row) {
        const matchIdx = matchingRows.indexOf(row);
        const isVisible = (matchIdx >= startIdx && matchIdx < endIdx);

        row.style.display = isVisible ? '' : 'none';

        if (isKegiatan) {
            const nextRow = row.nextElementSibling;
            if (nextRow && nextRow.classList.contains('sub-kegiatan-row')) {
                if (!isVisible) {
                    nextRow.style.display = 'none';
                }
            }
        }
    });

    // Update info text
    if (infoEl) {
        if (total === 0) {
            infoEl.textContent = `0 data ditemukan`;
        } else {
            const displayStart = startIdx + 1;
            const displayEnd = Math.min(endIdx, total);
            const label = isKegiatan ? 'kegiatan' : 'agenda rapat';
            infoEl.textContent = `Menampilkan ${displayStart} - ${displayEnd} dari ${total} ${label}`;
        }
    }

    // Build pagination buttons
    if (btnsEl) {
        btnsEl.innerHTML = '';

        if (totalPages <= 1 && total <= perPage) {
            return;
        }

        // Prev Button
        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = `px-3 py-1.5 rounded-xl border text-xs font-bold flex items-center gap-1.5 transition ${
            curPage <= 1 
                ? 'bg-gray-50 border-gray-200 text-gray-300 cursor-not-allowed' 
                : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50 hover:border-gray-300 shadow-2xs cursor-pointer'
        }`;
        prevBtn.innerHTML = `
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>Sebelumnya</span>
        `;
        if (curPage > 1) {
            prevBtn.onclick = function() { goToPage(type, curPage - 1); };
        } else {
            prevBtn.disabled = true;
        }
        btnsEl.appendChild(prevBtn);

        // Page Numbers Generator
        const pagesToDisplay = [];
        if (totalPages <= 7) {
            for (let i = 1; i <= totalPages; i++) pagesToDisplay.push(i);
        } else {
            pagesToDisplay.push(1);
            if (curPage > 3) pagesToDisplay.push('...');
            const start = Math.max(2, curPage - 1);
            const end = Math.min(totalPages - 1, curPage + 1);
            for (let i = start; i <= end; i++) {
                if (!pagesToDisplay.includes(i)) pagesToDisplay.push(i);
            }
            if (curPage < totalPages - 2) pagesToDisplay.push('...');
            if (!pagesToDisplay.includes(totalPages)) pagesToDisplay.push(totalPages);
        }

        pagesToDisplay.forEach(function(p) {
            if (p === '...') {
                const dots = document.createElement('span');
                dots.className = 'px-2 py-1 text-gray-400 text-xs font-bold select-none';
                dots.textContent = '...';
                btnsEl.appendChild(dots);
            } else {
                const pBtn = document.createElement('button');
                pBtn.type = 'button';
                pBtn.className = `w-8 h-8 rounded-xl text-xs font-bold transition flex items-center justify-center cursor-pointer ${
                    p === curPage
                        ? 'bg-blue-600 text-white shadow-xs'
                        : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:border-gray-300'
                }`;
                pBtn.textContent = p;
                pBtn.onclick = function() { goToPage(type, p); };
                btnsEl.appendChild(pBtn);
            }
        });

        // Next Button
        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = `px-3 py-1.5 rounded-xl border text-xs font-bold flex items-center gap-1.5 transition ${
            curPage >= totalPages 
                ? 'bg-gray-50 border-gray-200 text-gray-300 cursor-not-allowed' 
                : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50 hover:border-gray-300 shadow-2xs cursor-pointer'
        }`;
        nextBtn.innerHTML = `
            <span>Berikutnya</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        `;
        if (curPage < totalPages) {
            nextBtn.onclick = function() { goToPage(type, curPage + 1); };
        } else {
            nextBtn.disabled = true;
        }
        btnsEl.appendChild(nextBtn);
    }
}

// Inisialisasi saat dokumen siap
document.addEventListener('DOMContentLoaded', function() {
    renderPagination('kegiatan');
    renderPagination('rapat');
});
</script>
@endsection