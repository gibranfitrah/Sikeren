@extends('layouts.app')

@section('title', 'Agenda & Rapat Ketua Tim / PJ - Sikeren')
@section('header_title', 'Agenda & Rapat PJ / Ketua Tim')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 pb-12">

    {{-- HEADER BANNER --}}
    <div class="relative overflow-hidden rounded-3xl p-6 text-white shadow-xl border border-blue-500/30"
         style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 55%, #2563eb 100%);">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 text-[11px] font-bold border border-white/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    Khusus Ketua Tim / Penanggung Jawab (PJ)
                </div>
                <h2 class="text-xl sm:text-2xl font-black tracking-tight mt-2">Agenda &amp; Rapat Ketua Tim / PJ</h2>
                <p class="text-xs sm:text-sm text-blue-100 mt-1 max-w-2xl leading-relaxed">
                    Daftar terpusat seluruh agenda kegiatan dan rapat yang dibuat atau dipimpin oleh Ketua Tim / Penanggung Jawab (PJ).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ url('/rapat') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white text-blue-700 hover:bg-blue-50 text-xs font-extrabold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Buat Rapat Baru</span>
                </a>
                <a href="{{ route('ketua-tim.create') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-extrabold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Buat Agenda / Kegiatan PJ</span>
                </a>
            </div>
        </div>
    </div>

    {{-- KPI CARDS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Agenda &amp; Rapat</p>
            <p class="text-2xl font-black text-slate-900 mt-1 tabular-nums">{{ $stats['total'] }}</p>
            <p class="text-[11px] text-gray-500 mt-0.5">{{ $scope === 'milik_saya' ? 'Yang Anda pimpin / buat' : 'Seluruh Ketua Tim / PJ' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-indigo-100 p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-500">Agenda Rapat</p>
            <p class="text-2xl font-black text-indigo-700 mt-1 tabular-nums">{{ $stats['rapat'] }}</p>
            <p class="text-[11px] text-indigo-500/80 mt-0.5">{{ $stats['menunggu'] }} menunggu persetujuan</p>
        </div>
        <div class="bg-white rounded-2xl border border-blue-100 p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-blue-500">Kegiatan / Proyek</p>
            <p class="text-2xl font-black text-blue-700 mt-1 tabular-nums">{{ $stats['kegiatan'] }}</p>
            <p class="text-[11px] text-blue-500/80 mt-0.5">Agenda kerja tim</p>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-100 p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Telah Selesai</p>
            <p class="text-2xl font-black text-emerald-700 mt-1 tabular-nums">{{ $stats['selesai'] }}</p>
            <p class="text-[11px] text-emerald-600/80 mt-0.5">Notulen / progres 100%</p>
        </div>
    </div>

    {{-- TAB SCOPE + FILTER BAR --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('agenda.pj.index', array_merge(request()->except('page'), ['scope' => 'milik_saya'])) }}"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $scope === 'milik_saya' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Agenda &amp; Rapat Saya (PJ)
                    <span class="ml-1.5 px-1.5 py-0.5 rounded-full text-[10px] {{ $scope === 'milik_saya' ? 'bg-white/20 text-white' : 'bg-white text-gray-700' }}">{{ $stats['my_count'] }}</span>
                </a>
                <a href="{{ route('agenda.pj.index', array_merge(request()->except('page'), ['scope' => 'semua_pj'])) }}"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $scope === 'semua_pj' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Semua Agenda &amp; Rapat PJ
                    <span class="ml-1.5 px-1.5 py-0.5 rounded-full text-[10px] {{ $scope === 'semua_pj' ? 'bg-white/20 text-white' : 'bg-white text-gray-700' }}">{{ $stats['all_count'] }}</span>
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('agenda.pj.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="scope" value="{{ $scope }}">

            <div class="lg:col-span-4">
                <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Cari Judul / Tempat / Tim</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="Ketik kata kunci..."
                       class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs bg-gray-50 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Jenis</label>
                <select name="jenis" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-xs bg-gray-50 focus:bg-white">
                    <option value="">Semua Jenis</option>
                    <option value="Rapat" {{ $jenisFilter === 'Rapat' ? 'selected' : '' }}>Rapat</option>
                    <option value="Kegiatan" {{ $jenisFilter === 'Kegiatan' ? 'selected' : '' }}>Kegiatan / Agenda</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Ketua Tim / PJ</label>
                <select name="pj" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-xs bg-gray-50 focus:bg-white">
                    <option value="">Semua PJ / Ketua Tim</option>
                    @foreach($pjOptions as $optPj)
                        <option value="{{ $optPj }}" {{ $pjFilter === $optPj ? 'selected' : '' }}>{{ $optPj }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-xs bg-gray-50 focus:bg-white">
                    <option value="">Semua Status</option>
                    <option value="menunggu" {{ $statusFilter === 'menunggu' ? 'selected' : '' }}>Menunggu Persetujuan</option>
                    <option value="berjalan" {{ $statusFilter === 'berjalan' ? 'selected' : '' }}>Terjadwal / Berjalan</option>
                    <option value="selesai" {{ $statusFilter === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="ditolak" {{ $statusFilter === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>

            <div class="lg:col-span-1 flex gap-1.5">
                <button type="submit" class="w-full px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                    Filter
                </button>
            </div>
        </form>
    </div>

    {{-- DAFTAR AGENDA & RAPAT PJ --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                    <tr class="bg-slate-50 border-b border-gray-200 text-[11px] uppercase tracking-wider text-gray-500">
                        <th class="px-4 py-3.5 font-bold">Jenis &amp; Judul Agenda / Rapat</th>
                        <th class="px-4 py-3.5 font-bold">Ketua Tim / PJ &amp; Pemimpin</th>
                        <th class="px-4 py-3.5 font-bold">Jadwal &amp; Tempat</th>
                        <th class="px-4 py-3.5 font-bold text-center">Peserta</th>
                        <th class="px-4 py-3.5 font-bold text-center">Status</th>
                        <th class="px-4 py-3.5 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($items as $item)
                        @php
                            $isRapat = strtolower((string) ($item->jenis ?? '')) === 'rapat';
                            $tglStart = $item->start_date ? \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y') : '-';
                            $tglEnd   = ($item->date_akhir && $item->date_akhir !== $item->start_date)
                                ? \Carbon\Carbon::parse($item->date_akhir)->translatedFormat('d M Y')
                                : null;
                            $jamLabel = $item->start_jam
                                ? (substr((string)$item->start_jam, 0, 5) . ' - ' . ($item->end_jam ? substr((string)$item->end_jam, 0, 5) : 'Selesai') . ' WITA')
                                : 'Sepanjang hari';
                            $pesertaCount = $item->penugasans ? $item->penugasans->count() : 0;
                            $statusKey = $item->pj_status_key ?? 'berjalan';
                        @endphp
                        <tr class="hover:bg-blue-50/30 transition-colors">
                            <td class="px-4 py-3.5 align-top max-w-sm">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wider {{ $isRapat ? 'bg-indigo-100 text-indigo-800 border border-indigo-200' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                        {{ $isRapat ? 'Rapat' : 'Agenda / Kegiatan' }}
                                    </span>
                                    @if(!empty($item->tim))
                                        <span class="text-[10px] text-gray-500 font-semibold truncate max-w-[180px]" title="{{ $item->tim }}">{{ $item->tim }}</span>
                                    @endif
                                </div>
                                <a href="{{ url('/daftarkegiatan/' . $item->id) }}" class="font-bold text-slate-900 hover:text-blue-700 text-xs sm:text-sm leading-snug block">
                                    {{ $item->text }}
                                </a>
                                @if(!empty($item->dibuat_oleh) || $item->creator)
                                    <p class="text-[10px] text-gray-400 mt-1">
                                        Dibuat oleh: <strong class="text-gray-600">{{ $item->dibuat_oleh ?: ($item->creator->nama_lengkap ?? '-') }}</strong>
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="space-y-1">
                                    <div>
                                        <span class="text-[10px] text-gray-400 block">Ketua Tim / PJ:</span>
                                        <span class="font-bold text-slate-800">{{ $item->penanggung_jawab ?: '-' }}</span>
                                    </div>
                                    @if($isRapat && !empty($item->pemimpin) && $item->pemimpin !== $item->penanggung_jawab)
                                        <div>
                                            <span class="text-[10px] text-gray-400 block">Pemimpin Rapat:</span>
                                            <span class="font-semibold text-indigo-700">{{ $item->pemimpin }}</span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $tglStart }}{{ $tglEnd ? ' s.d. ' . $tglEnd : '' }}</div>
                                <div class="text-[11px] text-gray-500 mt-0.5">{{ $jamLabel }}</div>
                                @if(!empty($item->tempat))
                                    <div class="text-[11px] text-blue-700 font-medium mt-0.5 max-w-[200px] truncate" title="{{ $item->tempat }}">📍 {{ $item->tempat }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold text-[11px]">
                                    {{ $pesertaCount }} org
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-top text-center whitespace-nowrap">
                                @if($statusKey === 'selesai')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        ✓ Selesai
                                    </span>
                                @elseif($statusKey === 'menunggu')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        ⏳ Menunggu Persetujuan
                                    </span>
                                @elseif($statusKey === 'ditolak')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        ✕ Ditolak
                                    </span>
                                @elseif($statusKey === 'lewat')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Lewat Batas Waktu
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                        ● Terjadwal / Berjalan
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($item->can_approve_now)
                                        <a href="{{ url('/daftarkegiatan/' . $item->id) }}"
                                           class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition shadow-2xs">
                                            Setujui / Tinjau
                                        </a>
                                    @else
                                        <a href="{{ url('/daftarkegiatan/' . $item->id) }}"
                                           class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[11px] font-bold transition">
                                            Buka Detail &rarr;
                                        </a>
                                    @endif

                                    @if(!empty($item->can_delete))
                                        <form id="form-delete-pj-{{ $item->id }}"
                                              action="{{ $isRapat ? route('rapat.destroy', $item->id, false) : route('ketua-tim.destroy', $item->id, false) }}"
                                              method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    onclick="confirmAction({
                                                        title: 'Hapus {{ $isRapat ? 'Agenda Rapat' : 'Agenda / Kegiatan' }}?',
                                                        text: 'Apakah Anda yakin ingin menghapus {{ $isRapat ? 'rapat' : 'kegiatan' }} ini? Notifikasi penghapusan akan otomatis dikirim ke PJ/Ketua Tim, peserta, dan pihak terkait.',
                                                        confirmButtonText: 'Ya, Hapus',
                                                        formId: 'form-delete-pj-{{ $item->id }}'
                                                    })"
                                                    class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition inline-flex items-center gap-1 cursor-pointer"
                                                    title="Hapus {{ $isRapat ? 'Rapat' : 'Kegiatan' }}">
                                                <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <p class="text-sm font-bold text-gray-500">Belum ada agenda atau rapat Ketua Tim / PJ yang cocok.</p>
                                <p class="text-xs text-gray-400 mt-1">Klik tombol <strong>Buat Rapat Baru</strong> atau <strong>Buat Agenda / Kegiatan PJ</strong> di atas untuk menambahkan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
