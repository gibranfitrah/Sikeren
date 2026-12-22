<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Absensi &amp; Evaluasi Satpam — {{ $bulanLabel }}</title>
    <style>
        @page { margin: 18px 22px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; line-height: 1.4; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 14px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .header p { margin: 2px 0 0; font-size: 10px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 12px; }
        .kpi-box { border: 1px solid #cbd5e1; background: #f8fafc; padding: 7px 10px; text-align: center; }
        .kpi-val { font-size: 15px; font-weight: bold; color: #0f172a; }
        .kpi-lbl { font-size: 8.5px; text-transform: uppercase; color: #64748b; }
        h2 { font-size: 11px; margin: 12px 0 5px; padding: 4px 8px; background: #1e3a8a; color: #ffffff; text-transform: uppercase; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        table.data th { background: #f1f5f9; font-weight: bold; font-size: 9px; text-transform: uppercase; color: #334155; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 8.5px; font-weight: bold; }
        .b-ok { background: #d1fae5; color: #065f46; }
        .b-warn { background: #fef3c7; color: #92400e; }
        .b-bad { background: #ffe4e6; color: #be123c; }
        .b-muted { background: #f1f5f9; color: #475569; }
        .text-center { text-align: center; }
        .footer { margin-top: 14px; font-size: 8.5px; color: #64748b; text-align: right; }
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
    <div class="header">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 54px; vertical-align: middle;">
                    @if($bpsLogoBase64)
                        <img src="{{ $bpsLogoBase64 }}" alt="Logo BPS" style="height: 40px; width: auto;">
                    @endif
                </td>
                <td style="vertical-align: middle;">
                    <h1>Laporan Bulanan Absensi &amp; Evaluasi Kinerja Satpam (Shift 12 Jam)</h1>
                    <p>Badan Pusat Statistik Provinsi Sulawesi Tenggara &bull; Periode: <strong>{{ $bulanLabel }}</strong> &bull; Dicetak: {{ $printedAt }} WITA</p>
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box"><div class="kpi-val">{{ $summary['total_shift'] }}</div><div class="kpi-lbl">Total Jadwal Shift</div></td>
            <td class="kpi-box"><div class="kpi-val">{{ $summary['hadir'] }}</div><div class="kpi-lbl">Sudah Absen Masuk</div></td>
            <td class="kpi-box"><div class="kpi-val">{{ $summary['selesai'] }}</div><div class="kpi-lbl">Selesai (Masuk &amp; Pulang)</div></td>
            <td class="kpi-box"><div class="kpi-val">{{ $summary['tidak_hadir'] }}</div><div class="kpi-lbl">Tidak Hadir / Alpa</div></td>
            <td class="kpi-box"><div class="kpi-val">{{ $summary['total_eval'] }} ({{ $summary['avg_skor'] }}/5)</div><div class="kpi-lbl">Evaluasi &amp; Rata-rata Skor</div></td>
        </tr>
    </table>

    <h2>1. Ringkasan Kehadiran per Petugas Satpam</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 28%;">Nama Petugas</th>
                <th style="width: 12%;" class="text-center">Total Shift</th>
                <th style="width: 14%;" class="text-center">Absen Masuk</th>
                <th style="width: 14%;" class="text-center">Absen Pulang</th>
                <th style="width: 14%;" class="text-center">Tidak Hadir</th>
                <th style="width: 14%;" class="text-center">Rata-rata Skor</th>
            </tr>
        </thead>
        <tbody>
            @forelse($perPetugas as $idx => $pp)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $pp['nama'] }}</strong></td>
                    <td class="text-center">{{ $pp['total_shift'] }}</td>
                    <td class="text-center">{{ $pp['absen_masuk'] }}</td>
                    <td class="text-center">{{ $pp['absen_pulang'] }}</td>
                    <td class="text-center">{{ $pp['tidak_hadir'] }}</td>
                    <td class="text-center">{{ $pp['avg_skor'] !== null ? ($pp['avg_skor'] . ' / 5') : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">Belum ada data jadwal Satpam pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>2. Log Absensi Shift Harian ({{ count($absensiRows) }} Catatan)</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 13%;">Tanggal</th>
                <th style="width: 14%;">Shift</th>
                <th style="width: 20%;">Nama Satpam</th>
                <th style="width: 9%;" class="text-center">Masuk</th>
                <th style="width: 9%;" class="text-center">Pulang</th>
                <th style="width: 11%;" class="text-center">Status</th>
                <th style="width: 20%;">Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($absensiRows as $i => $row)
                @php
                    $stLower = strtolower((string)$row->status);
                    $badgeCls = in_array($stLower, ['hadir', 'selesai']) ? 'b-ok' : (str_contains($stLower, 'tidak') || $stLower === 'alpa' ? 'b-bad' : 'b-muted');
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($row->tanggal)->translatedFormat('d M Y') }}</td>
                    <td>{{ $row->sesi == 2 ? 'Shift 2 (20:00-08:00)' : 'Shift 1 (08:00-20:00)' }}</td>
                    <td><strong>{{ $row->nama }}</strong></td>
                    <td class="text-center">{{ !empty($row->absen_masuk_at) ? \Carbon\Carbon::parse($row->absen_masuk_at)->format('H:i') : '-' }}</td>
                    <td class="text-center">{{ !empty($row->absen_pulang_at) ? \Carbon\Carbon::parse($row->absen_pulang_at)->format('H:i') : '-' }}</td>
                    <td class="text-center"><span class="badge {{ $badgeCls }}">{{ $row->status }}</span></td>
                    <td>{{ $row->absen_catatan ?: ($row->keterangan ?: '-') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center">Belum ada catatan absensi shift pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>3. Catatan Evaluasi Kinerja &amp; Kedisiplinan ({{ count($evaluasiRows) }} Catatan)</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 11%;">Tanggal</th>
                <th style="width: 17%;">Nama Satpam</th>
                <th style="width: 12%;">Shift</th>
                <th style="width: 14%;">Kategori</th>
                <th style="width: 7%;" class="text-center">Skor</th>
                <th style="width: 20%;">Catatan</th>
                <th style="width: 15%;">Tindak Lanjut / Evaluator</th>
            </tr>
        </thead>
        <tbody>
            @forelse($evaluasiRows as $j => $ev)
                <tr>
                    <td class="text-center">{{ $j + 1 }}</td>
                    <td>{{ $ev->tanggal ? \Carbon\Carbon::parse($ev->tanggal)->translatedFormat('d M Y') : '-' }}</td>
                    <td><strong>{{ $ev->nama_satpam }}</strong></td>
                    <td>{{ $ev->shift == 2 ? 'Shift 2' : 'Shift 1' }}</td>
                    <td>{{ $ev->kategori }}</td>
                    <td class="text-center"><strong>{{ $ev->skor }}/5</strong></td>
                    <td>{{ $ev->catatan }}</td>
                    <td>{{ $ev->tindak_lanjut ?: '-' }}<br><span style="color:#64748b;font-size:8px;">Oleh: {{ $ev->evaluator_nama ?: 'Admin' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center">Belum ada catatan evaluasi kinerja Satpam pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen dihasilkan otomatis oleh Sistem Kegiatan Terencana (SIKEREN) — BPS Provinsi Sulawesi Tenggara.
    </div>
</body>
</html>
