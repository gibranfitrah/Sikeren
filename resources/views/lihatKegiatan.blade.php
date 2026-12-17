@extends('layouts.app')

@section('title', 'Detail Rapat - Sikeren')
@section('header_title', 'Detail Rapat')

@section('content')
@php
    $firstItem = $kegiatans->first() ?? $task;
    $rapatText = $firstItem->text ?? ($task->text ?? 'Rapat');
    $rapatAgenda = $firstItem->agenda ?? ($task->agenda ?? '-');
    $rapatTempat = $firstItem->tempat ?? ($task->tempat ?? 'Aula / Kantor BPS');
    $rapatStart = $firstItem->start_date ?? ($task->start_date ?? date('Y-m-d'));
    $rapatEnd = $firstItem->date_akhir ?? ($task->date_akhir ?? $rapatStart);
    $rapatJamMulai = $firstItem->start_jam ?? ($task->start_jam ?? '09:00');
    $rapatJamSelesai = $firstItem->end_jam ?? ($task->end_jam ?? null);
    $rapatPemimpin = $firstItem->pemimpin ?? ($task->pemimpin ?? '-');
    $rapatNotulis = $firstItem->notulis ?? ($task->notulis ?? '-');
    $rapatDokumentasi = $firstItem->tim_dokumentasi ?? ($task->tim_dokumentasi ?? '-');
    $rapatSetuju = $firstItem->setuju_rapat ?? ($task->setuju_rapat ?? 0);
    $rapatNotulen = $firstItem->notulen ?? ($task->notulen ?? null);
    $rapatMateriLink = $firstItem->materi_link ?? ($task->materi_link ?? null);
    $rapatFotoLink = $firstItem->foto_link ?? ($task->foto_link ?? null);
    $rapatSuratLink = $firstItem->surat ?? ($task->surat ?? null);
    $rapatId = $firstItem->id ?? ($task->id ?? $id);

    $authUserObj = \App\Support\SsoAuth::user();
    $currentUserNama = trim($authUserObj->nama_lengkap ?? ($authUserObj->name ?? ''));
    $currentUserNip = trim($authUserObj->niplama ?? '');
    $currentUserNipBaru = trim($authUserObj->nipbaru ?? '');
    $isAdmin = $authUserObj && (\App\Support\SimpatiRoles::isSuperAdmin($authUserObj) || (isset($authUserObj->level) && strtolower($authUserObj->level) === 'admin'));
    $rapatPj = $firstItem->penanggung_jawab ?? ($task->penanggung_jawab ?? '');

    $isPjRapat = $authUserObj && $authUserObj->matchesPersonIdentifier($rapatPj);

    $isUserPeserta = $kegiatans->contains(function($p) use ($currentUserNip, $currentUserNipBaru, $authUserObj) {
        return ($currentUserNip && $currentUserNip !== '-' && $p->def === $currentUserNip) ||
               ($currentUserNipBaru && $currentUserNipBaru !== '-' && $p->nipbaru === $currentUserNipBaru) ||
               ($authUserObj && $authUserObj->matchesPersonIdentifier($p->abc ?? ''));
    });

    // Pemimpin Rapat maupun Ketua Tim / PJ yang ditunjuk (serta Super Admin) berhak menyetujui / menolak rapat
    $isPemimpin = $authUserObj && (
        $authUserObj->matchesPersonIdentifier($rapatPemimpin ?? '') ||
        $isPjRapat ||
        $isAdmin
    );
    $isNotulis = $authUserObj && (
        $authUserObj->matchesPersonIdentifier($rapatNotulis ?? '') ||
        $authUserObj->matchesPersonIdentifier($rapatDokumentasi ?? '') ||
        $isPjRapat ||
        $isPemimpin ||
        $isAdmin
    );

    $isSelesai = (!empty($rapatNotulen) || ($firstItem->notulen_selesai ?? 0) == 1);

    // Hitung batas akhir jadwal pelaksanaan rapat
    $jamAkhirClean = trim($rapatJamSelesai ?: '23:59:59');
    if (strlen($jamAkhirClean) === 5) {
        $jamAkhirClean .= ':00';
    }
    $isLewatWaktu = false;
    $waktuAkhirRapat = null;
    try {
        $waktuAkhirRapat = \Carbon\Carbon::parse($rapatEnd . ' ' . $jamAkhirClean);
        $isLewatWaktu = \Carbon\Carbon::now()->greaterThan($waktuAkhirRapat) && !$isSelesai;
    } catch (\Exception $e) {
        $isLewatWaktu = false;
    }

    $canEditNotulen = $isNotulis && !$isLewatWaktu;
@endphp

<style>
    /* Scoped Styles for Detail Rapat Layout */
    .approval-container {
        padding: 20px 24px !important;
        border-radius: 18px !important;
        border: 1px solid !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 16px !important;
        flex-wrap: wrap !important;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.03) !important;
    }
    .approval-waiting {
        background-color: #fffbeb !important;
        border-color: #fde68a !important;
    }
    .approval-approved {
        background-color: #f0fdf4 !important;
        border-color: #bbf7d0 !important;
    }
    .approval-rejected {
        background-color: #fef2f2 !important;
        border-color: #fecaca !important;
    }
    .stage-pill {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        padding: 8px 16px !important;
        border-radius: 9999px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        white-space: nowrap !important;
        border: 1px solid transparent !important;
    }
    .stage-pill-waiting {
        background-color: #fef3c7 !important;
        color: #92400e !important;
        border-color: #fde68a !important;
    }
    .stage-pill-approved {
        background-color: #dcfce7 !important;
        color: #166534 !important;
        border-color: #bbf7d0 !important;
    }
    .stage-pill-rejected {
        background-color: #fee2e2 !important;
        color: #991b1b !important;
        border-color: #fecaca !important;
    }
    .stage-card-panel {
        padding: 24px !important;
        border-radius: 20px !important;
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04) !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
    }
    .ui-icon-xs {
        width: 14px !important;
        height: 14px !important;
        min-width: 14px !important;
        flex-shrink: 0 !important;
        display: inline-block !important;
        vertical-align: middle !important;
    }
    .ui-icon-sm {
        width: 16px !important;
        height: 16px !important;
        min-width: 16px !important;
        flex-shrink: 0 !important;
        display: inline-block !important;
        vertical-align: middle !important;
    }
    .ui-icon-md {
        width: 20px !important;
        height: 20px !important;
        min-width: 20px !important;
        flex-shrink: 0 !important;
        display: inline-block !important;
        vertical-align: middle !important;
    }
    .ui-icon-lg {
        width: 24px !important;
        height: 24px !important;
        min-width: 24px !important;
        flex-shrink: 0 !important;
        display: inline-block !important;
        vertical-align: middle !important;
    }
    .btn-approve {
        background-color: #059669 !important; /* Emerald 600 */
        color: #ffffff !important;
        border: 1px solid #047857 !important;
        padding: 9px 20px !important;
        border-radius: 12px !important;
        font-weight: 700 !important;
        font-size: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        box-shadow: 0 2px 4px rgba(5, 150, 105, 0.25) !important;
        cursor: pointer !important;
        text-decoration: none !important;
        transition: all 0.2s ease !important;
    }
    .btn-approve:hover {
        background-color: #047857 !important;
        box-shadow: 0 4px 8px rgba(5, 150, 105, 0.35) !important;
    }
    .btn-reject {
        background-color: #ffffff !important;
        color: #dc2626 !important;
        border: 1.5px solid #fca5a5 !important;
        padding: 9px 18px !important;
        border-radius: 12px !important;
        font-weight: 700 !important;
        font-size: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        cursor: pointer !important;
        text-decoration: none !important;
        transition: all 0.2s ease !important;
    }
    .btn-reject:hover {
        background-color: #fef2f2 !important;
        border-color: #ef4444 !important;
    }
    .btn-primary-action {
        background-color: #2563eb !important;
        color: #ffffff !important;
        border: 1px solid #1d4ed8 !important;
        padding: 8px 16px !important;
        border-radius: 10px !important;
        font-weight: 700 !important;
        font-size: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        text-decoration: none !important;
        cursor: pointer !important;
        transition: all 0.2s ease !important;
    }
    .btn-primary-action:hover {
        background-color: #1d4ed8 !important;
    }
    .btn-secondary-action {
        background-color: #ffffff !important;
        color: #374151 !important;
        border: 1px solid #d1d5db !important;
        padding: 8px 16px !important;
        border-radius: 10px !important;
        font-weight: 600 !important;
        font-size: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        text-decoration: none !important;
        cursor: pointer !important;
        transition: all 0.2s ease !important;
    }
    .btn-secondary-action:hover {
        background-color: #f9fafb !important;
    }
</style>

<div class="max-w-6xl mx-auto space-y-6 pb-12">

    {{-- ==========================================
        PAGE HEADER & BACK NAVIGATION
    =========================================== --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ url('/daftar_kegiatan') }}" 
               class="p-2.5 bg-white hover:bg-gray-100 text-gray-600 rounded-xl border border-gray-200 shadow-xs transition-colors" 
               title="Kembali ke Daftar Kegiatan">
                <svg class="ui-icon-md text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800 border border-blue-200">
                        Kegiatan Rapat
                    </span>
                    <span class="text-xs text-gray-400 font-mono">ID: #{{ $rapatId }}</span>
                </div>
                <h2 class="text-xl font-bold text-gray-900 mt-1">{{ $rapatText }}</h2>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('rapat.daftarHadir.excel', $rapatId) }}" class="inline-flex items-center px-3.5 py-2 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 text-xs font-bold rounded-xl shadow-xs transition-colors" title="Unduh Daftar Hadir Rapat (Excel)">
                <svg class="ui-icon-sm mr-1.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Daftar Hadir (Excel)
            </a>
            <a target="_blank" href="{{ route('rapat.daftarHadir.pdf', $rapatId) }}" class="inline-flex items-center px-3.5 py-2 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl shadow-xs transition-colors" title="Unduh Daftar Hadir Rapat Resmi (PDF)">
                <svg class="ui-icon-sm mr-1.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Daftar Hadir (PDF)
            </a>
            <a href="{{ route('rapat.downloadWord', $rapatId) }}" class="inline-flex items-center px-3.5 py-2 bg-blue-50 border border-blue-200 hover:bg-blue-100 text-blue-700 text-xs font-bold rounded-xl shadow-xs transition-colors">
                <svg class="ui-icon-sm mr-1.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Unduh Word (.docx)
            </a>
            <a target="_blank" href="{{ url('employee/pdf_kegiatan/' . $rapatId) }}" class="inline-flex items-center px-3.5 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold rounded-xl shadow-xs transition-colors">
                <svg class="ui-icon-sm mr-1.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                PDF Undangan
            </a>
            @if($isPemimpin || $isPjRapat || $isAdmin)
                <form id="form-delete-rapat-detail-{{ $rapatId }}" action="{{ route('rapat.destroy', $rapatId, false) }}" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="button"
                            onclick="confirmAction({
                                title: 'Hapus Agenda Rapat?',
                                text: 'Apakah Anda yakin ingin menghapus agenda rapat ini? Notifikasi penghapusan akan otomatis dikirim ke PJ/Ketua Tim, Pemimpin, Peserta, Notulis & Dokumentasi.',
                                confirmButtonText: 'Ya, Hapus Rapat',
                                formId: 'form-delete-rapat-detail-{{ $rapatId }}'
                            })"
                            class="inline-flex items-center px-3.5 py-2 bg-rose-50 border border-rose-200 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer"
                            title="Hapus Agenda Rapat Ini">
                        <svg class="ui-icon-sm mr-1.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Hapus Rapat
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- ==========================================
        ALERT NOTIFICATIONS
    =========================================== --}}
    @if (session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-xl shadow-xs">
        <div class="flex items-center">
            <svg class="ui-icon-md text-green-500 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <p class="text-xs font-medium text-green-800">{{ session('success') }}</p>
        </div>
    </div>
    @endif
    @if (session('error_access'))
    <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-xl shadow-xs">
        <div class="flex items-center">
            <svg class="ui-icon-md text-amber-500 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <p class="text-xs font-bold text-amber-900">{{ session('error_access') }}</p>
        </div>
    </div>
    @endif
    @if (session('error'))
    <div class="bg-rose-50 border-l-4 border-rose-500 p-4 rounded-r-xl shadow-xs">
        <div class="flex items-center">
            <svg class="ui-icon-md text-rose-500 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <p class="text-xs font-bold text-rose-900">{{ session('error') }}</p>
        </div>
    </div>
    @endif

    {{-- ==========================================
        CARD UTAMA: PEMANTAUAN TAHAPAN ALUR RAPAT
    =========================================== --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        {{-- Banner Header Stepper --}}
        <div class="p-6 bg-slate-900 text-white border-b border-slate-800">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <span>Pemantauan Tahapan Alur Rapat</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">Pantau dan kelola jalannya 4 tahap siklus rapat.</p>
                </div>
                <div id="top-banner-status">
                    @if($isSelesai)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            <svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> Seluruh Tahap Tuntas (Selesai)
                        </span>
                    @elseif($rapatSetuju == 3)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-500/20 text-red-300 border border-red-500/30">
                            <svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg> Rapat Ditolak
                        </span>
                    @elseif($isLewatWaktu)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                            <svg class="w-3.5 h-3.5 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Melewati Batas Waktu / Batal
                        </span>
                    @elseif($rapatSetuju == 1)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-current inline-block"></span> Rapat Disetujui (Sedang Berjalan)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 animate-pulse">
                            <svg class="w-3.5 h-3.5 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Menunggu Persetujuan Pemimpin
                        </span>
                    @endif
                </div>
            </div>

            {{-- 4-Step Visual Stepper Bar --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                {{-- STEP 1: BUAT --}}
                <div class="p-3 rounded-xl bg-slate-800/80 border border-blue-500/50 flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-blue-600 text-white font-black text-xs flex items-center justify-center flex-shrink-0">1</span>
                    <div>
                        <div class="text-xs font-bold text-white">1. Buat Rapat</div>
                        <div class="text-[10px] text-blue-400 font-medium inline-flex items-center gap-1"><svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> Selesai Diterbitkan</div>
                    </div>
                </div>

                {{-- STEP 2: PERSETUJUAN --}}
                <div id="step-2-box" class="p-3 rounded-xl {{ $rapatSetuju == 1 ? 'bg-slate-800/80 border-emerald-500/50' : ($rapatSetuju == 3 ? 'bg-slate-800/80 border-red-500/50' : ($isLewatWaktu ? 'bg-slate-800/80 border-rose-500/50' : 'bg-slate-800/80 border-amber-500/50 ring-1 ring-amber-500/30')) }} border flex items-center gap-3">
                    <span id="step-2-badge" class="w-8 h-8 rounded-lg {{ $rapatSetuju == 1 ? 'bg-emerald-600' : ($rapatSetuju == 3 ? 'bg-red-600' : ($isLewatWaktu ? 'bg-rose-600' : 'bg-amber-500')) }} text-white font-black text-xs flex items-center justify-center flex-shrink-0">2</span>
                    <div>
                        <div class="text-xs font-bold text-white">2. Persetujuan</div>
                        <div id="step-2-status" class="text-[10px] {{ $rapatSetuju == 1 ? 'text-emerald-400' : ($rapatSetuju == 3 ? 'text-red-400' : ($isLewatWaktu ? 'text-rose-400 font-bold' : 'text-amber-400 font-bold')) }}">
                            {{ $rapatSetuju == 1 ? 'Telah Disetujui' : ($rapatSetuju == 3 ? 'Ditolak' : ($isLewatWaktu ? 'Kedaluwarsa' : 'Menunggu Approval')) }}
                        </div>
                    </div>
                </div>

                {{-- STEP 3: PRESENSI QR --}}
                <div id="step-3-box" class="p-3 rounded-xl {{ $isLewatWaktu ? 'bg-slate-800/80 border-rose-500/50' : ($rapatSetuju == 1 ? 'bg-slate-800/80 border-blue-500/50' : 'bg-slate-800/40 border-slate-700/50 opacity-60') }} border flex items-center gap-3">
                    <span id="step-3-badge" class="w-8 h-8 rounded-lg {{ $isLewatWaktu ? 'bg-rose-600' : ($rapatSetuju == 1 ? 'bg-blue-600' : 'bg-slate-700') }} text-white font-black text-xs flex items-center justify-center flex-shrink-0">3</span>
                    <div>
                        <div class="text-xs font-bold text-white">3. Presensi QR</div>
                        <div id="step-3-status" class="text-[10px] {{ $isLewatWaktu ? 'text-rose-400 font-bold' : ($rapatSetuju == 1 ? 'text-blue-400' : 'text-slate-500') }}">
                            {{ $isLewatWaktu ? 'Presensi Ditutup' : ($rapatSetuju == 1 ? 'Siap / QR Aktif' : 'Terkunci') }}
                        </div>
                    </div>
                </div>

                {{-- STEP 4: NOTULEN --}}
                <div id="step-4-box" class="p-3 rounded-xl {{ $isSelesai ? 'bg-slate-800/80 border-emerald-500/50' : ($isLewatWaktu ? 'bg-slate-800/80 border-rose-500/50' : ($rapatSetuju == 1 ? 'bg-slate-800/80 border-amber-500/50' : 'bg-slate-800/40 border-slate-700/50 opacity-60')) }} border flex items-center gap-3">
                    <span id="step-4-badge" class="w-8 h-8 rounded-lg {{ $isSelesai ? 'bg-emerald-600' : ($isLewatWaktu ? 'bg-rose-600' : ($rapatSetuju == 1 ? 'bg-amber-500' : 'bg-slate-700')) }} text-white font-black text-xs flex items-center justify-center flex-shrink-0">4</span>
                    <div>
                        <div class="text-xs font-bold text-white">4. Notulen & Foto</div>
                        <div id="step-4-status" class="text-[10px] {{ $isSelesai ? 'text-emerald-400' : ($isLewatWaktu ? 'text-rose-400 font-bold' : ($rapatSetuju == 1 ? 'text-amber-400' : 'text-slate-500')) }}">
                            {{ $isSelesai ? 'Notulen Selesai' : ($isLewatWaktu ? 'Waktu Habis / Batal' : ($rapatSetuju == 1 ? 'Menunggu Unggah' : 'Terkunci')) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- BANNER PERINGATAN JIKA LEWAT WAKTU / BATAL --}}
        @if($isLewatWaktu)
        <div class="mx-6 sm:mx-8 mt-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 flex items-start gap-3.5 shadow-xs">
            <div class="w-9 h-9 rounded-xl bg-rose-500 text-white flex items-center justify-center flex-shrink-0 mt-0.5 shadow-xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div class="flex-1 text-xs">
                <div class="flex items-center gap-2 flex-wrap">
                    <h4 class="font-extrabold text-rose-900 text-sm">Jadwal Rapat Telah Berakhir (Lewat Batas Waktu / Batal)</h4>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-200/80 text-rose-800 border border-rose-300">Akses Pengeditan Dikunci</span>
                </div>
                <p class="text-rose-700 mt-1 leading-relaxed">
                    Jadwal pelaksanaan rapat ini berakhir pada <strong>{{ \Carbon\Carbon::parse($rapatEnd)->translatedFormat('d F Y') }}{{ !empty($rapatJamSelesai) ? ' pukul ' . substr($rapatJamSelesai, 0, 5) . ' WITA' : ' (Hingga Selesai)' }}</strong>. Karena batas waktu telah terlewati sebelum seluruh tahapan tuntas, status rapat menjadi <strong>Melewati Batas Waktu / Batal</strong>.
                </p>
                <p class="text-[11px] text-rose-600 mt-1.5 font-medium flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Ketua Tim / Penanggung Jawab (PJ), Anggota, dan Notulis tidak dapat lagi mengubah data persetujuan, presensi, maupun mengisi notulen untuk rapat ini.</span>
                </p>
            </div>
        </div>
        @endif

        {{-- Detail Konten per Tahap --}}
        <div class="p-6 sm:p-8 space-y-6">

            {{-- PANEL TAHAP 2: PERSETUJUAN PEMIMPIN (SEJAJAR & TIDAK MEPET) --}}
            <div class="approval-container {{ $rapatSetuju == 1 ? 'approval-approved' : ($rapatSetuju == 3 ? 'approval-rejected' : ($isLewatWaktu ? 'approval-rejected' : 'approval-waiting')) }}">
                <div class="flex items-center gap-3.5">
                    <div class="w-8 h-8 rounded-xl {{ $rapatSetuju == 1 ? 'bg-emerald-600' : ($rapatSetuju == 3 ? 'bg-red-600' : ($isLewatWaktu ? 'bg-rose-600' : 'bg-amber-500')) }} text-white font-black text-xs flex items-center justify-center flex-shrink-0 shadow-xs">
                        2
                    </div>
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-800">
                            Tahap Persetujuan Pemimpin Rapat
                        </h4>
                        <p class="text-xs text-gray-600 mt-1">
                            Pemimpin Rapat: <strong class="text-gray-900 font-semibold">{{ $rapatPemimpin }}</strong>
                        </p>
                    </div>
                </div>

                {{-- Action Form / Status Badge (Sejajar di sebelah kanan) --}}
                <div class="flex items-center gap-3">
                    @if($isLewatWaktu && $rapatSetuju == 0)
                        <span class="stage-pill stage-pill-rejected">
                            <svg class="ui-icon-xs text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Waktu Persetujuan Berakhir (Batal)
                        </span>
                    @elseif($isPemimpin && $rapatSetuju == 0)
                        <form action="{{ url('/setuju_rapat') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $rapatId }}">
                            <input type="hidden" name="setuju_rapat" value="3">
                            <button type="submit" onclick="return confirm('Apakah Anda yakin ingin menolak rapat ini?')" class="btn-reject">
                                <svg class="ui-icon-xs" style="color: #dc2626;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                Tolak Rapat
                            </button>
                        </form>
                        <form action="{{ url('/setuju_rapat') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $rapatId }}">
                            <input type="hidden" name="setuju_rapat" value="1">
                            <button type="submit" class="btn-approve">
                                <svg class="ui-icon-xs" style="color: #ffffff;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Setujui Rapat
                            </button>
                        </form>
                    @else
                        @if($rapatSetuju == 1)
                            <span class="stage-pill stage-pill-approved">
                                <svg class="ui-icon-xs text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Disetujui oleh {{ $rapatPemimpin }}
                            </span>
                        @elseif($rapatSetuju == 3)
                            <span class="stage-pill stage-pill-rejected">
                                <svg class="ui-icon-xs text-red-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                Rapat Ditolak
                            </span>
                        @else
                            <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                                <span class="stage-pill stage-pill-waiting">
                                    <span>⏳</span>
                                    <span>Menunggu Persetujuan Pemimpin Rapat</span>
                                </span>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- PANEL TAHAP 3 & 4 (DIBAGI 2 KOLOM) --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                {{-- PANEL TAHAP 3: PRESENSI QR CODE & VERIFIKASI KEHADIRAN FISIK --}}
                <div id="presensi-qr" class="stage-card-panel flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-xl {{ $isLewatWaktu ? 'bg-rose-600' : 'bg-blue-600' }} text-white text-xs font-black flex items-center justify-center flex-shrink-0 shadow-xs">3</span>
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-800">Tahap Scan QR & Presensi Rapat</h4>
                                    <p class="text-[11px] text-gray-400">Tiket QR peserta & verifikasi kehadiran fisik</p>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold {{ $isLewatWaktu ? 'text-rose-700 bg-rose-50 border border-rose-200' : ($rapatSetuju == 1 ? 'text-blue-700 bg-blue-50 border border-blue-200' : 'text-gray-500 bg-gray-100 border border-gray-200') }} px-3 py-1 rounded-full">
                                {{ $isLewatWaktu ? 'Presensi Ditutup (Lewat Waktu)' : ($rapatSetuju == 1 ? 'QR & Verifikasi Aktif' : 'Terkunci') }}
                            </span>
                        </div>

                        @if($isLewatWaktu)
                            <div class="p-6 text-center text-xs space-y-2 rounded-xl bg-rose-50/50 border border-rose-200">
                                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center mx-auto">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </div>
                                <p class="font-bold text-rose-900 text-sm">Presensi Telah Ditutup</p>
                                <p class="text-xs text-rose-700 leading-relaxed max-w-sm mx-auto">
                                    Waktu pelaksanaan rapat telah berakhir{{ !empty($rapatJamSelesai) ? ' pada pukul ' . substr($rapatJamSelesai, 0, 5) . ' WITA' : '' }}. Presensi kehadiran peserta telah ditutup dan tidak dapat lagi dilakukan.
                                </p>
                            </div>
                        @elseif($rapatSetuju == 1)
                            <div class="space-y-4">
                                {{-- CARD 1: SISTEM TIKET QR PESERTA & VERIFIKASI PETUGAS (ALUR UTAMA) --}}
                                <div class="p-4 rounded-2xl bg-gradient-to-br from-blue-50/70 to-indigo-50/60 border border-blue-200/80 space-y-3">
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                                            </svg>
                                        </div>
                                        <div class="text-xs flex-1">
                                            <div class="flex items-center gap-2">
                                                <h5 class="font-bold text-slate-900 text-sm">Halaman Khusus Tiket QR Peserta</h5>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">Alur Utama</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="pt-2 flex flex-wrap items-center gap-2">
                                        @if(!$isPjRapat && $isUserPeserta)
                                        <a target="_blank" href="{{ route('rapat.tiketQr', $rapatId) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                                            <span>Buka Tiket QR Saya</span>
                                        </a>
                                        @elseif($isPjRapat)
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-medium">
                                            <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                                            <span>Sebagai Ketua Tim / PJ Penyelenggara, Anda memindai QR peserta (bukan scan tiket sendiri).</span>
                                        </div>
                                        @endif

                                        @if($isPjRapat || $isPemimpin || $isAdmin)
                                        <button type="button" onclick="openScannerPetugas()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            <span>Pindai QR Peserta (Kamera PJ)</span>
                                        </button>
                                        @endif
                                    </div>
                                </div>

                                {{-- CARD 2: KODE QR RUANGAN (OPSI ALTERNATIF) --}}
                                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                                    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                                        <div class="p-2.5 bg-white rounded-xl border border-slate-200 shadow-2xs flex-shrink-0 flex flex-col items-center">
                                            {!! QrCode::size(140)->margin(2)->errorCorrection('M')->generate($qrUrlHadir ?? \App\Http\Controllers\KegiatanController::getQrUrl('scan-qr/' . $rapatId)) !!}
                                            <span class="text-[9px] text-slate-400 font-mono mt-1.5 font-bold">QR RUANGAN</span>
                                        </div>
                                        <div class="space-y-1.5 flex-1 w-full text-left">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-slate-800 text-xs">Lembar Presensi Ruangan</span>
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-100 text-blue-700">Khusus Peserta Terpilih</span>
                                                @if($task && method_exists($task, 'allowsExternalGuests') && $task->allowsExternalGuests())
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-purple-100 text-purple-700 border border-purple-200">+ Tamu Luar Instansi</span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-slate-500 leading-relaxed">
                                                Disediakan pula opsi mandiri jika peserta ingin memindai lembar presensi yang dipajang di layar atau ruangan rapat.
                                            </p>
                                            <div class="flex items-center gap-2 pt-1 flex-wrap">
                                                <a target="_blank" href="{{ route('rapat.cetakQr', $rapatId) }}" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-800 hover:text-emerald-950 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 px-3 py-1.5 rounded-lg transition shadow-2xs">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                    <span>Cetak Lembar QR (A4)</span>
                                                </a>
                                                <a target="_blank" href="{{ url('/qrcode/' . $rapatId) }}" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-50 border border-slate-200 px-2.5 py-1.5 rounded-lg transition shadow-2xs">
                                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                                                    <span>Layar Penuh</span>
                                                </a>
                                                <button type="button" onclick="navigator.clipboard.writeText('{{ $qrUrlHadir ?? \App\Http\Controllers\KegiatanController::getQrUrl('scan-qr/' . $rapatId) }}'); alert('Tautan lembar presensi ruangan disalin!');" class="text-[11px] font-bold text-slate-600 hover:text-slate-800 bg-white border border-slate-200 px-2.5 py-1.5 rounded-lg transition shadow-2xs">
                                                    Salin Link
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="p-8 text-center text-xs text-gray-400">
                                <svg class="ui-icon-lg mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Presensi Tiket QR & Lembar Presensi akan otomatis aktif setelah rapat disetujui oleh Pemimpin Rapat.
                            </div>
                        @endif
                    </div>
                </div>

                {{-- PANEL TAHAP 4: NOTULEN & DOKUMENTASI --}}
                <div id="notulen" class="stage-card-panel">
                    <div>
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-xl {{ $isSelesai ? 'bg-emerald-600' : ($isLewatWaktu ? 'bg-rose-600' : 'bg-emerald-600') }} text-white text-xs font-black flex items-center justify-center flex-shrink-0 shadow-xs">4</span>
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-800">Tahap Notulen & Foto Dokumentasi</h4>
                                    <p class="text-[11px] text-gray-400">Ringkasan hasil, materi & foto</p>
                                </div>
                            </div>
                            <span id="badge-tahap4-status" class="text-[11px] font-bold {{ $isSelesai ? 'text-emerald-700 bg-emerald-50 border border-emerald-200' : ($isLewatWaktu ? 'text-rose-700 bg-rose-50 border border-rose-200' : 'text-amber-700 bg-amber-50 border border-amber-200') }} px-3 py-1 rounded-full">
                                {{ $isSelesai ? 'Selesai (100%)' : ($isLewatWaktu ? 'Waktu Pengisian Berakhir / Batal' : 'Menunggu Notulen') }}
                            </span>
                        </div>

                        @if($isSelesai)
                            {{-- TAMPILAN VIEW NOTULEN & DOKUMENTASI (SELESAI / SUDAH TERISI) --}}
                            <div id="view-notulen-container" class="space-y-4">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                        <h5 class="text-xs font-bold text-gray-900 uppercase tracking-wide">Hasil Notulen & Kesimpulan:</h5>
                                    </div>
                                    @if($canEditNotulen)
                                        <button type="button" onclick="toggleEditNotulen(true)" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 text-xs font-bold transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Ubah / Edit Notulen</span>
                                        </button>
                                    @elseif($isLewatWaktu)
                                        <span class="text-[11px] font-semibold text-rose-600 bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            Terkunci (Jadwal Telah Berakhir)
                                        </span>
                                    @endif
                                </div>

                                {{-- BOX HASIL NOTULEN --}}
                                <div id="notulen-display-text" class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 whitespace-pre-line leading-relaxed max-h-48 overflow-y-auto">
                                    {{ $rapatNotulen }}
                                </div>

                                {{-- ATTACHMENT CARDS & LINKS --}}
                                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                                    <a id="materi-link-btn" target="_blank" href="{{ $rapatMateriLink ?: '#' }}" class="{{ $rapatMateriLink ? 'inline-flex' : 'hidden' }} items-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 text-xs font-bold transition shadow-2xs">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                                        <span>Buka Materi (Drive)</span>
                                        <svg class="w-3 h-3 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>

                                    <a id="foto-link-btn" target="_blank" href="{{ $rapatFotoLink ?: '#' }}" class="{{ $rapatFotoLink ? 'inline-flex' : 'hidden' }} items-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 text-xs font-bold transition shadow-2xs">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>Buka Foto Dokumentasi</span>
                                        <svg class="w-3 h-3 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>

                                    <a target="_blank" href="{{ url('employee/pdf_kegiatan/' . $rapatId) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-300 text-xs font-bold transition shadow-2xs">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                                        <span>Unduh PDF Risalah</span>
                                    </a>
                                </div>
                            </div>
                        @elseif($isLewatWaktu)
                            <div class="p-6 text-center text-xs space-y-2 rounded-xl bg-rose-50/50 border border-rose-200">
                                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center mx-auto">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </div>
                                <p class="font-bold text-rose-900 text-sm">Form Notulen & Dokumentasi Dikunci</p>
                                <p class="text-xs text-rose-700 leading-relaxed max-w-sm mx-auto">
                                    Batas waktu jadwal pelaksanaan rapat telah berakhir. Pengisian hasil notulen dan dokumentasi tidak dapat dilakukan lagi (status: Melewati Batas Waktu / Batal).
                                </p>
                            </div>
                        @elseif($rapatSetuju == 1)
                            {{-- FORM CONTAINER (PENGISIAN ATAU EDIT NOTULEN) --}}
                            <div id="form-notulen-container" class="space-y-4">
                                @if($isNotulis)
                                    <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                                        <h5 id="form-notulen-title" class="text-xs font-bold text-gray-900">
                                            Pengisian Notulen & Dokumentasi Rapat
                                        </h5>
                                        <button type="button" id="btn-cancel-edit-notulen" onclick="toggleEditNotulen(false)" class="hidden text-xs font-bold text-gray-500 hover:text-gray-700 px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 transition">
                                            Batal
                                        </button>
                                    </div>

                                    <form id="form-notulen" action="{{ route('update_notulen') }}" method="POST" onsubmit="handleNotulenSubmit(event, this)" class="space-y-3">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $rapatId }}">
                                        <div>
                                            <label for="notulenTextarea" class="block text-xs font-bold text-gray-700 mb-1">
                                                Hasil Pembahasan Rapat <span class="text-rose-500">*</span>
                                            </label>
                                            <textarea id="notulenTextarea" name="notulen" rows="4" required placeholder="Tuliskan ringkasan hasil pembahasan rapat, keputusan, dan tindak lanjut..." class="w-full text-xs border-gray-300 rounded-xl p-3 bg-gray-50 focus:bg-white text-gray-800 focus:ring-blue-500 focus:border-blue-500 border">{{ $rapatNotulen }}</textarea>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <div>
                                                <label for="materiLinkInput" class="block text-[11px] font-bold text-gray-600 mb-1">Tautan Bahan / Materi (Drive):</label>
                                                <input type="url" id="materiLinkInput" name="materi_link" value="{{ $rapatMateriLink }}" placeholder="https://drive.google.com/..." class="w-full text-xs border-gray-300 rounded-xl p-2.5 bg-gray-50 focus:bg-white text-gray-800 border">
                                            </div>
                                            <div>
                                                <label for="fotoLinkInput" class="block text-[11px] font-bold text-gray-600 mb-1">Tautan Foto Dokumentasi:</label>
                                                <input type="url" id="fotoLinkInput" name="foto_link" value="{{ $rapatFotoLink }}" placeholder="https://photos.app.goo.gl/..." class="w-full text-xs border-gray-300 rounded-xl p-2.5 bg-gray-50 focus:bg-white text-gray-800 border">
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-end gap-2 pt-2">
                                            <button type="button" id="btn-cancel-edit-notulen-bottom" onclick="toggleEditNotulen(false)" class="hidden btn-secondary-action">
                                                Batal
                                            </button>
                                            <button type="submit" id="btn-submit-notulen" class="btn-approve">
                                                <svg class="ui-icon-xs" style="color: #ffffff;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                <span id="btn-submit-notulen-text">Selesai Rapat &amp; Simpan Notulen</span>
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <div class="p-8 text-center text-xs text-gray-400">
                                        <svg class="ui-icon-lg mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Menunggu Notulis (<strong class="text-gray-600">{{ $rapatNotulis }}</strong>) atau Tim Dokumentasi mengisi notulen dan tautan dokumentasi.
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="p-8 text-center text-xs text-gray-400">
                                <svg class="ui-icon-lg mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Form notulen & dokumentasi akan terbuka secara otomatis setelah rapat disetujui oleh Pemimpin Rapat.
                            </div>
                        @endif
                    </div>
                </div>

                <script>
                window.isCurrentlyEditingNotulen = false;
                function toggleEditNotulen(isEdit) {
                    window.isCurrentlyEditingNotulen = isEdit;
                    const viewContainer = document.getElementById('view-notulen-container');
                    const formContainer = document.getElementById('form-notulen-container');
                    const btnCancel = document.getElementById('btn-cancel-edit-notulen');
                    const btnCancelBottom = document.getElementById('btn-cancel-edit-notulen-bottom');
                    const formTitle = document.getElementById('form-notulen-title');

                    if (isEdit) {
                        if (viewContainer) viewContainer.classList.add('hidden');
                        if (formContainer) formContainer.classList.remove('hidden');
                        if (btnCancel) btnCancel.classList.remove('hidden');
                        if (btnCancelBottom) btnCancelBottom.classList.remove('hidden');
                        if (formTitle) formTitle.innerText = 'Ubah Notulen & Dokumentasi Rapat';
                    } else {
                        if (viewContainer) viewContainer.classList.remove('hidden');
                        if (formContainer) formContainer.classList.add('hidden');
                    }
                }
                </script>

            </div>

        </div>
    </div>

    {{-- ==========================================
        CARD INFORMASI DETAIL & DAFTAR PESERTA
    =========================================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- KOLOM KIRI: DETAIL INFORMASI RAPAT --}}
        <div class="lg:col-span-1 bg-white rounded-2xl shadow-sm border border-gray-200 p-6 space-y-4">
            <h3 class="text-sm font-bold text-gray-800 pb-2 border-b border-gray-100">
                Informasi Pelaksanaan
            </h3>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-gray-400 block text-[11px] uppercase font-bold">Agenda Pembahasan:</span>
                    <p class="text-gray-800 mt-0.5 leading-relaxed">{{ $rapatAgenda }}</p>
                </div>
                <div>
                    <span class="text-gray-400 block text-[11px] uppercase font-bold">Waktu Pelaksanaan:</span>
                    <p class="text-gray-800 mt-0.5 font-semibold">
                        {{ \Carbon\Carbon::parse($rapatStart)->translatedFormat('d F Y') }}
                    </p>
                    <p class="text-gray-500 font-mono text-[11px]">
                        {{ substr($rapatJamMulai, 0, 5) }} WITA - {{ !empty($rapatJamSelesai) ? substr($rapatJamSelesai, 0, 5) . ' WITA' : 'Selesai' }}
                    </p>
                </div>
                <div>
                    <span class="text-gray-400 block text-[11px] uppercase font-bold">Lokasi / Tempat:</span>
                    <p class="text-gray-800 mt-0.5">{{ $rapatTempat }}</p>
                </div>
                <div class="pt-2 border-t border-gray-100 space-y-2">
                    <div>
                        <span class="text-gray-400 text-[11px]">Pemimpin:</span>
                        <span class="font-bold text-gray-800 ml-1">{{ $rapatPemimpin }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 text-[11px]">Notulis:</span>
                        <span class="font-medium text-gray-800 ml-1">{{ $rapatNotulis }}</span>
                    </div>
                    @if($rapatDokumentasi && $rapatDokumentasi != '-')
                    <div>
                        <span class="text-gray-400 text-[11px]">Dokumentasi:</span>
                        <span class="font-medium text-gray-800 ml-1">{{ $rapatDokumentasi }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: DAFTAR PESERTA RAPAT --}}
        @php
            $countHadir = $kegiatans->where('status_kehadiran', 'Hadir')->count();
            $countTidak = $kegiatans->where('status_kehadiran', 'Tidak Hadir')->count();
            $countLain  = $kegiatans->where('status_kehadiran', 'Sedang Ada Kegiatan Lain')->count();
            $countBelum = $kegiatans->where('status_kehadiran', 'Belum Hadir')->count();
        @endphp
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-gray-900">
                                Daftar Peserta Rapat (<span id="total-count">{{ count($kegiatans) }}</span>)
                            </h3>
                            <button type="button" id="btn-refresh-presensi" onclick="refreshPresensi()" class="p-1 rounded-lg hover:bg-gray-200 text-gray-500 hover:text-blue-600 transition" title="Segarkan Data Presensi">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </div>
                        <p class="text-[11px] text-gray-500 mt-0.5">Pemantauan status kehadiran peserta secara langsung (real-time)</p>
                    </div>

                    {{-- Summary Pills & Quick Download Daftar Hadir --}}
                    <div class="flex items-center gap-1.5 flex-wrap justify-end">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Hadir: <strong id="count-hadir">{{ $countHadir }}</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Lain: <strong id="count-lain">{{ $countLain }}</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            <span>Tidak: <strong id="count-tidak">{{ $countTidak }}</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-gray-100 text-gray-600 border border-gray-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                            <span>Belum: <strong id="count-belum">{{ $countBelum }}</strong></span>
                        </span>
                        <a href="{{ route('rapat.daftarHadir.pdf', $rapatId) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition shadow-2xs" title="Unduh Daftar Hadir PDF">
                            &#8681; PDF
                        </a>
                        <a href="{{ route('rapat.daftarHadir.excel', $rapatId) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-2xs" title="Unduh Daftar Hadir Excel">
                            &#8681; Excel
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto max-h-[380px] overflow-y-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 text-[11px] font-bold text-gray-500 uppercase tracking-wider sticky top-0 z-10">
                            <tr>
                                <th class="px-5 py-2.5 w-10">No</th>
                                <th class="px-5 py-2.5">Nama Peserta</th>
                                <th class="px-5 py-2.5">NIP</th>
                                <th class="px-5 py-2.5 text-center">Tiket QR</th>
                                <th class="px-5 py-2.5 text-right">Status Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody id="presensi-table-body" class="divide-y divide-gray-100 bg-white">
                            @forelse($kegiatans as $idx => $pesertaItem)
                            @php
                                $st = $pesertaItem->status_kehadiran ?? 'Belum Hadir';
                                $pTargetNip = ($pesertaItem->nipbaru && $pesertaItem->nipbaru !== '-') ? $pesertaItem->nipbaru : $pesertaItem->def;
                                $isThisRowPj = false;
                                if ($task) {
                                    $pjName = trim(strtolower($task->penanggung_jawab ?? ''));
                                    $pjNipLama = trim(strtolower($task->agenda_ketua_tim ?? ''));
                                    $pName = trim(strtolower($pesertaItem->abc ?? ''));
                                    $pNipLama = trim(strtolower($pesertaItem->def ?? ''));
                                    $pNipBaru = trim(strtolower($pesertaItem->nipbaru ?? ''));
                                    if (($pjName !== '' && ($pjName === $pName || str_contains($pName, $pjName) || str_contains($pjName, $pName))) ||
                                        ($pjNipLama !== '' && ($pjNipLama === $pNipLama || $pjNipLama === $pNipBaru))) {
                                        $isThisRowPj = true;
                                    }
                                }
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="px-5 py-3 text-gray-400 font-medium">{{ $idx + 1 }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-bold text-gray-900 block text-xs">{{ $pesertaItem->abc }}</span>
                                        @if(!empty($pesertaItem->is_tamu))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-purple-100 text-purple-800 border border-purple-200 uppercase tracking-wider">
                                                <svg class="w-2.5 h-2.5 text-purple-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                                                <span>Tamu / Instansi Lain</span>
                                            </span>
                                        @endif
                                    </div>
                                    @if(!empty($pesertaItem->is_tamu) && (!empty($pesertaItem->instansi) || !empty($pesertaItem->jabatan)))
                                        <span class="text-[10px] text-purple-700 font-semibold block mt-0.5">
                                            {{ $pesertaItem->instansi }}{{ !empty($pesertaItem->jabatan) ? ' • ' . $pesertaItem->jabatan : '' }}
                                        </span>
                                    @endif
                                    @if(!empty($pesertaItem->keterangan) && empty($pesertaItem->is_tamu))
                                        <span class="text-[10px] text-amber-700 font-medium block truncate max-w-xs">Ket: {{ $pesertaItem->keterangan }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-gray-500 font-mono text-xs">
                                    @if(!empty($pesertaItem->is_tamu))
                                        @if($pesertaItem->def && $pesertaItem->def !== '-' && $pesertaItem->def !== 'EKSTERNAL')
                                            {{ $pesertaItem->def }}
                                        @else
                                            <span class="text-gray-400 italic text-[11px]">Tamu Luar (Non-NIP)</span>
                                        @endif
                                    @else
                                        {{ $pesertaItem->nipbaru ?? $pesertaItem->def }}
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-center">
                                    @if(!empty($pesertaItem->is_tamu))
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-bold" title="Tamu Undangan Luar Kantor BPS">
                                            <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                            <span>Tamu Luar</span>
                                        </span>
                                    @elseif($isThisRowPj)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold" title="Ketua Tim / Penanggung Jawab Penyelenggara">
                                            <svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                                            <span>Ketua Tim / PJ</span>
                                        </span>
                                    @else
                                        <a href="{{ route('rapat.tiketQr', $rapatId) }}?nip={{ urlencode($pTargetNip) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 text-[10px] font-bold transition shadow-2xs" title="Lihat Tiket Presensi QR">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                                            <span>Tiket QR</span>
                                        </a>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if($st === 'Hadir')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg><span>Hadir</span>
                                            @if(!empty($pesertaItem->waktu_kehadiran))
                                                <span class="text-[9px] text-emerald-600 font-mono ml-0.5 font-normal">({{ \Carbon\Carbon::parse($pesertaItem->waktu_kehadiran)->format('H:i') }})</span>
                                            @endif
                                        </span>
                                    @elseif($st === 'Sedang Ada Kegiatan Lain')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <svg class="w-3.5 h-3.5 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.111 48.111 0 00-7.5 0"/></svg><span>Kegiatan Lain</span>
                                            @if(!empty($pesertaItem->waktu_kehadiran))
                                                <span class="text-[9px] text-amber-600 font-mono ml-0.5 font-normal">({{ \Carbon\Carbon::parse($pesertaItem->waktu_kehadiran)->format('H:i') }})</span>
                                            @endif
                                        </span>
                                    @elseif($st === 'Tidak Hadir')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            <svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg><span>Tidak Hadir</span>
                                            @if(!empty($pesertaItem->waktu_kehadiran))
                                                <span class="text-[9px] text-rose-600 font-mono ml-0.5 font-normal">({{ \Carbon\Carbon::parse($pesertaItem->waktu_kehadiran)->format('H:i') }})</span>
                                            @endif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-medium bg-gray-100 text-gray-600 border border-gray-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                            <span>Belum Hadir</span>
                                        </span>
                                    @endif
                                    @if($isNotulis || $isPemimpin || $isPjRapat || $isAdmin)
                                        <select onchange="updateManualStatusPeserta(this, '{{ addslashes($pesertaItem->abc) }}', '{{ addslashes($pesertaItem->def) }}', {{ $pesertaItem->id_penugasan ? (int)$pesertaItem->id_penugasan : 'null' }})"
                                                class="mt-1 block ml-auto text-[10px] rounded-lg border border-slate-200 bg-white px-2 py-1 text-slate-600 font-semibold focus:border-blue-400 outline-none cursor-pointer"
                                                title="Koreksi status kehadiran peserta">
                                            <option value="Hadir" {{ $st === 'Hadir' ? 'selected' : '' }}>Hadir</option>
                                            <option value="Sedang Ada Kegiatan Lain" {{ $st === 'Sedang Ada Kegiatan Lain' ? 'selected' : '' }}>Kegiatan Lain</option>
                                            <option value="Tidak Hadir" {{ $st === 'Tidak Hadir' ? 'selected' : '' }}>Tidak Hadir</option>
                                            <option value="Belum Hadir" {{ $st === 'Belum Hadir' ? 'selected' : '' }}>Belum Hadir</option>
                                        </select>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-5 py-6 text-center text-gray-400">
                                    Tidak ada data peserta penugasan.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="px-6 py-2.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Pembaruan otomatis aktif (tiap 5 detik)</span>
                </span>
                <span class="font-mono text-[10px]">ID Rapat: #{{ $rapatId }}</span>
            </div>
        </div>

    </div>

</div>

{{-- FLOATING TOAST NOTIFICATION --}}
<div id="toast-notification" class="fixed bottom-6 right-6 z-50 transform transition-all duration-300 translate-y-20 opacity-0 pointer-events-none">
    <div class="bg-emerald-600 text-white px-5 py-3.5 rounded-2xl shadow-xl flex items-center gap-3 text-xs font-bold border border-emerald-400">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
        <span id="toast-message">Operasi berhasil</span>
    </div>
</div>

<script>
function showToastSuccess(msg) {
    const toast = document.getElementById('toast-notification');
    const toastMsg = document.getElementById('toast-message');
    if (toast && toastMsg) {
        toastMsg.innerText = msg;
        toast.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
        toast.classList.add('translate-y-0', 'opacity-100');
        setTimeout(() => {
            toast.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
            toast.classList.remove('translate-y-0', 'opacity-100');
        }, 4000);
    }
}

async function handleNotulenSubmit(event, form) {
    event.preventDefault();

    const notulenInput = form.querySelector('[name="notulen"]');
    const materiInput  = form.querySelector('[name="materi_link"]');
    const fotoInput    = form.querySelector('[name="foto_link"]');
    const notulenVal   = (notulenInput?.value || '').trim();
    const materiVal    = (materiInput?.value || '').trim();
    const fotoVal      = (fotoInput?.value || '').trim();

    if (!notulenVal) {
        if (window.Swal) {
            await Swal.fire({
                icon: 'warning',
                title: 'Notulen Belum Diisi',
                text: 'Silakan isi hasil pembahasan rapat terlebih dahulu sebelum menyelesaikan rapat.',
                confirmButtonText: 'Isi Sekarang',
                confirmButtonColor: '#2563eb'
            });
        } else {
            alert('Silakan isi hasil pembahasan rapat terlebih dahulu.');
        }
        if (notulenInput) notulenInput.focus();
        return;
    }

    // SweetAlert Konfirmasi Selesai Rapat
    const missingHints = [];
    if (!materiVal) missingHints.push('Tautan Bahan / Materi belum diisi');
    if (!fotoVal) missingHints.push('Tautan Foto Dokumentasi belum diisi');
    const hintHtml = missingHints.length > 0
        ? '<div class="mt-2 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] text-left"><strong>Catatan kelengkapan:</strong><br>• ' + missingHints.join('<br>• ') + '</div>'
        : '<div class="mt-2 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] text-left">Notulen, tautan materi, dan foto dokumentasi sudah terisi lengkap.</div>';

    let confirmed = false;
    if (window.Swal) {
        const resConfirm = await Swal.fire({
            icon: 'question',
            title: 'Konfirmasi Selesai Rapat',
            html: '<p class="text-sm text-slate-700 leading-relaxed">Apakah notulen sudah mengisi semua tugasnya?</p>'
                + hintHtml
                + '<p class="mt-2.5 text-[11px] text-slate-500">Jika <strong>Ya</strong>, rapat akan berstatus <strong>Selesai</strong> dan notifikasi otomatis dikirim ke <strong>PJ/Ketua Tim, Peserta Rapat, Notulis, dan Tim Dokumentasi</strong>.</p>',
            showCancelButton: true,
            confirmButtonText: 'Ya, Selesaikan Rapat',
            cancelButtonText: 'Tidak, Isi Dulu',
            confirmButtonColor: '#059669',
            cancelButtonColor: '#64748b',
            reverseButtons: true
        });
        if (!resConfirm.isConfirmed) {
            await Swal.fire({
                icon: 'info',
                title: 'Silakan Lengkapi Terlebih Dahulu',
                text: 'Silakan isi semua tugas notulen, tautan materi, dan foto dokumentasi terlebih dahulu sebelum menyelesaikan rapat.',
                confirmButtonText: 'Baik, Lengkapi Dulu',
                confirmButtonColor: '#2563eb'
            });
            if (!fotoVal && fotoInput) {
                fotoInput.focus();
            } else if (notulenInput) {
                notulenInput.focus();
            }
            return;
        }
        confirmed = true;
    } else {
        confirmed = confirm('Apakah notulen sudah mengisi semua tugasnya? Jika tidak silakan isi dulu, jika ya maka rapat akan selesai dan notifikasi dikirim ke seluruh tim.');
        if (!confirmed) return;
    }

    const btnSubmit = document.getElementById('btn-submit-notulen');
    const btnText = document.getElementById('btn-submit-notulen-text');
    const originalText = btnText ? btnText.innerText : 'Selesai Rapat & Simpan Notulen';

    if (btnSubmit) {
        btnSubmit.disabled = true;
        if (btnText) btnText.innerText = 'Menyelesaikan Rapat...';
    }

    const formData = new FormData(form);
    formData.append('selesai_rapat', '1');

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Gagal menyimpan notulen');
        }

        window.isCurrentlyEditingNotulen = false;

        if (window.Swal) {
            await Swal.fire({
                icon: 'success',
                title: 'Rapat Telah Selesai!',
                text: data.message || 'Notulen & foto dokumentasi berhasil disimpan. Notifikasi telah dikirim ke PJ/Ketua Tim, Peserta Rapat, Notulis, dan Tim Dokumentasi.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#059669'
            });
            window.location.reload();
        } else {
            showToastSuccess(data.message || 'Rapat telah selesai!');
            setTimeout(() => window.location.reload(), 900);
        }
    } catch (err) {
        console.error(err);
        if (window.Swal) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal Menyelesaikan Rapat',
                text: err.message || 'Terjadi kesalahan saat menyimpan notulen. Silakan coba lagi.',
                confirmButtonColor: '#dc2626'
            });
        } else {
            alert(err.message || 'Terjadi kesalahan saat menyimpan notulen. Silakan coba lagi.');
        }
    } finally {
        if (btnSubmit) {
            btnSubmit.disabled = false;
            if (btnText) btnText.innerText = originalText;
        }
    }
}

function updateManualStatusPeserta(selectEl, nama, niplama, idPenugasan) {
    const newStatus = selectEl.value;
    selectEl.disabled = true;
    fetch('{{ route("rapat.peserta.status", $rapatId) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            nama: nama,
            niplama: niplama,
            id_penugasan: idPenugasan,
            status_kehadiran: newStatus
        })
    })
    .then(r => r.json())
    .then(d => {
        if (!d.success) {
            alert(d.message || 'Gagal memperbarui status kehadiran.');
        } else {
            refreshPresensi();
        }
    })
    .catch(() => alert('Gagal menghubungi server saat memperbarui status kehadiran.'))
    .finally(() => { selectEl.disabled = false; });
}

function refreshPresensi() {
    // Jangan timpa DOM saat PJ sedang membuka dropdown koreksi status manual
    const activeEl = document.activeElement;
    if (activeEl && activeEl.tagName === 'SELECT' && activeEl.closest('#presensi-table-body')) {
        return;
    }
    const btn = document.getElementById('btn-refresh-presensi');
    if (btn) btn.classList.add('animate-spin');

    fetch('{{ route("api.presensi.status", $rapatId) }}')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update summary counters
                if (data.summary) {
                    const elHadir = document.getElementById('count-hadir');
                    const elLain = document.getElementById('count-lain');
                    const elTidak = document.getElementById('count-tidak');
                    const elBelum = document.getElementById('count-belum');
                    const elTotal = document.getElementById('total-count');

                    if (elHadir) elHadir.innerText = data.summary.hadir;
                    if (elLain) elLain.innerText = data.summary.kegiatan_lain;
                    if (elTidak) elTidak.innerText = data.summary.tidak_hadir;
                    if (elBelum) elBelum.innerText = data.summary.belum_hadir;
                    if (elTotal) elTotal.innerText = data.summary.total;
                }

                // Update table rows
                const tbody = document.getElementById('presensi-table-body');
                if (tbody && data.peserta && data.peserta.length > 0) {
                    const meetingPjName = @json(strtolower(trim($task->penanggung_jawab ?? '')));
                    const meetingPjNip = @json(strtolower(trim($task->agenda_ketua_tim ?? '')));
                    let html = '';
                    data.peserta.forEach((p, idx) => {
                        let statusBadge = '';
                        if (p.status_kehadiran === 'Hadir') {
                            statusBadge = `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg><span>Hadir</span>
                                ${p.waktu ? `<span class="text-[9px] text-emerald-600 font-mono ml-0.5 font-normal">(${p.waktu})</span>` : ''}
                            </span>`;
                        } else if (p.status_kehadiran === 'Sedang Ada Kegiatan Lain') {
                            statusBadge = `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                <svg class="w-3.5 h-3.5 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.111 48.111 0 00-7.5 0"/></svg><span>Kegiatan Lain</span>
                                ${p.waktu ? `<span class="text-[9px] text-amber-600 font-mono ml-0.5 font-normal">(${p.waktu})</span>` : ''}
                            </span>`;
                        } else if (p.status_kehadiran === 'Tidak Hadir') {
                            statusBadge = `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                <svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg><span>Tidak Hadir</span>
                                ${p.waktu ? `<span class="text-[9px] text-rose-600 font-mono ml-0.5 font-normal">(${p.waktu})</span>` : ''}
                            </span>`;
                        } else {
                            statusBadge = `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-medium bg-gray-100 text-gray-600 border border-gray-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                <span>Belum Hadir</span>
                            </span>`;
                        }

                        const pName = (p.nama || '').toLowerCase().trim();
                        const pNip = (p.nip || '').toLowerCase().trim();
                        const pNipB = (p.nipbaru || '').toLowerCase().trim();
                        const isPj = (meetingPjName && (pName.includes(meetingPjName) || meetingPjName.includes(pName))) ||
                                     (meetingPjNip && (meetingPjNip === pNip || meetingPjNip === pNipB));

                        const targetNip = (p.nipbaru && p.nipbaru !== '-') ? p.nipbaru : p.nip;
                        const tiketUrl = `{{ url('/rapat/tiket-qr/' . $rapatId) }}?nip=${encodeURIComponent(targetNip)}`;
                        
                        let nipDisplay = p.nipbaru || p.nip;
                        if (p.is_tamu) {
                            if (p.nip && p.nip !== '-' && p.nip !== 'EKSTERNAL') {
                                nipDisplay = p.nip;
                            } else {
                                nipDisplay = '<span class="text-gray-400 italic text-[11px]">Tamu Luar (Non-NIP)</span>';
                            }
                        }

                        let namaCellHtml = `<div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-gray-900 block text-xs">${p.nama}</span>
                            ${p.is_tamu ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-purple-100 text-purple-800 border border-purple-200 uppercase tracking-wider">
                                <svg class="w-2.5 h-2.5 text-purple-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                                <span>Tamu / Instansi Lain</span>
                            </span>` : ''}
                        </div>`;

                        if (p.is_tamu && (p.instansi || p.jabatan)) {
                            namaCellHtml += `<span class="text-[10px] text-purple-700 font-semibold block mt-0.5">${p.instansi || ''}${p.jabatan ? ' • ' + p.jabatan : ''}</span>`;
                        } else if (p.keterangan && !p.is_tamu) {
                            namaCellHtml += `<span class="text-[10px] text-amber-700 font-medium block truncate max-w-xs">Ket: ${p.keterangan}</span>`;
                        }

                        let tiketCell = '';
                        if (p.is_tamu) {
                            tiketCell = `<td class="px-5 py-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-bold" title="Tamu Undangan Luar Kantor BPS">
                                    <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    <span>Tamu Luar</span>
                                </span>
                            </td>`;
                        } else if (isPj) {
                            tiketCell = `<td class="px-5 py-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold" title="Ketua Tim / Penanggung Jawab Penyelenggara">
                                    <svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                                    <span>Ketua Tim / PJ</span>
                                </span>
                            </td>`;
                        } else {
                            tiketCell = `<td class="px-5 py-3 text-center">
                                <a href="${tiketUrl}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 text-[10px] font-bold transition shadow-2xs" title="Lihat Tiket Presensi QR">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                                    <span>Tiket QR</span>
                                </a>
                            </td>`;
                        }

                        const canCorrectStatus = @json($isNotulis || $isPemimpin || $isPjRapat || $isAdmin);
                        const escAttr = (v) => String(v || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        const manualSelectHtml = canCorrectStatus ? `
                            <select onchange="updateManualStatusPeserta(this, '${escAttr(p.nama)}', '${escAttr(p.nip)}', ${p.id_penugasan ? Number(p.id_penugasan) : 'null'})"
                                    class="mt-1 block ml-auto text-[10px] rounded-lg border border-slate-200 bg-white px-2 py-1 text-slate-600 font-semibold focus:border-blue-400 outline-none cursor-pointer"
                                    title="Koreksi status kehadiran peserta">
                                <option value="Hadir" ${p.status_kehadiran === 'Hadir' ? 'selected' : ''}>Hadir</option>
                                <option value="Sedang Ada Kegiatan Lain" ${p.status_kehadiran === 'Sedang Ada Kegiatan Lain' ? 'selected' : ''}>Kegiatan Lain</option>
                                <option value="Tidak Hadir" ${p.status_kehadiran === 'Tidak Hadir' ? 'selected' : ''}>Tidak Hadir</option>
                                <option value="Belum Hadir" ${p.status_kehadiran === 'Belum Hadir' ? 'selected' : ''}>Belum Hadir</option>
                            </select>` : '';

                        html += `<tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-5 py-3 text-gray-400 font-medium">${idx + 1}</td>
                            <td class="px-5 py-3">${namaCellHtml}</td>
                            <td class="px-5 py-3 text-gray-500 font-mono text-xs">${nipDisplay}</td>
                            ${tiketCell}
                            <td class="px-5 py-3 text-right">${statusBadge}${manualSelectHtml}</td>
                        </tr>`;
                    });
                    tbody.innerHTML = html;
                }

                // Update Live Rapat & Notulen Status
                if (data.rapat) {
                    const r = data.rapat;
                    const hasNotulen = (r.notulen && r.notulen.trim().length > 0) || r.notulen_selesai == 1;

                    // Top Banner Status
                    const topBanner = document.getElementById('top-banner-status');
                    if (topBanner) {
                        if (r.setuju_rapat == 1 && hasNotulen) {
                            topBanner.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30"><svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> Seluruh Tahap Tuntas (Selesai)</span>`;
                        } else if (r.setuju_rapat == 3) {
                            topBanner.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-500/20 text-red-300 border border-red-500/30"><svg class="w-3 h-3 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg> Rapat Ditolak</span>`;
                        } else if (r.is_lewat_waktu) {
                            topBanner.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30"><svg class="w-3.5 h-3.5 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Melewati Batas Waktu / Batal</span>`;
                        } else if (r.setuju_rapat == 1) {
                            topBanner.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30"><span class="w-1.5 h-1.5 rounded-full bg-current inline-block"></span> Rapat Disetujui (Sedang Berjalan)</span>`;
                        } else {
                            topBanner.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 animate-pulse"><svg class="w-3.5 h-3.5 inline-block align-[-2px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Menunggu Persetujuan Pemimpin</span>`;
                        }
                    }

                    // Stepper Step 4
                    const step4Box = document.getElementById('step-4-box');
                    const step4Badge = document.getElementById('step-4-badge');
                    const step4Status = document.getElementById('step-4-status');
                    if (step4Box && step4Badge && step4Status) {
                        if (hasNotulen) {
                            step4Box.className = "p-3 rounded-xl bg-slate-800/80 border-emerald-500/50 border flex items-center gap-3";
                            step4Badge.className = "w-8 h-8 rounded-lg bg-emerald-600 text-white font-black text-xs flex items-center justify-center flex-shrink-0";
                            step4Status.className = "text-[10px] text-emerald-400 font-medium";
                            step4Status.innerText = "Notulen Selesai";
                        } else if (r.is_lewat_waktu) {
                            step4Box.className = "p-3 rounded-xl bg-slate-800/80 border-rose-500/50 border flex items-center gap-3";
                            step4Badge.className = "w-8 h-8 rounded-lg bg-rose-600 text-white font-black text-xs flex items-center justify-center flex-shrink-0";
                            step4Status.className = "text-[10px] text-rose-400 font-bold";
                            step4Status.innerText = "Waktu Habis / Batal";
                        } else if (r.setuju_rapat == 1) {
                            step4Box.className = "p-3 rounded-xl bg-slate-800/80 border-amber-500/50 border flex items-center gap-3";
                            step4Badge.className = "w-8 h-8 rounded-lg bg-amber-500 text-white font-black text-xs flex items-center justify-center flex-shrink-0";
                            step4Status.className = "text-[10px] text-amber-400 font-medium";
                            step4Status.innerText = "Menunggu Unggah";
                        }
                    }

                    // Badge Tahap 4
                    const badgeTahap4 = document.getElementById('badge-tahap4-status');
                    if (badgeTahap4) {
                        if (hasNotulen) {
                            badgeTahap4.className = "text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full";
                            badgeTahap4.innerText = "Selesai (100%)";
                        } else if (r.is_lewat_waktu) {
                            badgeTahap4.className = "text-[11px] font-bold text-rose-700 bg-rose-50 border border-rose-200 px-3 py-1 rounded-full";
                            badgeTahap4.innerText = "Waktu Habis / Batal";
                        } else {
                            badgeTahap4.className = "text-[11px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full";
                            badgeTahap4.innerText = "Menunggu Notulen";
                        }
                    }

                    // Realtime Notulen view & links
                    const viewContainer = document.getElementById('view-notulen-container');
                    const notulenDisplayText = document.getElementById('notulen-display-text');
                    const materiLinkBtn = document.getElementById('materi-link-btn');
                    const fotoLinkBtn = document.getElementById('foto-link-btn');
                    const formContainer = document.getElementById('form-notulen-container');

                    if (hasNotulen) {
                        if (notulenDisplayText && r.notulen) {
                            notulenDisplayText.innerText = r.notulen;
                        }
                        if (materiLinkBtn) {
                            if (r.materi_link) {
                                materiLinkBtn.href = r.materi_link;
                                materiLinkBtn.classList.remove('hidden');
                                materiLinkBtn.classList.add('inline-flex');
                            } else {
                                materiLinkBtn.classList.add('hidden');
                                materiLinkBtn.classList.remove('inline-flex');
                            }
                        }
                        if (fotoLinkBtn) {
                            if (r.foto_link) {
                                fotoLinkBtn.href = r.foto_link;
                                fotoLinkBtn.classList.remove('hidden');
                                fotoLinkBtn.classList.add('inline-flex');
                            } else {
                                fotoLinkBtn.classList.add('hidden');
                                fotoLinkBtn.classList.remove('inline-flex');
                            }
                        }

                        if (!window.isCurrentlyEditingNotulen) {
                            if (viewContainer) viewContainer.classList.remove('hidden');
                            if (formContainer) formContainer.classList.add('hidden');
                        }

                        const btnCancel = document.getElementById('btn-cancel-edit-notulen');
                        const btnCancelBottom = document.getElementById('btn-cancel-edit-notulen-bottom');
                        if (btnCancel) btnCancel.classList.remove('hidden');
                        if (btnCancelBottom) btnCancelBottom.classList.remove('hidden');
                    }
                }
            }
        })
        .catch(err => console.log('Presensi poll err:', err))
        .finally(() => {
            if (btn) btn.classList.remove('animate-spin');
        });
}

// Auto refresh polling every 5 seconds
setInterval(refreshPresensi, 5000);
</script>

{{-- MODAL PEMINDAI QR PESERTA OLEH PETUGAS / PJ / ADMIN --}}
<div id="modal-scanner-petugas" class="fixed inset-0 z-50 hidden bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden flex flex-col">
        {{-- Modal Header --}}
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-slate-900">Pemindai QR Presensi Peserta</h4>
                    <p class="text-[11px] text-slate-500">Verifikasi kehadiran fisik oleh PJ / Petugas</p>
                </div>
            </div>
            <button type="button" onclick="closeScannerPetugas()" class="p-1.5 rounded-xl hover:bg-slate-200 text-slate-400 hover:text-slate-700 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Modal Body --}}
        <div class="p-5 space-y-4 max-h-[80vh] overflow-y-auto">
            <div id="scanner-result-banner" class="hidden p-3 rounded-2xl text-xs font-bold transition"></div>

            {{-- Camera viewport --}}
            <div class="bg-slate-900 rounded-2xl overflow-hidden relative border border-slate-300 min-h-[220px] flex items-center justify-center">
                <div id="reader-scanner-petugas" class="w-full"></div>
            </div>

            {{-- Fallback jika kamera bermasalah / layar hitam pada browser HP non-HTTPS --}}
            <div id="camera-trouble-alert" class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-center space-y-2">
                <p class="text-[11px] text-slate-600 font-medium">
                    Arahkan kamera ke <strong>Tiket QR HP peserta</strong> atau <strong>QR Kartu Pegawai (ID Card / Nametag)</strong> jika peserta tidak membawa HP. Jika kamera browser HP hitam atau tidak muncul, gunakan tombol foto di bawah:
                </p>
                <div class="flex items-center gap-2">
                    <label for="camera-fallback-file-input" class="flex-1 inline-flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 active:scale-98 text-white font-bold text-xs cursor-pointer shadow-xs transition">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/></svg>
                        <span>Ambil Foto / Upload QR</span>
                    </label>
                    <input type="file" id="camera-fallback-file-input" accept="image/*" capture="environment" class="hidden" onchange="handleFallbackImageScan(this)">
                </div>
            </div>

            <div class="p-2.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-[11px] leading-relaxed flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span><strong>Bebas Jaringan:</strong> HP peserta <strong>tidak harus memakai jaringan Wi-Fi yang sama</strong>. Cukup tunjukkan Tiket QR (bisa berupa tangkapan layar / screenshot atau PDF cetak tanpa internet). Kamera PJ ini yang akan memverifikasi langsung ke sistem.</span>
            </div>

            {{-- Fallback Manual NIP Input --}}
            <div class="pt-3 border-t border-slate-100">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Verifikasi Manual via NIP / Nama:</label>
                <div class="flex items-center gap-2">
                    <input type="text" id="manual-nip-input" placeholder="Masukkan NIP peserta..." class="flex-1 text-xs border border-slate-300 rounded-xl px-3 py-2 bg-slate-50 focus:bg-white text-slate-800">
                    <button type="button" onclick="submitManualVerification()" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs shrink-0 cursor-pointer">
                        Verifikasi
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal Footer --}}
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-[11px] text-slate-400">SIKEREN &bull; BPS Sultra</span>
            <button type="button" onclick="closeScannerPetugas()" class="px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold hover:bg-slate-100 transition shadow-2xs cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<style>
/* Modern styling for Html5QrcodeScanner inside modal */
#reader-scanner-petugas {
    border: none !important;
}
#reader-scanner-petugas img[alt="Info icon"] {
    display: none !important;
}
#reader-scanner-petugas__scan_region {
    background: #0f172a !important;
    display: flex !important;
    justify-content: center !important;
    align-items: center !important;
}
#reader-scanner-petugas__scan_region video {
    border-radius: 12px !important;
    max-height: 52vh !important;
    object-fit: cover !important;
}
#reader-scanner-petugas__dashboard {
    padding: 12px 16px !important;
    background: #1e293b !important;
    border-top: 1px solid #334155 !important;
    text-align: center !important;
}
#reader-scanner-petugas__dashboard_section_csr {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
}
/* Style all buttons in scanner so they look prominently clickable */
#reader-scanner-petugas button {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    background: #2563eb !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 12px !important;
    padding: 8px 18px !important;
    border-radius: 12px !important;
    border: 1px solid rgba(255, 255, 255, 0.2) !important;
    cursor: pointer !important;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.25) !important;
    transition: all 0.15s ease-in-out !important;
    text-decoration: none !important;
}
#reader-scanner-petugas button:hover {
    background: #1d4ed8 !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.35) !important;
}
#reader-scanner-petugas button:active {
    transform: translateY(0) !important;
}
/* Stop scanning button (Red Button) */
#reader-scanner-petugas #html5-qrcode-button-camera-stop {
    background: #dc2626 !important;
    border-color: #ef4444 !important;
}
#reader-scanner-petugas #html5-qrcode-button-camera-stop:hover {
    background: #b91c1c !important;
}
/* Start scanning button (Green Button) */
#reader-scanner-petugas #html5-qrcode-button-camera-start {
    background: #16a34a !important;
    border-color: #22c55e !important;
}
#reader-scanner-petugas #html5-qrcode-button-camera-start:hover {
    background: #15803d !important;
}
/* Camera permission button */
#reader-scanner-petugas #html5-qrcode-button-camera-permission {
    background: #0284c7 !important;
}
/* File selection button */
#reader-scanner-petugas #html5-qrcode-button-file-selection {
    background: #475569 !important;
}
/* Camera select dropdown */
#reader-scanner-petugas select {
    background: #ffffff !important;
    color: #0f172a !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    padding: 7px 12px !important;
    border-radius: 10px !important;
    border: 1px solid #cbd5e1 !important;
    cursor: pointer !important;
    outline: none !important;
    margin: 4px !important;
}
#reader-scanner-petugas a {
    color: #60a5fa !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    text-decoration: underline !important;
}
#reader-scanner-petugas span {
    color: #cbd5e1 !important;
    font-size: 11px !important;
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
let petugasQrScanner = null;
let isScanningActive = false;

function playSuccessBeep() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = "sine";
        osc.frequency.setValueAtTime(880, audioCtx.currentTime); // 880Hz note
        gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.2);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.2);
    } catch (e) {}
}

function openScannerPetugas() {
    const modal = document.getElementById('modal-scanner-petugas');
    if (!modal) return;
    modal.classList.remove('hidden');

    const resultBanner = document.getElementById('scanner-result-banner');
    if (resultBanner) {
        resultBanner.classList.add('hidden');
        resultBanner.innerText = '';
    }

    // Mulai kamera dengan setting optimal: fps 12 (responsif & hemat CPU), full frame scan, tanpa BarcodeDetector bug
    setTimeout(() => {
        if (!petugasQrScanner) {
            petugasQrScanner = new Html5QrcodeScanner("reader-scanner-petugas", {
                fps: 12,
                qrbox: function(viewfinderWidth, viewfinderHeight) {
                    // Beri area scan seluas mungkin (96%) agar HP tidak perlu tepat di tengah kotak
                    const minEdge = Math.min(viewfinderWidth, viewfinderHeight);
                    const size = Math.floor(minEdge * 0.96);
                    return { width: size, height: size };
                },
                aspectRatio: 1.0,
                showTorchButtonIfSupported: true,
                showZoomSliderIfSupported: true,
                formatsToSupport: [ Html5QrcodeSupportedFormats.QR_CODE ]
            }, /* verbose= */ false);

            petugasQrScanner.render(onParticipantScanSuccess, onParticipantScanFailure);
            isScanningActive = true;
        }
    }, 150);
}

function closeScannerPetugas() {
    const modal = document.getElementById('modal-scanner-petugas');
    if (modal) modal.classList.add('hidden');

    if (petugasQrScanner) {
        try {
            petugasQrScanner.clear();
        } catch (e) {}
        petugasQrScanner = null;
        isScanningActive = false;
    }
}

function onParticipantScanFailure(error) {
    // Abaikan frame scan yang belum mendeteksi QR
}

function handleFallbackImageScan(input) {
    if (!input.files || input.files.length === 0) return;
    const file = input.files[0];
    const banner = document.getElementById('scanner-result-banner');
    if (banner) {
        banner.className = "p-3 rounded-2xl text-xs font-bold bg-blue-50 border border-blue-200 text-blue-800 flex items-center gap-2";
        banner.innerHTML = `<span class="animate-spin w-4 h-4 border-2 border-blue-600 border-t-transparent rounded-full inline-block"></span> Memindai QR dari foto...`;
        banner.classList.remove('hidden');
    }

    const html5QrCode = new Html5Qrcode("reader-scanner-petugas");
    html5QrCode.scanFile(file, true)
        .then(decodedText => {
            playSuccessBeep();
            processVerificationUrl(decodedText);
        })
        .catch(err => {
            if (banner) {
                banner.className = "p-3.5 rounded-2xl text-xs font-bold bg-rose-50 border border-rose-300 text-rose-800 text-left";
                banner.innerHTML = `<strong>QR Code tidak terdeteksi:</strong> Pastikan foto QR peserta cukup jelas dan tidak buram, lalu coba lagi.`;
                banner.classList.remove('hidden');
            }
        });
}

function onParticipantScanSuccess(decodedText, decodedResult) {
    if (!isScanningActive) return;
    isScanningActive = false;

    playSuccessBeep();
    processVerificationUrl(decodedText);
}

function processVerificationUrl(rawUrl) {
    const banner = document.getElementById('scanner-result-banner');
    const clean = (rawUrl || '').trim();
    if (!clean) return;

    // 1. Deteksi jika yang dipindai adalah QR Ruangan / Lembar Cetak
    if (clean.includes('/scan-qr/') || clean.includes('/daftarhadir/') || clean.includes('/qrcode/')) {
        if (banner) {
            banner.className = "p-3.5 rounded-2xl text-xs font-bold bg-amber-50 border border-amber-300 text-amber-900 leading-relaxed text-left";
            banner.innerHTML = `
                <div class="flex items-center gap-2 mb-1">
                    <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span class="font-extrabold text-[12px]">Ini adalah Lembar QR Ruangan / Kegiatan!</span>
                </div>
                <p class="text-[11px] font-normal text-amber-800">
                    QR ini adalah <strong>QR Lembar Ruangan</strong> untuk discan mandiri oleh peserta dari HP masing-masing.<br>
                    Untuk memverifikasi peserta via kamera PJ ini, silakan minta peserta membuka <strong>Tiket QR Saya</strong> di akunnya, atau ketik NIP/Nama peserta di kolom bawah.
                </p>
            `;
            banner.classList.remove('hidden');
        }
        setTimeout(() => {
            isScanningActive = true;
        }, 4000);
        return;
    }

    if (banner) {
        banner.className = "p-3 rounded-2xl text-xs font-bold bg-blue-50 border border-blue-200 text-blue-800 flex items-center gap-2";
        banner.innerHTML = `<span class="animate-spin w-4 h-4 border-2 border-blue-600 border-t-transparent rounded-full inline-block"></span> Memverifikasi data peserta...`;
        banner.classList.remove('hidden');
    }

    // 2. Ekstrak identitas peserta (NIP/ID/Nama) tanpa terikat pada domain atau IP di dalam QR
    let nipParam = clean;
    let tokenParam = '';

    if (clean.startsWith('SIKEREN:')) {
        const parts = clean.split(':');
        // Format: SIKEREN:PRESENSI:{taskId}:{nip} atau SIKEREN:{taskId}:{nip}
        if (parts.length >= 4) {
            nipParam = parts[3];
        } else if (parts.length === 3) {
            nipParam = parts[2];
        }
    } else {
        try {
            if (clean.startsWith('http://') || clean.startsWith('https://')) {
                const parsed = new URL(clean);
                if (parsed.searchParams.has('nip')) {
                    nipParam = parsed.searchParams.get('nip');
                    tokenParam = parsed.searchParams.get('token') || '';
                } else if (parsed.pathname.includes('/rapat/tiket-qr/')) {
                    const segs = parsed.pathname.split('/');
                    nipParam = segs[segs.length - 1];
                } else {
                    const mPeg = parsed.pathname.match(/\/(?:pegawai|id-card)\/([^\/]+)/i);
                    if (mPeg && mPeg[1]) {
                        nipParam = decodeURIComponent(mPeg[1]);
                    }
                }
            } else if (clean.startsWith('{') && clean.endsWith('}')) {
                const json = JSON.parse(clean);
                nipParam = json.nip || json.id || json.nama || clean;
                tokenParam = json.token || '';
            }
        } catch (e) {}
    }

    // Selalu arahkan ke endpoint kegiatan saat ini pada domain/host aktif PJ
    let fetchUrl = `{{ url('/rapat/verifikasi-kehadiran/' . $rapatId) }}?nip=${encodeURIComponent(nipParam)}` + (tokenParam ? `&token=${encodeURIComponent(tokenParam)}` : '');

    fetch(fetchUrl, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (banner) {
                banner.className = "p-3 rounded-2xl text-xs font-bold bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2";
                banner.innerHTML = `<svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> <span>${data.message}</span>`;
            }
            // Segarkan data presensi secara langsung di tabel
            refreshPresensi();
        } else {
            if (banner) {
                banner.className = "p-3 rounded-2xl text-xs font-bold bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-2";
                banner.innerHTML = `<svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg> <span>${data.message || 'Verifikasi gagal.'}</span>`;
            }
        }
    })
    .catch(err => {
        if (banner) {
            banner.className = "p-3 rounded-2xl text-xs font-bold bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-2";
            banner.innerHTML = `<svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg> <span>Terjadi kesalahan saat memproses verifikasi.</span>`;
        }
    })
    .finally(() => {
        // Beri jeda 2.5 detik lalu buka scanner kembali untuk peserta berikutnya
        setTimeout(() => {
            isScanningActive = true;
        }, 2500);
    });
}

function submitManualVerification() {
    const input = document.getElementById('manual-nip-input');
    if (!input || !input.value.trim()) {
        alert('Silakan masukkan NIP atau Nama peserta.');
        return;
    }
    processVerificationUrl(input.value.trim());
    input.value = '';
}
</script>
@endsection
