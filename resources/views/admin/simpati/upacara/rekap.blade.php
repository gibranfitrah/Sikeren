@extends('layouts.app')

@section('title', 'Rekapitulasi Petugas Upacara - SIMPATI')
@section('header_title', 'Rekapitulasi Petugas Upacara')

@section('content')
@php
    $pageTitle = 'Rekapitulasi Petugas Upacara';
    $pageSubtitle = 'Riwayat penugasan tahunan dan counter tugas setiap pegawai untuk evaluasi rotasi penugasan upacara.';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    @include('admin.simpati._nav')

    {{-- Filter Toolbar --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form method="GET" action="{{ route('simpati.upacara.rekap') }}" class="flex flex-wrap items-center gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Tahun Rekapitulasi</label>
                    <select name="tahun" onchange="this.form.submit()"
                            class="px-3.5 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                        @for($y = now()->year + 1; $y >= 2024; $y--)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Wilayah / Satker</label>
                    <select name="wilayah" onchange="this.form.submit()"
                            class="px-3.5 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 bg-white outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="7400" {{ $wilayah === '7400' ? 'selected' : '' }}>BPS Provinsi Sulawesi Tenggara (7400)</option>
                        <option value="all" {{ $wilayah === 'all' ? 'selected' : '' }}>Semua Wilayah</option>
                    </select>
                </div>
            </form>

            <div class="flex items-center gap-2">
                <a href="{{ route('simpati.upacara.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold transition shadow-xs">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Kembali ke Jadwal Upacara</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Tabel Rekapitulasi Tahunan --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-black text-gray-800">Rekap Riwayat Penugasan Pegawai – Tahun {{ $tahun }}</h3>
                <p class="text-xs text-gray-400 mt-0.5">{{ count($rekapPerPegawai) }} Pegawai Tercatat dalam Database Penugasan</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="exportTableToCSV('rekapUpacaraTable', 'rekap-penugasan-upacara-{{ $tahun }}.csv')"
                        class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Ekspor CSV</span>
                </button>
                <button type="button" onclick="window.print()"
                        class="px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Laporan</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm" id="rekapUpacaraTable">
                <thead>
                    <tr class="bg-gray-50 text-left text-[11px] uppercase tracking-wider text-gray-400">
                        <th class="px-6 py-3 font-bold">No</th>
                        <th class="px-6 py-3 font-bold">Nama Pegawai</th>
                        <th class="px-6 py-3 font-bold text-center">Sebagai Pembina</th>
                        <th class="px-6 py-3 font-bold text-center">Sebagai Pemimpin</th>
                        <th class="px-6 py-3 font-bold text-center">Petugas Lain</th>
                        <th class="px-6 py-3 font-bold text-center">Total Penugasan</th>
                        <th class="px-6 py-3 font-bold">Status Beban Tugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rekapPerPegawai as $idx => $r)
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="px-6 py-3.5 text-xs text-gray-400 font-bold">{{ $idx + 1 }}</td>
                            <td class="px-6 py-3.5">
                                <span class="font-bold text-gray-900 block">{{ $r['nama'] }}</span>
                                <span class="text-[11px] text-gray-400">{{ $r['niplama'] ?: '-' }} · Satker {{ $r['wilayah'] ?: '7400' }}</span>
                            </td>
                            <td class="px-6 py-3.5 text-center">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold {{ $r['pembina_count'] > 0 ? 'bg-purple-100 text-purple-800' : 'text-gray-400' }}">
                                    {{ $r['pembina_count'] }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-center">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold {{ $r['pemimpin_count'] > 0 ? 'bg-amber-100 text-amber-800' : 'text-gray-400' }}">
                                    {{ $r['pemimpin_count'] }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-center">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $r['petugas_lain'] > 0 ? 'bg-blue-50 text-blue-700' : 'text-gray-400' }}">
                                    {{ $r['petugas_lain'] }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-center">
                                <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-blue-600 text-white shadow-xs">
                                    {{ $r['total_tugas'] }}x
                                </span>
                            </td>
                            <td class="px-6 py-3.5">
                                @if($r['total_tugas'] == 0)
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Prioritas Terjadwal (0x)</span>
                                @elseif($r['total_tugas'] <= 2)
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Normal ({{ $r['total_tugas'] }}x)</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Sering Ditugaskan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-gray-400 italic">
                                Belum ada riwayat penugasan upacara untuk tahun {{ $tahun }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    let csv = [];
    const rows = table.querySelectorAll('tr');
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll('td, th');
        for (let j = 0; j < cols.length; j++) {
            let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/\s+/g, ' ').trim();
            data = data.replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        csv.push(row.join(','));
    }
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
    #app-sidebar, header, nav, form, button, a { display: none !important; }
    body, main { background: white !important; padding: 0 !important; margin: 0 !important; }
    .bg-white { box-shadow: none !important; border: none !important; }
    #rekapUpacaraTable { width: 100% !important; border-collapse: collapse !important; font-size: 11px !important; }
    #rekapUpacaraTable th, #rekapUpacaraTable td { border: 1px solid #cbd5e1 !important; padding: 6px 8px !important; }
}
</style>
@endpush
