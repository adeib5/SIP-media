@extends('layouts.public')

@section('title', 'Aktivasi Google Authenticator')

@section('content')
    <main class="auth-shell auth-verify">
        <aside class="auth-aside">
            <a class="auth-brand" href="{{ route('home') }}">
                <span class="auth-brand-mark">SIP</span>
                <span><strong>SIP MEDIA</strong><small>Diskominfo Kota Bandar Lampung</small></span>
            </a>
            <div class="auth-aside-content">
                <span class="auth-kicker">Keamanan akun · Langkah terakhir</span>
                <h1>Aktifkan verifikasi<br>dua langkah.</h1>
                <p>Google Authenticator wajib diaktifkan sebelum Anda dapat menggunakan layanan akun.</p>
                <ol class="auth-steps">
                    <li><span>1</span><div><strong>Pindai kode QR</strong><small>Buka Google Authenticator lalu tambahkan akun SIP MEDIA.</small></div></li>
                    <li><span>2</span><div><strong>Simpan kunci setup dengan aman</strong><small>Jangan bagikan kunci ini kepada orang lain.</small></div></li>
                    <li><span>3</span><div><strong>Konfirmasi kode 6 digit</strong><small>Masukkan kode terbaru untuk menyelesaikan aktivasi.</small></div></li>
                </ol>
            </div>
            <p class="auth-aside-footer">⌑ Akun individual &nbsp; · &nbsp; ◈ Google Authenticator wajib</p>
        </aside>
        <section class="auth-main">
            <div class="auth-card auth-card-2fa">
                <div class="auth-card-heading">
                    <div class="auth-card-title">
                        <span class="auth-mini-mark">S</span>
                        <div><h2>Aktivasi Google Authenticator</h2><p>Pindai QR dan konfirmasi kode dari aplikasi Anda</p></div>
                    </div>
                    <span class="auth-role-badge">2FA wajib</span>
                </div>
                <div class="auth-setup-content">
                    <img class="auth-qr-code" src="{{ $qrCodeSrc }}" width="220" height="220" alt="Kode QR setup Google Authenticator">
                    <div class="auth-setup-instructions">
                        <strong>1. Pindai QR dengan aplikasi authenticator</strong>
                        <p>Gunakan aplikasi resmi Google Authenticator atau aplikasi TOTP yang kompatibel.</p>
                        <strong>2. Jika tidak bisa memindai, masukkan kunci setup</strong>
                        <code>{{ $secret }}</code>
                        <p class="auth-secret-warning">Kunci ini dapat menghasilkan kode login. Jaga kerahasiaannya.</p>
                    </div>
                </div>
                <form class="auth-form auth-confirm-2fa" method="POST" action="{{ route('2fa.enable') }}">
                    @csrf
                    <div class="auth-field">
                        <label for="setup-code">Kode 6 digit dari aplikasi <span>*</span></label>
                        <input id="setup-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required>
                        @error('code')<small class="auth-inline-error">{{ $message }}</small>@enderror
                    </div>
                    <button class="auth-submit" type="submit">Aktifkan 2FA & lanjutkan <span>→</span></button>
                </form>
                <form class="auth-logout-form" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Keluar dari akun ini</button>
                </form>
            </div>
        </section>
    </main>
@endsection
