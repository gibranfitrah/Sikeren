@extends('layouts.app')

@section('title', 'Kelola Petugas Layanan - SIMPATI')
@section('header_title', 'Kelola Petugas Layanan')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="petugasUi()">

    @php
        $pageTitle = 'Kelola Petugas Layanan';
        $pageSubtitle = 'Daftar Semua Pegawai serta petugas PST, PPID, Satpam, dan Cleaning Service dalam satu menu. Satpam dan CS merupakan kelompok terpisah.';
        $canManageAny = count($manageable) > 0;
    @endphp

    @include('admin.simpati._nav')

    {{-- BARIS ATAS: Tabs Grup Utama (Hanya tampilkan grup sesuai hak akses role admin) --}}
    @php
        $isSuperTab = \App\Support\SsoAuth::check() && \App\Support\SimpatiRoles::isSuperAdmin(\App\Support\SsoAuth::user());
    @endphp
    <div class="flex flex-wrap gap-2 mb-4">
        @if($isSuperTab || array_key_exists('pst', $grups))
        <a href="{{ route('simpati.petugas.index', ['tab' => 'pst']) }}"
           class="px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $tab === 'pst' ? 'bg-slate-900 text-white shadow-lg ring-2 ring-blue-500' : 'bg-white text-gray-500 border border-gray-200 hover:border-slate-300' }}">
            Petugas PST (Database)
            <span class="ml-1.5 px-1.5 py-0.5 rounded-md text-[10px] {{ $tab === 'pst' ? 'bg-white/20' : 'bg-gray-100' }}">{{ $tabCounts['pst'] ?? 53 }}</span>
        </a>
        @endif
        @if($isSuperTab)
        <a href="{{ route('simpati.petugas.index', ['tab' => 'semua']) }}"
           class="px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $tab === 'semua' ? 'bg-slate-900 text-white shadow-lg ring-2 ring-blue-500' : 'bg-white text-gray-500 border border-gray-200 hover:border-slate-300' }}">
            Semua Pegawai
            <span class="ml-1.5 px-1.5 py-0.5 rounded-md text-[10px] {{ $tab === 'semua' ? 'bg-white/20' : 'bg-gray-100' }}">{{ number_format($tabCounts['semua'] ?? 0) }}</span>
        </a>
        @endif
        @foreach($grups as $grup => $label)
            @if($grup !== 'pst')
                <a href="{{ route('simpati.petugas.index', ['tab' => $grup]) }}"
                   class="px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $tab === $grup ? 'bg-slate-900 text-white shadow-lg ring-2 ring-blue-500' : 'bg-white text-gray-500 border border-gray-200 hover:border-slate-300' }}">
                    {{ $label }}
                    <span class="ml-1.5 px-1.5 py-0.5 rounded-md text-[10px] {{ $tab === $grup ? 'bg-white/20' : 'bg-gray-100' }}">{{ $tabCounts[$grup] ?? 0 }}</span>
                </a>
            @endif
        @endforeach
    </div>

    @if($tab === 'pst')
        {{-- BARIS BAWAH: Sub-tab Navigasi PST: Database Petugas & Jadwal Rotasi Harian --}}
        <div class="flex flex-wrap items-center gap-2 p-1.5 bg-slate-100 rounded-2xl mb-5 w-fit border border-slate-200 shadow-2xs">
            <a href="{{ route('simpati.petugas.index', ['tab' => 'pst']) }}" 
               class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition flex items-center gap-2 bg-blue-600 text-white shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span>Database Petugas PST & Frontliner</span>
                <span class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[10px] font-black">{{ $tabCounts['pst'] ?? 53 }} Petugas</span>
            </a>
            <a href="{{ route('simpati.jadwal.index', ['grup' => 'pst']) }}" 
               class="px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-transparent text-slate-700 hover:text-blue-600 hover:bg-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span>Lihat Jadwal Rotasi Harian PST (Sesi 1 & 2)</span>
            </a>
        </div>
    @endif

    {{-- Filter & Pencarian --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 mb-5">
        <form method="GET" action="{{ route('simpati.petugas.index') }}" class="flex flex-col lg:flex-row lg:items-end gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="flex-1 min-w-0">
                <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Pencarian</label>
                <div class="relative">
                    <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"></path></svg>
                    <input type="text" name="q" value="{{ $q }}" placeholder="{{ $tab === 'semua' ? 'Cari nama, NIP, email, atau jabatan…' : 'Cari nama atau NIP petugas…' }}"
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-400 outline-none">
                </div>
            </div>

            @if($tab === 'semua')
                <div class="w-full lg:w-44">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Status Penugasan</label>
                    <select name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Semua Status</option>
                        <option value="sudah" {{ $status === 'sudah' ? 'selected' : '' }}>Sudah Penugasan</option>
                        <option value="belum" {{ $status === 'belum' ? 'selected' : '' }}>Belum Penugasan</option>
                    </select>
                </div>
                <div class="w-full lg:w-52">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Tim Kerja</label>
                    <select name="tim" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Semua Tim</option>
                        @foreach($timList as $t)
                            <option value="{{ $t }}" {{ $tim === $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="w-full sm:w-36">
                <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Per Halaman</label>
                <select name="per_page" onchange="this.form.submit()" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                    @foreach([15, 25, 50, 100] as $opt)
                        <option value="{{ $opt }}" {{ request('per_page', 15) == $opt ? 'selected' : '' }}>{{ $opt }} per hal</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-sm">Terapkan</button>
                @if($q !== '' || $status !== '' || $tim !== '' || request('per_page'))
                    <a href="{{ route('simpati.petugas.index', ['tab' => $tab]) }}" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Reset</a>
                @endif
            </div>
        </form>

        @if($tab === 'semua')
            <div class="flex flex-wrap gap-2 mt-4 pt-4 border-t border-gray-100">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-50 border border-gray-200 text-[11px] font-bold text-gray-600">
                    Total Pegawai: <span class="text-gray-900">{{ number_format($totalStaff) }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-700">
                    Sudah Penugasan: <span>{{ number_format($totalStaff - $jumlahBelum) }}</span>
                </span>
                <a href="{{ route('simpati.petugas.index', ['tab' => 'semua', 'status' => 'belum']) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-700 hover:bg-amber-100 transition">
                    Belum Mendapat Penugasan: <span>{{ number_format($jumlahBelum) }}</span>
                </a>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-4 border-t border-gray-100">
                <div class="flex items-center gap-3 flex-wrap">
                    <p class="text-xs text-gray-500">
                        Menampilkan petugas <strong>{{ \App\Support\SimpatiRoles::grupLabel($tab) }}</strong>
                        @if($tab === 'pst')
                            — Database Terpusat 53 Petugas & Frontliner (12 Kelompok Rotasi)
                        @else
                            — kelompok terpisah di bawah menu Kelola Petugas Layanan.
                        @endif
                    </p>
                    @if($tab === 'pst')
                        <div x-show="selectedIds.length > 0" class="flex items-center gap-2" x-cloak>
                            <span class="text-xs font-bold text-gray-700"><span x-text="selectedIds.length"></span> dipilih</span>
                            <button type="button" @click="bulkDelete()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                Hapus Terpilih
                            </button>
                        </div>
                    @endif
                </div>
                @if($canManageAny && in_array($tab, $manageable, true))
                    <button @click="openAddPetugas('{{ $tab }}')" type="button"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Petugas
                    </button>
                @endif
            </div>
        @endif
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            @if($tab === 'semua')
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 text-left text-[11px] uppercase tracking-wider text-gray-400">
                            <th class="px-6 py-3 font-bold whitespace-nowrap">Nama Pegawai</th>
                            <th class="px-6 py-3 font-bold whitespace-nowrap">NIP</th>
                            <th class="px-6 py-3 font-bold whitespace-nowrap">Jabatan</th>
                            <th class="px-6 py-3 font-bold whitespace-nowrap min-w-[140px]">Tim Kerja</th>
                            <th class="px-6 py-3 font-bold whitespace-nowrap min-w-[170px]">Grup Petugas</th>
                            <th class="px-6 py-3 font-bold text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($rows as $row)
                            @php
                                $u = $row['user'];
                                $assignedGrups = $row['grups']->pluck('grup')->all();
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors">
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">{{ strtoupper(substr($u->nama_lengkap ?? 'U', 0, 1)) }}</div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-800 truncate">{{ $u->nama_lengkap }}</p>
                                            <p class="text-[11px] text-gray-400 truncate">{{ $u->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 text-gray-600 whitespace-nowrap text-xs">{{ $u->nipbaru ?: ($u->niplama ?: '-') }}</td>
                                <td class="px-6 py-3.5 text-gray-600 text-xs max-w-[220px]">{{ $row['jabatan'] }}</td>
                                <td class="px-6 py-3.5 min-w-[140px]">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($row['tims'] as $t)
                                            <span class="inline-flex items-center whitespace-nowrap px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">{{ $t }}</span>
                                        @empty
                                            <span class="text-[11px] text-gray-300">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 min-w-[170px]">
                                    @if($row['sudah'])
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach($row['grups'] as $pg)
                                                <span class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-lg text-[10.5px] font-bold bg-blue-50 text-blue-700 border border-blue-200 shadow-2xs leading-normal">{{ \App\Support\SimpatiRoles::grupLabel($pg->grup) }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="inline-flex items-center whitespace-nowrap gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Belum ada penugasan
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" @click="openDetailPegawai({{ $u->id }})" title="Detail"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition">Detail</button>
                                        <button type="button" @click="openEditPegawai({{ $u->id }})" title="Edit"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition">Edit</button>
                                        <button type="button" @click="confirmHapusPegawai({{ $u->id }}, '{{ addslashes($u->nama_lengkap) }}')" title="Hapus Pegawai"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-gray-400">Tidak ada pegawai yang cocok dengan pencarian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($tab === 'pst')
                {{-- DATABASE PETUGAS PST & FRONTLINER TERPUSAT --}}
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 text-left text-[11px] uppercase tracking-wider text-gray-400">
                            <th class="px-4 py-3 text-center w-10">
                                <input type="checkbox" x-model="selectAll"
                                       @change="toggleSelectAll([{{ implode(',', $petugasList->pluck('id')->all()) }}])"
                                       class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 cursor-pointer">
                            </th>
                            <th class="px-4 py-3 font-bold">Kelompok</th>
                            <th class="px-6 py-3 font-bold">Petugas / Frontliner</th>
                            <th class="px-4 py-3 font-bold">NIP</th>
                            <th class="px-6 py-3 font-bold">Jabatan</th>
                            <th class="px-4 py-3 font-bold">Jadwal Jaga Hari Ini</th>
                            <th class="px-4 py-3 font-bold text-center">Status</th>
                            <th class="px-6 py-3 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($petugasList as $petugas)
                            @php
                                $isFrontliner = class_exists(\App\Support\PstRotationHelper::class)
                                    ? \App\Support\PstRotationHelper::isOfficialFrontliner($petugas->niplama ?? '', $petugas->nama ?? '')
                                    : ((($petugas->is_frontliner ?? false) || ($petugas->kategori_petugas ?? '') === 'frontliner'));
                                $petugasUid  = $petugas->user_id ?? null;
                                $petugasNip  = $petugas->niplama ?? null;
                                $petugasNama = $petugas->nama ?? null;
                                $dutyToday = ($petugasUid !== null ? $todayDuties->get($petugasUid) : null)
                                    ?: ($petugasNip ? $todayDuties->get($petugasNip) : null)
                                    ?: ($petugasNama ? $todayDuties->get($petugasNama) : null);
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors {{ $isFrontliner ? 'bg-purple-50/20' : '' }} {{ $petugas->is_aktif ? '' : 'opacity-60' }}">
                                <td class="px-4 py-3.5 text-center">
                                    <input type="checkbox" x-model="selectedIds" value="{{ $petugas->id }}"
                                           class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 cursor-pointer">
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex flex-col gap-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black {{ $petugas->kelompok ? 'bg-slate-100 text-slate-800 border border-slate-200' : 'bg-gray-100 text-gray-400' }}">
                                            {{ $petugas->kelompok ? 'Kelompok ' . $petugas->kelompok : 'Umum' }}
                                        </span>
                                        @if($isFrontliner)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider bg-purple-100 text-purple-800 border border-purple-200">
                                                ★ Frontliner (Baris 1)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                Petugas {{ $petugas->urutan ? $petugas->urutan : 'PST' }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl {{ $isFrontliner ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-700' }} flex items-center justify-center font-black text-xs shrink-0 overflow-hidden shadow-2xs">
                                            @if(!empty($petugas->image_path))
                                                <img src="{{ asset('assets/img/pst/' . $petugas->image_path) }}" 
                                                     onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($petugas->nama) }}&background=1e51db&color=fff';"
                                                     alt="{{ $petugas->nama }}" class="w-full h-full object-cover">
                                            @else
                                                {{ strtoupper(substr($petugas->panggilan ?: $petugas->nama, 0, 2)) }}
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="font-bold text-gray-900 truncate">{{ $petugas->nama }}</p>
                                                @if(!empty($petugas->panggilan))
                                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-semibold bg-gray-100 text-gray-600">({{ $petugas->panggilan }})</span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-gray-400 truncate">{{ $petugas->user_id ? 'Pegawai Organik BPS Prov Sultra' : 'Petugas Non-Organik' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-gray-600 font-mono text-xs whitespace-nowrap">{{ $petugas->niplama ?: ($petugas->nipbaru ?: '-') }}</td>
                                <td class="px-6 py-3.5 text-gray-600 text-xs max-w-[200px]">{{ $petugas->jabatan ?: '-' }}</td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($dutyToday)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-300 shadow-2xs animate-pulse">
                                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                            Jaga Hari Ini {{ $dutyToday->sesi ? '(Sesi ' . $dutyToday->sesi . ')' : '' }}
                                        </span>
                                    @else
                                        <span class="text-[11px] text-gray-400 italic">Tidak ada shift hari ini</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if($petugas->is_aktif)
                                        <x-badge variant="success" size="sm">Aktif</x-badge>
                                    @else
                                        <x-badge variant="neutral" size="sm">Nonaktif</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" @click="openDetailPetugas({{ $petugas->id }})" title="Detail"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition">Detail</button>
                                        @if(in_array('pst', $manageable, true))
                                            <button type="button" @click="openManagePetugas({{ $petugas->id }})" title="Edit"
                                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition">Edit</button>
                                            <button type="button" @click="confirmHapusPetugas({{ $petugas->id }}, '{{ addslashes($petugas->nama) }}')" title="Hapus Petugas"
                                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">Hapus</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-gray-400">Belum ada data petugas PST.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 text-left text-[11px] uppercase tracking-wider text-gray-400">
                            <th class="px-6 py-3 font-bold">Nama Petugas</th>
                            <th class="px-6 py-3 font-bold">NIP Lama</th>
                            <th class="px-6 py-3 font-bold">Jabatan</th>
                            <th class="px-6 py-3 font-bold">No WhatsApp</th>
                            <th class="px-6 py-3 font-bold">Status</th>
                            <th class="px-6 py-3 font-bold">Catatan</th>
                            <th class="px-6 py-3 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($petugasList as $petugas)
                            <tr class="hover:bg-gray-50/70 transition-colors {{ $petugas->is_aktif ? '' : 'opacity-60' }}">
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl {{ $petugas->user_id ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-500' }} flex items-center justify-center font-bold text-xs shrink-0">{{ strtoupper(substr($petugas->nama ?? 'P', 0, 1)) }}</div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-800 truncate">{{ $petugas->nama }}</p>
                                            <p class="text-[11px] {{ $petugas->user_id ? 'text-blue-500' : 'text-gray-400' }} truncate">{{ $petugas->user_id ? 'Pegawai BPS' : 'Petugas non-BPS' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 text-gray-600 text-xs">{{ $petugas->niplama ?: ($petugas->nipbaru ?: '-') }}</td>
                                <td class="px-6 py-3.5 text-gray-600 text-xs max-w-[220px]">{{ $petugas->jabatan ?: '-' }}</td>
                                <td class="px-6 py-3.5 text-xs">
                                    @if(!empty($petugas->no_wa))
                                        @php
                                            $cleanWa = preg_replace('/[^0-9]/', '', $petugas->no_wa);
                                            if (str_starts_with($cleanWa, '0')) {
                                                $cleanWa = '62' . substr($cleanWa, 1);
                                            }
                                        @endphp
                                        <a href="https://wa.me/{{ $cleanWa }}" target="_blank"
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 font-semibold transition" title="Hubungi via WhatsApp">
                                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766 0-3.18-2.588-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.101.005.237-.038.37.28.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.087-.179.182-.077.357.101.174.449.741.964 1.2.664.593 1.224.776 1.397.863.173.087.275.072.376-.043.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.044.073.044.419-.1.824z"/></svg>
                                            <span>{{ $petugas->no_wa }}</span>
                                        </a>
                                    @else
                                        <span class="text-gray-400 italic">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5">
                                    @if($petugas->is_aktif)
                                        <x-badge variant="success" size="sm">Aktif</x-badge>
                                    @else
                                        <x-badge variant="neutral" size="sm">Nonaktif</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-gray-500 text-xs max-w-[200px]">{{ \Illuminate\Support\Str::limit($petugas->catatan ?: '-', 60) }}</td>
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" @click="openDetailPetugas({{ $petugas->id }})" title="Detail"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition">Detail</button>
                                        @if(in_array($tab, $manageable, true))
                                            <button type="button" @click="openManagePetugas({{ $petugas->id }})" title="Edit"
                                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition">Edit</button>
                                            <form method="POST" action="{{ route('simpati.petugas.destroy', $petugas->id) }}" class="inline"
                                                  onsubmit="return confirm('Hapus {{ addslashes($petugas->nama) }} dari {{ \App\Support\SimpatiRoles::grupLabel($tab) }}? Akun pegawai TIDAK ikut terhapus.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus dari grup"
                                                        class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center">
                                <p class="text-sm font-bold text-gray-500">Belum ada petugas {{ \App\Support\SimpatiRoles::grupLabel($tab) }}</p>
                                <p class="text-xs text-gray-400 mt-1">Klik "Tambah Petugas" untuk menugaskan pegawai ke grup ini.</p>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if($pagination->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $pagination->links('vendor.pagination.tailwind') }}
            </div>
        @endif
    </div>

    {{-- ===== Modal: Detail Pegawai (tab Semua) ===== --}}
    <div x-show="detailPegawai" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-slate-900/60" @click="detailPegawai = null"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-xl p-6 sm:p-7" @click.outside="detailPegawai = null" x-transition>
            <template x-if="detailPegawai">
                <div>
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center font-black shrink-0"
                                 x-text="(detailPegawai.nama_lengkap || 'U').charAt(0).toUpperCase()"></div>
                            <div class="min-w-0">
                                <h3 class="text-lg font-black text-gray-900 truncate" x-text="detailPegawai.nama_lengkap"></h3>
                                <p class="text-xs text-gray-400" x-text="detailPegawai.email"></p>
                            </div>
                        </div>
                        <button type="button" @click="detailPegawai = null" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
                    </div>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm mb-5">
                        <div><dt class="text-[11px] font-bold text-gray-400 uppercase">NIP Lama</dt><dd class="font-semibold text-gray-800" x-text="detailPegawai.niplama || '-'"></dd></div>
                        <div><dt class="text-[11px] font-bold text-gray-400 uppercase">NIP Baru</dt><dd class="font-semibold text-gray-800" x-text="detailPegawai.nipbaru || '-'"></dd></div>
                        <div class="col-span-2"><dt class="text-[11px] font-bold text-gray-400 uppercase">Jabatan</dt><dd class="font-semibold text-gray-800" x-text="detailPegawai.jabatan"></dd></div>
                        <div class="col-span-2">
                            <dt class="text-[11px] font-bold text-gray-400 uppercase mb-1">Tim Kerja</dt>
                            <dd class="flex flex-wrap gap-1">
                                <template x-if="!detailPegawai.tims || detailPegawai.tims.length === 0"><span class="text-xs text-gray-300">—</span></template>
                                <template x-for="t in (detailPegawai.tims || [])" :key="t">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200" x-text="t"></span>
                                </template>
                            </dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-[11px] font-bold text-gray-400 uppercase mb-1">Grup Petugas</dt>
                            <dd class="flex flex-wrap gap-1">
                                <template x-if="!detailPegawai.grups || detailPegawai.grups.length === 0">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Belum ada penugasan</span>
                                </template>
                                <template x-for="g in (detailPegawai.grups || [])" :key="g.grup">
                                    <span class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-lg text-[10.5px] font-bold bg-blue-50 text-blue-700 border border-blue-200 shadow-2xs leading-normal" x-text="g.label + (g.is_aktif ? '' : ' (Nonaktif)')"></span>
                                </template>
                            </dd>
                        </div>
                    </dl>

                    @if($canManageAny)
                        <div class="border-t border-gray-100 pt-4">
                            <p class="text-[11px] font-bold text-gray-400 uppercase mb-2">Tambahkan ke Grup Petugas</p>
                            <form method="POST" action="{{ route('simpati.petugas.store') }}" class="flex gap-2" x-show="availableGrupsForDetail().length > 0">
                                @csrf
                                <input type="hidden" name="grup" :value="availableGrupsForDetail()[0] || ''">
                                <input type="hidden" name="user_id" :value="detailPegawai ? detailPegawai.id : ''">
                                <select class="flex-1 px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white outline-none focus:ring-2 focus:ring-blue-500"
                                        name="grup" x-model="assignGrup">
                                    <template x-for="g in availableGrupsForDetail()" :key="g">
                                        <option :value="g" x-text="grupLabels[g]"></option>
                                    </template>
                                </select>
                                <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">Tugaskan</button>
                            </form>
                            <p x-show="detailPegawai && availableGrupsForDetail().length === 0" class="text-xs text-gray-400">Sudah bertugas di semua grup yang Anda kelola.</p>
                        </div>
                    @endif
                </div>
            </template>
        </div>
    </div>

    {{-- ===== Modal: Edit Pegawai (endpoint SIMPATI lama) ===== --}}
    <div x-show="editPegawai" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-slate-900/60" @click="editPegawai = null"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-xl p-6 sm:p-7" @click.outside="editPegawai = null" x-transition>
            <template x-if="editPegawai">
                <form method="POST" :action="'{{ url('admin/simpati/pegawai') }}/' + editPegawai.id + '/update'">
                    @csrf
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div>
                            <h3 class="text-lg font-black text-gray-900">Edit Data Pegawai</h3>
                            <p class="text-xs text-gray-400">Menggunakan endpoint edit SIMPATI yang sudah ada.</p>
                        </div>
                        <button type="button" @click="editPegawai = null" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" required x-model="editPegawai.nama_lengkap"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Email</label>
                                <input type="email" name="email" x-model="editPegawai.email"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Tim Kerja Utama</label>
                                <select name="tim_utama" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">— Tidak diubah —</option>
                                    @foreach($timList as $t)
                                        <option value="{{ $t }}">{{ $t }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Jabatan</label>
                            <input type="text" name="nm_jabatan" x-model="editPegawai.jabatan"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 mt-6">
                        <button type="button" @click="editPegawai = null" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Batal</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">Simpan Perubahan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    {{-- ===== Modal: Tambah Petugas (tab grup) ===== --}}
    <div x-show="addPetugas" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-slate-900/60" @click="addPetugas = false"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-xl p-6 sm:p-7" @click.outside="addPetugas = false" x-transition>
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h3 class="text-lg font-black text-gray-900">Tambah Petugas</h3>
                    <p class="text-xs text-gray-400">Grup: <span class="font-bold text-blue-600" x-text="grupLabels[addGrup]"></span></p>
                </div>
                <button type="button" @click="addPetugas = false" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <div class="flex gap-2 mb-4">
                <button type="button" @click="addMode = 'pegawai'" :class="addMode === 'pegawai' ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-500'" class="px-3.5 py-2 rounded-xl text-xs font-bold transition">Pilih Pegawai BPS</button>
                <button type="button" @click="addMode = 'manual'" :class="addMode === 'manual' ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-500'" class="px-3.5 py-2 rounded-xl text-xs font-bold transition">Petugas Non-BPS</button>
            </div>

            <form method="POST" action="{{ route('simpati.petugas.store') }}">
                @csrf
                <input type="hidden" name="grup" :value="addGrup">

                <div x-show="addMode === 'pegawai'" class="space-y-3">
                    <div>
                        <label for="petugas-add-search" class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Cari Pegawai</label>
                        <input type="text" id="petugas-add-search" autocomplete="off"
                               x-model="addSearch" @input.debounce.300ms="searchPegawai()" placeholder="Ketik nama atau NIP…"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-400">
                        <input type="hidden" name="user_id" :value="addUserId">
                        <div class="relative z-20">
                            <div class="mt-2 max-h-52 overflow-y-auto rounded-xl border border-gray-100 bg-white shadow-sm divide-y divide-gray-50" x-show="addResults.length > 0">
                                <template x-for="p in addResults" :key="p.id">
                                    <button type="button" @click="pickPegawai(p)"
                                            class="w-full text-left px-3.5 py-2.5 text-sm flex items-center justify-between gap-2 transition"
                                            :class="addUserId === p.id ? 'bg-blue-50' : 'hover:bg-gray-50'">
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-gray-800 truncate" x-text="p.nama_lengkap"></span>
                                            <span class="block text-[11px] text-gray-400 truncate" x-text="p.niplama + ' · ' + p.nm_jabatan"></span>
                                        </span>
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-gray-100 text-gray-500 shrink-0" x-show="p.grups.length" x-text="p.grups.length + ' grup'"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <p x-show="addSearch.length > 0 && addResults.length === 0" class="text-xs text-gray-400 mt-2">Pegawai tidak ditemukan.</p>
                    </div>
                    <p class="text-xs text-gray-500 bg-gray-50 rounded-xl px-3 py-2.5" x-show="addUserId">
                        Dipilih: <span class="font-bold text-gray-800" x-text="addPickedName"></span>
                    </p>
                </div>

                <div x-show="addMode === 'manual'" class="space-y-3" style="display:none">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Nama Petugas <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama" placeholder="Nama lengkap petugas (mis. petugas keamanan dari pihak ketiga)"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">NIP Lama (opsional)</label>
                        <input type="text" name="niplama" maxlength="15"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div x-show="addGrup === 'pst'" class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 bg-blue-50/50 rounded-2xl border border-blue-100 mt-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Peran PST</label>
                        <select name="kategori_petugas" class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs bg-white">
                            <option value="petugas">Petugas PST</option>
                            <option value="frontliner">Frontliner (Baris 1)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Kelompok (1-12)</label>
                        <input type="number" name="kelompok" min="1" max="12" placeholder="1-12"
                               class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Urutan Baris</label>
                        <input type="number" name="urutan" min="1" max="10" placeholder="1-4"
                               class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs bg-white">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Nomor WhatsApp (opsional)</label>
                    <input type="text" name="no_wa" placeholder="Contoh: 08123456789 atau 628123456789" maxlength="30"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="mt-4">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Catatan (opsional)</label>
                    <input type="text" name="catatan" maxlength="500"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" @click="addPetugas = false" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">Simpan Petugas</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== Modal: Detail Petugas (tab grup) ===== --}}
    <div x-show="detailPetugas" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-slate-900/60" @click="detailPetugas = null"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-lg p-6 sm:p-7" @click.outside="detailPetugas = null" x-transition>
            <template x-if="detailPetugas">
                <div>
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center font-black shrink-0" x-text="(detailPetugas.nama || 'P').charAt(0).toUpperCase()"></div>
                            <div class="min-w-0">
                                <h3 class="text-lg font-black text-gray-900 truncate" x-text="detailPetugas.nama"></h3>
                                <p class="text-xs" :class="detailPetugas.user_id ? 'text-blue-500' : 'text-gray-400'" x-text="detailPetugas.user_id ? 'Pegawai BPS' : 'Petugas non-BPS'"></p>
                            </div>
                        </div>
                        <button type="button" @click="detailPetugas = null" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                        <div><dt class="text-[11px] font-bold text-gray-400 uppercase">Grup</dt><dd class="font-semibold text-gray-800" x-text="grupLabels[detailPetugas.grup]"></dd></div>
                        <div><dt class="text-[11px] font-bold text-gray-400 uppercase">Status</dt><dd class="font-semibold" x-text="detailPetugas.is_aktif ? 'Aktif' : 'Nonaktif'"></dd></div>
                        <div><dt class="text-[11px] font-bold text-gray-400 uppercase">NIP Lama</dt><dd class="font-semibold text-gray-800" x-text="detailPetugas.niplama || '-'"></dd></div>
                        <div><dt class="text-[11px] font-bold text-gray-400 uppercase">NIP Baru</dt><dd class="font-semibold text-gray-800" x-text="detailPetugas.nipbaru || '-'"></dd></div>
                        <div><dt class="text-[11px] font-bold text-gray-400 uppercase">WhatsApp</dt><dd class="font-semibold text-gray-800" x-text="detailPetugas.no_wa || '-'"></dd></div>
                        <div class="col-span-2"><dt class="text-[11px] font-bold text-gray-400 uppercase">Jabatan</dt><dd class="font-semibold text-gray-800" x-text="detailPetugas.jabatan || '-'"></dd></div>
                        <div class="col-span-2"><dt class="text-[11px] font-bold text-gray-400 uppercase">Email</dt><dd class="font-semibold text-gray-800" x-text="(detailPetugas.user && detailPetugas.user.email) || '-'"></dd></div>
                        <div class="col-span-2"><dt class="text-[11px] font-bold text-gray-400 uppercase">Catatan</dt><dd class="text-gray-700" x-text="detailPetugas.catatan || '-'"></dd></div>
                    </dl>
                </div>
            </template>
        </div>
    </div>

    {{-- ===== Modal: Edit Petugas (tab grup) ===== --}}
    <div x-show="managePetugas" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-slate-900/60" @click="managePetugas = null"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-lg p-6 sm:p-7" @click.outside="managePetugas = null" x-transition>
            <template x-if="managePetugas">
                <form method="POST" :action="'{{ url('admin/simpati/petugas') }}/' + managePetugas.id + '/update'">
                    @csrf
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div class="min-w-0">
                            <h3 class="text-lg font-black text-gray-900 truncate" x-text="managePetugas.nama"></h3>
                            <p class="text-xs text-gray-400">Edit data petugas <span x-text="grupLabels[managePetugas.grup]"></span></p>
                        </div>
                        <button type="button" @click="managePetugas = null" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Status Keanggotaan</label>
                                <select name="is_aktif" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="1" :selected="managePetugas.is_aktif ? 'selected' : null">Aktif</option>
                                    <option value="0" :selected="!managePetugas.is_aktif ? 'selected' : null">Nonaktif</option>
                                </select>
                            </div>
                            <div x-show="moveableGrups().length > 0">
                                <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Pindah Grup</label>
                                <select name="grup" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">— Tetap —</option>
                                    <template x-for="g in moveableGrups()" :key="g">
                                        <option :value="g" x-text="grupLabels[g]"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                        <div x-show="managePetugas.grup === 'pst'" class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 bg-blue-50/50 rounded-2xl border border-blue-100">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Peran PST</label>
                                <select name="kategori_petugas" x-model="managePetugas.kategori_petugas"
                                        class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs bg-white">
                                    <option value="frontliner">Frontliner (Baris 1)</option>
                                    <option value="petugas">Petugas PST</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Kelompok (1-12)</label>
                                <input type="number" name="kelompok" min="1" max="12" x-model="managePetugas.kelompok"
                                       class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs bg-white">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Urutan Baris</label>
                                <input type="number" name="urutan" min="1" max="10" x-model="managePetugas.urutan"
                                       class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs bg-white">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Nomor WhatsApp</label>
                            <input type="text" name="no_wa" x-model="managePetugas.no_wa" placeholder="Contoh: 08123456789 atau 628123456789" maxlength="30"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Catatan</label>
                            <textarea name="catatan" rows="3" x-model="managePetugas.catatan"
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 mt-6">
                        <button type="button" @click="managePetugas = null" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Batal</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">Simpan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    {{-- Data untuk Alpine --}}
    @php
        $rowsJson = collect($rows)->values();
        $petugasJson = $tab === 'semua'
            ? collect()
            : collect($petugasList->items());
        $detailJson = $rowsJson->map(fn ($r) => [
            'id' => $r['user']->id,
            'nama_lengkap' => $r['user']->nama_lengkap,
            'niplama' => $r['user']->niplama,
            'nipbaru' => $r['user']->nipbaru,
            'email' => $r['user']->email,
            'jabatan' => $r['jabatan'],
            'tims' => $r['tims'],
            'grups' => $r['grups']->map(fn ($g) => ['grup' => $g->grup, 'label' => \App\Support\SimpatiRoles::grupLabel($g->grup), 'is_aktif' => (bool) $g->is_aktif])->values(),
        ])->values();
    @endphp
    <script>
        window.SIMP_ROWS = @json($rowsJson);
        window.SIMP_PETUGAS = @json($petugasJson);
        window.SIMP_MANAGEABLE = @json($manageable);
        window.SIMP_GRUP_LABELS = @json($grups);
        window.SIMP_DETAIL_ROWS = @json($detailJson);
    </script>
</div>
@endsection

@push('scripts')
<script>
    function petugasUi() {
        return {
            detailPegawai: null,
            editPegawai: null,
            detailPetugas: null,
            managePetugas: null,
            addPetugas: false,
            addGrup: 'pst',
            addMode: 'pegawai',
            addSearch: '',
            addResults: [],
            addUserId: null,
            addPickedName: '',
            assignGrup: '',
            selectedIds: [],
            selectAll: false,
            grupLabels: window.SIMP_GRUP_LABELS,

            toggleSelectAll(allIds) {
                if (this.selectAll) {
                    this.selectedIds = [...allIds];
                } else {
                    this.selectedIds = [];
                }
            },

            bulkDelete() {
                if (this.selectedIds.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pilih Petugas',
                        text: 'Silakan centang minimal satu petugas yang ingin dihapus.'
                    });
                    return;
                }
                Swal.fire({
                    title: 'Hapus ' + this.selectedIds.length + ' Petugas Terpilih?',
                    text: 'Data petugas yang dipilih akan dihapus dari database PST.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus Terpilih!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = '{{ route('simpati.petugas.bulk_destroy') }}';
                        
                        const csrf = document.createElement('input');
                        csrf.type = 'hidden';
                        csrf.name = '_token';
                        csrf.value = '{{ csrf_token() }}';
                        form.appendChild(csrf);

                        this.selectedIds.forEach(id => {
                            const inp = document.createElement('input');
                            inp.type = 'hidden';
                            inp.name = 'ids[]';
                            inp.value = id;
                            form.appendChild(inp);
                        });

                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            },

            confirmHapusPetugas(id, nama) {
                Swal.fire({
                    title: 'Hapus ' + nama + '?',
                    text: 'Petugas akan dihapus dari database ini. Akun pegawai tidak ikut terhapus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = '{{ url('/admin/simpati/petugas') }}/' + id;
                        
                        const csrf = document.createElement('input');
                        csrf.type = 'hidden';
                        csrf.name = '_token';
                        csrf.value = '{{ csrf_token() }}';
                        form.appendChild(csrf);

                        const method = document.createElement('input');
                        method.type = 'hidden';
                        method.name = '_method';
                        method.value = 'DELETE';
                        form.appendChild(method);

                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            },

            confirmHapusPegawai(id, nama) {
                Swal.fire({
                    title: 'Hapus Pegawai ' + nama + '?',
                    text: 'Apakah Anda yakin ingin menghapus akun pegawai ini dari sistem SIKEREN?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus Pegawai!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = '{{ url('/admin/simpati/pegawai') }}/' + id;
                        
                        const csrf = document.createElement('input');
                        csrf.type = 'hidden';
                        csrf.name = '_token';
                        csrf.value = '{{ csrf_token() }}';
                        form.appendChild(csrf);

                        const method = document.createElement('input');
                        method.type = 'hidden';
                        method.name = '_method';
                        method.value = 'DELETE';
                        form.appendChild(method);

                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            },

            availableGrupsForDetail() {
                if (!this.detailPegawai) return [];
                const assigned = (this.detailPegawai.grups || []).map(g => g.grup);
                return window.SIMP_MANAGEABLE.filter(g => !assigned.includes(g));
            },

            openDetailPegawai(id) {
                const row = window.SIMP_DETAIL_ROWS.find(r => r.id === id);
                if (!row) return;
                this.detailPegawai = row;
                this.assignGrup = '';
                this.$nextTick(() => { this.assignGrup = this.availableGrupsForDetail()[0] || ''; });
            },

            openEditPegawai(id) {
                const row = window.SIMP_DETAIL_ROWS.find(r => r.id === id);
                if (!row) return;
                this.editPegawai = { id: row.id, nama_lengkap: row.nama_lengkap, email: row.email, jabatan: row.jabatan };
            },

            openDetailPetugas(id) {
                const row = window.SIMP_PETUGAS.find(r => r.id === id);
                if (row) this.detailPetugas = row;
            },

            openManagePetugas(id) {
                const row = window.SIMP_PETUGAS.find(r => r.id === id);
                if (row) {
                    this.managePetugas = {
                        id: row.id,
                        nama: row.nama,
                        panggilan: row.panggilan || '',
                        grup: row.grup,
                        kategori_petugas: row.kategori_petugas || 'petugas',
                        kelompok: row.kelompok || '',
                        urutan: row.urutan || 2,
                        is_aktif: row.is_aktif,
                        no_wa: row.no_wa || '',
                        catatan: row.catatan || ''
                    };
                }
            },

            moveableGrups() {
                if (!this.managePetugas) return [];
                return window.SIMP_MANAGEABLE.filter(g => g !== this.managePetugas.grup);
            },

            openAddPetugas(grup) {
                this.addGrup = grup;
                this.addMode = 'pegawai';
                this.addSearch = '';
                this.addResults = [];
                this.addUserId = null;
                this.addPickedName = '';
                this.addPetugas = true;
                this.searchPegawai();
            },

            searchPegawai() {
                const q = encodeURIComponent(this.addSearch || '');
                fetch('{{ route('simpati.petugas.cari') }}?q=' + q)
                    .then(r => r.json())
                    .then(res => { this.addResults = res.data || []; })
                    .catch(() => { this.addResults = []; });
            },

            pickPegawai(p) {
                this.addUserId = p.id;
                this.addPickedName = p.nama_lengkap + ' (' + p.niplama + ')';
            },
        };
    }
</script>
@endpush
