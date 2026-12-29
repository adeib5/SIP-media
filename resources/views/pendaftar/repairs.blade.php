@extends('layouts.pendaftar')

@section('title', 'Perbaikan & Riwayat')
@section('active-nav', 'repairs')
@section('page-title', 'Perbaikan Dokumen & Riwayat Pengajuan')
@section('page-subtitle', 'Pantau status verifikasi, catatan perbaikan, dan pengajuan lintas tahun.')

@section('page-actions')
    <a class="member-button member-button-primary" href="{{ route('pendaftar.submissions.page') }}">Buka Pengajuan →</a>
@endsection

@section('portal-content')
    @php($revisions = $submissions->where('status', 'revisi'))
    @if ($revisions->isNotEmpty())
        @foreach ($revisions as $submission)
            <section class="member-card">
                <div class="member-card-heading"><div><span class="member-section-kicker">{{ $submission->nomor_registrasi }}</span><h2>Dokumen yang memerlukan perbaikan</h2><p>TA {{ $submission->tahun_anggaran }} · Revisi ke-{{ $submission->jumlah_revisi }}</p></div><span class="member-status member-status-warning">Perlu perbaikan</span></div>
                <div class="member-document-list">
                    @foreach ($submission->documents as $document)
                        <article class="member-document-row">
                            <div><strong>{{ $document->requirementMaster?->nama_dokumen ?? 'Dokumen persyaratan' }}</strong><p>{{ $document->catatan_verifikator ?? 'Periksa kembali dokumen dan unggah perbaikan.' }}</p></div>
                            <span class="member-status">{{ str($document->status_dokumen)->headline() }}</span>
                        </article>
                    @endforeach
                </div>
                <p class="member-note">Pengiriman berkas revisi dari halaman ini belum diaktifkan.</p>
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
                    <tr><td>{{ $submission->nomor_registrasi }}</td><td>{{ $submission->tahun_anggaran }}</td><td><span class="member-status">{{ str($submission->status)->headline() }}</span></td><td>{{ $submission->documents->count() }}</td><td>{{ $submission->submitted_at?->format('d M Y') ?? '—' }}</td></tr>
                @endforeach
            </tbody></table></div>
        @else
            <div class="member-empty-state"><strong>Riwayat masih kosong</strong><p>Belum ada pengajuan yang dikirim dari akun ini.</p></div>
        @endif
    </section>
@endsection
