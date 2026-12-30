@extends('layouts.admin')

@section('title', 'Profile Account & Keamanan Akun')
@section('active-nav', '')
@section('page-title', 'Profile Account & Keamanan Akun')

@section('topbar-actions')
    <span class="admin-pill {{ $user->google2fa_enabled ? 'admin-pill-success' : 'admin-pill-warning' }}">
        {{ $user->google2fa_enabled ? '✓ 2FA Aktif' : '2FA Belum Aktif' }} · {{ $activeSessionCount }} Sesi
    </span>
@endsection

@section('admin-content')
    @include('partials.profile-account', [
        'profileContext' => 'admin',
        'updateRoute' => route('admin.profile.update'),
        'cancelRoute' => route('admin.dashboard'),
        'reset2faRoute' => route('admin.profile.reset2fa'),
        'securityLogs' => $securityLogs,
        'profile' => null,
        'portal' => null,
    ])
@endsection
