<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') â€” @yield('title') | SIKEREN</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('build/assets/app-Cp0dssrh.css') }}">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center p-4 sm:p-6 text-slate-800">
    <div class="w-full max-w-lg bg-white rounded-3xl border border-slate-200/80 shadow-xl overflow-hidden">
        <div class="bg-gradient-to-r @yield('banner_gradient', 'from-blue-700 via-blue-600 to-indigo-600') px-7 py-6 text-white flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-white/15 border border-white/25 p-1.5 flex items-center justify-center shrink-0">
                    <img src="{{ asset('assets/img/logo-sikeren-k-white.png') }}?v=4" alt="siKeren" class="w-full h-full object-contain drop-shadow-sm">
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-white/80">SIKEREN &bull; BPS Prov. Sultra</p>
                    <h1 class="text-lg font-black leading-tight">@yield('title')</h1>
                </div>
            </div>
            <span class="px-3 py-1 rounded-xl bg-white/15 border border-white/25 text-xl font-black tracking-tight shrink-0">@yield('code')</span>
        </div>

        <div class="p-7 sm:p-8 space-y-5">
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-2xl @yield('icon_bg', 'bg-blue-50 text-blue-600') flex items-center justify-center shrink-0">
                    @yield('icon')
                </div>
                <div class="space-y-1.5">
                    <h2 class="text-base font-extrabold text-slate-900">@yield('headline')</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">@yield('message')</p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2.5">
                <button type="button" onclick="window.history.back()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Halaman Sebelumnya
                </button>
                <div class="flex items-center gap-2">
                    @yield('extra_action')
                    <a href="{{ url('/dashboard') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
