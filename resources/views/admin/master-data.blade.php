@extends('layouts.admin')

@section('title', 'Kategori & Master Syarat')
@section('active-nav', 'master')
@section('page-title', 'Kategori & Syarat')

@section('topbar-actions')
    <button class="admin-btn-primary" type="button" data-modal-open="modal-new-req">+ Tambah Persyaratan Baru</button>
@endsection

@section('admin-content')
    <aside class="admin-banner-amber">
        <span aria-hidden="true">⚠</span>
        <div>
            <strong>Perhatian Audit (Kontrol #1 &amp; #3):</strong>
            Setiap penambahan, perubahan status wajib, perubahan versi, maupun penonaktifan syarat otomatis terekam secara <strong>immutable</strong> dan dapat dipantau langsung oleh <strong>Pejabat / Pimpinan</strong>.
        </div>
    </aside>

    <section class="admin-cat-cards-grid" aria-label="Pilih kategori media">
        @foreach ($categoryCards as $card)
            @php
                $cat = $card['model'];
                $isActive = $selectedCategory?->id === $cat->id;
            @endphp
            <a class="admin-cat-card {{ $isActive ? 'is-active' : '' }}" href="{{ route('admin.master-data.page', ['category' => $cat->slug]) }}">
                <div class="admin-cat-card-top">
                    <span class="admin-cat-badge admin-cat-{{ $card['meta']['key'] }}" style="font-size:10.5px;">#{{ $cat->slug }}</span>
                    <span class="admin-pill {{ $cat->is_active ? 'admin-pill-success' : 'admin-pill-neutral' }}" style="font-size:10px;padding:2px 7px;">{{ $cat->is_active ? '✓ Aktif' : 'Off' }}</span>
                </div>
                <strong>{{ $cat->name }}</strong>
                <small>Kuota: {{ $cat->target_berita_bulanan > 0 ? $cat->target_berita_bulanan.'/bln' : 'Sesuai Agenda' }} · {{ $card['req_count'] }} syarat</small>
            </a>
        @endforeach
    </section>

    <section class="admin-grid-split">
        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Daftar Master Persyaratan — {{ $selectedCategory?->name ?? 'Semua Kategori' }} ({{ $selectedYear }})</h2>
                    <p>Menampilkan syarat Umum (semua kategori) &amp; Khusus {{ $selectedCategory?->name ?? '' }}</p>
                </div>
                <span class="admin-pill admin-pill-info">{{ $requirements->count() }} Item</span>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nama Dokumen Persyaratan</th>
                            <th>Tipe</th>
                            <th>! Wajib</th>
                            <th>Opsi NA</th>
                            <th>Versi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($requirements as $req)
                            @php
                                $isSelected = $editingRequirement?->id === $req->id;
                                $reqMeta = $categoryMetaResolver($req->category);
                            @endphp
                            <tr class="{{ $isSelected ? 'admin-row-selected' : '' }}">
                                <td><strong>{{ $req->nama_dokumen }}</strong></td>
                                <td>
                                    @if ($req->tipe === 'umum' || $req->category === null)
                                        <span class="admin-pill admin-pill-dark">Umum</span>
                                    @else
                                        <span class="admin-cat-badge admin-cat-{{ $reqMeta['key'] }}">{{ $reqMeta['short'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($req->is_wajib)
                                        <span class="admin-pill admin-pill-danger">! Wajib</span>
                                    @else
                                        <span class="admin-pill admin-pill-info">Opsional</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($req->bisa_tidak_berlaku)
                                        <span class="admin-pill admin-pill-warning">Ya · Alasan</span>
                                    @else
                                        <span style="color:#638092;">Tidak</span>
                                    @endif
                                </td>
                                <td>v{{ $req->versi ?? 1 }}</td>
                                <td>
                                    <a class="{{ $isSelected ? 'admin-btn-primary' : 'admin-btn-outline' }} admin-btn-sm" href="{{ route('admin.master-data.page', ['category' => $selectedCategory?->slug, 'req' => $req->id]) }}">
                                        {{ $isSelected ? 'Dipilih' : 'Edit' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="admin-empty">Belum ada persyaratan untuk kategori ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Form Edit Persyaratan</h2>
                    @if ($editingRequirement)
                        <p class="admin-mono" style="font-size:11px;font-weight:500;">requirement_masters #{{ $editingRequirement->id }} · v{{ $editingRequirement->versi ?? 1 }}</p>
                    @endif
                </div>
                @if ($editingRequirement)
                    <span class="admin-pill {{ $editingRequirement->is_active ? 'admin-pill-success' : 'admin-pill-neutral' }}">
                        {{ $editingRequirement->is_active ? '✓ Aktif' : 'Nonaktif' }}
                    </span>
                @endif
            </div>

            @if ($editingRequirement === null)
                <div class="admin-empty">Pilih salah satu persyaratan di tabel kiri untuk mengedit.</div>
            @else
                <form class="admin-stack" style="gap: 12px;" method="POST" action="{{ route('admin.master.requirements.update', ['requirementMaster' => $editingRequirement->id]) }}">
                    @csrf
                    @method('PUT')
                    <div class="admin-field">
                        <label for="edit-category">Kategori (category_id)</label>
                        <select id="edit-category" class="admin-select" name="category_id">
                            <option value="" @selected($editingRequirement->category_id === null)>Semua Kategori (Umum)</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected($editingRequirement->category_id === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-field">
                        <label for="edit-nama">Nama Dokumen (nama_dokumen) <span>*</span></label>
                        <input id="edit-nama" class="admin-input" type="text" name="nama_dokumen" value="{{ old('nama_dokumen', $editingRequirement->nama_dokumen) }}" required>
                    </div>

                    <div class="admin-form-row-2">
                        <div class="admin-field">
                            <label for="edit-tipe">Tipe (tipe)</label>
                            <select id="edit-tipe" class="admin-select" name="tipe">
                                <option value="umum" @selected($editingRequirement->tipe === 'umum')>umum</option>
                                <option value="khusus" @selected($editingRequirement->tipe === 'khusus')>khusus</option>
                            </select>
                        </div>
                        <div class="admin-field">
                            <label>Versi Aktif (Auto)</label>
                            <input class="admin-input" type="text" value="v{{ $editingRequirement->versi ?? 1 }} → v{{ ($editingRequirement->versi ?? 1) + 1 }} (Auto)" readonly style="background:#f5f9fc;">
                        </div>
                    </div>

                    <div>
                        <div class="admin-switch-row">
                            <span>Wajib (is_wajib)<small>Harus diunggah pendaftar</small></span>
                            <label class="admin-switch">
                                <input type="checkbox" name="is_wajib" value="1" @checked($editingRequirement->is_wajib)>
                                <span class="admin-switch-slider"></span>
                            </label>
                        </div>
                        <div class="admin-switch-row">
                            <span>Bisa "Tidak Berlaku" (bisa_na)<small>Izinkan opsi alasan NA</small></span>
                            <label class="admin-switch">
                                <input type="checkbox" name="bisa_tidak_berlaku" value="1" @checked($editingRequirement->bisa_tidak_berlaku)>
                                <span class="admin-switch-slider"></span>
                            </label>
                        </div>
                        <div class="admin-switch-row">
                            <span>Status (is_active)<small>Tampilkan pada formulir pengajuan</small></span>
                            <label class="admin-switch">
                                <input type="checkbox" name="is_active" value="1" @checked($editingRequirement->is_active)>
                                <span class="admin-switch-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="admin-info-box" style="font-size:11.5px;">
                        Menyimpan perubahan menaikkan versi &amp; mencatat diff di Audit Log tanpa mengubah pengajuan lama yang sudah dikirim.
                    </div>

                    <div class="admin-form-row-2">
                        <a class="admin-btn-outline" style="justify-content:center;" href="{{ route('admin.master-data.page', ['category' => $selectedCategory?->slug]) }}">Batal</a>
                        <button class="admin-btn-primary" type="submit">Simpan Perubahan</button>
                    </div>
                </form>
            @endif
        </article>
    </section>

    <div id="modal-new-req" class="admin-modal-backdrop" hidden>
        <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="modal-new-req-title">
            <div class="admin-modal-head">
                <h3 id="modal-new-req-title">Tambah Persyaratan Baru</h3>
                <button class="admin-modal-close" type="button" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <form class="admin-stack" style="gap: 12px;" method="POST" action="{{ route('admin.mou.requirements.store') }}">
                @csrf
                <div class="admin-field">
                    <label for="new-req-nama">Nama Dokumen <span>*</span></label>
                    <input id="new-req-nama" class="admin-input" type="text" name="nama_dokumen" required>
                </div>
                <div class="admin-form-row-2">
                    <div class="admin-field">
                        <label for="new-req-tipe">Tipe</label>
                        <select id="new-req-tipe" class="admin-select" name="tipe">
                            <option value="khusus">khusus</option>
                            <option value="umum">umum</option>
                        </select>
                    </div>
                    <div class="admin-field">
                        <label for="new-req-cat">Kategori</label>
                        <select id="new-req-cat" class="admin-select" name="category_id">
                            <option value="">Semua Kategori (Umum)</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected($selectedCategory?->id === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button class="admin-btn-primary" type="submit">Simpan Persyaratan</button>
            </form>
        </div>
    </div>

    <script>
        const newReqModal = document.getElementById('modal-new-req');
        document.querySelectorAll('[data-modal-open="modal-new-req"]').forEach((btn) => {
            btn.addEventListener('click', () => { newReqModal.hidden = false; });
        });
        newReqModal.addEventListener('click', (event) => {
            if (event.target === newReqModal || event.target.closest('[data-modal-close]')) {
                newReqModal.hidden = true;
            }
        });
    </script>
@endsection
