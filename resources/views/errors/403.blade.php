@extends('errors.layout')

@section('code', '403')
@section('tone', 'danger')
@section('title', 'Akses Ditolak')
@section('message', 'Akun Anda tidak memiliki hak akses untuk membuka halaman atau menjalankan tindakan ini.')

@php
    $customMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
@endphp
@if($customMessage !== '')
    @section('detail')
        <strong>Keterangan:</strong> {{ $customMessage }}
    @endsection
@else
    @section('detail')
        Jika Anda memerlukan akses ke modul atau proyek ini, silakan hubungi <strong>Founder</strong> atau <strong>Supervisor</strong> untuk menyesuaikan hak akses peran Anda.
    @endsection
@endif

