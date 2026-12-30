@extends('layouts.pendaftar')

@section('title', 'Notifikasi')
@section('active-nav', 'notifications')
@section('topbar-heading', '1')
@section('page-title', 'Notifikasi & Pengingat Sistem')
@section('page-subtitle', 'Pantau seluruh pembaruan otomatis terkait akun 2FA, revisi dokumen, MOU & agenda '.$portal['name'])

@section('portal-content')
    @php
        $notificationItems = collect();

        foreach ($submissions as $sub) {
            if ($sub->status === 'revisi') {
                $notificationItems->push([
                    'category' => 'revisi',
                    'tone' => 'warning',
                    'title' => 'Permintaan Perbaikan Dokumen'.($sub->batas_revisi ? ' — Batas '.$sub->batas_revisi->format('d M Y') : ''),
                    'badge' => 'Revisi & Tenggat',
                    'time' => $sub->updated_at?->diffForHumans() ?? 'Baru saja',
                    'body' => $sub->rekomendasi_verifikator ?: 'Verifikator meminta perbaikan berkas pada pengajuan '.$sub->nomor_registrasi.'. Dokumen yang sudah Valid tetap terkunci otomatis.',
                    'action_label' => 'Perbaiki Dokumen Sekarang',
                    'action_url' => route('pendaftar.repairs.page'),
                    'action_primary' => true,
                    'unread' => true,
                ]);
            }
        }

        foreach ($activities as $activity) {
            $desc = (string) $activity->description;
            $isRevision = str_contains($desc, 'revisi') || str_contains($desc, 'returned');
            $isSecurity = str_contains($desc, '2fa') || str_contains($desc, 'login') || str_contains($desc, 'password');
            $category = $isRevision ? 'revisi' : ($isSecurity ? 'security' : 'status');
            $tone = $isRevision ? 'warning' : ($isSecurity ? 'success' : 'info');
            $badge = $isRevision ? 'Revisi & Tenggat' : ($isSecurity ? 'Keamanan 2FA' : 'Status Verifikasi');
            $title = match (true) {
                str_contains($desc, 'submission.created') => 'Pemeriksaan Administrasi Dimulai',
                str_contains($desc, 'submission.resubmitted') => 'Berkas Revisi Berhasil Dikirim Ulang',
                str_contains($desc, 'submission.verified') => 'Status Pengajuan Telah Diverifikasi',
                str_contains($desc, 'media_profile.updated') => 'Profil Perusahaan Diperbarui',
                str_contains($desc, 'monthly_report.created') => 'Bukti Tayang Tercatat di Sistem',
                default => str($desc)->replace('.', ' · ')->replace('_', ' ')->headline()->toString(),
            };
            $actionUrl = $isRevision
                ? route('pendaftar.repairs.page')
                : ($isSecurity ? route('pendaftar.account.page') : route('pendaftar.submissions.page'));

            $notificationItems->push([
                'category' => $category,
                'tone' => $tone,
                'title' => $title,
                'badge' => $badge,
                'time' => $activity->created_at?->format('d M Y · H:i') ?? '—',
                'body' => 'Aktivitas tercatat otomatis pada audit log akun '.$user->email.'.',
                'action_label' => $isRevision ? 'Perbaiki Dokumen Sekarang' : 'Lihat Detail',
                'action_url' => $actionUrl,
                'action_primary' => $isRevision,
                'unread' => $lastSeenId === 0 || $activity->id > $lastSeenId,
            ]);
        }

        if ($user->google2fa_enabled && ! $notificationItems->contains(fn ($i) => $i['category'] === 'security')) {
            $notificationItems->push([
                'category' => 'security',
                'tone' => 'success',
                'title' => 'Verifikasi Google Authenticator Aktif',
                'badge' => 'Keamanan 2FA',
                'time' => $user->created_at?->format('d M Y') ?? '—',
                'body' => 'Login 2FA TOTP diaktifkan pada perangkat akun individual Anda — maks. 1 sesi aktif.',
                'action_label' => 'Lihat Detail',
                'action_url' => route('pendaftar.account.page'),
                'action_primary' => false,
                'unread' => false,
            ]);
        }

        $totalCount = $notificationItems->count();
        $unreadItemsCount = $notificationItems->where('unread', true)->count();
        $revisionSubmission = $submissions->firstWhere('status', 'revisi');
        $deadlineValue = $revisionSubmission?->batas_revisi?->format('d M') ?? '—';
        $deadlineSub = $revisionSubmission?->nomor_registrasi ?? ($latestSubmission?->nomor_registrasi ?? 'Tidak ada tenggat aktif');
    @endphp

    @if (session('status'))
        <section class="member-banner member-banner-success" role="status">
            <span class="member-banner-icon">✓</span>
            <div><strong>Berhasil</strong><p>{{ session('status') }}</p></div>
        </section>
    @endif

    {{-- 4 KPI Cards --}}
    <section class="mn-kpi-grid" aria-label="Ringkasan notifikasi">
        <article class="mn-kpi-card">
            <div class="mn-kpi-top">
                <span>Belum Dibaca</span>
                <span class="mn-kpi-icon is-pink" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <strong>{{ $unreadBeforeOpen }}</strong>
            <small>{{ $submissions->where('status', 'revisi')->count() > 0 ? $submissions->where('status', 'revisi')->count().' prioritas tinggi' : 'Semua ditandai terbaca' }}</small>
        </article>

        <article class="mn-kpi-card">
            <div class="mn-kpi-top">
                <span>Tenggat / Jadwal</span>
                <span class="mn-kpi-icon is-amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.8"/><path d="M12 7.5V12l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </span>
            </div>
            <strong>{{ $deadlineValue }}</strong>
            <small>{{ $deadlineSub }}</small>
        </article>

        <article class="mn-kpi-card">
            <div class="mn-kpi-top">
                <span>Total Notifikasi TA {{ now()->year }}</span>
                <span class="mn-kpi-icon is-blue" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="5.5" width="17" height="13" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <strong>{{ $totalCount }}</strong>
            <small>Tersimpan pada audit log akun</small>
        </article>

        <article class="mn-kpi-card">
            <div class="mn-kpi-top">
                <span>Status Kanal Notifikasi</span>
                <span class="mn-kpi-icon is-green" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.8"/><path d="m8.7 12.2 2.2 2.2 4.5-4.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <strong class="is-compact">Aktif Penuh</strong>
            <small>Dashboard · Email · WhatsApp</small>
        </article>
    </section>

    {{-- Main 2-Column Layout --}}
    <div class="mn-grid">
        <section class="mn-card">
            <div class="mn-filter-row">
                <div class="mn-filter-tabs" role="tablist">
                    <button class="mn-filter-tab is-active" type="button" data-mn-filter="all">Semua ({{ $totalCount }})</button>
                    <button class="mn-filter-tab is-pink" type="button" data-mn-filter="unread">Belum Dibaca ({{ $unreadItemsCount }})</button>
                    <button class="mn-filter-tab" type="button" data-mn-filter="revisi">Revisi &amp; Tenggat</button>
                    <button class="mn-filter-tab" type="button" data-mn-filter="status">Status &amp; MOU</button>
                    <button class="mn-filter-tab" type="button" data-mn-filter="security">Keamanan 2FA</button>
                </div>
                <button class="mn-btn-outline" type="button" id="mn-mark-read">Tandai Semua Dibaca</button>
            </div>

            <div class="mn-list" id="mn-list">
                @forelse ($notificationItems as $item)
                    <article
                        class="mn-item is-{{ $item['tone'] }}"
                        data-mn-category="{{ $item['category'] }}"
                        data-mn-unread="{{ $item['unread'] ? '1' : '0' }}"
                    >
                        <div class="mn-item-main">
                            <h3>{{ $item['title'] }}</h3>
                            <div class="mn-item-meta">
                                <span class="mn-pill is-{{ $item['tone'] }}">{{ $item['badge'] }}</span>
                                <small>{{ $item['time'] }}</small>
                            </div>
                            <p>{{ $item['body'] }}</p>
                            <span class="mn-via">Dikirim via: Dashboard</span>
                        </div>
                        <div class="mn-item-action">
                            <a class="{{ $item['action_primary'] ? 'mn-btn-primary' : 'mn-btn-outline' }}" href="{{ $item['action_url'] }}">
                                {{ $item['action_label'] }}
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="member-empty-state">
                        <strong>Belum ada notifikasi baru</strong>
                        <p>Perubahan profil, pengajuan, dan tindakan lain akan muncul setelah tercatat di audit log.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <aside class="mn-card mn-pref-card">
            <h2>Preferensi Notifikasi</h2>
            <p class="mn-pref-sub">Atur kanal penerimaan untuk pembaruan otomatis &amp; peringatan login 2FA.</p>

            <form method="POST" action="{{ route('pendaftar.notifications.preferences') }}" class="mn-pref-form">
                @csrf
                <div class="mn-switch-row">
                    <div>
                        <strong>Dashboard Dalam Aplikasi</strong>
                        <small>Wajib aktif</small>
                    </div>
                    <label class="mn-switch">
                        <input type="checkbox" checked disabled>
                        <span></span>
                    </label>
                </div>

                <div class="mn-switch-row">
                    <div>
                        <strong>Email Perusahaan Resmi</strong>
                        <small>{{ $user->email }}</small>
                    </div>
                    <label class="mn-switch">
                        <input type="checkbox" name="email" value="1" @checked($notificationPrefs['email'] ?? true)>
                        <span></span>
                    </label>
                </div>

                <div class="mn-switch-row">
                    <div>
                        <strong>WhatsApp / SMS Pengingat</strong>
                        <small>{{ $profile?->kontak_pic ?: 'Belum diisi' }}</small>
                    </div>
                    <label class="mn-switch">
                        <input type="checkbox" name="whatsapp" value="1" @checked($notificationPrefs['whatsapp'] ?? true)>
                        <span></span>
                    </label>
                </div>

                <div class="mn-switch-row">
                    <div>
                        <strong>Pengingat H-2 Tenggat Revisi</strong>
                        <small>Otomatis aktif</small>
                    </div>
                    <label class="mn-switch">
                        <input type="checkbox" name="reminder_h2" value="1" @checked($notificationPrefs['reminder_h2'] ?? true)>
                        <span></span>
                    </label>
                </div>

                <div class="mn-switch-row">
                    <div>
                        <strong>Peringatan Login Perangkat Baru</strong>
                        <small>Wajib (Google Auth 2FA)</small>
                    </div>
                    <label class="mn-switch">
                        <input type="checkbox" checked disabled>
                        <span></span>
                    </label>
                </div>

                <button class="mn-btn-primary mn-btn-full" type="submit">Simpan Preferensi Notifikasi</button>
            </form>
        </aside>
    </div>

    <script>
        const tabs = document.querySelectorAll('[data-mn-filter]');
        const items = document.querySelectorAll('#mn-list [data-mn-category]');
        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                tabs.forEach((t) => t.classList.remove('is-active'));
                tab.classList.add('is-active');
                const filter = tab.getAttribute('data-mn-filter');
                items.forEach((item) => {
                    const match = filter === 'all'
                        || (filter === 'unread' && item.getAttribute('data-mn-unread') === '1')
                        || item.getAttribute('data-mn-category') === filter;
                    item.hidden = !match;
                });
            });
        });

        const markBtn = document.getElementById('mn-mark-read');
        if (markBtn) {
            markBtn.addEventListener('click', () => {
                items.forEach((item) => item.setAttribute('data-mn-unread', '0'));
                const unreadTab = document.querySelector('[data-mn-filter="unread"]');
                if (unreadTab) unreadTab.textContent = 'Belum Dibaca (0)';
                markBtn.textContent = 'Semua Sudah Dibaca';
                markBtn.disabled = true;
            });
        }
    </script>
@endsection
