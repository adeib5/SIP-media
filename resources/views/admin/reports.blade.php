@extends('layouts.admin')

@section('title', 'Laporan & Ekspor')
@section('active-nav', 'reports')
@section('page-title', 'Laporan')

@section('topbar-actions')
    <a class="admin-btn-outline" href="{{ route('admin.reports.export', ['type' => 'pendaftar', 'year' => $selectedYear, 'month' => $month]) }}">↓ Excel (.xlsx)</a>
    <button class="admin-btn-primary" type="button" onclick="window.print()">↓ Ekspor PDF</button>
@endsection

@section('admin-content')
    <form class="admin-filter-card" method="GET" action="{{ route('admin.reports.page') }}">
        <select class="admin-select admin-filter-select" name="year" aria-label="Tahun anggaran">
            @foreach ($availableYears as $y)
                <option value="{{ $y }}" @selected($selectedYear === (int) $y)>Tahun Anggaran: TA {{ $y }}</option>
            @endforeach
        </select>
        <select class="admin-select admin-filter-select" name="month" aria-label="Bulan laporan">
            @for ($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" @selected($month === $m)>Bulan: {{ \Carbon\Carbon::create($selectedYear, $m, 1)->locale('id')->translatedFormat('F Y') }}</option>
            @endfor
        </select>
        <select class="admin-select admin-filter-select" name="category" aria-label="Kategori media">
            <option value="">Semua Kategori (5)</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->slug }}" @selected($categorySlug === $cat->slug)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select class="admin-select admin-filter-select" name="status" aria-label="Status">
            <option value="">Status: Semua</option>
            <option value="diterima" @selected($statusFilter === 'diterima')>Memenuhi Kriteria</option>
            <option value="revisi" @selected($statusFilter === 'revisi')>Revisi</option>
            <option value="menunggu" @selected($statusFilter === 'menunggu')>Menunggu</option>
        </select>
        <div class="admin-search-wrap" style="flex:1 1 200px;">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <input class="admin-input" type="search" name="q" value="{{ $search }}" placeholder="Nama perusahaan / nomor MOU...">
        </div>
        <button class="admin-btn-primary" type="submit">Filter</button>
    </form>

    <section class="admin-report-cards-grid" aria-label="Jenis laporan tersedia">
        <article class="admin-report-card">
            <div>
                <div class="admin-report-card-top">
                    <span class="admin-kpi-icon is-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20H6zM14 3.5v4h4M9 12h6m-6 4h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <span class="admin-pill admin-pill-neutral">PDF · Excel</span>
                </div>
                <h3>Rekap Pendaftar &amp; Verifikasi</h3>
                <p>{{ $totalSubmissions }} pengajuan TA {{ $selectedYear }} lengkap dengan status revisi &amp; tanggal verifikasi.</p>
            </div>
            <div class="admin-report-card-actions">
                <a class="admin-btn-outline admin-btn-sm" href="{{ route('admin.reports.export', ['type' => 'pendaftar', 'year' => $selectedYear, 'month' => $month]) }}">Excel</a>
                <button class="admin-btn-primary admin-btn-sm" type="button" onclick="window.print()">PDF</button>
            </div>
        </article>

        <article class="admin-report-card">
            <div>
                <div class="admin-report-card-top">
                    <span class="admin-kpi-icon is-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20H6zM14 3.5v4h4M9 12h6m-6 4h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <span class="admin-pill admin-pill-neutral">PDF · Excel</span>
                </div>
                <h3>Media Terverifikasi (Memenuhi)</h3>
                <p>{{ $acceptedCount }} media telah mendapat rekomendasi &amp; keputusan akhir Memenuhi Kriteria.</p>
            </div>
            <div class="admin-report-card-actions">
                <a class="admin-btn-outline admin-btn-sm" href="{{ route('admin.reports.export', ['type' => 'terverifikasi', 'year' => $selectedYear, 'month' => $month]) }}">Excel</a>
                <button class="admin-btn-primary admin-btn-sm" type="button" onclick="window.print()">PDF</button>
            </div>
        </article>

        <article class="admin-report-card">
            <div>
                <div class="admin-report-card-top">
                    <span class="admin-kpi-icon is-teal" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20H6zM14 3.5v4h4M9 12h6m-6 4h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <span class="admin-pill admin-pill-neutral">PDF · Excel</span>
                </div>
                <h3>Rekap Bukti Tayang Bulanan</h3>
                <p>Capaian berita per mitra, validasi tautan &amp; catatan evaluasi {{ $monthLabel }}.</p>
            </div>
            <div class="admin-report-card-actions">
                <a class="admin-btn-outline admin-btn-sm" href="{{ route('admin.reports.export', ['type' => 'bukti_tayang', 'year' => $selectedYear, 'month' => $month]) }}">Excel</a>
                <button class="admin-btn-primary admin-btn-sm" type="button" onclick="window.print()">PDF</button>
            </div>
        </article>

        <article class="admin-report-card">
            <div>
                <div class="admin-report-card-top">
                    <span class="admin-kpi-icon is-amber" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20H6zM14 3.5v4h4M9 12h6m-6 4h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <span class="admin-pill admin-pill-neutral">PDF · Excel</span>
                </div>
                <h3>Rekap Daftar MOU &amp; Kontrak</h3>
                <p>Nomor MOU, masa berlaku, status induk (Pending/Berjalan/Selesai) &amp; INAPROC.</p>
            </div>
            <div class="admin-report-card-actions">
                <a class="admin-btn-outline admin-btn-sm" href="{{ route('admin.reports.export', ['type' => 'mou', 'year' => $selectedYear, 'month' => $month]) }}">Excel</a>
                <button class="admin-btn-primary admin-btn-sm" type="button" onclick="window.print()">PDF</button>
            </div>
        </article>
    </section>

    <section class="admin-grid-reports">
        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Pratinjau Rekapitulasi Laporan ({{ $monthLabel }})</h2>
                    <p>Terhubung otomatis ke tabel submissions, partnerships &amp; monthly_reports</p>
                </div>
                <span class="admin-pill admin-pill-success">✓ Siap Ekspor</span>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Kategori Media</th>
                            <th>Daftar</th>
                            <th>Memenuhi</th>
                            <th>Revisi</th>
                            <th>MOU Aktif</th>
                            <th>Capaian Tayang</th>
                            <th>Kepatuhan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($previewRows as $row)
                            <tr>
                                <td><span class="admin-cat-badge admin-cat-{{ $row['key'] }}">{{ $row['short'] }}</span></td>
                                <td><strong>{{ $row['daftar'] }}</strong></td>
                                <td>{{ $row['memenuhi'] }}</td>
                                <td>{{ $row['revisi'] }}</td>
                                <td>{{ $row['mou_aktif'] }}</td>
                                <td>{{ $row['actual_reports'] }} / {{ $row['target_reports'] }}</td>
                                <td class="{{ $row['compliance'] >= 80 ? 'admin-compliance-good' : 'admin-compliance-warn' }}">{{ $row['compliance'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>TOTAL TA {{ $selectedYear }}</td>
                            <td>{{ $totals['daftar'] }}</td>
                            <td>{{ $totals['memenuhi'] }}</td>
                            <td>{{ $totals['revisi'] }}</td>
                            <td>{{ $totals['mou_aktif'] }}</td>
                            <td>{{ $totals['actual_reports'] }} / {{ $totals['target_reports'] }}</td>
                            <td class="{{ $totals['compliance'] >= 80 ? 'admin-compliance-good' : 'admin-compliance-warn' }}">{{ $totals['compliance'] }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </article>

        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Riwayat Ekspor Terbaru</h2>
                </div>
            </div>

            <div class="admin-export-list">
                @forelse ($exportLogs as $log)
                    <div class="admin-export-item">
                        <div>
                            <strong>{{ $log->properties['filename'] ?? 'Laporan_SIP_MEDIA.csv' }}</strong>
                            <small>{{ $log->causer?->name ?? 'Admin' }} · {{ $log->created_at?->format('d M Y') }}</small>
                        </div>
                        <span class="admin-pill admin-pill-success">CSV / XLSX</span>
                    </div>
                @empty
                    <div class="admin-empty">Belum ada riwayat ekspor. Klik tombol <strong>Excel</strong> pada salah satu kartu laporan di atas untuk mengunduh &amp; mencatat riwayat.</div>
                @endforelse
            </div>
        </article>
    </section>
@endsection
