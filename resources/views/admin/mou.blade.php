@extends('layouts.admin')

@section('title', 'Aktivitas MOU & Mitra')
@section('active-nav', 'mou')
@section('page-title', 'Aktivitas MOU & Mitra')

@section('admin-content')
    <section class="admin-grid-mou">
        <div class="admin-stack">
            <article class="admin-card">
                <div class="admin-card-head">
                    <div>
                        <h2>Master Kategori Media <span style="font-weight:500;color:#627e91;font-size:14px;">(categories)</span></h2>
                        <p>Target kuota publikasi bulanan per jenis media</p>
                    </div>
                    <button class="admin-btn-outline admin-btn-sm" type="button" data-modal-open="modal-category">+ Tambah Kategori</button>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th>Slug</th>
                                <th>Target / Bln</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $category)
                                @php
                                    $meta = $categoryMetaResolver($category);
                                    $targetLabel = match (true) {
                                        $category->target_berita_bulanan <= 0 => 'Per Agenda',
                                        str_contains($category->slug, 'cetak') => $category->target_berita_bulanan.' edisi*',
                                        str_contains($category->slug, 'televisi') => $category->target_berita_bulanan.' tayang',
                                        str_contains($category->slug, 'streaming') => $category->target_berita_bulanan.' siaran',
                                        default => $category->target_berita_bulanan.' berita',
                                    };
                                @endphp
                                <tr>
                                    <td><span class="admin-cat-badge admin-cat-{{ $meta['key'] }}">{{ $meta['short'] }}</span></td>
                                    <td><span class="admin-mono" style="font-weight:500;">{{ $category->slug }}</span></td>
                                    <td><strong>{{ $targetLabel }}</strong></td>
                                    <td>
                                        <span class="admin-pill {{ $category->is_active ? 'admin-pill-success' : 'admin-pill-neutral' }}">
                                            {{ $category->is_active ? '✓ Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="admin-empty">Belum ada kategori media.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="admin-card">
                <div class="admin-card-head">
                    <div>
                        <h2>Master Persyaratan <span style="font-weight:500;color:#627e91;font-size:14px;">(requirement_masters)</span></h2>
                        <p>Perubahan otomatis tercatat pada Audit Log immutable</p>
                    </div>
                    <button class="admin-btn-primary admin-btn-sm" type="button" data-modal-open="modal-requirement">+ Syarat Baru</button>
                </div>

                @php
                    $umumRequirements = $requirements->filter(fn ($req) => $req->category_id === null || $req->tipe === 'umum')->values();
                    $groupedRequirements = collect([
                        [
                            'label' => 'Umum',
                            'badge_class' => 'admin-pill admin-pill-dark',
                            'items' => $umumRequirements,
                        ],
                    ]);

                    foreach ($categories as $cat) {
                        $catItems = $requirements
                            ->filter(fn ($req) => $req->category_id === $cat->id && $req->tipe !== 'umum')
                            ->values();

                        if ($catItems->isNotEmpty()) {
                            $catMeta = $categoryMetaResolver($cat);
                            $groupedRequirements->push([
                                'label' => $catMeta['short'],
                                'badge_class' => 'admin-cat-badge admin-cat-'.$catMeta['key'],
                                'items' => $catItems,
                            ]);
                        }
                    }
                @endphp

                @if ($requirements->isEmpty())
                    <div class="admin-empty">Belum ada master persyaratan.</div>
                @else
                    <div class="admin-stack" style="gap: 16px;">
                        @foreach ($groupedRequirements as $group)
                            @if ($group['items']->isNotEmpty())
                                <div>
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                                        <span class="{{ $group['badge_class'] }}">{{ $group['label'] }}</span>
                                        <span style="font-size:11.5px;color:#627e91;font-weight:600;">{{ $group['items']->count() }} Item</span>
                                    </div>
                                    <div class="admin-table-wrap">
                                        <table class="admin-table">
                                            <thead>
                                                <tr>
                                                    <th>Nama Dokumen</th>
                                                    <th>Versi</th>
                                                    <th>Wajib</th>
                                                    <th>Opsi NA</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($group['items'] as $req)
                                                    <tr>
                                                        <td><strong>{{ $req->nama_dokumen }}</strong></td>
                                                        <td>v{{ $req->versi ?? 1 }}</td>
                                                        <td>
                                                            @if ($req->is_wajib)
                                                                <span class="admin-pill admin-pill-danger" style="font-size:10.5px;">Wajib</span>
                                                            @else
                                                                <span class="admin-pill admin-pill-info" style="font-size:10.5px;">Opsional</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($req->bisa_tidak_berlaku)
                                                                <span class="admin-pill admin-pill-warning">Ya · Alasan</span>
                                                            @else
                                                                <span style="color:#5c798c;">Tidak</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </article>
        </div>

        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Aktivasi MOU 3 Pihak <span style="font-weight:500;color:#627e91;font-size:13px;">(partnerships)</span></h2>
                    <p>Ubah status Pending menjadi Berjalan (Mitra Aktif)</p>
                </div>
                <span class="admin-pill {{ $selectedPartnership?->status_kerjasama === 'berjalan' ? 'admin-pill-success' : 'admin-pill-warning' }}">
                    {{ $selectedPartnership?->status_kerjasama === 'berjalan' ? 'Mitra Aktif' : 'Pending MOU' }}
                </span>
            </div>

            @if ($pendingPartnerships->count() + $activePartnerships->count() > 1)
                <div class="admin-field" style="margin-bottom: 12px;">
                    <label for="select-partnership">Pilih Mitra Kerja Sama</label>
                    <select id="select-partnership" class="admin-select" onchange="if (this.value) window.location.href = this.value;">
                        @foreach ($pendingPartnerships as $p)
                            <option value="{{ route('admin.mou', ['partnership' => $p->id]) }}" @selected($selectedPartnership?->id === $p->id)>
                                [Pending] {{ $p->submission?->mediaProfile?->nama_perusahaan ?? 'Media' }} — {{ $p->submission?->nomor_registrasi }}
                            </option>
                        @endforeach
                        @foreach ($activePartnerships as $p)
                            <option value="{{ route('admin.mou', ['partnership' => $p->id]) }}" @selected($selectedPartnership?->id === $p->id)>
                                [Aktif] {{ $p->submission?->mediaProfile?->nama_perusahaan ?? 'Media' }} — {{ $p->submission?->nomor_registrasi }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($selectedPartnership === null)
                <div class="admin-empty">
                    Belum ada kerja sama berstatus Pending MOU atau Aktif saat ini.
                </div>
            @else
                <div class="admin-mou-subject">
                    <div class="admin-mou-subject-head">
                        <strong>{{ $selectedPartnership->submission?->mediaProfile?->nama_perusahaan ?? 'Media Partner' }}</strong>
                        <span class="admin-mono" style="font-size:11px;">{{ $selectedPartnership->submission?->nomor_registrasi }}</span>
                    </div>
                    <small>
                        Keputusan Pimpinan:
                        <strong style="color:#0d7a5f;">Memenuhi Kriteria</strong>
                        @if ($selectedPartnership->submission?->approved_at)
                            (Disetujui {{ $selectedPartnership->submission->approved_at->format('d M Y') }})
                        @endif
                    </small>
                </div>

                <form class="admin-stack" style="gap: 13px;" method="POST" action="{{ route('admin.mou.activate', ['partnership' => $selectedPartnership->id]) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="admin-field">
                        <label for="nomor_mou">Nomor MOU Resmi (nomor_mou) <span>*</span></label>
                        <input id="nomor_mou" class="admin-input" type="text" name="nomor_mou" value="{{ old('nomor_mou', $selectedPartnership->nomor_mou) }}" placeholder="480/184/MOU/IV.09/{{ now()->year }}" required>
                    </div>

                    <div class="admin-form-row-2">
                        <div class="admin-field">
                            <label for="tgl_mulai">Tanggal Mulai Kontrak <span>*</span></label>
                            <input id="tgl_mulai" class="admin-input" type="date" name="tgl_mulai" value="{{ old('tgl_mulai', $selectedPartnership->tgl_mulai?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
                        </div>
                        <div class="admin-field">
                            <label for="tgl_selesai">Tanggal Selesai <span>*</span></label>
                            <input id="tgl_selesai" class="admin-input" type="date" name="tgl_selesai" value="{{ old('tgl_selesai', $selectedPartnership->tgl_selesai?->format('Y-m-d') ?? now()->endOfYear()->format('Y-m-d')) }}" required>
                        </div>
                    </div>

                    <div class="admin-checklist-box">
                        <strong>Checklist Tanda Tangan Fisik 3 Pihak</strong>
                        <div>✓ Pihak 1: PPK Diskominfo Kota Bandar Lampung</div>
                        <div>✓ Pihak 2: Direktur / Pimpinan Media Partner</div>
                        <div>✓ Diketahui: Kepala Dinas Kominfo</div>
                    </div>

                    <div class="admin-field">
                        <label for="file_mou">Unggah Scan Berkas MOU (file_mou)</label>
                        <div class="admin-file-drop">
                            <input id="file_mou" type="file" name="file_mou" accept=".pdf,.jpg,.jpeg,.png">
                            @if ($selectedPartnership->file_mou)
                                <span class="admin-pill admin-pill-success">Tersimpan</span>
                            @endif
                        </div>
                    </div>

                    <button class="admin-btn-primary" style="width:100%;" type="submit">✓ Aktifkan Status Mitra (Berjalan)</button>
                </form>
            @endif
        </article>
    </section>

    {{-- Modal: Tambah Kategori --}}
    <div id="modal-category" class="admin-modal-backdrop" hidden>
        <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="modal-category-title">
            <div class="admin-modal-head">
                <h3 id="modal-category-title">Tambah Kategori Media</h3>
                <button class="admin-modal-close" type="button" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <form class="admin-stack" style="gap: 12px;" method="POST" action="{{ route('admin.mou.categories.store') }}">
                @csrf
                <div class="admin-field">
                    <label for="cat-name">Nama Kategori <span>*</span></label>
                    <input id="cat-name" class="admin-input" type="text" name="name" placeholder="Contoh: Radio Lokal" required>
                </div>
                <div class="admin-form-row-2">
                    <div class="admin-field">
                        <label for="cat-slug">Slug (opsional)</label>
                        <input id="cat-slug" class="admin-input" type="text" name="slug" placeholder="radio-lokal">
                    </div>
                    <div class="admin-field">
                        <label for="cat-target">Target / Bulan <span>*</span></label>
                        <input id="cat-target" class="admin-input" type="number" name="target_berita_bulanan" min="0" value="4" required>
                    </div>
                </div>
                <button class="admin-btn-primary" type="submit">Simpan Kategori</button>
            </form>
        </div>
    </div>

    {{-- Modal: Syarat Baru --}}
    <div id="modal-requirement" class="admin-modal-backdrop" hidden>
        <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="modal-requirement-title">
            <div class="admin-modal-head">
                <h3 id="modal-requirement-title">Tambah Master Persyaratan</h3>
                <button class="admin-modal-close" type="button" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <form class="admin-stack" style="gap: 12px;" method="POST" action="{{ route('admin.mou.requirements.store') }}">
                @csrf
                <div class="admin-field">
                    <label for="req-name">Nama Dokumen <span>*</span></label>
                    <input id="req-name" class="admin-input" type="text" name="nama_dokumen" placeholder="Contoh: Surat Keterangan Domisili" required>
                </div>
                <div class="admin-form-row-2">
                    <div class="admin-field">
                        <label for="req-type">Tipe <span>*</span></label>
                        <select id="req-type" class="admin-select" name="tipe">
                            <option value="khusus">Khusus</option>
                            <option value="umum">Umum</option>
                        </select>
                    </div>
                    <div class="admin-field">
                        <label for="req-cat">Kategori (opsional)</label>
                        <select id="req-cat" class="admin-select" name="category_id">
                            <option value="">Semua Kategori (Umum)</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="admin-form-row-2">
                    <div class="admin-field">
                        <label for="req-versi">Versi</label>
                        <input id="req-versi" class="admin-input" type="number" name="versi" min="1" value="1">
                    </div>
                    <div class="admin-field" style="display:flex;align-items:flex-end;gap:10px;padding-bottom:8px;">
                        <label style="display:inline-flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                            <input type="checkbox" name="bisa_tidak_berlaku" value="1"> Opsi Tidak Berlaku (NA)
                        </label>
                    </div>
                </div>
                <button class="admin-btn-primary" type="submit">Simpan Persyaratan</button>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-modal-open]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.getAttribute('data-modal-open'));
                if (target) target.hidden = false;
            });
        });
        document.querySelectorAll('.admin-modal-backdrop').forEach((backdrop) => {
            backdrop.addEventListener('click', (event) => {
                if (event.target === backdrop || event.target.closest('[data-modal-close]')) {
                    backdrop.hidden = true;
                }
            });
        });
    </script>
@endsection
