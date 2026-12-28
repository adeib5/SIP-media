@extends('layouts.public')

@section('title', $portal['name'])

@section('content')
    <div class="portal-shell">
        <header class="portal-topbar">
            <div class="portal-brand-group">
                <a class="portal-back-button" href="{{ route('home') }}" aria-label="Kembali ke halaman utama">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m14.5 5.5-6 6 6 6M8.5 11.5h11" />
                    </svg>
                </a>
                <a class="brand portal-brand" href="{{ route('home') }}" aria-label="Kembali ke SIP MEDIA">
                    <span class="brand-mark" aria-hidden="true">SM</span>
                    <span class="brand-copy">
                        <strong>SIP MEDIA <span>· {{ $portal['name'] }}</span></strong>
                        <small>Portal Resmi Kerja Sama {{ $portal['name'] }} — Diskominfo Kota Bandar Lampung</small>
                    </span>
                </a>
            </div>

            <div class="portal-header-actions">
                <div class="portal-auth-links">
                    <a class="portal-button portal-button-quiet" href="{{ route('login.page', ['media' => $mediaSlug]) }}">Masuk</a>
                    <a class="portal-button portal-button-solid" href="{{ route('register.page', ['media' => $mediaSlug]) }}">Daftar Akun</a>
                </div>
                <a class="portal-button portal-button-quiet portal-mou-link" href="{{ route('documents.show') }}">Format Surat &amp; MOU</a>
            </div>
        </header>

        <section class="portal-hero">
            <div class="portal-hero-inner">
                <div class="portal-intro">
                    <span class="portal-badge"><span aria-hidden="true">✦</span>{{ $portal['badge'] }}</span>
                    <h1>{{ $portal['title'] }}<span>Pemerintah Kota Bandar Lampung</span></h1>
                    <p>{{ $portal['description'] }}</p>
                </div>

                <aside class="qualification-card" aria-labelledby="qualification-title">
                    <h2 id="qualification-title">Ringkasan Kualifikasi &amp; MOU</h2>
                    <dl>
                        @foreach ($portal['qualification'] as $qualification)
                            <div>
                                <dt>{{ $qualification['label'] }}</dt>
                                <dd>{{ $qualification['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </aside>
            </div>
        </section>

        <main class="portal-main">
            <div class="portal-content-grid">
                <section class="portal-card special-requirements-card" id="special-requirements" aria-labelledby="special-title">
                    <header class="portal-card-heading">
                        <div>
                            <h2 id="special-title">Persyaratan Khusus — {{ $portal['name'] }} ({{ count($portal['requirements']) }} Dokumen)</h2>
                            <p>Sesuai SOP Diskominfo Kota Bandar Lampung, Draf KAK &amp; PRD SIP MEDIA (2026)</p>
                        </div>
                        <span class="qualification-chip">{{ $portal['qualification'][1]['value'] }}</span>
                    </header>

                    <div class="requirements-table-wrap">
                        <table class="requirements-table">
                            <thead>
                                <tr>
                                    <th scope="col">Kode</th>
                                    <th scope="col">Dokumen &amp; Uraian Persyaratan</th>
                                    <th scope="col">Sifat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($portal['requirements'] as $requirement)
                                    <tr>
                                        <td class="requirement-code">{{ $requirement['code'] }}</td>
                                        <td>
                                            <strong>{{ $requirement['title'] }}</strong>
                                            <span>{{ $requirement['description'] }}</span>
                                        </td>
                                        <td>
                                            @if ($requirement['optional'] ?? false)
                                                <span class="requirement-status requirement-status-optional">Opsional / NA</span>
                                            @else
                                                <span class="requirement-status requirement-status-required">! Wajib</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="portal-side-column">
                    <section class="portal-card common-requirements-card" id="general-requirements" aria-labelledby="general-title">
                        <header class="portal-card-heading">
                            <div>
                                <h2 id="general-title">Persyaratan Umum (Wajib Semua Media)</h2>
                                <p>8 dokumen dasar badan usaha yang wajib diunggah</p>
                            </div>
                            <span class="item-count">{{ count($commonRequirements) }} Item</span>
                        </header>

                        <ol class="common-requirements-list">
                            @foreach ($commonRequirements as $requirement)
                                <li>
                                    <span class="common-number">{{ $loop->iteration }}</span>
                                    <span>
                                        <strong>{{ $requirement['title'] }}</strong>
                                        <small>{{ $requirement['description'] }}</small>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    </section>

                    <section class="portal-card mou-card" id="mou" aria-labelledby="mou-title">
                        <header class="portal-card-heading">
                            <div>
                                <h2 id="mou-title">{{ $portal['mou']['title'] }}</h2>
                                <p>Aktivasi mitra berjalan setelah penandatanganan fisik 3 pihak</p>
                            </div>
                            <span class="mou-badge">MOU 3 Pihak</span>
                        </header>

                        <dl class="mou-details">
                            <div>
                                <dt>Penandatangan</dt>
                                <dd>{{ $portal['mou']['signatories'] }}</dd>
                            </div>
                            <div>
                                <dt>Ketentuan Khusus</dt>
                                <dd>{{ $portal['mou']['special_term'] }}</dd>
                            </div>
                            <div>
                                <dt>Syarat Akses Agenda</dt>
                                <dd>{{ $portal['mou']['access'] }}</dd>
                            </div>
                            <div>
                                <dt>Periode Kontrak</dt>
                                <dd>{{ $portal['mou']['period'] }}</dd>
                            </div>
                        </dl>

                        <p class="mou-note"><span aria-hidden="true">ⓘ</span>{{ $portal['mou']['note'] }}</p>
                    </section>
                </div>
            </div>

            <ol class="portal-process" aria-label="Tahapan kerja sama">
                @foreach ($processSteps as $step)
                    <li>
                        <span class="process-number">{{ $loop->iteration }}</span>
                        <span>
                            <strong>Fase {{ $loop->iteration }}: {{ $step['title'] }}</strong>
                            <small>{{ $step['description'] }}</small>
                        </span>
                    </li>
                @endforeach
            </ol>
        </main>
    </div>
@endsection
