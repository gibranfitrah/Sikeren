<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kartu Pegawai &amp; QR Presensi — {{ $nama }} | SIKEREN BPS Sultra</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo-sikeren-square.png') }}?v=5">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 45%, #f1f5f9 100%);
            color: #0f172a;
            margin: 0;
            min-height: 100vh;
        }
        .pg-container {
            width: 100%;
            max-width: 1040px;
            margin: 0 auto;
            padding: 1.25rem 1rem 3rem;
        }
        .pg-header {
            background: linear-gradient(135deg, #0b2545 0%, #134e4a 100%);
            color: #ffffff;
            position: sticky;
            top: 0;
            z-index: 40;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.14);
        }
        .pg-header-inner {
            max-width: 1040px;
            margin: 0 auto;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .pg-stack { display: flex; flex-direction: column; gap: 1.25rem; }
        .pg-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        .pg-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
        }
        .pg-tab-btn {
            padding: 0.5rem 0.95rem;
            border-radius: 0.75rem;
            font-size: 12px;
            font-weight: 700;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .pg-tab-btn.active {
            background: #0d7477;
            border-color: #0d7477;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(13, 116, 119, 0.25);
        }

        /* ==============================================================
           ID CARD LANDSCAPE (Menyesuaikan Desain Resmi BPS Prov. Sultra)
        =============================================================== */
        .idcard-landscape {
            width: 100%;
            max-width: 680px;
            margin: 0 auto;
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 58%, #e0f2fe 100%);
            border: 1px solid #cbd5e1;
            border-radius: 1.1rem;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
            position: relative;
        }
        .idcard-landscape-body {
            display: grid;
            grid-template-columns: 190px minmax(0, 1fr);
            gap: 1.25rem;
            padding: 1.25rem 1.5rem 1rem;
            align-items: end;
            position: relative;
        }
        @media (max-width: 600px) {
            .idcard-landscape-body {
                grid-template-columns: 1fr;
                text-align: center;
                justify-items: center;
            }
        }
        .idcard-top-brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.85rem 1.4rem 0.5rem;
            border-bottom: 1px solid rgba(15, 23, 42, 0.06);
        }
        .idcard-teal-bar {
            background: #0d7477;
            color: #ffffff;
            text-align: center;
            font-weight: 800;
            letter-spacing: 0.06em;
            font-size: 13px;
            padding: 0.65rem 1rem;
            text-transform: uppercase;
        }
        .idcard-dots-bar {
            background: #ffffff;
            padding: 0.45rem 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
        }
        .bps-dot { width: 10px; height: 10px; border-radius: 9999px; display: inline-block; }

        /* ==============================================================
           ID CARD PORTRAIT / LANYARD (Menyesuaikan Desain Lanyard BPS)
        =============================================================== */
        .idcard-portrait {
            width: 310px;
            margin: 0 auto;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 55%, #e0f2fe 100%);
            border: 1px solid #cbd5e1;
            border-radius: 1.1rem;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
        }

        .qr-frame {
            background: #ffffff;
            padding: 6px;
            border-radius: 0.6rem;
            border: 1px solid #cbd5e1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }
        .qr-frame svg { display: block; width: 96px; height: 96px; }
        .qr-frame-lg svg { display: block; width: 148px; height: 148px; }

        .pg-grid-2 {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        @media (min-width: 768px) {
            .pg-grid-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .pg-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.55rem 0.9rem;
            border-radius: 0.7rem;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            transition: opacity 0.15s ease, transform 0.1s ease;
        }
        .pg-action-btn:hover { opacity: 0.92; }
        .pg-action-btn:active { transform: scale(0.98); }

        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .pg-container { padding: 0 !important; max-width: none !important; }
            .idcard-landscape, .idcard-portrait {
                box-shadow: none !important;
                border: 1px solid #94a3b8 !important;
                page-break-inside: avoid;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .idcard-teal-bar, .bps-dot {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    {{-- Top Navigation Header --}}
    <header class="pg-header no-print">
        <div class="pg-header-inner">
            <a href="{{ route('home') }}" style="display:flex;align-items:center;gap:0.65rem;text-decoration:none;color:#ffffff;">
                <div style="width:36px;height:36px;border-radius:0.65rem;background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.22);display:flex;align-items:center;justify-content:center;padding:5px;">
                    <img src="{{ asset('assets/img/logo-sikeren-k-white.png') }}?v=5" alt="SIKEREN" style="width:100%;height:100%;object-fit:contain;">
                </div>
                <div>
                    <div style="font-size:13px;font-weight:800;line-height:1.2;">Kartu Identitas &amp; QR Pegawai</div>
                    <div style="font-size:10.5px;color:#a7f3d0;font-weight:600;">SIKEREN &bull; BPS Provinsi Sulawesi Tenggara</div>
                </div>
            </a>

            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                @if($isLoggedIn)
                    <a href="{{ route('pegawai.qr.directory') }}"
                       style="padding:0.45rem 0.85rem;border-radius:0.65rem;background:rgba(255,255,255,0.14);color:#ffffff;font-size:11.5px;font-weight:700;text-decoration:none;border:1px solid rgba(255,255,255,0.22);">
                        Direktori QR Pegawai
                    </a>
                    <a href="{{ route('dashboard') }}"
                       style="padding:0.45rem 0.85rem;border-radius:0.65rem;background:#ffffff;color:#0f172a;font-size:11.5px;font-weight:800;text-decoration:none;">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       style="padding:0.45rem 0.9rem;border-radius:0.65rem;background:#ffffff;color:#0f172a;font-size:11.5px;font-weight:800;text-decoration:none;">
                        Masuk SSO Pegawai &rarr;
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="pg-container pg-stack">
        {{-- Mode Switcher & Quick Utility Bar --}}
        <div class="pg-card no-print" style="padding: 1rem 1.25rem;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.75rem;">
                <div class="pg-tabs">
                    <button type="button" class="pg-tab-btn {{ $cetakMode !== 'portrait' ? 'active' : '' }}" id="tabBtnLandscape" onclick="switchCardMode('landscape')">
                        Kartu Landscape
                    </button>
                    <button type="button" class="pg-tab-btn {{ $cetakMode === 'portrait' ? 'active' : '' }}" id="tabBtnPortrait" onclick="switchCardMode('portrait')">
                        Kartu Portrait / Lanyard
                    </button>
                </div>

                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:0.45rem;">
                    <button type="button" onclick="copyPegawaiLink()" class="pg-action-btn" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">
                        Salin Link
                    </button>
                    <button type="button" onclick="downloadQrPng()" class="pg-action-btn" style="background:#0d7477;color:#ffffff;">
                        Unduh QR PNG
                    </button>
                    <a href="{{ route('pegawai.qr.svg', ['kode' => $resolvedKode]) }}" class="pg-action-btn" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;text-decoration:none;">
                        Unduh QR SVG
                    </a>
                    <button type="button" onclick="window.print()" class="pg-action-btn" style="background:#0f172a;color:#ffffff;">
                        Cetak ID Card
                    </button>
                    @if($canUploadFoto ?? false)
                        <label for="uploadFotoPegawaiInput" class="pg-action-btn" style="background:#fef3c7;color:#92400e;border:1px solid #fcd34d;margin:0;">
                            Ganti Foto
                        </label>
                        <input type="file" id="uploadFotoPegawaiInput" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="uploadFotoKartu(this)">
                    @endif
                </div>
            </div>

            {{-- Permanent Link Display --}}
            <div style="margin-top:0.85rem;padding-top:0.75rem;border-top:1px solid #f1f5f9;display:flex;flex-wrap:wrap;align-items:center;gap:0.5rem;">
                <span style="font-size:10.5px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;">Link QR Permanen:</span>
                <code id="pegawaiLinkText" style="flex:1;min-width:220px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:0.5rem;padding:0.35rem 0.65rem;font-size:11.5px;color:#0f172a;font-weight:700;word-break:break-all;">{{ $pegawaiUrl }}</code>
            </div>
        </div>

        {{-- ================================================================
             DESAIN 1: ID CARD LANDSCAPE (Seperti Desain BPS Prov. Sultra)
        ================================================================= --}}
        <section id="cardLandscapeWrap" style="display: {{ $cetakMode === 'portrait' ? 'none' : 'block' }};">
            <div class="idcard-landscape">
                <div class="idcard-top-brand">
                    <div style="display:flex;align-items:center;gap:0.55rem;">
                        <img src="{{ asset('assets/img/logo-sikeren-square.png') }}?v=5" alt="SIKEREN" style="height:30px;width:30px;object-fit:contain;border-radius:6px;">
                        <div style="line-height:1.15;">
                            <div style="font-size:11px;font-weight:800;color:#0284c7;letter-spacing:0.03em;text-transform:uppercase;">BADAN PUSAT STATISTIK</div>
                            <div style="font-size:10px;font-weight:700;color:#0369a1;text-transform:uppercase;">PROVINSI SULAWESI TENGGARA</div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;justify-content:flex-end;">
                        <span style="padding:3px 8px;border-radius:6px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:10px;font-weight:800;">BerAKHLAK</span>
                        <span style="padding:3px 8px;border-radius:6px;background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;font-size:10px;font-weight:800;">#BanggaMelayaniBangsa</span>
                    </div>
                </div>

                <div class="idcard-landscape-body">
                    {{-- Foto Pegawai --}}
                    <div style="display:flex;flex-direction:column;align-items:center;">
                        <img src="{{ $fotoUrl }}"
                             alt="{{ $nama }}"
                             referrerpolicy="no-referrer"
                             onerror="if(this.src !== '{{ $fallbackFoto }}'){ this.src = '{{ $fallbackFoto }}'; }"
                             style="width:165px;height:205px;object-fit:cover;border-radius:0.85rem;border:3px solid #ffffff;box-shadow:0 8px 20px rgba(15,23,42,0.14);background:#e2e8f0;">
                    </div>

                    {{-- Biodata & QR --}}
                    <div style="display:flex;flex-direction:column;gap:0.75rem;min-width:0;">
                        <div style="font-size:13px;font-weight:700;color:#0284c7;">Hello Everybody, I am</div>

                        <div>
                            <div style="font-size:10px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:0.05em;">NAMA</div>
                            <div style="font-size:20px;font-weight:800;color:#0f172a;line-height:1.25;">{{ $nama }}</div>
                        </div>

                        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0.75rem;">
                            <div>
                                <div style="font-size:10px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:0.05em;">NIP</div>
                                <div style="font-size:12.5px;font-weight:700;color:#0f172a;font-family:monospace;">{{ $nipbaru !== '-' ? $nipbaru : $niplama }}</div>
                            </div>
                            <div>
                                <div style="font-size:10px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:0.05em;">JABATAN</div>
                                <div style="font-size:12.5px;font-weight:700;color:#0f172a;line-height:1.3;">{{ $jabatan }}</div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">
                            <div style="min-width:0;flex:1;">
                                <div style="font-size:10px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:0.05em;">EMAIL</div>
                                <div style="font-size:12px;font-weight:700;color:#0f172a;word-break:break-all;">{{ $email }}</div>
                                @if(!empty($tims))
                                    <div style="margin-top:0.35rem;display:flex;flex-wrap:wrap;gap:0.25rem;">
                                        @foreach(array_slice($tims, 0, 2) as $tm)
                                            <span style="padding:2px 7px;border-radius:9999px;background:#e0f2fe;color:#0369a1;font-size:9.5px;font-weight:700;">{{ $tm }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="qr-frame" title="Scan QR Pegawai">
                                {!! $qrSvgSmall !!}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="idcard-teal-bar">BPS PROVINSI SULAWESI TENGGARA</div>
                <div class="idcard-dots-bar">
                    <span class="bps-dot" style="background:#0284c7;"></span>
                    <span class="bps-dot" style="background:#65a30d;"></span>
                    <span class="bps-dot" style="background:#ea580c;"></span>
                </div>
            </div>
        </section>

        {{-- ================================================================
             DESAIN 2: ID CARD PORTRAIT / LANYARD (Seperti Gambar Kedua)
        ================================================================= --}}
        <section id="cardPortraitWrap" style="display: {{ $cetakMode === 'portrait' ? 'block' : 'none' }};">
            <div class="idcard-portrait">
                <div style="height:5px;background:linear-gradient(90deg,#0284c7,#0d7477,#ea580c);"></div>
                <div style="padding:0.9rem 1rem 0.65rem;display:flex;align-items:center;justify-content:center;gap:0.5rem;">
                    <img src="{{ asset('assets/img/logo-sikeren-square.png') }}?v=5" alt="BPS" style="height:28px;width:28px;object-fit:contain;border-radius:6px;">
                    <div style="line-height:1.15;">
                        <div style="font-size:10px;font-weight:800;color:#0284c7;text-transform:uppercase;">BADAN PUSAT STATISTIK</div>
                        <div style="font-size:9.5px;font-weight:700;color:#0369a1;text-transform:uppercase;">PROVINSI SULAWESI TENGGARA</div>
                    </div>
                </div>

                <div style="padding:0.4rem 1.1rem 1rem;position:relative;display:flex;flex-direction:column;align-items:center;gap:0.75rem;">
                    <span style="padding:2px 8px;border-radius:6px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:9.5px;font-weight:800;">BerAKHLAK &bull; #BanggaMelayaniBangsa</span>

                    <div style="position:relative;width:100%;display:flex;justify-content:center;align-items:flex-end;gap:0.65rem;">
                        <img src="{{ $fotoUrl }}"
                             alt="{{ $nama }}"
                             referrerpolicy="no-referrer"
                             onerror="if(this.src !== '{{ $fallbackFoto }}'){ this.src = '{{ $fallbackFoto }}'; }"
                             style="width:155px;height:195px;object-fit:cover;border-radius:0.85rem;border:3px solid #ffffff;box-shadow:0 8px 18px rgba(15,23,42,0.14);background:#e2e8f0;">
                        <div class="qr-frame" style="padding:4px;">
                            {!! $qrSvgSmall !!}
                        </div>
                    </div>

                    <div style="text-align:center;">
                        <div style="font-size:10.5px;font-weight:700;color:#475569;">{{ $jabatan }}</div>
                        <div style="font-size:10px;font-family:monospace;color:#64748b;margin-top:2px;">NIP: {{ $nipbaru !== '-' ? $nipbaru : $niplama }}</div>
                    </div>
                </div>

                <div class="idcard-teal-bar" style="font-size:15px;padding:0.85rem 0.75rem;">{{ strtoupper($nama) }}</div>
                <div class="idcard-dots-bar">
                    <span class="bps-dot" style="background:#0284c7;"></span>
                    <span class="bps-dot" style="background:#65a30d;"></span>
                    <span class="bps-dot" style="background:#ea580c;"></span>
                </div>
            </div>
        </section>

        {{-- Hidden High-Res QR SVG for PNG Canvas Export --}}
        <div id="hiddenQrSvgSource" style="display:none;">{!! $qrSvg !!}</div>

        {{-- ================================================================
             PANEL PRESENSI CEPAT VIA SCAN QR KARTU PEGAWAI (TANPA HP SENDIRI)
        ================================================================= --}}
        <section class="pg-card no-print" style="padding: 1.35rem;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.75rem;padding-bottom:1rem;border-bottom:1px solid #f1f5f9;">
                <div>
                    <div style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.2rem 0.65rem;border-radius:9999px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:10.5px;font-weight:800;margin-bottom:0.35rem;">
                        Presensi via Barcode ID Card (Tanpa HP Sendiri)
                    </div>
                    <h2 style="font-size:16px;font-weight:800;color:#0f172a;margin:0;">Presensi Cepat — {{ $nama }}</h2>
                    <p style="font-size:12px;color:#64748b;margin:0.2rem 0 0;">
                        {{ $todayLabel }} &bull; Jika pegawai tidak membawa HP, cukup pindai QR pada ID Card/Nametag lalu catat kehadiran di bawah.
                    </p>
                </div>
                @if($isLoggedIn)
                    <div style="font-size:11px;font-weight:700;color:#0369a1;background:#eff6ff;border:1px solid #bfdbfe;padding:0.4rem 0.75rem;border-radius:0.7rem;">
                        Pemindai: {{ $scanner->nama_lengkap }}
                    </div>
                @endif
            </div>

            @if(!$isLoggedIn)
                <div style="margin-top:1rem;padding:1.1rem;border-radius:0.95rem;background:#fffbeb;border:1px solid #fde68a;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.85rem;">
                    <div style="min-width:0;flex:1;">
                        <div style="font-size:13px;font-weight:800;color:#92400e;">Login Diperlukan untuk Mencatat Kehadiran</div>
                        <p style="font-size:12px;color:#78350f;margin:0.25rem 0 0;line-height:1.5;">
                            Kartu identitas digital di atas dapat dilihat publik. Untuk mencatat kehadiran Rapat, PST, Satpam, atau Presensi Kantor menggunakan barcode kartu ini, silakan masuk dengan akun SSO BPS (petugas/PJ/rekan yang memindai).
                        </p>
                    </div>
                    <a href="{{ route('login') }}" class="pg-action-btn" style="background:#0d7477;color:#ffffff;text-decoration:none;padding:0.65rem 1.1rem;">
                        Masuk SSO &amp; Catat Presensi &rarr;
                    </a>
                </div>
            @else
                <div class="pg-grid-2" style="margin-top:1.1rem;">
                    {{-- 1. RAPAT & KEGIATAN HARI INI --}}
                    <div style="padding:1rem;border-radius:0.95rem;border:1px solid #e2e8f0;background:#f8fafc;display:flex;flex-direction:column;gap:0.75rem;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                            <h3 style="font-size:13px;font-weight:800;color:#0f172a;margin:0;">1. Rapat &amp; Kegiatan Hari Ini</h3>
                            <span style="font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:9999px;background:#e0e7ff;color:#3730a3;">{{ $rapatHariIni->count() }} Agenda</span>
                        </div>
                        @forelse($rapatHariIni as $item)
                            @php
                                $t = $item->task;
                                $sudahHadir = strtolower((string) $item->status_kehadiran) === 'hadir';
                            @endphp
                            <div style="padding:0.75rem;border-radius:0.75rem;background:#ffffff;border:1px solid {{ $sudahHadir ? '#86efac' : '#cbd5e1' }};display:flex;flex-direction:column;gap:0.5rem;">
                                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:0.5rem;">
                                    <div style="min-width:0;">
                                        <div style="font-size:12.5px;font-weight:800;color:#0f172a;line-height:1.3;">{{ $t->text }}</div>
                                        <div style="font-size:11px;color:#64748b;margin-top:2px;">
                                            {{ $t->start_jam ? substr($t->start_jam, 0, 5) : '08:00' }} WITA &bull; {{ $t->tempat ?: 'BPS Prov. Sultra' }}
                                        </div>
                                    </div>
                                    <span style="font-size:10px;font-weight:800;padding:2px 8px;border-radius:9999px;shrink:0;{{ $sudahHadir ? 'background:#dcfce7;color:#166534;' : 'background:#f1f5f9;color:#64748b;' }}">
                                        {{ $sudahHadir ? 'Hadir' : 'Belum Hadir' }}
                                    </span>
                                </div>
                                @if(!$sudahHadir)
                                    <button type="button" onclick="kirimPresensiCepat({ tipe: 'rapat', task_id: {{ (int) $t->id }} }, 'Catat hadir rapat ini untuk {{ addslashes($nama) }}?')"
                                            class="pg-action-btn" style="background:#059669;color:#ffffff;width:100%;">
                                        Catat Hadir Rapat Sekarang
                                    </button>
                                @elseif($item->waktu_kehadiran)
                                    <div style="font-size:10.5px;color:#15803d;font-weight:700;">
                                        Tercatat hadir pukul {{ \Carbon\Carbon::parse($item->waktu_kehadiran)->format('H:i') }} WITA
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div style="padding:0.9rem;border-radius:0.75rem;background:#ffffff;border:1px dashed #cbd5e1;font-size:11.5px;color:#64748b;text-align:center;">
                                Tidak ada jadwal rapat/kegiatan yang mengundang pegawai ini hari ini.
                            </div>
                        @endforelse
                    </div>

                    {{-- 2. PRESENSI HARIAN KANTOR --}}
                    <div style="padding:1rem;border-radius:0.95rem;border:1px solid #e2e8f0;background:#f8fafc;display:flex;flex-direction:column;gap:0.75rem;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                            <h3 style="font-size:13px;font-weight:800;color:#0f172a;margin:0;">2. Presensi Harian Kantor</h3>
                            <span style="font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:9999px;background:#dbeafe;color:#1e40af;">{{ $presensiHarian->count() }} Log Hari Ini</span>
                        </div>

                        @if($niplama !== '-')
                            <div style="display:flex;flex-wrap:wrap;gap:0.45rem;">
                                <button type="button" onclick="kirimPresensiCepat({ tipe: 'harian', status: 1 }, 'Catat Presensi Masuk Kantor untuk {{ addslashes($nama) }}?')"
                                        class="pg-action-btn" style="background:#059669;color:#ffffff;flex:1;min-width:110px;">
                                    Masuk Kantor
                                </button>
                                <button type="button" onclick="kirimPresensiCepat({ tipe: 'harian', status: 4 }, 'Catat Presensi Pulang Kantor untuk {{ addslashes($nama) }}?')"
                                        class="pg-action-btn" style="background:#2563eb;color:#ffffff;flex:1;min-width:110px;">
                                    Pulang Kantor
                                </button>
                                <button type="button" onclick="kirimPresensiCepat({ tipe: 'harian', status: 2 }, 'Catat Keluar Pribadi untuk {{ addslashes($nama) }}?')"
                                        class="pg-action-btn" style="background:#f59e0b;color:#ffffff;flex:1;min-width:110px;">
                                    Keluar Pribadi
                                </button>
                                <button type="button" onclick="kirimPresensiCepat({ tipe: 'harian', status: 3 }, 'Catat Kembali ke Kantor untuk {{ addslashes($nama) }}?')"
                                        class="pg-action-btn" style="background:#0284c7;color:#ffffff;flex:1;min-width:110px;">
                                    Kembali
                                </button>
                                <button type="button" onclick="kirimKeluarDinas()"
                                        class="pg-action-btn" style="background:#4f46e5;color:#ffffff;width:100%;">
                                    Keluar Dinas (Isi Keterangan)
                                </button>
                            </div>
                        @else
                            <div style="padding:0.75rem;border-radius:0.75rem;background:#ffffff;border:1px dashed #cbd5e1;font-size:11.5px;color:#64748b;">
                                Pegawai ini belum memiliki NIP untuk presensi harian ASN.
                            </div>
                        @endif

                        @if($presensiHarian->isNotEmpty())
                            @php
                                $stLabels = [1 => 'Masuk', 2 => 'Keluar Pribadi', 3 => 'Kembali', 4 => 'Pulang', 5 => 'Keluar Dinas'];
                            @endphp
                            <div style="display:flex;flex-direction:column;gap:0.35rem;padding-top:0.5rem;border-top:1px solid #e2e8f0;">
                                @foreach($presensiHarian->take(4) as $ph)
                                    <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;background:#ffffff;padding:0.4rem 0.65rem;border-radius:0.55rem;border:1px solid #e2e8f0;">
                                        <span style="font-weight:700;color:#0f172a;">{{ $stLabels[$ph->status] ?? 'Presensi' }}</span>
                                        <span style="font-family:monospace;color:#475569;font-weight:700;">{{ \Carbon\Carbon::parse($ph->created_at)->format('H:i') }} WITA</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- 3. JADWAL PETUGAS PST HARI INI (Jika Bertugas PST) --}}
                    @if($pstHariIni->isNotEmpty())
                        <div style="padding:1rem;border-radius:0.95rem;border:1px solid #bfdbfe;background:#eff6ff;display:flex;flex-direction:column;gap:0.75rem;">
                            <h3 style="font-size:13px;font-weight:800;color:#1e3a8a;margin:0;">3. Kehadiran Petugas PST Hari Ini</h3>
                            @foreach($pstHariIni as $pst)
                                <div style="padding:0.75rem;border-radius:0.75rem;background:#ffffff;border:1px solid #bfdbfe;display:flex;flex-direction:column;gap:0.5rem;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                                        <span style="font-size:12px;font-weight:800;color:#0f172a;">PST Sesi {{ $pst->sesi ?: 1 }} ({{ ($pst->sesi ?: 1) == 1 ? '08:00–12:00' : '13:00–15:30' }} WITA)</span>
                                        <span style="font-size:10px;font-weight:800;padding:2px 8px;border-radius:9999px;background:#e0f2fe;color:#0369a1;">{{ $pst->status ?: 'Belum Mengisi Absen' }}</span>
                                    </div>
                                    @if($canAbsenPst)
                                        <div style="display:flex;flex-wrap:wrap;gap:0.35rem;">
                                            @foreach(['Hadir' => '#059669', 'Keluar Dinas' => '#2563eb', 'Keluar Pribadi' => '#d97706', 'Berhalangan' => '#64748b', 'Tidak Hadir' => '#dc2626'] as $stName => $stBg)
                                                <button type="button" onclick="kirimPresensiCepat({ tipe: 'pst', jadwal_id: {{ (int) $pst->id }}, status: '{{ $stName }}' }, 'Ubah status PST menjadi {{ $stName }}?')"
                                                        class="pg-action-btn" style="background:{{ $stBg }};color:#ffffff;font-size:10.5px;padding:0.4rem 0.65rem;">
                                                    {{ $stName }}
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- 4. JADWAL SHIFT SATPAM (Jika Pegawai Ini Satpam — misal Iksan Djuku) --}}
                    @if($satpamJadwal->isNotEmpty())
                        <div style="padding:1rem;border-radius:0.95rem;border:1px solid #fde68a;background:#fffbeb;display:flex;flex-direction:column;gap:0.75rem;">
                            <h3 style="font-size:13px;font-weight:800;color:#92400e;margin:0;">Absensi Shift Satpam</h3>
                            @foreach($satpamJadwal as $sp)
                                @php
                                    $hasM = !empty($sp->absen_masuk_at);
                                    $hasP = !empty($sp->absen_pulang_at);
                                @endphp
                                <div style="padding:0.75rem;border-radius:0.75rem;background:{{ $hasM ? '#ffffff' : '#f1f5f9' }};border:1.5px solid {{ $hasM ? '#0f172a' : '#cbd5e1' }};display:flex;flex-direction:column;gap:0.5rem;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                                        <div>
                                            <div style="font-size:12px;font-weight:800;color:{{ $hasM ? '#000000' : '#64748b' }};">
                                                Shift {{ $sp->sesi ?: 1 }} &bull; {{ \Carbon\Carbon::parse($sp->tanggal)->locale('id')->translatedFormat('d M Y') }}
                                            </div>
                                            <div style="font-size:10.5px;color:#64748b;font-family:monospace;">
                                                {{ $hasM ? 'Masuk: ' . \Carbon\Carbon::parse($sp->absen_masuk_at)->format('H:i') : 'Belum absen masuk' }}
                                                @if($hasP) | Pulang: {{ \Carbon\Carbon::parse($sp->absen_pulang_at)->format('H:i') }} @endif
                                            </div>
                                        </div>
                                        <span style="font-size:10px;font-weight:800;padding:2px 8px;border-radius:9999px;{{ $hasM ? 'background:#0f172a;color:#ffffff;' : 'background:#e2e8f0;color:#64748b;' }}">
                                            {{ $hasP ? 'Selesai' : ($hasM ? 'Hadir' : 'Belum Absen') }}
                                        </span>
                                    </div>
                                    @if($canAbsenSatpam)
                                        <div style="display:flex;gap:0.45rem;">
                                            @if(!$hasM)
                                                <button type="button" onclick="kirimPresensiCepat({ tipe: 'satpam', jadwal_id: {{ (int) $sp->id }}, aksi: 'masuk' }, 'Catat Absen Masuk Shift Satpam untuk {{ addslashes($sp->nama) }}?')"
                                                        class="pg-action-btn" style="background:#059669;color:#ffffff;flex:1;">
                                                    Absen Masuk Shift
                                                </button>
                                            @elseif(!$hasP)
                                                <button type="button" onclick="kirimPresensiCepat({ tipe: 'satpam', jadwal_id: {{ (int) $sp->id }}, aksi: 'pulang' }, 'Catat Absen Pulang Shift Satpam untuk {{ addslashes($sp->nama) }}?')"
                                                        class="pg-action-btn" style="background:#2563eb;color:#ffffff;flex:1;">
                                                    Absen Pulang Shift
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <div style="font-size:10.5px;color:#92400e;font-style:italic;">
                                            Absen masuk/pulang Satpam hanya dapat ditekan oleh Super Admin, Admin Satpam, atau Admin CS.
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </section>
    </main>

    <script>
        function switchCardMode(mode) {
            const land = document.getElementById('cardLandscapeWrap');
            const port = document.getElementById('cardPortraitWrap');
            const btnL = document.getElementById('tabBtnLandscape');
            const btnP = document.getElementById('tabBtnPortrait');
            if (mode === 'portrait') {
                land.style.display = 'none';
                port.style.display = 'block';
                btnL.classList.remove('active');
                btnP.classList.add('active');
            } else {
                land.style.display = 'block';
                port.style.display = 'none';
                btnP.classList.remove('active');
                btnL.classList.add('active');
            }
        }

        function copyPegawaiLink() {
            const url = document.getElementById('pegawaiLinkText')?.textContent?.trim() || @json($pegawaiUrl);
            navigator.clipboard.writeText(url).then(() => {
                Swal.fire({ icon: 'success', title: 'Link Disalin!', text: url, timer: 1800, showConfirmButton: false });
            }).catch(() => {
                prompt('Salin link pegawai berikut:', url);
            });
        }

        async function uploadFotoKartu(input) {
            if (!input.files || !input.files[0]) return;
            const formData = new FormData();
            formData.append('foto', input.files[0]);
            Swal.fire({ title: 'Mengunggah Foto...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const r = await fetch(@json(route('pegawai.qr.upload_foto', ['kode' => $resolvedKode], false)), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                    body: formData
                });
                const data = await r.json();
                if (r.ok && data.success) {
                    await Swal.fire({ icon: 'success', title: 'Foto Diperbarui!', text: data.message, timer: 1500, showConfirmButton: false });
                    window.location.reload();
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal mengunggah foto.' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal terhubung ke server.' });
            } finally {
                input.value = '';
            }
        }

        function downloadQrPng() {
            const svgEl = document.querySelector('#hiddenQrSvgSource svg');
            if (!svgEl) return;
            const serializer = new XMLSerializer();
            const svgStr = serializer.serializeToString(svgEl);
            const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = function () {
                const canvas = document.createElement('canvas');
                canvas.width = 640;
                canvas.height = 640;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 20, 20, 600, 600);
                URL.revokeObjectURL(url);
                const a = document.createElement('a');
                a.download = 'QR-{{ preg_replace("/[^A-Za-z0-9_-]/", "", $resolvedKode) }}-{{ \Illuminate\Support\Str::slug($nama) }}.png';
                a.href = canvas.toDataURL('image/png');
                a.click();
            };
            img.src = url;
        }

        async function kirimKeluarDinas() {
            const res = await Swal.fire({
                title: 'Presensi Keluar Dinas',
                input: 'text',
                inputLabel: 'Tujuan / Alasan Dinas',
                inputPlaceholder: 'Misal: Rapat koordinasi di Pemprov Sultra',
                showCancelButton: true,
                confirmButtonText: 'Catat Keluar Dinas',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#4f46e5',
                inputValidator: (v) => (!v || !v.trim()) ? 'Alasan dinas wajib diisi!' : null
            });
            if (!res.isConfirmed) return;
            await kirimPresensiCepat({ tipe: 'harian', status: 5, ket_dinas: res.value.trim() }, null);
        }

        async function kirimPresensiCepat(payload, confirmText) {
            if (confirmText) {
                const ask = await Swal.fire({
                    icon: 'question',
                    title: 'Konfirmasi Presensi',
                    text: confirmText,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Catat Sekarang',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#0d7477'
                });
                if (!ask.isConfirmed) return;
            }
            Swal.fire({ title: 'Menyimpan Presensi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const r = await fetch(@json(route('pegawai.qr.presensi', ['kode' => $resolvedKode], false)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });
                const data = await r.json();
                if (r.ok && data.success) {
                    await Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, confirmButtonColor: '#059669' });
                    window.location.reload();
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Tidak dapat mencatat presensi.' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Kesalahan Jaringan', text: 'Gagal terhubung ke server SIKEREN.' });
            }
        }
    </script>
</body>
</html>
