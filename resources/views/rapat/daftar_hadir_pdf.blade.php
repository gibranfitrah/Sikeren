<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir Rapat - {{ $task->text ?? 'Rapat BPS' }}</title>
    <style>
        @page { margin: 16mm 14mm 16mm 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #0f172a; line-height: 1.4; }
        .kop { border-bottom: 2.5px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 12px; text-align: center; }
        .kop h1 { margin: 0; font-size: 13px; color: #1e3a8a; text-transform: uppercase; letter-spacing: 0.4px; }
        .kop h2 { margin: 2px 0 0; font-size: 11px; color: #0f172a; text-transform: uppercase; }
        .kop p { margin: 3px 0 0; font-size: 8.5px; color: #475569; }
        .doc-title { text-align: center; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; margin: 10px 0 10px; color: #0f172a; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9.5px; }
        .meta-table td { padding: 3px 6px; vertical-align: top; }
        .meta-table td.lbl { width: 135px; font-weight: bold; color: #334155; }
        .meta-table td.sep { width: 10px; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary-table td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: center; background: #f8fafc; }
        .summary-table .num { font-size: 13px; font-weight: bold; display: block; }
        .summary-table .lbl { font-size: 8px; text-transform: uppercase; color: #475569; }
        .num-hadir { color: #047857; }
        .num-lain { color: #b45309; }
        .num-tidak { color: #be123c; }
        .num-belum { color: #475569; }
        table.data { width: 100%; border-collapse: collapse; font-size: 9px; }
        table.data th { background: #1e3a8a; color: #ffffff; font-weight: bold; text-align: left; padding: 6px 6px; border: 1px solid #1e3a8a; }
        table.data td { padding: 5.5px 6px; border: 1px solid #cbd5e1; vertical-align: middle; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 8px; font-weight: bold; }
        .b-hadir { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .b-lain { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .b-tidak { background: #ffe4e6; color: #9f1239; border: 1px solid #fda4af; }
        .b-belum { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .ttd-wrap { width: 100%; margin-top: 22px; border-collapse: collapse; }
        .ttd-wrap td { width: 50%; text-align: center; vertical-align: top; padding: 4px 12px; font-size: 9.5px; }
        .ttd-space { height: 52px; }
        .footer-note { margin-top: 14px; font-size: 8px; color: #64748b; text-align: right; border-top: 1px dashed #cbd5e1; padding-top: 6px; }
    </style>
</head>
<body>
    @php
        $bpsLogoPath = file_exists(public_path('assets/img/logo-bps.png'))
            ? public_path('assets/img/logo-bps.png')
            : (file_exists(public_path('assets/img/favicon.png')) ? public_path('assets/img/favicon.png') : null);
        $bpsLogoBase64 = ($bpsLogoPath && is_readable($bpsLogoPath))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($bpsLogoPath))
            : null;
    @endphp
    <div class="kop">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 64px; text-align: left; vertical-align: middle;">
                    @if($bpsLogoBase64)
                        <img src="{{ $bpsLogoBase64 }}" alt="Logo BPS" style="height: 46px; width: auto;">
                    @endif
                </td>
                <td style="text-align: center; vertical-align: middle;">
                    <h1>Badan Pusat Statistik Provinsi Sulawesi Tenggara</h1>
                    <h2>Daftar Hadir Peserta Rapat</h2>
                    <p>Jl. Boulevard No. 1 Kel. Mokoau, Kec. Kambu, Kota Kendari, Sulawesi Tenggara 93231 &bull; SIKEREN</p>
                </td>
                <td style="width: 64px;"></td>
            </tr>
        </table>
    </div>

    <div class="doc-title">DAFTAR HADIR RAPAT</div>

    <table class="meta-table">
        <tr>
            <td class="lbl">Judul Rapat</td>
            <td class="sep">:</td>
            <td><strong>{{ $task->text ?? '-' }}</strong></td>
            <td class="lbl">Tanggal</td>
            <td class="sep">:</td>
            <td>{{ !empty($task->start_date) ? \Carbon\Carbon::parse($task->start_date)->locale('id')->translatedFormat('l, d F Y') : '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Agenda</td>
            <td class="sep">:</td>
            <td>{{ $task->agenda ?: '-' }}</td>
            <td class="lbl">Waktu</td>
            <td class="sep">:</td>
            <td>{{ !empty($task->start_jam) ? substr($task->start_jam, 0, 5) : '08:30' }} - {{ !empty($task->end_jam) ? substr($task->end_jam, 0, 5) . ' WITA' : 'Selesai' }}</td>
        </tr>
        <tr>
            <td class="lbl">Tempat / Ruangan</td>
            <td class="sep">:</td>
            <td>{{ $task->tempat ?: 'Kantor BPS Provinsi Sulawesi Tenggara' }}</td>
            <td class="lbl">Pemimpin / PJ</td>
            <td class="sep">:</td>
            <td>{{ $task->pemimpin ?: ($task->penanggung_jawab ?: '-') }}</td>
        </tr>
        <tr>
            <td class="lbl">Notulis</td>
            <td class="sep">:</td>
            <td>{{ $task->notulis ?: '-' }}</td>
            <td class="lbl">Tim Dokumentasi</td>
            <td class="sep">:</td>
            <td>{{ $task->tim_dokumentasi ?: '-' }}</td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td>
                <span class="num">{{ $summary['total'] }}</span>
                <span class="lbl">Total Peserta</span>
            </td>
            <td>
                <span class="num num-hadir">{{ $summary['hadir'] }}</span>
                <span class="lbl">Hadir</span>
            </td>
            <td>
                <span class="num num-lain">{{ $summary['kegiatan_lain'] }}</span>
                <span class="lbl">Ada Kegiatan Lain</span>
            </td>
            <td>
                <span class="num num-tidak">{{ $summary['tidak_hadir'] }}</span>
                <span class="lbl">Tidak Hadir</span>
            </td>
            <td>
                <span class="num num-belum">{{ $summary['belum_hadir'] }}</span>
                <span class="lbl">Belum Hadir</span>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 24px; text-align: center;">No</th>
                <th style="width: 26%;">Nama Peserta</th>
                <th style="width: 18%;">NIP / Instansi</th>
                <th style="width: 12%;">Kategori</th>
                <th style="width: 15%; text-align: center;">Status Kehadiran</th>
                <th style="width: 10%; text-align: center;">Waktu</th>
                <th style="width: 15%;">Keterangan / Paraf</th>
            </tr>
        </thead>
        <tbody>
            @forelse($peserta as $idx => $p)
                @php
                    $st = $p->status_kehadiran ?? 'Belum Hadir';
                    $badgeCls = $st === 'Hadir' ? 'b-hadir' : ($st === 'Sedang Ada Kegiatan Lain' ? 'b-lain' : ($st === 'Tidak Hadir' ? 'b-tidak' : 'b-belum'));
                    $nipShow = !empty($p->is_tamu)
                        ? (($p->instansi ?: 'Tamu Eksternal') . (!empty($p->jabatan) ? ' - ' . $p->jabatan : ''))
                        : (($p->nipbaru && $p->nipbaru !== '-') ? $p->nipbaru : ($p->def ?: '-'));
                    $waktuStr = !empty($p->waktu_kehadiran)
                        ? \Carbon\Carbon::parse($p->waktu_kehadiran)->format('H:i') . ' WITA'
                        : '-';
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td><strong>{{ $p->abc }}</strong></td>
                    <td style="font-family: DejaVu Sans Mono, monospace; font-size: 8.5px;">{{ $nipShow }}</td>
                    <td>{{ !empty($p->is_tamu) ? 'Tamu Luar' : 'Pegawai BPS' }}</td>
                    <td style="text-align: center;">
                        <span class="badge {{ $badgeCls }}">{{ $st }}</span>
                    </td>
                    <td style="text-align: center;">{{ $waktuStr }}</td>
                    <td>{{ !empty($p->is_tamu) ? 'Hadir Terverifikasi' : ($p->keterangan ?: ($st === 'Hadir' ? 'Terverifikasi' : '-')) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 14px; color: #64748b;">Belum ada daftar peserta pada rapat ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd-wrap">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div><strong>Pemimpin Rapat / Ketua Tim</strong></div>
                <div class="ttd-space"></div>
                <div><strong><u>{{ $task->pemimpin ?: ($task->penanggung_jawab ?: '........................................') }}</u></strong></div>
            </td>
            <td>
                <div>Kendari, {{ $printedDate }}</div>
                <div><strong>Notulis Rapat</strong></div>
                <div class="ttd-space"></div>
                <div><strong><u>{{ $task->notulis ?: '........................................' }}</u></strong></div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dicetak otomatis dari SIKEREN BPS Provinsi Sulawesi Tenggara pada {{ $printedAt }} WITA
    </div>
</body>
</html>
