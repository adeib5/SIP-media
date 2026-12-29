@extends('layouts.pendaftar')

@section('title', 'Konfirmasi Pengajuan')
@section('active-nav', 'submissions')
@section('page-title', 'Konfirmasi Pengajuan')
@section('page-subtitle', 'Ringkasan berkas dan nomor registrasi pengajuan Anda.')

@section('portal-content')
    @if ($latestSubmission)
        <section class="member-banner member-banner-success">
            <span class="member-banner-icon">✓</span>
            <div><strong>Pengajuan tercatat</strong><p>Nomor registrasi dan status berikut berasal dari pengajuan terakhir yang tersimpan.</p></div>
            <span class="member-status">{{ str($latestSubmission->status)->headline() }}</span>
        </section>
        <section class="member-card">
            <div class="member-card-heading"><div><h2>{{ $latestSubmission->nomor_registrasi }}</h2><p>{{ $latestSubmission->category?->name ?? $portal['name'] }} · TA {{ $latestSubmission->tahun_anggaran }}</p></div><span class="member-chip">{{ $latestSubmission->submitted_at?->format('d M Y · H:i') ?? '—' }}</span></div>
            <div class="member-table-wrap"><table class="member-table"><thead><tr><th>Dokumen</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
                @forelse ($latestSubmission->documents as $document)
                    <tr><td>{{ $document->requirementMaster?->nama_dokumen ?? 'Dokumen persyaratan' }}</td><td><span class="member-status">{{ str($document->status_dokumen)->headline() }}</span></td><td>{{ $document->alasan_tidak_berlaku ? 'Diajukan tidak berlaku: '.$document->alasan_tidak_berlaku : ($document->catatan_verifikator ?? 'Belum ada catatan.') }}</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada dokumen pada pengajuan ini.</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    @else
        <section class="member-card">
            <div class="member-empty-state"><span>✓</span><strong>Belum ada pengajuan untuk dikonfirmasi</strong><p>Setelah pengiriman pengajuan diaktifkan dan berkas tersimpan, ringkasan konfirmasi akan tampil di sini.</p><a class="member-button member-button-primary" href="{{ route('pendaftar.submissions.page') }}">Kembali ke persyaratan →</a></div>
        </section>
    @endif
    <div class="member-form-footer"><a class="member-button member-button-outline" href="{{ route('pendaftar.dashboard') }}">Kembali ke dashboard</a><a class="member-button member-button-outline" href="{{ route('pendaftar.repairs.page') }}">Lihat riwayat</a></div>
@endsection
