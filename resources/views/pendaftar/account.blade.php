@extends('layouts.pendaftar')

@section('title', 'Profil Akun & Keamanan')
@section('active-nav', 'account')
@section('page-title', 'Profil Akun & Keamanan Akun')
@section('page-subtitle', 'Ringkasan identitas akun, status Google Authenticator, dan sesi aktif.')

@section('portal-content')
    <section class="member-notice member-notice-info"><strong>Kebijakan keamanan SIP MEDIA</strong><span>Satu orang menggunakan satu akun individual. Jangan bagikan password, kode OTP, atau kunci autentikator.</span></section>
    <div class="member-two-column">
        <section class="member-card">
            <div class="member-account-heading"><span class="member-avatar member-avatar-large">{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span><div><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p><span class="member-chip">Role: Pendaftar</span></div></div>
            <dl class="member-detail-list">
                <div><dt>Email login</dt><dd>{{ $user->email }}</dd></div>
                <div><dt>Status email</dt><dd>{{ $user->email_verified_at ? 'Terverifikasi' : 'Belum diverifikasi' }}</dd></div>
                <div><dt>Perusahaan</dt><dd>{{ $profile?->nama_perusahaan ?? 'Belum dilengkapi' }}</dd></div>
                <div><dt>Media terikat</dt><dd>{{ $profile?->nama_media ?? $portal['name'] }}</dd></div>
                <div><dt>Terdaftar</dt><dd>{{ $user->created_at?->format('d M Y') ?? '—' }}</dd></div>
            </dl>
            <p class="member-note">Pengubahan password, email, dan foto profil belum tersedia pada tahap ini.</p>
        </section>

        <div class="member-stack">
            <section class="member-card">
                <div class="member-card-heading"><div><h2>Google Authenticator (2FA)</h2><p>Lapisan keamanan login akun.</p></div><span class="member-status {{ $user->google2fa_enabled ? 'member-status-success' : 'member-status-warning' }}">{{ $user->google2fa_enabled ? 'Aktif' : 'Belum aktif' }}</span></div>
                <p>{{ $user->google2fa_enabled ? 'Authenticator sudah diaktifkan untuk akun ini.' : 'Aktifkan Google Authenticator sebelum menggunakan dashboard portal.' }}</p>
                @if (! $user->google2fa_enabled)
                    <a class="member-button member-button-primary" href="{{ route('2fa.setup') }}">Aktifkan 2FA →</a>
                @else
                    <a class="member-button member-button-outline" href="{{ route('2fa.verify') }}">Verifikasi 2FA</a>
                @endif
            </section>
            <section class="member-card">
                <div class="member-card-heading"><div><h2>Sesi Login Aktif</h2><p>Jumlah sesi pada penyimpanan aplikasi.</p></div><span class="member-chip">{{ $activeSessions === null ? '—' : $activeSessions.' sesi' }}</span></div>
                <p>Kunci sesi tunggal mengikuti pengaturan saat login. Keluar dari akun akan mengakhiri sesi ini.</p>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="member-button member-button-danger" type="submit">Keluar dari akun ini</button></form>
            </section>
        </div>
    </div>

    <section class="member-card">
        <div class="member-card-heading"><div><h2>Riwayat Keamanan</h2><p>Aktivitas terbaru yang tercatat pada audit log.</p></div><span class="member-chip">Read-only</span></div>
        @if ($activities->isNotEmpty())
            <div class="member-activity-list">
                @foreach ($activities as $activity)
                    <article><span class="member-activity-mark">•</span><div><strong>{{ str($activity->description)->replace('_', ' ')->headline() }}</strong><p>{{ $activity->created_at?->format('d M Y · H:i') }}</p></div></article>
                @endforeach
            </div>
        @else
            <div class="member-empty-state"><strong>Belum ada catatan keamanan</strong><p>Aktivitas akun akan ditampilkan di sini setelah dicatat.</p></div>
        @endif
    </section>
@endsection
