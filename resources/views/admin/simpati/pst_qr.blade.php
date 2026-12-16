@extends('layouts.app')

@section('title', 'QR Code Kehadiran PST - SIKEREN')
@section('header_title', 'QR Code Kehadiran PST')

@section('content')
<div class="max-w-6xl mx-auto space-y-6 pb-10">

    {{-- Header Banner --}}
    <div class="rounded-3xl p-5 sm:p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4"
         style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 55%, #0284c7 100%);">
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-[11px] font-bold border border-white/25">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                QR Code Lama SIKEREN (kode_qr)
            </span>
            <h2 class="text-xl sm:text-2xl font-black mt-2">QR Code Kehadiran Petugas PST</h2>
            <p class="text-xs sm:text-sm text-blue-100 mt-1">
                Menggunakan kembali QR Code lama SIKEREN untuk pemindaian kehadiran petugas Pelayanan Statistik Terpadu (PST) &bull; {{ $todayLabel }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('absen.form') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition shadow-sm">
                Buka Scanner Presensi &rarr;
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 text-xs font-bold transition cursor-pointer">
                Cetak QR PST
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
            {{ session('error') }}
        </div>
    @endif

    <style>
        .pst-qr-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.5rem; align-items: start; }
        @media (min-width: 1024px) { .pst-qr-grid { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); } }
    </style>

    <div class="pst-qr-grid">
        {{-- Kolom Kiri: QR Code Lama SIKEREN --}}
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
                <p class="text-[11px] font-semibold text-slate-500">Kode QR Lama Aktif (Scan langsung pakai Kamera HP):</p>
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 font-mono text-xs font-bold text-slate-800 break-all">
                    {{ $kodeQrText }}
                </div>
                @if(!empty($qrScanUrl))
                    <a href="{{ $qrScanUrl }}" class="block text-[10.5px] font-mono text-blue-600 hover:underline break-all">
                        {{ $qrScanUrl }}
                    </a>
                @endif
                @if(!empty($qrUpdatedAt))
                    <p class="text-[10.5px] text-slate-400">Terakhir diperbarui: {{ $qrUpdatedAt }} WITA</p>
                @endif
            </div>

            <div class="w-full pt-2 border-t border-slate-100 flex flex-col sm:flex-row gap-2">
                <a href="{{ $qrScanUrl ?? route('simpati.pst.scan', ['qr' => $kodeQrText]) }}"
                   class="flex-1 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition text-center shadow-xs">
                    Check-in PST Sekarang
                </a>
                <a href="{{ route('qr') }}"
                   class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition text-center">
                    Halaman QR Lama
                </a>
            </div>
        </div>

        {{-- Kolom Kanan: Daftar Petugas PST Hari Ini & Status Kehadiran --}}
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-black text-slate-900">Petugas PST Bertugas Hari Ini</h3>
                    <p class="text-[11px] text-slate-500">Pindai QR Code lama di samping atau konfirmasi langsung kehadiran Sesi 1 &amp; Sesi 2</p>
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
                        $stLower = strtolower((string) ($p->status ?? ''));
                        $isHadir = in_array($stLower, ['hadir', 'selesai'], true);
                    @endphp
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ (int)$p->sesi === 2 ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-blue-800' }}">
                                    Sesi {{ $p->sesi ?: 1 }}
                                </span>
                                <span class="text-xs font-black text-slate-900">{{ $namaTampil }}</span>
                                @if($isFl)
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-purple-600 text-white uppercase">Frontliner</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                @if(!empty($p->pengganti_nama))
                                    Menggantikan: <strong>{{ $p->nama }}</strong> &bull;
                                @endif
                                Jam: {{ $p->sesi == 2 ? '13:00 - 15:30 WITA' : '08:00 - 12:00 WITA' }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($isHadir)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold">
                                    &#10003; Hadir
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-semibold">
                                    {{ $p->status ?: 'Terjadwal' }}
                                </span>
                                @if($canCheckinAll || ($currentUser && ($currentUser->matchesPersonIdentifier($namaTampil) || (!empty($p->niplama) && $currentUser->niplama === $p->niplama))))
                                    <form method="POST" action="{{ route('simpati.pst.qr.checkin', $p->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="kode_qr" value="{{ $kodeQrText }}">
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition cursor-pointer shadow-2xs">
                                            Catat Hadir
                                        </button>
                                    </form>
                                @endif
                            @endif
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

<script>
    // Auto-refresh halaman jika QR Code lama di tabel kode_qr berubah (sama seperti mekanisme QR lama SIKEREN)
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
