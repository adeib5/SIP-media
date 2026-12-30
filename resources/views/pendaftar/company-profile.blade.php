@extends('layouts.pendaftar')

@section('title', 'Profil Perusahaan')
@section('active-nav', 'profile')
@section('page-title', 'Profil Perusahaan')
@section('page-subtitle', 'Identitas badan usaha dan media yang terhubung dengan akun Anda.')

@section('portal-content')
    @php
        $filledFields = collect([
            $profile?->nama_perusahaan,
            $profile?->nama_media,
            $profile?->alamat,
            $profile?->nama_direktur,
            $profile?->nama_pic,
            $profile?->kontak_pic,
            $profile?->nib,
            $profile?->kbli,
            $profile?->npwp,
            $profile?->website_url,
        ])->filter(fn ($value): bool => filled($value))->count();
        $completionPercent = $profile ? (int) round(($filledFields / 10) * 100) : 0;

        $kbliFilled = filled($profile?->kbli);
        $websiteHost = $profile?->website_url ? (parse_url($profile->website_url, PHP_URL_HOST) ?: $profile->website_url) : null;
        $subdomainHint = $websiteHost ? preg_replace('/^www\./', '', $websiteHost).'/pemkot-bdl' : 'Belum diisi';
    @endphp

    <div class="mp-layout">
        <section class="mp-card mp-main-card">
            <header class="mp-card-head">
                <div>
                    <h2>Identitas Badan Usaha — {{ $portal['name'] }}</h2>
                    <p>Sesuai Akta Pendirian, NIB, NPWP, dan ketentuan khusus {{ $portal['sidebar_name'] ?? $portal['name'] }}</p>
                </div>
                <span class="mp-badge-complete">Profil {{ $completionPercent }}% Lengkap</span>
            </header>

            @if ($profile)
                <form class="mp-form" data-company-profile-form data-url="{{ route('pendaftar.profile.update') }}">
                    @csrf

                    {{-- Row 1: 2 columns --}}
                    <div class="mp-row mp-row-2">
                        <label class="mp-field">
                            <span>Nama Perusahaan <em>*</em></span>
                            <input name="nama_perusahaan" value="{{ $profile->nama_perusahaan }}" placeholder="PT Lampung Siber Media" required>
                        </label>
                        <label class="mp-field">
                            <span>Nama Media <em>*</em></span>
                            <input name="nama_media" value="{{ $profile->nama_media }}" placeholder="LampungPos.id" required>
                        </label>
                    </div>

                    {{-- Row 2: Full width --}}
                    <div class="mp-row mp-row-1">
                        <label class="mp-field">
                            <span>Alamat Kantor / Domisili Resmi <em>*</em></span>
                            <input name="alamat" value="{{ $profile->alamat }}" placeholder="Jl. ZA. Pagar Alam No. 88, Labuhan Ratu, Kedaton, Bandar Lampung" required>
                        </label>
                    </div>

                    {{-- Row 3: 3 columns --}}
                    <div class="mp-row mp-row-3">
                        <label class="mp-field">
                            <span>Nama Direktur <em>*</em></span>
                            <input name="nama_direktur" value="{{ $profile->nama_direktur }}" placeholder="Hendra Wijaya, S.H." required>
                        </label>
                        <label class="mp-field">
                            <span>Nama PIC <em>*</em></span>
                            <input name="nama_pic" value="{{ $profile->nama_pic }}" placeholder="Rizky Pratama, S.I.Kom" required>
                        </label>
                        <label class="mp-field">
                            <span>Kontak PIC <em>*</em></span>
                            <input name="kontak_pic" value="{{ $profile->kontak_pic }}" placeholder="0812-7901-4420" required>
                        </label>
                    </div>

                    {{-- Row 4: 3 columns (KBLI highlighted green with inline Sesuai badge) --}}
                    <div class="mp-row mp-row-3">
                        <label class="mp-field">
                            <span>NIB <em>*</em></span>
                            <input name="nib" value="{{ $profile->nib }}" placeholder="0220105481923">
                        </label>
                        <label class="mp-field">
                            <span>Kode KBLI <em>*</em></span>
                            <div class="mp-input-verified {{ $kbliFilled ? 'is-verified' : '' }}">
                                <input name="kbli" value="{{ $profile->kbli }}" placeholder="63122">
                                @if ($kbliFilled)
                                    <span class="mp-inline-tag">Sesuai</span>
                                @endif
                            </div>
                        </label>
                        <label class="mp-field">
                            <span>NPWP <em>*</em></span>
                            <input name="npwp" value="{{ $profile->npwp }}" placeholder="84.912.304.1-322.000">
                        </label>
                    </div>

                    {{-- Row 5: 2 columns --}}
                    <div class="mp-row mp-row-2">
                        <label class="mp-field">
                            <span>Website / Kanal Resmi <em>*</em></span>
                            <input name="website_url" type="url" value="{{ $profile->website_url }}" placeholder="https://lampungpos.id">
                        </label>
                        <label class="mp-field">
                            <span>Rekening Giro / Bank a.n. Badan Usaha</span>
                            <input name="rekening_giro" value="" placeholder="Bank Lampung · 380.00.04.19822-1 (Giro)">
                        </label>
                    </div>

                    <div class="mp-feedback-wrap">
                        <p class="member-form-feedback" data-form-message role="status" hidden></p>
                        <ul class="member-form-errors" data-form-errors hidden></ul>
                    </div>

                    <footer class="mp-form-footer">
                        <p class="mp-footer-note">Perubahan identitas setelah dikirim wajib melalui konfirmasi verifikator.</p>
                        <div class="mp-footer-actions">
                            <a class="mp-btn-cancel" href="{{ route('pendaftar.dashboard') }}">Batal</a>
                            <button class="mp-btn-save" type="submit">Simpan Profil Perusahaan</button>
                        </div>
                    </footer>
                </form>
            @else
                <div class="member-empty-state">
                    <strong>Profil badan usaha belum tersedia</strong>
                    <p>Lengkapi data perusahaan melalui pendaftaran atau hubungi administrator.</p>
                </div>
            @endif
        </section>

        <aside class="mp-side">
            @if ($portalSlug === 'online-siber')
                <section class="mp-card mp-side-card">
                    <h3>Wartawan Khusus Pemkot &amp; Subdomain</h3>
                    <span class="mp-cat-pill">{{ $portal['sidebar_name'] ?? $portal['name'] }}</span>
                    <dl class="mp-kv-list">
                        <div>
                            <dt>URL Website Resmi</dt>
                            <dd>{{ $profile?->website_url ?: 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt>Spot / Subdomain Pemkot</dt>
                            <dd>{{ $subdomainHint }}</dd>
                        </div>
                        <div>
                            <dt>Rata-rata Berita / Bulan</dt>
                            <dd>12 berita (syarat min. 8)</dd>
                        </div>
                        <div>
                            <dt>Jumlah Pembaca Aktif</dt>
                            <dd>1.840 / bln (syarat min. 500)</dd>
                        </div>
                        <div>
                            <dt>Jumlah Wartawan UKW</dt>
                            <dd>1 wartawan ditempatkan di Pemkot</dd>
                        </div>
                        <div>
                            <dt>Wilayah Distribusi</dt>
                            <dd>Kota Bandar Lampung &amp; Lampung</dd>
                        </div>
                    </dl>
                </section>
            @elseif ($portalSlug === 'streaming')
                <section class="mp-card mp-side-card">
                    <h3>Ringkasan Kanal &amp; Performa Live</h3>
                    <span class="mp-cat-pill">{{ $portal['sidebar_name'] ?? $portal['name'] }}</span>
                    <dl class="mp-kv-list">
                        <div><dt>Nama Kanal Resmi</dt><dd>{{ $profile?->nama_media ?: 'Belum diisi' }}</dd></div>
                        <div><dt>Platform Utama</dt><dd>{{ $profile?->website_url ?: 'Belum diisi' }}</dd></div>
                        <div><dt>Subscriber / Pengikut</dt><dd>Belum diisi</dd></div>
                        <div><dt>Rata-rata Penonton</dt><dd>Belum diisi</dd></div>
                        <div><dt>Frekuensi Siaran</dt><dd>{{ $portal['qualification'][2]['value'] }}</dd></div>
                        <div><dt>Kualitas Produksi</dt><dd>Belum diisi</dd></div>
                    </dl>
                </section>
            @else
                <section class="mp-card mp-side-card">
                    <h3>Kualifikasi {{ $portal['sidebar_name'] ?? $portal['name'] }}</h3>
                    <span class="mp-cat-pill">{{ $portal['sidebar_name'] ?? $portal['name'] }}</span>
                    <dl class="mp-kv-list">
                        <div><dt>URL Website / Kanal</dt><dd>{{ $profile?->website_url ?: 'Belum diisi' }}</dd></div>
                        <div><dt>{{ $portal['qualification'][1]['label'] }}</dt><dd>{{ $portal['qualification'][1]['value'] }}</dd></div>
                        <div><dt>{{ $portal['qualification'][2]['label'] }}</dt><dd>{{ $portal['qualification'][2]['value'] }}</dd></div>
                        <div><dt>Verifikasi / Kepatuhan</dt><dd>{{ $portal['qualification'][3]['value'] }}</dd></div>
                        <div><dt>Email Login</dt><dd>{{ $user->email }}</dd></div>
                        <div><dt>Wilayah Distribusi</dt><dd>Kota Bandar Lampung &amp; Lampung</dd></div>
                    </dl>
                </section>
            @endif

            <section class="mp-card mp-privacy-card">
                <h3>Perlindungan Data (UU PDP)</h3>
                <p>Data identitas pengurus (KTP), NPWP, rekening bank, dan kunci 2FA hanya dapat diakses oleh pemilik akun, verifikator bertugas, dan pimpinan sesuai kewenangan.</p>
            </section>
        </aside>
    </div>
@endsection
