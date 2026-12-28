@extends('layouts.public')

@section('title', 'Pilih Jenis Media')

@section('content')
    <div class="landing-shell">
        <header class="site-header">
            <a class="brand" href="{{ route('home') }}" aria-label="SIP MEDIA, halaman utama">
                <span class="brand-mark" aria-hidden="true">SM</span>
                <span class="brand-copy">
                    <strong>SIP MEDIA <span>— Diskominfo Kota Bandar Lampung</span></strong>
                    <small>Sistem Informasi Pendaftaran, Verifikasi &amp; Monitoring Kerja Sama Media Massa</small>
                </span>
            </a>

            <div class="header-status" aria-label="Status layanan">
                <span class="status-pill"><span class="status-dot"></span>Pendaftaran TA 2026 · Dibuka</span>
                <span class="status-pill"><span class="status-shield" aria-hidden="true">✓</span>Wajib 2FA Google Auth</span>
            </div>
        </header>

        <main class="landing-main">
            <section class="intro" aria-labelledby="page-title">
                <h1 id="page-title">Pilih Jenis Media Anda Sebelum Login</h1>
                <p>Setiap jenis media memiliki halaman portal, persyaratan khusus, alur MOU, dan dashboard terpisah sesuai ketentuan Diskominfo TA 2026.</p>
            </section>

            <section class="orbit-stage" aria-label="Pilihan jenis media">
                <svg class="world-map" viewBox="0 0 1000 500" role="presentation" aria-hidden="true">
                    <defs>
                        <pattern id="map-dots" width="12" height="12" patternUnits="userSpaceOnUse">
                            <circle cx="2" cy="2" r="2" fill="currentColor" />
                        </pattern>
                        <clipPath id="map-land">
                            <path d="M92 106 124 78 173 68 206 81 246 78 285 103 322 116 341 142 325 169 294 181 277 213 251 227 234 258 211 251 197 219 170 207 157 183 131 175 119 149 96 138Z" />
                            <path d="m287 253 31 12 23 30-7 32-19 25-8 38-18 37-19-20-4-34-19-27 4-33-13-29 17-22Z" />
                            <path d="m415 117 28-23 42-9 26 12 33-10 42 13 27-9 44 14 35-5 41 18 42-4 44 23 39 15 20 24-20 19-33-6-29 21-40-8-30 21-25-3-26 20-30-10-19 11-27-15-24 5-18-15-29 7-16-25-27-10-14-23-29-8-16-26-37-4-19-17Z" />
                            <path d="m483 204 35-6 28 23 15 36-8 36-18 28-13 39-21 25-17-24-4-42-17-34 7-34-13-27Z" />
                            <path d="m803 334 37-10 37 10 18 21-21 18-42-2-29-15Z" />
                            <path d="m356 190 16-8 11 11-8 16-17-4Z" />
                        </clipPath>
                    </defs>
                    <rect width="1000" height="500" fill="url(#map-dots)" clip-path="url(#map-land)" />
                </svg>

                <div class="orbit orbit-one" aria-hidden="true"></div>
                <div class="orbit orbit-two" aria-hidden="true"></div>
                <div class="orbit orbit-three" aria-hidden="true"></div>

                <a class="media-choice choice-online" href="{{ route('media.portal', ['media' => 'online-siber']) }}">
                    <span class="choice-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M3.8 12h16.4M12 3.5c2.2 2.4 3.2 5.2 3.2 8.5s-1 6.1-3.2 8.5c-2.2-2.4-3.2-5.2-3.2-8.5s1-6.1 3.2-8.5Z"/></svg>
                    </span>
                    <strong>Media Online / Siber</strong>
                    <small>KBLI 63122<br>8 Berita / Bulan</small>
                    <span class="choice-cta">Pilih &amp; Masuk <span aria-hidden="true">→</span></span>
                </a>

                <a class="media-choice choice-print" href="{{ route('media.portal', ['media' => 'media-cetak']) }}">
                    <span class="choice-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M7 3.5h8l3 3v14H7z"/><path d="M15 3.5v4h3M10 11h5M10 14h5M10 17h3"/></svg>
                    </span>
                    <strong>Media Cetak</strong>
                    <small>NIB Penerbitan<br>Koran ≥20x · Tabloid ≥2x/Bln</small>
                    <span class="choice-cta">Pilih &amp; Masuk <span aria-hidden="true">→</span></span>
                </a>

                <a class="media-choice choice-tv" href="{{ route('media.portal', ['media' => 'televisi']) }}">
                    <span class="choice-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="2"/><path d="m9 3 3 3 3-3M9 21h6M12 18v3"/></svg>
                    </span>
                    <strong>Televisi / Elektronik</strong>
                    <small>IPP Tetap · TV<br>4 Tayangan Berita / Bulan</small>
                    <span class="choice-cta">Pilih &amp; Masuk <span aria-hidden="true">→</span></span>
                </a>

                <a class="media-choice choice-streaming" href="{{ route('media.portal', ['media' => 'streaming']) }}">
                    <span class="choice-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M4.5 9a11 11 0 0 1 15 0M7.5 12a6.7 6.7 0 0 1 9 0M10.5 15a2.5 2.5 0 0 1 3 0"/><circle cx="12" cy="18.5" r=".8" fill="currentColor" stroke="none"/></svg>
                    </span>
                    <strong>Media Streaming</strong>
                    <small>NIB &amp; KBLI Digital<br>4 Siaran / Konten Live / Bulan</small>
                    <span class="choice-cta">Pilih &amp; Masuk <span aria-hidden="true">→</span></span>
                </a>

                <a class="media-choice choice-production" href="{{ route('media.portal', ['media' => 'produksi-khusus']) }}">
                    <span class="choice-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="4" y="7" width="16" height="13" rx="2"/><circle cx="12" cy="13.5" r="3.2"/><path d="m8 7 1.2-2h5.6L16 7"/></svg>
                    </span>
                    <strong>Liputan / Produksi Khusus</strong>
                    <small>KBLI Jasa Produksi<br>Sesuai Penugasan / KBLI</small>
                    <span class="choice-cta">Pilih &amp; Masuk <span aria-hidden="true">→</span></span>
                </a>

                <div class="center-mark" aria-label="SIP MEDIA, Diskominfo Kota Bandar Lampung">
                    <span class="center-emblem" aria-hidden="true">SM</span>
                    <strong>SIP MEDIA</strong>
                    <small>Diskominfo Kota Bandar Lampung</small>
                </div>
            </section>

            <nav class="quick-links" aria-label="Informasi dan layanan lainnya">
                <a class="quick-link quick-link-light" href="{{ route('guide.show') }}">
                    <span class="quick-icon" aria-hidden="true">▤</span>Panduan SOP &amp; Alur 4 Fase
                </a>
                <a class="quick-link quick-link-light" href="{{ route('documents.show') }}">
                    <span class="quick-icon" aria-hidden="true">♧</span>Unduh Format Surat &amp; MOU
                </a>
            </nav>
        </main>

        <footer class="site-footer">
            <ol class="process-steps" aria-label="Tahapan kerja sama">
                <li><span>1</span>Pilih Jenis Media <b aria-hidden="true">›</b></li>
                <li><span>2</span>Login 1 Akun + Google Auth <b aria-hidden="true">›</b></li>
                <li><span>3</span>Unggah Syarat Umum &amp; Khusus <b aria-hidden="true">›</b></li>
                <li><span>4</span>Verifikasi, MOU 3 Pihak &amp; Dashboard</li>
            </ol>
            <p>© 2026 Diskominfo Kota Bandar Lampung · Jl. Dr. Susilo No. 2</p>
        </footer>
    </div>
@endsection
