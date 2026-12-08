@extends('layouts.app')

@section('title', 'Pengelolaan Pakaian Dinas & Hari Besar - SIKEREN')
@section('header_title', 'Pengelolaan Pakaian & Hari Besar')

@section('content')
<style>
    [x-cloak] { display: none !important; }
</style>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6" x-data="pakaianManager()" x-init="init()">
    {{-- Top Hero Header --}}
    <div class="relative overflow-hidden rounded-3xl p-6 sm:p-8 text-white shadow-xl border border-blue-500/30"
         style="background: linear-gradient(135deg, #0f2f64 0%, #1e51db 60%, #1d4ed8 100%);">
        <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(rgba(255,255,255,0.4) 1px, transparent 1px); background-size: 24px 24px;"></div>
        <div class="relative z-10 flex flex-col md:flex-row items-start gap-4 sm:gap-6">
            {{-- Tombol Kembali ke Dashboard (di kiri atas) --}}
            <div class="shrink-0">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-2xl bg-white/15 hover:bg-white/25 active:scale-95 text-white text-xs sm:text-sm font-bold transition-all flex items-center gap-2 border border-white/25 shadow-sm backdrop-blur-sm group">
                    <svg class="w-4 h-4 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Dashboard</span>
                </a>
            </div>

            {{-- Tulisan di samping tombol kembali --}}
            <div class="flex-1 min-w-0">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 text-xs font-semibold border border-white/30 backdrop-blur-sm">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    Pengaturan Seragam & Hari Besar
                </div>
                <h2 class="text-2xl sm:text-3xl font-black tracking-tight mt-2.5">Pengelolaan Pakaian & Hari Besar</h2>
                <p class="text-xs sm:text-sm text-blue-100 mt-1 max-w-2xl leading-relaxed">
                    Sesuaikan aturan berpakaian dinas harian, peringatan hari besar, dan siapkan jenis pakaian lainnya seperti baju adat atau seragam khusus.
                </p>
            </div>
        </div>
    </div>

    {{-- Alert Success / Error --}}
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-3 shadow-xs">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold flex items-center gap-3 shadow-xs">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Tabs Navigation --}}
    <div class="flex items-center justify-between flex-wrap gap-3 border-b border-gray-200 pb-2">
        <div class="flex items-center gap-2 p-1 bg-white rounded-2xl border border-gray-200 shadow-2xs">
            <button type="button" @click="updateTabUrl('pakaian')"
                    :class="activeTab === 'pakaian' ? 'bg-blue-600 text-white font-extrabold shadow-xs' : 'text-gray-600 hover:text-gray-900 font-semibold'"
                    class="px-5 py-2.5 rounded-xl text-xs sm:text-sm transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span>Daftar Pakaian Dinas</span>
                <span class="px-2 py-0.5 rounded-full text-[10px]" :class="activeTab === 'pakaian' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600'">
                    {{ count($pakaianList) }}
                </span>
            </button>
            <button type="button" @click="updateTabUrl('hari_besar')"
                    :class="activeTab === 'hari_besar' ? 'bg-blue-600 text-white font-extrabold shadow-xs' : 'text-gray-600 hover:text-gray-900 font-semibold'"
                    class="px-5 py-2.5 rounded-xl text-xs sm:text-sm transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Hari Besar & Upacara</span>
                <span class="px-2 py-0.5 rounded-full text-[10px]" :class="activeTab === 'hari_besar' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600'">
                    {{ count($hariBesarList) }}
                </span>
            </button>
        </div>

        <div>
            <template x-if="activeTab === 'pakaian'">
                <button type="button" @click="openAddPakaian()"
                        class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold transition flex items-center gap-2 shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>+ Tambah Pakaian Baru</span>
                </button>
            </template>
            <template x-if="activeTab === 'hari_besar'">
                <button type="button" @click="openAddHariBesar()"
                        class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-bold transition flex items-center gap-2 shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>+ Tambah Hari Besar</span>
                </button>
            </template>
        </div>
    </div>

    {{-- TAB 1: DAFTAR PAKAIAN DINAS --}}
    <div x-show="activeTab === 'pakaian'" x-cloak class="space-y-4">
        <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 uppercase tracking-wider">Aturan Pakaian Dinas Terdaftar</h3>
                    <p class="text-xs text-gray-500">Mencakup pakaian harian (Senin - Jumat), hari besar, baju adat, dan pakaian khusus.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-3.5">Logo</th>
                            <th class="px-5 py-3.5">Nama Pakaian / Hari</th>
                            <th class="px-5 py-3.5">Kategori</th>
                            <th class="px-5 py-3.5">Baju / Atasan</th>
                            <th class="px-5 py-3.5">Celana / Bawahan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($pakaianList as $p)
                            <tr class="hover:bg-blue-50/40 transition">
                                <td class="px-5 py-3.5">
                                    @php
                                        $pRuleArr = [
                                            'atasan'    => $p->atasan,
                                            'bawahan'   => $p->bawahan,
                                            'nama_hari' => $p->nama_hari,
                                            'kategori'  => $p->kategori,
                                            'logo'      => $p->logo,
                                            'is_korpri' => ($p->kategori === 'hari_besar' || stripos($p->atasan ?? '', 'korpri') !== false),
                                        ];
                                    @endphp
                                    <div class="flex items-center gap-1.5">
                                        @if(\App\Support\DressCodeHelper::isAdatDressCode($pRuleArr))
                                            <div class="w-8 h-8 rounded-lg flex items-center justify-center shadow-2xs bg-white border border-rose-200 p-0.5" title="Atribut Adat: Kampurui">
                                                {!! \App\Support\DressCodeHelper::renderKampuruiSvg('w-6 h-6') !!}
                                            </div>
                                        @endif
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shadow-2xs bg-white border border-gray-200 p-0.5" title="Atasan: {{ $p->atasan }}">
                                            {!! \App\Support\DressCodeHelper::renderShirtSvg($pRuleArr, 'w-6 h-6') !!}
                                        </div>
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shadow-2xs bg-white border border-gray-200 p-0.5" title="Bawahan: {{ $p->bawahan }}">
                                            {!! \App\Support\DressCodeHelper::renderPantsSvg(['bawahan' => $p->bawahan], 'w-6 h-6') !!}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-900">
                                    {{ $p->nama_hari }}
                                    @if(!empty($p->deskripsi))
                                        <p class="text-[10px] text-gray-400 font-normal mt-0.5">{{ $p->deskripsi }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($p->kategori === 'harian')
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Harian</span>
                                    @elseif($p->kategori === 'hari_besar')
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Hari Besar</span>
                                    @elseif($p->kategori === 'adat')
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Baju Adat</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">Khusus</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-gray-800">{{ $p->atasan }}</td>
                                <td class="px-5 py-3.5 font-medium text-gray-600">{{ $p->bawahan }}</td>
                                <td class="px-5 py-3.5">
                                    @if($p->is_aktif)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-500">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openEditPakaian({{ json_encode($p) }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-bold text-[11px] transition">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.pakaian.destroy', $p->id) }}"
                                              onsubmit="return confirmDeletePakaian(event, '{{ addslashes($p->nama_hari) }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 font-bold text-[11px] transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-400">Belum ada data pakaian dinas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 2: HARI BESAR & UPACARA --}}
    <div x-show="activeTab === 'hari_besar'" x-cloak class="space-y-4">
        <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 uppercase tracking-wider">Kalender Peringatan Hari Besar BPS</h3>
                    <p class="text-xs text-gray-500">Pengaturan pakaian khusus (Batik KORPRI / Baju Adat) untuk hari-hari besar dan upacara.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-3.5">Tanggal / Siklus</th>
                            <th class="px-5 py-3.5">Nama Peringatan</th>
                            <th class="px-5 py-3.5">Ketentuan Pakaian</th>
                            <th class="px-5 py-3.5">Keterangan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($hariBesarList as $hb)
                            <tr class="hover:bg-amber-50/40 transition">
                                <td class="px-5 py-3.5 font-bold text-blue-900 whitespace-nowrap">
                                    @if($hb->is_recurring_monthly)
                                        <span class="px-2 py-0.5 rounded-md bg-blue-100 text-blue-800 text-[10px] font-extrabold">Tgl 17 Bulanan</span>
                                    @else
                                        <span class="font-mono text-gray-800">{{ $hb->tanggal_format }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-900">{{ $hb->nama_peringatan }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200 font-bold">
                                        {!! \App\Support\DressCodeHelper::renderLogoSvg($hb->logo ?: 'korpri', 'w-3.5 h-3.5') !!}
                                        <span>{{ $hb->jenis_pakaian }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-gray-500 max-w-xs">{{ $hb->keterangan ?: '—' }}</td>
                                <td class="px-5 py-3.5">
                                    @if($hb->is_aktif)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-500">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openEditHariBesar({{ json_encode($hb) }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-bold text-[11px] transition">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.hari_besar.destroy', $hb->id) }}"
                                              onsubmit="return confirmDeleteHariBesar(event, '{{ addslashes($hb->nama_peringatan) }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 font-bold text-[11px] transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">Belum ada agenda hari besar terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT PAKAIAN --}}
    <div x-show="modalPakaianOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" style="display:none">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg p-6 sm:p-7 space-y-4 max-h-[90vh] overflow-y-auto" @click.outside="modalPakaianOpen = false">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="text-base font-extrabold text-gray-900" x-text="pakaianForm.id ? 'Edit Data Pakaian Dinas' : 'Tambah Pakaian Dinas Baru'"></h3>
                <button type="button" @click="modalPakaianOpen = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form id="formPakaian" @submit.prevent="savePakaian($event)" :action="pakaianForm.id ? ('/admin/pakaian-dinas/update/' + pakaianForm.id) : '/admin/pakaian-dinas/store'" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Hari / Pakaian <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_hari" x-model="pakaianForm.nama_hari" required placeholder="Contoh: Senin, Baju Adat Tradisional, dll."
                           class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kategori <span class="text-rose-500">*</span></label>
                        <select name="kategori" x-model="pakaianForm.kategori" required
                                class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                            <option value="harian">Harian (Senin - Jumat)</option>
                            <option value="hari_besar">Hari Besar</option>
                            <option value="adat">Baju Adat Tradisional</option>
                            <option value="khusus">Pakaian Khusus / Lapangan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Pilihan Logo / Icon <span class="text-rose-500">*</span></label>
                        <select name="logo" x-model="pakaianForm.logo" required
                                class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                            <option value="bps">Kemeja / Logo BPS</option>
                            <option value="korpri">Batik KORPRI</option>
                            <option value="batik">Batik Nusantara</option>
                            <option value="adat">Baju Adat Tradisional</option>
                            <option value="khusus">Rompi / Lapangan</option>
                            <option value="olahraga">Pakaian Olahraga</option>
                        </select>
                    </div>
                </div>

                {{-- Opsi Hari Kerja jika kategori harian --}}
                <div x-show="pakaianForm.kategori === 'harian'" class="p-3 bg-blue-50/60 rounded-xl border border-blue-100">
                    <label class="block text-xs font-bold text-blue-950 uppercase mb-1">Penerapan Hari Kerja</label>
                    <select name="hari_kode" x-model="pakaianForm.hari_kode"
                            class="w-full px-3.5 py-2 rounded-xl border border-blue-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white font-semibold">
                        <option :value="1">Hari Senin</option>
                        <option :value="2">Hari Selasa</option>
                        <option :value="3">Hari Rabu</option>
                        <option :value="4">Hari Kamis</option>
                        <option :value="5">Hari Jumat</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-gray-700 uppercase">Baju / Atasan <span class="text-rose-500">*</span></label>
                        <span class="text-[10px] text-gray-400">Pilih cepat atau ketik sendiri</span>
                    </div>
                    <input type="text" name="atasan" x-model="pakaianForm.atasan" required placeholder="Contoh: Kemeja Orange / Baju Batik KORPRI"
                           class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none mb-2">
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="pakaianForm.atasan = 'Kemeja Orange'; pakaianForm.logo = 'bps'" class="px-2 py-0.5 rounded-lg bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold hover:bg-orange-100">Kemeja Orange</button>
                        <button type="button" @click="pakaianForm.atasan = 'Kemeja Navy'; pakaianForm.logo = 'bps'" class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold hover:bg-blue-100">Kemeja Navy</button>
                        <button type="button" @click="pakaianForm.atasan = 'Kemeja Putih'; pakaianForm.logo = 'bps'" class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-800 border border-slate-300 text-[10px] font-bold hover:bg-slate-200">Kemeja Putih</button>
                        <button type="button" @click="pakaianForm.atasan = 'Batik Nusantara'; pakaianForm.logo = 'batik'" class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold hover:bg-amber-100">Batik Nusantara</button>
                        <button type="button" @click="pakaianForm.atasan = 'Baju Batik KORPRI'; pakaianForm.logo = 'korpri'" class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold hover:bg-indigo-100">Batik KORPRI</button>
                        <button type="button" @click="pakaianForm.atasan = 'Pakaian Adat Sulawesi Tenggara'; pakaianForm.logo = 'adat'; pakaianForm.kategori = 'adat'" class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold hover:bg-rose-100">Baju Adat Sultra</button>
                        <button type="button" @click="pakaianForm.atasan = 'Kemeja Rompi Sensus / Lapangan'; pakaianForm.logo = 'khusus'; pakaianForm.kategori = 'khusus'" class="px-2 py-0.5 rounded-lg bg-teal-50 text-teal-700 border border-teal-200 text-[10px] font-bold hover:bg-teal-100">Rompi Lapangan</button>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-gray-700 uppercase">Celana / Bawahan <span class="text-rose-500">*</span></label>
                        <span class="text-[10px] text-gray-400">Pilih cepat atau ketik sendiri</span>
                    </div>
                    <input type="text" name="bawahan" x-model="pakaianForm.bawahan" required placeholder="Contoh: Celana Hitam / Rok Hitam"
                           class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none mb-2">
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="pakaianForm.bawahan = 'Celana Hitam'" class="px-2 py-0.5 rounded-lg bg-gray-100 text-gray-800 border border-gray-300 text-[10px] font-bold hover:bg-gray-200">Celana Hitam</button>
                        <button type="button" @click="pakaianForm.bawahan = 'Celana Cream / Khaki'" class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-900 border border-amber-300 text-[10px] font-bold hover:bg-amber-100">Celana Khaki/Cream</button>
                        <button type="button" @click="pakaianForm.bawahan = 'Celana Hitam / Rok Hitam'" class="px-2 py-0.5 rounded-lg bg-gray-100 text-gray-800 border border-gray-300 text-[10px] font-bold hover:bg-gray-200">Celana / Rok Hitam</button>
                        <button type="button" @click="pakaianForm.bawahan = 'Bawahan Adat Lengkap'" class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold hover:bg-rose-100">Bawahan Adat Lengkap</button>
                        <button type="button" @click="pakaianForm.bawahan = 'Celana Lapangan / Hitam'" class="px-2 py-0.5 rounded-lg bg-teal-50 text-teal-700 border border-teal-200 text-[10px] font-bold hover:bg-teal-100">Celana Lapangan</button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Deskripsi & Keterangan</label>
                    <textarea name="deskripsi" x-model="pakaianForm.deskripsi" rows="2" placeholder="Catatan panduan berpakaian..."
                              class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="modalPakaianOpen = false" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200 transition cursor-pointer">Batal</button>
                    <button type="submit" :disabled="isSavingPakaian" class="px-5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                        <span x-show="isSavingPakaian" class="inline-block w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <span x-text="isSavingPakaian ? 'Menyimpan...' : 'Simpan Pakaian'">Simpan Pakaian</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT HARI BESAR (SEPERTI SUMPAH PEMUDA, HUT RI, DLL) --}}
    <div x-show="modalHariBesarOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" style="display:none">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg p-6 sm:p-7 space-y-4 max-h-[90vh] overflow-y-auto" @click.outside="modalHariBesarOpen = false">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-gray-900" x-text="hariBesarForm.id ? 'Edit Hari Besar & Upacara' : 'Tambah Hari Besar & Peringatan'"></h3>
                    <p class="text-[11px] text-gray-500">Tetapkan tanggal peringatan (misal Sumpah Pemuda) dan jenis seragam yang wajib dikenakan.</p>
                </div>
                <button type="button" @click="modalHariBesarOpen = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form id="formHariBesar" @submit.prevent="saveHariBesar($event)" :action="hariBesarForm.id ? ('/admin/hari-besar/update/' + hariBesarForm.id) : '/admin/hari-besar/store'" method="POST" class="space-y-4">
                @csrf

                {{-- Template Cepat Hari Besar Populer --}}
                <div class="p-3 bg-amber-50/80 rounded-2xl border border-amber-200">
                    <label class="block text-[11px] font-bold text-amber-900 uppercase mb-1">⚡ Pilih Cepat Template Hari Peringatan:</label>
                    <select @change="applyHariBesarPreset($event.target.value)" class="w-full px-3 py-1.5 rounded-xl border border-amber-300 text-xs focus:ring-2 focus:ring-amber-500 outline-none bg-white font-medium text-gray-800">
                        <option value="">-- Pilih Template Hari Besar --</option>
                        <option value="sumpah_pemuda">Hari Sumpah Pemuda (28 Oktober) &bull; Batik KORPRI</option>
                        <option value="pahlawan">Hari Pahlawan Nasional (10 November) &bull; Batik KORPRI</option>
                        <option value="hut_korpri">HUT KORPRI (29 November) &bull; Batik KORPRI</option>
                        <option value="hut_ri">HUT Kemerdekaan RI (17 Agustus) &bull; Baju Adat / KORPRI</option>
                        <option value="hut_sultra">HUT Provinsi Sulawesi Tenggara (27 April) &bull; Baju Adat Sultra</option>
                        <option value="lahir_pancasila">Hari Lahir Pancasila (01 Juni) &bull; Batik KORPRI</option>
                        <option value="kesaktian_pancasila">Hari Kesaktian Pancasila (01 Oktober) &bull; Batik KORPRI</option>
                        <option value="hsn">Hari Statistik Nasional / HSN (26 September) &bull; Kemeja Orange BPS</option>
                        <option value="hardiknas">Hari Pendidikan Nasional (02 Mei) &bull; Batik KORPRI</option>
                        <option value="kebangkitan">Hari Kebangkitan Nasional (20 Mei) &bull; Batik KORPRI</option>
                        <option value="tanggal_17">Upacara Bulanan Tanggal 17 &bull; Batik KORPRI Lengkap</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Peringatan / Hari Besar <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_peringatan" x-model="hariBesarForm.nama_peringatan" required placeholder="Contoh: Hari Sumpah Pemuda / Peringatan Hari Pahlawan"
                           class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none font-semibold">
                </div>

                {{-- Tanggal Picker & Format --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-700 uppercase">Tanggal Peringatan <span class="text-rose-500">*</span></label>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <span class="block text-[11px] text-gray-500 mb-1">Pilih Tanggal di Kalender:</span>
                            <input type="date" name="tanggal_picker" x-model="hariBesarForm.tanggal_picker" @change="syncDateToFormat()"
                                   class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        </div>
                        <div>
                            <span class="block text-[11px] text-gray-500 mb-1">Kode / Format Tersimpan:</span>
                            <input type="text" name="tanggal_format" x-model="hariBesarForm.tanggal_format" required placeholder="MM-DD misal 10-28"
                                   class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none font-mono bg-gray-50">
                        </div>
                    </div>

                    {{-- Opsi Perulangan Tanggal --}}
                    <div class="space-y-1.5 pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_recurring_yearly" x-model="hariBesarForm.is_recurring_yearly" @change="syncDateToFormat()"
                                   class="rounded text-amber-600 focus:ring-amber-500 w-4 h-4">
                            <span class="text-xs text-gray-700 font-semibold">📅 Berulang setiap tahun pada tanggal & bulan ini (Peringatan Tahunan)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="checkMonthly" name="is_recurring_monthly" x-model="hariBesarForm.is_recurring_monthly" @change="onMonthlyToggle()"
                                   class="rounded text-blue-600 focus:ring-blue-500 w-4 h-4">
                            <span class="text-xs text-gray-700 font-semibold">🏛️ Berulang setiap bulan (seperti Upacara Tanggal 17)</span>
                        </label>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-gray-700 uppercase">Ketentuan Pakaian Seragam <span class="text-rose-500">*</span></label>
                        <span class="text-[10px] text-gray-400">Pilih cepat atau ketik sendiri</span>
                    </div>
                    <input type="text" name="jenis_pakaian" x-model="hariBesarForm.jenis_pakaian" required placeholder="Contoh: Baju Batik KORPRI / Baju Adat Sultra"
                           class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none font-semibold mb-2">
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="hariBesarForm.jenis_pakaian = 'Baju Batik KORPRI'; hariBesarForm.logo = 'korpri'" class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold hover:bg-blue-100">Batik KORPRI</button>
                        <button type="button" @click="hariBesarForm.jenis_pakaian = 'Pakaian Adat Tradisional Sulawesi Tenggara'; hariBesarForm.logo = 'adat'" class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold hover:bg-rose-100">Baju Adat Sultra</button>
                        <button type="button" @click="hariBesarForm.jenis_pakaian = 'Kemeja Orange BPS'; hariBesarForm.logo = 'bps'" class="px-2 py-0.5 rounded-lg bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold hover:bg-orange-100">Kemeja Orange BPS</button>
                        <button type="button" @click="hariBesarForm.jenis_pakaian = 'Kemeja Putih Lengan Panjang & Dasi'; hariBesarForm.logo = 'bps'" class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-800 border border-slate-300 text-[10px] font-bold hover:bg-slate-200">Kemeja Putih Resmi</button>
                        <button type="button" @click="hariBesarForm.jenis_pakaian = 'Batik Nusantara'; hariBesarForm.logo = 'batik'" class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold hover:bg-amber-100">Batik Nusantara</button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Pilihan Icon / Logo</label>
                        <select name="logo" x-model="hariBesarForm.logo"
                                class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                            <option value="korpri">Emblem Batik KORPRI</option>
                            <option value="adat">Ikon Baju Adat</option>
                            <option value="bps">Logo Resmi BPS</option>
                            <option value="batik">Motif Batik</option>
                            <option value="khusus">Khusus / Lapangan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Status Peringatan</label>
                        <select name="is_aktif" x-model="hariBesarForm.is_aktif"
                                class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                            <option :value="1">Aktif Berlaku</option>
                            <option :value="0">Non-Aktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Keterangan / Panduan Upacara</label>
                    <textarea name="keterangan" x-model="hariBesarForm.keterangan" rows="2" placeholder="Catatan khusus lokasi upacara, waktu, kelengkapan seragam..."
                              class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="modalHariBesarOpen = false" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200 transition cursor-pointer">Batal</button>
                    <button type="submit" :disabled="isSavingHariBesar" class="px-5 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold hover:bg-amber-700 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                        <span x-show="isSavingHariBesar" class="inline-block w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <span x-text="isSavingHariBesar ? 'Menyimpan...' : 'Simpan Hari Besar'">Simpan Hari Besar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function pakaianManager() {
    const urlParams = new URLSearchParams(window.location.search);
    const initialTab = urlParams.get('tab') || '{{ $tab }}' || 'pakaian';

    return {
        activeTab: initialTab,
        modalPakaianOpen: false,
        modalHariBesarOpen: false,
        isSavingPakaian: false,
        isSavingHariBesar: false,
        pakaianForm: { id: null, nama_hari: '', kategori: 'harian', hari_kode: 1, logo: 'bps', atasan: '', bawahan: '', deskripsi: '' },
        hariBesarForm: { 
            id: null, 
            nama_peringatan: '', 
            tanggal_picker: '', 
            tanggal_format: '', 
            is_recurring_yearly: true, 
            is_recurring_monthly: false, 
            jenis_pakaian: 'Baju Batik KORPRI', 
            logo: 'korpri', 
            keterangan: '',
            is_aktif: 1
        },

        init() {
            try {
                const params = new URLSearchParams(window.location.search);
                const qTab = params.get('tab');
                if (qTab === 'hari_besar' || qTab === 'pakaian') {
                    this.activeTab = qTab;
                }
            } catch(e) {}
        },

        updateTabUrl(tab) {
            this.activeTab = tab;
            try {
                const url = new URL(window.location);
                url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url);
            } catch(e) {}
        },

        openAddPakaian() {
            this.pakaianForm = { id: null, nama_hari: '', kategori: 'harian', hari_kode: 1, logo: 'bps', atasan: '', bawahan: '', deskripsi: '' };
            this.isSavingPakaian = false;
            this.modalPakaianOpen = true;
        },
        openEditPakaian(p) {
            this.pakaianForm = { 
                id: p.id,
                nama_hari: p.nama_hari || '',
                kategori: p.kategori || 'harian',
                hari_kode: p.hari_kode || 1,
                logo: p.logo || 'bps',
                atasan: p.atasan || '',
                bawahan: p.bawahan || '',
                deskripsi: p.deskripsi || ''
            };
            this.isSavingPakaian = false;
            this.modalPakaianOpen = true;
        },
        openAddHariBesar() {
            const today = new Date().toISOString().split('T')[0];
            const mmDd = today.substring(5); // MM-DD
            this.hariBesarForm = { 
                id: null, 
                nama_peringatan: '', 
                tanggal_picker: today, 
                tanggal_format: mmDd, 
                is_recurring_yearly: true, 
                is_recurring_monthly: false, 
                jenis_pakaian: 'Baju Batik KORPRI', 
                logo: 'korpri', 
                keterangan: '',
                is_aktif: 1
            };
            this.isSavingHariBesar = false;
            this.modalHariBesarOpen = true;
        },
        openEditHariBesar(hb) {
            let pickerDate = '';
            const currentYear = new Date().getFullYear();
            if (hb.tanggal_format && /^\d{2}-\d{2}$/.test(hb.tanggal_format)) {
                pickerDate = `${currentYear}-${hb.tanggal_format}`;
            } else if (hb.tanggal_format && /^\d{4}-\d{2}-\d{2}$/.test(hb.tanggal_format)) {
                pickerDate = hb.tanggal_format;
            } else {
                pickerDate = new Date().toISOString().split('T')[0];
            }

            this.hariBesarForm = { 
                id: hb.id, 
                nama_peringatan: hb.nama_peringatan || '', 
                tanggal_picker: pickerDate, 
                tanggal_format: hb.tanggal_format || '', 
                is_recurring_yearly: (!hb.is_recurring_monthly && hb.tanggal_format && hb.tanggal_format.length === 5), 
                is_recurring_monthly: Boolean(hb.is_recurring_monthly || hb.tanggal_format === 'tanggal_17'), 
                jenis_pakaian: hb.jenis_pakaian || 'Baju Batik KORPRI', 
                logo: hb.logo || 'korpri', 
                keterangan: hb.keterangan || '',
                is_aktif: hb.is_aktif ? 1 : 0
            };
            this.isSavingHariBesar = false;
            this.modalHariBesarOpen = true;
        },

        savePakaian(e) {
            const form = e.target;
            const isEdit = Boolean(this.pakaianForm.id);
            const targetUrl = isEdit 
                ? ('/admin/pakaian-dinas/update/' + this.pakaianForm.id) 
                : '/admin/pakaian-dinas/store';
            
            form.action = targetUrl;
            this.isSavingPakaian = true;

            const safetyTimer = setTimeout(() => {
                this.modalPakaianOpen = false;
                window.location.href = '/admin/pakaian-dinas?tab=pakaian';
            }, 2000);

            const formData = new FormData(form);

            fetch(targetUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
            .then(res => {
                clearTimeout(safetyTimer);
                this.modalPakaianOpen = false;
                window.location.href = '/admin/pakaian-dinas?tab=pakaian';
            })
            .catch(err => {
                clearTimeout(safetyTimer);
                this.modalPakaianOpen = false;
                window.location.href = '/admin/pakaian-dinas?tab=pakaian';
            });
        },

        saveHariBesar(e) {
            const form = e.target;
            const isEdit = Boolean(this.hariBesarForm.id);
            const targetUrl = isEdit 
                ? ('/admin/hari-besar/update/' + this.hariBesarForm.id) 
                : '/admin/hari-besar/store';
            
            form.action = targetUrl;
            this.isSavingHariBesar = true;

            const safetyTimer = setTimeout(() => {
                this.modalHariBesarOpen = false;
                window.location.href = '/admin/pakaian-dinas?tab=hari_besar';
            }, 2000);

            const formData = new FormData(form);

            fetch(targetUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
            .then(res => {
                clearTimeout(safetyTimer);
                this.modalHariBesarOpen = false;
                window.location.href = '/admin/pakaian-dinas?tab=hari_besar';
            })
            .catch(err => {
                clearTimeout(safetyTimer);
                this.modalHariBesarOpen = false;
                window.location.href = '/admin/pakaian-dinas?tab=hari_besar';
            });
        },

        syncDateToFormat() {
            if (this.hariBesarForm.is_recurring_monthly) {
                this.hariBesarForm.tanggal_format = 'tanggal_17';
                return;
            }
            if (!this.hariBesarForm.tanggal_picker) return;

            const parts = this.hariBesarForm.tanggal_picker.split('-');
            if (parts.length === 3) {
                if (this.hariBesarForm.is_recurring_yearly) {
                    this.hariBesarForm.tanggal_format = `${parts[1]}-${parts[2]}`;
                } else {
                    this.hariBesarForm.tanggal_format = this.hariBesarForm.tanggal_picker;
                }
            }
        },

        onMonthlyToggle() {
            if (this.hariBesarForm.is_recurring_monthly) {
                this.hariBesarForm.tanggal_format = 'tanggal_17';
                this.hariBesarForm.is_recurring_yearly = false;
            } else {
                this.syncDateToFormat();
            }
        },

        applyHariBesarPreset(preset) {
            const currentYear = new Date().getFullYear();
            const presets = {
                'sumpah_pemuda': {
                    nama: 'Hari Sumpah Pemuda',
                    date: `${currentYear}-10-28`,
                    format: '10-28',
                    pakaian: 'Baju Batik KORPRI',
                    logo: 'korpri',
                    yearly: true,
                    monthly: false,
                    ket: 'Upacara peringatan Hari Sumpah Pemuda. Seluruh pegawai mengenakan pakaian seragam KORPRI lengkap.'
                },
                'pahlawan': {
                    nama: 'Hari Pahlawan Nasional',
                    date: `${currentYear}-11-10`,
                    format: '11-10',
                    pakaian: 'Baju Batik KORPRI',
                    logo: 'korpri',
                    yearly: true,
                    monthly: false,
                    ket: 'Peringatan Hari Pahlawan Nasional. Seluruh pegawai mengenakan seragam Batik KORPRI lengkap.'
                },
                'hut_korpri': {
                    nama: 'Peringatan HUT KORPRI',
                    date: `${currentYear}-11-29`,
                    format: '11-29',
                    pakaian: 'Baju Batik KORPRI',
                    logo: 'korpri',
                    yearly: true,
                    monthly: false,
                    ket: 'Peringatan Hari Ulang Tahun KORPRI. Seluruh pegawai mengenakan seragam Batik KORPRI lengkap.'
                },
                'hut_ri': {
                    nama: 'Peringatan HUT Proklamasi Kemerdekaan RI',
                    date: `${currentYear}-08-17`,
                    format: '08-17',
                    pakaian: 'Pakaian Adat Tradisional Sulawesi Tenggara',
                    logo: 'adat',
                    yearly: true,
                    monthly: false,
                    ket: 'Upacara HUT Kemerdekaan RI ke-81. Mengenakan pakaian adat nusantara / Sultra sesuai instruksi.'
                },
                'hut_sultra': {
                    nama: 'Peringatan HUT Provinsi Sulawesi Tenggara',
                    date: `${currentYear}-04-27`,
                    format: '04-27',
                    pakaian: 'Pakaian Adat Tradisional Sulawesi Tenggara',
                    logo: 'adat',
                    yearly: true,
                    monthly: false,
                    ket: 'Peringatan HUT Provinsi Sultra. Seluruh pegawai mengenakan busana pakaian adat tradisional daerah Sultra.'
                },
                'lahir_pancasila': {
                    nama: 'Peringatan Hari Lahir Pancasila',
                    date: `${currentYear}-06-01`,
                    format: '06-01',
                    pakaian: 'Baju Batik KORPRI',
                    logo: 'korpri',
                    yearly: true,
                    monthly: false,
                    ket: 'Upacara Peringatan Hari Lahir Pancasila. Mengenakan seragam Batik KORPRI lengkap.'
                },
                'kesaktian_pancasila': {
                    nama: 'Peringatan Hari Kesaktian Pancasila',
                    date: `${currentYear}-10-01`,
                    format: '10-01',
                    pakaian: 'Baju Batik KORPRI',
                    logo: 'korpri',
                    yearly: true,
                    monthly: false,
                    ket: 'Upacara Hari Kesaktian Pancasila. Mengenakan seragam Batik KORPRI lengkap.'
                },
                'hsn': {
                    nama: 'Peringatan Hari Statistik Nasional (HSN)',
                    date: `${currentYear}-09-26`,
                    format: '09-26',
                    pakaian: 'Kemeja Orange BPS',
                    logo: 'bps',
                    yearly: true,
                    monthly: false,
                    ket: 'Peringatan Hari Statistik Nasional (HSN). Mengenakan Kemeja Orange ciri khas BPS.'
                },
                'hardiknas': {
                    nama: 'Peringatan Hari Pendidikan Nasional',
                    date: `${currentYear}-05-02`,
                    format: '05-02',
                    pakaian: 'Baju Batik KORPRI',
                    logo: 'korpri',
                    yearly: true,
                    monthly: false,
                    ket: 'Upacara Hari Pendidikan Nasional. Mengenakan seragam Batik KORPRI lengkap.'
                },
                'kebangkitan': {
                    nama: 'Peringatan Hari Kebangkitan Nasional',
                    date: `${currentYear}-05-20`,
                    format: '05-20',
                    pakaian: 'Baju Batik KORPRI',
                    logo: 'korpri',
                    yearly: true,
                    monthly: false,
                    ket: 'Upacara Hari Kebangkitan Nasional. Mengenakan seragam Batik KORPRI lengkap.'
                },
                'tanggal_17': {
                    nama: 'Upacara Kesadaran Nasional (Tanggal 17)',
                    date: `${currentYear}-01-17`,
                    format: 'tanggal_17',
                    pakaian: 'Baju Batik KORPRI',
                    logo: 'korpri',
                    yearly: false,
                    monthly: true,
                    ket: 'Upacara Kesadaran Nasional rutin setiap tanggal 17. Seluruh pegawai mengenakan seragam Batik KORPRI lengkap.'
                }
            };

            const data = presets[preset];
            if (data) {
                this.hariBesarForm.nama_peringatan = data.nama;
                this.hariBesarForm.tanggal_picker = data.date;
                this.hariBesarForm.tanggal_format = data.format;
                this.hariBesarForm.jenis_pakaian = data.pakaian;
                this.hariBesarForm.logo = data.logo;
                this.hariBesarForm.is_recurring_yearly = data.yearly;
                this.hariBesarForm.is_recurring_monthly = data.monthly;
                this.hariBesarForm.keterangan = data.ket;
            }
        }
    }
}

function confirmDeletePakaian(e, name) {
    e.preventDefault();
    const form = e.target;
    if (window.confirmAction) {
        window.confirmAction({
            title: 'Hapus Pakaian Dinas?',
            text: 'Apakah Anda yakin ingin menghapus aturan pakaian "' + name + '"?',
            icon: 'warning',
            confirmButtonText: 'Ya, Hapus',
            onConfirm: () => form.submit()
        });
    } else {
        if (confirm('Apakah Anda yakin ingin menghapus pakaian "' + name + '"?')) form.submit();
    }
    return false;
}

function confirmDeleteHariBesar(e, name) {
    e.preventDefault();
    const form = e.target;
    if (window.confirmAction) {
        window.confirmAction({
            title: 'Hapus Hari Besar?',
            text: 'Apakah Anda yakin ingin menghapus peringatan "' + name + '"?',
            icon: 'warning',
            confirmButtonText: 'Ya, Hapus',
            onConfirm: () => form.submit()
        });
    } else {
        if (confirm('Apakah Anda yakin ingin menghapus hari besar "' + name + '"?')) form.submit();
    }
    return false;
}
</script>
@endsection
