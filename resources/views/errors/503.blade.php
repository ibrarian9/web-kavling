@extends('errors.layout')

@section('code', '503')
@section('tone', 'warning')
@section('title', 'Sistem Sedang Pemeliharaan')
@section('message', 'Aplikasi sedang menjalani pembaruan atau perawatan rutin untuk menjaga keamanan dan kinerja sistem.')

@section('detail')
    Silakan tunggu beberapa menit lalu muat ulang halaman ini. Seluruh data proyek dan keuangan Anda tetap aman.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
@endsection

