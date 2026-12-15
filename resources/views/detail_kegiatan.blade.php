@extends('layouts.app')

@section('title', ($task->text ?? 'Kegiatan') . ' - Sikeren')
@section('header_title', $task->text ?? 'Detail Kegiatan')

@section('content')
@php
    $startFormatted = $task->start_date ? \Carbon\Carbon::parse($task->start_date)->translatedFormat('d F Y') : '-';
    $endFormatted   = $task->date_akhir ? \Carbon\Carbon::parse($task->date_akhir)->translatedFormat('d F Y') : $startFormatted;
    $durasiHari     = $task->duration ?? (
        ($task->start_date && $task->date_akhir) 
            ? \Carbon\Carbon::parse($task->start_date)->diffInDays(\Carbon\Carbon::parse($task->date_akhir)) + 1 
            : 1
    );

    // Status Styling
    $statusText = $task->status ?? 'Sedang Berjalan';
    $stLower = strtolower(trim($statusText));
    $statusVariant = match($stLower) {
        'selesai' => 'success',
        'disetujui', 'sedang berjalan' => 'primary',
        'tertunda' => 'warning',
        'tidak berjalan', 'ditolak', 'batal', 'dibatalkan' => 'danger',
        'menunggu', 'menunggu persetujuan', 'belum' => 'warning',
        default => 'neutral'
    };

    $pjNama = $task->penanggung_jawab ?? ($task->pemimpin ?? '-');

    $currentUser = \App\Support\SsoAuth::user();
    $isPj = $currentUser && ($currentUser->canApproveTask($task) || ($currentUser->canAccessDetailKegiatan($task) ?? false));

    $setujuVal  = (int)($task->setuju_rapat ?? 0);
    $isDone     = ($stLower === 'selesai');
    $isDelayed  = ($stLower === 'tertunda');
    $isInactive = ($stLower === 'tidak berjalan' || $stLower === 'dibatalkan');
    $isRejected = ($setujuVal === 3 || $stLower === 'ditolak');
    $isApproved = ($setujuVal === 1 || in_array($stLower, ['disetujui', 'sedang berjalan']) || $isDone || $isDelayed || $isInactive);
    $isWaiting  = ($setujuVal === 0 && !$isApproved && !$isRejected && in_array($stLower, ['menunggu', 'menunggu persetujuan', 'belum']));

    // Helper warna status agar tidak sama dengan tag header card biru
    $getStatusBadgeClass = function($status) {
        $st = strtolower(trim($status ?? ''));
        if (in_array($st, ['selesai', 'hadir', 'disetujui', '100%', 'tuntas'])) {
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        } elseif (in_array($st, ['sedang berjalan', 'berjalan', 'aktif', 'proses', 'pada jalur'])) {
            return 'bg-amber-50 text-amber-700 border border-amber-200';
        } elseif (in_array($st, ['terlambat', 'tidak hadir', 'dibatalkan', 'ditolak', 'tidak berjalan', 'batal'])) {
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        } elseif (in_array($st, ['ada kegiatan lain', 'sedang ada kegiatan lain'])) {
            return 'bg-purple-50 text-purple-700 border border-purple-200';
        } else {
            return 'bg-slate-100 text-slate-700 border border-slate-200';
        }
    };
@endphp

<div class="space-y-6 pb-12 w-full max-w-full" x-data="{ 
    modalTambahSub: false, 
    modalEditSub: false, 
    activeSub: null, 
    modalUpdateStatus: false, 
    newStatus: '{{ $task->status ?? 'Sedang Berjalan' }}', 
    alasanStatus: '{{ addslashes($task->alasan_status ?? '') }}',
    activeSesiId: {{ $subKegiatans->first()->id ?? 'null' }},
    openDropdownPetugas: false,
    selectedPetugasId: 'all'
}">

    {{-- Navigasi Kembali ke Kelola Kegiatan --}}
    <div class="flex items-center gap-3">
        <a href="{{ url('/daftar_kegiatan') }}" class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold rounded-xl border border-blue-200 text-xs transition shadow-2xs">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Kembali ke Kelola Kegiatan</span>
        </a>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('success_presensi'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success_presensi') }}</span>
        </div>
    @endif

    {{-- KONFIRMASI KEHADIRAN PETUGAS PST (JIKA USER LOGIN ADALAH PETUGAS PST PADA SESI INI) --}}
    @if($task->is_pst && \App\Support\SsoAuth::check())
        @php
            $authUsr = \App\Support\SsoAuth::user();
            $myPenugasans = $task->penugasans->filter(function($p) use ($authUsr) {
                return (!empty($authUsr->niplama) && $authUsr->niplama === $p->niplama) ||
                       (!empty($authUsr->nipbaru) && $authUsr->nipbaru === $p->niplama) ||
                       (strcasecmp(trim($authUsr->nama_lengkap ?? ''), trim($p->peserta ?? '')) === 0);
            });
        @endphp

        @if($myPenugasans->isNotEmpty())
            <div class="space-y-3">
                @foreach($myPenugasans as $myPenugasan)
                    @php
                        $mySt = $myPenugasan->status_kehadiran ?: 'Belum Konfirmasi';
                    @endphp
                    <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-indigo-50/90 to-blue-50/70 border border-indigo-200/80 shadow-xs">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600 animate-pulse"></span>
                                    <h4 class="font-black text-indigo-950 text-sm sm:text-base">Konfirmasi Kehadiran Petugas PST</h4>
                                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ $myPenugasan->keterangan ?: 'PETUGAS PST' }}
                                    </span>
                                </div>
                                <p class="text-xs text-indigo-800">
                                    Halo <strong>{{ $myPenugasan->peserta }}</strong>, silakan pilih status kehadiran Anda untuk sesi ini. 
                                    Status saat ini: 
                                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ strtoupper($mySt) }}
                                    </span>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <form action="{{ route('pst.konfirmasi_kehadiran') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="penugasan_id" value="{{ $myPenugasan->id }}">
                                    <input type="hidden" name="status_kehadiran" value="Hadir">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 shadow-xs cursor-pointer {{ $mySt === 'Hadir' ? 'bg-emerald-600 text-white ring-2 ring-emerald-300' : 'bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>Hadir</span>
                                    </button>
                                </form>

                                <form action="{{ route('pst.konfirmasi_kehadiran') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="penugasan_id" value="{{ $myPenugasan->id }}">
                                    <input type="hidden" name="status_kehadiran" value="Tidak Hadir">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 shadow-xs cursor-pointer {{ $mySt === 'Tidak Hadir' ? 'bg-rose-600 text-white ring-2 ring-rose-300' : 'bg-white hover:bg-rose-50 text-rose-700 border border-rose-200' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                        <span>Tidak Hadir</span>
                                    </button>
                                </form>

                                <form action="{{ route('pst.konfirmasi_kehadiran') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="penugasan_id" value="{{ $myPenugasan->id }}">
                                    <input type="hidden" name="status_kehadiran" value="Ada Kegiatan Lain">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 shadow-xs cursor-pointer {{ ($mySt === 'Ada Kegiatan Lain' || $mySt === 'Sedang Ada Kegiatan Lain') ? 'bg-amber-500 text-white ring-2 ring-amber-300' : 'bg-white hover:bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span>Ada Kegiatan Lain</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    {{-- =========================================================================
        UNIFIED ACTIVITY OVERVIEW & LIFECYCLE (CLEAN & MINIMALIST)
    ========================================================================== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3.5 min-w-0 flex-1">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-sm shrink-0 {{ $isDone ? 'bg-emerald-100 text-emerald-700' : ($isDelayed ? 'bg-amber-100 text-amber-700' : ($isInactive || $isRejected ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-700')) }}">
                    @if($isDone)
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    @elseif($isDelayed)
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @elseif($isInactive || $isRejected)
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    @else
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-semibold text-slate-500">Status:</span>
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $getStatusBadgeClass($statusText) }}">
                            {{ strtoupper($statusText) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Action Buttons: Unduh Dokumen & Tombol PJ --}}
            <div class="flex items-center gap-2 flex-wrap shrink-0">
                {{-- Dropdown Unduh Dokumen --}}
                @if(!empty($task->id))
                    <div class="relative shrink-0" x-data="{ unduhOpen: false }">
                        <button type="button" 
                                @click="unduhOpen = !unduhOpen"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 transition shadow-2xs cursor-pointer shrink-0">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh Dokumen</span>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="unduhOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="unduhOpen" 
                             @click.away="unduhOpen = false"
                             x-cloak
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-30">
                            <a href="{{ url('/employee/pdf_kegiatan/' . $task->id) }}" target="_blank"
                               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-rose-50 hover:text-rose-700 transition">
                                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                <span>Unduh Dokumen PDF (.pdf)</span>
                            </a>
                            <a href="{{ route('kegiatan.downloadWord', $task->id) }}"
                               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">
                                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Unduh Berkas Word (.docx)</span>
                            </a>
                        </div>
                    </div>
                @endif

                @if(!$task->is_pst)
                    <x-button 
                        variant="primary" 
                        size="sm"
                        @click="modalTambahSub = true"
                        icon='<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>'>
                        Tambah Sub
                    </x-button>
                @endif

                @if(!empty($task->id) && ($isPj || ($currentUser && (\App\Support\SimpatiRoles::isSuperAdmin($currentUser) || (isset($currentUser->level) && strtolower($currentUser->level) === 'admin')))))
                    <form id="form-delete-kegiatan-detail-{{ $task->id }}" action="{{ route('ketua-tim.destroy', $task->id, false) }}" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="button"
                                onclick="confirmAction({
                                    title: 'Hapus Kegiatan?',
                                    text: 'Apakah Anda yakin ingin menghapus kegiatan ini beserta sub kegiatannya? Notifikasi penghapusan akan otomatis dikirim ke PJ, peserta, dan pihak terkait.',
                                    confirmButtonText: 'Ya, Hapus Kegiatan',
                                    formId: 'form-delete-kegiatan-detail-{{ $task->id }}'
                                })"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition shadow-2xs cursor-pointer"
                                title="Hapus Kegiatan Beserta Sub Kegiatannya">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Hapus Kegiatan</span>
                        </button>
                    </form>
                @endif

                @if($isPj && $isWaiting)
                    <form action="{{ url('/setuju_rapat') }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menolak kegiatan ini?')">
                        @csrf
                        <input type="hidden" name="id" value="{{ $task->id }}">
                        <input type="hidden" name="setuju_rapat" value="3">
                        <button type="submit" class="px-3.5 py-1.5 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-2xs cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            Tolak
                        </button>
                    </form>
                    <form action="{{ url('/setuju_rapat') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="id" value="{{ $task->id }}">
                        <input type="hidden" name="setuju_rapat" value="1">
                        <button type="submit" class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Setujui Kegiatan
                        </button>
                    </form>
                @elseif($isPj)
                    <button type="button" 
                            @click="modalUpdateStatus = true"
                            class="px-3.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-2xs cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Ubah Status</span>
                    </button>
                @endif
            </div>
        </div>

        @if(!empty($task->alasan_status) && ($isDelayed || $isInactive || $isRejected))
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 text-xs text-amber-900 flex items-start gap-2">
                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>
                    <span class="font-bold">Catatan:</span>
                    <span>{{ $task->alasan_status }}</span>
                </div>
            </div>
        @endif

        {{-- Metrics row --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
            <div class="bg-slate-50/70 rounded-xl p-3.5 border border-slate-100">
                <span class="text-[11px] font-semibold text-slate-500 block mb-1">Durasi Pelaksanaan</span>
                <p class="text-sm font-bold text-slate-900">{{ $durasiHari }} Hari Kerja</p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $startFormatted }} &ndash; {{ $endFormatted }}</p>
            </div>
            <div class="bg-slate-50/70 rounded-xl p-3.5 border border-slate-100">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-semibold text-slate-500">Progres Capaian</span>
                    <span class="text-xs font-bold text-slate-900">{{ $overallProgress }}%</span>
                </div>
                <div class="w-full bg-slate-200 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div class="h-1.5 rounded-full {{ $overallProgress >= 100 ? 'bg-emerald-500' : 'bg-blue-600' }}" style="width: {{ $overallProgress }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 mt-1.5">{{ $completedSub }} dari {{ $totalSub }} sub kegiatan selesai</p>
            </div>
            <div class="bg-slate-50/70 rounded-xl p-3.5 border border-slate-100">
                <span class="text-[11px] font-semibold text-slate-500 block mb-1">{{ $task->is_pst ? 'Petugas Utama' : 'Penanggung Jawab' }}</span>
                <p class="text-sm font-bold text-slate-900 truncate">{{ $pjNama }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $task->tim ?? 'Tim BPS' }}</p>
            </div>
        </div>
    </div>

    {{-- =========================================================================
        3. MAIN TWO-COLUMN LAYOUT
    ========================================================================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- =====================================================================
            LEFT COLUMN: SUB KEGIATAN & INFORMASI LENGKAP (Width: 7 cols on lg)
        ====================================================================== --}}
        <div class="lg:col-span-7 space-y-6">

            {{-- SUB KEGIATAN & MILESTONES --}}
            <x-card 
                title="Sub Kegiatan & Rincian Tugas" 
                tag="Milestone">
                
                @if(!$task->is_pst)
                <x-slot name="action">
                    <x-button 
                        variant="primary" 
                        size="sm"
                        @click="modalTambahSub = true"
                        icon='<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>'>
                        Sub Baru
                    </x-button>
                </x-slot>
                @endif

                @if($subKegiatans->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 items-stretch">
                        @foreach($subKegiatans as $sub)
                            @php
                                $deadline = $sub->deadline_status;
                            @endphp
                            <div class="p-3.5 sm:p-4 rounded-xl border border-gray-200/90 bg-white shadow-2xs flex flex-col justify-between gap-3 h-full hover:border-blue-300 transition-colors">
                                
                                {{-- Sub Header: Title & Badges --}}
                                <div class="flex items-start justify-between gap-2">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h4 class="font-bold text-gray-900 text-sm truncate">{{ $sub->nama_sub }}</h4>
                                        </div>
                                    </div>

                                    {{-- Status Badge dengan Warna Semantik Status --}}
                                    <div class="shrink-0">
                                        @php
                                            $subStatusText = $deadline['label'] ?? ($sub->progress >= 100 ? 'SELESAI' : 'BERJALAN');
                                        @endphp
                                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $getStatusBadgeClass($subStatusText) }}">
                                            {{ strtoupper($subStatusText) }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Sub Info Details (PJ, Date, Members) --}}
                                <div class="bg-slate-50/70 p-2.5 rounded-lg border border-gray-100 text-xs space-y-2">
                                    {{-- PJ & Waktu --}}
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-gray-500">
                                        <div class="truncate">
                                            <span class="text-gray-400">PJ:</span>
                                            <span class="font-bold text-gray-800 ml-1">{{ $sub->pj ?: ($task->penanggung_jawab ?? '-') }}</span>
                                        </div>
                                        <div class="shrink-0">
                                            <span class="text-gray-700 font-medium">
                                                {{ $sub->start_date ? \Carbon\Carbon::parse($sub->start_date)->translatedFormat('d M Y') : '-' }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Anggota Assigned --}}
                                    <div class="space-y-1 pt-1.5 border-t border-gray-200/60">
                                        <span class="text-[10px] font-semibold text-gray-400 block">{{ $task->is_pst ? 'Petugas Bertugas & Kehadiran:' : 'Anggota Terlibat:' }}</span>
                                        @if(!empty($sub->anggota_list))
                                            <div class="flex items-center gap-1 flex-wrap">
                                                @foreach($sub->anggota_list as $ang)
                                                    @php
                                                        $angPenugasan = $task->penugasans->first(function($p) use ($ang) {
                                                            return strcasecmp(trim($p->peserta ?? ''), trim($ang)) === 0;
                                                        });
                                                        $angSt = $angPenugasan ? ($angPenugasan->status_kehadiran ?: 'Belum Konfirmasi') : null;
                                                    @endphp
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                                                        <span>{{ $ang }}</span>
                                                        @if($angSt && $task->is_pst)
                                                            <span class="text-[9px] font-extrabold px-1 rounded {{ $angSt === 'Hadir' ? 'bg-emerald-100 text-emerald-800' : ($angSt === 'Tidak Hadir' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700') }}">
                                                                {{ strtoupper($angSt) }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-gray-400 italic text-[10px]">Seluruh tim terkait</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Progress & Quick Actions --}}
                                <div class="pt-1 flex items-center justify-between gap-2.5">
                                    {{-- Interactive Progress Bar --}}
                                    <div class="flex-1 space-y-1">
                                        <div class="flex items-center justify-between text-[10px]">
                                            <span class="font-bold text-gray-500">Progres</span>
                                            <span class="font-black {{ $sub->progress >= 100 ? 'text-emerald-600' : 'text-blue-600' }}">{{ $sub->progress }}%</span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-1.5 overflow-hidden">
                                            <div class="h-1.5 rounded-full transition-all duration-300 {{ $sub->progress >= 100 ? 'bg-emerald-500' : 'bg-blue-600' }}" style="width: {{ $sub->progress }}%"></div>
                                        </div>
                                    </div>

                                    {{-- Quick Update Dropdown --}}
                                    <div class="flex items-center gap-1 shrink-0">
                                        <form action="{{ route('sub-kegiatan.progress', $sub->id) }}" method="POST" class="flex items-center">
                                            @csrf
                                            <select name="progress" onchange="this.form.submit()" class="text-[11px] py-1 px-1.5 rounded-lg border border-gray-200 bg-white text-gray-700 font-bold focus:ring-1 focus:ring-blue-500">
                                                <option value="0" {{ $sub->progress == 0 ? 'selected' : '' }}>0%</option>
                                                <option value="25" {{ $sub->progress == 25 ? 'selected' : '' }}>25%</option>
                                                <option value="50" {{ $sub->progress == 50 ? 'selected' : '' }}>50%</option>
                                                <option value="75" {{ $sub->progress == 75 ? 'selected' : '' }}>75%</option>
                                                <option value="100" {{ $sub->progress == 100 ? 'selected' : '' }}>100%</option>
                                            </select>
                                        </form>

                                        @if(!$task->is_pst)
                                            {{-- Delete Sub Button --}}
                                            <form action="{{ route('sub-kegiatan.destroy', $sub->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus sub kegiatan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1 rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus Sub Kegiatan">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>

                            </div>
                        @endforeach
                    </div>
                @else
                    {{-- Empty State --}}
                    <div class="p-8 sm:p-12 text-center rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50/50 space-y-4">
                        <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-500 flex items-center justify-center mx-auto shadow-xs">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="max-w-sm mx-auto space-y-1">
                            <h4 class="text-sm font-bold text-gray-800">Belum Ada Sub Kegiatan</h4>
                            <p class="text-xs text-gray-500">Pecah kegiatan utama ini menjadi beberapa sub kegiatan terstruktur agar progres dan tanggung jawab tim lebih terpantau.</p>
                        </div>
                        <x-button 
                            variant="primary" 
                            size="sm"
                            @click="modalTambahSub = true"
                            icon='<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>'>
                            Buat Sub Kegiatan Pertama
                        </x-button>
                    </div>
                @endif
            </x-card>

            {{-- INFORMASI LENGKAP & DASAR PELAKSANAAN --}}
            <x-card 
                title="Informasi & Dasar Pelaksanaan" 
                tag="Administrasi">
                
                <div class="bg-gray-50/70 rounded-xl border border-gray-200/80 divide-y divide-gray-200/70 text-xs">
                    <div class="p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                        <span class="font-semibold text-gray-500 w-44 shrink-0">Nama Kegiatan</span>
                        <span class="font-bold text-gray-900 sm:text-right">{{ $task->text }}</span>
                    </div>

                    <div class="p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                        <span class="font-semibold text-gray-500 w-44 shrink-0">Tim Pengampu</span>
                        <span class="font-bold text-blue-700 sm:text-right">{{ $task->tim ?? '-' }}</span>
                    </div>

                    @if(!$task->is_pst && !empty($task->agenda) && !str_starts_with($task->agenda, 'Pelayanan Statistik Terpadu'))
                    <div class="p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-start justify-between gap-1.5">
                        <span class="font-semibold text-gray-500 w-44 shrink-0">Perihal / Agenda</span>
                        <span class="font-medium text-gray-800 sm:text-right max-w-lg leading-relaxed">{{ $task->agenda }}</span>
                    </div>
                    @endif

                    <div class="p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                        <span class="font-semibold text-gray-500 w-44 shrink-0">No. Surat / Dasar Dokumen</span>
                        <div class="flex items-center gap-2 sm:justify-end">
                            <span class="font-bold text-gray-900">{{ $task->surat ?? '-' }}</span>
                            @if(!empty($task->surat) && file_exists(public_path('documents/' . $task->surat)))
                                <a href="{{ asset('documents/' . $task->surat) }}" target="_blank" class="text-blue-600 hover:text-blue-800 text-[11px] font-bold underline inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    Lihat File
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                        <span class="font-semibold text-gray-500 w-44 shrink-0">Periode Tanggal Pelaksanaan</span>
                        <span class="font-bold text-gray-900 sm:text-right">{{ $startFormatted }} &rarr; {{ $endFormatted }}</span>
                    </div>
                </div>
            </x-card>

        </div>

        {{-- =====================================================================
            RIGHT COLUMN: WILAYAH, PJ, & TIM PELAKSANA (Width: 5 cols on lg)
        ====================================================================== --}}
        <div class="lg:col-span-5 space-y-6">

            {{-- 1. WILAYAH PELAKSANAAN KEGIATAN --}}
            <x-card 
                title="Cakupan Wilayah Kegiatan" 
                subtitle="Lokasi kabupaten/kota pelaksanaan di Sulawesi Tenggara"
                tag="Wilayah">
                
                @php
                    $wilayahList = $task->wilayah_list;
                @endphp

                <div class="space-y-3">
                    @if(!empty($wilayahList) && count($wilayahList) > 0)
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-semibold text-gray-500">Daftar Wilayah Terpilih:</span>
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100">
                                {{ count($wilayahList) }} WILAYAH
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($wilayahList as $w)
                                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 border border-blue-200/80 font-bold text-xs shadow-2xs">
                                    <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span>{{ $w }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-100 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-gray-800">Provinsi Sulawesi Tenggara</p>
                                <p class="text-[11px] text-gray-500">Seluruh Wilayah / Kantor BPS Provinsi</p>
                            </div>
                        </div>
                    @endif
                </div>
            </x-card>

            {{-- 2. PETUGAS PST ATAU PENANGGUNG JAWAB (PJ) --}}
            @if($task->is_pst)
                @php
                    $petugasPstList = $task->penugasans;
                @endphp
                <x-card 
                    title="Petugas Pelayanan Statistik Terpadu (PST)" 
                    tag="Petugas">
                    
                    <x-slot name="action">
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100">
                            {{ $petugasPstList->count() ?: 1 }} PETUGAS
                        </span>
                    </x-slot>

                    <div class="space-y-3">
                        {{-- Tombol Toggle Buka/Tutup Seluruh Petugas --}}
                        <div>
                            <button type="button" 
                                    @click="openDropdownPetugas = !openDropdownPetugas"
                                    class="w-full flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-blue-50/40 border border-slate-200/80 text-xs font-bold text-slate-700 hover:text-blue-700 hover:border-blue-200 transition">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    <span x-text="openDropdownPetugas ? 'Tutup Daftar Petugas' : 'Buka Seluruh Petugas ({{ $petugasPstList->count() }})'"></span>
                                </span>
                                <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="openDropdownPetugas ? 'rotate-180 text-blue-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </div>

                        {{-- Tampilan Seluruh Petugas saat Dibuka --}}
                        <div class="space-y-2 pt-1" 
                             x-show="openDropdownPetugas"
                             x-cloak>
                            @forelse($petugasPstList as $p)
                                @php
                                    $pStatus = $p->status_kehadiran ?: 'Belum Konfirmasi';
                                    $isThisOfficer = \App\Support\SsoAuth::check() && (
                                        (!empty(\App\Support\SsoAuth::user()->niplama) && \App\Support\SsoAuth::user()->niplama === $p->niplama) ||
                                        (!empty(\App\Support\SsoAuth::user()->nipbaru) && \App\Support\SsoAuth::user()->nipbaru === $p->niplama) ||
                                        (strcasecmp(trim(\App\Support\SsoAuth::user()->nama_lengkap ?? ''), trim($p->peserta ?? '')) === 0)
                                    );
                                    $canChangeThis = \App\Support\SsoAuth::check() && (
                                        \App\Support\SsoAuth::user()->isAdmin() || 
                                        $isThisOfficer || 
                                        (strcasecmp(\App\Support\SsoAuth::user()->nama_lengkap ?? '', $task->penanggung_jawab ?? '') === 0)
                                    );
                                @endphp
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-blue-50/20 transition">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-black text-xs shadow-xs shrink-0">
                                            {{ strtoupper(substr($p->peserta ?? 'P', 0, 1)) }}
                                        </div>
                                        <div class="space-y-0.5 min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <h4 class="font-bold text-slate-900 text-xs truncate">{{ $p->peserta }}</h4>
                                                @if($isThisOfficer)
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-blue-100 text-blue-700">Anda</span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-slate-500 font-medium truncate">
                                                @if(!empty($p->niplama) && $p->niplama !== '-')
                                                    NIP: {{ $p->niplama }} &bull; 
                                                @endif
                                                <span class="text-indigo-600 font-semibold">{{ $p->keterangan ?: 'Petugas PST' }}</span>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        {{-- Status Badge dengan Warna Semantik Status --}}
                                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $getStatusBadgeClass($pStatus) }}">
                                            {{ strtoupper($pStatus) }}
                                        </span>

                                        {{-- Dropdown untuk ubah status jika berhak --}}
                                        @if($canChangeThis)
                                            <form action="{{ route('pst.konfirmasi_kehadiran') }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="penugasan_id" value="{{ $p->id }}">
                                                <select name="status_kehadiran" onchange="this.form.submit()" class="text-[10px] font-bold py-1 px-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 cursor-pointer focus:ring-1 focus:ring-indigo-500" title="Ubah status kehadiran">
                                                    <option value="" disabled selected>Ubah</option>
                                                    <option value="Hadir" {{ $pStatus === 'Hadir' ? 'selected' : '' }}>Hadir</option>
                                                    <option value="Tidak Hadir" {{ $pStatus === 'Tidak Hadir' ? 'selected' : '' }}>Tidak Hadir</option>
                                                    <option value="Ada Kegiatan Lain" {{ ($pStatus === 'Ada Kegiatan Lain' || $pStatus === 'Sedang Ada Kegiatan Lain') ? 'selected' : '' }}>Ada Kegiatan Lain</option>
                                                </select>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-3 text-center text-slate-400 text-xs">
                                    <p>Tidak ada petugas PST yang tercatat.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </x-card>
            @else
                <x-card 
                    title="Penanggung Jawab Kegiatan" 
                    subtitle="Koordinator utama pelaksanaan kegiatan"
                    tag="PJ">
                    
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-xl bg-blue-600 text-white flex items-center justify-center font-black text-base shadow-xs">
                                {{ strtoupper(substr($pjNama, 0, 1)) }}
                            </div>
                            <div class="space-y-0.5 min-w-0">
                                <h4 class="font-bold text-slate-900 text-sm truncate">{{ $pjNama }}</h4>
                                <p class="text-xs text-slate-500 font-medium truncate">{{ $task->tim ?? 'Penanggung Jawab' }}</p>
                            </div>
                        </div>
                    </div>
                </x-card>

                {{-- 3. ANGGOTA TIM PELAKSANA --}}
                <x-card 
                    title="Anggota Tim yang Ditugaskan" 
                    subtitle="Daftar pegawai yang terlibat dalam kegiatan ini"
                    tag="Tim">
                    
                    <x-slot name="action">
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100">
                            {{ $assignedUsers->count() }} ANGGOTA
                        </span>
                    </x-slot>

                    <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                        @forelse($assignedUsers as $usr)
                            <div class="p-2.5 rounded-xl bg-slate-50/70 hover:bg-slate-50 border border-slate-100 transition flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($usr->nama_lengkap ?? ($usr->username ?? 'U'), 0, 1)) }}
                                    </div>
                                    <p class="text-xs font-semibold text-slate-800 truncate">{{ $usr->nama_lengkap ?? $usr->username }}</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100">
                                    DITUGASKAN
                                </span>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400 text-xs">
                                <p>Tidak ada anggota tambahan yang tercatat di penugasan.</p>
                            </div>
                        @endforelse
                    </div>
                </x-card>
            @endif

        </div>

    </div>

    {{-- =========================================================================
        4. MODAL TAMBAH SUB KEGIATAN
    ========================================================================== --}}
    <div x-show="modalTambahSub" 
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
        <div class="bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden my-8"
             @click.away="modalTambahSub = false">
            
            {{-- Modal Header --}}
            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/60">
                <div>
                    <h3 class="font-black text-gray-900 text-base">Tambah Sub Kegiatan Baru</h3>
                    <p class="text-xs text-gray-500">Untuk Kegiatan: <span class="font-bold text-blue-600">{{ $task->text }}</span></p>
                </div>
                <button type="button" @click="modalTambahSub = false" class="text-gray-400 hover:text-gray-600 text-2xl font-bold">
                    &times;
                </button>
            </div>

            {{-- Modal Body Form --}}
            <form action="{{ route('sub-kegiatan.store') }}" method="POST" class="p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                <input type="hidden" name="task_id" value="{{ $task->id }}">

                {{-- Nama Sub & Tim --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Nama Sub Kegiatan <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_sub" required placeholder="Contoh: Pengumpulan Berkas Lapangan" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Tim / Fungsi
                        </label>
                        <input type="text" name="tim" value="{{ $task->tim }}" placeholder="Nama Tim" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>
                </div>

                {{-- Rentang Waktu (Start & End Date) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-blue-50/40 p-3.5 rounded-2xl border border-blue-100">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Tanggal Mulai
                        </label>
                        <input type="date" name="start_date" value="{{ $task->start_date ?? date('Y-m-d') }}" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs text-gray-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Tanggal Deadline / Selesai <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="end_date" required value="{{ $task->date_akhir ?? date('Y-m-d') }}" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs text-gray-800">
                    </div>
                </div>

                {{-- Info PJ Otomatis --}}
                <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-100 flex items-center gap-2.5 text-xs text-blue-800">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span><strong>{{ $task->is_pst ? 'Petugas Utama' : 'Penanggung Jawab (PJ)' }}:</strong> {{ $task->penanggung_jawab ?? ($task->pemimpin ?? ($task->is_pst ? 'Petugas PST' : 'Ketua Tim / PJ')) }} (Otomatis dari Kegiatan Utama)</span>
                </div>

                {{-- Keterangan --}}
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Keterangan / Deskripsi Sub
                    </label>
                    <textarea name="keterangan" rows="2" placeholder="Catatan teknis pengerjaan atau target capaian..." class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20"></textarea>
                </div>

                {{-- Pemilihan Anggota Tim --}}
                <div class="border-t border-gray-100 pt-3 space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Pilih Anggota Ditugaskan
                        </label>
                        <div class="flex gap-2">
                            <button type="button" onclick="selectAllModalAnggota(true)" class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded">Select All Filter</button>
                            <button type="button" onclick="selectAllModalAnggota(false)" class="text-[10px] font-bold text-gray-500 bg-gray-100 px-2 py-1 rounded">Clear All</button>
                        </div>
                    </div>

                    {{-- Filter & Search inside modal --}}
                    <div class="grid grid-cols-2 gap-2">
                        <select id="modalFilterTim" onchange="filterModalPegawai()" class="text-xs px-2 py-1.5 rounded-lg border border-gray-200">
                            <option value="all">Semua Tim</option>
                            @foreach($masterGroups as $g)
                                <option value="{{ $g->grup }}">{{ $g->grup }}</option>
                            @endforeach
                        </select>
                        <input type="text" id="modalSearchPegawai" onkeyup="filterModalPegawai()" placeholder="Cari nama pegawai..." class="text-xs px-2 py-1.5 rounded-lg border border-gray-200">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 max-h-40 overflow-y-auto" id="modalPegawaiList">
                        @foreach($allUsers as $u)
                            @php
                                $uGroup = '-';
                                foreach($usersByGroup as $gN => $mems) {
                                    if ($mems->contains('niplama', $u->niplama)) { $uGroup = $gN; break; }
                                }
                                $isChecked = $assignedUsers->contains('niplama', $u->niplama) || $assignedUsers->contains('nama_lengkap', $u->nama_lengkap);
                            @endphp
                            <label class="modal-pegawai-card flex items-center gap-2 p-2 rounded-lg bg-white border border-gray-200 text-xs cursor-pointer hover:border-blue-300"
                                   data-group="{{ $uGroup }}"
                                   data-name="{{ strtolower($u->nama_lengkap) }}">
                                <input type="checkbox" name="anggota[]" value="{{ $u->nama_lengkap }}" {{ $isChecked ? 'checked' : '' }} class="modal-anggota-cb rounded text-blue-600">
                                <span class="truncate font-medium text-gray-800">{{ $u->nama_lengkap }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <x-button variant="secondary" size="sm" @click="modalTambahSub = false">
                        Batal
                    </x-button>
                    <x-button variant="primary" size="sm" type="submit">
                        Simpan Sub Kegiatan
                    </x-button>
                </div>
            </form>
        </div>
    </div>
    {{-- =========================================================================
        5. MODAL UPDATE STATUS PELAKSANAAN KEGIATAN
    ========================================================================== --}}
    <div x-show="modalUpdateStatus" 
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
        <div class="bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-lg p-6 space-y-4 my-8"
             @click.away="modalUpdateStatus = false">
            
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
                <button type="button" @click="modalUpdateStatus = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold">
                    &times;
                </button>
            </div>

            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 space-y-1">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Kegiatan</span>
                <h4 class="font-bold text-gray-900 text-xs">{{ $task->text }}</h4>
            </div>

            <form action="{{ route('kegiatan.updateStatus', $task->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                        Pilih Status Pelaksanaan <span class="text-rose-500">*</span>
                    </label>
                    <div class="space-y-2">
                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition hover:bg-emerald-50/50" :class="newStatus === 'Selesai' ? 'bg-emerald-50 border-emerald-300 ring-1 ring-emerald-500' : 'border-gray-200'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="status" value="Selesai" x-model="newStatus" class="text-emerald-600 focus:ring-emerald-500">
                                <div>
                                    <span class="text-xs font-bold text-gray-900 block">Selesai (Tuntas 100%)</span>
                                    <span class="text-[11px] text-gray-500 block">Seluruh target dan sub kegiatan telah tuntas dikerjakan</span>
                                </div>
                            </div>
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                        </label>

                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition hover:bg-blue-50/50" :class="newStatus === 'Sedang Berjalan' ? 'bg-blue-50 border-blue-300 ring-1 ring-blue-500' : 'border-gray-200'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="status" value="Sedang Berjalan" x-model="newStatus" class="text-blue-600 focus:ring-blue-500">
                                <div>
                                    <span class="text-xs font-bold text-gray-900 block">Sedang Berjalan</span>
                                    <span class="text-[11px] text-gray-500 block">Kegiatan aktif berjalan sesuai jadwal dan penugasan</span>
                                </div>
                            </div>
                            <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                        </label>

                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition hover:bg-amber-50/50" :class="newStatus === 'Tertunda' ? 'bg-amber-50 border-amber-300 ring-1 ring-amber-500' : 'border-gray-200'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="status" value="Tertunda" x-model="newStatus" class="text-amber-600 focus:ring-amber-500">
                                <div>
                                    <span class="text-xs font-bold text-gray-900 block">Tertunda (Pending)</span>
                                    <span class="text-[11px] text-gray-500 block">Pelaksanaan ditunda sementara waktu dengan alasan khusus</span>
                                </div>
                            </div>
                            <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                        </label>

                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition hover:bg-rose-50/50" :class="newStatus === 'Tidak Berjalan' ? 'bg-rose-50 border-rose-300 ring-1 ring-rose-500' : 'border-gray-200'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="status" value="Tidak Berjalan" x-model="newStatus" class="text-rose-600 focus:ring-rose-500">
                                <div>
                                    <span class="text-xs font-bold text-gray-900 block">Tidak Berjalan / Dibatalkan</span>
                                    <span class="text-[11px] text-gray-500 block">Kegiatan tidak dapat dilaksanakan atau dibatalkan</span>
                                </div>
                            </div>
                            <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                        </label>
                    </div>
                </div>

                <div x-show="newStatus === 'Tertunda' || newStatus === 'Tidak Berjalan'" x-cloak class="space-y-1">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                        Alasan / Catatan Status <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="alasan_status" x-model="alasanStatus" rows="2" placeholder="Contoh: Menunggu pencairan anggaran DIPA / Pergeseran jadwal lapangan..." class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                    <button type="button" @click="modalUpdateStatus = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl text-xs transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs transition shadow-xs">
                        Simpan Perubahan Status
                    </button>
                </div>
            </form>

        </div>
    </div>

</div>

<script>
function selectAllModalAnggota(checked) {
    document.querySelectorAll('.modal-pegawai-card').forEach(card => {
        if (card.style.display !== 'none') {
            const cb = card.querySelector('.modal-anggota-cb');
            if (cb) cb.checked = checked;
        }
    });
}

function filterModalPegawai() {
    const group = document.getElementById('modalFilterTim').value;
    const search = document.getElementById('modalSearchPegawai').value.toLowerCase().trim();

    document.querySelectorAll('.modal-pegawai-card').forEach(card => {
        const cGroup = card.getAttribute('data-group');
        const cName = card.getAttribute('data-name');

        const matchG = (group === 'all' || cGroup === group);
        const matchS = (!search || cName.includes(search));

        if (matchG && matchS) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}
</script>

@endsection
