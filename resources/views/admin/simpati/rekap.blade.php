@extends('layouts.app')

@section('title', 'Rekap Kehadiran Petugas - SIMPATI')
@section('header_title', 'Rekap Kehadiran Petugas SIMPATI')

@section('content')
@php
    $pageTitle = 'Rekap Kehadiran Petugas';
    $pageSubtitle = 'Laporan rekapitulasi kehadiran tugas per pegawai berdasarkan perannya (Admin PST, PPID, Satpam, CS, Ruangan, Zoom).';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    @include('admin.simpati._nav')

    {{-- Filter Bulan & Grup --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 sm:p-6 mb-6">
        <form method="GET" action="{{ route('simpati.jadwal.rekap') }}" class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">Pilih Bulan</label>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('simpati.jadwal.rekap', ['bulan' => $prevBulan, 'grup' => $grupFilter]) }}"
                           class="w-9 h-9 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 flex items-center justify-center text-gray-600 transition" title="Bulan Sebelumnya">
                            &larr;
                        </a>
                        <input type="month" name="bulan" value="{{ $bulanInput }}"
                               class="px-3.5 py-2 rounded-xl border border-gray-200 text-sm font-semibold text-gray-800 focus:ring-2 focus:ring-blue-500 outline-none">
                        <a href="{{ route('simpati.jadwal.rekap', ['bulan' => $nextBulan, 'grup' => $grupFilter]) }}"
                           class="w-9 h-9 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 flex items-center justify-center text-gray-600 transition" title="Bulan Berikutnya">
                            &rarr;
                        </a>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">Filter Peran / Grup</label>
                    <select name="grup" class="px-3.5 py-2 rounded-xl border border-gray-200 text-sm font-semibold text-gray-800 focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="semua">Semua Peran / Grup</option>
                        @foreach($grups as $k => $v)
                            <option value="{{ $k }}" {{ $grupFilter === $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-5">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-sm">
                        Terapkan Filter
                    </button>
                </div>
            </div>

            <div class="text-right">
                <span class="text-xs text-gray-400 block">Periode Laporan</span>
                <span class="text-base font-extrabold text-blue-900">{{ $bulanLabel }}</span>
            </div>
        </form>
    </div>

    {{-- Tabel Rekap Kehadiran dengan Pagination & Filter Cepat --}}
    <div id="rekapCardContainer" x-data="rekapPaginationTable()" x-init="update()" class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden mb-8">
        <div class="p-5 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-800">Daftar Rekapitulasi Kehadiran Penugasan</h3>
                    <span class="text-xs text-gray-400">
                        <span class="font-extrabold text-blue-900" x-text="filteredCount"></span> Petugas Terdata
                        @if(count($rekap) > 0)
                            <span x-show="search.trim() !== ''" class="text-gray-400 text-[11px]">(dari {{ count($rekap) }} total)</span>
                        @endif
                    </span>
                </div>

                {{-- Pencarian Cepat Nama / NIP --}}
                @if(count($rekap) > 0)
                    <div class="relative w-full sm:w-64">
                        <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"></path></svg>
                        <input type="text" x-model="search" @input="onSearch()" placeholder="Cari nama atau NIP..."
                               class="w-full pl-9 pr-3 py-1.5 rounded-xl border border-gray-200 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-400 outline-none">
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                {{-- Pilihan Jumlah per Halaman --}}
                @if(count($rekap) > 0)
                    <div class="flex items-center gap-1.5 text-xs text-gray-500">
                        <label class="font-medium text-gray-400">Tampilkan:</label>
                        <select x-model.number="perPage" @change="onPerPage()" class="px-2.5 py-1.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="10">10 / hal</option>
                            <option value="15" selected>15 / hal</option>
                            <option value="25">25 / hal</option>
                            <option value="50">50 / hal</option>
                            <option value="9999">Semua</option>
                        </select>
                    </div>
                @endif

                <button type="button" onclick="exportTableToCSV('rekapSimpatiTable', 'rekap-kehadiran-simpati-{{ $bulanInput }}.csv')"
                        class="px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Ekspor CSV</span>
                </button>
                <button type="button" onclick="window.print()"
                        class="px-3.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Laporan</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left" id="rekapSimpatiTable">
                <thead class="bg-gray-50 text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">No</th>
                        <th class="px-6 py-3.5">Nama Pegawai / Petugas</th>
                        <th class="px-6 py-3.5">NIP</th>
                        <th class="px-6 py-3.5">Peran / Layanan</th>
                        <th class="px-6 py-3.5 text-center">Total Jadwal</th>
                        <th class="px-6 py-3.5 text-center">Hadir</th>
                        <th class="px-6 py-3.5 text-center">Izin / Cuti</th>
                        <th class="px-6 py-3.5 text-center">Persentase</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rekap as $idx => $r)
                        <tr class="data-row hover:bg-gray-50/70 transition"
                            data-search="{{ strtolower($r['nama'] . ' ' . ($r['niplama'] ?? '') . ' ' . $r['grup_label']) }}">
                            <td class="px-6 py-3.5 text-xs text-gray-400 font-semibold">{{ $idx + 1 }}</td>
                            <td class="px-6 py-3.5 font-bold text-gray-900">{{ $r['nama'] }}</td>
                            <td class="px-6 py-3.5 text-xs text-gray-500 font-mono">{{ $r['niplama'] ?: '-' }}</td>
                            <td class="px-6 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-lg text-[10.5px] font-bold bg-blue-50 text-blue-700 border border-blue-200 shadow-2xs leading-normal">
                                    {{ $r['grup_label'] }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-center font-bold text-gray-800">{{ $r['total'] }}</td>
                            <td class="px-6 py-3.5 text-center font-extrabold text-emerald-600">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>{{ $r['hadir'] }}</span>
                                    @if(!empty($r['menggantikan']) && $r['menggantikan'] > 0)
                                        <span class="px-1.5 py-0.5 rounded-md text-[9.5px] font-bold bg-amber-100 text-amber-800 border border-amber-200 shadow-2xs" title="{{ $r['menggantikan'] }}x bertugas menggantikan rekan">
                                            +{{ $r['menggantikan'] }} Ganti
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-3.5 text-center font-semibold text-amber-600">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>{{ $r['izin'] }}</span>
                                    @if(!empty($r['diganti']) && $r['diganti'] > 0)
                                        <span class="px-1.5 py-0.5 rounded-md text-[9.5px] font-bold bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs" title="{{ $r['diganti'] }}x jadwal digantikan rekan">
                                            ({{ $r['diganti'] }} Diganti)
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-3.5 text-center">
                                <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-black {{ $r['persentase'] >= 80 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($r['persentase'] >= 50 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-gray-100 text-gray-600') }}">
                                    {{ $r['persentase'] }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-400">
                                Belum ada data jadwal atau kehadiran petugas untuk bulan {{ $bulanLabel }}.
                            </td>
                        </tr>
                    @endforelse

                    {{-- Row jika pencarian lokal tidak menemukan data --}}
                    <tr id="rekapEmptySearchRow" style="display: none;">
                        <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-400">
                            Tidak ada petugas yang cocok dengan kata kunci pencarian.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Kontrol Pagination di Bagian Bawah ("next2 nya dibawah") --}}
        @if(count($rekap) > 0)
            <div x-show="filteredCount > 0" class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <div class="text-gray-500 font-medium text-center sm:text-left">
                    <span>Menampilkan</span>
                    <span class="font-bold text-gray-800" x-text="firstItem"></span>
                    <span>-</span>
                    <span class="font-bold text-gray-800" x-text="lastItem"></span>
                    <span>dari</span>
                    <span class="font-bold text-gray-800" x-text="filteredCount"></span>
                    <span>petugas</span>
                </div>

                <div class="inline-flex items-center gap-1.5 flex-wrap justify-center" x-show="totalPages > 1">
                    {{-- Tombol Prev --}}
                    <button type="button" @click="prevPage()" :disabled="currentPage <= 1"
                            :class="currentPage <= 1 ? 'border-gray-200 text-gray-300 bg-gray-50 cursor-not-allowed' : 'border-gray-200 text-gray-700 bg-white hover:bg-gray-50 hover:border-blue-400 cursor-pointer shadow-2xs'"
                            class="px-3 py-1.5 rounded-xl border font-semibold text-xs inline-flex items-center gap-1 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </button>

                    {{-- Tombol Halaman Pertama jika jauh --}}
                    <template x-if="visiblePages.length > 0 && visiblePages[0] > 1">
                        <div class="inline-flex items-center gap-1">
                            <button type="button" @click="goToPage(1)"
                                    class="w-8 h-8 rounded-xl border border-gray-200 text-gray-700 bg-white hover:bg-blue-50 hover:text-blue-600 hover:border-blue-300 font-bold shadow-2xs cursor-pointer text-xs transition flex items-center justify-center">1</button>
                            <span x-show="visiblePages[0] > 2" class="px-1 text-gray-400 font-bold">...</span>
                        </div>
                    </template>

                    {{-- Nomor-nomor Halaman --}}
                    <template x-for="p in visiblePages" :key="p">
                        <button type="button" @click="goToPage(p)"
                                :class="p === currentPage ? 'bg-blue-600 text-white font-black border-blue-600 shadow-xs' : 'border-gray-200 text-gray-700 bg-white hover:bg-blue-50 hover:text-blue-600 hover:border-blue-300 font-bold shadow-2xs cursor-pointer'"
                                class="w-8 h-8 rounded-xl border text-xs transition flex items-center justify-center"
                                x-text="p"></button>
                    </template>

                    {{-- Tombol Halaman Terakhir jika jauh --}}
                    <template x-if="visiblePages.length > 0 && visiblePages[visiblePages.length - 1] < totalPages">
                        <div class="inline-flex items-center gap-1">
                            <span x-show="visiblePages[visiblePages.length - 1] < totalPages - 1" class="px-1 text-gray-400 font-bold">...</span>
                            <button type="button" @click="goToPage(totalPages)"
                                    class="w-8 h-8 rounded-xl border border-gray-200 text-gray-700 bg-white hover:bg-blue-50 hover:text-blue-600 hover:border-blue-300 font-bold shadow-2xs cursor-pointer text-xs transition flex items-center justify-center"
                                    x-text="totalPages"></button>
                        </div>
                    </template>

                    {{-- Tombol Next --}}
                    <button type="button" @click="nextPage()" :disabled="currentPage >= totalPages"
                            :class="currentPage >= totalPages ? 'border-gray-200 text-gray-300 bg-gray-50 cursor-not-allowed' : 'border-gray-200 text-gray-700 bg-white hover:bg-gray-50 hover:border-blue-400 cursor-pointer shadow-2xs'"
                            class="px-3 py-1.5 rounded-xl border font-semibold text-xs inline-flex items-center gap-1 transition">
                        <span>Next</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
function rekapPaginationTable() {
    return {
        search: '',
        perPage: 15,
        currentPage: 1,
        totalItems: {{ count($rekap) }},
        filteredCount: {{ count($rekap) }},

        init() {
            this.update();
        },

        onSearch() {
            this.currentPage = 1;
            this.update();
        },

        onPerPage() {
            this.currentPage = 1;
            this.update();
        },

        update() {
            const q = (this.search || '').toLowerCase().trim();
            const rows = document.querySelectorAll('#rekapSimpatiTable tbody tr.data-row');
            const matchedRows = [];

            rows.forEach((row) => {
                const text = row.getAttribute('data-search') || '';
                const match = !q || text.includes(q);
                if (match) {
                    matchedRows.push(row);
                    row.setAttribute('data-matched', 'true');
                } else {
                    row.setAttribute('data-matched', 'false');
                    row.style.display = 'none';
                }
            });

            this.filteredCount = matchedRows.length;
            const maxPage = Math.max(1, Math.ceil(this.filteredCount / this.perPage));
            if (this.currentPage > maxPage) {
                this.currentPage = 1;
            }

            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;

            matchedRows.forEach((row, idx) => {
                if (idx >= start && idx < end) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });

            const emptySearchRow = document.getElementById('rekapEmptySearchRow');
            if (emptySearchRow) {
                emptySearchRow.style.display = (this.filteredCount === 0 && this.totalItems > 0) ? '' : 'none';
            }
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredCount / this.perPage));
        },

        get firstItem() {
            if (this.filteredCount === 0) return 0;
            return (this.currentPage - 1) * this.perPage + 1;
        },

        get lastItem() {
            return Math.min(this.currentPage * this.perPage, this.filteredCount);
        },

        get visiblePages() {
            const total = this.totalPages;
            const current = this.currentPage;
            const delta = 2;
            const pages = [];
            for (let i = Math.max(1, current - delta); i <= Math.min(total, current + delta); i++) {
                pages.push(i);
            }
            return pages;
        },

        goToPage(p) {
            if (p >= 1 && p <= this.totalPages) {
                this.currentPage = p;
                this.update();
                const el = document.getElementById('rekapCardContainer');
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.goToPage(this.currentPage - 1);
            }
        },

        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.goToPage(this.currentPage + 1);
            }
        }
    };
}

function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    let csv = [];
    // Ambil header
    const headers = [];
    table.querySelectorAll('thead th').forEach(th => {
        let t = th.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/\s+/g, ' ').trim().replace(/"/g, '""');
        headers.push('"' + t + '"');
    });
    csv.push(headers.join(','));

    // Ambil baris data (semua baris data terfilter)
    const rows = table.querySelectorAll('tbody tr.data-row');
    rows.forEach(tr => {
        if (tr.getAttribute('data-matched') !== 'false') {
            let row = [];
            tr.querySelectorAll('td').forEach(td => {
                let data = td.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/\s+/g, ' ').trim().replace(/"/g, '""');
                row.push('"' + data + '"');
            });
            csv.push(row.join(','));
        }
    });

    const csvFile = new Blob(["\uFEFF" + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>
<style>
@media print {
    #app-sidebar, header, nav, form, button, a, select, input { display: none !important; }
    body, main { background: white !important; padding: 0 !important; margin: 0 !important; }
    .bg-white { box-shadow: none !important; border: none !important; }
    #rekapSimpatiTable { width: 100% !important; border-collapse: collapse !important; font-size: 11px !important; }
    #rekapSimpatiTable th, #rekapSimpatiTable td { border: 1px solid #cbd5e1 !important; padding: 6px 8px !important; }
    #rekapSimpatiTable tbody tr.data-row:not([data-matched="false"]) { display: table-row !important; }
    #rekapEmptySearchRow { display: none !important; }
}
</style>
@endpush
