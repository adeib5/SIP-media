@extends('layouts.admin')

@section('title', 'Akun Pengguna')
@section('active-nav', 'users')
@section('page-title', 'Akun pengguna')

@section('topbar-actions')
    <button class="admin-btn-primary" type="button" data-modal-open="modal-new-user">+ Tambah Akun Individual</button>
@endsection

@section('admin-content')
    <aside class="admin-banner-navy">
        <span aria-hidden="true">🛡</span>
        <div>
            <strong>Kebijakan Wajib — Satu Orang, Satu Akun &amp; Google Authenticator (Kontrol Keamanan #4):</strong>
            Dilarang membuat akun bersama (<em>shared account</em>). Setiap pengguna hanya diizinkan <strong>1 sesi aktif</strong> &amp; wajib verifikasi TOTP 6 digit.
        </div>
    </aside>

    <section class="admin-kpi-grid" aria-label="Statistik akun pengguna">
        <article class="admin-kpi-card">
            <div class="admin-kpi-top">
                <span class="admin-kpi-label">Total Akun Terdaftar</span>
                <span class="admin-kpi-icon is-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="9.5" cy="8.5" r="3" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 19.5c0-3 2.7-5 6-5s6 2 6 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
            </div>
            <div class="admin-kpi-value">{{ $allCount }}</div>
            <div class="admin-kpi-note">{{ $active2faCount }} Aktif · {{ $pending2faCount }} Belum Verifikasi 2FA</div>
        </article>

        <article class="admin-kpi-card">
            <div class="admin-kpi-top">
                <span class="admin-kpi-label">Pendaftar (Media Partner)</span>
                <span class="admin-kpi-icon is-teal" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.8"/><path d="M4 12h16M12 4a12 12 0 0 1 0 16M12 4a12 12 0 0 0 0 16" stroke="currentColor" stroke-width="1.6"/></svg></span>
            </div>
            <div class="admin-kpi-value">{{ $pendaftarCount }}</div>
            <div class="admin-kpi-note">100% akun individual PIC per media</div>
        </article>

        <article class="admin-kpi-card">
            <div class="admin-kpi-top">
                <span class="admin-kpi-label">Admin / Verifikator</span>
                <span class="admin-kpi-icon is-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3 19 6v5c0 4.5-2.9 7.8-7 10-4.1-2.2-7-5.5-7-10V6z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            </div>
            <div class="admin-kpi-value">{{ $adminCount }}</div>
            <div class="admin-kpi-note">Humas, Umum &amp; Tim Seleksi</div>
        </article>

        <article class="admin-kpi-card">
            <div class="admin-kpi-top">
                <span class="admin-kpi-label">Pejabat / Pimpinan</span>
                <span class="admin-kpi-icon is-amber" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8.5" r="3" stroke="currentColor" stroke-width="1.8"/><path d="M6.5 19.5c0-3 2.5-5 5.5-5s5.5 2 5.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
            </div>
            <div class="admin-kpi-value">{{ $pimpinanCount }}</div>
            <div class="admin-kpi-note">Kadis, Sekdin, Kabid &amp; PPK</div>
        </article>
    </section>

    <section class="admin-grid-split">
        <article class="admin-card admin-card-flush">
            <div class="admin-tabs-bar">
                <div class="admin-tabs">
                    <a class="admin-tab {{ $roleFilter === '' ? 'is-active' : '' }}" href="{{ route('admin.users.page') }}">Semua ({{ $allCount }})</a>
                    <a class="admin-tab {{ $roleFilter === 'admin' ? 'is-active' : '' }}" href="{{ route('admin.users.page', ['role' => 'admin']) }}">Admin / Verifikator ({{ $adminCount }})</a>
                    <a class="admin-tab {{ $roleFilter === 'pimpinan' ? 'is-active' : '' }}" href="{{ route('admin.users.page', ['role' => 'pimpinan']) }}">Pimpinan ({{ $pimpinanCount }})</a>
                    <a class="admin-tab {{ $roleFilter === 'pendaftar' ? 'is-active' : '' }}" href="{{ route('admin.users.page', ['role' => 'pendaftar']) }}">Pendaftar ({{ $pendaftarCount }})</a>
                </div>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Pengguna (Individual)</th>
                            <th>Role RBAC</th>
                            <th>2FA / Verifikasi</th>
                            <th>Terdaftar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $account)
                            @php
                                $roleName = $account->getRoleNames()->first() ?? 'pendaftar';
                                $isSelected = $editingUser?->id === $account->id;
                                $roleBadge = match ($roleName) {
                                    'pimpinan' => ['label' => 'Pejabat / Pimpinan', 'class' => 'admin-pill-info'],
                                    'admin' => ['label' => 'Admin / Verifikator', 'class' => 'admin-pill-info'],
                                    default => ['label' => 'Pendaftar', 'class' => 'admin-pill-neutral'],
                                };
                            @endphp
                            <tr class="{{ $isSelected ? 'admin-row-selected' : '' }}" style="cursor:pointer;" onclick="window.location.href='{{ route('admin.users.page', ['role' => $roleFilter, 'user' => $account->id]) }}'">
                                <td>
                                    <span class="admin-cell-title">{{ $account->name }}</span>
                                    <span class="admin-cell-sub">{{ $account->email }}</span>
                                </td>
                                <td><span class="admin-pill {{ $roleBadge['class'] }}">{{ $roleBadge['label'] }}</span></td>
                                <td>
                                    @if ($account->google2fa_enabled)
                                        <span class="admin-pill admin-pill-success">2FA Aktif</span>
                                    @else
                                        <span class="admin-pill admin-pill-warning">! Menunggu 2FA</span>
                                    @endif
                                </td>
                                <td style="font-size:12px;color:#557285;">{{ $account->created_at?->format('d M · H:i') ?? '-' }}</td>
                                <td>
                                    <span class="admin-pill {{ $account->google2fa_enabled ? 'admin-pill-success' : 'admin-pill-warning' }}">
                                        {{ $account->google2fa_enabled ? '✓ Aktif' : 'Pending' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="admin-empty">Belum ada akun pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Edit Akun Individual</h2>
                    @if ($editingUser)
                        <p class="admin-mono" style="font-size:11px;font-weight:500;">ID #{{ $editingUser->id }} · {{ $editingUser->email }}</p>
                    @endif
                </div>
                <span class="admin-pill admin-pill-info">🛡</span>
            </div>

            @if ($editingUser === null)
                <div class="admin-empty">Pilih pengguna pada tabel di kiri untuk mengedit.</div>
            @else
                @php $editingRole = $editingUser->getRoleNames()->first() ?? 'pendaftar'; @endphp
                <form class="admin-stack" style="gap:12px;" method="POST" action="{{ route('admin.users.update', ['targetUser' => $editingUser->id]) }}">
                    @csrf
                    @method('PUT')
                    <div class="admin-field">
                        <label for="edit-user-name">Nama Lengkap Pegawai / PIC <span>*</span></label>
                        <input id="edit-user-name" class="admin-input" type="text" name="name" value="{{ old('name', $editingUser->name) }}" required>
                    </div>
                    <div class="admin-field">
                        <label for="edit-user-email">Email Dinas Resmi <span>*</span></label>
                        <input id="edit-user-email" class="admin-input" type="email" name="email" value="{{ old('email', $editingUser->email) }}" required>
                    </div>
                    <div class="admin-field">
                        <label for="edit-user-role">Role Hak Akses (Spatie) <span>*</span></label>
                        <select id="edit-user-role" class="admin-select" name="role">
                            <option value="admin" @selected($editingRole === 'admin')>Admin / Verifikator (Humas)</option>
                            <option value="pimpinan" @selected($editingRole === 'pimpinan')>Pejabat / Pimpinan</option>
                            <option value="pendaftar" @selected($editingRole === 'pendaftar')>Pendaftar (Media Partner)</option>
                        </select>
                    </div>
                    <div class="admin-field">
                        <label>Unit Kerja / Media</label>
                        <input class="admin-input" type="text" value="{{ $editingUser->mediaProfile?->nama_perusahaan ?? 'Bidang Komunikasi & Humas' }}" readonly style="background:#f5f9fc;">
                    </div>

                    <div>
                        <div class="admin-switch-row">
                            <span>Status Akun Aktif</span>
                            <label class="admin-switch">
                                <input type="checkbox" checked disabled>
                                <span class="admin-switch-slider"></span>
                            </label>
                        </div>
                        <div class="admin-switch-row">
                            <span>Wajib Google Auth (2FA)</span>
                            <label class="admin-switch">
                                <input type="checkbox" checked disabled>
                                <span class="admin-switch-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="admin-form-row-2">
                        <button class="admin-btn-primary" type="submit">Simpan</button>
                        <button class="admin-btn-outline" type="submit" form="form-reset-2fa">Reset 2FA</button>
                    </div>
                </form>

                <form id="form-reset-2fa" method="POST" action="{{ route('admin.users.reset2fa', ['targetUser' => $editingUser->id]) }}" style="margin-top:8px;">
                    @csrf
                    <button class="admin-btn-outline" style="width:100%;justify-content:center;" type="submit">Cabut Sesi &amp; Reset Google Authenticator</button>
                </form>
            @endif
        </article>
    </section>

    <div id="modal-new-user" class="admin-modal-backdrop" hidden>
        <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="modal-new-user-title">
            <div class="admin-modal-head">
                <h3 id="modal-new-user-title">Tambah Akun Individual</h3>
                <button class="admin-modal-close" type="button" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <form class="admin-stack" style="gap: 12px;" method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="admin-field">
                    <label for="new-user-name">Nama Lengkap <span>*</span></label>
                    <input id="new-user-name" class="admin-input" type="text" name="name" required>
                </div>
                <div class="admin-field">
                    <label for="new-user-email">Email Resmi <span>*</span></label>
                    <input id="new-user-email" class="admin-input" type="email" name="email" required>
                </div>
                <div class="admin-form-row-2">
                    <div class="admin-field">
                        <label for="new-user-password">Kata Sandi <span>*</span></label>
                        <input id="new-user-password" class="admin-input" type="password" name="password" minlength="8" required>
                    </div>
                    <div class="admin-field">
                        <label for="new-user-role">Role <span>*</span></label>
                        <select id="new-user-role" class="admin-select" name="role">
                            <option value="admin">Admin / Verifikator</option>
                            <option value="pimpinan">Pejabat / Pimpinan</option>
                            <option value="pendaftar">Pendaftar</option>
                        </select>
                    </div>
                </div>
                <button class="admin-btn-primary" type="submit">Buat Akun Individual</button>
            </form>
        </div>
    </div>

    <script>
        const newUserModal = document.getElementById('modal-new-user');
        document.querySelectorAll('[data-modal-open="modal-new-user"]').forEach((btn) => {
            btn.addEventListener('click', () => { newUserModal.hidden = false; });
        });
        newUserModal.addEventListener('click', (event) => {
            if (event.target === newUserModal || event.target.closest('[data-modal-close]')) {
                newUserModal.hidden = true;
            }
        });
    </script>
@endsection
