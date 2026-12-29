@extends('layouts.pendaftar')

@section('title', 'Profil Perusahaan')
@section('active-nav', 'profile')
@section('page-title', 'Profil Perusahaan')
@section('page-subtitle', 'Identitas badan usaha dan media yang terhubung dengan akun Anda.')

@section('portal-content')
    <div class="member-two-column">
        <section class="member-card">
            @if ($profile)
                <form class="member-form-grid" data-company-profile-form data-url="{{ route('pendaftar.profile.update') }}">
                    @csrf
                    <label class="member-field"><span>Nama Perusahaan *</span><input name="nama_perusahaan" value="{{ $profile->nama_perusahaan }}" required></label>
                    <label class="member-field"><span>Nama Media *</span><input name="nama_media" value="{{ $profile->nama_media }}" required></label>
                    <label class="member-field member-field-wide"><span>Alamat Kantor / Domisili *</span><textarea name="alamat" rows="3" required>{{ $profile->alamat }}</textarea></label>
                    <label class="member-field"><span>Nama Direktur *</span><input name="nama_direktur" value="{{ $profile->nama_direktur }}" required></label>
                    <label class="member-field"><span>Nama PIC *</span><input name="nama_pic" value="{{ $profile->nama_pic }}" required></label>
                    <label class="member-field"><span>Kontak PIC *</span><input name="kontak_pic" value="{{ $profile->kontak_pic }}" required></label>
                    <label class="member-field"><span>NIB</span><input name="nib" value="{{ $profile->nib }}"></label>
                    <label class="member-field"><span>KBLI / izin bidang usaha</span><input name="kbli" value="{{ $profile->kbli }}"></label>
                    <label class="member-field"><span>NPWP</span><input name="npwp" value="{{ $profile->npwp }}"></label>
                    <label class="member-field member-field-wide"><span>Website / Kanal Resmi</span><input name="website_url" type="url" value="{{ $profile->website_url }}"></label>
                    <div class="member-form-footer member-field-wide">
                        <p class="member-form-feedback" data-form-message role="status" hidden></p>
                        <ul class="member-form-errors" data-form-errors hidden></ul>
                        <button class="member-button member-button-primary" type="submit">Simpan Profil Perusahaan</button>
                    </div>
                </form>
            @else
                <div class="member-empty-state"><strong>Profil badan usaha belum tersedia</strong><p>Lengkapi data perusahaan melalui pendaftaran atau hubungi administrator.</p></div>
            @endif
        </section>

        <aside class="member-profile-side-stack">
            @if ($portalSlug === 'streaming')
                <section class="member-card member-channel-summary">
                    <h2>Ringkasan Kanal &amp; Performa Live</h2>
                    <span class="member-channel-pill">{{ $portal['sidebar_name'] ?? $portal['name'] }}</span>
                    <dl class="member-detail-list">
                        <div><dt>Nama Kanal Resmi</dt><dd>{{ $profile?->nama_media ?: 'Belum diisi' }}</dd></div>
                        <div><dt>Platform Utama</dt><dd>{{ $profile?->website_url ?: 'Belum diisi' }}</dd></div>
                        <div><dt>Subscriber / Pengikut</dt><dd>Belum diisi</dd></div>
                        <div><dt>Rata-rata Penonton</dt><dd>Belum diisi</dd></div>
                        <div><dt>Frekuensi Siaran</dt><dd>{{ $portal['qualification'][2]['value'] }}</dd></div>
                        <div><dt>Kualitas Produksi</dt><dd>Belum diisi</dd></div>
                    </dl>
                </section>
            @else
                <section class="member-card">
                    <span class="member-section-kicker">{{ mb_strtoupper($portal['name']) }}</span>
                    <h2>Data kategori terikat</h2>
                    <p>Kategori mengikuti portal saat akun didaftarkan.</p>
                    <dl class="member-detail-list">
                        <div><dt>Kategori</dt><dd>{{ $portal['name'] }}</dd></div>
                        <div><dt>{{ $portal['qualification'][1]['label'] }}</dt><dd>{{ $portal['qualification'][1]['value'] }}</dd></div>
                        <div><dt>{{ $portal['qualification'][2]['label'] }}</dt><dd>{{ $portal['qualification'][2]['value'] }}</dd></div>
                        <div><dt>Email login</dt><dd>{{ $user->email }}</dd></div>
                    </dl>
                </section>
            @endif
            <section class="member-card member-profile-privacy">
                <p>Data identitas pengurus (KTP), NPWP, rekening bank, dan kunci 2FA hanya dapat diakses oleh pemilik akun, verifikator yang bertugas, dan pimpinan sesuai kewenangan.</p>
                <small>Perlindungan Data (UU PDP)</small>
            </section>
        </aside>
    </div>
@endsection
