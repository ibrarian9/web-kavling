@extends('errors.layout')

@section('code', '419')
@section('tone', 'warning')
@section('title', 'Sesi Halaman Kedaluwarsa')
@section('message', 'Formulir atau halaman ini terlalu lama dibiarkan terbuka sehingga token keamanan tidak lagi berlaku.')

@section('detail')
    Muat ulang halaman untuk memperbarui sesi keamanan Anda, lalu ulangi pengisian atau penyimpanan data.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
    <a href="{{ url('/login') }}" class="btn btn-secondary">Login Ulang</a>
@endsection

