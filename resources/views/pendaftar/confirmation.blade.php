@extends('layouts.pendaftar')

@section('title', 'Konfirmasi Pengajuan')
@section('active-nav', 'submissions')
@section('topbar-heading', '1')
@section('page-title', 'Pengajuan Kerja Sama Media TA '.($latestSubmission?->tahun_anggaran ?? now()->year))
@section('page-subtitle', 'Langkah 4 · Konfirmasi Pengajuan Berkas Terkirim & Penerbitan Nomor Registrasi')

@section('portal-content')
    @if ($latestSubmission)
        @php
            $docs = $latestSubmission->documents;
            $generalDocs = $docs->filter(fn ($d): bool => ($d->requirementMaster?->tipe ?? 'umum') === 'umum' || $d->requirementMaster?->category_id === null)->values();
            $specificDocs = $docs->filter(fn ($d): bool => ($d->requirementMaster?->tipe ?? 'umum') !== 'umum' && $d->requirementMaster?->category_id !== null)->values();
            $generalCount = $generalDocs->count();
            $specificCount = $specificDocs->count();
            $totalDocs = $docs->count();
            $submittedDate = $latestSubmission->submitted_at ?? $latestSubmission->created_at;
            $submittedDateShort = $submittedDate?->format('d M Y') ?? now()->format('d M Y');
            $submittedDateTime = $submittedDate?->format('d M Y · H:i').' WIB';
            $companyName = $profile?->nama_perusahaan ?? 'Perusahaan Media';
            $mediaName = $profile?->nama_media ?? $portal['name'];
            $categoryName = $latestSubmission->category?->name ?? $portal['name'];
            $submissionStatusLabel = match ($latestSubmission->status) {
                'menunggu' => 'Diajukan',
                'revisi' => 'Perlu Revisi',
                'diterima' => 'Disetujui',
                'ditolak' => 'Ditolak',
                default => str($latestSubmission->status)->headline()->toString(),
            };
        @endphp

        {{-- 4-Step Progress Bar --}}
        <section class="mc-stepper" aria-label="Tahapan pengajuan">
            <div class="mc-step is-done">
                <span class="mc-step-check" aria-hidden="true">✓</span>
                <div>
                    <strong>1. Pilih Kategori</strong>
                    <small>{{ $categoryName }}</small>
                </div>
            </div>
            <div class="mc-step is-done">
                <span class="mc-step-check" aria-hidden="true">✓</span>
                <div>
                    <strong>2. Persyaratan Umum</strong>
                    <small>{{ $generalCount }} / {{ $generalCount }} dokumen terunggah</small>
                </div>
            </div>
            <div class="mc-step is-done">
                <span class="mc-step-check" aria-hidden="true">✓</span>
                <div>
                    <strong>3. Persyaratan Khusus</strong>
                    <small>{{ $specificCount }} / {{ $specificCount }} dokumen lengkap</small>
                </div>
            </div>
            <div class="mc-step is-done">
                <span class="mc-step-check" aria-hidden="true">✓</span>
                <div>
                    <strong>4. Terkirim &amp; No. Registrasi</strong>
                    <small>Selesai · {{ $submittedDateShort }}</small>
                </div>
            </div>
        </section>

        {{-- Success Hero Banner --}}
        <section class="mc-hero">
            <div class="mc-hero-left">
                <span class="mc-hero-icon" aria-hidden="true">✓</span>
                <div class="mc-hero-copy">
                    <div class="mc-hero-badges">
                        <span class="mc-pill mc-pill-green">✓ Pengajuan Berhasil Dikirim</span>
                        <span class="mc-pill mc-pill-blue">Status: {{ $submissionStatusLabel }}</span>
                        <span class="mc-pill mc-pill-gray">Tercatat di Audit Log</span>
                    </div>
                    <h2>Berkas Pengajuan Kerja Sama Anda Telah Terkirim Sukses!</h2>
                    <p>
                        Seluruh dokumen persyaratan umum dan persyaratan khusus <strong>{{ $categoryName }}</strong> milik
                        <strong>{{ $companyName }} ({{ $mediaName }})</strong> telah diterima oleh sistem
                        <strong>SIP MEDIA Diskominfo Kota Bandar Lampung</strong> dan masuk ke antrean verifikasi administrasi.
                    </p>
                </div>
            </div>

            <div class="mc-reg-box">
                <span class="mc-reg-label">NOMOR REGISTRASI RESMI</span>
                <strong class="mc-reg-number">{{ $latestSubmission->nomor_registrasi }}</strong>
                <small class="mc-reg-meta">Dikirim: {{ $submittedDateTime }} · Oleh {{ $user->name }}</small>
                <div class="mc-reg-actions">
                    <button class="mc-btn-outline" type="button" onclick="window.print()">Tanda Terima PDF</button>
                    <a class="mc-btn-primary" href="{{ route('pendaftar.dashboard') }}">Ke Dashboard →</a>
                </div>
            </div>
        </section>

        {{-- Main 2-Column Content --}}
        <div class="mc-grid">
            <section class="mc-card">
                <header class="mc-card-head">
                    <div>
                        <h3>Ringkasan Berkas Pengajuan Terkirim</h3>
                        <p>Dokumen berstatus {{ $submissionStatusLabel }} terkunci otomatis selama proses pemeriksaan berlangsung</p>
                    </div>
                    <span class="mc-pill mc-pill-blue">{{ $totalDocs }} / {{ $totalDocs }} Berkas</span>
                </header>

                <div class="mc-info-strip">
                    <div>
                        <small>Badan Usaha</small>
                        <strong>{{ $companyName }}</strong>
                    </div>
                    <div>
                        <small>Kategori Media</small>
                        <strong>{{ $categoryName }}</strong>
                    </div>
                    <div>
                        <small>NIB / KBLI</small>
                        <strong>{{ $profile?->kbli ?: ($profile?->nib ?: '—') }} · Aktif</strong>
                    </div>
                    <div>
                        <small>Keabsahan Data</small>
                        <strong class="is-green">✓ Disetujui PIC</strong>
                    </div>
                </div>

                <div class="mc-table-wrap">
                    <table class="mc-table">
                        <thead>
                            <tr>
                                <th>Kelompok Dokumen Terkirim</th>
                                <th>Rincian Berkas</th>
                                <th>Status Sistem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($generalDocs->isNotEmpty())
                                <tr>
                                    <td><strong>Persyaratan Umum Badan Usaha</strong></td>
                                    <td>
                                        {{ $generalCount }} / {{ $generalCount }} dokumen terunggah
                                        ({{ $generalDocs->map(fn ($d) => Str::limit($d->requirementMaster?->nama_dokumen ?? 'Dokumen', 24))->take(4)->implode(', ') }}{{ $generalCount > 4 ? ', dst.' : '' }})
                                    </td>
                                    <td><span class="mc-pill mc-pill-green">✓ Lengkap · Terkunci</span></td>
                                </tr>
                            @endif

                            @foreach ($specificDocs->chunk(2) as $chunkIndex => $chunk)
                                <tr>
                                    <td>
                                        <strong>{{ $chunk->first()?->requirementMaster?->nama_dokumen ?? 'Persyaratan Khusus' }}</strong>
                                    </td>
                                    <td>
                                        {{ $chunk->count() }} / {{ $chunk->count() }} berkas —
                                        {{ $chunk->map(fn ($d) => $d->alasan_tidak_berlaku ? 'Diajukan tidak berlaku ('.$d->alasan_tidak_berlaku.')' : ($d->requirementMaster?->nama_dokumen ?? 'Berkas persyaratan'))->implode(', ') }}
                                    </td>
                                    <td><span class="mc-pill mc-pill-blue">✓ Terkirim · Antrean Cek</span></td>
                                </tr>
                            @endforeach

                            @if ($generalDocs->isEmpty() && $specificDocs->isEmpty())
                                <tr>
                                    <td colspan="3" style="text-align:center;color:#668193;padding:20px;">Belum ada dokumen tercatat pada pengajuan ini.</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <div class="mc-receipt-bar">
                    <p>
                        Salinan tanda terima &amp; ringkasan registrasi tersimpan pada akun
                        <strong>{{ $user->email }}</strong>
                        @if ($profile?->kontak_pic)
                            dan kontak PIC <strong>{{ $profile->kontak_pic }}</strong>.
                        @endif
                    </p>
                    <a class="mc-btn-outline" href="{{ route('pendaftar.repairs.page') }}">Lihat Riwayat</a>
                </div>
            </section>

            <aside class="mc-side">
                <section class="mc-card mc-side-card">
                    <header class="mc-side-head">
                        <h3>Alur Tahapan Selanjutnya</h3>
                        <span class="mc-pill mc-pill-dark">Fase 2 → 4</span>
                    </header>

                    <div class="mc-timeline">
                        <div class="mc-timeline-item">
                            <span class="mc-num is-blue">1</span>
                            <div>
                                <strong>Pemeriksaan Administrasi &amp; KBLI</strong>
                                <p>Tim Verifikator Humas memeriksa kesesuaian dokumen satu per satu beserta legalitas NIB/KBLI &amp; syarat khusus.</p>
                            </div>
                        </div>
                        <div class="mc-timeline-item">
                            <span class="mc-num is-amber">2</span>
                            <div>
                                <strong>Notifikasi Perbaikan (Bila Diperlukan)</strong>
                                <p>Berkas yang sudah Valid terkunci; hanya kolom yang perlu revisi dibuka kembali dengan tenggat waktu.</p>
                            </div>
                        </div>
                        <div class="mc-timeline-item">
                            <span class="mc-num is-green">3</span>
                            <div>
                                <strong>Persetujuan Pimpinan &amp; MOU 3 Pihak</strong>
                                <p>Setelah lolos telaah Kepala Dinas &amp; INAPROC, dilakukan penandatanganan fisik MOU (PPK, Direktur, Kadis).</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="mc-note-box">
                    <span class="mc-note-icon" aria-hidden="true">i</span>
                    <p>
                        <strong>Batasan Sistem (Draf KAK):</strong>
                        Status {{ $submissionStatusLabel }} maupun <em>Memenuhi Kriteria</em> merupakan proses administrasi dan tidak otomatis menjamin kontrak, penunjukan, atau pembayaran. Menu Agenda Liputan baru terbuka setelah MOU ditandatangani 3 pihak.
                    </p>
                </section>

                <section class="mc-card mc-help-card">
                    <div>
                        <strong>Butuh Bantuan atau Cek Pertanyaan?</strong>
                        <p>Baca panduan alur verifikasi &amp; revisi pada halaman FAQ.</p>
                    </div>
                    <a class="mc-btn-outline" href="{{ route('pendaftar.faq.page') }}">Buka FAQ →</a>
                </section>
            </aside>
        </div>
    @else
        <section class="mc-card" style="padding:36px 24px;text-align:center;">
            <strong style="display:block;color:#0b3a53;font-size:17px;margin-bottom:6px;">Belum ada pengajuan untuk dikonfirmasi</strong>
            <p style="margin:0 0 16px;color:#627f92;font-size:13.5px;">Kirim berkas pengajuan terlebih dahulu untuk mendapatkan nomor registrasi resmi.</p>
            <a class="mc-btn-primary" href="{{ route('pendaftar.submissions.page') }}">Kembali ke Pengajuan →</a>
        </section>
    @endif
@endsection
