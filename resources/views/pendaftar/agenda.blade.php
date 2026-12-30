@extends('layouts.pendaftar')

@section('title', 'Agenda & Bukti Tayang')
@section('active-nav', 'agenda')
@section('topbar-heading', '1')
@section('page-title', 'Agenda Liputan, Bukti Tayang & MOU 3 Pihak')
@section('page-subtitle', 'Aktif setelah MOU ditandatangani PPK, Direktur Media & diketahui Kepala Dinas Kominfo')

@section('portal-content')
    @php
        $activePartnership = $partnerships->first();
        $categoryName = $activePartnership?->submission?->category?->name ?? $portal['name'];
        $companyName = $profile?->nama_perusahaan ?? 'Perusahaan Media';
        $mediaName = $profile?->nama_media ?? $portal['name'];
        $targetMonthly = max(1, (int) ($activePartnership?->submission?->category?->target_berita_bulanan ?? 4));
        $currentMonthReports = $reports->where('bulan', now()->month)->where('tahun', now()->year);
        $validCount = $currentMonthReports->where('status', 'valid')->count();
        $progressCount = $validCount > 0 ? $validCount : $currentMonthReports->count();
        $progressPercent = min(100, (int) round(($progressCount / $targetMonthly) * 100));
        $monthLabel = now()->locale('id')->translatedFormat('F Y');
        $monthShort = now()->locale('id')->translatedFormat('M Y');
        $reportsByAgenda = $reports->whereNotNull('agenda_id')->keyBy('agenda_id');
        $firstAgenda = $agendas->first();
        $mouNumber = $activePartnership?->nomor_mou ?? 'Menunggu Penerbitan MOU';
        $contractPeriod = ($activePartnership?->tgl_mulai && $activePartnership?->tgl_selesai)
            ? $activePartnership->tgl_mulai->format('d M Y').' – '.$activePartnership->tgl_selesai->format('d M Y')
            : 'Menunggu penandatanganan MOU 3 pihak';
    @endphp

    @if (session('status'))
        <section class="member-banner member-banner-success" role="status">
            <span class="member-banner-icon">✓</span>
            <div><strong>Berhasil</strong><p>{{ session('status') }}</p></div>
        </section>
    @endif

    @if ($errors->any())
        <section class="member-banner member-banner-warning" role="alert">
            <span class="member-banner-icon">!</span>
            <div><strong>Periksa kembali bukti tayang</strong><p>{{ $errors->first() }}</p></div>
        </section>
    @endif

    @if (! $activePartnership)
        @php
            $lockReason = match (true) {
                $latestSubmission === null => 'Anda belum mengirim pengajuan kerja sama media. Ajukan berkas terlebih dahulu agar dapat diverifikasi dan disetujui pimpinan.',
                $latestSubmission->status === 'revisi' => 'Pengajuan Anda saat ini berstatus Perlu Revisi dan belum disetujui pimpinan. Selesaikan perbaikan berkas terlebih dahulu.',
                $latestSubmission->status === 'ditolak' => 'Pengajuan Anda tidak memenuhi kriteria / ditolak oleh pimpinan, sehingga akses unggah bukti tayang tidak aktif.',
                $latestSubmission->status === 'diterima' => 'Pengajuan Anda sudah disetujui pimpinan, namun MOU 3 pihak belum diaktifkan menjadi Berjalan oleh admin.',
                default => 'Pengajuan Anda ('.$latestSubmission->nomor_registrasi.') masih menunggu verifikasi dan persetujuan (ACC) pimpinan. Fitur unggah bukti tayang akan terbuka otomatis setelah disetujui dan MOU aktif.',
            };
            $lockActionUrl = $latestSubmission?->status === 'revisi'
                ? route('pendaftar.repairs.page')
                : route('pendaftar.submissions.page');
            $lockActionLabel = $latestSubmission?->status === 'revisi'
                ? 'Perbaiki Berkas →'
                : 'Lihat Status Pengajuan →';
        @endphp
        <section class="ma-card" style="padding:36px 28px;text-align:center;">
            <span class="member-banner-icon" style="margin:0 auto 14px;background:#fef3c7;color:#b45309;width:48px;height:48px;font-size:22px;display:grid;place-items:center;border-radius:14px;">🔒</span>
            <h2 style="margin:0 0 8px;color:#0b3a53;font-size:20px;font-weight:800;">Agenda &amp; Bukti Tayang Belum Tersedia</h2>
            <p style="margin:0 auto 20px;max-width:540px;color:#557285;font-size:13.5px;line-height:1.55;">{{ $lockReason }}</p>
            <a class="member-button member-button-primary" href="{{ $lockActionUrl }}" style="display:inline-flex;width:auto;padding:0 20px;">{{ $lockActionLabel }}</a>
        </section>
    @else

    {{-- Dark Teal MOU Hero Banner --}}
    <section class="ma-hero">
        <div class="ma-hero-left">
            <div class="ma-hero-meta">
                <span class="ma-induk-pill {{ $activePartnership ? 'is-active' : '' }}">
                    {{ $activePartnership ? 'INDUK: BERJALAN (MITRA AKTIF)' : 'INDUK: MENUNGGU MOU AKTIF' }}
                </span>
                <span class="ma-mou-text">MOU: {{ $mouNumber }}</span>
            </div>
            <h2>{{ $companyName }} — {{ $mediaName }}</h2>
            <p>
                Masa Kontrak: {{ $contractPeriod }} · Kategori: {{ $categoryName }}
                ({{ $portal['qualification'][2]['value'] ?? 'Min. '.$targetMonthly.' / Bulan' }})
            </p>
        </div>

        <div class="ma-hero-progress">
            <div class="ma-progress-top">
                <span>Capaian {{ $monthLabel }}</span>
                <strong>{{ $progressCount }} / {{ $targetMonthly }} Berita ({{ $progressPercent }}%)</strong>
            </div>
            <div class="ma-progress-track">
                <div class="ma-progress-fill" style="width: {{ $progressPercent }}%"></div>
            </div>
            <small>PPK Diskominfo · Direktur Penyelenggara · Diketahui Kepala Dinas Kominfo</small>
        </div>
    </section>

    {{-- Main 2-Column Layout --}}
    <div class="ma-grid">
        <section class="ma-card">
            <header class="ma-card-head">
                <div>
                    <h3>Daftar Agenda Liputan Pemkot / Wali Kota ({{ $monthShort }})</h3>
                    <p>Pelacakan tingkat Anak (agendas &amp; monthly_reports)</p>
                </div>
                <span class="ma-month-pill">{{ $monthLabel }}</span>
            </header>

            <div class="ma-table-wrap">
                <table class="ma-table">
                    <thead>
                        <tr>
                            <th>Agenda Kegiatan</th>
                            <th>Jadwal</th>
                            <th>Status Bukti</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($agendas as $agendaItem)
                            @php
                                $agendaReport = $reportsByAgenda->get($agendaItem->id);
                                $statusPill = match ($agendaReport?->status) {
                                    'valid' => ['label' => '✓ Selesai · Terverifikasi', 'class' => 'ma-pill-green'],
                                    'ditolak' => ['label' => 'Perlu Ulang', 'class' => 'ma-pill-danger'],
                                    'pending', 'menunggu' => ['label' => 'Menunggu Cek', 'class' => 'ma-pill-amber'],
                                    default => ['label' => 'Berjalan · Terjadwal', 'class' => 'ma-pill-blue'],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong class="ma-agenda-title">{{ $agendaItem->judul }}</strong>
                                    <span class="ma-agenda-loc">{{ $agendaItem->lokasi ?: 'Pemkot Bandar Lampung' }}</span>
                                </td>
                                <td class="ma-agenda-date">
                                    {{ $agendaItem->tanggal_kegiatan?->format('d M Y') ?? '—' }}
                                    @if ($agendaItem->tanggal_kegiatan)
                                        <br><small>{{ $agendaItem->tanggal_kegiatan->format('H:i') }} WIB</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="ma-pill {{ $statusPill['class'] }}">{{ $statusPill['label'] }}</span>
                                </td>
                                <td>
                                    @if ($agendaReport?->link_berita)
                                        <a class="ma-btn-mini" href="{{ $agendaReport->link_berita }}" target="_blank" rel="noopener">Tautan</a>
                                    @else
                                        <button
                                            class="ma-btn-mini"
                                            type="button"
                                            data-select-agenda="{{ $agendaItem->id }}"
                                            data-agenda-title="{{ $agendaItem->judul }}"
                                            @disabled(! $activePartnership)
                                        >Unggah Link</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="ma-empty-cell">
                                    Belum ada agenda liputan yang dipublikasikan untuk periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="ma-info-note">
                <span class="ma-info-icon" aria-hidden="true">i</span>
                <p>
                    <strong>Ketentuan MOU &amp; Evaluasi:</strong>
                    {{ $portal['mou']['note'] ?? 'Pastikan tautan berita dan bukti tayang dapat diakses publik selama masa evaluasi.' }}
                    Di akhir tahun anggaran, pimpinan menutup kerja sama dan seluruh arsip bukti tayang tersimpan permanen.
                </p>
            </div>
        </section>

        <section class="ma-card">
            <header class="ma-form-head">
                <h3>Form Unggah Bukti Tayang</h3>
                <p data-selected-agenda-label>{{ $firstAgenda?->judul ?? 'Pilih agenda liputan atau isi laporan bulanan' }}</p>
            </header>

            <form class="ma-form" method="POST" action="{{ route('pendaftar.monthly-reports.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="partnership_id" value="{{ $activePartnership?->id ?? '' }}">
                <input type="hidden" name="agenda_id" value="{{ $firstAgenda?->id ?? '' }}" data-agenda-id-input>
                <input type="hidden" name="bulan" value="{{ now()->month }}">
                <input type="hidden" name="tahun" value="{{ now()->year }}">

                <label class="ma-field">
                    <span>Judul Berita / Tayangan <em>*</em></span>
                    <input
                        name="judul_berita"
                        type="text"
                        placeholder="Wali Kota Bandar Lampung Resmikan JPO Siger Milenial"
                        value="{{ old('judul_berita') }}"
                        @disabled(! $activePartnership)
                        required
                    >
                </label>

                <label class="ma-field">
                    <span>Tautan Berita / Rekaman Resmi <em>*</em></span>
                    <input
                        name="link_berita"
                        type="url"
                        placeholder="https://mediaanda.co.id/liputan-pemkot-des-2026"
                        value="{{ old('link_berita') }}"
                        @disabled(! $activePartnership)
                        required
                    >
                </label>

                <div class="ma-field">
                    <span>Tangkapan Layar / Foto / Bukti Edisi <em>*</em></span>
                    <label class="ma-dropzone" for="ma-file-bukti" data-ma-dropzone>
                        <input
                            id="ma-file-bukti"
                            class="ma-file-input"
                            type="file"
                            name="file_bukti"
                            accept=".jpg,.jpeg,.png,.pdf"
                            @disabled(! $activePartnership)
                        >
                        <span class="ma-upload-icon" aria-hidden="true">↑</span>
                        <strong data-ma-filename>Unggah Screenshot Tayang / Foto Liputan</strong>
                        <small>JPG / PNG / PDF · Maks. 5 MB</small>
                    </label>
                </div>

                @if (! $activePartnership)
                    <p class="ma-locked-hint">Form aktif otomatis setelah MOU 3 pihak berstatus <strong>Berjalan</strong>.</p>
                @endif

                <button class="ma-btn-submit" type="submit" @disabled(! $activePartnership)>
                    Kirim Bukti Tayang &amp; Catat Audit →
                </button>
            </form>
        </section>
    </div>

    <script>
        document.querySelectorAll('[data-select-agenda]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.querySelector('[data-agenda-id-input]');
                const label = document.querySelector('[data-selected-agenda-label]');
                if (input) input.value = btn.getAttribute('data-select-agenda') || '';
                if (label) label.textContent = btn.getAttribute('data-agenda-title') || '';
            });
        });

        const fileInput = document.getElementById('ma-file-bukti');
        const fileLabel = document.querySelector('[data-ma-filename]');
        const dropzone = document.querySelector('[data-ma-dropzone]');
        if (fileInput && fileLabel && dropzone) {
            fileInput.addEventListener('change', () => {
                if (fileInput.files && fileInput.files.length > 0) {
                    const f = fileInput.files[0];
                    fileLabel.textContent = f.name;
                    dropzone.classList.add('is-filled');
                } else {
                    fileLabel.textContent = 'Unggah Screenshot Tayang / Foto Liputan';
                    dropzone.classList.remove('is-filled');
                }
            });
        }
    </script>
    @endif
@endsection
