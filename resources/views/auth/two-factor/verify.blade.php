@extends('layouts.public')

@section('title', 'Verifikasi Google Authenticator')

@section('content')
    <main class="auth-shell auth-verify">
        <aside class="auth-aside">
            <a class="auth-brand" href="{{ route('home') }}">
                <span class="auth-brand-mark">SIP</span>
                <span><strong>SIP MEDIA</strong><small>Diskominfo Kota Bandar Lampung</small></span>
            </a>
            <div class="auth-aside-content">
                <span class="auth-kicker">Akun Anda dilindungi 2FA</span>
                <h1>Satu orang,<br>satu akun aman.</h1>
                <p>Verifikasi identitas Anda dengan kode sementara yang dibuat aplikasi authenticator.</p>
                <ol class="auth-steps">
                    <li><span>1</span><div><strong>Buka Google Authenticator</strong><small>Pilih akun SIP MEDIA yang terhubung.</small></div></li>
                    <li><span>2</span><div><strong>Masukkan kode terbaru</strong><small>Kode 6 digit berganti secara berkala.</small></div></li>
                    <li><span>3</span><div><strong>Lanjutkan ke layanan</strong><small>Jangan bagikan kode verifikasi kepada siapa pun.</small></div></li>
                </ol>
            </div>
            <p class="auth-aside-footer">⌑ Kode hanya berlaku singkat &nbsp; · &nbsp; ◈ Jangan bagikan OTP</p>
        </aside>
        <section class="auth-main">
            <div class="auth-card auth-card-2fa">
                <div class="auth-card-heading">
                    <div class="auth-card-title">
                        <span class="auth-mini-mark">S</span>
                        <div><h2>Verifikasi akun</h2><p>{{ $email }}</p></div>
                    </div>
                    <span class="auth-session-badge">Google Authenticator aktif</span>
                </div>
                <form class="auth-form auth-confirm-2fa" method="POST" action="{{ route('2fa.verify.submit') }}">
                    @csrf
                    <div class="auth-field">
                        <label for="verify-code">Kode OTP 6 digit <span>*</span></label>
                        <input id="verify-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" autofocus required>
                        @error('code')<small class="auth-inline-error">{{ $message }}</small>@enderror
                    </div>
                    <button class="auth-submit" type="submit">Verifikasi & masuk <span>→</span></button>
                    <a class="auth-recovery-link auth-recovery-centered" href="{{ route('2fa.recovery.placeholder') }}">Tidak bisa mengakses authenticator?</a>
                </form>
                <form class="auth-logout-form" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Keluar dari akun ini</button>
                </form>
            </div>
        </section>
    </main>
@endsection
