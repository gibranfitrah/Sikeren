@extends('layouts.app')

@section('title', 'QR Code Kehadiran Petugas PST - SIKEREN')
@section('header_title', 'QR Code Kehadiran Petugas PST')

@section('content')
@php
    $myStatusNorm = $myDuty
        ? \App\Support\PstRotationHelper::normalizePstStatusLabel($myDuty->status ?? '')
        : 'Belum Mengisi Absen';
    $myNamaAktif = $myDuty
        ? (!empty($myDuty->pengganti_nama) ? $myDuty->pengganti_nama : $myDuty->nama)
        : ($currentUser->nama_lengkap ?? $currentUser->username ?? 'Petugas PST');
    $myJamAbsen = ($myDuty && !empty($myDuty->absen_masuk_at))
        ? \Carbon\Carbon::parse($myDuty->absen_masuk_at)->setTimezone('Asia/Makassar')->format('H:i')
        : null;
@endphp

<div class="max-w-6xl mx-auto space-y-6 pb-10">

    {{-- Header Banner --}}
    <div class="rounded-3xl p-5 sm:p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4"
         style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 55%, #0284c7 100%);">
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-[11px] font-bold border border-white/25">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                {{ $myDuty ? 'Petugas PST Bertugas Hari Ini' : 'Mode Pemantauan (Pimpinan / Madya / Super Admin)' }}
            </span>
            <h2 class="text-xl sm:text-2xl font-black mt-2">QR Code Kehadiran Petugas PST</h2>
            <p class="text-xs sm:text-sm text-blue-100 mt-1">
                Pindai QR Code PST untuk mencatat kehadiran atau pilih status kehadiran piket PST Anda &bull; {{ $todayLabel }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('dashboard') }}" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 text-xs font-bold transition">
                &larr; Dashboard
            </a>
            <a href="{{ route('absen.form') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition shadow-sm">
                Buka Scanner Presensi &rarr;
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 text-xs font-bold transition cursor-pointer">
                Cetak QR PST
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2.5 shadow-2xs">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2.5 shadow-2xs">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <style>
        .pst-qr-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.5rem; align-items: start; }
        @media (min-width: 1024px) { .pst-qr-grid { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); } }
    </style>

    <div class="pst-qr-grid">
        {{-- Kolom Kiri: QR Code Aktif PST --}}
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 flex flex-col items-center text-center space-y-4">
            <div class="w-full flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="text-left">
                    <h3 class="text-sm font-black text-slate-900">QR Code Aktif PST</h3>
                    <p class="text-[11px] text-slate-500">Kode Satker / Organisasi: <strong class="font-mono text-blue-700">{{ $kodeSatker }}</strong></p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold uppercase">
                    Aktif Live
                </span>
            </div>

            <div class="p-5 bg-white rounded-2xl border-2 border-blue-200 shadow-md inline-flex items-center justify-center">
                {!! $qrcodeSvg !!}
            </div>

            <div class="w-full space-y-2">
                <p class="text-[11px] font-semibold text-slate-500">Pindai QR Code di atas dengan Kamera HP / Aplikasi SIKEREN:</p>
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 font-mono text-xs font-bold text-slate-800 break-all">
                    {{ $kodeQrText }}
                </div>
                @if(!empty($qrScanUrl))
                    <a href="{{ $qrScanUrl }}" class="block text-[10.5px] font-mono text-blue-600 hover:underline break-all">
                        {{ $qrScanUrl }}
                    </a>
                @endif
                @if(!empty($qrUpdatedAt))
                    <p class="text-[10px] text-slate-400">Terakhir diperbarui: {{ $qrUpdatedAt }} WITA</p>
                @endif
            </div>

            @if($myDuty)
            <div class="w-full p-3.5 rounded-2xl border text-left text-xs {{ $myStatusNorm === 'Hadir' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' }}">
                <p class="font-extrabold">
                    Status Anda Saat Ini:
                    <span class="underline">{{ $myStatusNorm }}</span>
                    @if($myStatusNorm === 'Hadir' && $myJamAbsen)
                        <span class="font-mono text-[11px]">({{ $myJamAbsen }} WITA)</span>
                    @endif
                </p>
                <p class="text-[11px] mt-1 leading-relaxed opacity-90">
                    @if($myStatusNorm === 'Belum Mengisi Absen')
                        Status awal masih <strong>Belum Mengisi Absen</strong>. Scan QR Code di atas untuk langsung mencatat <strong>Hadir</strong>, atau pilih status kehadiran pada form di samping.
                    @else
                        Anda masih dapat memperbarui status kehadiran (misalnya saat Keluar Dinas atau Keluar Pribadi) melalui form di samping.
                    @endif
                </p>
            </div>
            @endif
        </div>

        {{-- Kolom Kanan: Form Status Kehadiran Petugas + Daftar Petugas Hari Ini --}}
        <div class="space-y-5">

            {{-- KARTU 1: PILIHAN STATUS KEHADIRAN PETUGAS YANG BERTUGAS --}}
            @if($myDuty)
            <div class="bg-white rounded-3xl border border-blue-200 shadow-sm overflow-hidden"
                 x-data="{
                     selectedStatus: @js($myStatusNorm === 'Belum Mengisi Absen' ? 'Hadir' : $myStatusNorm),
                     needsNote() {
                         return ['Tidak Hadir', 'Berhalangan', 'Keluar Dinas', 'Keluar Pribadi'].includes(this.selectedStatus);
                     }
                 }">
                <div class="px-5 py-4 border-b border-blue-100 bg-blue-50/50 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Konfirmasi Kehadiran Piket PST Anda</h3>
                        <p class="text-[11px] text-slate-600 mt-0.5">
                            <strong>{{ $myNamaAktif }}</strong> &bull; Sesi {{ $myDuty->sesi ?: 1 }} ({{ $myDuty->sesi == 2 ? '13:00 - 15:30 WITA' : (\Carbon\Carbon::now('Asia/Makassar')->isFriday() ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA') }})
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-extrabold border {{ $myStatusNorm === 'Hadir' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : ($myStatusNorm === 'Belum Mengisi Absen' ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">
                        {{ $myStatusNorm }}
                    </span>
                </div>

                <form method="POST" action="{{ route('pst.qr.status', $myDuty->id) }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="kode_qr" value="{{ $kodeQrText }}">
                    <input type="hidden" name="status" :value="selectedStatus">

                    <div class="space-y-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">
                            Pilih Status Kehadiran PST:
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            {{-- 1. HADIR --}}
                            <button type="button" @click="selectedStatus = 'Hadir'"
                                    :class="selectedStatus === 'Hadir' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200 text-emerald-900' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'"
                                    class="p-3 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <span class="block text-xs font-extrabold">Hadir</span>
                                    <span class="block text-[10px] opacity-75 truncate">Konfirmasi hadir QR</span>
                                </div>
                            </button>

                            {{-- 2. TIDAK HADIR --}}
                            <button type="button" @click="selectedStatus = 'Tidak Hadir'"
                                    :class="selectedStatus === 'Tidak Hadir' ? 'border-rose-500 bg-rose-50 ring-2 ring-rose-200 text-rose-900' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'"
                                    class="p-3 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <span class="block text-xs font-extrabold">Tidak Hadir</span>
                                    <span class="block text-[10px] opacity-75 truncate">Tidak bertugas</span>
                                </div>
                            </button>

                            {{-- 3. BERHALANGAN --}}
                            <button type="button" @click="selectedStatus = 'Berhalangan'"
                                    :class="selectedStatus === 'Berhalangan' ? 'border-red-500 bg-red-50 ring-2 ring-red-200 text-red-900' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'"
                                    class="p-3 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-red-600 text-white flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <span class="block text-xs font-extrabold">Berhalangan</span>
                                    <span class="block text-[10px] opacity-75 truncate">Izin / cari pengganti</span>
                                </div>
                            </button>

                            {{-- 4. KELUAR DINAS --}}
                            <button type="button" @click="selectedStatus = 'Keluar Dinas'"
                                    :class="selectedStatus === 'Keluar Dinas' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-200 text-blue-900' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'"
                                    class="p-3 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <span class="block text-xs font-extrabold">Keluar Dinas</span>
                                    <span class="block text-[10px] opacity-75 truncate">Tugas luar kantor</span>
                                </div>
                            </button>

                            {{-- 5. KELUAR PRIBADI --}}
                            <button type="button" @click="selectedStatus = 'Keluar Pribadi'"
                                    :class="selectedStatus === 'Keluar Pribadi' ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-200 text-amber-900' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'"
                                    class="p-3 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <span class="block text-xs font-extrabold">Keluar Pribadi</span>
                                    <span class="block text-[10px] opacity-75 truncate">Keperluan pribadi</span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <div x-show="needsNote()" x-cloak>
                        <label for="pstKeterangan" class="block text-xs font-bold text-slate-700 mb-1">
                            Keterangan / Alasan <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="text"
                               id="pstKeterangan"
                               name="keterangan"
                               value="{{ old('keterangan') }}"
                               placeholder="Contoh: Dinas luar ke Dinas Kominfo / Izin keperluan keluarga / Sakit"
                               class="w-full text-xs border border-slate-300 rounded-xl px-3.5 py-2.5 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <p class="text-[11px] text-slate-500">
                            Status terpilih: <strong class="text-slate-900" x-text="selectedStatus"></strong>
                        </p>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-sm transition cursor-pointer inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Simpan Status Kehadiran PST</span>
                        </button>
                    </div>
                </form>
            </div>
            @endif

            {{-- KARTU 2: DAFTAR PETUGAS PST HARI INI --}}
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Petugas PST Bertugas Hari Ini</h3>
                        <p class="text-[11px] text-slate-500">Status kehadiran real-time petugas Sesi 1 &amp; Sesi 2</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 text-xs font-extrabold">
                        {{ $pstToday->count() }} Petugas
                    </span>
                </div>

                <div class="divide-y divide-slate-100 flex-1">
                    @forelse($pstToday as $p)
                        @php
                            $namaTampil = !empty($p->pengganti_nama) ? $p->pengganti_nama : $p->nama;
                            $isFl = \App\Support\PstRotationHelper::isOfficialFrontliner($p->niplama ?? '', $namaTampil);
                            $stLabel = \App\Support\PstRotationHelper::normalizePstStatusLabel($p->status ?? '');
                            $isMineRow = ($myDuty && (int)$myDuty->id === (int)$p->id);
                            $jamHadirRow = !empty($p->absen_masuk_at)
                                ? \Carbon\Carbon::parse($p->absen_masuk_at)->setTimezone('Asia/Makassar')->format('H:i')
                                : null;

                            $badgeClass = 'bg-slate-100 text-slate-600 border-slate-200';
                            if ($stLabel === 'Hadir') {
                                $badgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                            } elseif ($stLabel === 'Tidak Hadir' || $stLabel === 'Berhalangan') {
                                $badgeClass = 'bg-rose-100 text-rose-700 border-rose-200';
                            } elseif ($stLabel === 'Keluar Dinas') {
                                $badgeClass = 'bg-blue-100 text-blue-800 border-blue-200';
                            } elseif ($stLabel === 'Keluar Pribadi') {
                                $badgeClass = 'bg-amber-100 text-amber-800 border-amber-200';
                            } elseif ($stLabel === 'Belum Mengisi Absen') {
                                $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                            }
                        @endphp
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isMineRow ? 'bg-blue-50/40' : 'hover:bg-slate-50/70' }} transition">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ (int)$p->sesi === 2 ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-blue-800' }}">
                                        Sesi {{ $p->sesi ?: 1 }}
                                    </span>
                                    <span class="text-xs font-black text-slate-900">{{ $namaTampil }}</span>
                                    @if($isFl)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-purple-600 text-white uppercase">Frontliner</span>
                                    @endif
                                    @if($isMineRow)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-blue-600 text-white uppercase">Anda</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    @if(!empty($p->pengganti_nama))
                                        Menggantikan: <strong>{{ $p->nama }}</strong> &bull;
                                    @endif
                                    Jam: {{ $p->sesi == 2 ? '13:00 - 15:30 WITA' : (\Carbon\Carbon::now('Asia/Makassar')->isFriday() ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA') }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border text-[11px] font-bold {{ $badgeClass }}">
                                    @if($stLabel === 'Hadir')
                                        &#10003; Hadir{{ $jamHadirRow ? ' (' . $jamHadirRow . ')' : '' }}
                                    @else
                                        {{ $stLabel }}
                                    @endif
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-400">
                            Tidak ada jadwal petugas PST untuk hari ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Auto-refresh halaman jika QR Code lama di tabel kode_qr berubah
    (function () {
        let lastQrId = @json($kodeQrId);
        setInterval(function () {
            fetch('{{ route("qr.check") }}', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(d => {
                    if (d && d.id && lastQrId && Number(d.id) !== Number(lastQrId)) {
                        window.location.reload();
                    }
                })
                .catch(() => {});
        }, 15000);
    })();
</script>
@endsection
