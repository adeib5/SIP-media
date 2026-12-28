@extends('layouts.public')

@section('title', 'Masuk')

@section('content')
    <main class="auth-shell auth-login">
        <aside class="auth-aside">
            <a class="auth-brand" href="{{ route('home') }}">
                <span class="auth-brand-mark">SIP</span>
                <span><strong>SIP MEDIA</strong><small>Diskominfo Kota Bandar Lampung</small></span>
            </a>
            <div class="auth-aside-content">
                @if ($portal)
                    <span class="auth-kicker">Portal dipilih: {{ $portal['name'] }}</span>
                @else
                    <span class="auth-kicker">Sistem Informasi Kerja Sama Media</span>
                @endif
                <h1>Satu Orang, Satu Akun.<br>Dilindungi Google Authenticator.</h1>
                <p>Gunakan akun individual yang terdaftar untuk mengakses layanan kerja sama media SIP MEDIA.</p>
                <ol class="auth-steps">
                    <li><span>1</span><div><strong>Login kredensial individual</strong><small>Gunakan email resmi dan kata sandi akun.</small></div></li>
                    <li><span>2</span><div><strong>Verifikasi Google Authenticator</strong><small>Masukkan kode 6 digit dari aplikasi authenticator Anda.</small></div></li>
                    <li><span>3</span><div><strong>Kunci sesi tunggal</strong><small>Opsional: keluarkan sesi lama dari perangkat lain.</small></div></li>
                </ol>
            </div>
            <p class="auth-aside-footer">⌑ Koneksi terenkripsi HTTPS &nbsp; · &nbsp; ◈ Pelindungan data pribadi &nbsp; · &nbsp; OTP 2FA wajib</p>
        </aside>

        <section class="auth-main">
            <div class="auth-card auth-card-login">
                <div class="auth-card-heading">
                    <div class="auth-card-title">
                        <span class="auth-mini-mark">S</span>
                        <div>
                            <h2>Masuk ke SIP MEDIA</h2>
                            <p>Akses layanan pendaftaran dan kerja sama media</p>
                        </div>
                    </div>
                    <a class="auth-back-link" href="{{ route('home') }}">← Ganti media</a>
                </div>

                <div class="auth-selected-media">
                    <span>◎</span>
                    @if ($portal)
                        <strong>{{ $portal['name'] }}</strong>
                    @else
                        <label class="sr-only" for="login-media">Pilih jenis media</label>
                        <select id="login-media" name="media" form="login-form">
                            <option value="">Pilih jenis media (opsional)</option>
                            @foreach (config('media_portals.portals') as $slug => $mediaPortal)
                                <option value="{{ $slug }}">{{ $mediaPortal['name'] }}</option>
                            @endforeach
                        </select>
                    @endif
                    <span class="auth-session-badge"></span>
                </div>

                <form id="login-form" class="auth-form" data-login-form>
                    @csrf
                    @if ($mediaSlug)
                        <input type="hidden" name="media" value="{{ $mediaSlug }}">
                    @endif
                    <div class="auth-field">
                        <label for="login-email">Alamat email aktif <span>*</span></label>
                        <input id="login-email" name="email" type="email" autocomplete="username" placeholder="nama@perusahaan.co.id" required>
                    </div>
                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="login-password">Kata sandi <span>*</span></label>
                            <a href="{{ route('password.placeholder') }}">Lupa kata sandi?</a>
                        </div>
                        <div class="auth-password-wrap">
                            <input id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                            <button class="auth-password-toggle" type="button" aria-label="Tampilkan kata sandi" data-password-toggle="login-password">◉</button>
                        </div>
                    </div>

                    <section class="auth-otp-step" data-login-otp hidden>
                        <div class="auth-otp-heading">
                            <span class="auth-shield">◆</span>
                            <div><strong>Verifikasi Google Authenticator</strong><small>Buka aplikasi authenticator dan masukkan kode 6 digit yang sedang aktif.</small></div>
                        </div>
                        <label for="login-code">Kode OTP <span>*</span></label>
                        <input id="login-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000">
                        <a class="auth-recovery-link" href="{{ route('2fa.recovery.placeholder') }}">Tidak bisa mengakses authenticator?</a>
                    </section>

                    <label class="auth-checkbox">
                        <input type="checkbox" name="single_session" value="1" checked>
                        <span>Kunci sesi tunggal (keluarkan perangkat lain otomatis)</span>
                    </label>
                    <button class="auth-submit" type="submit" data-submit-label="Masuk →">Masuk <span>→</span></button>
                    <p class="auth-alert" data-form-message role="status" aria-live="polite" hidden></p>
                    <ul class="auth-errors" data-form-errors aria-live="polite" hidden></ul>
                    <p class="auth-warning">Akun bersama tidak diperbolehkan. Setiap akun hanya dapat digunakan pada satu perangkat aktif.</p>
                    @if ($portal)
                        <p class="auth-switch">Belum memiliki akun untuk {{ $portal['name'] }}? <a href="{{ route('register.page', ['media' => $mediaSlug]) }}">Daftar sekarang</a></p>
                    @else
                        <p class="auth-switch">Belum memiliki akun? Pilih jenis media di <a href="{{ route('home') }}">halaman utama</a> untuk mendaftar.</p>
                    @endif
                </form>
            </div>
        </section>
    </main>
@endsection
