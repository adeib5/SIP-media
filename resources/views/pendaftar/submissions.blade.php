@extends('layouts.pendaftar')

@section('title', 'Pengajuan Kerja Sama')
@section('active-nav', 'submissions')
@section('page-title', 'Pengajuan Kerja Sama Media')
@section('page-subtitle', 'Lengkapi persyaratan umum dan khusus '.$portal['name'].'.')

@section('page-actions')
    <span class="member-chip">TA {{ now()->year }}</span>
@endsection

@section('portal-content')
    @if (! $submissionWizardReady)
        <section class="member-banner member-banner-warning">
            <span class="member-banner-icon">!</span>
            <div>
                <strong>Pengajuan belum dapat dibuka</strong>
                <p>Data kategori atau persyaratan untuk portal {{ $portal['name'] }} belum lengkap. Lengkapi data master portal terlebih dahulu.</p>
            </div>
        </section>
    @elseif ($profile === null)
        <section class="member-banner member-banner-warning">
            <span class="member-banner-icon">!</span>
            <div>
                <strong>Profil perusahaan belum tersedia</strong>
                <p>Lengkapi profil perusahaan sebelum mengirim pengajuan kerja sama.</p>
            </div>
            <a class="member-button member-button-outline" href="{{ route('pendaftar.profile.page') }}">Lengkapi profil</a>
        </section>
    @elseif ($hasCurrentYearSubmission)
        <section class="member-banner member-banner-info">
            <span class="member-banner-icon">i</span>
            <div>
                <strong>Pengajuan TA {{ now()->year }} sudah tercatat</strong>
                <p>Pengajuan baru untuk kategori {{ $portal['name'] }} tidak dapat dibuat lebih dari satu kali dalam tahun anggaran yang sama. Pantau status atau revisi melalui riwayat pengajuan.</p>
            </div>
            <a class="member-button member-button-outline" href="{{ route('pendaftar.repairs.page') }}">Lihat riwayat</a>
        </section>
    @else
        <section class="member-card" data-submission-wizard>
            <ol class="member-wizard-steps" data-wizard-stepper aria-label="Tahapan pengajuan kerja sama">
                <li class="is-current" data-wizard-indicator="1" aria-current="step">
                    <span>1</span>
                    <div><strong>Pilih Kategori</strong><small>{{ $portal['name'] }}</small></div>
                </li>
                <li data-wizard-indicator="2">
                    <span>2</span>
                    <div><strong>Persyaratan Umum</strong><small>0/{{ count($commonRequirements) }} dokumen</small></div>
                </li>
                <li data-wizard-indicator="3">
                    <span>3</span>
                    <div><strong>Persyaratan Khusus</strong><small>{{ $portal['name'] }}</small></div>
                </li>
                <li data-wizard-indicator="4">
                    <span>4</span>
                    <div><strong>Preview &amp; Kirim</strong><small>Keabsahan &amp; registrasi</small></div>
                </li>
            </ol>

            <form
                action="{{ route('pendaftar.submissions.store') }}"
                method="POST"
                enctype="multipart/form-data"
                data-submission-form
                data-success-url="{{ route('pendaftar.submissions.confirmation') }}"
            >
                @csrf
                <input type="hidden" name="category_id" value="{{ $submissionCategory->id }}">
                <input type="hidden" name="tahun_anggaran" value="{{ now()->year }}">

                <p class="member-form-feedback" data-form-message role="status" aria-live="polite" hidden></p>
                <ul class="member-form-errors" data-form-errors hidden></ul>

                <section class="member-wizard-panel" data-wizard-panel="1">
                    <div class="member-card-heading">
                        <div>
                            <span class="member-section-kicker">Langkah 1 dari 4</span>
                            <h2>Pilih Kategori Media</h2>
                            <p>Pengajuan ini menggunakan kategori portal yang sedang Anda buka.</p>
                        </div>
                    </div>
                    <dl class="member-detail-list member-wizard-category">
                        <div><dt>Kategori media</dt><dd>{{ $portal['name'] }}</dd></div>
                        <div><dt>Tahun anggaran</dt><dd>{{ now()->year }}</dd></div>
                    </dl>
                    <div class="member-form-footer">
                        <button class="member-button member-button-primary" type="button" data-wizard-next="2">Lanjut ke Persyaratan Umum →</button>
                    </div>
                </section>

                <section class="member-wizard-panel" data-wizard-panel="2" hidden>
                    <div class="member-card-heading">
                        <div>
                            <span class="member-section-kicker">Langkah 2 dari 4</span>
                            <h2>Persyaratan Umum</h2>
                            <p>Unggah dokumen umum perusahaan. Format PDF, JPG, atau PNG, maksimal 5 MB per berkas.</p>
                        </div>
                        <span class="member-chip" data-upload-progress="general">0 dari {{ count($commonRequirements) }} terpenuhi</span>
                    </div>
                    <div class="member-document-list">
                        @foreach ($commonRequirements as $requirement)
                            <article class="member-document-row member-document-upload-row">
                                <div>
                                    @if (! empty($requirement['code']))
                                        <span class="member-document-code">{{ $requirement['code'] }}</span>
                                    @endif
                                    <strong>{{ $requirement['title'] }}</strong>
                                    <p>{{ $requirement['description'] ?? 'Persyaratan dokumen umum perusahaan.' }}</p>
                                </div>
                                <label class="member-document-upload-control">
                                    <span class="member-status {{ $requirement['optional'] ? 'member-status-neutral' : 'member-status-required' }}">{{ $requirement['optional'] ? 'Opsional / NA' : 'Wajib' }}</span>
                                    <input
                                        type="file"
                                        name="documents[{{ $requirement['requirement_master_id'] }}]"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        data-document-id="{{ $requirement['requirement_master_id'] }}"
                                        data-document-title="{{ $requirement['title'] }}"
                                        data-document-group="general"
                                        data-required-upload="{{ $requirement['optional'] ? 'false' : 'true' }}"
                                        aria-label="Unggah {{ $requirement['title'] }}"
                                    >
                                </label>
                            </article>
                        @endforeach
                    </div>
                    <div class="member-form-footer">
                        <button class="member-button member-button-outline" type="button" data-wizard-previous="1">← Kembali</button>
                        <button class="member-button member-button-primary" type="button" data-wizard-next="3">Lanjut ke Persyaratan Khusus →</button>
                    </div>
                </section>

                <section class="member-wizard-panel" data-wizard-panel="3" hidden>
                    <div class="member-card-heading">
                        <div>
                            <span class="member-section-kicker">Langkah 3 dari 4</span>
                            <h2>Daftar Persyaratan Khusus — {{ $portal['name'] }} (TA {{ now()->year }})</h2>
                            <p>Format PDF / JPG / PNG · Maks. 5 MB · Dokumen tidak relevan dapat ditandai “Tidak Berlaku” disertai alasan.</p>
                        </div>
                        <span class="member-chip" data-upload-progress="specific">0 dari {{ count($specificRequirements) }} terpenuhi</span>
                    </div>
                    <div class="member-requirements-table-wrap">
                        <table class="member-requirements-table">
                            <thead>
                                <tr>
                                    <th>Dokumen Persyaratan</th>
                                    <th>Sifat</th>
                                    <th>Berkas / Alasan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($specificRequirements as $requirement)
                                    @php($requirementId = $requirement['requirement_master_id'])
                                    <tr data-requirement-row="{{ $requirementId }}">
                                        <td data-label="Dokumen Persyaratan">
                                            <strong>{{ $requirement['title'] }}</strong>
                                            <small>{{ $requirement['description'] ?? 'Persyaratan dokumen khusus portal.' }}</small>
                                        </td>
                                        <td data-label="Sifat">
                                            <span class="member-status {{ $requirement['optional'] ? 'member-status-neutral' : 'member-status-required' }}">
                                                {{ $requirement['optional'] ? 'Opsional / NA' : 'Wajib' }}
                                            </span>
                                        </td>
                                        <td data-label="Berkas / Alasan">
                                            <div class="member-requirement-file-info">
                                                <span data-upload-file-name="{{ $requirementId }}">Belum ada berkas</span>
                                                <small data-upload-file-size="{{ $requirementId }}"></small>
                                            </div>
                                            @if ($requirement['can_be_not_applicable'])
                                                <label class="member-not-applicable-toggle">
                                                    <input
                                                        type="checkbox"
                                                        name="not_applicable[{{ $requirementId }}]"
                                                        value="1"
                                                        data-not-applicable-toggle="{{ $requirementId }}"
                                                    >
                                                    <span>Tandai Tidak Berlaku</span>
                                                </label>
                                                <label class="member-not-applicable-reason-wrap" data-not-applicable-reason-wrap="{{ $requirementId }}" hidden>
                                                    <span>Alasan tidak berlaku</span>
                                                    <textarea
                                                        name="not_applicable_reasons[{{ $requirementId }}]"
                                                        rows="2"
                                                        maxlength="1000"
                                                        data-not-applicable-reason="{{ $requirementId }}"
                                                        disabled
                                                    ></textarea>
                                                </label>
                                            @endif
                                        </td>
                                        <td data-label="Status">
                                            <span
                                                class="member-status {{ $requirement['optional'] ? 'member-status-neutral' : 'member-status-warning' }}"
                                                data-document-status="{{ $requirementId }}"
                                            >
                                                {{ $requirement['optional'] ? 'Opsional' : 'Belum Ada' }}
                                            </span>
                                        </td>
                                        <td data-label="Aksi">
                                            <label class="member-requirement-upload-action" data-upload-control="{{ $requirementId }}">
                                                <input
                                                    type="file"
                                                    name="documents[{{ $requirementId }}]"
                                                    accept=".pdf,.jpg,.jpeg,.png"
                                                    data-document-id="{{ $requirementId }}"
                                                    data-document-title="{{ $requirement['title'] }}"
                                                    data-document-group="specific"
                                                    data-required-upload="{{ $requirement['optional'] ? 'false' : 'true' }}"
                                                    data-can-be-not-applicable="{{ $requirement['can_be_not_applicable'] ? 'true' : 'false' }}"
                                                    aria-label="Unggah {{ $requirement['title'] }}"
                                                >
                                                <span data-upload-action="{{ $requirementId }}">Unggah</span>
                                            </label>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="member-form-footer">
                        <button class="member-button member-button-outline" type="button" data-wizard-previous="2">← Kembali</button>
                        <button class="member-button member-button-primary" type="button" data-wizard-next="4">Lanjut ke Preview →</button>
                    </div>
                </section>

                <section class="member-wizard-panel" data-wizard-panel="4" hidden>
                    <div class="member-card-heading">
                        <div>
                            <span class="member-section-kicker">Langkah 4 dari 4</span>
                            <h2>Preview &amp; Kirim</h2>
                            <p>Periksa kategori dan nama berkas sebelum mengirim pengajuan.</p>
                        </div>
                    </div>
                    <dl class="member-detail-list member-wizard-category">
                        <div><dt>Kategori media</dt><dd>{{ $portal['name'] }}</dd></div>
                        <div><dt>Tahun anggaran</dt><dd>{{ now()->year }}</dd></div>
                        <div><dt>Status setelah dikirim</dt><dd>Menunggu verifikasi</dd></div>
                    </dl>
                    <div class="member-document-list member-wizard-preview-list">
                        @foreach ([...$commonRequirements, ...$specificRequirements] as $requirement)
                            <article class="member-document-row" data-preview-document>
                                <div>
                                    <strong>{{ $requirement['title'] }}</strong>
                                    <p>{{ $requirement['optional'] ? 'Opsional' : 'Wajib' }}</p>
                                </div>
                                <span class="member-status member-status-neutral" data-file-name="{{ $requirement['requirement_master_id'] }}">
                                    {{ $requirement['optional'] ? 'Tidak dilampirkan (opsional)' : 'Belum dipilih' }}
                                </span>
                            </article>
                        @endforeach
                    </div>
                    <label class="member-wizard-consent">
                        <input type="checkbox" name="consent" value="1" required>
                        <span>Saya memastikan dokumen yang dilampirkan benar, sah, dan sesuai dengan persyaratan.</span>
                    </label>
                    <div class="member-form-footer">
                        <button class="member-button member-button-outline" type="button" data-wizard-previous="3">← Kembali</button>
                        <button class="member-button member-button-primary" type="submit">Kirim Pengajuan →</button>
                    </div>
                </section>
            </form>
        </section>
    @endif

    <section class="member-card">
        <div class="member-card-heading">
            <div><h2>Pengajuan tersimpan</h2><p>Pengajuan yang sudah dikirim akan muncul di sini.</p></div>
        </div>
        @if ($submissions->isNotEmpty())
            <div class="member-table-wrap">
                <table class="member-table">
                    <thead><tr><th>Nomor</th><th>Tahun</th><th>Status</th><th>Tanggal</th></tr></thead>
                    <tbody>
                        @foreach ($submissions as $submission)
                            <tr>
                                <td>{{ $submission->nomor_registrasi }}</td>
                                <td>{{ $submission->tahun_anggaran }}</td>
                                <td><span class="member-status">{{ str($submission->status)->headline() }}</span></td>
                                <td>{{ $submission->submitted_at?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="member-empty-state">
                <strong>Belum ada pengajuan tersimpan</strong>
                <p>Pengajuan akan tercatat di sini setelah seluruh persyaratan berhasil dikirim.</p>
            </div>
        @endif
    </section>
@endsection
