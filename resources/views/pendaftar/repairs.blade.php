@extends('layouts.pendaftar')

@section('title', 'Perbaikan & Riwayat')
@section('active-nav', 'repairs')
@section('page-title', 'Perbaikan Dokumen & Riwayat Pengajuan')
@section('page-subtitle', 'Pantau status verifikasi, catatan perbaikan, dan pengajuan lintas tahun.')

@section('page-actions')
    <a class="member-button member-button-primary" href="{{ route('pendaftar.submissions.page') }}">Buka Pengajuan →</a>
@endsection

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
                $otherDocs = $submission->documents->where('status_dokumen', '!=', 'revisi')->values();
                $editableDocs = $docsToRevise->isNotEmpty() ? $docsToRevise : $submission->documents->where('status_dokumen', '!=', 'valid')->values();
            @endphp

            <section class="member-card">
                <div class="member-card-heading">
                    <div>
                        <span class="member-section-kicker">{{ $submission->nomor_registrasi }}</span>
                        <h2>Dokumen yang memerlukan perbaikan</h2>
                        <p>
                            TA {{ $submission->tahun_anggaran }} · Revisi ke-{{ $submission->jumlah_revisi }}
                            @if ($submission->batas_revisi)
                                · Batas perbaikan: <strong>{{ $submission->batas_revisi->format('d M Y') }}</strong>
                            @endif
                        </p>
                    </div>
                    <span class="member-status member-status-warning">Perlu perbaikan</span>
                </div>

                @if ($submission->rekomendasi_verifikator)
                    <div class="member-banner member-banner-info" style="margin-bottom: 14px;">
                        <span class="member-banner-icon">i</span>
                        <div>
                            <strong>Catatan Verifikator</strong>
                            <p>{{ $submission->rekomendasi_verifikator }}</p>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('pendaftar.submissions.resubmit', ['id' => $submission->id]) }}" enctype="multipart/form-data">
                    @csrf

                    <div class="member-document-list">
                        @foreach ($editableDocs as $document)
                            <article class="member-document-row" style="border-color: #f3c86f; background: #fffdf5;">
                                <div>
                                    <strong>{{ $document->requirementMaster?->nama_dokumen ?? 'Dokumen persyaratan' }}</strong>
                                    <p style="color: #9a5b00; font-weight: 500;">
                                        {{ $document->catatan_verifikator ?? 'Periksa kembali dokumen dan unggah berkas perbaikan (PDF/JPG/PNG, maks. 5 MB).' }}
                                    </p>
                                    @if ($document->file_path)
                                        <p style="font-size: 12px; color: #647b8c; margin-top: 3px;">
                                            File sebelumnya: <code>{{ basename($document->file_path) }}</code>
                                        </p>
                                    @endif
                                </div>
                                <div class="member-document-upload-control">
                                    <span class="member-status member-status-warning">{{ str($document->status_dokumen)->headline() }}</span>
                                    <input
                                        type="file"
                                        name="documents[{{ $document->requirement_master_id }}]"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        required
                                    >
                                </div>
                            </article>
                        @endforeach

                        @foreach ($otherDocs->whereNotIn('id', $editableDocs->pluck('id')) as $document)
                            <article class="member-document-row">
                                <div>
                                    <strong>{{ $document->requirementMaster?->nama_dokumen ?? 'Dokumen persyaratan' }}</strong>
                                    <p>{{ $document->catatan_verifikator ?? 'Dokumen telah diperiksa dan tidak perlu diunggah ulang.' }}</p>
                                </div>
                                <span class="member-status {{ $document->status_dokumen === 'valid' ? 'member-status-success' : '' }}">
                                    {{ $document->status_dokumen === 'valid' ? 'Valid · Terkunci' : str($document->status_dokumen)->headline() }}
                                </span>
                            </article>
                        @endforeach
                    </div>

                    @if ($editableDocs->isNotEmpty())
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 16px; flex-wrap: wrap;">
                            <p class="member-note" style="margin: 0;">Format file: PDF, JPG, JPEG, atau PNG (maksimal 5 MB per berkas).</p>
                            <button class="member-button member-button-primary" type="submit">Kirim Ulang Dokumen Revisi →</button>
                        </div>
                    @endif
                </form>
            </section>
        @endforeach
    @else
        <section class="member-banner member-banner-info"><span class="member-banner-icon">i</span><div><strong>Tidak ada revisi aktif</strong><p>Jika verifikator meminta perbaikan, dokumen dan catatannya akan muncul di sini.</p></div></section>
    @endif

    <section class="member-card">
        <div class="member-card-heading"><div><h2>Riwayat Pengajuan</h2><p>Daftar status untuk setiap pengajuan akun ini.</p></div><span class="member-chip">{{ $submissions->count() }} pengajuan</span></div>
        @if ($submissions->isNotEmpty())
            <div class="member-table-wrap"><table class="member-table"><thead><tr><th>Nomor registrasi</th><th>Tahun</th><th>Status</th><th>Dokumen</th><th>Tanggal</th></tr></thead><tbody>
                @foreach ($submissions as $submission)
                    <tr><td>{{ $submission->nomor_registrasi }}</td><td>{{ $submission->tahun_anggaran }}</td><td><span class="member-status {{ $submission->status === 'revisi' ? 'member-status-warning' : ($submission->status === 'diterima' ? 'member-status-success' : '') }}">{{ str($submission->status)->headline() }}</span></td><td>{{ $submission->documents->count() }}</td><td>{{ $submission->submitted_at?->format('d M Y') ?? '—' }}</td></tr>
                @endforeach
            </tbody></table></div>
        @else
            <div class="member-empty-state"><strong>Riwayat masih kosong</strong><p>Belum ada pengajuan yang dikirim dari akun ini.</p></div>
        @endif
    </section>
@endsection
