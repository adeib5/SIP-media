@extends('layouts.pendaftar')

@section('title', 'FAQ & Bantuan')
@section('active-nav', 'faq')
@section('page-title', 'FAQ & Pusat Bantuan SIP MEDIA')
@section('page-subtitle', 'Pertanyaan yang sering diajukan terkait pendaftaran '.$portal['name'].', kanal & audiens, Google Authenticator (2FA), revisi & MOU 3 pihak.')

@section('portal-content')
    @php
        $questions = [
            [
                'topic' => 'account',
                'tag' => 'Akun & Google Auth',
                'title' => 'Mengapa pendaftar harus memilih jenis media sebelum login, dan bagaimana aturan akun serta Google Authenticator?',
                'body' => 'Jenis media menentukan persyaratan khusus dan alur pemeriksaan. Setiap orang menggunakan satu akun individual milik PIC; akun tidak boleh dipakai bersama. Google Authenticator (2FA) wajib aktif untuk mengakses dashboard.',
            ],
            [
                'topic' => 'requirements',
                'tag' => 'Syarat '.$portal['sidebar_name'],
                'title' => 'Apa persyaratan khusus '.$portal['name'].' di Diskominfo Kota Bandar Lampung?',
                'body' => 'Persyaratan mencakup '.$portal['qualification'][0]['value'].', '.$portal['qualification'][1]['value'].', serta '.$portal['qualification'][2]['value'].'. Rincian berkas wajib dan opsional tersedia di Wizard Pengajuan.',
            ],
            [
                'topic' => 'process',
                'tag' => 'Verifikasi & Revisi',
                'title' => 'Jika ada dokumen yang kurang atau dikembalikan saat pemeriksaan, apakah saya harus mengunggah ulang semuanya?',
                'body' => 'Tidak. Buka Perbaikan & Riwayat, baca catatan verifikator, lalu perbaiki dokumen yang diminta. Dokumen lain tetap tersimpan saat pengajuan dikirim ulang.',
            ],
            [
                'topic' => 'requirements',
                'tag' => 'Syarat Khusus',
                'title' => 'Kapan opsi “Tidak Berlaku” boleh dipilih pada formulir pengajuan kerja sama?',
                'body' => 'Opsi ini hanya tersedia untuk persyaratan yang ditandai opsional. Sertakan alasan yang jelas; dokumen wajib tidak dapat dilewati dengan opsi ini.',
            ],
            [
                'topic' => 'process',
                'tag' => 'MOU & Bukti Tayang',
                'title' => 'Kapan MOU 3 pihak ditandatangani dan kapan menu Agenda & Bukti Tayang terbuka?',
                'body' => 'Pengajuan yang disetujui dilanjutkan ke proses MOU 3 pihak. Menu Agenda & Bukti Tayang dapat digunakan setelah status kemitraan diaktifkan menjadi berjalan.',
            ],
            [
                'topic' => 'process',
                'tag' => 'Verifikasi & Revisi',
                'title' => 'Apakah status “Memenuhi Kriteria Administrasi/Teknis” otomatis berarti mendapat kontrak atau pembayaran?',
                'body' => 'Tidak. Status tersebut bukan kontrak atau jaminan pembayaran. Kerja sama tetap mengikuti persetujuan, penandatanganan MOU, dan ketentuan pelaksanaan yang berlaku.',
            ],
            [
                'topic' => 'account',
                'tag' => 'Akun & Google Auth',
                'title' => 'Bagaimana cara mengatur ulang Google Authenticator jika HP PIC hilang atau berganti perangkat?',
                'body' => 'Jangan membagikan kode atau kunci 2FA. Jika perangkat lama tidak tersedia, hubungi administrator SIP MEDIA untuk mengikuti prosedur pemulihan akun.',
            ],
        ];
        $faqTopics = [
            ['key' => 'all', 'label' => 'Semua Topik'],
            ['key' => 'account', 'label' => 'Akun & 2FA'],
            ['key' => 'requirements', 'label' => 'Syarat Khusus'],
            ['key' => 'process', 'label' => 'Revisi & MOU'],
        ];
    @endphp

    <form class="member-faq-toolbar" role="search" data-faq-form>
        <label class="member-faq-search">
            <span aria-hidden="true">⌕</span>
            <input type="search" placeholder="Cari pertanyaan {{ $portal['name'] }} (contoh: KBLI, kanal, revisi, MOU 3 pihak)..." aria-label="Cari pertanyaan FAQ" data-faq-search>
        </label>
        <div class="member-faq-filters" aria-label="Filter topik FAQ">
            @foreach ($faqTopics as $topic)
                @php
                    $topicCount = $topic['key'] === 'all'
                        ? count($questions)
                        : collect($questions)->where('topic', $topic['key'])->count();
                @endphp
                <button class="member-faq-filter {{ $topic['key'] === 'all' ? 'is-active' : '' }}" type="button" data-faq-filter="{{ $topic['key'] }}" aria-pressed="{{ $topic['key'] === 'all' ? 'true' : 'false' }}">
                    {{ $topic['label'] }} <span>({{ $topicCount }})</span>
                </button>
            @endforeach
        </div>
        <button class="member-button member-button-primary member-faq-search-button" type="button" data-faq-search-submit>Cari FAQ</button>
    </form>

    <div class="member-faq-layout">
        <section class="member-card member-faq-card">
            <div class="member-card-heading">
                <div>
                    <h2>Pertanyaan yang Sering Diajukan (FAQ Resmi TA {{ now()->year }})</h2>
                    <p>Disusun berdasarkan SOP Kerja Sama Media Partner dan Draft KAK SIP MEDIA Bandar Lampung.</p>
                </div>
                <span class="member-chip">{{ count($questions) }} Panduan Utama</span>
            </div>
            <p class="member-faq-result-count" data-faq-results aria-live="polite">Menampilkan {{ count($questions) }} pertanyaan.</p>
            <div class="member-faq-list">
                @foreach ($questions as $index => $question)
                    <details class="member-faq-item" data-faq-item data-faq-topic="{{ $question['topic'] }}" @if ($index < 2) open @endif>
                        <summary>
                            <span class="member-faq-tag member-faq-tag-{{ $question['topic'] }}">{{ $question['tag'] }}</span>
                            <strong>{{ $index + 1 }}. {{ $question['title'] }}</strong>
                        </summary>
                        <p>{{ $question['body'] }}</p>
                    </details>
                @endforeach
            </div>
            <p class="member-faq-empty" data-faq-empty hidden>Tidak ada pertanyaan yang cocok. Coba kata kunci atau topik lain.</p>
            <p class="member-faq-official-note"><strong>Catatan Dokumen Resmi:</strong> Jika terdapat perbedaan penafsiran ketentuan hukum, acuan tertinggi adalah SOP Kerja Sama Media Partner &amp; Draft KAK Diskominfo Kota Bandar Lampung.</p>
        </section>

        <aside class="member-faq-sidebar">
            <section class="member-card member-faq-criteria">
                <div class="member-card-heading">
                    <h2>Ringkasan Kriteria {{ count($portalSummaries) }} Kategori Media</h2>
                    <span class="member-chip">TA {{ now()->year }}</span>
                </div>
                <div class="member-faq-criteria-list">
                    @foreach ($portalSummaries as $slug => $portalSummary)
                        <article class="member-faq-criteria-item {{ $slug === $portalSlug ? 'is-selected' : '' }}">
                            <div>
                                <div class="member-faq-criteria-name">
                                    <strong>{{ $portalSummary['name'] }}</strong>
                                    @if ($slug === $portalSlug)
                                        <span>AKTIF</span>
                                    @endif
                                </div>
                                <p>{{ $portalSummary['qualification'][1]['value'] }} · {{ $portalSummary['qualification'][0]['value'] }}</p>
                            </div>
                            <span>{{ $portalSummary['qualification'][2]['value'] }}</span>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="member-card member-faq-helpdesk">
                <div class="member-card-heading">
                    <h2>Helpdesk Diskominfo Kota Bandar Lampung</h2>
                    <span class="member-status member-status-neutral">Jam layanan</span>
                </div>
                <dl class="member-faq-contact-list">
                    <div><dt>Instansi</dt><dd>Diskominfo Kota Bandar Lampung</dd></div>
                    <div><dt>Alamat Kantor</dt><dd>Jl. Dr. Susilo No. 2, Teluk Betung Utara</dd></div>
                    <div><dt>Telepon / Fax</dt><dd><a href="tel:+62721252041">(0721) 252041</a></dd></div>
                    <div><dt>Email Resmi</dt><dd><a href="mailto:diskominfo@bandarlampungkota.go.id">diskominfo@bandarlampungkota.go.id</a></dd></div>
                    <div><dt>Jam Verifikasi</dt><dd>Senin–Jumat · 08.00–16.00 WIB</dd></div>
                </dl>
                <a class="member-button member-button-primary member-faq-helpdesk-primary" href="{{ route('guide.show') }}">Lihat Panduan &amp; Format Surat</a>
                <a class="member-button member-button-outline member-faq-helpdesk-secondary" href="mailto:diskominfo@bandarlampungkota.go.id">Hubungi Tim Verifikasi Humas →</a>
            </section>
        </aside>
    </div>
@endsection
