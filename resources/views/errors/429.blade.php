@extends('errors.layout')

@section('code', '429')
@section('tone', 'warning')
@section('title', 'Terlalu Banyak Permintaan')
@section('message', 'Sistem membatasi sementara permintaan dari perangkat Anda karena percobaan berulang dalam waktu singkat.')

@section('detail')
    Tunggu sekitar <strong>1 menit</strong> sebelum mencoba kembali. Pembatasan ini melindungi keamanan akun dan kestabilan server.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Coba Lagi</button>
    <a href="{{ url('/login') }}" class="btn btn-secondary">Ke Halaman Login</a>
@endsection

