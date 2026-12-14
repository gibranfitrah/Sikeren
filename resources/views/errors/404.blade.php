@extends('errors.sikeren-layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('banner_gradient', 'from-blue-700 via-blue-600 to-indigo-600')
@section('icon_bg', 'bg-blue-50 text-blue-600 border border-blue-200')
@section('headline', 'Tautan atau data yang Anda cari tidak ditemukan')
@section('message', 'Halaman mungkin sudah dipindahkan, dihapus, atau alamat URL yang dimasukkan kurang tepat. Silakan kembali ke Dashboard SIKEREN untuk melanjutkan.')

@section('icon')
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
@endsection
