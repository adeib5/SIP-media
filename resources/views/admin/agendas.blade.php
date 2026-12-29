@extends('layouts.admin')

@section('title', 'Agenda & Bukti Tayang')
@section('active-nav', 'agenda')
@section('page-title', 'Agenda & Bukti Tayang')

@section('topbar-actions')
    <a class="admin-btn-outline" href="{{ route('admin.reports.export', ['type' => 'bukti_tayang', 'year' => $selectedYear]) }}">↓ Excel (.xlsx)</a>
    <button class="admin-btn-primary" type="button" onclick="window.print()">↓ Ekspor PDF</button>
@endsection

@section('admin-content')
    <section class="admin-grid-agenda">
        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>+ Publikasikan Agenda Pemkot <span style="font-weight:500;color:#627e91;font-size:13.5px;">(agendas)</span></h2>
                </div>
                <span class="admin-pill admin-pill-info">Broadcast Mitra Aktif</span>
            </div>

            <form class="admin-stack" style="gap: 14px;" method="POST" action="{{ route('admin.agendas.store.web') }}">
                @csrf
                <div class="admin-field">
                    <label for="agenda-judul">Judul Agenda Liputan <span>*</span></label>
                    <input id="agenda-judul" class="admin-input" type="text" name="judul" value="{{ old('judul') }}" placeholder="Musrenbang Tingkat Kota Bandar Lampung 2027" required>
                </div>

                <div class="admin-form-row-2">
                    <div class="admin-field">
                        <label for="agenda-tanggal">Tanggal &amp; Jam <span>*</span></label>
                        <input id="agenda-tanggal" class="admin-input" type="datetime-local" name="tanggal_kegiatan" value="{{ old('tanggal_kegiatan', now()->format('Y-m-d\T08:30')) }}" required>
                    </div>
                    <div class="admin-field">
                        <label for="agenda-status">Status Agenda</label>
                        <select id="agenda-status" class="admin-select" name="status_agenda">
                            <option value="Pending (Terjadwal)">Pending (Terjadwal)</option>
                            <option value="Berlangsung">Berlangsung</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>
                </div>

                <div class="admin-field">
                    <label for="agenda-lokasi">Lokasi Kegiatan <span>*</span></label>
                    <input id="agenda-lokasi" class="admin-input" type="text" name="lokasi" value="{{ old('lokasi') }}" placeholder="Gedung Semergou, Pemkot Bandar Lampung" required>
                </div>

                <div class="admin-field">
                    <label>Target Kategori Media</label>
                    <div class="admin-chip-picker">
                        @foreach ($categories as $cat)
                            @php $meta = $categoryMetaResolver($cat); @endphp
                            <label class="admin-chip-check">
                                <input type="checkbox" name="target_categories[]" value="{{ $meta['short'] }}" checked>
                                <span class="admin-cat-{{ $meta['key'] }}">{{ $meta['short'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="admin-field">
                    <label for="agenda-deskripsi">Arahan Peliputan / Deskripsi</label>
                    <textarea id="agenda-deskripsi" class="admin-textarea" name="deskripsi" rows="4" placeholder="Liputan resmi pembukaan oleh Wali Kota. Mitra Online wajib menayangkan berita maksimal H+1 kegiatan dan mengunggah tautan serta screenshot tayang.">{{ old('deskripsi') }}</textarea>
                </div>

                <button class="admin-btn-primary" style="width:100%;height:42px;margin-top:8px;" type="submit">
                    Publikasikan &amp; Kirim Notifikasi Mitra Aktif
                </button>
            </form>
        </article>

        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Antrean Verifikasi Bukti Tayang <span style="font-weight:500;color:#627e91;font-size:13.5px;">(monthly_reports)</span></h2>
                    <p>Validasi keabsahan tautan &amp; catatan evaluasi bulanan</p>
                </div>
                <span class="admin-pill admin-pill-dark">{{ $monthLabel }}</span>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Mitra / Berita</th>
                            <th>Tautan &amp; Bukti</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reports as $report)
                            @php
                                $catMeta = $categoryMetaResolver($report->partnership?->submission?->category);
                                $mediaName = $report->partnership?->submission?->mediaProfile?->nama_media ?? 'Media Partner';
                                $statusPill = match ($report->status) {
                                    'valid' => ['label' => 'Sah · Valid', 'class' => 'admin-pill-success'],
                                    'ditolak' => ['label' => 'Tidak Sesuai', 'class' => 'admin-pill-danger'],
                                    default => ['label' => '! Menunggu', 'class' => 'admin-pill-warning'],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <span class="admin-cell-title">{{ $mediaName }}</span>
                                    <span class="admin-cat-badge admin-cat-{{ $catMeta['key'] }}" style="margin-top:4px;font-size:10.5px;">{{ $catMeta['short'] }}</span>
                                </td>
                                <td>
                                    @if ($report->link_berita)
                                        <a class="admin-link-muted" href="{{ $report->link_berita }}" target="_blank" rel="noopener">{{ Str::limit($report->judul_berita ?: 'Link Bukti Tayang', 24) }}</a>
                                    @elseif ($report->file_bukti)
                                        <span class="admin-mono" style="font-size:11px;">{{ basename($report->file_bukti) }}</span>
                                    @else
                                        <span class="admin-cell-sub">{{ Str::limit($report->judul_berita ?: 'Belum ada tautan', 24) }}</span>
                                    @endif
                                </td>
                                <td><span class="admin-pill {{ $statusPill['class'] }}">{{ $statusPill['label'] }}</span></td>
                                <td>
                                    @if ($report->status === 'menunggu')
                                        <div class="admin-action-pair">
                                            <form method="POST" action="{{ route('admin.reports.verify', ['report' => $report->id]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="valid">
                                                <button class="admin-btn-outline admin-btn-sm" type="submit">Sah</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.reports.verify', ['report' => $report->id]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="ditolak">
                                                <button class="admin-btn-outline admin-btn-sm" type="submit">Tolak</button>
                                            </form>
                                        </div>
                                    @elseif ($report->status === 'ditolak')
                                        <button class="admin-btn-outline admin-btn-sm" type="button" data-note-open="{{ $report->id }}" data-note-val="{{ $report->catatan_evaluasi }}">Minta Ulang</button>
                                    @else
                                        <button class="admin-btn-outline admin-btn-sm" type="button" data-note-open="{{ $report->id }}" data-note-val="{{ $report->catatan_evaluasi }}">Catatan</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="admin-empty">Belum ada bukti tayang masuk pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="admin-progress-box">
                <div class="admin-progress-head">
                    <span>Progres Verifikasi Bukti Tayang {{ $monthLabel }}</span>
                    <span>{{ $progressPercent }}% Selesai</span>
                </div>
                <div class="admin-progress-track">
                    <div class="admin-progress-fill" style="width: {{ $progressPercent }}%"></div>
                </div>
            </div>
        </article>
    </section>

    <div id="modal-report-note" class="admin-modal-backdrop" hidden>
        <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="modal-report-note-title">
            <div class="admin-modal-head">
                <h3 id="modal-report-note-title">Catatan Evaluasi Bukti Tayang</h3>
                <button class="admin-modal-close" type="button" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <form id="form-report-note" class="admin-stack" style="gap:12px;" method="POST" action="">
                @csrf
                @method('PATCH')
                <div class="admin-field">
                    <label for="report-status-select">Status Verifikasi</label>
                    <select id="report-status-select" class="admin-select" name="status">
                        <option value="valid">Sah · Valid</option>
                        <option value="ditolak">Tidak Sesuai / Minta Ulang</option>
                        <option value="menunggu">Menunggu</option>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="report-catatan">Catatan Evaluasi</label>
                    <textarea id="report-catatan" class="admin-textarea" name="catatan_evaluasi" rows="3" placeholder="Tuliskan catatan untuk mitra media..."></textarea>
                </div>
                <button class="admin-btn-primary" type="submit">Simpan Catatan</button>
            </form>
        </div>
    </div>

    <script>
        const noteModal = document.getElementById('modal-report-note');
        const noteForm = document.getElementById('form-report-note');
        const noteText = document.getElementById('report-catatan');
        document.querySelectorAll('[data-note-open]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-note-open');
                noteForm.action = "{{ url('/admin/agenda-bukti-tayang/laporan') }}/" + id;
                noteText.value = btn.getAttribute('data-note-val') || '';
                noteModal.hidden = false;
            });
        });
        noteModal.addEventListener('click', (event) => {
            if (event.target === noteModal || event.target.closest('[data-modal-close]')) {
                noteModal.hidden = true;
            }
        });
    </script>
@endsection
