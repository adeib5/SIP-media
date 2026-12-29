@extends('layouts.public')

@section('title', 'Daftar — '.$portal['name'])

@section('content')
    <main class="auth-shell auth-register">
        <aside class="auth-aside">
            <a class="auth-brand" href="{{ route('home') }}">
                <span class="auth-brand-mark">SIP</span>
                <span><strong>SIP MEDIA</strong><small>Diskominfo Kota Bandar Lampung</small></span>
            </a>
            <div class="auth-aside-content">
                <span class="auth-kicker">Pendaftaran TA 2026 · {{ $portal['name'] }}</span>
                <h1>Daftarkan Akun<br>{{ $portal['name'] }} Anda</h1>
                <p>Kategori media mengikuti pilihan portal agar persyaratan dan layanan yang Anda akses sesuai.</p>
                <ol class="auth-steps">
                    <li><span>1</span><div><strong>Identitas badan usaha & PIC</strong><small>Satu perusahaan hanya menggunakan satu akun resmi.</small></div></li>
                    <li><span>2</span><div><strong>{{ config('auth.registration_email_otp_required') ? 'Verifikasi alamat email' : 'Pendaftaran uji coba lokal' }}</strong><small>{{ config('auth.registration_email_otp_required') ? 'Kode OTP dikirim ke email aktif dan berlaku 10 menit.' : 'Verifikasi OTP email dilewati sementara di environment lokal.' }}</small></div></li>
                    <li><span>3</span><div><strong>Aktivasi Google Authenticator</strong><small>Setelah mendaftar, pindai QR untuk mengamankan akun.</small></div></li>
                    <li><span>4</span><div><strong>Lengkapi persyaratan media</strong><small>Dokumen umum dan khusus menyesuaikan kategori pilihan.</small></div></li>
                </ol>
            </div>
            <p class="auth-aside-footer">⌑ HTTPS &nbsp; · &nbsp; ◈ Pelindungan data pribadi &nbsp; · &nbsp; {{ $portal['name'] }}</p>
        </aside>

        <section class="auth-main auth-main-register">
            <div class="auth-card auth-card-register">
                <div class="auth-card-heading">
                    <div class="auth-card-title">
                        <span class="auth-mini-mark">S</span>
                        <div>
                            <h2>Buat Akun Media Partner</h2>
                            <p>Isi sesuai akta badan usaha dan identitas penanggung jawab</p>
                        </div>
                    </div>
                    <span class="auth-role-badge">Role: Pendaftar · 1 Akun</span>
                </div>

                <form id="register-form" class="auth-form auth-form-register" data-register-form>
                    @csrf
                    <input type="hidden" name="media" value="{{ $mediaSlug }}">
                    <input type="hidden" name="name" value="">
                    <div class="auth-form-grid">
                        <div class="auth-field">
                            <label for="register-company">Nama perusahaan / badan hukum <span>*</span></label>
                            <input id="register-company" name="nama_perusahaan" type="text" autocomplete="organization" placeholder="PT Lampung Media" required>
                        </div>
                        <div class="auth-field">
                            <label for="register-media-name">Nama media <span>*</span></label>
                            <input id="register-media-name" name="nama_media" type="text" placeholder="Nama media Anda" required>
                        </div>
                        <div class="auth-field">
                            <label for="register-director">Nama direktur / pimpinan <span>*</span></label>
                            <input id="register-director" name="nama_direktur" type="text" placeholder="Nama sesuai akta" required>
                        </div>
                        <div class="auth-field">
                            <label for="register-pic">Nama lengkap PIC / penanggung jawab <span>*</span></label>
                            <input id="register-pic" name="nama_pic" type="text" placeholder="Nama lengkap PIC" required>
                        </div>
                        <div class="auth-field">
                            <label for="register-category">Kategori media (terkunci dari portal) <span>*</span></label>
                            <div class="auth-locked-field"><span>◎</span><strong>{{ $portal['name'] }}</strong><a href="{{ route('home') }}">Ganti</a></div>
                        </div>
                        <div class="auth-field">
                            <label for="register-address">Alamat perusahaan <span>*</span></label>
                            <textarea id="register-address" name="alamat" rows="2" autocomplete="street-address" placeholder="Alamat lengkap perusahaan" required></textarea>
                        </div>
                        <div class="auth-field auth-field-wide">
                            <label for="register-email">Alamat email aktif <span>*</span></label>
                            <div class="auth-input-action">
                                <input id="register-email" name="email" type="email" autocomplete="email" placeholder="nama@perusahaan.co.id" required>
                                @if (config('auth.registration_email_otp_required'))
                                    <button class="auth-inline-button" type="button" data-send-email-otp data-url="{{ route('register.email-otp') }}">Kirim OTP email</button>
                                @endif
                            </div>
                            <small class="auth-field-note">{{ config('auth.registration_email_otp_required') ? 'Pastikan dapat menerima email. Kode berlaku selama 10 menit.' : 'Verifikasi email dilewati sementara untuk pengujian lokal.' }}</small>
                        </div>
                        @if (config('auth.registration_email_otp_required'))
                            <div class="auth-field">
                                <label for="register-email-otp">Kode OTP email <span>*</span></label>
                                <input id="register-email-otp" name="email_otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="6 digit kode dari email" required>
                            </div>
                        @endif
                        <div class="auth-field">
                            <label for="register-phone">Nomor HP / WhatsApp PIC <span>*</span></label>
                            <div class="auth-input-action">
                                <input id="register-phone" name="kontak_pic" type="tel" autocomplete="tel" placeholder="+62 812-0000-0000" required>
                            </div>
                            <small class="auth-field-note">{{ config('auth.registration_email_otp_required') ? 'Nomor ini hanya untuk kontak PIC; verifikasi akun menggunakan OTP email.' : 'Nomor ini hanya untuk kontak PIC.' }}</small>
                        </div>
                        <div class="auth-field">
                            <label for="register-password">Kata sandi <span>*</span></label>
                            <div class="auth-password-wrap">
                                <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter" required>
                                <button class="auth-password-toggle" type="button" aria-label="Tampilkan kata sandi" data-password-toggle="register-password">◉</button>
                            </div>
                        </div>
                        <div class="auth-field">
                            <label for="register-password-confirmation">Konfirmasi kata sandi <span>*</span></label>
                            <div class="auth-password-wrap">
                                <input id="register-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" placeholder="Ulangi kata sandi" required>
                                <button class="auth-password-toggle" type="button" aria-label="Tampilkan kata sandi" data-password-toggle="register-password-confirmation">◉</button>
                            </div>
                        </div>
                    </div>

                    <label class="auth-checkbox auth-consent">
                        <input type="checkbox" name="consent" required>
                        <span>Saya menyatakan data benar dan hanya mengelola satu akun individual. Saya menyetujui kebijakan pelindungan data dan kewajiban aktivasi Google Authenticator.</span>
                    </label>
                    <p class="auth-alert" data-form-message role="status" aria-live="polite" hidden></p>
                    <ul class="auth-errors" data-form-errors aria-live="polite" hidden></ul>
                    <button class="auth-submit" type="submit" data-submit-label="Daftar">Buat akun & lanjutkan aktivasi 2FA <span>→</span></button>
                    <p class="auth-switch">Sudah memiliki akun? <a href="{{ route('login', ['media' => $mediaSlug]) }}">Masuk di sini</a></p>
                </form>
            </div>
        </section>
    </main>
@endsection
