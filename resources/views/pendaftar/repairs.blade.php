@extends('layouts.pendaftar')

@section('title', 'Perbaikan & Riwayat')
@section('active-nav', 'repairs')
@section('topbar-heading', '1')
@section('page-title', 'Perbaikan Dokumen & Riwayat Pengajuan')
@section('page-subtitle', 'Dokumen berstatus Valid terkunci permanen — unggah ulang hanya pada kolom yang ditandai Perlu Perbaikan')

@section('portal-content')
    @if (session('status'))
        <section class="member-banner member-banner-success" role="status">
            <span class="member-banner-icon">✓</span>
            <div><strong>Berhasil</strong><p>{{ session('status') }}</p></div>
        </section>
    @endif

    @if ($errors->any())
        <section class="member-banner member-banner-warning" role="alert">
            <span class="member-banner-icon">!</span>
            <div>
                <strong>Periksa kembali berkas revisi</strong>
                <p>{{ $errors->first() }}</p>
            </div>
        </section>
    @endif

    @php
        $revisions = $submissions->where('status', 'revisi');
    @endphp

    @if ($revisions->isNotEmpty())
        @foreach ($revisions as $submission)
            @php
                $docsToRevise = $submission->documents->where('status_dokumen', 'revisi')->values();
                $editableDocs = $docsToRevise->isNotEmpty()
                    ? $docsToRevise
                    : $submission->documents->where('status_dokumen', '!=', 'valid')->values();
                $lockedDocs = $submission->documents->where('status_dokumen', 'valid')->values();
                $formId = 'mr-revision-form-'.$submission->id;
                $daysLeft = $submission->batas_revisi ? (int) today()->diffInDays($submission->batas_revisi, false) : null;
                $deadlineText = $submission->batas_revisi
                    ? 'Tenggat: '.$submission->batas_revisi->format('d M Y').($daysLeft !== null ? ' ('.($daysLeft >= 0 ? $daysLeft.' Hari' : 'Lewat '.abs($daysLeft).' Hari').')' : '')
                    : null;
                $categoryLabel = $submission->category?->name ?? $portal['name'];
            @endphp

            <form id="{{ $formId }}" method="POST" action="{{ route('pendaftar.submissions.resubmit', ['id' => $submission->id]) }}" enctype="multipart/form-data">
                @csrf

                {{-- Top Summary Bar --}}
                <section class="mr-summary-bar">
                    <div class="mr-summary-pills">
                        <span class="mr-reg-pill">{{ $submission->nomor_registrasi }}</span>
                        <span class="mr-pill mr-pill-amber">Perlu Perbaikan</span>
                        <span class="mr-pill mr-pill-gray">Revisi ke-{{ $submission->jumlah_revisi }}</span>
                        <span class="mr-pill mr-pill-blue">{{ $categoryLabel }}</span>
                    </div>

                    <div class="mr-summary-actions">
                        @if ($deadlineText)
                            <span class="mr-pill mr-pill-pink">{{ $deadlineText }}</span>
                        @endif
                        @if ($editableDocs->isNotEmpty())
                            <button class="mr-btn-submit" type="submit">Kirim Revisi (Tandai Sudah Diperbaiki)</button>
                        @endif
                    </div>
                </section>

                {{-- Open Document Columns for Revision --}}
                <section class="mr-card">
                    <header class="mr-card-head">
                        <div>
                            <h2>Kolom Dokumen Terbuka untuk Perbaikan ({{ $editableDocs->count() }} Item)</h2>
                            <p>Upload file baru otomatis berlabel <strong>Sudah Diperbaiki</strong></p>
                        </div>
                    </header>

                    @if ($editableDocs->isEmpty())
                        <div class="member-empty-state">
                            <strong>Semua dokumen pada pengajuan ini sudah valid</strong>
                            <p>Tidak ada kolom berkas yang terbuka untuk diunggah ulang.</p>
                        </div>
                    @else
                        <div class="mr-revision-list">
                            @foreach ($editableDocs as $document)
                                @php
                                    $inputId = 'mr-file-'.$submission->id.'-'.$document->requirement_master_id;
                                    $docTypeLabel = ($document->requirementMaster?->tipe === 'umum' || $document->requirementMaster?->category_id === null)
                                        ? 'Syarat Umum'
                                        : 'Syarat Khusus · '.$categoryLabel.' '.$submission->tahun_anggaran;
                                    $oldFileUrl = $document->file_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($document->file_path) : null;
                                    $oldFileName = $document->file_path ? basename($document->file_path) : 'Belum ada file';
                                    $oldFileDate = $document->updated_at?->format('d M Y') ?? $submission->submitted_at?->format('d M Y');
                                @endphp

                                <article class="mr-revision-item" data-mr-item>
                                    <div class="mr-revision-info">
                                        <span class="mr-pill mr-pill-amber">{{ $document->status_dokumen === 'revisi' ? 'Perlu Perbaikan' : 'Perlu Klarifikasi' }}</span>
                                        <span class="mr-doc-meta">{{ $docTypeLabel }}</span>
                                        <h3>{{ $document->requirementMaster?->nama_dokumen ?? 'Dokumen Persyaratan' }}</h3>

                                        <div class="mr-verifier-note">
                                            <strong>Catatan Verifikator:</strong>
                                            &ldquo;{{ $document->catatan_verifikator ?: 'Periksa kembali dokumen dan unggah berkas perbaikan dengan resolusi jelas.' }}&rdquo;
                                        </div>

                                        <div class="mr-old-file">
                                            File sebelumnya:<br>
                                            <span>{{ $oldFileName }}</span>
                                            @if ($oldFileDate)
                                                ({{ $oldFileDate }})
                                            @endif
                                        </div>
                                    </div>

                                    <div class="mr-dropzone" data-mr-dropzone>
                                        <input
                                            id="{{ $inputId }}"
                                            class="mr-file-input"
                                            type="file"
                                            name="documents[{{ $document->requirement_master_id }}]"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            required
                                            data-mr-file-input
                                        >

                                        <label class="mr-dropzone-empty" for="{{ $inputId }}" data-mr-empty>
                                            <span class="mr-upload-icon" aria-hidden="true">↑</span>
                                            <strong>Unggah Ulang Berkas Perbaikan</strong>
                                            <small>PDF / JPG / PNG · Maks. 5 MB</small>
                                        </label>

                                        <div class="mr-dropzone-filled" data-mr-filled hidden>
                                            <span class="mr-pill mr-pill-green">✓ Sudah Diperbaiki</span>
                                            <strong class="mr-selected-name" data-mr-filename>—</strong>
                                            <div class="mr-filled-actions">
                                                @if ($oldFileUrl)
                                                    <a class="mr-btn-mini" href="{{ $oldFileUrl }}" target="_blank" rel="noopener">Lihat File Lama</a>
                                                @endif
                                                <label class="mr-btn-mini" for="{{ $inputId }}">Ganti File</label>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            </form>

            {{-- Valid & Locked Documents Grid --}}
            <section class="mr-card">
                <header class="mr-card-head mr-card-head-row">
                    <h2>Dokumen Terverifikasi Valid &amp; Terkunci (Tidak Dapat Diubah)</h2>
                    <span class="mr-pill mr-pill-green">Terkunci Permanen</span>
                </header>

                @if ($lockedDocs->isNotEmpty())
                    <div class="mr-locked-grid">
                        @foreach ($lockedDocs as $doc)
                            <div class="mr-locked-item" title="{{ $doc->requirementMaster?->nama_dokumen ?? 'Dokumen persyaratan' }}">
                                <div class="mr-locked-name">
                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 11V8a4 4 0 0 1 8 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                    <span>{{ $doc->requirementMaster?->nama_dokumen ?? 'Dokumen persyaratan' }}</span>
                                </div>
                                <span class="mr-pill mr-pill-green">Valid</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p style="margin:0;color:#668193;font-size:13px;">Belum ada dokumen berstatus Valid &amp; Terkunci.</p>
                @endif
            </section>
        @endforeach
    @else
        <section class="member-banner member-banner-info">
            <span class="member-banner-icon">i</span>
            <div>
                <strong>Tidak ada revisi aktif</strong>
                <p>Jika verifikator meminta perbaikan, kolom unggah ulang dan catatannya akan muncul di sini.</p>
            </div>
        </section>
    @endif

    {{-- History Across Fiscal Years --}}
    <section class="mr-card">
        <header class="mr-card-head mr-card-head-row">
            <h2>Riwayat Pengajuan Lintas Tahun Anggaran</h2>
            <span class="mr-pill mr-pill-gray">{{ $submissions->count() }} Pengajuan</span>
        </header>

        @if ($submissions->isNotEmpty())
            <div class="member-table-wrap">
                <table class="member-table">
                    <thead>
                        <tr>
                            <th>Nomor Registrasi</th>
                            <th>Kategori</th>
                            <th>Tahun</th>
                            <th>Revisi</th>
                            <th>Status</th>
                            <th>Dokumen</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($submissions as $submission)
                            <tr>
                                <td><span style="font-family:ui-monospace,monospace;font-weight:700;color:#0b3a53;">{{ $submission->nomor_registrasi }}</span></td>
                                <td>{{ $submission->category?->name ?? $portal['name'] }}</td>
                                <td>{{ $submission->tahun_anggaran }}</td>
                                <td>{{ $submission->jumlah_revisi }}x</td>
                                <td>
                                    <span class="mr-pill {{ $submission->status === 'revisi' ? 'mr-pill-amber' : ($submission->status === 'diterima' ? 'mr-pill-green' : 'mr-pill-blue') }}">
                                        {{ str($submission->status)->headline() }}
                                    </span>
                                </td>
                                <td>{{ $submission->documents->count() }}</td>
                                <td>{{ $submission->submitted_at?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="member-empty-state">
                <strong>Riwayat masih kosong</strong>
                <p>Belum ada pengajuan yang dikirim dari akun ini.</p>
            </div>
        @endif
    </section>

    <script>
        document.querySelectorAll('[data-mr-file-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const zone = input.closest('[data-mr-dropzone]');
                if (!zone) return;
                const emptyBox = zone.querySelector('[data-mr-empty]');
                const filledBox = zone.querySelector('[data-mr-filled]');
                const nameEl = zone.querySelector('[data-mr-filename]');

                if (input.files && input.files.length > 0) {
                    const file = input.files[0];
                    const sizeLabel = file.size >= 1048576
                        ? (file.size / 1048576).toFixed(1) + ' MB'
                        : Math.max(1, Math.round(file.size / 1024)) + ' KB';
                    nameEl.textContent = `${file.name} (${sizeLabel})`;
                    emptyBox.hidden = true;
                    filledBox.hidden = false;
                    zone.classList.add('is-filled');
                } else {
                    emptyBox.hidden = false;
                    filledBox.hidden = true;
                    zone.classList.remove('is-filled');
                }
            });
        });
    </script>
@endsection
