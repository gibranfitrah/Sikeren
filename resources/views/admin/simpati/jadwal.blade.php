@extends('layouts.app')

@section('title', 'Kelola Jadwal Layanan - SIMPATI')
@section('header_title', 'Kelola Jadwal Layanan')

@section('content')
@php
    $pageTitle = 'Kelola Jadwal Layanan';
    $pageSubtitle = 'Jadwal harian petugas ' . $grupLabel . ' per bulan. Kalender dan rekap dapat diisi manual, lewat unggah Excel, atau digabung dengan jadwal PST dari STARLA (baca-saja).';
    $canManage = in_array($grup, $manageable, true);
    $today = now()->toDateString();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="jadwalUi()" x-init="init()">

    @include('admin.simpati._nav')

    @if($grup === 'pst')
        {{-- Sub-tab Navigasi PST: Jadwal Rotasi & Database 53 Petugas --}}
        <div class="flex flex-wrap items-center gap-2 p-1.5 bg-slate-100 rounded-2xl mb-5 w-fit border border-slate-200 shadow-2xs">
            <a href="{{ route('simpati.jadwal.index', ['grup' => 'pst', 'bulan' => $bulanInput]) }}" 
               class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition flex items-center gap-2 bg-blue-600 text-white shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span>Jadwal Rotasi Harian PST (Sesi 1 & 2)</span>
            </a>
            <a href="{{ route('simpati.petugas.index', ['tab' => 'pst']) }}" 
               class="px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-transparent text-slate-700 hover:text-blue-600 hover:bg-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span>Database Petugas PST & Frontliner</span>
                <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-black">53 Petugas</span>
            </a>
            <a href="{{ route('simpati.pst.qr') }}"
               class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition flex items-center gap-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                <span>QR Code Kehadiran PST (QR Lama)</span>
            </a>
        </div>
    @endif

    {{-- Tabs Grup --}}
    <div class="flex flex-wrap gap-2 mb-5">
        @foreach($grups as $g)
            <a href="{{ route('simpati.jadwal.index', ['grup' => $g, 'bulan' => $bulanInput]) }}"
               class="px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $grup === $g ? 'bg-slate-900 text-white shadow-lg' : 'bg-white text-gray-500 border border-gray-200 hover:border-slate-300' }}">
                {{ \App\Support\SimpatiRoles::grupLabel($g) }}
                <span class="ml-1.5 px-1.5 py-0.5 rounded-md text-[10px] {{ $grup === $g ? 'bg-white/20' : 'bg-gray-100' }}">{{ $grupCounts[$g] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- Toolbar Bulan + Aksi --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 mb-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <a href="{{ route('simpati.jadwal.index', ['grup' => $grup, 'bulan' => $prevBulan]) }}"
                   title="Bulan sebelumnya"
                   class="w-9 h-9 rounded-xl border border-gray-200 hover:border-blue-300 hover:text-blue-600 text-gray-500 flex items-center justify-center transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                </a>
                <span class="text-sm font-black text-gray-800 min-w-[150px] text-center">{{ $bulanLabel }}</span>
                <a href="{{ route('simpati.jadwal.index', ['grup' => $grup, 'bulan' => $nextBulan]) }}"
                   title="Bulan berikutnya"
                   class="w-9 h-9 rounded-xl border border-gray-200 hover:border-blue-300 hover:text-blue-600 text-gray-500 flex items-center justify-center transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
                <form method="GET" action="{{ route('simpati.jadwal.index') }}">
                    <input type="hidden" name="grup" value="{{ $grup }}">
                    <input type="month" name="bulan" value="{{ $bulanInput }}"
                           onchange="this.form.submit()"
                           class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 outline-none focus:ring-2 focus:ring-blue-500">
                </form>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($canManage)
                    <form method="POST" action="{{ route('simpati.jadwal.generate_otomatis') }}" class="inline"
                          onsubmit="return confirm('Generate jadwal otomatis untuk grup {{ $grupLabel }} pada bulan {{ $bulanLabel }} secara merata bergiliran alfabetis?')">
                        @csrf
                        <input type="hidden" name="grup" value="{{ $grup }}">
                        <input type="hidden" name="bulan" value="{{ $bulanInput }}">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm"
                                title="Buat jadwal otomatis 1 bulan penuh secara merata bergiliran">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            Generate Otomatis
                        </button>
                    </form>
                    @if($grup !== 'pst')
                        <a href="{{ route('simpati.jadwal.template', ['grup' => $grup]) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white border border-gray-200 text-gray-600 text-xs font-bold hover:border-emerald-300 hover:text-emerald-600 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                            Template Excel
                        </a>
                        <button type="button" @click="uploadOpen = true"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            Unggah Jadwal
                        </button>
                    @endif
                    @if($grup === 'satpam')
                        <a href="{{ route('simpati.satpam.export_excel', ['bulan' => $bulanInput]) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold hover:bg-emerald-100 transition"
                           title="Unduh Laporan Absensi &amp; Evaluasi Satpam (Excel)">
                            &#128202; Export Excel
                        </a>
                        <a href="{{ route('simpati.satpam.export_pdf', ['bulan' => $bulanInput]) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold hover:bg-rose-100 transition"
                           title="Unduh Laporan Absensi &amp; Evaluasi Satpam (PDF)">
                            &#128196; Export PDF
                        </a>
                    @endif
                    <form method="POST" action="{{ route('simpati.jadwal.reset_bulan') }}" class="inline"
                          onsubmit="return confirm('Hapus / reset seluruh jadwal {{ $grupLabel }} pada bulan {{ $bulanLabel }}?\n\nTindakan ini berguna sebelum mengunggah jadwal Excel baru agar tidak bentrok dengan rotasi otomatis.')">
                        @csrf
                        <input type="hidden" name="grup" value="{{ $grup }}">
                        <input type="hidden" name="bulan" value="{{ $bulanInput }}">
                        <input type="hidden" name="scope" value="all">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white border border-rose-200 text-rose-600 text-xs font-bold hover:bg-rose-50 transition"
                                title="Hapus / reset jadwal bulan ini sebelum unggah jadwal baru">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            Reset Bulan Ini
                        </button>
                    </form>
                    <button type="button" @click="openAdd()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-700 transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Jadwal
                    </button>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-gray-50 border border-gray-200 text-[11px] font-bold text-gray-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        Mode lihat saja untuk grup ini
                    </span>
                @endif
            </div>
        </div>

        @if($grup === 'pst')
            <p class="text-[11px] text-gray-400 mt-3 pt-3 border-t border-gray-100">
                Catatan: jadwal petugas PST dari sistem STARLA tampil otomatis dengan label
                <span class="font-bold text-indigo-600">STARLA</span> dan bersifat baca-saja (kehadiran dikelola di modul STARLA).
            </p>
        @endif
    </div>

    @php $jumlahStarla = collect($entries)->where('is_starla', true)->count(); @endphp

    @if(count($entries) === 0)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-10 text-center mb-5">
            <div class="w-14 h-14 rounded-2xl bg-gray-50 border border-gray-100 mx-auto flex items-center justify-center mb-3">
                <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3M4 11h16M5 21h14a1 1 0 001-1V6a1 1 0 00-1-1H5a1 1 0 00-1 1v14a1 1 0 001 1z"></path></svg>
            </div>
            <p class="text-sm font-bold text-gray-600">Belum ada jadwal {{ $grupLabel }} untuk {{ $bulanLabel }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ $canManage ? 'Tambah manual atau unggah Excel untuk mengisi jadwal bulan ini.' : 'Jadwal akan muncul bila tersedia.' }}</p>
        </div>
    @endif

    {{-- Kalender --}}
    @if(count($entries) > 0)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden mb-5">
            <div class="grid grid-cols-7 bg-gray-50 border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                    <div class="px-3 py-2.5 text-center">{{ $hari }}</div>
                @endforeach
            </div>
            <div class="grid grid-cols-7">
                @foreach($cells as $cell)
                    @php
                        $cellEntries = $byDate->get($cell, []);
                        $cellDate = \Carbon\Carbon::parse($cell);
                        $isToday = $cell === $today;
                        $isOtherMonth = $cellDate->format('Y-m') !== $bulanInput;
                        $isSunday = $cellDate->isSunday();
                    @endphp
                    <div class="min-h-[108px] border-r border-b border-gray-100 p-2 {{ $isOtherMonth ? 'bg-gray-50/60' : 'bg-white' }} {{ $isSunday ? 'border-r-0' : '' }} hover:bg-blue-50/40 hover:shadow-2xs transition-all duration-150 cursor-pointer group relative"
                         @click="openDetailTanggal('{{ $cell }}', '{{ $cellDate->translatedFormat('l, d F Y') }}')"
                         title="Klik tanggal {{ $cellDate->format('j') }} untuk melihat seluruh petugas bertugas">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-[11px] font-bold transition-transform group-hover:scale-110 {{ $isToday ? 'inline-flex w-6 h-6 rounded-lg bg-blue-600 text-white items-center justify-center shadow-xs' : ($isOtherMonth ? 'text-gray-300' : 'text-gray-600') }}">
                                {{ $cellDate->format('j') }}
                            </span>
                            @if(count($cellEntries))
                                <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-100 group-hover:bg-blue-600 group-hover:text-white transition shadow-2xs"
                                      title="{{ count($cellEntries) }} Petugas Terjadwal">
                                    {{ count($cellEntries) }}
                                </span>
                            @endif
                        </div>

                        @foreach(collect($cellEntries)->take(3) as $e)
                            @php
                                $sesiStyle = 'bg-blue-50 border-blue-100 text-blue-800';
                                if ($e['sesi'] == 1 || stripos($e['jam'] ?? '', '08:') !== false) {
                                    $sesiStyle = 'bg-emerald-50 border-emerald-200 text-emerald-800';
                                } elseif ($e['sesi'] == 2 || stripos($e['jam'] ?? '', '13:') !== false) {
                                    $sesiStyle = 'bg-amber-50 border-amber-200 text-amber-800';
                                }
                            @endphp
                            <div class="mb-1 px-1.5 py-1 rounded-lg text-[10px] leading-tight border {{ $sesiStyle }} group-hover:border-blue-300 transition"
                                 title="{{ $e['nama'] }} - {{ $e['status'] }}{{ $e['jam'] !== '-' ? ' (' . $e['jam'] . ')' : '' }}">
                                <span class="font-bold block truncate">{{ $e['nama'] }}</span>
                                <span class="opacity-75">{{ $e['sesi'] ? 'Sesi ' . $e['sesi'] : '' }}{{ $e['sesi'] && $e['jam'] !== '-' ? ' · ' : '' }}{{ $e['jam'] !== '-' ? $e['jam'] : '' }}</span>
                            </div>
                        @endforeach

                        @if(count($cellEntries) > 3)
                            <button type="button" 
                                    @click.stop="openDetailTanggal('{{ $cell }}', '{{ $cellDate->translatedFormat('l, d F Y') }}')"
                                    class="w-full text-left text-[9.5px] font-bold text-blue-600 hover:text-blue-800 hover:bg-blue-100/70 rounded px-1.5 py-0.5 transition cursor-pointer mt-0.5 inline-block">
                                +{{ count($cellEntries) - 3 }} lainnya &rarr;
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Rekap Tabel --}}
    @if(count($entries) > 0)
        <div id="rekapJadwalCard" class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <div>
                        <h3 class="text-sm font-black text-gray-800">Rekap Jadwal {{ $grupLabel }} — {{ $bulanLabel }}</h3>
                        <p class="text-[11px] text-gray-400 mt-0.5">
                            <span class="font-extrabold text-blue-900" x-text="rekapFilteredCount"></span> entri
                            <span x-show="rekapSearch.trim() !== ''" class="text-gray-400">(dari {{ count($entries) }} total)</span>
                            · {{ $jumlahStarla }} dari STARLA
                        </p>
                    </div>

                    {{-- Input Pencarian Cepat Nama / NIP / Tanggal --}}
                    <div class="relative w-full sm:w-60 ml-0 sm:ml-2">
                        <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"></path></svg>
                        <input type="text" x-model="rekapSearch" @input="onRekapSearch()" placeholder="Cari nama, NIP, tanggal..."
                               class="w-full pl-9 pr-3 py-1.5 rounded-xl border border-gray-200 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-400 outline-none">
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <div class="flex items-center gap-1.5 text-xs text-gray-500">
                        <label class="font-medium text-gray-400">Tampilkan:</label>
                        <select x-model.number="rekapPerPage" @change="onRekapPerPage()" class="px-2.5 py-1.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="10">10 / hal</option>
                            <option value="15" selected>15 / hal</option>
                            <option value="25">25 / hal</option>
                            <option value="50">50 / hal</option>
                            <option value="9999">Semua</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm" id="rekapJadwalTable">
                    <thead>
                        <tr class="bg-gray-50 text-left text-[11px] uppercase tracking-wider text-gray-400">
                            <th class="px-6 py-3 font-bold">Tanggal</th>
                            <th class="px-6 py-3 font-bold">Nama</th>
                            <th class="px-6 py-3 font-bold">Sesi & Jam</th>
                            <th class="px-6 py-3 font-bold">Status</th>
                            <th class="px-6 py-3 font-bold">Sumber</th>
                            <th class="px-6 py-3 font-bold">Keterangan</th>
                            @if($canManage)
                                <th class="px-6 py-3 font-bold text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($entries as $e)
                            <tr class="jadwal-entry-row hover:bg-gray-50/70 transition-colors"
                                data-search="{{ strtolower($e['nama'] . ' ' . $e['niplama'] . ' ' . $e['tanggal'] . ' ' . $e['status'] . ' ' . ($e['keterangan'] ?? '')) }}">
                                <td class="px-6 py-3.5 whitespace-nowrap text-xs font-semibold text-gray-700">
                                    {{ \Carbon\Carbon::parse($e['tanggal'])->translatedFormat('D, d M Y') }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <p class="font-semibold text-gray-800">{{ $e['nama'] }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $e['niplama'] }}</p>
                                    @if(!empty($e['pengganti_nama']))
                                        @php
                                            $waPengText = rawurlencode(
                                                "Halo {$e['pengganti_nama']}, Anda ditunjuk sebagai petugas pengganti {$grupLabel} "
                                                . "menggantikan {$e['nama']} pada " . \Carbon\Carbon::parse($e['tanggal'])->translatedFormat('l, d F Y')
                                                . ($e['sesi'] ? " (Sesi {$e['sesi']})" : '') . " di BPS Provinsi Sulawesi Tenggara. Terima kasih."
                                            );
                                        @endphp
                                        <div class="flex items-center gap-1.5 flex-wrap mt-1">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                                Diganti: {{ $e['pengganti_nama'] }}
                                            </span>
                                            <a href="https://wa.me/?text={{ $waPengText }}" target="_blank" rel="noopener"
                                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition"
                                               title="Kirim info penugasan pengganti via WhatsApp">
                                                &#128172; Kirim WA
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-xs text-gray-600 whitespace-nowrap">
                                    {{ $e['sesi'] ? 'Sesi ' . $e['sesi'] : '—' }} · {{ $e['jam'] }}
                                </td>
                                <td class="px-6 py-3.5">
                                    @if($e['is_starla'] || !$canManage)
                                        @include('admin.simpati._status', ['status' => $e['status']])
                                    @else
                                        <form method="POST" action="{{ route('simpati.jadwal.status', $e['row_id']) }}" id="formStatus_{{ $e['row_id'] }}">
                                            @csrf
                                            <input type="hidden" name="pengganti_user_id" id="pengganti_id_{{ $e['row_id'] }}">
                                            <input type="hidden" name="pengganti_nama" id="pengganti_nama_{{ $e['row_id'] }}">
                                            <input type="hidden" name="pengganti_niplama" id="pengganti_nip_{{ $e['row_id'] }}">
                                            <select name="status" id="selectStatus_{{ $e['row_id'] }}"
                                                    data-current="{{ $e['status'] }}"
                                                    onchange="handleStatusChange(this, '{{ $e['row_id'] }}', '{{ $e['tanggal'] }}', '{{ $e['sesi'] }}', '{{ addslashes($e['nama']) }}', '{{ $e['niplama'] ?? '' }}')"
                                                    class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs bg-white outline-none focus:ring-2 focus:ring-blue-500 font-semibold text-gray-700">
                                                @foreach($statuses as $s)
                                                    <option value="{{ $s }}" {{ $e['status'] === $s ? 'selected' : '' }}>{{ $s }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5">
                                    @if($e['is_starla'])
                                        <span class="px-2 py-1 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">STARLA</span>
                                    @elseif($e['sumber'] === 'Upload')
                                        <span class="px-2 py-1 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Upload</span>
                                    @else
                                        <span class="px-2 py-1 rounded-md text-[10px] font-bold bg-gray-100 text-gray-500 border border-gray-200">Manual</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-xs text-gray-500 max-w-[200px]">{{ $e['keterangan'] }}</td>
                                @if($canManage)
                                    <td class="px-6 py-3.5">
                                        <div class="flex items-center justify-end gap-1.5">
                                            @unless($e['is_starla'])
                                                <button type="button"
                                                        @click="openEditJadwal({
                                                            id: '{{ $e['row_id'] }}',
                                                            nama: '{{ addslashes($e['nama']) }}',
                                                            niplama: '{{ $e['niplama'] }}',
                                                            tanggal: '{{ $e['tanggal'] }}',
                                                            sesi: '{{ $e['sesi'] }}',
                                                            jam: '{{ $e['jam'] }}',
                                                            status: '{{ $e['status'] }}',
                                                            pengganti_user_id: '{{ $e['pengganti_user_id'] ?? '' }}',
                                                            pengganti_nama: '{{ addslashes($e['pengganti_nama'] ?? '') }}',
                                                            keterangan: '{{ addslashes($e['keterangan'] === '-' ? '' : $e['keterangan']) }}'
                                                        })"
                                                        class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition">
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('simpati.jadwal.destroy', $e['row_id']) }}"
                                                      onsubmit="return confirm('Hapus jadwal {{ addslashes($e['nama']) }} pada {{ \Carbon\Carbon::parse($e['tanggal'])->translatedFormat('d F Y') }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">Hapus</button>
                                                </form>
                                            @else
                                                <span class="text-[10px] text-gray-300 font-semibold italic">baca-saja</span>
                                            @endunless
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach

                        <tr id="rekapJadwalEmptySearch" style="display: none;">
                            <td colspan="{{ $canManage ? 7 : 6 }}" class="px-6 py-12 text-center text-sm text-gray-400">
                                Tidak ada jadwal yang cocok dengan kata kunci pencarian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Footer Pagination --}}
            <div x-show="rekapFilteredCount > 0" class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <div class="text-gray-500 font-medium text-center sm:text-left">
                    <span>Menampilkan</span>
                    <span class="font-bold text-gray-800" x-text="rekapFirstItem"></span>
                    <span>-</span>
                    <span class="font-bold text-gray-800" x-text="rekapLastItem"></span>
                    <span>dari</span>
                    <span class="font-bold text-gray-800" x-text="rekapFilteredCount"></span>
                    <span>entri jadwal</span>
                </div>

                <div class="inline-flex items-center gap-1.5 flex-wrap justify-center" x-show="rekapTotalPages > 1">
                    {{-- Tombol Previous --}}
                    <button type="button" @click="rekapPrev()" :disabled="rekapCurrentPage <= 1"
                            :class="rekapCurrentPage <= 1 ? 'border-gray-200 text-gray-300 bg-gray-50 cursor-not-allowed' : 'border-gray-200 text-gray-700 bg-white hover:bg-gray-50 hover:border-blue-400 cursor-pointer shadow-2xs'"
                            class="px-3 py-1.5 rounded-xl border font-semibold text-xs inline-flex items-center gap-1 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        <span>Previous</span>
                    </button>

                    {{-- Tombol Page 1 jika jauh --}}
                    <template x-if="rekapPages.length > 0 && rekapPages[0] > 1">
                        <div class="inline-flex items-center gap-1">
                            <button type="button" @click="rekapGoToPage(1)"
                                    class="w-8 h-8 rounded-xl border border-gray-200 text-gray-700 bg-white hover:bg-blue-50 hover:text-blue-600 hover:border-blue-300 font-bold shadow-2xs cursor-pointer text-xs transition flex items-center justify-center">1</button>
                            <span x-show="rekapPages[0] > 2" class="px-1 text-gray-400 font-bold">...</span>
                        </div>
                    </template>

                    {{-- Nomor-nomor Halaman --}}
                    <template x-for="p in rekapPages" :key="p">
                        <button type="button" @click="rekapGoToPage(p)"
                                :class="p === rekapCurrentPage ? 'bg-blue-600 text-white font-black border-blue-600 shadow-xs' : 'border-gray-200 text-gray-700 bg-white hover:bg-blue-50 hover:text-blue-600 hover:border-blue-300 font-bold shadow-2xs cursor-pointer'"
                                class="w-8 h-8 rounded-xl border text-xs transition flex items-center justify-center"
                                x-text="p"></button>
                    </template>

                    {{-- Tombol Halaman Terakhir jika jauh --}}
                    <template x-if="rekapPages.length > 0 && rekapPages[rekapPages.length - 1] < rekapTotalPages">
                        <div class="inline-flex items-center gap-1">
                            <span x-show="rekapPages[rekapPages.length - 1] < rekapTotalPages - 1" class="px-1 text-gray-400 font-bold">...</span>
                            <button type="button" @click="rekapGoToPage(rekapTotalPages)"
                                    class="w-8 h-8 rounded-xl border border-gray-200 text-gray-700 bg-white hover:bg-blue-50 hover:text-blue-600 hover:border-blue-300 font-bold shadow-2xs cursor-pointer text-xs transition flex items-center justify-center"
                                    x-text="rekapTotalPages"></button>
                        </div>
                    </template>

                    {{-- Tombol Next --}}
                    <button type="button" @click="rekapNext()" :disabled="rekapCurrentPage >= rekapTotalPages"
                            :class="rekapCurrentPage >= rekapTotalPages ? 'border-gray-200 text-gray-300 bg-gray-50 cursor-not-allowed' : 'border-gray-200 text-gray-700 bg-white hover:bg-gray-50 hover:border-blue-400 cursor-pointer shadow-2xs'"
                            class="px-3 py-1.5 rounded-xl border font-semibold text-xs inline-flex items-center gap-1 transition">
                        <span>Next</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===== Modal: Tambah Jadwal ===== --}}
    <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-slate-900/60" @click="addOpen = false"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-xl p-6 sm:p-7 max-h-[90vh] overflow-y-auto" @click.outside="addOpen = false" x-transition>
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h3 class="text-lg font-black text-gray-900">Tambah Jadwal</h3>
                    <p class="text-xs text-gray-400">Grup: <span class="font-bold text-blue-600">{{ $grupLabel }}</span> · {{ $bulanLabel }}</p>
                </div>
                <button type="button" @click="addOpen = false" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <form method="POST" action="{{ route('simpati.jadwal.store') }}">
                @csrf
                <input type="hidden" name="grup" value="{{ $grup }}">
                <input type="hidden" name="user_id" :value="form.user_id">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Tanggal <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal" required x-model="form.tanggal"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="jadwal-petugas-search" class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Petugas</label>
                        <input type="text" id="jadwal-petugas-search" autocomplete="off"
                               x-model="search" @input.debounce.300ms="searchPegawai()"
                               placeholder="Cari pegawai BPS (nama/NIP)…"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-400">
                        <div class="relative z-20">
                            <div class="mt-2 max-h-40 overflow-y-auto rounded-xl border border-gray-100 bg-white shadow-sm divide-y divide-gray-50" x-show="results.length > 0">
                                <template x-for="p in results" :key="p.id">
                                    <button type="button" @click="pick(p)"
                                            class="w-full text-left px-3.5 py-2.5 text-sm flex items-center justify-between gap-2 transition"
                                            :class="form.user_id === p.id ? 'bg-blue-50' : 'hover:bg-gray-50'">
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-gray-800 truncate" x-text="p.nama_lengkap"></span>
                                            <span class="block text-[11px] text-gray-400 truncate" x-text="p.niplama + ' · ' + p.nm_jabatan"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2" x-show="form.user_id">
                            <span class="text-xs text-gray-500">Dipilih: <span class="font-bold text-gray-800" x-text="pickedName"></span></span>
                            <button type="button" @click="clearPick()" class="text-[11px] font-bold text-rose-500 hover:underline">Ganti</button>
                        </div>
                    </div>

                    <div class="sm:col-span-2 border-t border-gray-100 pt-4">
                        <p class="text-[11px] font-bold text-gray-400 uppercase mb-2">Atau isi manual (petugas non-BPS / tanpa akun)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Nama <span class="text-rose-500">*</span></label>
                                <input type="text" name="nama" x-model="form.nama" maxlength="200"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">NIP Lama (opsional)</label>
                                <input type="text" name="niplama" x-model="form.niplama" maxlength="15"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Sesi</label>
                        <select name="sesi" x-model="form.sesi"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">— Tanpa sesi —</option>
                            <option value="1">Sesi 1</option>
                            <option value="2">Sesi 2</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Status <span class="text-rose-500">*</span></label>
                        <select name="status" required x-model="form.status"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white outline-none focus:ring-2 focus:ring-blue-500">
                            @foreach($statuses as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Jam Mulai</label>
                        <input type="time" name="jam_mulai" x-model="form.jam_mulai"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Jam Selesai</label>
                        <input type="time" name="jam_selesai" x-model="form.jam_selesai"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Keterangan (opsional)</label>
                        <input type="text" name="keterangan" x-model="form.keterangan" maxlength="300"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" @click="addOpen = false" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== Modal: Edit Jadwal ===== --}}
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-slate-900/60" @click="editOpen = false"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-xl p-6 sm:p-7 max-h-[90vh] overflow-y-auto" @click.outside="editOpen = false" x-transition>
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h3 class="text-lg font-black text-gray-900">Edit Jadwal Petugas</h3>
                    <p class="text-xs text-gray-400">Petugas: <span class="font-bold text-blue-600" x-text="editForm.nama"></span> · Grup: {{ $grupLabel }}</p>
                </div>
                <button type="button" @click="editOpen = false" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <form method="POST" :action="'{{ url('/admin/simpati/jadwal') }}/' + editForm.id + '/update'">
                @csrf
                <input type="hidden" name="id" :value="editForm.id">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Nama Petugas</label>
                        <input type="text" readonly :value="editForm.nama + ' (' + editForm.niplama + ')'"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-sm font-semibold text-gray-700">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Tanggal <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal" x-model="editForm.tanggal" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500 font-semibold text-gray-700">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Status <span class="text-rose-500">*</span></label>
                        <select name="status" x-model="editForm.status" @change="onEditStatusChange()" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500 font-semibold text-gray-700 bg-white">
                            @foreach($statuses as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Form Pilihan Pengganti Khusus Jika Status 'Diganti' --}}
                    <div class="sm:col-span-2 p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200 space-y-2.5" x-show="editForm.status === 'Diganti'" x-cloak>
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-amber-950 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                <span>Petugas Pengganti</span>
                            </label>
                            <span class="text-[10px] font-bold text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-md" x-text="editForm.category_label || (editForm.is_frontliner ? 'Khusus Frontliner PST' : 'Petugas Layanan Biasa')"></span>
                        </div>
                        <select name="pengganti_user_id" x-model="editForm.pengganti_user_id" @change="onEditPenggantiSelect($event)"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 text-xs font-semibold text-gray-800 bg-white outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="">-- Pilih Petugas Pengganti --</option>
                            <template x-for="p in editForm.eligible_list" :key="p.id">
                                <option :value="p.user_id || p.id" :data-nama="p.nama_lengkap || p.nama" x-text="(p.nama_lengkap || p.nama) + (p.niplama ? ' (' + p.niplama + ')' : '') + (p.role_label ? ' [' + p.role_label + ']' : '')"></option>
                            </template>
                        </select>
                        <input type="hidden" name="pengganti_nama" x-model="editForm.pengganti_nama">
                        <p class="text-[10px] text-amber-800 leading-tight">
                            Kehadiran petugas pengganti otomatis masuk ke rekap bulanan secara resmi.
                        </p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Sesi</label>
                        <select name="sesi" x-model="editForm.sesi"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="">— Fleksibel / Tidak Ditentukan —</option>
                            <option value="1">Sesi 1 (Pagi)</option>
                            <option value="2">Sesi 2 (Siang)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Jam Mulai</label>
                        <input type="time" name="jam_mulai" x-model="editForm.jam_mulai"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Jam Selesai</label>
                        <input type="time" name="jam_selesai" x-model="editForm.jam_selesai"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Keterangan (opsional)</label>
                        <input type="text" name="keterangan" x-model="editForm.keterangan" maxlength="300"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" @click="editOpen = false" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== Modal: Unggah Excel ===== --}}
    <div x-show="uploadOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-slate-900/60" @click="uploadOpen = false"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-lg p-6 sm:p-7" @click.outside="uploadOpen = false" x-transition>
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h3 class="text-lg font-black text-gray-900">Unggah Jadwal Excel</h3>
                    <p class="text-xs text-gray-400">Format: .xlsx / .xls · Grup: <span class="font-bold text-blue-600">{{ $grupLabel }}</span></p>
                </div>
                <button type="button" @click="uploadOpen = false" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <form method="POST" action="{{ route('simpati.jadwal.upload') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="grup" value="{{ $grup }}">

                <label class="block border-2 border-dashed border-gray-200 rounded-2xl p-6 text-center cursor-pointer hover:border-blue-300 transition mb-4"
                       :class="file ? 'border-blue-300 bg-blue-50/40' : ''">
                    <input type="file" name="file" accept=".xlsx,.xls" required class="hidden" @change="onFile($event)">
                    <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 mx-auto flex items-center justify-center mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    </div>
                    <p class="text-xs font-bold text-gray-600" x-text="file || 'Klik untuk memilih file Excel'"></p>
                    <p class="text-[11px] text-gray-400 mt-1">Maks. 5 MB — gunakan Template Excel agar kolom terbaca.</p>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50/70 border border-amber-200 mb-4 cursor-pointer">
                    <input type="checkbox" name="overwrite_sistem" value="1" checked class="mt-0.5 rounded border-amber-400 text-blue-600 focus:ring-blue-500">
                    <span class="text-[11px] text-amber-950 leading-relaxed">
                        <strong>Timpa jadwal sistem / otomatis</strong> pada tanggal-tanggal di file Excel (mencegah duplikasi jadwal rotasi otomatis).
                    </span>
                </label>

                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('simpati.jadwal.template', ['grup' => $grup]) }}" class="text-xs font-bold text-blue-600 hover:underline">Unduh template dulu</a>
                    <div class="flex gap-2">
                        <button type="button" @click="uploadOpen = false" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Batal</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">Unggah</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi & Pemilihan Petugas Pengganti (Khusus Status Diganti) --}}
    <div id="modalPengganti" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 hidden">
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-md p-6 sm:p-7">
            <div class="flex items-start justify-between gap-4 mb-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-base font-black text-gray-900">Pilih Petugas Pengganti</h3>
                        <span id="modalKategoriPenggantiBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                            Frontliner PST
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5" id="modalKategoriPenggantiDesc">Petugas yang sedang bertugas pada hari & sesi ini tidak dapat dipilih.</p>
                </div>
                <button type="button" onclick="closeModalPengganti()" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Petugas yang Berhalangan</label>
                    <input type="text" id="modalNamaAsli" readonly class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-xs font-bold text-gray-700">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[11px] font-bold text-gray-400 uppercase">Pilih Petugas Pengganti <span class="text-rose-500">*</span></label>
                        <span id="modalEligibleCountBadge" class="text-[10px] font-bold text-blue-600"></span>
                    </div>
                    <select id="selectPetugasPengganti" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-800 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Memuat daftar petugas pengganti... --</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Alasan / Catatan (Opsional)</label>
                    <input type="text" id="modalCatatanPengganti" placeholder="Contoh: Menggantikan tugas dinas luar" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-700 outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex items-center justify-between flex-wrap gap-2 mt-6">
                <a id="btnKirimWaPengganti" href="#" target="_blank" rel="noopener"
                   onclick="return openWaPengganti(event)"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer">
                    <span>&#128172;</span>
                    <span>Kirim Info via WhatsApp</span>
                </a>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeModalPengganti()" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition cursor-pointer">Batal</button>
                    <button type="button" onclick="submitPengganti()" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer shadow-xs">Konfirmasi &amp; Simpan</button>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         Modal Pop-up Detail Seluruh Petugas Bertugas per Tanggal (PST & Grup Lain)
         ========================================================================= --}}
    <div x-show="detailOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto" 
         style="display: none;">
        {{-- Backdrop --}}
        <div x-show="detailOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="closeDetail()"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

        {{-- Dialog Panel --}}
        <div class="flex min-h-full items-center justify-center p-3 sm:p-4 text-center">
            <div x-show="detailOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 @click.stop
                 class="w-full max-w-2xl transform overflow-hidden rounded-3xl bg-white text-left align-middle shadow-2xl transition-all border border-gray-100">
                
                {{-- Header Modal --}}
                <div class="px-6 py-4 bg-gradient-to-r from-blue-900 via-indigo-900 to-blue-950 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center text-white shrink-0 shadow-inner">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-sm sm:text-base font-extrabold tracking-tight text-white">
                                    Jadwal Petugas: {{ $grupLabel }}
                                </h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-500/40 text-blue-100 border border-blue-400/30"
                                      x-text="selectedDateEntries.length + ' Petugas'"></span>
                            </div>
                            <p class="text-xs text-blue-200 font-medium mt-0.5" x-text="selectedDateFormatted"></p>
                        </div>
                    </div>
                    <button type="button" @click="closeDetail()" class="text-white/80 hover:text-white p-1.5 rounded-xl hover:bg-white/10 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Filter Tabs (khusus grup yang memiliki sesi seperti PST) --}}
                <div x-show="hasSessions()" class="px-6 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-bold text-slate-500">Filter Sesi:</span>
                    <div class="inline-flex p-1 rounded-xl bg-slate-200/80 gap-1 text-xs">
                        <button type="button" 
                                @click="activeDetailSesi = 'all'"
                                :class="activeDetailSesi === 'all' ? 'bg-white text-blue-900 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition font-semibold cursor-pointer">
                            Semua (<span x-text="selectedDateEntries.length"></span>)
                        </button>
                        <button type="button" 
                                @click="activeDetailSesi = '1'"
                                :class="activeDetailSesi === '1' ? 'bg-emerald-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition font-semibold cursor-pointer">
                            Sesi 1 (Pagi) (<span x-text="countSesi(1)"></span>)
                        </button>
                        <button type="button" 
                                @click="activeDetailSesi = '2'"
                                :class="activeDetailSesi === '2' ? 'bg-amber-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition font-semibold cursor-pointer">
                            Sesi 2 (Siang) (<span x-text="countSesi(2)"></span>)
                        </button>
                    </div>
                </div>

                {{-- Daftar Petugas Bertugas --}}
                <div class="p-5 sm:p-6 max-h-[65vh] overflow-y-auto space-y-3">
                    {{-- Empty State --}}
                    <template x-if="filteredEntries().length === 0">
                        <div class="p-8 text-center text-slate-400">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-2 text-slate-400">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            </div>
                            <p class="text-xs font-bold text-slate-600">Tidak ada jadwal petugas pada tanggal ini.</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Petugas libur atau belum ada entri jadwal.</p>
                        </div>
                    </template>

                    {{-- Cards Grid Petugas --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="(e, idx) in filteredEntries()" :key="idx">
                            <div class="p-3.5 rounded-2xl border transition flex flex-col justify-between gap-2 shadow-2xs"
                                 :class="e.sesi == 1 ? 'bg-emerald-50/40 border-emerald-200/80 hover:bg-emerald-50/70' : (e.sesi == 2 ? 'bg-amber-50/40 border-amber-200/80 hover:bg-amber-50/70' : 'bg-slate-50 border-slate-200 hover:bg-slate-100/70')">
                                
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-xl flex items-center justify-center font-black text-xs shrink-0 shadow-2xs"
                                                 :class="e.sesi == 1 ? 'bg-emerald-600 text-white' : (e.sesi == 2 ? 'bg-amber-600 text-white' : 'bg-blue-600 text-white')">
                                                <span x-text="e.nama ? e.nama.charAt(0).toUpperCase() : 'P'"></span>
                                            </div>
                                            <div class="min-w-0">
                                                <h4 class="text-xs font-black text-slate-900 truncate" x-text="e.nama"></h4>
                                                <p class="text-[10px] text-slate-500 font-medium truncate" x-text="e.niplama && e.niplama !== '-' ? 'NIP: ' + e.niplama : 'Petugas Layanan'"></p>
                                            </div>
                                        </div>

                                        {{-- Status Badge --}}
                                        <span class="px-2 py-0.5 rounded-md text-[9.5px] font-extrabold uppercase shrink-0 border shadow-2xs"
                                              :class="e.status === 'Bertugas' || e.status === 'Hadir' 
                                                  ? 'bg-emerald-100 text-emerald-800 border-emerald-300' 
                                                  : (e.status === 'Digantikan' 
                                                      ? 'bg-amber-100 text-amber-800 border-amber-300' 
                                                      : (e.status === 'Izin' || e.status === 'Cuti' 
                                                          ? 'bg-purple-100 text-purple-800 border-purple-300' 
                                                          : 'bg-blue-100 text-blue-800 border-blue-200'))"
                                              x-text="e.status || 'Terjadwal'"></span>
                                    </div>

                                    {{-- Frontliner Tag --}}
                                    <template x-if="e.is_frontliner">
                                        <div class="mt-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[9.5px] font-extrabold bg-indigo-100 text-indigo-900 border border-indigo-200">
                                            <svg class="w-3 h-3 text-indigo-600" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            <span>FRONTLINER (Baris 1)</span>
                                        </div>
                                    </template>
                                </div>

                                {{-- Footer Info Jam & Sesi --}}
                                <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-[10.5px]">
                                    <div class="flex items-center gap-1.5 text-slate-700 font-semibold truncate">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="(e.sesi ? 'Sesi ' + e.sesi : '') + (e.sesi && e.jam && e.jam !== '-' ? ' · ' : '') + (e.jam && e.jam !== '-' ? e.jam + ' WITA' : '')"></span>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <template x-if="e.pengganti_nama">
                                            <span class="text-[9.5px] text-amber-800 font-bold bg-amber-100 px-1.5 py-0.5 rounded" 
                                                  x-text="'Ganti: ' + e.pengganti_nama"></span>
                                        </template>
                                        @if($canManage)
                                            <button type="button" 
                                                    @click="closeDetail(); openEditJadwal({ id: e.row_id, tanggal: e.tanggal, nama: e.nama, niplama: e.niplama, sesi: e.sesi, jam: e.jam, status: e.status, keterangan: e.keterangan })"
                                                    class="p-1 rounded-md text-blue-600 hover:bg-blue-100 transition"
                                                    title="Edit Jadwal Petugas Ini">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Footer Modal --}}
                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between flex-wrap gap-2">
                    <span class="text-[11px] text-slate-500 font-medium">
                        Sistem Manajemen Pelayanan Terpadu & Informasi (SIMPATI)
                    </span>
                    <button type="button" 
                            @click="closeDetail()"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentSubstituteContext = null;

    function handleStatusChange(selectEl, rowId, tanggal, sesi, nama, nip) {
        const newStatus = selectEl.value;
        const currentStatus = selectEl.getAttribute('data-current') || '';

        if (newStatus === 'Diganti') {
            currentSubstituteContext = {
                selectEl: selectEl,
                rowId: rowId,
                tanggal: tanggal,
                sesi: sesi,
                nama: nama,
                nip: nip || '',
                currentStatus: currentStatus
            };
            openModalPengganti(nama, tanggal, sesi, rowId, nip);
            return;
        }

        // Konfirmasi sebelum simpan data kehadiran (Module 2.2)
        const pesan = 'Pastikan data kehadiran petugas sesi ini sudah benar sebelum disimpan.\n\nSimpan status: "' + newStatus + '" untuk ' + nama + '?';
        if (confirm(pesan)) {
            selectEl.form.submit();
        } else {
            selectEl.value = currentStatus;
        }
    }

    function openModalPengganti(nama, tanggal, sesi, rowId, nip) {
        const modal = document.getElementById('modalPengganti');
        const namaInput = document.getElementById('modalNamaAsli');
        const selectPengganti = document.getElementById('selectPetugasPengganti');
        const badgeKategori = document.getElementById('modalKategoriPenggantiBadge');
        const descKategori = document.getElementById('modalKategoriPenggantiDesc');
        const countBadge = document.getElementById('modalEligibleCountBadge');
        if (!modal || !selectPengganti) return;

        namaInput.value = nama;
        selectPengganti.innerHTML = '<option value="">-- Memuat petugas pengganti yang memenuhi syarat... --</option>';
        if (countBadge) countBadge.textContent = '';
        modal.classList.remove('hidden');

        const url = '{{ route('simpati.jadwal.pengganti') }}?tanggal=' + encodeURIComponent(tanggal) +
                    '&sesi=' + encodeURIComponent(sesi || '') +
                    '&exclude_nama=' + encodeURIComponent(nama) +
                    '&exclude_nip=' + encodeURIComponent(nip || '') +
                    '&row_id=' + encodeURIComponent(rowId || '') +
                    '&grup={{ $grup }}';

        fetch(url)
            .then(r => r.json())
            .then(res => {
                if (badgeKategori) {
                    const activeGrup = '{{ $grup }}';
                    badgeKategori.textContent = res.category || (res.is_frontliner ? 'Frontliner PST' : 'Petugas Layanan');
                    if (activeGrup === 'ppid') {
                        badgeKategori.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200';
                        if (descKategori) descKategori.textContent = 'Pilih rekan Petugas PPID yang menggantikan. Notifikasi penugasan akan langsung dikirim dan tampil di Dashboard.';
                    } else if (activeGrup === 'satpam' || activeGrup === 'cs') {
                        badgeKategori.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800 border border-teal-200';
                        if (descKategori) descKategori.textContent = 'Pilih rekan pengganti yang tersedia pada tanggal dan sesi ini.';
                    } else if (res.is_frontliner) {
                        badgeKategori.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300';
                        if (descKategori) descKategori.textContent = 'Petugas yang berhalangan adalah Frontliner PST. Pengganti hanya dapat dipilih dari sesama Frontliner.';
                    } else {
                        badgeKategori.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-900 border border-blue-200';
                        if (descKategori) descKategori.textContent = 'Petugas yang berhalangan adalah Petugas Layanan. Pengganti hanya dapat dipilih dari sesama Petugas Biasa (non-frontliner).';
                    }
                }
                if (countBadge && res.count !== undefined) {
                    countBadge.textContent = res.count + ' Petugas Tersedia';
                }

                selectPengganti.innerHTML = '<option value="">-- Pilih Petugas Pengganti --</option>';
                if (res.data && res.data.length > 0) {
                    res.data.forEach(p => {
                        const opt = document.createElement('option');
                        opt.value = p.user_id || p.id || p.niplama || p.nama;
                        opt.textContent = (p.nama_lengkap || p.nama) + (p.niplama ? ' (' + p.niplama + ')' : '') + (p.role_label ? ' [' + p.role_label + ']' : '');
                        opt.dataset.nama = p.nama_lengkap || p.nama;
                        opt.dataset.nip = p.niplama || '';
                        opt.dataset.userid = p.user_id || '';
                        opt.dataset.nowa = p.no_wa || '';
                        selectPengganti.appendChild(opt);
                    });
                } else {
                    selectPengganti.innerHTML = '<option value="">Tidak ada petugas pengganti yang memenuhi syarat</option>';
                }
            })
            .catch(() => {
                selectPengganti.innerHTML = '<option value="">Gagal memuat petugas pengganti</option>';
            });
    }

    function closeModalPengganti() {
        const modal = document.getElementById('modalPengganti');
        if (modal) modal.classList.add('hidden');
        if (currentSubstituteContext && currentSubstituteContext.selectEl) {
            currentSubstituteContext.selectEl.value = currentSubstituteContext.currentStatus;
        }
        currentSubstituteContext = null;
    }

    function openWaPengganti(e) {
        if (!currentSubstituteContext) return false;
        const selectPengganti = document.getElementById('selectPetugasPengganti');
        const selectedOpt = selectPengganti ? selectPengganti.options[selectPengganti.selectedIndex] : null;
        const userNama = selectedOpt ? (selectedOpt.dataset.nama || '') : '';
        const rawWa = selectedOpt ? (selectedOpt.dataset.nowa || '') : '';
        if (!selectPengganti || !selectPengganti.value || !userNama) {
            e.preventDefault();
            alert('Pilih terlebih dahulu petugas pengganti sebelum mengirim info WhatsApp.');
            return false;
        }
        const catatan = (document.getElementById('modalCatatanPengganti')?.value || '').trim();
        const sesiTxt = currentSubstituteContext.sesi ? ('Sesi ' + currentSubstituteContext.sesi) : 'Jadwal Harian';
        const pesan = 'Halo ' + userNama + ', Anda ditunjuk sebagai petugas pengganti {{ $grupLabel }} '
            + 'menggantikan ' + currentSubstituteContext.nama
            + ' pada tanggal ' + currentSubstituteContext.tanggal + ' (' + sesiTxt + ')'
            + (catatan ? ' — Catatan: ' + catatan : '')
            + '. Info lengkap sudah tampil di Dashboard SIKEREN. Terima kasih.';
        let phone = rawWa.replace(/[^0-9]/g, '');
        if (phone.startsWith('0')) phone = '62' + phone.substring(1);
        const waUrl = (phone ? 'https://wa.me/' + phone : 'https://wa.me/') + '?text=' + encodeURIComponent(pesan);
        const btn = document.getElementById('btnKirimWaPengganti');
        if (btn) btn.href = waUrl;
        return true;
    }

    function submitPengganti() {
        if (!currentSubstituteContext) return;
        const selectPengganti = document.getElementById('selectPetugasPengganti');
        const selectedOpt = selectPengganti ? selectPengganti.options[selectPengganti.selectedIndex] : null;
        const userId = selectedOpt ? (selectedOpt.dataset.userid || selectPengganti.value) : selectPengganti.value;
        const userNama = selectedOpt ? (selectedOpt.dataset.nama || selectedOpt.text) : '';
        const userNip = selectedOpt ? (selectedOpt.dataset.nip || '') : '';
        const catatan = document.getElementById('modalCatatanPengganti').value;

        if (!selectPengganti.value || !userNama) {
            alert('Silakan pilih salah satu petugas pengganti!');
            return;
        }

        if (!confirm('Tunjuk ' + userNama + ' sebagai petugas pengganti?\n\nNotifikasi akan langsung dikirim ke ' + userNama + ' dan namanya akan tampil di Dashboard.')) {
            return;
        }

        const rowId = currentSubstituteContext.rowId;
        const form = document.getElementById('formStatus_' + rowId);
        const inputId = document.getElementById('pengganti_id_' + rowId);
        const inputNama = document.getElementById('pengganti_nama_' + rowId);
        const inputNip = document.getElementById('pengganti_nip_' + rowId);

        if (inputId) inputId.value = /^\d+$/.test(String(userId)) ? userId : '';
        if (inputNama) inputNama.value = userNama;
        if (inputNip) inputNip.value = userNip;

        if (catatan && form) {
            let catInput = form.querySelector('input[name="keterangan"]');
            if (!catInput) {
                catInput = document.createElement('input');
                catInput.type = 'hidden';
                catInput.name = 'keterangan';
                form.appendChild(catInput);
            }
            catInput.value = catatan;
        }

        if (form) form.submit();
    }

    function submitBroadcastPengganti() {
        if (!currentSubstituteContext) return;
        const nama = currentSubstituteContext.nama || 'petugas ini';
        const catatan = (document.getElementById('modalCatatanPengganti')?.value || '').trim();

        if (!confirm('Kirim notifikasi permintaan pengganti untuk ' + nama + ' ke SEMUA rekan se-kategori (sistem siapa cepat dia dapat)?')) {
            return;
        }

        const rowId = currentSubstituteContext.rowId;
        const form = document.getElementById('formStatus_' + rowId);
        const inputId = document.getElementById('pengganti_id_' + rowId);
        const inputNama = document.getElementById('pengganti_nama_' + rowId);

        if (currentSubstituteContext.selectEl) {
            currentSubstituteContext.selectEl.value = 'Berhalangan';
        }
        if (inputId) inputId.value = '';
        if (inputNama) inputNama.value = '';

        if (catatan && form) {
            let catInput = form.querySelector('input[name="keterangan"]');
            if (!catInput) {
                catInput = document.createElement('input');
                catInput.type = 'hidden';
                catInput.name = 'keterangan';
                form.appendChild(catInput);
            }
            catInput.value = catatan;
        }

        if (form) form.submit();
    }

    window.simpatiCalendarEntries = @json($byDate);

    function jadwalUi() {
        return {
            detailOpen: false,
            selectedDate: '',
            selectedDateFormatted: '',
            selectedDateEntries: [],
            activeDetailSesi: 'all',
            allEntriesByDate: window.simpatiCalendarEntries || {},

            openDetailTanggal(tgl, tglFormatted) {
                this.selectedDate = tgl;
                this.selectedDateFormatted = tglFormatted;
                this.selectedDateEntries = this.allEntriesByDate[tgl] || [];
                this.activeDetailSesi = 'all';
                this.detailOpen = true;
            },

            closeDetail() {
                this.detailOpen = false;
            },

            hasSessions() {
                return this.selectedDateEntries && this.selectedDateEntries.some(e => e.sesi == 1 || e.sesi == 2);
            },

            countSesi(sesiNum) {
                return (this.selectedDateEntries || []).filter(e => e.sesi == sesiNum).length;
            },

            filteredEntries() {
                if (!this.selectedDateEntries) return [];
                if (this.activeDetailSesi === 'all') {
                    return this.selectedDateEntries;
                }
                return this.selectedDateEntries.filter(e => e.sesi == this.activeDetailSesi);
            },

            addOpen: false,
            editOpen: false,
            uploadOpen: false,
            search: '',
            results: [],
            pickedName: '',
            file: '',
            form: { tanggal: '', user_id: null, nama: '', niplama: '', sesi: '', jam_mulai: '', jam_selesai: '', status: 'Terjadwal', keterangan: '' },
            editForm: {
                id: '',
                tanggal: '',
                nama: '',
                niplama: '',
                sesi: '',
                jam_mulai: '',
                jam_selesai: '',
                status: 'Terjadwal',
                keterangan: '',
                pengganti_user_id: '',
                pengganti_nama: '',
                eligible_list: [],
                is_frontliner: false,
                category_label: ''
            },

            openAdd() {
                this.form = { tanggal: '', user_id: null, nama: '', niplama: '', sesi: '', jam_mulai: '', jam_selesai: '', status: 'Terjadwal', keterangan: '' };
                this.search = '';
                this.results = [];
                this.pickedName = '';
                this.addOpen = true;
            },

            openEditJadwal(data) {
                let jamMulai = '';
                let jamSelesai = '';
                if (data.jam && data.jam.includes('-')) {
                    const parts = data.jam.split('-').map(s => s.trim());
                    jamMulai = parts[0] || '';
                    jamSelesai = parts[1] || '';
                }
                this.editForm = {
                    id: data.id,
                    tanggal: data.tanggal,
                    nama: data.nama,
                    niplama: data.niplama,
                    sesi: data.sesi || '',
                    jam_mulai: jamMulai,
                    jam_selesai: jamSelesai,
                    status: data.status || 'Terjadwal',
                    keterangan: data.keterangan || '',
                    pengganti_user_id: data.pengganti_user_id || '',
                    pengganti_nama: data.pengganti_nama || '',
                    eligible_list: [],
                    is_frontliner: false,
                    category_label: ''
                };
                this.editOpen = true;
                if (this.editForm.status === 'Diganti') {
                    this.fetchEditEligiblePengganti();
                }
            },

            onEditStatusChange() {
                if (this.editForm.status === 'Diganti') {
                    this.fetchEditEligiblePengganti();
                }
            },

            fetchEditEligiblePengganti() {
                const url = '{{ route('simpati.jadwal.pengganti') }}?tanggal=' + encodeURIComponent(this.editForm.tanggal) +
                            '&sesi=' + encodeURIComponent(this.editForm.sesi || '') +
                            '&exclude_nama=' + encodeURIComponent(this.editForm.nama) +
                            '&exclude_nip=' + encodeURIComponent(this.editForm.niplama || '') +
                            '&row_id=' + encodeURIComponent(this.editForm.id) +
                            '&grup={{ $grup }}';
                fetch(url)
                    .then(r => r.json())
                    .then(res => {
                        this.editForm.eligible_list = res.data || [];
                        this.editForm.is_frontliner = res.is_frontliner || false;
                        this.editForm.category_label = res.category || '';
                    })
                    .catch(() => {
                        this.editForm.eligible_list = [];
                    });
            },

            onEditPenggantiSelect(evt) {
                const sel = evt.target;
                const opt = sel.options[sel.selectedIndex];
                this.editForm.pengganti_nama = opt ? (opt.dataset.nama || opt.text) : '';
            },

            searchPegawai() {
                fetch('{{ route('simpati.petugas.cari') }}?q=' + encodeURIComponent(this.search || ''))
                    .then(r => r.json())
                    .then(res => { this.results = res.data || []; })
                    .catch(() => { this.results = []; });
            },

            pick(p) {
                this.form.user_id = p.id;
                this.pickedName = p.nama_lengkap + ' (' + p.niplama + ')';
                this.form.nama = '';
                this.results = [];
                this.search = '';
            },

            clearPick() {
                this.form.user_id = null;
                this.pickedName = '';
            },

            onFile(e) {
                const f = e.target.files && e.target.files[0];
                this.file = f ? f.name : '';
            },

            // Rekap Pagination & Search
            rekapSearch: '',
            rekapPerPage: 15,
            rekapCurrentPage: 1,
            rekapTotal: {{ count($entries) }},
            rekapFilteredCount: {{ count($entries) }},

            init() {
                this.$nextTick(() => {
                    this.updateRekapPagination();
                });
            },

            onRekapSearch() {
                this.rekapCurrentPage = 1;
                this.updateRekapPagination();
            },

            onRekapPerPage() {
                this.rekapCurrentPage = 1;
                this.updateRekapPagination();
            },

            updateRekapPagination() {
                const q = (this.rekapSearch || '').toLowerCase().trim();
                const rows = document.querySelectorAll('#rekapJadwalTable tbody tr.jadwal-entry-row');
                const matched = [];

                rows.forEach(r => {
                    const text = r.getAttribute('data-search') || '';
                    const match = !q || text.includes(q);
                    if (match) {
                        matched.push(r);
                        r.setAttribute('data-matched', 'true');
                    } else {
                        r.setAttribute('data-matched', 'false');
                        r.style.display = 'none';
                    }
                });

                this.rekapFilteredCount = matched.length;
                const maxPage = Math.max(1, Math.ceil(this.rekapFilteredCount / this.rekapPerPage));
                if (this.rekapCurrentPage > maxPage) {
                    this.rekapCurrentPage = 1;
                }

                const start = (this.rekapCurrentPage - 1) * this.rekapPerPage;
                const end = start + this.rekapPerPage;

                matched.forEach((r, idx) => {
                    if (idx >= start && idx < end) {
                        r.style.display = '';
                    } else {
                        r.style.display = 'none';
                    }
                });

                const emptyRow = document.getElementById('rekapJadwalEmptySearch');
                if (emptyRow) {
                    emptyRow.style.display = (this.rekapFilteredCount === 0 && this.rekapTotal > 0) ? '' : 'none';
                }
            },

            get rekapTotalPages() {
                return Math.max(1, Math.ceil(this.rekapFilteredCount / this.rekapPerPage));
            },

            get rekapFirstItem() {
                if (this.rekapFilteredCount === 0) return 0;
                return (this.rekapCurrentPage - 1) * this.rekapPerPage + 1;
            },

            get rekapLastItem() {
                return Math.min(this.rekapCurrentPage * this.rekapPerPage, this.rekapFilteredCount);
            },

            get rekapPages() {
                const total = this.rekapTotalPages;
                const cur = this.rekapCurrentPage;
                const delta = 2;
                const p = [];
                for (let i = Math.max(1, cur - delta); i <= Math.min(total, cur + delta); i++) {
                    p.push(i);
                }
                return p;
            },

            rekapGoToPage(p) {
                if (p >= 1 && p <= this.rekapTotalPages) {
                    this.rekapCurrentPage = p;
                    this.updateRekapPagination();
                    const el = document.getElementById('rekapJadwalCard');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            },

            rekapPrev() {
                if (this.rekapCurrentPage > 1) {
                    this.rekapGoToPage(this.rekapCurrentPage - 1);
                }
            },

            rekapNext() {
                if (this.rekapCurrentPage < this.rekapTotalPages) {
                    this.rekapGoToPage(this.rekapCurrentPage + 1);
                }
            },
        };
    }
</script>
@endpush
