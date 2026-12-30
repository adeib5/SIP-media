@php
    $isAdmin = ($profileContext ?? 'pendaftar') === 'admin';
    $profileInitials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: ($isAdmin ? 'AD' : 'PD');
    $accountCode = 'USR-'.($user->created_at?->format('Y') ?? now()->year).'-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
    $ipAddress = $currentSession->ip_address ?? request()->ip();
    $userAgent = $currentSession->user_agent ?? request()->userAgent() ?? 'Browser Desktop';
    $shortAgent = match (true) {
        str_contains($userAgent, 'Edg') => 'Microsoft Edge · Windows Desktop',
        str_contains($userAgent, 'Chrome') => 'Chrome · Windows Desktop',
        str_contains($userAgent, 'Firefox') => 'Firefox · Desktop',
        str_contains($userAgent, 'Safari') => 'Safari · Desktop',
        default => 'Browser Desktop',
    };
    $roleBadgeText = $isAdmin ? 'Role: Admin' : 'Role: Pendaftar';
    $subtitleText = $isAdmin
        ? 'Diskominfo Kota Bandar Lampung · Admin / Verifikator'
        : (($profile?->nama_perusahaan ?? 'Perusahaan Media').($profile?->nama_media ? ' ('.$profile->nama_media.')' : '').' · '.$portal['name']);
    $jobTitleDefault = $isAdmin ? 'Admin / Verifikator · Humas' : 'Pemimpin Redaksi / PIC Kerja Sama';
    $phoneDefault = $isAdmin ? '—' : ($profile?->kontak_pic ?: 'Belum diisi');
    $lockedFieldLabel = $isAdmin ? 'Role / Hak Akses Terikat' : 'Kategori Media Terikat';
    $lockedFieldValue = $isAdmin ? 'Admin / Verifikator (RBAC)' : ($portal['name'].($profile?->kbli ? ' (KBLI '.$profile->kbli.')' : ''));
@endphp

<aside class="pa-policy-banner">
    <span class="pa-policy-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 19 6v5c0 4.5-2.9 7.8-7 10-4.1-2.2-7-5.5-7-10V6z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </span>
    <p>
        <strong>Kebijakan Keamanan SIP MEDIA — Satu Orang, Satu Akun Individual:</strong>
        Akun ini hanya dapat digunakan oleh {{ $isAdmin ? 'petugas' : 'PIC' }} resmi yang terdaftar, wajib dilindungi
        <strong>Google Authenticator (2FA)</strong>, dan dibatasi <strong>1 sesi aktif</strong> pada satu waktu (<em>anti shared account</em>).
    </p>
</aside>

<div class="pa-grid">
    {{-- Left Main Card --}}
    <section class="pa-card">
        <header class="pa-identity-head">
            <div class="pa-identity-left">
                <span class="pa-avatar" id="pa-avatar-preview">{{ $profileInitials }}</span>
                <div>
                    <div class="pa-name-row">
                        <h2>{{ $user->name }}</h2>
                        <span class="pa-pill pa-pill-green">✓ Terverifikasi</span>
                        <span class="pa-pill pa-pill-blue">{{ $roleBadgeText }}</span>
                    </div>
                    <p class="pa-sub">{{ $subtitleText }}</p>
                    <small class="pa-meta">ID Akun: <span>{{ $accountCode }}</span> · Terdaftar {{ $user->created_at?->format('d M Y') ?? '-' }}</small>
                </div>
            </div>
            <label class="pa-btn-outline" for="pa-photo-input" style="cursor:pointer;">Ganti Foto {{ $isAdmin ? 'Profil' : 'PIC' }}</label>
            <input id="pa-photo-input" type="file" accept="image/*" hidden>
        </header>

        <form class="pa-form" method="POST" action="{{ $updateRoute }}">
            @csrf
            @method('PUT')

            <h3 class="pa-section-title">Informasi Akun Individual ({{ $isAdmin ? 'Admin' : 'PIC' }})</h3>

            <div class="pa-row-2">
                <label class="pa-field">
                    <span>Nama Lengkap {{ $isAdmin ? 'Petugas' : 'PIC / Penanggung Jawab' }} <em>*</em></span>
                    <input name="name" type="text" value="{{ old('name', $user->name) }}" required>
                </label>

                <label class="pa-field">
                    <span>Jabatan di {{ $isAdmin ? 'Instansi' : 'Perusahaan' }} <em>*</em></span>
                    <input type="text" value="{{ $jobTitleDefault }}" readonly>
                </label>

                <label class="pa-field">
                    <span>Alamat Email Login Aktif <em>*</em></span>
                    <div class="pa-input-wrap">
                        <span class="pa-input-icon" aria-hidden="true">✉</span>
                        <input name="email" type="email" value="{{ old('email', $user->email) }}" required>
                        <span class="pa-inline-pill is-green">✓ Terverifikasi</span>
                    </div>
                </label>

                <label class="pa-field">
                    <span>Nomor HP / WhatsApp Aktif <em>*</em></span>
                    <div class="pa-input-wrap">
                        <span class="pa-input-icon" aria-hidden="true">▯</span>
                        <input type="text" value="{{ $phoneDefault }}" readonly>
                        <span class="pa-inline-pill is-green">✓ OTP Aktif</span>
                    </div>
                </label>

                <label class="pa-field" style="grid-column: 1 / -1;">
                    <span>{{ $lockedFieldLabel }}</span>
                    <div class="pa-input-wrap">
                        <span class="pa-input-icon" aria-hidden="true">◎</span>
                        <input type="text" value="{{ $lockedFieldValue }}" readonly>
                        <span class="pa-inline-pill is-gray">Terkunci</span>
                    </div>
                </label>
            </div>

            <div class="pa-divider"></div>

            <h3 class="pa-section-title">Ubah Kata Sandi Akun</h3>
            <div class="pa-row-3">
                <label class="pa-field">
                    <span>Kata Sandi Saat Ini</span>
                    <div class="pa-input-wrap">
                        <span class="pa-input-icon" aria-hidden="true">🔒</span>
                        <input id="pa-pw-current" name="current_password" type="password" autocomplete="current-password" placeholder="••••••••••">
                        <button class="pa-eye-btn" type="button" data-pa-eye="pa-pw-current" aria-label="Tampilkan sandi">◉</button>
                    </div>
                </label>

                <label class="pa-field">
                    <span>Kata Sandi Baru</span>
                    <div class="pa-input-wrap">
                        <span class="pa-input-icon" aria-hidden="true">🔒</span>
                        <input id="pa-pw-new" name="password" type="password" autocomplete="new-password" placeholder="Min. 8 karakter">
                        <button class="pa-eye-btn" type="button" data-pa-eye="pa-pw-new" aria-label="Tampilkan sandi">◉</button>
                    </div>
                </label>

                <label class="pa-field">
                    <span>Konfirmasi Sandi Baru</span>
                    <div class="pa-input-wrap">
                        <span class="pa-input-icon" aria-hidden="true">🔒</span>
                        <input id="pa-pw-confirm" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Ulangi sandi">
                        <button class="pa-eye-btn" type="button" data-pa-eye="pa-pw-confirm" aria-label="Tampilkan sandi">◉</button>
                    </div>
                </label>
            </div>

            <footer class="pa-footer">
                <p>Perubahan email atau reset Google Authenticator wajib verifikasi OTP &amp; tercatat di Audit Log.</p>
                <div class="pa-footer-actions">
                    <a class="pa-btn-outline" href="{{ $cancelRoute }}">Batal</a>
                    <button class="pa-btn-primary" type="submit">Simpan Perubahan Akun</button>
                </div>
            </footer>
        </form>
    </section>

    {{-- Right Side Stack --}}
    <aside class="pa-side">
        {{-- Card 1: Google Authenticator (2FA TOTP) --}}
        <section class="pa-card">
            <header class="pa-side-head">
                <div>
                    <h3>Google Authenticator (2FA TOTP)</h3>
                    <small>Terikat pada 1 perangkat aktif {{ $isAdmin ? 'petugas' : 'PIC' }}</small>
                </div>
                <span class="pa-pill {{ $user->google2fa_enabled ? 'pa-pill-green' : 'pa-pill-amber' }}">
                    {{ $user->google2fa_enabled ? '2FA Aktif' : 'Belum Aktif' }}
                </span>
            </header>

            <div class="pa-2fa-box">
                <div class="pa-qr-mini" aria-hidden="true">
                    <svg viewBox="0 0 36 36" fill="none">
                        <rect width="36" height="36" rx="4" fill="#ffffff"/>
                        <rect x="3" y="3" width="10" height="10" stroke="#0b3a53" stroke-width="2.2"/>
                        <rect x="6" y="6" width="4" height="4" fill="#0b3a53"/>
                        <rect x="23" y="3" width="10" height="10" stroke="#0b3a53" stroke-width="2.2"/>
                        <rect x="26" y="6" width="4" height="4" fill="#0b3a53"/>
                        <rect x="3" y="23" width="10" height="10" stroke="#0b3a53" stroke-width="2.2"/>
                        <rect x="6" y="26" width="4" height="4" fill="#0b3a53"/>
                        <rect x="16" y="5" width="3" height="3" fill="#0b3a53"/>
                        <rect x="16" y="11" width="3" height="5" fill="#0b3a53"/>
                        <rect x="5" y="16" width="5" height="3" fill="#0b3a53"/>
                        <rect x="14" y="18" width="4" height="4" fill="#0b3a53"/>
                        <rect x="22" y="16" width="4" height="4" fill="#0b3a53"/>
                        <rect x="29" y="18" width="4" height="4" fill="#0b3a53"/>
                        <rect x="18" y="25" width="4" height="4" fill="#0b3a53"/>
                        <rect x="25" y="24" width="3" height="6" fill="#0b3a53"/>
                        <rect x="30" y="28" width="3" height="5" fill="#0b3a53"/>
                    </svg>
                </div>
                <div class="pa-2fa-info">
                    <strong>Perangkat Terhubung: Google Authenticator</strong>
                    <small>
                        Diaktifkan: {{ $user->created_at?->format('d M Y') ?? '-' }} · Terlindungi TOTP 6 digit.
                    </small>
                    <span class="pa-totp-key">TOTP Key: {{ $totpHint ?? 'SIPM-2FA-TOTP' }}</span>
                </div>
            </div>

            <div class="pa-2fa-actions">
                <button class="pa-btn-outline" type="button" onclick="alert('Kode cadangan pemulihan dikelola melalui verifikasi administrator SIP MEDIA.')">Kode Cadangan (8)</button>
                @if ($user->google2fa_enabled)
                    <button class="pa-btn-primary" type="button" data-pa-open-reset>Ajukan Reset QR</button>
                @else
                    <a class="pa-btn-primary" href="{{ route('2fa.setup') }}">Aktifkan 2FA</a>
                @endif
            </div>
        </section>

        {{-- Card 2: Sesi Login Aktif (TANPA tombol Keluar & Putus Sesi Perangkat Ini) --}}
        <section class="pa-card">
            <header class="pa-side-head">
                <h3>Sesi Login Aktif (Maks. 1 Sesi)</h3>
                <span class="pa-pill pa-pill-blue">{{ $activeSessionCount }} / 1 Aktif</span>
            </header>

            <div class="pa-session-box">
                <div>
                    <strong>{{ $shortAgent }}</strong>
                    <small>IP {{ $ipAddress }} · Aktif Sekarang</small>
                </div>
                <span class="pa-pill pa-pill-green">Sesi Utama</span>
            </div>
        </section>

        {{-- Card 3: Riwayat Keamanan Akun (Read-Only) --}}
        <section class="pa-card">
            <header class="pa-side-head">
                <h3>Riwayat Keamanan Akun (Read-Only)</h3>
                <span class="pa-pill pa-pill-gray">Audit Log</span>
            </header>

            <div class="pa-log-list">
                @forelse ($securityLogs as $log)
                    @php
                        $isBlocked = str_contains($log->description, 'fail') || str_contains($log->description, 'block') || str_contains($log->description, 'tolak');
                        $isAuth = str_contains($log->description, '2fa') || str_contains($log->description, 'login');
                    @endphp
                    <div class="pa-log-item">
                        <div>
                            <strong>{{ str($log->description)->replace('.', ' · ')->replace('_', ' ')->headline() }}</strong>
                            <small>{{ $log->created_at?->format('d M Y · H:i') }} WIB · IP {{ $ipAddress }}</small>
                        </div>
                        <span class="pa-pill {{ $isBlocked ? 'pa-pill-pink' : ($isAuth ? 'pa-pill-green' : 'pa-pill-blue') }}">
                            {{ $isBlocked ? '× Diblokir' : ($isAuth ? '✓ Sah' : 'Tercatat') }}
                        </span>
                    </div>
                @empty
                    <p style="margin:0;color:#6b8597;font-size:12.5px;text-align:center;padding:12px 0;">Belum ada riwayat keamanan tercatat.</p>
                @endforelse
            </div>
        </section>
    </aside>
</div>

{{-- Modal Reset 2FA --}}
<div id="pa-reset-modal" class="admin-modal-backdrop" hidden>
    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="pa-reset-modal-title">
        <div class="admin-modal-head">
            <h3 id="pa-reset-modal-title">Konfirmasi Reset QR / 2FA</h3>
            <button class="admin-modal-close" type="button" data-pa-close-reset aria-label="Tutup">&times;</button>
        </div>
        <form class="admin-stack" style="gap:12px;" method="POST" action="{{ $reset2faRoute }}">
            @csrf
            <p style="margin:0;color:#557285;font-size:13.5px;">Masukkan kata sandi saat ini untuk mereset Google Authenticator dan memindai QR code baru.</p>
            <div class="admin-field">
                <label for="pa-confirm-pw">Kata Sandi Saat Ini <span>*</span></label>
                <input id="pa-confirm-pw" class="admin-input" type="password" name="current_password" required>
            </div>
            <button class="pa-btn-primary" style="width:100%;" type="submit">Reset &amp; Atur Ulang QR</button>
        </form>
    </div>
</div>

<script>
    document.querySelectorAll('[data-pa-eye]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.getAttribute('data-pa-eye'));
            if (input) input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    const paPhotoInput = document.getElementById('pa-photo-input');
    const paAvatar = document.getElementById('pa-avatar-preview');
    if (paPhotoInput && paAvatar) {
        paPhotoInput.addEventListener('change', () => {
            if (paPhotoInput.files && paPhotoInput.files[0]) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    paAvatar.style.backgroundImage = `url(${e.target.result})`;
                    paAvatar.style.backgroundSize = 'cover';
                    paAvatar.style.backgroundPosition = 'center';
                    paAvatar.textContent = '';
                };
                reader.readAsDataURL(paPhotoInput.files[0]);
            }
        });
    }

    const paResetModal = document.getElementById('pa-reset-modal');
    document.querySelectorAll('[data-pa-open-reset]').forEach((btn) => {
        btn.addEventListener('click', () => { paResetModal.hidden = false; });
    });
    if (paResetModal) {
        paResetModal.addEventListener('click', (event) => {
            if (event.target === paResetModal || event.target.closest('[data-pa-close-reset]')) {
                paResetModal.hidden = true;
            }
        });
    }
</script>
