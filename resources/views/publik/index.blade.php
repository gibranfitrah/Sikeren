<!DOCTYPE html>
<html lang="id">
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('build/assets/app-Cp0dssrh.css') }}">

    <style>
        body { font-family: 'Inter', sans-serif; }

        /* Explicit responsive grids agar layout selalu lebar & proporsional di semua ukuran layar */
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

        .pub-grid-top,
        .pub-grid-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.25rem;
            align-items: stretch;
        }
        @media (min-width: 1024px) {
            .pub-grid-top { grid-template-columns: minmax(0, 8fr) minmax(0, 4fr); }
            .pub-grid-main { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); }
        }

        .pub-grid-2 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
        }
        @media (min-width: 768px) {
            .pub-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        .pub-kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (min-width: 640px) {
            .pub-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }

        .pub-cs-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.625rem;
        }
        @media (min-width: 640px) {
            .pub-cs-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (min-width: 1024px) {
            .pub-cs-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">

    @php
        $todayDc = $dressCode['today'] ?? (is_array($dressCode) ? $dressCode : []);
        $dcHari = $todayDc['hari'] ?? $nowWita->copy()->locale('id')->translatedFormat('l');
        $dcAtasan = $todayDc['atasan'] ?? 'Pakaian Dinas Harian';
        $dcBawahan = $todayDc['bawahan'] ?? 'Celana / Rok Rapi';
        $dcDeskripsi = $todayDc['deskripsi'] ?? ($todayDc['catatan'] ?? '');
        $dcAtasanHex = $todayDc['atasan_hex'] ?? '#1e3a8a';
        $dcBawahanHex = $todayDc['bawahan_hex'] ?? '#0f172a';
    @endphp

    {{-- TOP NAVBAR PUBLIK --}}
    <header class="sticky top-0 z-30 text-white shadow-lg" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #1d4ed8 100%);">
        <div class="pub-container py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-white/15 border border-white/25 p-1.5 flex items-center justify-center shrink-0">
                    <img src="{{ asset('assets/img/logo-sikeren-k-white.png') }}?v=4" alt="Logo K siKeren" class="w-full h-full object-contain drop-shadow-sm" onerror="this.style.display='none'">
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <img src="{{ asset('assets/img/logo-sikeren-white.png') }}?v=4" alt="siKeren" class="h-7 w-auto object-contain select-none">
                        <span class="text-sm sm:text-base font-extrabold tracking-tight text-blue-100 leading-tight">&mdash; Informasi Publik</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-400/20 text-emerald-200 border border-emerald-300/30 text-[10px] font-extrabold uppercase">Live</span>
                    </div>
                    <p class="text-[11px] text-blue-100 font-medium mt-0.5">Badan Pusat Statistik Provinsi Sulawesi Tenggara</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <div class="text-xs font-bold text-white">{{ $todayLabel }}</div>
                    <div class="text-xs font-mono font-extrabold text-blue-200" id="publicClockWita">{{ $nowWita->format('H:i:s') }} WITA</div>
                </div>
                <a href="{{ route('login') }}"
                   class="px-4 py-2 rounded-xl bg-white text-blue-900 hover:bg-blue-50 text-xs font-extrabold shadow-sm transition inline-flex items-center gap-1.5 shrink-0">
                    <span>Masuk Pegawai (SSO)</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </header>

    {{-- KONTEN UTAMA --}}
    <main class="pub-container py-6 space-y-6 flex-1">

        {{-- 1. BARIS ATAS: BANNER SAMBUTAN & PAKAIAN DINAS HARI INI --}}
        <div class="pub-grid-top">
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[10.5px] font-extrabold uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse"></span>
                        Layanan Terbuka Tanpa Login
                    </span>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 mt-2.5 leading-snug">
                        Selamat Datang di BPS Provinsi Sulawesi Tenggara
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                        Pantau informasi layanan harian secara transparan: jadwal petugas Pelayanan Statistik Terpadu (PST), PPID, keamanan kantor (Satpam), agenda kegiatan &amp; rapat, serta ketersediaan ruangan pertemuan hari ini.
                    </p>
                </div>
                <div class="pub-kpi-grid pt-1">
                    <div class="p-3.5 rounded-2xl bg-blue-50/70 border border-blue-100">
                        <span class="text-[10px] font-bold text-blue-600 uppercase">Petugas PST</span>
                        <p class="text-lg font-black text-blue-950 mt-0.5">{{ $pstSesi1->count() + $pstSesi2->count() }} Org</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-100">
                        <span class="text-[10px] font-bold text-indigo-600 uppercase">Petugas PPID</span>
                        <p class="text-lg font-black text-indigo-950 mt-0.5">{{ ($ppidSesi1 ? 1 : 0) + ($ppidSesi2 ? 1 : 0) }} Org</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-100">
                        <span class="text-[10px] font-bold text-amber-700 uppercase">Satpam Jaga</span>
                        <p class="text-lg font-black text-amber-950 mt-0.5">{{ $satpamShift1->count() + $satpamShift2->count() }} Org</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                        <span class="text-[10px] font-bold text-emerald-700 uppercase">Agenda Hari Ini</span>
                        <p class="text-lg font-black text-emerald-950 mt-0.5">{{ $agendaHariIni->count() }}</p>
                    </div>
                </div>
            </div>

            {{-- Pakaian Dinas Hari Ini --}}
            <div class="rounded-3xl shadow-sm p-5 sm:p-6 flex flex-col justify-between text-white border border-blue-500/30"
                 style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 60%, #2563eb 100%);">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/15">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-200">Info Kedinasan</span>
                        <h3 class="text-sm font-black text-white">Pakaian Dinas Hari Ini</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-white/15 border border-white/25 text-white text-[10.5px] font-extrabold">
                        {{ $dcHari }}
                    </span>
                </div>
                <div class="py-3.5 space-y-3">
                    <div class="pub-grid-2" style="gap: 0.625rem;">
                        <div class="p-3 rounded-2xl bg-white/10 border border-white/20">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="w-3 h-3 rounded-full border border-white/60 shrink-0" style="background-color: {{ $dcAtasanHex }};"></span>
                                <span class="text-[10px] font-bold text-blue-100 uppercase">Atasan</span>
                            </div>
                            <span class="text-xs font-extrabold text-white block leading-snug">{{ $dcAtasan }}</span>
                        </div>
                        <div class="p-3 rounded-2xl bg-white/10 border border-white/20">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="w-3 h-3 rounded-full border border-white/60 shrink-0" style="background-color: {{ $dcBawahanHex }};"></span>
                                <span class="text-[10px] font-bold text-blue-100 uppercase">Bawahan</span>
                            </div>
                            <span class="text-xs font-extrabold text-white block leading-snug">{{ $dcBawahan }}</span>
                        </div>
                    </div>
                    @if(!empty($dcDeskripsi))
                        <p class="text-[11px] text-blue-100 leading-relaxed">{{ $dcDeskripsi }}</p>
                    @endif
                </div>
                <div class="pt-2.5 border-t border-white/15 text-[10.5px] text-blue-100/90">
                    Jam Layanan PST: Senin&ndash;Jumat 08:00&ndash;15:30 WITA
                </div>
            </div>
        </div>

        {{-- 2. PETUGAS PELAYANAN PUBLIK HARI INI (PST, PPID, SATPAM, CS) --}}
        <div class="pub-grid-main">
            {{-- Kiri: Petugas Layanan PST & PPID --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Petugas Pelayanan Publik (PST &amp; PPID)</h3>
                        <p class="text-xs text-slate-500">Daftar petugas yang melayani pengunjung hari ini ({{ $todayLabel }})</p>
                    </div>
                </div>

                <div class="pub-grid-2">
                    {{-- Sesi 1 --}}
                    <div class="rounded-2xl border border-blue-200/80 bg-blue-50/30 p-4 space-y-3 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between border-b border-blue-100 pb-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-blue-600 text-white text-[10.5px] font-extrabold uppercase">Sesi 1 (Pagi)</span>
                                <span class="text-[11px] font-mono font-bold text-blue-800">{{ $nowWita->isFriday() ? '08:00–11:30' : '08:00–12:00' }} WITA</span>
                            </div>
                            <div class="space-y-2">
                                @forelse($pstSesi1 as $p)
                                    <div class="p-2.5 rounded-xl bg-white border {{ $p->is_frontliner ? 'border-purple-200 bg-purple-50/40' : 'border-slate-200' }} flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-xs font-extrabold text-slate-900 truncate">{{ $p->display_nama }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $p->is_frontliner ? 'Frontliner PST' : 'Petugas Layanan PST' }}</p>
                                        </div>
                                        @if($p->is_frontliner)
                                            <span class="px-1.5 py-0.5 rounded bg-purple-600 text-white text-[9px] font-extrabold uppercase shrink-0">Frontliner</span>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic text-center py-3">Belum ada jadwal Sesi 1</p>
                                @endforelse
                            </div>
                        </div>
                        <div class="pt-2.5 border-t border-indigo-100">
                            <span class="text-[10px] font-extrabold text-indigo-700 uppercase block mb-1">Petugas PPID (Sesi 1)</span>
                            <div class="p-2.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-xs font-bold text-indigo-950">
                                {{ $ppidSesi1 ? (!empty($ppidSesi1->pengganti_nama) ? $ppidSesi1->pengganti_nama : $ppidSesi1->nama) : 'Tidak ada jadwal' }}
                            </div>
                        </div>
                    </div>

                    {{-- Sesi 2 --}}
                    <div class="rounded-2xl border border-indigo-200/80 bg-indigo-50/25 p-4 space-y-3 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between border-b border-indigo-100 pb-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-indigo-600 text-white text-[10.5px] font-extrabold uppercase">Sesi 2 (Siang)</span>
                                <span class="text-[11px] font-mono font-bold text-indigo-800">13:00–15:30 WITA</span>
                            </div>
                            <div class="space-y-2">
                                @forelse($pstSesi2 as $p)
                                    <div class="p-2.5 rounded-xl bg-white border {{ $p->is_frontliner ? 'border-purple-200 bg-purple-50/40' : 'border-slate-200' }} flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-xs font-extrabold text-slate-900 truncate">{{ $p->display_nama }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $p->is_frontliner ? 'Frontliner PST' : 'Petugas Layanan PST' }}</p>
                                        </div>
                                        @if($p->is_frontliner)
                                            <span class="px-1.5 py-0.5 rounded bg-purple-600 text-white text-[9px] font-extrabold uppercase shrink-0">Frontliner</span>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic text-center py-3">Belum ada jadwal Sesi 2</p>
                                @endforelse
                            </div>
                        </div>
                        <div class="pt-2.5 border-t border-indigo-100">
                            <span class="text-[10px] font-extrabold text-indigo-700 uppercase block mb-1">Petugas PPID (Sesi 2)</span>
                            <div class="p-2.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-xs font-bold text-indigo-950">
                                {{ $ppidSesi2 ? (!empty($ppidSesi2->pengganti_nama) ? $ppidSesi2->pengganti_nama : $ppidSesi2->nama) : 'Tidak ada jadwal' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kanan: Satpam (3 Petugas/Shift, cutoff 08:00) & CS --}}
            <div class="space-y-5 flex flex-col">
                <div class="bg-white rounded-3xl border border-amber-200/80 shadow-xs p-5 space-y-3">
                    <div class="border-b border-amber-100 pb-2.5">
                        <h3 class="text-sm font-black text-slate-900">Petugas Keamanan / Satpam (3 Petugas / Shift)</h3>
                        <p class="text-[11px] text-slate-500">Pergantian hari tugas pukul 08:00 WITA &bull; Periode {{ $satpamOpLabel }}</p>
                    </div>
                    <div class="pub-grid-2" style="gap: 0.75rem;">
                        <div class="p-3 rounded-2xl bg-amber-50/60 border border-amber-200 space-y-1.5">
                            <div class="flex items-center justify-between text-[10px] font-extrabold text-amber-900 pb-1 border-b border-amber-200/60">
                                <span>SHIFT 1</span>
                                <span class="font-mono">08:00–20:00</span>
                            </div>
                            @forelse($satpamShift1 as $s1)
                                <p class="text-xs font-bold text-slate-800">&bull; {{ $s1->nama }}</p>
                            @empty
                                <p class="text-[11px] text-slate-400 italic">-</p>
                            @endforelse
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-100/80 border border-slate-200 space-y-1.5">
                            <div class="flex items-center justify-between text-[10px] font-extrabold text-slate-800 pb-1 border-b border-slate-200">
                                <span>SHIFT 2</span>
                                <span class="font-mono">20:00–08:00</span>
                            </div>
                            @forelse($satpamShift2 as $s2)
                                <p class="text-xs font-bold text-slate-800">&bull; {{ $s2->nama }}</p>
                            @empty
                                <p class="text-[11px] text-slate-400 italic">-</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-emerald-200/80 shadow-xs p-5 space-y-3 flex-1">
                    <div class="border-b border-emerald-100 pb-2">
                        <h3 class="text-sm font-black text-slate-900">Petugas Cleaning Service (Standby Area)</h3>
                    </div>
                    <div class="pub-cs-grid">
                        @foreach($csRoster as $cs)
                            <div class="p-2.5 rounded-xl bg-emerald-50/40 border border-emerald-100">
                                <span class="text-[9.5px] font-extrabold uppercase text-emerald-700 block">{{ $cs->area }}</span>
                                <span class="text-xs font-bold text-slate-800">{{ $cs->officer->nama ?? '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. AGENDA KEGIATAN & STATUS RUANGAN HARI INI --}}
        <div class="pub-grid-main">
            {{-- Agenda Hari Ini & Mendatang --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Agenda &amp; Kegiatan BPS Sultra</h3>
                        <p class="text-xs text-slate-500">Jadwal kegiatan dan rapat hari ini serta 7 hari mendatang</p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @forelse($agendaHariIni as $ag)
                        @php $isR = strtolower((string)($ag->jenis ?? '')) === 'rapat'; @endphp
                        <div class="p-3.5 rounded-2xl border {{ $isR ? 'border-indigo-200 bg-indigo-50/40' : 'border-blue-200 bg-blue-50/30' }} flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <span class="px-2 py-0.5 rounded text-[9.5px] font-extrabold uppercase {{ $isR ? 'bg-indigo-600 text-white' : 'bg-blue-600 text-white' }}">{{ $ag->jenis ?: 'Kegiatan' }}</span>
                                    <span class="text-[10.5px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded">Hari Ini</span>
                                </div>
                                <p class="text-xs sm:text-sm font-bold text-slate-900">{{ $ag->text }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">&#128205; {{ $ag->tempat ?: 'Kantor BPS Prov. Sultra' }}{{ !empty($ag->tim) ? ' • ' . $ag->tim : '' }}</p>
                            </div>
                            <span class="text-xs font-mono font-bold text-slate-700 shrink-0 bg-white px-2.5 py-1 rounded-xl border border-slate-200">
                                {{ $ag->start_jam ? substr($ag->start_jam, 0, 5) : '08:00' }} WITA
                            </span>
                        </div>
                    @empty
                        <div class="p-6 text-center rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-400">
                            Belum ada jadwal kegiatan atau rapat tercatat untuk hari ini.
                        </div>
                    @endforelse
                </div>

                @if($agendaMendatang->isNotEmpty())
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <h4 class="text-xs font-extrabold text-slate-500 uppercase tracking-wider">Agenda Mendatang (7 Hari ke Depan)</h4>
                        <div class="divide-y divide-slate-100">
                            @foreach($agendaMendatang as $up)
                                <div class="py-2 flex items-center justify-between gap-3 text-xs">
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-800 block truncate">{{ $up->text }}</span>
                                        <span class="text-[10.5px] text-slate-500">{{ $up->tempat ?: 'Kantor BPS Prov. Sultra' }}</span>
                                    </div>
                                    <span class="text-[11px] font-mono font-semibold text-blue-700 shrink-0">
                                        {{ \Carbon\Carbon::parse($up->start_date)->locale('id')->translatedFormat('d M') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Status Ruangan Rapat Hari Ini --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-base font-black text-slate-900">Status Ruangan Pertemuan</h3>
                    <p class="text-xs text-slate-500">Pemantauan jadwal pemakaian ruangan hari ini</p>
                </div>

                <div class="space-y-3">
                    @foreach($ruanganStatus as $rs)
                        <div class="p-3.5 rounded-2xl border {{ $rs->is_in_use ? 'border-rose-200 bg-rose-50/40' : ($rs->bookings->isNotEmpty() ? 'border-amber-200 bg-amber-50/30' : 'border-emerald-200 bg-emerald-50/30') }}">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-black text-slate-900">{{ $rs->name }}</p>
                                    <p class="text-[10.5px] text-slate-500">Kapasitas maks {{ $rs->capacity }} orang</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold {{ $rs->is_in_use ? 'bg-rose-100 text-rose-800' : ($rs->bookings->isNotEmpty() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ $rs->is_in_use ? 'Sedang Digunakan' : ($rs->bookings->isNotEmpty() ? $rs->bookings->count() . ' Jadwal' : 'Tersedia') }}
                                </span>
                            </div>
                            @if($rs->bookings->isNotEmpty())
                                <div class="mt-2 pt-2 border-t border-slate-200/60 space-y-1">
                                    @foreach($rs->bookings as $bk)
                                        <div class="flex items-center justify-between text-[11px] gap-2">
                                            <span class="font-semibold text-slate-700 truncate">{{ $bk->nama_acara }}</span>
                                            <span class="font-mono text-slate-500 shrink-0">{{ substr($bk->start_time, 0, 5) }}–{{ substr($bk->end_time, 0, 5) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if($customBookings->isNotEmpty())
                        <div class="p-3.5 rounded-2xl border border-amber-200 bg-amber-50/40 space-y-1.5">
                            <p class="text-xs font-black text-amber-900">Ruangan Lainnya Hari Ini</p>
                            @foreach($customBookings as $cb)
                                <div class="flex items-center justify-between text-[11px] gap-2">
                                    <span class="font-semibold text-slate-800 truncate"><strong>{{ $cb->nama_ruangan }}</strong> &mdash; {{ $cb->nama_acara }}</span>
                                    <span class="font-mono text-amber-800 shrink-0">{{ substr($cb->start_time, 0, 5) }}–{{ substr($cb->end_time, 0, 5) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </main>

    {{-- FOOTER --}}
    <footer class="border-t border-slate-200 bg-white py-4 mt-8">
        <div class="pub-container flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} <strong>SIKEREN</strong> &mdash; Badan Pusat Statistik Provinsi Sulawesi Tenggara</span>
            <span>Halaman Informasi Publik &bull; Diperbarui otomatis setiap 5 menit</span>
        </div>
    </footer>

    <script>
        (function () {
            const el = document.getElementById('publicClockWita');
            if (!el) return;
            setInterval(function () {
                const now = new Date();
                const opts = { timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
                el.textContent = new Intl.DateTimeFormat('id-ID', opts).format(now).replace(/\./g, ':') + ' WITA';
            }, 1000);
        })();
    </script>
</body>
</html>
