@extends('errors.sikeren-layout')

@section('code', '419')
@section('title', 'Sesi Halaman Kedaluwarsa')
@section('banner_gradient', 'from-indigo-700 via-blue-600 to-sky-600')
@section('icon_bg', 'bg-indigo-50 text-indigo-600 border border-indigo-200')
@section('headline', 'Token keamanan formulir telah kedaluwarsa')
@section('message', 'Hal ini biasa terjadi jika halaman dibiarkan terbuka terlalu lama. Muat ulang halaman atau masuk kembali menggunakan akun SSO Pegawai BPS Anda.')

@section('icon')
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
@endsection

@section('extra_action')
    <button type="button" onclick="window.location.reload()"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold transition cursor-pointer">
        Muat Ulang
    </button>
@endsection
