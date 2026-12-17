@extends('layouts.app')

@section('title', 'Direktori Link & QR Kartu Pegawai | SIKEREN')
@section('header_title', 'Link & QR Kartu Pegawai')

@section('content')
<div class="space-y-5 pb-10" x-data="pegawaiQrDirectory()">
    {{-- Banner Header --}}
    <div class="rounded-2xl p-5 sm:p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #0b2545 0%, #0d7477 100%);">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold" style="background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.25);">
                    ID Card &amp; Barcode Presensi Tanpa HP
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Direktori Link &amp; QR Kartu Pegawai</h1>
                <p class="text-xs sm:text-sm text-sky-100/90 max-w-2xl">
                    Setiap pegawai BPS Provinsi Sulawesi Tenggara (termasuk Satpam &amp; CS) memiliki <strong>link QR permanen</strong> untuk dicetak pada ID Card / Lanyard. Jika pegawai tidak membawa HP, cukup pindai QR pada ID Card-nya untuk presensi Rapat, PST, Satpam, maupun Presensi Harian Kantor.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if(!empty($myUrl))
                    <a href="{{ $myUrl }}" target="_blank"
                       class="px-4 py-2.5 rounded-xl text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5"
                       style="background:#ffffff;color:#0f172a;">
                        <span>Kartu QR Saya</span>
                        <span>&nearr;</span>
                    </a>
                @endif
                <a href="{{ route('pegawai.qr.export_csv') }}"
                   class="px-4 py-2.5 rounded-xl text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5"
                   style="background:#10b981;color:#ffffff;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Export CSV/Excel Semua Link</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Filter & Search Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['Semua', 'Pegawai BPS', 'Satpam', 'Cleaning Service'] as $kat)
                <button type="button"
                        @click="kategori = '{{ $kat }}'"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer border"
                        :style="kategori === '{{ $kat }}' ? 'background:#0d7477;color:#ffffff;border-color:#0d7477;' : 'background:#f8fafc;color:#475569;border-color:#e2e8f0;'">
                    {{ $kat }}
                </button>
            @endforeach
        </div>
        <div class="flex items-center gap-2 w-full md:w-80">
            <input type="text" x-model="search" placeholder="Cari nama, NIP, atau jabatan..."
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-teal-600">
            <span class="text-xs font-bold text-slate-500 whitespace-nowrap" x-text="filteredList.length + ' org'"></span>
        </div>
    </div>

    {{-- Tabel Link & QR Pegawai --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3 w-10 text-center">No</th>
                        <th class="px-4 py-3">Pegawai &amp; Jabatan</th>
                        <th class="px-4 py-3">NIP</th>
                        <th class="px-4 py-3">Link QR Permanen (Untuk ID Card)</th>
                        <th class="px-4 py-3 text-right">Aksi QR &amp; Kartu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-for="(p, idx) in filteredList" :key="p.kode + '-' + idx">
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3 text-center font-mono text-slate-400" x-text="idx + 1"></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="min-w-0">
                                        <div class="font-extrabold text-slate-900" x-text="p.nama"></div>
                                        <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                            <span class="text-[10.5px] text-slate-500" x-text="p.jabatan"></span>
                                            <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold"
                                                  :style="p.kategori === 'Satpam' ? 'background:#fef3c7;color:#92400e;' : (p.kategori === 'Cleaning Service' ? 'background:#ccfbf1;color:#115e59;' : 'background:#eff6ff;color:#1d4ed8;')"
                                                  x-text="p.kategori"></span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                <div x-text="p.niplama"></div>
                                <div class="text-[10px] text-slate-400" x-show="p.nipbaru && p.nipbaru !== '-'" x-text="p.nipbaru"></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5 max-w-md">
                                    <code class="text-[11px] bg-slate-100 border border-slate-200 rounded-lg px-2 py-1 text-slate-800 truncate block flex-1" x-text="p.url"></code>
                                    <button type="button" @click="copyLink(p.url, p.nama)"
                                            class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[10.5px] font-bold shrink-0 cursor-pointer">
                                        Salin
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a :href="p.svg_url"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10.5px] font-bold transition"
                                       title="Unduh QR Code SVG siap tempel ke Canva/CorelDraw">
                                        QR SVG
                                    </a>
                                    <button type="button" @click="downloadPng(p)"
                                            class="px-2.5 py-1.5 rounded-lg text-white text-[10.5px] font-bold transition cursor-pointer"
                                            style="background:#0d7477;"
                                            title="Unduh QR Code PNG 640x640px">
                                        QR PNG
                                    </button>
                                    <a :href="p.url" target="_blank"
                                       class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[10.5px] font-bold transition">
                                        Buka Kartu
                                    </a>
                                    <a :href="p.url + '?cetak=portrait'" target="_blank"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[10.5px] font-bold transition"
                                       title="Buka Desain Portrait / Lanyard">
                                        Lanyard
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredList.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400 italic">
                            Tidak ada pegawai yang cocok dengan pencarian Anda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function pegawaiQrDirectory() {
    return {
        entries: @json($entries),
        search: '',
        kategori: 'Semua',
        get filteredList() {
            const q = (this.search || '').trim().toLowerCase();
            return this.entries.filter(p => {
                if (this.kategori !== 'Semua' && p.kategori !== this.kategori) return false;
                if (!q) return true;
                return (p.nama || '').toLowerCase().includes(q)
                    || (p.niplama || '').toLowerCase().includes(q)
                    || (p.nipbaru || '').toLowerCase().includes(q)
                    || (p.jabatan || '').toLowerCase().includes(q);
            });
        },
        copyLink(url, nama) {
            navigator.clipboard.writeText(url).then(() => {
                if (window.Swal) {
                    Swal.fire({ icon: 'success', title: 'Link Disalin!', text: nama + ' — ' + url, timer: 1600, showConfirmButton: false });
                } else {
                    alert('Link disalin: ' + url);
                }
            }).catch(() => prompt('Salin link pegawai:', url));
        },
        async downloadPng(p) {
            try {
                const res = await fetch(p.svg_url);
                const svgText = await res.text();
                const blob = new Blob([svgText], { type: 'image/svg+xml;charset=utf-8' });
                const blobUrl = URL.createObjectURL(blob);
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    canvas.width = 640;
                    canvas.height = 640;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, 640, 640);
                    ctx.drawImage(img, 20, 20, 600, 600);
                    URL.revokeObjectURL(blobUrl);
                    const a = document.createElement('a');
                    const slug = (p.nama || 'pegawai').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                    a.download = 'QR-' + p.kode + '-' + slug + '.png';
                    a.href = canvas.toDataURL('image/png');
                    a.click();
                };
                img.src = blobUrl;
            } catch (e) {
                alert('Gagal mengunduh QR PNG: ' + e.message);
            }
        }
    };
}
</script>
@endsection
