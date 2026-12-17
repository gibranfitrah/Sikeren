@extends('layouts.app')

@section('title', 'Portal Akun & Token SSO | Sikeren')
@section('header_title', 'Portal Akun & Token SSO')

@push('styles')
<style>
    .sso-portal-banner {
        background: linear-gradient(135deg, #0369a1 0%, #0284c7 52%, #1d4ed8 100%);
        color: #ffffff;
        border-radius: 1.25rem;
        padding: 1.75rem;
        box-shadow: 0 16px 36px rgba(2, 132, 199, 0.22);
    }
    .sso-card-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .sso-kv-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.875rem 1.25rem;
    }
    @media (max-width: 640px) {
        .sso-kv-grid { grid-template-columns: 1fr; }
    }
    .sso-kv-item {
        background: #f8fafc;
        border: 1px solid #eef2f7;
        border-radius: 0.75rem;
        padding: 0.75rem 0.95rem;
    }
    .sso-kv-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 3px;
    }
    .sso-kv-val {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        word-break: break-word;
    }
    .sso-token-box {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        line-height: 1.55;
        background: #0f172a;
        color: #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.9rem 1rem;
        word-break: break-all;
        border: 1px solid #1e293b;
    }
    .sso-code-pre {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11.5px;
        line-height: 1.5;
        background: #0f172a;
        color: #cbd5e1;
        border-radius: 0.75rem;
        padding: 0.9rem 1rem;
        overflow-x: auto;
        white-space: pre;
    }
</style>
@endpush

@section('content')
@php
    $nama      = $ssoUser['nama'] ?? ($user->nama_lengkap ?? 'Pegawai BPS');
    $nip       = $ssoUser['nip'] ?? ($user->niplama ?? '-');
    $nipbaru   = $ssoUser['nipbaru'] ?? ($user->nipbaru ?? '-');
    $username  = $ssoUser['username'] ?? ($user->username ?? '-');
    $email     = $ssoUser['email'] ?? ($user->email ?? '-');
    $jabatan   = $ssoUser['jabatan'] ?? ($user->role_label ?: 'Pegawai BPS');
    $org       = $ssoUser['kodeorganisasi'] ?? 'BPS Provinsi Sulawesi Tenggara';
    $roleLabel = $user ? $user->getAgendaAccessLabel() : ($ssoUser['role_agenda'] ?? 'Anggota');
    $simpatiRoles = $ssoUser['simpati_roles'] ?? [];
    $expTs     = (int) ($ssoUser['expires_at'] ?? ($jwtPayload['exp'] ?? 0));
    $expText   = $expTs > 0 ? \Carbon\Carbon::createFromTimestamp($expTs)->locale('id')->translatedFormat('d M Y, H:i') . ' WITA' : '-';
    $maskedJwt = strlen($jwtToken) > 36
        ? substr($jwtToken, 0, 22) . '••••••••••••••••••••••••••••••••••••••••' . substr($jwtToken, -14)
        : $jwtToken;
    $appBase = rtrim(url('/'), '/');
    $ssoProvider = strtolower(trim((string) ($ssoUser['provider'] ?? session('sso_provider', ''))));
    $isBpsSsoLogin = in_array($ssoProvider, ['bps_sso', 'bps-sso', 'bps-sso-php', 'sso_bps', 'keycloak', 'oidc'], true);
    $statusBadgeLabel = $isBpsSsoLogin ? '● SSO Pegawai BPS Aktif' : '● Login Lokal Aktif';
    $providerChipLabel = $isBpsSsoLogin ? 'accounts.bps.go.id' : 'Sesi Lokal SIKEREN';
    $canSeeDevTools = $user && (
        (method_exists($user, 'isAdmin') && $user->isAdmin())
        || \App\Support\SimpatiRoles::isSuperAdmin($user)
        || \App\Support\SimpatiRoles::isTesterAccount($user)
    );
@endphp

<div class="space-y-6 pb-8">
    @if(session('sso_success'))
        <div class="rounded-xl border px-4 py-3 text-sm font-semibold flex items-center gap-2.5" style="background:#ecfdf5;border-color:#a7f3d0;color:#065f46;">
            <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <span>{{ session('sso_success') }}</span>
        </div>
    @endif

    @if(session('sso_error') || $errors->any())
        <div class="rounded-xl border px-4 py-3 text-sm font-semibold flex items-center gap-2.5" style="background:#fef2f2;border-color:#fecaca;color:#991b1b;">
            <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <span>{{ session('sso_error') ?: $errors->first() }}</span>
        </div>
    @endif

    <!-- Hero Identity Banner -->
    <div class="sso-portal-banner">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5">
            <div class="flex items-center gap-4">
                @php
                    $portalFoto = \App\Support\SsoAuth::avatarUrl($user);
                    $portalFallback = \App\Support\SsoAuth::defaultAvatarDataUri();
                    $hasCustomAvatar = \App\Support\SsoAuth::customAvatarUrl($user) !== null;
                @endphp
                <img src="{{ $portalFoto }}"
                     alt="{{ $nama }}"
                     referrerpolicy="no-referrer"
                     onerror="if(this.src !== '{{ $portalFallback }}'){ this.src = '{{ $portalFallback }}'; }"
                     class="w-16 h-16 rounded-2xl object-cover shrink-0"
                     style="width:64px;height:64px;object-fit:cover;border-radius:1rem;border:2px solid rgba(255,255,255,0.45);background:rgba(255,255,255,0.18);">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold" style="background:rgba(16,185,129,0.22);border:1px solid rgba(167,243,208,0.5);color:#ecfdf5;">
                            {{ $statusBadgeLabel }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold" style="background:rgba(255,255,255,0.16);color:#e0f2fe;">
                            {{ $providerChipLabel }}
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight leading-snug">{{ $nama }}</h1>
                    <p class="text-xs sm:text-sm mt-0.5" style="color:#e0f2fe;">
                        {{ $jabatan }} &bull; NIP {{ $nip ?: '-' }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @php
                    $myQrKode = $user ? \App\Http\Controllers\PegawaiQrController::resolveKode($user) : '';
                @endphp
                @if($myQrKode !== '')
                <a href="{{ route('pegawai.qr.show', ['kode' => $myQrKode]) }}" target="_blank"
                   class="px-4 py-2.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-2"
                   style="background:rgba(16,185,129,0.22);border:1px solid rgba(167,243,208,0.55);color:#ffffff;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span>Kartu &amp; QR Pegawai Saya</span>
                </a>
                @endif
                @if($canSeeDevTools)
                <form action="{{ route('sso.token.refresh') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold transition cursor-pointer inline-flex items-center gap-2" style="background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.35);color:#ffffff;">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Perbarui Token JWT</span>
                    </button>
                </form>
                @endif
                <a href="{{ route('sso.logout') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-2" style="background:#ffffff;color:#0369a1;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Keluar SSO</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main 2-Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left 7 cols: Identitas + Token JWT -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Kartu Identitas Pegawai -->
            <div class="sso-card-panel p-5 sm:p-6">
                <div class="flex items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Identitas Pegawai</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Data profil sesi aktif yang digunakan di seluruh layanan SIKEREN.</p>
                    </div>
                    @if($canSeeDevTools)
                    <a href="{{ route('sso.me') }}" target="_blank" class="px-3 py-1.5 rounded-lg text-xs font-bold transition" style="background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;">
                        Lihat JSON /sso/me &rarr;
                    </a>
                    @endif
                </div>

                <div class="sso-kv-grid">
                    <div class="sso-kv-item">
                        <div class="sso-kv-label">Nama Lengkap</div>
                        <div class="sso-kv-val">{{ $nama }}</div>
                    </div>
                    <div class="sso-kv-item">
                        <div class="sso-kv-label">Username BPS</div>
                        <div class="sso-kv-val font-mono">{{ $username }}</div>
                    </div>
                    <div class="sso-kv-item">
                        <div class="sso-kv-label">NIP Lama (9 Digit)</div>
                        <div class="sso-kv-val font-mono">{{ $nip ?: '-' }}</div>
                    </div>
                    <div class="sso-kv-item">
                        <div class="sso-kv-label">NIP Baru (18 Digit)</div>
                        <div class="sso-kv-val font-mono">{{ $nipbaru ?: '-' }}</div>
                    </div>
                    <div class="sso-kv-item">
                        <div class="sso-kv-label">Email Resmi</div>
                        <div class="sso-kv-val">{{ $email }}</div>
                    </div>
                    <div class="sso-kv-item">
                        <div class="sso-kv-label">Unit / Tim Kerja</div>
                        <div class="sso-kv-val">{{ $org }}</div>
                    </div>
                    <div class="sso-kv-item">
                        <div class="sso-kv-label">Hak Akses Agenda</div>
                        <div class="sso-kv-val">{{ $roleLabel }}</div>
                    </div>
                    <div class="sso-kv-item">
                        <div class="sso-kv-label">Waktu Login Sesi</div>
                        <div class="sso-kv-val">{{ $loginAt ?: now()->toDateTimeString() }}</div>
                    </div>
                </div>

                @if(!empty($simpatiRoles))
                    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-slate-500">Role Admin SIMPATI:</span>
                        @foreach($simpatiRoles as $rKey)
                            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">
                                {{ \App\Support\SimpatiRoles::LABELS[$rKey] ?? $rKey }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($canSeeDevTools)
            <!-- Token JWT & Session Inspector (Khusus Admin / Developer) -->
            <div class="sso-card-panel p-5 sm:p-6" x-data="{ showFullToken: false, showPayload: false, copied: false }">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Token Akses JWT (HS256)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Gunakan sebagai header <code>Authorization: Bearer &lt;token&gt;</code> pada aplikasi internal BPS Sultra.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold" style="{{ $jwtValid ? 'background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;' : 'background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;' }}">
                        {{ $jwtValid ? '● Token Valid' : '● Perlu Refresh' }}
                    </span>
                </div>

                <div class="sso-token-box">
                    <span x-show="!showFullToken">{{ $maskedJwt ?: '(Token belum diterbitkan)' }}</span>
                    <span x-show="showFullToken" x-cloak>{{ $jwtToken ?: '(Token belum diterbitkan)' }}</span>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                    <div class="text-xs text-slate-500 font-medium">
                        Berlaku hingga: <strong class="text-slate-700">{{ $expText }}</strong>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="showFullToken = !showFullToken" class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer" style="background:#f1f5f9;color:#334155;border:1px solid #e2e8f0;">
                            <span x-text="showFullToken ? 'Sembunyikan' : 'Tampilkan Token'">Tampilkan Token</span>
                        </button>
                        <button type="button"
                                @click="navigator.clipboard.writeText(@js($jwtToken)).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer" style="background:#0284c7;color:#ffffff;">
                            <span x-text="copied ? '✓ Tersalin!' : 'Salin JWT'">Salin JWT</span>
                        </button>
                        <button type="button" @click="showPayload = !showPayload" class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer" style="background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;">
                            <span x-text="showPayload ? 'Tutup Claims' : 'Lihat Claims JSON'">Lihat Claims JSON</span>
                        </button>
                    </div>
                </div>

                <div x-show="showPayload" x-cloak class="mt-4">
                    <div class="sso-code-pre">{{ json_encode($jwtPayload ?: [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</div>
                </div>
            </div>

            <!-- Panduan Integrasi Aplikasi Internal BPS Sultra -->
            <div class="sso-card-panel p-5 sm:p-6" x-data="{ openDocs: false }">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Integrasi Aplikasi Internal BPS Sultra</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Endpoint OAuth2-style &amp; JWT agar aplikasi internal lain bisa ikut login dengan 1 akun pegawai.</p>
                    </div>
                    <button type="button" @click="openDocs = !openDocs" class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer shrink-0" style="background:#f1f5f9;color:#0f172a;border:1px solid #e2e8f0;">
                        <span x-text="openDocs ? 'Sembunyikan Panduan' : 'Buka Panduan API'">Buka Panduan API</span>
                    </button>
                </div>

                <div x-show="openDocs" x-cloak class="mt-4 pt-4 border-t border-slate-100 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                            <span class="font-extrabold text-blue-700">1. GET /sso/authorize</span>
                            <p class="text-slate-600 mt-1">Arahkan user dengan parameter <code>client_id</code>, <code>redirect_uri</code>, &amp; <code>state</code>. Jika sudah login, langsung kembali membawa <code>?code=...</code>.</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                            <span class="font-extrabold text-blue-700">2. POST /sso/token</span>
                            <p class="text-slate-600 mt-1">Tukar <code>grant_type=authorization_code</code> &amp; <code>code</code> menjadi <code>access_token</code> (JWT) + objek <code>user</code> lengkap.</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                            <span class="font-extrabold text-blue-700">3. GET /sso/me</span>
                            <p class="text-slate-600 mt-1">Kirim header <code>Authorization: Bearer &lt;JWT&gt;</code> untuk mengambil profil pegawai terverifikasi.</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                            <span class="font-extrabold text-blue-700">4. POST /sso/verify</span>
                            <p class="text-slate-600 mt-1">Validasi keaslian tanda tangan HMAC, status revoke, dan masa berlaku token JWT.</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700 mb-1.5">Contoh Verifikasi Token (cURL):</p>
                        <div class="sso-code-pre">curl -H "Authorization: Bearer &lt;JWT_TOKEN&gt;" "{{ $appBase }}/sso/me"</div>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Right 5 cols: Foto Profil + Ganti Password + Riwayat Login -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Ganti Foto Profil Mandiri -->
            <div class="sso-card-panel p-5 sm:p-6" x-data="{ previewUrl: @js($portalFoto), fileName: '' }">
                <div class="mb-4 pb-3 border-b border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-800">Foto Profil Akun</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Unggah foto profil pilihan Anda sendiri (JPG, PNG, WEBP — maks. 2 MB).</p>
                </div>

                <div class="flex items-center gap-4 mb-4">
                    <img :src="previewUrl"
                         alt="{{ $nama }}"
                         referrerpolicy="no-referrer"
                         onerror="if(this.src !== '{{ $portalFallback }}'){ this.src = '{{ $portalFallback }}'; }"
                         style="width:68px;height:68px;object-fit:cover;border-radius:1rem;border:2px solid #e2e8f0;background:#f8fafc;flex-shrink:0;">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ $nama }}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            @if($hasCustomAvatar)
                                Menggunakan foto unggahan sendiri.
                            @elseif(!empty($ssoUser['foto']))
                                Menggunakan foto resmi SSO BPS.
                            @else
                                Belum ada foto khusus — silakan unggah foto Anda.
                            @endif
                        </p>
                        <p x-show="fileName" x-cloak class="text-[11px] font-semibold mt-1" style="color:#0284c7;" x-text="'Dipilih: ' + fileName"></p>
                    </div>
                </div>

                <form action="{{ route('sso.avatar.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label for="avatarInput"
                               class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-xs font-bold cursor-pointer transition"
                               style="background:#f0f9ff;color:#0369a1;border:1.5px dashed #7dd3fc;">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Pilih Foto dari Perangkat</span>
                        </label>
                        <input id="avatarInput" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required class="hidden"
                               @change="if ($event.target.files[0]) { fileName = $event.target.files[0].name; previewUrl = URL.createObjectURL($event.target.files[0]); }">
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl text-sm font-bold cursor-pointer transition" style="background:#0284c7;color:#ffffff;">
                        Simpan Foto Profil
                    </button>
                </form>

                @if($hasCustomAvatar)
                    <form action="{{ route('sso.avatar.reset') }}" method="POST" class="mt-2.5">
                        @csrf
                        <button type="submit" class="w-full py-2 px-4 rounded-xl text-xs font-bold cursor-pointer transition" style="background:#f8fafc;color:#475569;border:1px solid #cbd5e1;">
                            Hapus Foto Kustom &amp; Kembalikan Bawaan
                        </button>
                    </form>
                @endif
            </div>

            <!-- Ganti Password Mandiri -->
            <div class="sso-card-panel p-5 sm:p-6">
                <div class="mb-4 pb-3 border-b border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-800">Ganti Password Mandiri</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        @if($hasCustomPwd)
                            Akun Anda sudah menggunakan password khusus yang aman.
                        @else
                            Disarankan mengganti password default agar akun SSO Anda lebih aman.
                        @endif
                    </p>
                </div>

                <form action="{{ route('sso.password.update') }}" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-700 mb-1">Password Saat Ini</label>
                        <input type="password" id="current_password" name="current_password" required
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"
                               placeholder="Masukkan password saat ini">
                    </div>
                    <div>
                        <label for="new_password" class="block text-xs font-bold text-slate-700 mb-1">Password Baru (min. 6 karakter)</label>
                        <input type="password" id="new_password" name="new_password" minlength="6" required
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"
                               placeholder="Buat password baru">
                    </div>
                    <div>
                        <label for="new_password_confirmation" class="block text-xs font-bold text-slate-700 mb-1">Ulangi Password Baru</label>
                        <input type="password" id="new_password_confirmation" name="new_password_confirmation" minlength="6" required
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"
                               placeholder="Konfirmasi password baru">
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl text-sm font-bold cursor-pointer transition" style="background:#0284c7;color:#ffffff;">
                        Simpan Password Baru
                    </button>
                </form>
            </div>

            <!-- Riwayat Login SSO Terakhir (Dropdown) -->
            @php $recentLogsCount = is_countable($recentLogs) ? count($recentLogs) : 0; @endphp
            <div class="sso-card-panel p-5 sm:p-6" x-data="{ openLogs: false }">
                <button type="button"
                        @click="openLogs = !openLogs"
                        class="w-full flex items-center justify-between gap-3 text-left cursor-pointer focus:outline-none"
                        style="background:transparent;border:0;padding:0;">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-base font-extrabold text-slate-800">Riwayat Login Terakhir</h2>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold" style="background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;">
                                {{ $recentLogsCount }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Catatan perangkat &amp; waktu masuk akun SSO Anda.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold shrink-0"
                          style="background:#f1f5f9;color:#334155;border:1px solid #e2e8f0;">
                        <span x-text="openLogs ? 'Tutup' : 'Lihat'">Lihat</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             style="transition:transform 0.2s ease;"
                             :style="openLogs ? 'transform:rotate(180deg);transition:transform 0.2s ease;' : 'transform:rotate(0deg);transition:transform 0.2s ease;'">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </span>
                </button>

                <div x-show="openLogs" x-cloak class="mt-4 pt-4 border-t border-slate-100 space-y-2.5" style="max-height:360px;overflow-y:auto;">
                    @forelse($recentLogs as $log)
                        @php
                            $isRevoked = (($log['status'] ?? 'active') === 'revoked');
                            $isCurrent = !empty($ssoUser['jti']) && (($log['jti'] ?? '') === $ssoUser['jti']);
                        @endphp
                        <div class="p-3 rounded-xl border flex items-start justify-between gap-3" style="background:#f8fafc;border-color:#e2e8f0;">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-xs font-bold text-slate-800">{{ $log['device'] ?? 'Browser' }}</span>
                                    @if($isCurrent)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold" style="background:#dbeafe;color:#1d4ed8;">Sesi Ini</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    IP: <span class="font-mono">{{ $log['ip_address'] ?? '-' }}</span> &bull; App: {{ $log['client_id'] ?? 'sikeren' }}
                                </p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $log['login_at'] ?? '-' }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0" style="{{ $isRevoked ? 'background:#f1f5f9;color:#64748b;' : 'background:#ecfdf5;color:#047857;' }}">
                                {{ $isRevoked ? 'Keluar' : 'Aktif' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-6">Belum ada riwayat login tercatat.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
