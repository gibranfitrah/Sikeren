@extends('layouts.app')

@section('title', 'Dashboard Ketua Tim - Sikeren')
@section('header_title', 'Dashboard Ketua Tim')

@section('content')

@php
    $currentUser = $currentUser ?? \App\Support\SsoAuth::user();
    $isPjUser = $currentUser && ($currentUser->isKetuaTimOrPj() || \App\Support\SimpatiRoles::isSuperAdmin($currentUser));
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

<div class="space-y-6 pb-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{
    openPstModal: false,
    showPstRow: true,
    pstTab: 'today',
    pstSearch: '',
    expandedSub: null,
}">

    {{-- =====================================================
        HEADER SECTION & ACTION BUTTONS
    ====================================================== --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100">
                    Pengelolaan Tim
                </span>
                <span class="text-xs text-gray-400">•</span>
                <span class="text-xs text-gray-500 font-medium">BPS Provinsi Sulawesi Tenggara</span>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mt-1">Dashboard Ketua Tim - Kelola Kegiatan</h2>
            <p class="text-xs text-gray-500 mt-0.5">Pantau alur penugasan, jadwal, dan koordinasi kegiatan tim secara terpadu.</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap sm:flex-nowrap">
            <a href="{{ route('agenda.downloadWord') }}" class="inline-flex items-center justify-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs hover:shadow transition-all duration-150">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Download Agenda (.docx)
            </a>

            <a href="{{ route('sub-kegiatan.index') }}" class="inline-flex items-center justify-center px-4 py-2.5 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-bold rounded-xl shadow-xs transition-all duration-150">
                <svg class="w-4 h-4 mr-1.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                Sub Kegiatan
            </a>

            <a href="{{ route('ketua-tim.create') }}" class="inline-flex items-center justify-center px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs hover:shadow transition-all duration-150">
                <svg class="w-4 h-4 mr-1.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Buat Kegiatan Baru
            </a>
        </div>
    </div>

    {{-- =====================================================
        ALERT NOTIFICATIONS
    ====================================================== --}}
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

    {{-- =====================================================
        KPI STATS SUMMARY CARDS (SERAGAM DENGAN KELOLA KEGIATAN)
    ====================================================== --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500">Total Kegiatan</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $totalKegiatan ?? ($totalAgenda ?? 0) }}</h3>
                <span class="text-[10px] font-semibold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md mt-1 inline-block">Semua Agenda</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500">Sedang Berjalan</p>
                <h3 class="text-2xl font-bold text-sky-600 mt-1">{{ $berjalan ?? 0 }}</h3>
                <span class="text-[10px] font-semibold text-sky-700 bg-sky-50 px-2 py-0.5 rounded-md mt-1 inline-block">Proses</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500">Menunggu Approve</p>
                <h3 class="text-2xl font-bold text-amber-600 mt-1">{{ $menungguApprove ?? 0 }}</h3>
                <span class="text-[10px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md mt-1 inline-block">Persetujuan</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500">Kegiatan Selesai</p>
                <h3 class="text-2xl font-bold text-emerald-600 mt-1">{{ $selesai ?? ($agendaSelesai ?? 0) }}</h3>
                <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md mt-1 inline-block">Tuntas</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
        </div>
    </div>

    {{-- =====================================================
        TABEL DAFTAR KEGIATAN KETUA TIM
    ====================================================== --}}
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
        {{-- Card Header & Live Search --}}
        <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Daftar Kegiatan</h3>
                <p class="text-xs text-gray-500 mt-0.5">Daftar kegiatan yang dibuat dan dikoordinasikan oleh Ketua Tim</p>
            </div>
            <div class="relative w-full md:w-72">
                <input type="text"
                       id="tableSearchInput"
                       onkeyup="filterTableKetuaTim()"
                       placeholder="Cari kegiatan, tim, PJ..."
                       class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border border-gray-200 bg-gray-50 focus:bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left" id="kegiatanTable">
                <thead class="bg-gray-50/80 text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="px-6 py-4">Nama Kegiatan & Tim</th>
                        <th scope="col" class="px-6 py-4">Rentang Waktu</th>
                        <th scope="col" class="px-6 py-4">Wilayah / Lokasi</th>
                        <th scope="col" class="px-6 py-4">PJ & Sub Kegiatan</th>
                        <th scope="col" class="px-6 py-4">Status</th>
                        <th scope="col" class="px-6 py-4 text-right">Aksi</th>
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
                        <td class="px-6 py-4">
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

                        <td class="px-6 py-4 whitespace-nowrap text-gray-600">
                            <div class="font-bold text-gray-900 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Setiap Hari Kerja</span>
                            </div>
                            <div class="text-[11px] text-gray-500 mt-1 space-y-0.5 font-mono">
                                <div>S1: 08:00 - 12:00 WITA</div>
                                <div>S2: 13:00 - 15:30 WITA</div>
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            <div class="space-y-1">
                                <span class="meta-chip font-semibold text-blue-900 bg-blue-50/80 border-blue-200">
                                    <svg class="w-3 h-3 text-blue-600 inline mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    Ruang PST BPS Prov. Sultra
                                </span>
                                <p class="text-[10px] text-gray-400">Gedung Pelayanan Lt. 1</p>
                            </div>
                        </td>

                        <td class="px-6 py-4">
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

                        <td class="px-6 py-4">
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

                        <td class="px-6 py-4 whitespace-nowrap text-right text-xs">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" 
                                        @click="openPstModal = true; pstTab = 'today'"
                                        class="px-3.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold rounded-xl border border-blue-200 text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer"
                                        title="Buka Detail Petugas PST">
                                    <span>Detail</span>
                                </button>
                                @if($pstFirst)
                                    <form id="form-delete-pst-kt-{{ $pstFirst->id }}" action="{{ route('ketua-tim.destroy', $pstFirst->id, false) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" 
                                                onclick="confirmAction({
                                                    title: 'Hapus Kegiatan PST?',
                                                    text: 'Apakah Anda yakin ingin menghapus kegiatan PST ini? Notifikasi penghapusan akan otomatis dikirim ke pihak terkait.',
                                                    confirmButtonText: 'Ya, Hapus',
                                                    formId: 'form-delete-pst-kt-{{ $pstFirst->id }}'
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
                                            @click="confirmAction({ title: 'Sembunyikan Kegiatan PST?', text: 'Apakah Anda yakin ingin menyembunyikan kegiatan Pelayanan Statistik Terpadu (PST) ini dari daftar?', confirmButtonText: 'Ya, Sembunyikan', onConfirm: () => { showPstRow = false; } })"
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

                    {{-- ==============================================================
                        DAFTAR KEGIATAN REGULER (BUKAN PST)
                    =============================================================== --}}
                    @php
                        $listToRender = $kegiatans2 ?? ($nonPstTasks ?? collect());
                    @endphp

                    @forelse($listToRender as $item)
                    @php
                        $subs = $item->subKegiatans;
                        $subCount = count($subs);
                        $wilayahList = $item->wilayah_list ?? [];
                        
                        $st = strtolower(trim($item->status ?? ''));
                        $isDone = ($st === 'selesai' || (!empty($item->notulen) && ($item->notulen_selesai ?? 0) == 1));
                        $isDelayed = ($st === 'tertunda');
                        $isInactive = ($st === 'tidak berjalan' || $st === 'dibatalkan');
                        $isApproved = ($item->setuju_rapat == 1 || $st === 'disetujui' || $st === 'sedang berjalan' || $isDone || $isDelayed || $isInactive);
                        $isRejected = ($item->setuju_rapat == 3 || $st === 'ditolak');
                        $isPending  = ($item->setuju_rapat == 0 && !$isApproved && !$isRejected && in_array($st, ['menunggu', 'menunggu persetujuan', 'belum', '']));

                        // Untuk kegiatan yang lewat tanggal/waktu, otomatis Selesai
                        $isJanSep2026 = (!empty($item->start_date) && $item->start_date <= '2026-09-30');
                        if ($isJanSep2026 && $item->setuju_rapat != 3 && $st !== 'ditolak') {
                            $isDone = true;
                        }
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition-colors kegiatan-row">
                        <td class="px-6 py-4">
                            <div class="space-y-1 max-w-md">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                         {{ $item->tim ?: 'Umum' }}
                                    </span>
                                    <span class="text-xs text-gray-400 font-mono">#{{ $item->id }}</span>
                                </div>
                                <a href="{{ url('daftarkegiatan/' . $item->id) }}" class="font-bold text-gray-900 hover:text-blue-600 text-sm block">
                                     {{ $item->agenda ?: ($item->text ?: 'Kegiatan') }}
                                </a>
                            </div>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-gray-600">
                            <div class="font-semibold text-gray-800">
                                {{ $item->start_date ? \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y') : '-' }}
                            </div>
                            @if($item->date_akhir && $item->date_akhir != $item->start_date)
                                <div class="text-[11px] text-gray-500 mt-0.5">
                                    s.d {{ \Carbon\Carbon::parse($item->date_akhir)->translatedFormat('d M Y') }}
                                </div>
                            @endif
                        </td>

                        <td class="px-6 py-4">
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
                                <span class="meta-chip" title="{{ $item->tempat ?: '-' }}">{{ $item->tempat ?: '-' }}</span>
                            @endif
                        </td>

                        {{-- PJ & Dropdown Sub Kegiatan --}}
                        <td class="px-6 py-4">
                            <div class="space-y-2">
                                <div class="font-medium text-gray-800">
                                    PJ: <span class="font-bold">{{ $item->penanggung_jawab ?: ($item->pemimpin ?: '-') }}</span>
                                </div>
                                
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

                        {{-- Status Pelaksanaan --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($isDone)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span>Selesai</span>
                                </span>
                            @elseif($isDelayed)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                    <span>Tertunda</span>
                                </span>
                            @elseif($isInactive)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 border border-slate-300">
                                    <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                                    <span>Tidak Berjalan</span>
                                </span>
                            @elseif($isApproved)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                    <span>Sedang Berjalan</span>
                                </span>
                            @elseif($isRejected)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                    <span>Ditolak</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                    <span>Menunggu</span>
                                </span>
                            @endif
                        </td>

                        {{-- Aksi --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                {{-- Detail --}}
                                <a href="{{ url('daftarkegiatan/' . $item->id) }}" 
                                   class="p-2 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition border border-transparent hover:border-blue-200" 
                                   title="Lihat Detail Kegiatan">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>

                                {{-- Edit --}}
                                <a href="{{ route('ketua-tim.edit', $item->id) }}" 
                                   class="p-2 text-slate-500 hover:text-amber-600 hover:bg-amber-50 rounded-xl transition border border-transparent hover:border-amber-200" 
                                   title="Edit Kegiatan">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>

                                {{-- Hapus (dengan konfirmasi SweetAlert + notifikasi otomatis) --}}
                                <form id="form-delete-kt-{{ $item->id }}" action="{{ route('ketua-tim.destroy', $item->id, false) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                            onclick="confirmAction({
                                                title: 'Hapus Kegiatan?',
                                                text: 'Apakah Anda yakin ingin menghapus kegiatan ini beserta sub kegiatannya? Notifikasi penghapusan akan otomatis dikirim ke PJ, peserta, dan pihak terkait.',
                                                confirmButtonText: 'Ya, Hapus',
                                                formId: 'form-delete-kt-{{ $item->id }}'
                                            })"
                                            class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition border border-transparent hover:border-rose-200 cursor-pointer" title="Hapus Kegiatan">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    {{-- EXPANDED SUB KEGIATAN ACCORDION ROW --}}
                    <tr x-show="expandedSub === {{ $item->id }}" x-cloak class="bg-indigo-50/30 sub-kegiatan-row">
                        <td colspan="6" class="px-8 py-4 border-t border-b border-indigo-100">
                            <div class="bg-white rounded-2xl p-4 border border-indigo-100 shadow-2xs space-y-3">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-gray-900 text-xs flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                        Daftar Sub Kegiatan di bawah "{{ $item->agenda ?: ($item->text ?: 'Kegiatan') }}"
                                    </h4>
                                    <a href="{{ route('sub-kegiatan.index', ['task_id' => $item->id]) }}" class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline">
                                        + Kelola Sub Kegiatan
                                    </a>
                                </div>
                                @if($subCount > 0)
                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                        @foreach($subs as $s)
                                            <div class="p-3 rounded-xl border border-gray-100 bg-gray-50/50 flex flex-col justify-between gap-1 text-xs">
                                                <div class="font-semibold text-gray-800">{{ $s->nama_sub }}</div>
                                                <div class="flex items-center justify-between text-[11px] text-gray-500 mt-1">
                                                    <span>{{ $s->tanggal ? \Carbon\Carbon::parse($s->tanggal)->format('d/m/Y') : '-' }}</span>
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $s->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                                        {{ $s->status ?: 'Sedang Berjalan' }}
                                                    </span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-xs text-gray-400 italic">Belum ada rincian sub kegiatan yang ditambahkan.</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <div class="w-12 h-12 rounded-2xl bg-gray-100 flex items-center justify-center text-gray-400">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                </div>
                                <h4 class="font-bold text-gray-700 text-sm">Belum Ada Kegiatan</h4>
                                <p class="text-xs text-gray-400 max-w-sm">Kegiatan yang dibuat oleh Ketua Tim akan muncul di sini.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ==============================================================
        MODAL DAFTAR JADWAL & PETUGAS PST LENGKAP DENGAN SEARCH & AKSI
    =============================================================== --}}
    <div x-show="openPstModal" 
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
         @keydown.escape.window="openPstModal = false">
        <div class="bg-white rounded-3xl max-w-4xl w-full p-6 shadow-2xl border border-gray-100 space-y-4 max-h-[88vh] flex flex-col"
             @click.away="openPstModal = false">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3 shrink-0">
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

            {{-- TAB 2: RIWAYAT & JADWAL TANGGAL LAIN --}}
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

                {{-- Scrollable Table of All PST Tasks --}}
                <div class="border border-gray-100 rounded-2xl overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 text-[11px] font-bold text-gray-600 uppercase tracking-wider sticky top-0 z-10 shadow-2xs">
                            <tr>
                                <th class="px-4 py-3">Tanggal Kegiatan</th>
                                <th class="px-4 py-3">Sesi Pelayanan</th>
                                <th class="px-4 py-3">Petugas Bertugas</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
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
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            <a href="{{ url('/simpati/jadwal?grup=pst') }}" class="text-blue-600 hover:underline font-bold text-[11px]">
                                                Kelola
                                            </a>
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
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                {{-- Edit --}}
                                                <a href="{{ route('ketua-tim.edit', $pstItem->id) }}" 
                                                   class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition border border-transparent hover:border-blue-200" 
                                                   title="Edit Jadwal PST">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </a>

                                                {{-- Hapus (dengan konfirmasi SweetAlert + notifikasi otomatis) --}}
                                                <form id="form-delete-pst-hist-{{ $pstItem->id }}" action="{{ route('ketua-tim.destroy', $pstItem->id, false) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                            onclick="confirmAction({
                                                                title: 'Hapus Jadwal PST?',
                                                                text: 'Apakah Anda yakin ingin menghapus jadwal kegiatan PST untuk tanggal {{ $dateFormatted }}? Notifikasi penghapusan akan otomatis dikirim ke pihak terkait.',
                                                                confirmButtonText: 'Ya, Hapus',
                                                                formId: 'form-delete-pst-hist-{{ $pstItem->id }}'
                                                            })"
                                                            class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition border border-transparent hover:border-rose-200 cursor-pointer" title="Hapus Jadwal PST">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-400 italic">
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
function filterTableKetuaTim() {
    const input = document.getElementById("tableSearchInput");
    const filter = input.value.toLowerCase();
    const rows = document.querySelectorAll("#kegiatanTable tbody tr.kegiatan-row");

    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        if (text.includes(filter)) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
}
</script>

@endsection
