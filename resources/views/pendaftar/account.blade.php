@extends('layouts.pendaftar')

@section('title', 'Profile Account & Keamanan Akun')
@section('active-nav', '')
@section('topbar-heading', '1')
@section('page-title', 'Profile Account & Keamanan Akun')
@section('page-subtitle', 'Kelola identitas akun individual PIC, kata sandi, Google Authenticator (2FA), dan kontrol sesi tunggal')

@section('portal-content')
    @if (session('status'))
        <div class="admin-flash admin-flash-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Periksa kembali isian formulir:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('partials.profile-account', [
        'profileContext' => 'pendaftar',
        'updateRoute' => route('pendaftar.account.update'),
        'cancelRoute' => route('pendaftar.dashboard'),
        'reset2faRoute' => route('pendaftar.account.reset2fa'),
        'securityLogs' => $activities->take(6),
    ])
@endsection
