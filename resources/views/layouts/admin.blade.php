@extends('layouts.public')

@section('content')
    @php
        $activePage = trim($__env->yieldContent('active-nav'));
        $adminUser = $user ?? auth()->user();
        $initials = collect(explode(' ', trim($adminUser->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        if ($initials === '') {
            $initials = 'AD';
        }

        $unreadCount = (int) ($unreadNotificationCount ?? 0);
        $navGroups = [
            'OPERASIONAL' => [
                ['key' => 'dashboard', 'label' => 'Dashboard Operasional', 'icon' => 'grid', 'route' => 'admin.dashboard'],
                ['key' => 'queue', 'label' => 'Antrean Pengajuan', 'icon' => 'inbox', 'route' => 'admin.queue'],
                ['key' => 'review', 'label' => 'Pemeriksaan Dokumen', 'icon' => 'eye', 'route' => 'admin.review'],
            ],
            'KERJA SAMA' => [
                ['key' => 'mou', 'label' => 'Aktivasi MOU & Mitra', 'icon' => 'shield-check', 'route' => 'admin.mou'],
                ['key' => 'agenda', 'label' => 'Agenda & Bukti Tayang', 'icon' => 'calendar', 'route' => 'admin.agendas.page'],
                ['key' => 'reports', 'label' => 'Laporan & Ekspor', 'icon' => 'download', 'route' => 'admin.reports.page'],
            ],
            'PENGATURAN' => [
                ['key' => 'master', 'label' => 'Kategori & Master Syarat', 'icon' => 'book', 'route' => 'admin.master-data.page'],
                ['key' => 'users', 'label' => 'Akun Pengguna', 'icon' => 'users', 'route' => 'admin.users.page'],
            ],
        ];
    @endphp

    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Sidebar Admin SIP MEDIA">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <span class="admin-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 28 28" fill="none">
                        <circle cx="14" cy="14" r="10.5" fill="#0b77a6"/>
                        <path d="M7.5 14c0-3.6 2.9-6.5 6.5-6.5 2.5 0 4.7 1.4 5.8 3.5" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/>
                        <path d="M10.2 14c0-2.1 1.7-3.8 3.8-3.8 1.5 0 2.8.8 3.4 2.1" stroke="#b9ebff" stroke-width="2" stroke-linecap="round"/>
                        <path d="M14 14l4.5 5.2" stroke="#e11d62" stroke-width="2.2" stroke-linecap="round"/>
                        <circle cx="14" cy="14" r="2.2" fill="#ffffff"/>
                    </svg>
                </span>
                <span class="admin-brand-text">
                    <strong>SIP MEDIA</strong>
                    <small>Diskominfo Bandar Lampung</small>
                </span>
            </a>

            <div class="admin-role-card">
                <span class="admin-role-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 19 6v5c0 4.5-2.9 7.8-7 10-4.1-2.2-7-5.5-7-10V6z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <span>
                    <strong>Role 2 · Admin / Verifikator</strong>
                    <small>1 Portal · 5 Jenis Media</small>
                </span>
            </div>

            <nav class="admin-nav" aria-label="Navigasi admin">
                @foreach ($navGroups as $groupLabel => $items)
                    <div class="admin-nav-group">
                        <p>{{ $groupLabel }}</p>
                        @foreach ($items as $item)
                            <a class="admin-nav-link {{ $activePage === $item['key'] ? 'is-active' : '' }}" href="{{ route($item['route']) }}">
                                <span class="admin-nav-icon" aria-hidden="true">
                                    @switch($item['icon'])
                                        @case('grid')
                                            <svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7"/></svg>
                                            @break
                                        @case('inbox')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M5 4h14l2 10v6H3v-6L5 4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M3 14h5l1.5 2.5h5L16 14h5" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                                            @break
                                        @case('eye')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>
                                            @break
                                        @case('shield-check')
                                            <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.7"/><path d="m8.8 12.2 2.2 2.2 4.4-4.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            @break
                                        @case('calendar')
                                            <svg viewBox="0 0 24 24" fill="none"><rect x="4" y="5.5" width="16" height="15" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M8 3.5v4M16 3.5v4M4 10h16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                            @break
                                        @case('download')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M12 4v11m0 0-4-4m4 4 4-4M4.5 19.5h15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            @break
                                        @case('book')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M5 4.5h5.5a3 3 0 0 1 3 3v12a2.5 2.5 0 0 0-2.5-2.5H5V4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M19 4.5h-5.5a3 3 0 0 0-3 3v12a2.5 2.5 0 0 1 2.5-2.5H19V4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                                            @break
                                        @case('users')
                                            <svg viewBox="0 0 24 24" fill="none"><circle cx="9.5" cy="8.5" r="3" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 19.5c0-3 2.7-5 6-5s6 2 6 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M16 8.8a2.5 2.5 0 0 1 0 4.4M18 14.8c1.7.6 2.8 2.1 2.8 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                            @break
                                    @endswitch
                                </span>
                                <span class="admin-nav-label">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div class="admin-sidebar-footer">
                <div class="admin-2fa-card">
                    <span class="admin-2fa-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 19 6v5c0 4.5-2.9 7.8-7 10-4.1-2.2-7-5.5-7-10V6z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span>
                        <strong>Google Auth 2FA {{ $adminUser->google2fa_enabled ? 'Aktif' : 'Belum Aktif' }}</strong>
                        <small>Akun Individual · HTTPS</small>
                    </span>
                </div>

                <div class="admin-user-row">
                    <div class="admin-user-info">
                        <span class="admin-avatar">{{ $initials }}</span>
                        <span>
                            <strong>{{ $adminUser->name }}</strong>
                            <small>Admin / Verifikator · Humas</small>
                        </span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="admin-logout-btn" type="submit" title="Keluar dari akun" aria-label="Keluar dari akun">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M14 5h4a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-4M10 8l4 4-4 4m4-4H4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <h1 class="admin-topbar-title">@yield('page-title', 'Dashboard Admin')</h1>
                <div class="admin-topbar-actions">
                    @yield('topbar-actions')
                    <span class="admin-topbar-pill">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="5.5" width="16" height="15" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 3.5v4M16 3.5v4M4 10h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        TA {{ $selectedYear ?? now()->year }}
                    </span>
                    <a class="admin-bell-btn" href="{{ route('admin.notifications.page') }}" aria-label="Notifikasi Admin">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @if ($unreadCount > 0)
                            <span class="admin-bell-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                        @endif
                    </a>
                    <a class="admin-profile-pill" href="{{ route('admin.profile.page') }}">
                        <span class="admin-avatar admin-avatar-sm">{{ $initials }}</span>
                        <span>{{ $adminUser->name }}</span>
                    </a>
                </div>
            </header>

            <main class="admin-content">
                @if (session('status'))
                    <div class="admin-flash admin-flash-success" role="status">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="admin-flash admin-flash-error" role="alert">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="admin-flash admin-flash-error" role="alert">
                        <strong>Periksa kembali isian formulir:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('admin-content')
            </main>
        </div>
    </div>
@endsection
