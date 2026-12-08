<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SSO Pegawai BPS | BPS Provinsi Sulawesi Tenggara</title>

    <!-- Favicon Resmi BPS -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/img/favicon-16x16.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #0f172a;
            background:
                radial-gradient(circle at 12% 18%, rgba(14, 165, 233, 0.16) 0%, transparent 42%),
                radial-gradient(circle at 88% 82%, rgba(37, 99, 235, 0.14) 0%, transparent 45%),
                linear-gradient(135deg, #eef7ff 0%, #f8fbff 48%, #edf5ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            position: relative;
            overflow-x: hidden;
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(14, 116, 144, 0.045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(14, 116, 144, 0.045) 1px, transparent 1px);
            background-size: 36px 36px;
            pointer-events: none;
            z-index: 0;
        }

        .sso-shell {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 1080px;
            display: grid;
            grid-template-columns: 1.1fr 0.95fr;
            gap: 48px;
            align-items: center;
        }

        /* Left Hero Branding (Gaya SSO BPS Modern) */
        .sso-hero {
            padding: 12px 8px;
        }
        .bps-brand-row {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 34px;
        }
        .bps-brand-row img {
            width: 40px;
            height: 40px;
            object-fit: contain;
            filter: drop-shadow(0 2px 6px rgba(2, 132, 199, 0.18));
        }
        .bps-brand-text {
            font-size: 16px;
            font-weight: 700;
            color: #0284c7;
            letter-spacing: -0.01em;
        }
        .bps-brand-sub {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-top: 1px;
        }

        .icon-trio {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 30px;
        }
        .icon-circle {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            border: 1.5px solid #38bdf8;
            background: rgba(255, 255, 255, 0.85);
            color: #0284c7;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.09);
            transition: transform 0.2s ease;
        }
        .icon-circle:hover { transform: translateY(-2px); }
        .icon-circle.primary {
            width: 66px;
            height: 66px;
            border: none;
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: #ffffff;
            box-shadow: 0 12px 26px rgba(2, 132, 199, 0.32);
        }

        .hero-title {
            font-size: 38px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.03em;
            line-height: 1.15;
            margin-bottom: 14px;
        }
        .hero-desc {
            font-size: 15px;
            line-height: 1.65;
            color: #475569;
            max-width: 470px;
            margin-bottom: 24px;
        }

        .pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 28px;
        }
        .pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            border-radius: 999px;
            background: rgba(224, 242, 254, 0.9);
            border: 1px solid #bae6fd;
            color: #0369a1;
            font-size: 12.5px;
            font-weight: 700;
        }

        .hero-info-card {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(186, 230, 253, 0.85);
            border-radius: 16px;
            padding: 16px 18px;
            max-width: 470px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
        }
        .hero-info-title {
            font-size: 12px;
            font-weight: 800;
            color: #0369a1;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .hero-info-list {
            list-style: none;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 14px;
            font-size: 12.5px;
            color: #334155;
            font-weight: 500;
        }
        .hero-info-list li {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .dot-ok {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            flex-shrink: 0;
        }

        /* Right Authentication Card */
        .sso-card {
            background: #ffffff;
            border-radius: 22px;
            padding: 36px 34px 30px;
            box-shadow:
                0 24px 60px rgba(15, 23, 42, 0.09),
                0 2px 10px rgba(2, 132, 199, 0.06);
            border: 1px solid rgba(226, 232, 240, 0.9);
            width: 100%;
            max-width: 455px;
            margin-left: auto;
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 18px;
            border-bottom: 1px solid #f1f5f9;
        }
        .card-brand {
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .card-brand img {
            width: 34px;
            height: 34px;
            object-fit: contain;
        }
        .card-brand-title {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.01em;
            line-height: 1.2;
        }
        .card-brand-sub {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
        }
        .mode-chip {
            font-size: 11px;
            font-weight: 700;
            color: #0369a1;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            padding: 5px 10px;
            border-radius: 9px;
            white-space: nowrap;
        }

        .client-banner {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            padding: 11px 14px;
            margin-bottom: 18px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .client-banner-title {
            font-size: 11px;
            font-weight: 800;
            color: #1d4ed8;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .client-banner-name {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
        }

        .alert-box {
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 18px;
            font-size: 13px;
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }
        .alert-info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }
        .hidden { display: none !important; }

        .form-group {
            margin-bottom: 18px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 7px;
        }
        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .form-input {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            font-family: inherit;
            font-size: 14px;
            color: #0f172a;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }
        .form-input:focus {
            outline: none;
            border-color: #0284c7;
            background: #ffffff;
            box-shadow: 0 0 0 3.5px rgba(2, 132, 199, 0.14);
        }
        .form-input.has-toggle {
            padding-right: 48px;
        }
        .pwd-toggle {
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 46px;
            border: none;
            background: transparent;
            color: #64748b;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0 10px 10px 0;
        }
        .pwd-toggle:hover { color: #0284c7; }

        .field-hint {
            margin-top: 6px;
            font-size: 11.5px;
            color: #64748b;
            line-height: 1.4;
        }

        .row-between {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 8px;
            margin-bottom: 20px;
        }
        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }
        .remember-label input {
            width: 16px;
            height: 16px;
            accent-color: #0284c7;
            cursor: pointer;
        }
        .link-btn {
            background: none;
            border: none;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            color: #0284c7;
            cursor: pointer;
            text-decoration: none;
        }
        .link-btn:hover { text-decoration: underline; }

        .btn-primary {
            width: 100%;
            height: 46px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.28);
            transition: transform 0.12s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }
        .btn-primary:hover {
            filter: brightness(1.04);
            box-shadow: 0 10px 24px rgba(2, 132, 199, 0.34);
        }
        .btn-primary:active { transform: translateY(1px); }
        .btn-primary:disabled { opacity: 0.72; cursor: wait; }

        .btn-outline-blue {
            width: 100%;
            height: 42px;
            margin-top: 11px;
            border: 1.5px solid #bae6fd;
            border-radius: 10px;
            background: #f8fcff;
            color: #0369a1;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .btn-outline-blue:hover {
            background: #e0f2fe;
            border-color: #7dd3fc;
        }

        .btn-faq {
            width: 100%;
            height: 42px;
            margin-top: 10px;
            border: 1.5px solid #fecaca;
            border-radius: 10px;
            background: #fff5f5;
            color: #b91c1c;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: background 0.15s ease;
        }
        .btn-faq:hover { background: #fee2e2; }

        .card-footer {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            color: #64748b;
        }
        .card-footer a {
            color: #0284c7;
            font-weight: 600;
            text-decoration: none;
        }
        .card-footer a:hover { text-decoration: underline; }

        /* Modal FAQ */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(3px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 100;
        }
        .modal-backdrop.open { display: flex; }
        .modal-box {
            background: #ffffff;
            border-radius: 18px;
            width: 100%;
            max-width: 520px;
            box-shadow: 0 25px 65px rgba(15, 23, 42, 0.25);
            overflow: hidden;
        }
        .modal-head {
            padding: 18px 22px;
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-head h3 { font-size: 16px; font-weight: 800; }
        .modal-close {
            background: rgba(255,255,255,0.18);
            border: none;
            color: #ffffff;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
            line-height: 1;
        }
        .modal-body {
            padding: 20px 22px;
            font-size: 13.5px;
            line-height: 1.6;
            color: #334155;
            max-height: 75vh;
            overflow-y: auto;
        }
        .faq-item {
            margin-bottom: 14px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        .faq-item:last-child { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
        .faq-q { font-weight: 800; color: #0f172a; margin-bottom: 4px; font-size: 13.5px; }
        .faq-code {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 1px 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            color: #0369a1;
            font-weight: 700;
        }

        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .spinner { animation: spin 0.9s linear infinite; }

        @media (max-width: 900px) {
            .sso-shell {
                grid-template-columns: 1fr;
                gap: 26px;
                max-width: 480px;
            }
            .sso-hero { text-align: center; padding: 4px; }
            .icon-trio, .pill-row { justify-content: center; }
            .hero-title { font-size: 28px; }
            .hero-desc, .hero-info-card { margin-left: auto; margin-right: auto; text-align: left; }
            .sso-card { margin: 0 auto; padding: 28px 22px 24px; }
        }
    </style>
</head>
<body>

    <div class="sso-shell">
        <!-- Left Hero Panel -->
        <section class="sso-hero">
            <div class="bps-brand-row">
                <img src="{{ asset('favicon.svg') }}?v=2" alt="Logo BPS">
                <div>
                    <span class="bps-brand-text">BPS — Provinsi Sulawesi Tenggara</span>
                    <span class="bps-brand-sub">SIKEREN Identity &amp; Single Sign-On</span>
                </div>
            </div>

            <div class="icon-trio" aria-hidden="true">
                <div class="icon-circle">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <div class="icon-circle primary">
                    <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/>
                    </svg>
                </div>
                <div class="icon-circle">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
            </div>

            <h1 class="hero-title">Single Sign-On System</h1>
            <p class="hero-desc">
                Satu akun terpusat untuk seluruh pegawai BPS Provinsi Sulawesi Tenggara dalam mengakses SIKEREN, SIMPATI, dan layanan aplikasi internal lainnya secara aman dengan Session &amp; Token JWT.
            </p>

            <div class="pill-row">
                <span class="pill-badge">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Aman (JWT HS256)
                </span>
                <span class="pill-badge">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    {{ $totalPegawai > 0 ? number_format($totalPegawai) . '+ Pegawai' : 'Seluruh Pegawai' }}
                </span>
                <span class="pill-badge">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    Terintegrasi
                </span>
            </div>

            <div class="hero-info-card">
                <div class="hero-info-title">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Identitas Login yang Didukung
                </div>
                <ul class="hero-info-list">
                    <li><span class="dot-ok"></span> Username BPS</li>
                    <li><span class="dot-ok"></span> NIP Lama (9 Digit)</li>
                    <li><span class="dot-ok"></span> NIP Baru (18 Digit)</li>
                    <li><span class="dot-ok"></span> Email / Nama Lengkap</li>
                </ul>
            </div>
        </section>

        <!-- Right Sign-In Card -->
        <main class="sso-card">
            <div class="card-header">
                <div class="card-brand">
                    <img src="{{ asset('favicon.svg') }}?v=2" alt="BPS">
                    <div>
                        <div class="card-brand-title">SSO PEGAWAI BPS</div>
                        <div class="card-brand-sub">Portal Autentikasi Internal Sultra</div>
                    </div>
                </div>
                <span class="mode-chip">ID • 7400</span>
            </div>

            @if(!empty($isExternal) && !empty($activeClient))
                <div class="client-banner">
                    <svg width="18" height="18" style="color:#2563eb;flex-shrink:0;margin-top:2px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                    </svg>
                    <div>
                        <div class="client-banner-title">Otorisasi Aplikasi Internal</div>
                        <div class="client-banner-name">{{ $activeClient['name'] }}</div>
                    </div>
                </div>
            @endif

            @php
                $alertInfo = session('info') ?? request('info');
                $alertError = session('error') ?? request('err');
            @endphp

            <div id="ssoJsError" class="alert-box alert-error hidden" role="alert">
                <svg width="18" height="18" style="flex-shrink:0;margin-top:1px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <div>
                    <strong style="display:block;margin-bottom:2px;">Autentikasi Gagal</strong>
                    <span id="ssoJsErrorMsg"></span>
                </div>
            </div>

            @if($alertError)
                <div class="alert-box alert-error" role="alert">
                    <svg width="18" height="18" style="flex-shrink:0;margin-top:1px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <div>
                        <strong style="display:block;margin-bottom:2px;">Autentikasi Gagal</strong>
                        <span>{{ $alertError }}</span>
                    </div>
                </div>
            @endif

            @if($alertInfo)
                <div class="alert-box alert-info" role="alert">
                    <svg width="18" height="18" style="flex-shrink:0;margin-top:1px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                    <span>{{ $alertInfo }}</span>
                </div>
            @endif

            <form id="ssoLoginForm" action="{{ route('sso.authenticate', [], false) }}" method="POST" autocomplete="on">
                @csrf
                <input type="hidden" name="client_id" value="{{ $clientId ?? 'sikeren' }}">
                @if(!empty($redirectUri))
                    <input type="hidden" name="redirect_uri" value="{{ $redirectUri }}">
                @endif
                @if(!empty($state))
                    <input type="hidden" name="state" value="{{ $state }}">
                @endif

                <div class="form-group">
                    <label for="identifier" class="form-label">Username / NIP / Email Pegawai</label>
                    <div class="input-wrap">
                        <input
                            type="text"
                            id="identifier"
                            name="identifier"
                            value="{{ old('identifier', request('username', request('email'))) }}"
                            class="form-input"
                            placeholder="Contoh: hadisusanto atau 340013332"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>
                    <p class="field-hint">Masukkan username tanpa <code>@bps.go.id</code>, NIP Lama/Baru, email, atau nama lengkap.</p>
                </div>

                <div class="form-group" style="margin-bottom: 10px;">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input has-toggle"
                            placeholder="Masukkan password akun Anda"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" id="togglePwdBtn" class="pwd-toggle" title="Tampilkan / Sembunyikan Password" aria-label="Toggle password">
                            <svg id="eyeIconOpen" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg id="eyeIconClosed" class="hidden" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="row-between">
                    <label class="remember-label">
                        <input type="checkbox" name="remember" value="1" checked>
                        <span>Ingat sesi saya (7 hari)</span>
                    </label>
                    <button type="button" class="link-btn" onclick="openFaqModal()">Lupa Password?</button>
                </div>

                <button type="submit" id="ssoSubmitBtn" class="btn-primary">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span>Masuk (Sign In)</span>
                </button>

                <a href="{{ route('login') }}" class="btn-outline-blue">
                    <span>Kembali ke Halaman Login SIKEREN</span>
                </a>

                <button type="button" class="btn-faq" onclick="openFaqModal()">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>FAQ / Pusat Bantuan Login</span>
                </button>
            </form>

            <div class="card-footer">
                <span>&copy; {{ date('Y') }} BPS Prov. Sultra</span>
                <span>SSO Internal • JWT &amp; Session</span>
            </div>
        </main>
    </div>

    <!-- Modal FAQ / Pusat Bantuan -->
    <div id="faqModal" class="modal-backdrop" onclick="if(event.target === this) closeFaqModal()">
        <div class="modal-box">
            <div class="modal-head">
                <h3>Panduan &amp; FAQ SSO Pegawai BPS Sultra</h3>
                <button type="button" class="modal-close" onclick="closeFaqModal()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="faq-item">
                    <div class="faq-q">1. Akun apa yang digunakan untuk masuk?</div>
                    <p>Seluruh pegawai BPS Provinsi Sulawesi Tenggara sudah terdaftar otomatis. Anda dapat mengisi kolom ID Pegawai dengan <strong>Username BPS</strong> (tanpa <code>@bps.go.id</code>), <strong>NIP Lama</strong> (9 digit), <strong>NIP Baru</strong> (18 digit), <strong>Email</strong>, atau <strong>Nama Lengkap</strong>.</p>
                </div>
                <div class="faq-item">
                    <div class="faq-q">2. Apa password default jika belum pernah mengganti password?</div>
                    <p>Pola password default pegawai adalah <span class="faq-code">nama/panggilan + 123</span> (contoh: <span class="faq-code">wildan123</span>, <span class="faq-code">suci123</span>) atau langsung menggunakan <strong>NIP Lama / NIP Baru</strong> Anda.</p>
                </div>
                <div class="faq-item">
                    <div class="faq-q">3. Bagaimana cara mengganti password atau menyalin Token JWT?</div>
                    <p>Setelah masuk, klik profil Anda di pojok kanan atas lalu pilih menu <strong>Portal Akun SSO &amp; Token</strong> (<span class="faq-code">/sso/account</span>). Di sana Anda dapat mengganti password secara mandiri, memeriksa token JWT aktif, dan melihat riwayat login terakhir.</p>
                </div>
                <div class="faq-item">
                    <div class="faq-q">4. Terkendala login atau lupa password baru?</div>
                    <p>Silakan hubungi <strong>Tim IPDS / Admin SDM BPS Provinsi Sulawesi Tenggara</strong> untuk bantuan reset akun pegawai.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openFaqModal() {
            document.getElementById('faqModal').classList.add('open');
        }
        function closeFaqModal() {
            document.getElementById('faqModal').classList.remove('open');
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeFaqModal();
        });

        // Toggle show/hide password
        const togglePwdBtn = document.getElementById('togglePwdBtn');
        const pwdInput = document.getElementById('password');
        const eyeOpen = document.getElementById('eyeIconOpen');
        const eyeClosed = document.getElementById('eyeIconClosed');
        if (togglePwdBtn && pwdInput) {
            togglePwdBtn.addEventListener('click', function () {
                const isPwd = pwdInput.type === 'password';
                pwdInput.type = isPwd ? 'text' : 'password';
                eyeOpen.classList.toggle('hidden', isPwd);
                eyeClosed.classList.toggle('hidden', !isPwd);
            });
        }

        // AJAX submit dengan fallback form submit normal
        const ssoForm = document.getElementById('ssoLoginForm');
        if (ssoForm) {
            ssoForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                const btn = document.getElementById('ssoSubmitBtn');
                const errBox = document.getElementById('ssoJsError');
                const errMsg = document.getElementById('ssoJsErrorMsg');

                if (errBox) errBox.classList.add('hidden');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<svg class="spinner" width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,0.35)" stroke-width="3.5"></circle><path d="M12 2a10 10 0 019.95 9" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round"></path></svg><span>Memverifikasi Akun SSO...</span>';
                }

                try {
                    const formData = new FormData(ssoForm);
                    const res = await fetch(ssoForm.getAttribute('action'), {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin'
                    });

                    if (res.redirected && res.url) {
                        window.location.replace(res.url);
                        return;
                    }

                    const data = await res.json().catch(() => null);
                    if (res.ok && data && data.success) {
                        window.location.replace(data.redirect || '/dashboard');
                        return;
                    }

                    const message = (data && data.error) ? data.error : 'ID Pegawai atau Password salah. Silakan coba kembali.';
                    if (errBox && errMsg) {
                        errMsg.textContent = message;
                        errBox.classList.remove('hidden');
                    } else {
                        alert(message);
                    }
                } catch (err) {
                    ssoForm.submit();
                    return;
                }

                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg><span>Masuk (Sign In)</span>';
                }
            });
        }

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) window.location.reload();
        });
    </script>
</body>
</html>
