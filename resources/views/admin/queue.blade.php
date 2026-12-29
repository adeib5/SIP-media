@extends('layouts.admin')

@section('title', 'Antrean Pengajuan')
@section('active-nav', 'queue')
@section('page-title', 'Antrean Pengajuan')

@section('topbar-actions')
    <a class="admin-btn-outline" href="{{ route('admin.queue.export', request()->query()) }}">
        ↓ Ekspor Rekap
    </a>
@endsection

@section('admin-content')
    <form class="admin-filter-card" method="GET" action="{{ route('admin.queue') }}">
        <div class="admin-search-wrap">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <input class="admin-input" type="search" name="q" value="{{ $search }}" placeholder="Cari nomor registrasi, nama perusahaan, atau nama media...">
        </div>

        <select class="admin-select admin-filter-select" name="category" aria-label="Filter kategori media">
            <option value="">Semua Kategori (5 Media)</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->slug }}" @selected($categorySlug === $cat->slug)>{{ $cat->name }}</option>
            @endforeach
        </select>

        <select class="admin-select admin-filter-select" name="status" aria-label="Filter status">
            <option value="">Status: Semua Aktif</option>
            <option value="menunggu" @selected($statusFilter === 'menunggu')>Menunggu Pemeriksaan</option>
            <option value="sudah_diperbaiki" @selected($statusFilter === 'sudah_diperbaiki')>Sudah Diperbaiki</option>
            <option value="revisi" @selected($statusFilter === 'revisi')>Perlu Perbaikan</option>
            <option value="siap_telaah" @selected($statusFilter === 'siap_telaah')>Siap Telaah Pimpinan</option>
            <option value="pending_mou" @selected($statusFilter === 'pending_mou')>Pending MOU</option>
            <option value="mitra_aktif" @selected($statusFilter === 'mitra_aktif')>Mitra Aktif</option>
            <option value="ditolak" @selected($statusFilter === 'ditolak')>Ditolak</option>
        </select>

        <select class="admin-select admin-filter-select" name="year" aria-label="Filter tahun anggaran" style="min-width: 112px;">
            @foreach ($availableYears as $year)
                <option value="{{ $year }}" @selected($selectedYear === (int) $year)>TA {{ $year }}</option>
            @endforeach
        </select>

        <button class="admin-btn-primary" type="submit">✓ Terapkan</button>
    </form>

    <section class="admin-card admin-card-flush">
        <div class="admin-tabs-bar">
            <div class="admin-tabs" role="tablist" aria-label="Tab kategori media">
                <a class="admin-tab {{ $categorySlug === '' ? 'is-active' : '' }}" href="{{ route('admin.queue', ['year' => $selectedYear, 'q' => $search, 'status' => $statusFilter]) }}">
                    Semua ({{ $allCount }})
                </a>
                @foreach ($tabCounts as $tab)
                    <a class="admin-tab {{ $categorySlug === $tab['slug'] ? 'is-active' : '' }}" href="{{ route('admin.queue', ['year' => $selectedYear, 'category' => $tab['slug'], 'q' => $search, 'status' => $statusFilter]) }}">
                        {{ $tab['label'] }} ({{ $tab['count'] }})
                    </a>
                @endforeach
            </div>

            <div class="admin-tabs-summary">
                <a href="{{ route('admin.queue', ['year' => $selectedYear, 'status' => 'sudah_diperbaiki']) }}" style="color:#15803d;">Sudah Diperbaiki ({{ $revisedCount }})</a>
                <a href="{{ route('admin.queue', ['year' => $selectedYear, 'status' => 'pending_mou']) }}" style="color:#b45309;">Pending MOU ({{ $pendingMouCount }})</a>
            </div>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>No. Registrasi</th>
                        <th>Perusahaan &amp; Media</th>
                        <th>Kategori</th>
                        <th>Tgl Ajuan</th>
                        <th>Revisi / Valid</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($submissions as $item)
                        @php
                            $meta = $categoryMetaResolver($item->category);
                            $badge = $statusBadgeResolver($item);
                            $totalDocs = $item->documents->count();
                            $validDocs = $item->documents->where('status_dokumen', 'valid')->count();
                            $subInfo = match (true) {
                                $item->partnership?->nomor_mou !== null => 'MOU: '.$item->partnership->nomor_mou,
                                $item->status === 'revisi' && $item->batas_revisi !== null => 'Tenggat: '.$item->batas_revisi->format('d M'),
                                $item->jumlah_revisi > 0 => 'Rev. '.$item->updated_at?->format('d M'),
                                default => 'Baru masuk',
                            };
                        @endphp
                        <tr>
                            <td><span class="admin-mono">{{ $item->nomor_registrasi }}</span></td>
                            <td>
                                <span class="admin-cell-title">{{ $item->mediaProfile?->nama_perusahaan ?? 'Media Partner' }}</span>
                                <span class="admin-cell-sub">{{ $item->mediaProfile?->nama_media ?? '-' }}{{ $item->mediaProfile?->kbli ? ' · KBLI '.$item->mediaProfile->kbli : '' }}</span>
                            </td>
                            <td><span class="admin-cat-badge admin-cat-{{ $meta['key'] }}">{{ $meta['short'] }}</span></td>
                            <td>
                                <span class="admin-cell-title">{{ $item->submitted_at?->format('d M Y') ?? $item->created_at?->format('d M Y') }}</span>
                                <span class="admin-cell-sub {{ $item->status === 'revisi' ? 'is-danger' : '' }}">{{ $subInfo }}</span>
                            </td>
                            <td>
                                <span class="admin-cell-title">{{ $item->jumlah_revisi }}x</span>
                                <span class="admin-cell-sub">{{ $validDocs }}/{{ $totalDocs }} Valid</span>
                            </td>
                            <td><span class="admin-pill {{ $badge['class'] }}">{{ $badge['label'] }}</span></td>
                            <td><a class="admin-btn-outline admin-btn-sm" href="{{ $badge['url'] }}">{{ $badge['action'] }}</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="admin-empty">Tidak ada pengajuan yang cocok dengan filter saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($submissions->hasPages())
            <div class="admin-pagination">
                <span>Menampilkan {{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} dari {{ $submissions->total() }} pengajuan</span>
                <div class="admin-pagination-links">
                    @if ($submissions->onFirstPage())
                        <span>‹</span>
                    @else
                        <a href="{{ $submissions->previousPageUrl() }}">‹</a>
                    @endif
                    <span class="is-active">{{ $submissions->currentPage() }}</span>
                    @if ($submissions->hasMorePages())
                        <a href="{{ $submissions->nextPageUrl() }}">›</a>
                    @else
                        <span>›</span>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
