@extends('errors.layout')

@section('code', '500')
@section('tone', 'danger')
@section('title', 'Gangguan Sistem Internal')
@section('message', 'Terjadi kendala pada server saat memproses permintaan Anda. Data transaksi yang sedang berjalan tetap dijaga agar tidak tercatat sebagian.')

@section('detail')
    Coba muat ulang halaman beberapa saat lagi. Jika kendala terus berulang, informasikan waktu kejadian pada bagian bawah kartu ini kepada tim teknis atau <strong>Founder</strong>.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
    <a href="{{ url('/dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
@endsection

