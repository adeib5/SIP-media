@extends('layouts.admin')

@section('title', 'Pemeriksaan Dokumen')
@section('active-nav', 'review')
@section('page-title', 'Pemeriksaan Dokumen')

@section('topbar-actions')
    @if ($submission !== null)
        @if ($submission->jumlah_revisi > 0 && $submission->status === 'menunggu')
            <span class="admin-pill admin-pill-success">✓ Sudah Diperbaiki</span>
        @elseif ($submission->status === 'revisi')
            <span class="admin-pill admin-pill-warning">Perlu Perbaikan</span>
        @endif
    @endif
@endsection

@section('admin-content')
    @if ($submission === null)
        <section class="admin-card">
            <div class="admin-empty">
                Belum ada pengajuan yang dapat diperiksa. Kembali ke <a href="{{ route('admin.queue') }}">Antrean Pengajuan</a>.
            </div>
        </section>
    @else
        @php
            $meta = $categoryMetaResolver($submission->category);
            $fileUrl = ($selectedDocument !== null && $selectedDocument->file_path !== null)
                ? route('admin.review.file', ['submission' => $submission->id, 'document' => $selectedDocument->id])
                : null;
            $fileExt = ($selectedDocument !== null && $selectedDocument->file_path !== null)
                ? strtolower(pathinfo($selectedDocument->file_path, PATHINFO_EXTENSION))
                : '';
        @endphp

        <section class="admin-grid-review">
            <div class="admin-stack">
                <article class="admin-card">
                    <div class="admin-card-head">
                        <div>
                            <h2>Daftar Pemeriksaan Dokumen ({{ $submission->documents->count() }} Item)</h2>
                            <p>{{ $submission->mediaProfile?->nama_perusahaan ?? 'Media Partner' }} · <span class="admin-mono">{{ $submission->nomor_registrasi }}</span> · {{ $meta['short'] }}</p>
                        </div>
                        <span class="admin-pill admin-pill-success">{{ $validCount }} Valid · {{ $recheckCount }} Cek Ulang</span>
                    </div>

                    @php
                        $generalDocs = $submission->documents->filter(fn ($doc) => ($doc->requirementMaster?->tipe ?? 'umum') === 'umum' || $doc->requirementMaster?->category_id === null)->values();
                        $specificDocs = $submission->documents->filter(fn ($doc) => ($doc->requirementMaster?->tipe ?? 'umum') !== 'umum' && $doc->requirementMaster?->category_id !== null)->values();
                        $docGroups = [
                            ['label' => 'Persyaratan Umum', 'badge_class' => 'admin-pill-dark', 'items' => $generalDocs],
                            ['label' => 'Persyaratan Khusus · '.$meta['short'], 'badge_class' => 'admin-cat-badge admin-cat-'.$meta['key'], 'items' => $specificDocs],
                        ];
                    @endphp

                    @if ($submission->documents->isEmpty())
                        <p class="admin-empty">Belum ada dokumen persyaratan yang diunggah pada pengajuan ini.</p>
                    @else
                        <div class="admin-stack" style="gap: 18px;">
                            @foreach ($docGroups as $group)
                                <div>
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                                        <span class="{{ $group['badge_class'] }}" style="font-size:11.5px;padding:4px 10px;">{{ $group['label'] }}</span>
                                        <span style="font-size:11.5px;color:#627e91;font-weight:600;">
                                            {{ $group['items']->where('status_dokumen', 'valid')->count() }}/{{ $group['items']->count() }} Valid
                                        </span>
                                    </div>

                                    <div class="admin-doc-list">
                                        @forelse ($group['items'] as $doc)
                                            @php
                                                $isSelected = $selectedDocument?->id === $doc->id;
                                                $docBadge = match (true) {
                                                    $doc->alasan_tidak_berlaku !== null => ['label' => 'Tidak Berlaku', 'class' => 'admin-pill-neutral'],
                                                    $doc->status_dokumen === 'valid' => ['label' => 'Valid · Terkunci', 'class' => 'admin-pill-success'],
                                                    $doc->is_revised => ['label' => '✓ Sudah Diperbaiki', 'class' => 'admin-pill-success'],
                                                    $doc->status_dokumen === 'revisi' => ['label' => 'Perlu Klarifikasi', 'class' => 'admin-pill-warning'],
                                                    default => ['label' => 'Menunggu Cek', 'class' => 'admin-pill-info'],
                                                };
                                                $docType = ucfirst($doc->requirementMaster?->tipe ?? 'umum')
                                                    .($doc->requirementMaster?->category_id !== null ? ' · '.$meta['short'] : '');
                                            @endphp

                                            <div class="admin-doc-item {{ $isSelected ? 'is-selected' : '' }}">
                                                <a class="admin-doc-summary" href="{{ route('admin.review', ['submission' => $submission->id, 'doc' => $doc->id]) }}">
                                                    <div>
                                                        <strong>{{ $doc->requirementMaster?->nama_dokumen ?? 'Dokumen Persyaratan' }}</strong>
                                                        <small>
                                                            {{ $docType }}
                                                            @if ($doc->file_path)
                                                                · File: <span class="admin-mono">{{ basename($doc->file_path) }}</span>
                                                            @endif
                                                        </small>
                                                    </div>
                                                    <span class="admin-pill {{ $docBadge['class'] }}">{{ $docBadge['label'] }}</span>
                                                </a>

                                                @if ($isSelected)
                                                    <form class="admin-doc-editor" method="POST" action="{{ route('admin.review.document', ['submission' => $submission->id, 'document' => $doc->id]) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div class="admin-form-row-2">
                                                            <div class="admin-field">
                                                                <label for="status_dokumen">Status Dokumen</label>
                                                                <select id="status_dokumen" class="admin-select" name="status_dokumen">
                                                                    <option value="valid" @selected($doc->status_dokumen === 'valid')>Valid (Kunci Dokumen)</option>
                                                                    <option value="revisi" @selected($doc->status_dokumen === 'revisi')>Perlu Perbaikan</option>
                                                                    <option value="menunggu" @selected($doc->status_dokumen === 'menunggu')>Menunggu Pemeriksaan</option>
                                                                </select>
                                                            </div>
                                                            <div class="admin-field">
                                                                <label for="batas_revisi">Batas Waktu Revisi (bila perbaikan)</label>
                                                                <input id="batas_revisi" class="admin-input" type="date" name="batas_revisi" value="{{ $submission->batas_revisi?->format('Y-m-d') }}">
                                                            </div>
                                                        </div>

                                                        <div class="admin-field">
                                                            <label for="catatan_verifikator">Catatan Verifikator (wajib jika Perlu Perbaikan / Tidak Sesuai)</label>
                                                            <textarea id="catatan_verifikator" class="admin-textarea" name="catatan_verifikator" rows="3" placeholder="Tuliskan hasil verifikasi atau detail perbaikan yang diminta...">{{ old('catatan_verifikator', $doc->catatan_verifikator) }}</textarea>
                                                        </div>

                                                        <div>
                                                            <button class="admin-btn-outline admin-btn-sm" type="submit">Simpan Status Dokumen</button>
                                                        </div>
                                                    </form>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="admin-empty" style="padding:14px;">Belum ada dokumen pada kelompok ini.</div>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>

                <article class="admin-card">
                    <div class="admin-card-head">
                        <div>
                            <h2>Verifikasi Legalitas / Teknis &amp; Rekomendasi Pimpinan</h2>
                        </div>
                    </div>

                    <div class="admin-check-chips">
                        @if ($submission->mediaProfile?->kbli)
                            <span class="admin-check-chip">✓ KBLI {{ $submission->mediaProfile->kbli }}</span>
                        @endif
                        @if ($submission->mediaProfile?->nib)
                            <span class="admin-check-chip">✓ NIB Terisi</span>
                        @endif
                        @if ($submission->mediaProfile?->npwp)
                            <span class="admin-check-chip">✓ NPWP Terisi</span>
                        @endif
                        <span class="admin-check-chip">✓ {{ $validCount }}/{{ $submission->documents->count() }} Dokumen Valid</span>
                    </div>

                    <form method="POST" action="{{ route('admin.review.recommend', ['submission' => $submission->id]) }}">
                        @csrf
                        @method('PATCH')
                        <textarea class="admin-textarea" name="rekomendasi_verifikator" rows="4" placeholder="Secara legalitas dan teknis dokumen memenuhi/belum memenuhi syarat. Direkomendasikan...">{{ old('rekomendasi_verifikator', $submission->rekomendasi_verifikator) }}</textarea>

                        <div class="admin-review-actions">
                            <button class="admin-btn-outline" type="submit" name="action" value="revisi">Kembalikan Revisi</button>
                            <button class="admin-btn-primary" type="submit" name="action" value="recommend">Kirim Rekomendasi ke Pimpinan →</button>
                        </div>
                    </form>
                </article>
            </div>

            <div class="admin-stack admin-sticky-panel">
                <article class="admin-card">
                    <div class="admin-tabs-bar" style="padding: 0 0 10px; margin-bottom: 14px;">
                        <div class="admin-tabs">
                            <a class="admin-tab {{ $activeRightTab === 'preview' ? 'is-active' : '' }}" href="{{ route('admin.review', ['submission' => $submission->id, 'doc' => $selectedDocument?->id, 'panel' => 'preview']) }}">Pratinjau PDF</a>
                            <a class="admin-tab {{ $activeRightTab === 'timeline' ? 'is-active' : '' }}" href="{{ route('admin.review', ['submission' => $submission->id, 'doc' => $selectedDocument?->id, 'panel' => 'timeline']) }}">Timeline &amp; Bandingkan File</a>
                        </div>
                    </div>

                    @if ($activeRightTab === 'preview')
                        <div class="admin-viewer-shell">
                            <div class="admin-viewer-bar">
                                <span>{{ $selectedDocument?->file_path ? basename($selectedDocument->file_path) : 'Belum ada berkas dipilih' }}</span>
                                <span>{{ $selectedDocument?->status_dokumen === 'valid' ? '100% · Verified' : 'Pratinjau Berkas' }}</span>
                            </div>

                            @if ($fileUrl !== null && in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp'], true))
                                <div style="padding: 12px; text-align: center; background: #f8fbfd;">
                                    <img src="{{ $fileUrl }}" alt="Pratinjau dokumen" style="max-width: 100%; max-height: 360px; border-radius: 6px;">
                                </div>
                            @elseif ($fileUrl !== null && $fileExt === 'pdf')
                                <iframe class="admin-viewer-frame" src="{{ $fileUrl }}" title="Pratinjau PDF"></iframe>
                            @else
                                <div class="admin-viewer-placeholder">
                                    <div>
                                        <span class="admin-pill admin-pill-success" style="margin-bottom: 10px;">{{ $selectedDocument?->alasan_tidak_berlaku ? 'OPSI TIDAK BERLAKU' : 'PRATINJAU DOKUMEN' }}</span>
                                        <strong>{{ $selectedDocument?->requirementMaster?->nama_dokumen ?? 'Pilih dokumen di panel kiri' }}</strong>
                                        <p>
                                            @if ($selectedDocument?->alasan_tidak_berlaku)
                                                Alasan tidak berlaku: {{ $selectedDocument->alasan_tidak_berlaku }}
                                            @elseif ($fileUrl !== null)
                                                Berkas tersedia untuk dibuka di tab baru.
                                            @else
                                                File fisik belum diunggah oleh pendaftar untuk item ini.
                                            @endif
                                        </p>
                                        @if ($fileUrl !== null)
                                            <a class="admin-btn-outline admin-btn-sm" href="{{ $fileUrl }}" target="_blank" rel="noopener">Buka Berkas →</a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div style="margin-top: 16px;">
                            <p class="admin-section-eyebrow">Perbandingan Versi Berkas &amp; Timeline Pengajuan</p>
                            <div class="admin-version-grid">
                                <div class="admin-version-card is-old">
                                    <strong>v1 · File Sebelumnya</strong>
                                    <div>{{ $selectedDocument?->is_revised ? 'Revisi telah dikirim pendaftar' : 'Versi awal pengajuan' }}</div>
                                    <div>Tgl Ajuan: {{ $submission->submitted_at?->format('d M Y') ?? '-' }}</div>
                                </div>
                                <div class="admin-version-card is-new">
                                    <strong>v2 · File Aktif</strong>
                                    <div>{{ $selectedDocument?->file_path ? basename($selectedDocument->file_path) : 'Belum ada file' }}</div>
                                    <div>Status: {{ str($selectedDocument?->status_dokumen ?? 'menunggu')->headline() }}</div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="admin-timeline-list">
                            @forelse ($timeline as $log)
                                <div class="admin-timeline-item">
                                    <span class="admin-timeline-dot" aria-hidden="true"></span>
                                    <div>
                                        <strong>{{ str($log->description)->replace('.', ' · ')->replace('_', ' ')->headline() }}</strong>
                                        <div style="color:#637f92; font-size:11.5px; margin-top:2px;">
                                            {{ $log->created_at?->format('d M Y · H:i') }}
                                            @if ($log->causer)
                                                · oleh {{ $log->causer->name }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="admin-empty">Belum ada riwayat aktivitas untuk pengajuan ini.</p>
                            @endforelse
                        </div>
                    @endif
                </article>

                @if ($allSubmissions->count() > 1)
                    <article class="admin-card">
                        <p class="admin-section-eyebrow">Ganti Pengajuan Cepat</p>
                        <div class="admin-priority-list">
                            @foreach ($allSubmissions->take(5) as $other)
                                <a class="admin-priority-item" href="{{ route('admin.review', ['submission' => $other->id]) }}">
                                    <div>
                                        <strong>{{ $other->mediaProfile?->nama_perusahaan ?? 'Media Partner' }}</strong>
                                        <small>{{ $other->nomor_registrasi }}</small>
                                    </div>
                                    <span class="admin-pill {{ $other->id === $submission->id ? 'admin-pill-dark' : 'admin-pill-neutral' }}">{{ $other->id === $submission->id ? 'Aktif' : 'Buka' }}</span>
                                </a>
                            @endforeach
                        </div>
                    </article>
                @endif
            </div>
        </section>
    @endif
@endsection
