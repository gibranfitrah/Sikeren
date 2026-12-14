@extends('errors.sikeren-layout')

@section('code', '403')
@section('title', 'Akses Terbatas')
@section('banner_gradient', 'from-amber-600 via-orange-600 to-rose-600')
@section('icon_bg', 'bg-amber-50 text-amber-600 border border-amber-200')
@section('headline', 'Anda tidak memiliki hak akses ke halaman ini')
@section('message', (isset($exception) && $exception->getMessage()) ? $exception->getMessage() : 'Halaman atau aksi ini hanya dapat diakses oleh role admin / pejabat yang berwenang di SIKEREN. Hubungi Super Admin jika Anda memerlukan akses.')

@section('icon')
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
@endsection
