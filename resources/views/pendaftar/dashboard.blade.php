@extends('layouts.pendaftar')

@section('title', $portalSlug === 'streaming' ? 'Dashboard Streaming' : 'Dashboard '.$portal['name'])
@section('active-nav', 'dashboard')
@section('page-title', $portalSlug === 'streaming' ? 'Dashboard Streaming' : 'Dashboard '.$portal['name'])
@section('page-subtitle', 'Ringkasan status pengajuan, dokumen, dan kerja sama media Anda.')

@section('portal-content')
    @php
        $partnership = $latestSubmission?->partnership;
        $isPartnershipActive = $partnership?->status_kerjasama === 'berjalan' && $latestSubmission?->status === 'diterima';
        $currentPhase = $isPartnershipActive
            ? 4
            : ($partnership !== null ? 3 : ($latestSubmission !== null ? 2 : 0));
        $requirementCount = count($dashboardRequirements);
        $revisionDocsCount = $latestSubmission?->documents->where('status_dokumen', 'revisi')->count() ?? 0;
        $progressPercent = $dashboardRequiredDocumentCount > 0
            ? min(100, (int) round(($dashboardUploadedRequiredDocumentCount / $dashboardRequiredDocumentCount) * 100))
            : 0;
        $statusLabel = $isPartnershipActive
            ? 'Mitra Aktif'
            : ($latestSubmission?->status === 'revisi'
                ? 'Perlu Perbaikan'
                : ($latestSubmission ? str($latestSubmission->status)->headline()->toString() : 'Belum Diajukan'));
        $statusTone = $isPartnershipActive
            ? 'is-green'
            : ($latestSubmission?->status === 'revisi' ? 'is-amber' : 'is-blue');
    @endphp

    <div class="md-wrap">
        {{-- Top Alert Banner --}}
        @if ($isPartnershipActive)
            <section class="md-alert is-success">
                <div class="md-alert-left">
                    <span class="md-alert-icon" aria-hidden="true">✓</span>
                    <div>
                        <strong>Mitra Aktif — {{ $partnership->nomor_mou ? 'MOU '.$partnership->nomor_mou : 'Kerja Sama' }} Berjalan</strong>
                        <p>{{ $dashboardValidDocumentCount }} dari {{ $requirementCount }} persyaratan khusus berstatus valid. Bukti tayang bulan ini: {{ $dashboardMonthlyReportCount }} laporan. Target: {{ $portal['qualification'][2]['value'] }}.</p>
                    </div>
                </div>
                <a class="md-btn-primary" href="{{ route('pendaftar.agenda.page') }}">Kelola Bukti Tayang →</a>
            </section>
        @elseif ($latestSubmission?->status === 'revisi')
            <section class="md-alert is-warning">
                <div class="md-alert-left">
                    <span class="md-alert-icon" aria-hidden="true">⚠</span>
                    <div>
                        <strong>Tindakan Diperlukan — Perlu Perbaikan ({{ $revisionDocsCount }} Dokumen Dibuka)</strong>
                        <p>
                            Pengajuan {{ $latestSubmission->nomor_registrasi }} memerlukan perbaikan dokumen. Berkas Valid terkunci otomatis.
                            @if ($dashboardDeadlineDate)
                                Tenggat: {{ $dashboardDeadlineDate->format('d M Y') }}
                                @if ($dashboardDeadlineDays !== null)
                                    ({{ $dashboardDeadlineDays >= 0 ? 'tersisa '.$dashboardDeadlineDays.' Hari' : 'lewat '.abs($dashboardDeadlineDays).' Hari' }}).
                                @endif
                            @endif
                        </p>
                    </div>
                </div>
                <a class="md-btn-primary" href="{{ route('pendaftar.repairs.page') }}">Perbaiki Sekarang →</a>
            </section>
        @elseif ($latestSubmission !== null)
            <section class="md-alert is-info">
                <div class="md-alert-left">
                    <span class="md-alert-icon" aria-hidden="true">i</span>
                    <div>
                        <strong>Pengajuan {{ str($latestSubmission->status)->headline() }} — {{ $latestSubmission->nomor_registrasi }}</strong>
                        <p>Dokumen sedang mengikuti proses pemeriksaan verifikator. Status terbaru ditampilkan pada Checklist Persyaratan Khusus di bawah.</p>
                    </div>
                </div>
                <a class="md-btn-primary" href="{{ route('pendaftar.submissions.page') }}">Lihat Status →</a>
            </section>
        @else
            <section class="md-alert is-info">
                <div class="md-alert-left">
                    <span class="md-alert-icon" aria-hidden="true">i</span>
                    <div>
                        <strong>Belum ada pengajuan kerja sama</strong>
                        <p>Lengkapi dokumen persyaratan umum dan khusus {{ $portal['name'] }} melalui wizard pengajuan.</p>
                    </div>
                </div>
                <a class="md-btn-primary" href="{{ route('pendaftar.submissions.page') }}">Buka Wizard Pengajuan →</a>
            </section>
        @endif

        {{-- 4 KPI Cards --}}
        <section class="md-kpi-grid" aria-label="Ringkasan akun dan pengajuan">
            <article class="md-kpi-card">
                <div class="md-kpi-top">
                    <span>Status Pengajuan TA {{ now()->year }}</span>
                    <span class="md-kpi-icon is-amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M20 7v5h-5M4 17v-5h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.2 9a6.5 6.5 0 0 1 11-2L20 12M4 12l2.8 5a6.5 6.5 0 0 0 11-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                </div>
                <strong class="md-kpi-val {{ $statusTone }}">{{ $statusLabel }}</strong>
                <small>{{ $latestSubmission ? $latestSubmission->nomor_registrasi.' · Rev. ke-'.$latestSubmission->jumlah_revisi : 'Mulai dari wizard pengajuan' }}</small>
            </article>

            <article class="md-kpi-card">
                <div class="md-kpi-top">
                    <span>Kelengkapan Berkas</span>
                    <span class="md-kpi-icon is-green" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20H6zM14 3.5v4h4M9 12h6m-6 4h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </div>
                <strong class="md-kpi-val is-num">{{ $dashboardUploadedRequiredDocumentCount }} / {{ $dashboardRequiredDocumentCount }}</strong>
                <div class="md-progress-track">
                    <div class="md-progress-fill" style="width: {{ $progressPercent }}%"></div>
                </div>
            </article>

            <article class="md-kpi-card">
                <div class="md-kpi-top">
                    <span>Tenggat / Jadwal Aktif</span>
                    <span class="md-kpi-icon is-pink" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.8"/><path d="M12 7.5V12l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                </div>
                <strong class="md-kpi-val {{ $dashboardDeadlineDays !== null ? 'is-amber' : '' }}">
                    @if ($dashboardDeadlineDays === null)
                        —
                    @elseif ($dashboardDeadlineDays > 0)
                        {{ $dashboardDeadlineDays }} Hari
                    @elseif ($dashboardDeadlineDays === 0)
                        Hari Ini
                    @else
                        Lewat {{ abs($dashboardDeadlineDays) }} Hari
                    @endif
                </strong>
                <small>{{ $dashboardDeadlineDate ? $dashboardDeadlineDate->format('d M Y') : 'Belum ada tenggat aktif' }}</small>
            </article>

            <article class="md-kpi-card">
                <div class="md-kpi-top">
                    <span>Status Kemitraan / MOU</span>
                    <span class="md-kpi-icon is-blue" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><rect x="5" y="11" width="14" height="9" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 11V8a4 4 0 0 1 8 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                </div>
                <strong class="md-kpi-val">{{ $isPartnershipActive ? 'Aktif' : ($partnership ? str($partnership->status_kerjasama)->headline() : 'Belum Aktif') }}</strong>
                <small>{{ $partnership?->nomor_mou ?? 'Menunggu TTD 3 Pihak' }}</small>
            </article>
        </section>

        {{-- 4-Phase Stepper --}}
        <section class="md-phase-card" aria-label="Tahapan kerja sama">
            <ol class="md-phases">
                <li class="{{ $currentPhase > 1 ? 'is-done' : ($currentPhase === 1 ? 'is-active' : '') }}">
                    <span class="md-phase-circle">{{ $currentPhase > 1 ? '✓' : '1' }}</span>
                    <div>
                        <strong>Fase 1 · Diajukan</strong>
                        <small>{{ $latestSubmission?->submitted_at?->format('d M Y') ?? 'Mulai pengajuan' }}{{ $latestSubmission ? ' · '.$portal['sidebar_name'] : '' }}</small>
                    </div>
                </li>
                <li class="{{ $currentPhase > 2 ? 'is-done' : ($currentPhase === 2 ? 'is-active' : '') }}">
                    <span class="md-phase-circle">{{ $currentPhase > 2 ? '✓' : '2' }}</span>
                    <div>
                        <strong>Fase 2 · {{ $latestSubmission?->status === 'revisi' ? 'Perlu Perbaikan' : 'Verifikasi Berkas' }}</strong>
                        <small>{{ $latestSubmission ? $dashboardUploadedRequiredDocumentCount.'/'.$dashboardRequiredDocumentCount.' berkas dicek' : 'Menunggu pengajuan' }}</small>
                    </div>
                </li>
                <li class="{{ $currentPhase > 3 ? 'is-done' : ($currentPhase === 3 ? 'is-active' : '') }}">
                    <span class="md-phase-circle">{{ $currentPhase > 3 ? '✓' : '3' }}</span>
                    <div>
                        <strong>Fase 3 · Approval &amp; MOU</strong>
                        <small>{{ $partnership ? ($partnership->nomor_mou ?? 'Proses TTD MOU') : 'Menunggu siap telaah' }}</small>
                    </div>
                </li>
                <li class="{{ $currentPhase === 4 ? 'is-done' : '' }}">
                    <span class="md-phase-circle">{{ $currentPhase === 4 ? '✓' : '4' }}</span>
                    <div>
                        <strong>Fase 4 · Mitra Aktif</strong>
                        <small>Akses Agenda &amp; Laporan</small>
                    </div>
                </li>
            </ol>
        </section>

        {{-- Checklist Persyaratan Khusus --}}
        <section class="md-card">
            <header class="md-card-head">
                <div>
                    <h2>Checklist Persyaratan Khusus — {{ $portal['name'] }}</h2>
                    <p>Sesuai dokumen SOP Diskominfo &amp; PRD SIP MEDIA ({{ now()->year }})</p>
                </div>
                <a class="md-btn-outline" href="{{ route('pendaftar.submissions.page') }}">Buka Wizard Pengajuan</a>
            </header>

            <div class="md-table-wrap">
                <table class="md-table">
                    <thead>
                        <tr>
                            <th style="width: 92px;">Kode</th>
                            <th>Dokumen Persyaratan</th>
                            <th style="width: 190px; text-align: right;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dashboardRequirements as $requirement)
                            @php
                                $pillClass = match (true) {
                                    $requirement['status_label'] === 'Valid · Terkunci' => 'is-green',
                                    str_contains($requirement['status_label'], 'Tidak Berlaku') => 'is-gray',
                                    $requirement['status_label'] === 'Perlu diperbaiki' => 'is-amber',
                                    $requirement['status_label'] === 'Menunggu verifikasi' => 'is-blue',
                                    default => 'is-amber',
                                };
                                $pillText = match (true) {
                                    $requirement['status_label'] === 'Valid · Terkunci' => '✓ Valid · Terkunci',
                                    str_contains($requirement['status_label'], 'Tidak Berlaku') => '– Tidak Berlaku',
                                    $requirement['status_label'] === 'Perlu diperbaiki' => '! Perlu Perbaikan',
                                    $requirement['status_label'] === 'Menunggu verifikasi' => '• Terunggah',
                                    default => $requirement['status_label'],
                                };
                            @endphp
                            <tr>
                                <td><span class="md-code">{{ $requirement['code'] ?: '—' }}</span></td>
                                <td>
                                    <strong class="md-doc-title">{{ $requirement['title'] }}</strong>
                                    <small class="md-doc-detail">
                                        @if ($requirement['document']?->file_path)
                                            {{ basename($requirement['document']->file_path) }}
                                        @else
                                            {{ $requirement['status_detail'] }}
                                        @endif
                                    </small>
                                </td>
                                <td style="text-align: right;">
                                    <span class="md-pill {{ $pillClass }}">{{ $pillText }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
