@extends('layouts.pendaftar')

@section('title', $portalSlug === 'streaming' ? 'Dashboard Streaming' : 'Dashboard '.$portal['name'])
@section('active-nav', 'dashboard')
@section('page-title', $portalSlug === 'streaming' ? 'Dashboard Streaming' : 'Dashboard '.$portal['name'])
@section('page-subtitle', 'Ringkasan status pengajuan, dokumen, dan kerja sama media Anda.')

@section('portal-content')
    @php
        $partnership = $latestSubmission?->partnership;
        $isPartnershipActive = $partnership?->status_kerjasama === 'berjalan';
        $currentPhase = $isPartnershipActive
            ? 4
            : ($partnership !== null ? 3 : ($latestSubmission !== null ? 2 : 0));
        $requirementCount = count($dashboardRequirements);
    @endphp

    <div class="member-dashboard">
        @if ($isPartnershipActive)
            <section class="member-banner member-banner-success">
                <span class="member-banner-icon" aria-hidden="true">✓</span>
                <div>
                    <strong>Mitra Aktif — {{ $partnership->nomor_mou ? 'MOU '.$partnership->nomor_mou : 'Kerja Sama' }} Berjalan</strong>
                    <p>{{ $dashboardValidDocumentCount }} dari {{ $requirementCount }} persyaratan khusus berstatus valid. Bukti tayang bulan ini: {{ $dashboardMonthlyReportCount }} laporan. Target: {{ $portal['qualification'][2]['value'] }}.</p>
                </div>
                <a class="member-button member-button-primary" href="{{ route('pendaftar.agenda.page') }}">Kelola Bukti Tayang →</a>
            </section>
        @elseif ($latestSubmission?->status === 'revisi')
            <section class="member-banner member-banner-warning">
                <span class="member-banner-icon" aria-hidden="true">!</span>
                <div>
                    <strong>Perlu perbaikan — dokumen pengajuan dikembalikan</strong>
                    <p>Pengajuan {{ $latestSubmission->nomor_registrasi }} memiliki catatan revisi. Tinjau dokumen dan batas revisi sebelum mengirim ulang.</p>
                </div>
                <a class="member-button member-button-warning" href="{{ route('pendaftar.repairs.page') }}">Tinjau Revisi →</a>
            </section>
        @elseif ($latestSubmission !== null)
            <section class="member-banner member-banner-info">
                <span class="member-banner-icon" aria-hidden="true">i</span>
                <div>
                    <strong>Pengajuan {{ str($latestSubmission->status)->headline() }} — {{ $latestSubmission->nomor_registrasi }}</strong>
                    <p>Dokumen sedang mengikuti proses pemeriksaan. Status terbaru ditampilkan pada Checklist Persyaratan Khusus dan riwayat pengajuan.</p>
                </div>
                <a class="member-button member-button-outline" href="{{ route('pendaftar.repairs.page') }}">Tinjau Riwayat →</a>
            </section>
        @else
            <section class="member-banner member-banner-info">
                <span class="member-banner-icon" aria-hidden="true">i</span>
                <div>
                    <strong>Belum ada pengajuan kerja sama</strong>
                    <p>Lengkapi dokumen persyaratan khusus {{ $portal['name'] }} melalui wizard pengajuan.</p>
                </div>
                <a class="member-button member-button-primary" href="{{ route('pendaftar.submissions.page') }}">Buka Wizard Pengajuan →</a>
            </section>
        @endif

        <section class="member-stat-grid" aria-label="Ringkasan akun dan pengajuan">
            <article class="member-stat-card">
                <span>Status Pengajuan TA {{ now()->year }}</span>
                <strong>{{ $isPartnershipActive ? 'Berjalan (Mitra Aktif)' : ($latestSubmission ? str($latestSubmission->status)->headline() : 'Belum diajukan') }}</strong>
                <small>{{ $latestSubmission?->nomor_registrasi ?? 'Mulai dari wizard pengajuan' }}</small>
                <span class="member-dashboard-stat-icon" aria-hidden="true">↗</span>
            </article>
            <article class="member-stat-card">
                <span>Kelengkapan Berkas</span>
                <strong>{{ $dashboardUploadedRequiredDocumentCount }} / {{ $dashboardRequiredDocumentCount }}</strong>
                <small>Berkas wajib tersimpan</small>
                <span class="member-dashboard-stat-icon is-success" aria-hidden="true">▤</span>
            </article>
            <article class="member-stat-card">
                <span>Tenggat / Jadwal Aktif</span>
                <strong>
                    @if ($dashboardDeadlineDays === null)
                        —
                    @elseif ($dashboardDeadlineDays > 0)
                        {{ $dashboardDeadlineDays }} Hari
                    @elseif ($dashboardDeadlineDays === 0)
                        Hari ini
                    @else
                        Terlambat {{ abs($dashboardDeadlineDays) }} Hari
                    @endif
                </strong>
                <small>{{ $dashboardDeadlineDate ? $dashboardDeadlineLabel.' · '.$dashboardDeadlineDate->format('d M Y') : 'Belum ada tenggat aktif' }}</small>
                <span class="member-dashboard-stat-icon is-warning" aria-hidden="true">◷</span>
            </article>
            <article class="member-stat-card">
                <span>Status Kemitraan / MOU</span>
                <strong>{{ $partnership ? str($partnership->status_kerjasama)->headline() : 'Belum aktif' }}</strong>
                <small>{{ $partnership?->nomor_mou ?? 'Menunggu persetujuan dan nomor MOU' }}</small>
                <span class="member-dashboard-stat-icon" aria-hidden="true">▣</span>
            </article>
        </section>

        <section class="member-card member-dashboard-phase-card" aria-label="Tahapan kerja sama">
            <ol class="member-dashboard-phases">
                <li class="{{ $currentPhase > 1 ? 'is-complete' : '' }} {{ $currentPhase === 1 ? 'is-current' : '' }}">
                    <span>{{ $currentPhase > 1 ? '✓' : '1' }}</span>
                    <div><strong>Fase 1 · Diajukan</strong><small>{{ $latestSubmission?->submitted_at?->format('d M Y') ?? 'Mulai dari wizard pengajuan' }}{{ $latestSubmission ? ' · '.$portal['name'] : '' }}</small></div>
                </li>
                <li class="{{ $currentPhase > 2 ? 'is-complete' : '' }} {{ $currentPhase === 2 ? 'is-current' : '' }}">
                    <span>{{ $currentPhase > 2 ? '✓' : '2' }}</span>
                    <div>
                        <strong>Fase 2 · {{ $latestSubmission?->status === 'revisi' ? 'Perlu Perbaikan' : 'Verifikasi Berkas' }}</strong>
                        <small>{{ $latestSubmission ? $dashboardUploadedRequiredDocumentCount.'/'.$dashboardRequiredDocumentCount.' berkas wajib tersimpan' : 'Menunggu pengajuan dikirim' }}</small>
                    </div>
                </li>
                <li class="{{ $currentPhase > 3 ? 'is-complete' : '' }} {{ $currentPhase === 3 ? 'is-current' : '' }}">
                    <span>{{ $currentPhase > 3 ? '✓' : '3' }}</span>
                    <div><strong>Fase 3 · Approval &amp; MOU</strong><small>{{ $partnership ? ($partnership->nomor_mou ?? 'MOU menunggu pencatatan') : 'Menunggu persetujuan pengajuan' }}</small></div>
                </li>
                <li class="{{ $currentPhase === 4 ? 'is-complete is-current' : '' }}">
                    <span>{{ $currentPhase === 4 ? '✓' : '4' }}</span>
                    <div><strong>Fase 4 · Mitra Aktif</strong><small>{{ $isPartnershipActive ? 'Akses Agenda & Laporan' : 'Menunggu MOU berjalan' }}</small></div>
                </li>
            </ol>
        </section>

        <section class="member-card member-dashboard-checklist">
            <div class="member-card-heading">
                <div>
                    <h2>Checklist Persyaratan Khusus — {{ $portal['name'] }}</h2>
                    <p>Status dokumen mengikuti hasil pemeriksaan verifikator.</p>
                </div>
                <a class="member-button member-button-outline" href="{{ route('pendaftar.submissions.page') }}">Buka Wizard Pengajuan</a>
            </div>
            <div class="member-table-wrap">
                <table class="member-table member-dashboard-checklist-table">
                    <thead>
                        <tr><th>Kode</th><th>Dokumen Persyaratan</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($dashboardRequirements as $requirement)
                            <tr>
                                <td><span class="member-dashboard-code">{{ $requirement['code'] ?: '—' }}</span></td>
                                <td>
                                    <strong>{{ $requirement['title'] }}</strong>
                                    <small>{{ $requirement['status_detail'] }}</small>
                                </td>
                                <td><span class="member-status {{ $requirement['status_class'] }}">{{ $requirement['status_label'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="member-dashboard-checklist-footer">
                <p>Menampilkan {{ $requirementCount }} persyaratan khusus {{ $portal['name'] }}.</p>
                <a class="member-button member-button-outline" href="{{ route('pendaftar.repairs.page') }}">Tinjau Revisi &amp; Riwayat</a>
            </div>
        </section>
    </div>
@endsection
