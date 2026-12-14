@extends('errors.sikeren-layout')

@section('code', '500')
@section('title', 'Gangguan Sistem')
@section('banner_gradient', 'from-rose-700 via-red-600 to-orange-600')
@section('icon_bg', 'bg-rose-50 text-rose-600 border border-rose-200')
@section('headline', 'Terjadi kesalahan sementara pada server')
@section('message', 'Sistem sedang mengalami gangguan teknis saat memproses permintaan Anda. Silakan muat ulang beberapa saat lagi atau hubungi Tim Pengelola SIKEREN BPS Provinsi Sulawesi Tenggara.')

@section('icon')
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
@endsection

@section('extra_action')
    <button type="button" onclick="window.location.reload()"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer">
        Coba Lagi
    </button>
@endsection
