<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sikeren</title>
    
    <!-- Favicon Resmi BPS -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/img/favicon-16x16.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/apple-icon.png') }}?v=2">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Vite for Tailwind CSS -->
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('build/assets/app-Bv9IVi4G.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">
    
    <div class="relative w-full max-w-4xl mx-auto flex flex-col md:flex-row bg-white rounded-2xl shadow-2xl overflow-hidden min-h-[500px]">
        
        <!-- Left Side: Login Form -->
        <div class="w-full md:w-1/2 p-8 md:p-12 flex flex-col justify-center">
            
            <div class="text-center mb-8">
                <img src="{{ asset('assets/img/logo-sikeren-square.png') }}" alt="Sikeren Logo" class="w-20 h-20 mx-auto mb-4 drop-shadow-md">
                <h2 class="text-3xl font-bold text-gray-800">Sikeren</h2>
                <p class="text-gray-500 mt-2 font-medium">Sistem Kegiatan Terencana</p>
            </div>

            @php
                $alertInfo = session('info') ?? request('info');
                $alertError = session('error') ?? request('err') ?? ($db_error ?? null);
            @endphp

            <div id="jsAlertBox" class="hidden bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r shadow-xs" role="alert">
                <p class="font-bold">Gagal Masuk!</p>
                <p id="jsAlertMsg" class="text-sm mt-1"></p>
            </div>

            @if($alertInfo)
            <div class="bg-blue-50 border-l-4 border-blue-600 text-blue-800 p-4 mb-6 rounded-r shadow-xs" role="alert">
                <div class="flex items-center gap-2 mb-1">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <span class="font-bold text-xs uppercase tracking-wider">Presensi Kehadiran Rapat</span>
                </div>
                <p class="text-xs leading-relaxed">{{ $alertInfo }}</p>
            </div>
            @endif

            @if($alertError)
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r shadow-xs" role="alert">
                <p class="font-bold">Gagal Masuk!</p>
                <p class="text-sm mt-1">{{ $alertError }}</p>
            </div>
            @endif

            @php
                $ssoLoginRapatId = request('rapat_id') ?? session('presensi_rapat_id');
                $ssoLoginParams = [];
                if (!empty($ssoLoginRapatId)) {
                    $ssoLoginParams['intended'] = url('daftarhadir/' . $ssoLoginRapatId);
                } elseif (session('url.intended')) {
                    $ssoLoginParams['intended'] = session('url.intended');
                }
                $openManualDefault = !empty($alertError) || !empty(old('email')) || !empty(request('email'));
            @endphp

            <!-- Primary Login: SSO Pegawai BPS -->
            <div class="space-y-2.5">
                <a href="{{ route('sso.login', $ssoLoginParams) }}"
                   class="w-full inline-flex justify-center items-center gap-2.5 py-3.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition shadow-md shadow-blue-600/20">
                    <svg class="w-5 h-5 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"/>
                    </svg>
                    <span>Masuk dengan SSO Pegawai BPS</span>
                </a>
                <p class="text-[11px] text-center text-gray-500">
                    Gunakan akun resmi <strong>SSO Pegawai BPS</strong> untuk masuk ke SIKEREN.
                </p>
            </div>

            <div class="relative flex items-center my-5">
                <div class="flex-grow border-t border-gray-200"></div>
                <span class="flex-shrink mx-3 text-[11px] font-semibold text-gray-400 uppercase tracking-wider">atau</span>
                <div class="flex-grow border-t border-gray-200"></div>
            </div>

            <!-- Collapsible Dropdown: Login Admin / Manual -->
            <div class="rounded-xl border border-gray-200 bg-gray-50/70 overflow-hidden">
                <button type="button"
                        id="btnToggleManualLogin"
                        onclick="toggleManualLogin()"
                        aria-expanded="{{ $openManualDefault ? 'true' : 'false' }}"
                        class="w-full flex items-center justify-between px-4 py-3 text-left text-xs font-bold text-gray-700 hover:bg-gray-100/80 transition cursor-pointer">
                    <span class="inline-flex items-center gap-2">
                        <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                        <span>Login Admin / Manual</span>
                    </span>
                    <svg id="manualLoginChevron" class="w-4 h-4 text-gray-400 transition-transform duration-200 {{ $openManualDefault ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div id="manualLoginPanel" class="{{ $openManualDefault ? '' : 'hidden' }} px-4 pb-4 pt-3 border-t border-gray-200 bg-white">
                    <form id="loginForm" action="{{ route('/actionlogin', [], false) }}" method="post" class="space-y-4">
                        @csrf
                        <div>
                            <label for="email" class="block text-xs font-semibold text-gray-700">Username / NIP / Email</label>
                            <div class="mt-1 relative rounded-md shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                                    </svg>
                                </div>
                                <input type="text" name="email" id="email" value="{{ old('email', request('email')) }}" required class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-9 py-2.5 sm:text-sm border-gray-300 rounded-lg bg-gray-50 border text-gray-900" placeholder="Masukkan username, NIP, atau email">
                            </div>
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-semibold text-gray-700">Password</label>
                            <div class="mt-1 relative rounded-md shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <input type="password" name="password" id="password" required class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-9 py-2.5 sm:text-sm border-gray-300 rounded-lg bg-gray-50 border text-gray-900" placeholder="Masukkan password">
                            </div>
                        </div>

                        <div>
                            <button type="submit" id="btnSubmit" class="w-full flex justify-center items-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-slate-800 hover:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-600 transition-colors duration-200">
                                Masuk ke Sistem
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @php
                $rapatPresensiId = request('rapat_id') ?? session('presensi_rapat_id');
                if (!$rapatPresensiId && session('url.intended')) {
                    if (preg_match('/(?:scan-qr|daftarhadir|qrcode)\/(\d+)/', session('url.intended'), $matches)) {
                        $rapatPresensiId = $matches[1];
                    }
                }
            @endphp

            <div class="mt-6 pt-5 border-t border-gray-100 text-center">
                <p class="text-xs text-gray-500 mb-2.5 font-medium">Bukan pegawai BPS? (Peserta / Tamu Undangan Luar)</p>
                @if($rapatPresensiId)
                    <a href="{{ url('daftarhadir/' . $rapatPresensiId . '?tipe=eksternal') }}" 
                       class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl border border-purple-200 bg-purple-50 text-purple-700 hover:bg-purple-100 hover:border-purple-300 font-bold text-sm transition-all shadow-xs">
                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>Masuk sebagai Tamu</span>
                    </a>
                @else
                    <button type="button" onclick="promptTamuRapat()" 
                       class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl border border-purple-200 bg-purple-50 text-purple-700 hover:bg-purple-100 hover:border-purple-300 font-bold text-sm transition-all shadow-xs">
                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>Masuk sebagai Tamu</span>
                    </button>
                    <script>
                        function promptTamuRapat() {
                            const rapatId = prompt('Silakan masukkan ID Rapat atau Scan Lembar QR Rapat terlebih dahulu:');
                            if (rapatId && rapatId.trim()) {
                                window.location.href = "{{ url('daftarhadir') }}/" + encodeURIComponent(rapatId.trim()) + "?tipe=eksternal";
                            }
                        }
                    </script>
                @endif
            </div>

            <!-- Quick Testing Account Shortcuts -->
        </div>

        <!-- Right Side: Graphic/Image -->
        <div class="hidden md:block md:w-1/2 relative bg-blue-600 bg-gradient-to-br from-blue-700 to-blue-500">
            <!-- Decorative Elements -->
            <div class="absolute inset-0 bg-opacity-20 bg-pattern" style="background-image: url('data:image/svg+xml,%3Csvg width=\'20\' height=\'20\' viewBox=\'0 0 20 20\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'0.1\' fill-rule=\'evenodd\'%3E%3Ccircle cx=\'3\' cy=\'3\' r=\'3\'/%3E%3Ccircle cx=\'13\' cy=\'13\' r=\'3\'/%3E%3C/g%3E%3C/svg%3E');"></div>
            
            <div class="absolute inset-0 flex items-center justify-center p-12">
                <img src="{{ asset('assets/img/logo-sikeren.png') }}" alt="Logo Panjang" class="w-full max-w-sm drop-shadow-xl opacity-90 transition-transform duration-500 hover:scale-105">
            </div>
            
            <div class="absolute bottom-0 left-0 right-0 p-8 text-center">
                <p class="text-white text-sm font-medium opacity-80">&copy; {{ date('Y') }} BPS Provinsi Sulawesi Tenggara</p>
            </div>
        </div>
        
    </div>

    <script>
        function toggleManualLogin() {
            const panel = document.getElementById('manualLoginPanel');
            const chevron = document.getElementById('manualLoginChevron');
            const btn = document.getElementById('btnToggleManualLogin');
            if (!panel) return;
            const isHidden = panel.classList.toggle('hidden');
            if (chevron) chevron.classList.toggle('rotate-180', !isHidden);
            if (btn) btn.setAttribute('aria-expanded', String(!isHidden));
            if (!isHidden) {
                const emailInput = document.getElementById('email');
                if (emailInput) setTimeout(() => emailInput.focus(), 60);
            }
        }

        function fillAndSubmit(email, password) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
            const event = new Event('submit', { cancelable: true });
            document.getElementById('loginForm').dispatchEvent(event);
        }

        // Tangani submit via Fetch AJAX agar bebas dari blokir CSP browser dan langsung beralih seketika
        const loginFormEl = document.getElementById('loginForm');
        if (loginFormEl) {
            loginFormEl.addEventListener('submit', async function (e) {
                e.preventDefault();

                const btn = document.getElementById('btnSubmit');
                const alertBox = document.getElementById('jsAlertBox');
                const alertMsg = document.getElementById('jsAlertMsg');

                if (alertBox) alertBox.classList.add('hidden');

                if (btn) {
                    btn.disabled = true;
                    btn.classList.add('opacity-80', 'cursor-wait');
                    btn.innerHTML = '<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Memproses...';
                }

                try {
                    const formData = new FormData(this);
                    const actionUrl = this.getAttribute('action') || '/actionlogin';

                    const res = await fetch(actionUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json, text/plain, */*'
                        }
                    });

                    // 1. Jika server memberikan instruksi redirect otomatis
                    if (res.redirected && res.url) {
                        window.location.replace(res.url);
                        return;
                    }

                    const result = await res.json().catch(() => null);

                    // 2. Jika login berhasil
                    if (res.ok && result && result.success) {
                        window.location.replace(result.redirect || '/dashboard');
                        return;
                    }

                    // 3. Jika respon status HTTP 200/302 tanpa JSON
                    if (res.ok) {
                        window.location.replace('/dashboard');
                        return;
                    }

                    // 4. Jika gagal, tampilkan pesan error tanpa reload
                    const errorText = (result && result.error) ? result.error : 'Nama/Email atau Password Salah. Silakan coba lagi.';
                    if (alertBox && alertMsg) {
                        alertMsg.textContent = errorText;
                        alertBox.classList.remove('hidden');
                    } else {
                        alert(errorText);
                    }

                    if (btn) {
                        btn.disabled = false;
                        btn.classList.remove('opacity-80', 'cursor-wait');
                        btn.innerHTML = 'Masuk ke Sistem';
                    }
                } catch (err) {
                    console.warn('Fetch fallback to traditional submit:', err);
                    loginFormEl.submit();
                }
            });
        }

        // Cegah CSRF 419 Page Expired akibat Browser Cache / Tombol Back setelah logout
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>
