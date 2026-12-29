@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('active-nav', 'dashboard')
@section('page-title', 'Dashboard Admin')

@section('admin-content')
    <section class="admin-kpi-grid" aria-label="Ringkasan KPI Admin">
        <article class="admin-kpi-card">
            <div class="admin-kpi-top">
                <span class="admin-kpi-label">Total Pendaftar Masuk</span>
                <span class="admin-kpi-icon is-blue" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><circle cx="9.5" cy="8.5" r="3" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 19.5c0-3 2.7-5 6-5s6 2 6 5M16 8.5a2.5 2.5 0 0 1 0 4.5M18 14.5c1.7.6 2.8 2.2 2.8 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="admin-kpi-value">{{ $totalSubmissions }}</div>
            <div class="admin-kpi-note">+{{ $weeklyCount }} minggu ini · 5 kategori TA {{ $selectedYear }}</div>
        </article>

        <article class="admin-kpi-card">
            <div class="admin-kpi-top">
                <span class="admin-kpi-label">Antrean Perlu Diperiksa</span>
                <span class="admin-kpi-icon is-teal" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20H6zM14 3.5v4h4M9 12h6m-6 4h4" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="admin-kpi-value">{{ $pendingQueueCount }}</div>
            <div class="admin-kpi-note">{{ $revisedResubmittedCount }} berlabel <strong>Sudah Diperbaiki</strong></div>
        </article>

        <article class="admin-kpi-card">
            <div class="admin-kpi-top">
                <span class="admin-kpi-label">Sedang Dalam Revisi</span>
                <span class="admin-kpi-icon is-amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M20 7v5h-5M4 17v-5h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.2 9a6.5 6.5 0 0 1 11-2L20 12M4 12l2.8 5a6.5 6.5 0 0 0 11-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="admin-kpi-value">{{ $inRevisionCount }}</div>
            <div class="admin-kpi-note">{{ $nearDeadlineCount }} mendekati batas waktu revisi</div>
        </article>

        <article class="admin-kpi-card">
            <div class="admin-kpi-top">
                <span class="admin-kpi-label">Siap Telaah Pimpinan</span>
                <span class="admin-kpi-icon is-green" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.8"/><path d="m8.7 12.2 2.2 2.2 4.5-4.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <div class="admin-kpi-value">{{ $readyForLeaderCount }}</div>
            <div class="admin-kpi-note">Menunggu keputusan otoritas akhir</div>
        </article>
    </section>

    <section class="admin-grid-dashboard">
        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Distribusi Pengajuan per Kategori Media</h2>
                    <p>Pengelompokan live berdasarkan 5 kategori resmi Diskominfo Kota Bandar Lampung</p>
                </div>
                <span class="admin-pill admin-pill-dark">Total {{ $totalSubmissions }} Media</span>
            </div>

            <div class="admin-dist-list">
                @forelse ($distribution as $row)
                    <div>
                        <div class="admin-dist-item-head">
                            <strong>{{ $row['name'] }}</strong>
                            <span>{{ $row['count'] }} media ({{ $row['percent'] }}%)</span>
                        </div>
                        <div class="admin-dist-track">
                            <div class="admin-dist-fill is-{{ $row['color_key'] }}" style="width: {{ $row['percent'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="admin-empty">Belum ada kategori media terdaftar. Jalankan <code>MasterDataSeeder</code> untuk mengisi 5 kategori resmi.</p>
                @endforelse
            </div>

            <p class="admin-section-eyebrow">Ringkasan Status Verifikasi per Jenis Media</p>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Kategori Media</th>
                            <th>Daftar</th>
                            <th>Valid</th>
                            <th>Revisi</th>
                            <th>Mitra Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($distribution as $row)
                            <tr>
                                <td><span class="admin-cat-badge admin-cat-{{ $row['color_key'] }}">{{ $row['short_name'] }}</span></td>
                                <td><strong>{{ $row['count'] }}</strong></td>
                                <td>{{ $row['valid_count'] }}</td>
                                <td>{{ $row['revisi_count'] }}</td>
                                <td>{{ $row['active_partners'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>

        <div class="admin-stack">
            <article class="admin-card">
                <div class="admin-card-head">
                    <div>
                        <h2>Prioritas Perlu Tindak Lanjut</h2>
                        <p>Urutan mendesak lintas 5 jenis media</p>
                    </div>
                    <a class="admin-btn-outline admin-btn-sm" href="{{ route('admin.queue') }}">Semua →</a>
                </div>

                <div class="admin-priority-list">
                    @forelse ($prioritySubmissions as $item)
                        <a class="admin-priority-item" href="{{ $item['url'] }}">
                            <div>
                                <strong>{{ $item['company'] }}</strong>
                                <small>{{ $item['meta_line'] }}</small>
                            </div>
                            <span class="admin-pill {{ $item['badge_class'] }}">{{ $item['badge_label'] }}</span>
                        </a>
                    @empty
                        <div class="admin-empty">Belum ada pengajuan yang perlu ditindaklanjuti untuk TA {{ $selectedYear }}.</div>
                    @endforelse
                </div>
            </article>

            <aside class="admin-info-box">
                <strong>• Pemisahan Wewenang (Kontrol Keamanan #2):</strong>
                Role Admin/Verifikator hanya dapat memeriksa dokumen dan menyampaikan <strong>Rekomendasi Teknis</strong>.
                Keputusan akhir <em>Memenuhi Kriteria / Tidak Memenuhi</em> hanya aktif pada role <strong>Pejabat / Pimpinan</strong>.
            </aside>
        </div>
    </section>
@endsection
