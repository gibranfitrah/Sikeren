@extends('layouts.app')

@section('title', 'Petugas Upacara - SIMPATI')
@section('header_title', 'Pengelolaan Petugas Upacara')

@section('content')
@php
    $pageTitle = 'Pengelolaan Petugas Upacara';
    $pageSubtitle = 'Sistem penugasan upacara bendera dan apel rotasi berimbang (Pembina: Kepala/KPU/Madya, Pemimpin & Petugas bergilir adil sesuai counter penugasan).';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="upacaraUi()">

    @include('admin.simpati._nav')

    {{-- Filter Bar & Aksi --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form method="GET" action="{{ route('simpati.upacara.index') }}" class="flex flex-wrap items-center gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Tahun</label>
                    <select name="tahun" onchange="this.form.submit()"
                            class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                        @for($y = now()->year + 1; $y >= 2024; $y--)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Bulan</label>
                    <select name="bulan" onchange="this.form.submit()"
                            class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="all" {{ $bulan === 'all' ? 'selected' : '' }}>Semua Bulan</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Wilayah / Satker</label>
                    <select name="wilayah" onchange="this.form.submit()"
                            class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="7400" {{ $wilayah === '7400' ? 'selected' : '' }}>BPS Provinsi Sulawesi Tenggara (7400)</option>
                        <option value="all" {{ $wilayah === 'all' ? 'selected' : '' }}>Semua Wilayah</option>
                    </select>
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('simpati.upacara.rekap', ['tahun' => $tahun, 'wilayah' => $wilayah]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-bold transition shadow-xs">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Rekap Tahunan</span>
                </a>

                <button type="button" @click="generateOpen = true"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-bold transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Generate Otomatis</span>
                </button>

                <button type="button" @click="manualOpen = true"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 text-white hover:bg-blue-700 text-xs font-bold transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Jadwal Manual</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Top Counter Cards (Statistik Penugasan Pegawai) --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
        <div class="bg-white rounded-3xl border border-gray-100 p-5 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Jadwal Upacara</p>
                <h4 class="text-2xl font-black text-gray-800">{{ $jadwals->count() }}</h4>
                <p class="text-[11px] text-gray-500 mt-0.5">Tahun {{ $tahun }}</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-gray-100 p-5 shadow-sm md:col-span-2">
            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Penugasan Terbanyak (Rotasi Sistem)</p>
            <div class="flex flex-wrap gap-2">
                @forelse($topCounters as $c)
                    <div class="px-3 py-1.5 rounded-xl border border-gray-100 bg-gray-50/70 flex items-center gap-2">
                        <span class="text-xs font-bold text-gray-700 truncate max-w-[150px]">{{ $c->nama }}</span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-blue-100 text-blue-800">{{ $c->total_tugas }}x</span>
                    </div>
                @empty
                    <span class="text-xs text-gray-400 italic">Belum ada counter penugasan upacara tercatat.</span>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Daftar Jadwal Upacara --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-gray-800">Daftar Jadwal Upacara & Petugas</h3>
            <span class="text-xs text-gray-400">{{ $jadwals->count() }} Jadwal Ditemukan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-left text-[11px] uppercase tracking-wider text-gray-400">
                        <th class="px-6 py-3 font-bold">Tanggal & Acara</th>
                        <th class="px-6 py-3 font-bold">Pembina Upacara</th>
                        <th class="px-6 py-3 font-bold">Pemimpin Upacara</th>
                        <th class="px-6 py-3 font-bold">Petugas Utama</th>
                        <th class="px-6 py-3 font-bold">Pengibar Bendera</th>
                        <th class="px-6 py-3 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($jadwals as $j)
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="px-6 py-4">
                                <span class="font-bold text-gray-900 block">{{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('l, d F Y') }}</span>
                                <span class="text-xs text-blue-600 font-semibold">{{ $j->nama_acara }}</span>
                                <span class="text-[10px] text-gray-400 block mt-0.5">Satker: {{ $j->wilayah }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200 block truncate max-w-[200px]">
                                    {{ $j->pembina_nama ?: '—' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 block truncate max-w-[200px]">
                                    {{ $j->pemimpin_nama ?: '—' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-600 space-y-0.5">
                                <p><span class="text-gray-400 font-medium">UUD:</span> <span class="font-semibold text-gray-800">{{ $j->pembaca_uud_nama ?: '—' }}</span></p>
                                <p><span class="text-gray-400 font-medium">Doa:</span> <span class="font-semibold text-gray-800">{{ $j->pembaca_doa_nama ?: '—' }}</span></p>
                                <p><span class="text-gray-400 font-medium">MC:</span> <span class="font-semibold text-gray-800">{{ $j->mc_nama ?: '—' }}</span> · <span class="text-gray-400 font-medium">Dirigen:</span> <span class="font-semibold text-gray-800">{{ $j->dirigen_nama ?: '—' }}</span></p>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-600">
                                <p class="font-medium text-gray-700">1. {{ $j->pengibar_1_nama ?: '—' }}</p>
                                <p class="font-medium text-gray-700">2. {{ $j->pengibar_2_nama ?: '—' }}</p>
                                <p class="font-medium text-gray-700">3. {{ $j->pengibar_3_nama ?: '—' }}</p>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <form method="POST" action="{{ route('simpati.upacara.destroy', $j->id) }}"
                                      onsubmit="return confirm('Hapus jadwal upacara tanggal {{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('d F Y') }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                <svg class="w-12 h-12 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <p class="font-bold text-gray-500">Belum Ada Jadwal Upacara</p>
                                <p class="text-xs mt-1">Gunakan tombol <strong>Generate Otomatis</strong> untuk menjadwalkan secara rotasi berimbang, atau <strong>Tambah Manual</strong>.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Generate Otomatis --}}
    <div x-show="generateOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" style="display:none">
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-lg p-6 sm:p-7" @click.outside="generateOpen = false">
            <div class="flex items-start justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-lg font-black text-gray-900">Generate Petugas Upacara Otomatis</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Sistem memprioritaskan pejabat untuk Pembina, dan rotasi adil berdasarkan counter tugas terendah.</p>
                </div>
                <button type="button" @click="generateOpen = false" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <form method="POST" action="{{ route('simpati.upacara.generate') }}">
                @csrf
                <div class="space-y-4">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Tanggal Upacara / Apel <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-800 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Nama Acara / Kegiatan <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_acara" required placeholder="Contoh: Upacara Hari Kesadaran Nasional (HKN) / Apel Rutin" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Wilayah / Satker</label>
                        <select name="wilayah" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-800 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="7400">BPS Provinsi Sulawesi Tenggara (7400)</option>
                        </select>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-blue-50/70 border border-blue-100 text-[11px] text-blue-800 leading-relaxed">
                        <p class="font-bold mb-1">Aturan Rotasi Berimbang:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-blue-700">
                            <li><strong>Pembina Upacara:</strong> Kepala BPS, KPU, dan Pejabat Madya bergiliran.</li>
                            <li><strong>Pemimpin Upacara & Petugas Lain:</strong> Pegawai dengan counter penugasan terendah.</li>
                            <li>Counter bulanan & tahunan akan otomatis bertambah setelah generate.</li>
                        </ul>
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" @click="generateOpen = false" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Mulai Generate</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Tambah Manual --}}
    <div x-show="manualOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" style="display:none">
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 sm:p-7" @click.outside="manualOpen = false">
            <div class="flex items-start justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-lg font-black text-gray-900">Tambah Penugasan Petugas Upacara Manual</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Penugasan manual tetap mencatat penambahan counter tugas secara otomatis.</p>
                </div>
                <button type="button" @click="manualOpen = false" class="text-gray-300 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <form method="POST" action="{{ route('simpati.upacara.store') }}">
                @csrf
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-800 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Nama Acara <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama_acara" required placeholder="Contoh: Upacara Peringatan Hari Statistik Nasional" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Pembina Upacara</label>
                            <input list="listPembina" name="pembina_nama" placeholder="Pilih / ketik nama Pembina" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                            <datalist id="listPembina">
                                @foreach($pembinaCandidates as $p)
                                    <option value="{{ $p->nama_lengkap }}">{{ $p->nama_lengkap }} ({{ $p->niplama }})</option>
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Pemimpin Upacara</label>
                            <input list="listPegawai" name="pemimpin_nama" placeholder="Pilih / ketik nama Pemimpin" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Perwira Upacara</label>
                            <input list="listPegawai" name="perwira_nama" placeholder="Nama Perwira" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Pembaca Teks UUD 1945</label>
                            <input list="listPegawai" name="pembaca_uud_nama" placeholder="Nama Pembaca UUD" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Pembaca Doa</label>
                            <input list="listPegawai" name="pembaca_doa_nama" placeholder="Nama Pembaca Doa" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Dirigen</label>
                            <input list="listPegawai" name="dirigen_nama" placeholder="Nama Dirigen" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Pembawa Acara (MC)</label>
                            <input list="listPegawai" name="mc_nama" placeholder="Nama MC" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Pengibar Bendera (1)</label>
                            <input list="listPegawai" name="pengibar_1_nama" placeholder="Pengibar 1" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Pengibar Bendera (2)</label>
                            <input list="listPegawai" name="pengibar_2_nama" placeholder="Pengibar 2" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1">Pengibar Bendera (3)</label>
                            <input list="listPegawai" name="pengibar_3_nama" placeholder="Pengibar 3" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-gray-800 outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <datalist id="listPegawai">
                        @foreach($daftarPegawai as $p)
                            <option value="{{ $p->nama_lengkap }}">{{ $p->nama_lengkap }} ({{ $p->niplama }})</option>
                        @endforeach
                    </datalist>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" @click="manualOpen = false" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function upacaraUi() {
        return {
            generateOpen: false,
            manualOpen: false,
        };
    }
</script>
@endpush
