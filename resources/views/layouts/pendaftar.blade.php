@extends('layouts.public')

@section('content')
    @php
        $revisionCount = $submissions->where('status', 'revisi')->count();
        $activePage = trim($__env->yieldContent('active-nav'));
        $navigationGroups = [
            'UTAMA' => [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'pendaftar.dashboard', 'count' => 0],
                ['key' => 'profile', 'label' => 'Profil Perusahaan', 'icon' => 'profile', 'route' => 'pendaftar.profile.page', 'count' => 0],
                ['key' => 'submissions', 'label' => 'Pengajuan Kerjasama', 'icon' => 'submission', 'route' => 'pendaftar.submissions.page', 'count' => $submissions->count()],
                ['key' => 'repairs', 'label' => 'Perbaikan & Riwayat', 'icon' => 'repair', 'route' => 'pendaftar.repairs.page', 'count' => $revisionCount],
            ],
            'MITRA AKTIF' => [
                ['key' => 'agenda', 'label' => 'Agenda & Bukti Tayang', 'icon' => 'agenda', 'route' => 'pendaftar.agenda.page', 'count' => 0],
                ['key' => 'notifications', 'label' => 'Notifikasi', 'icon' => 'notification', 'route' => 'pendaftar.notifications.page', 'count' => $activityCount],
            ],
            'BANTUAN' => [
                ['key' => 'faq', 'label' => 'FAQ & Bantuan', 'icon' => 'faq', 'route' => 'pendaftar.faq.page', 'count' => 0],
            ],
        ];
    @endphp

    <div class="member-shell">
        <aside class="member-sidebar">
            <a class="member-brand" href="{{ route('pendaftar.dashboard') }}">
                <span class="member-brand-mark">SM</span>
                <span><strong>SIP MEDIA</strong><small>Diskominfo Bandar Lampung</small></span>
            </a>

            <div class="member-portal-tag">
                <span class="member-portal-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="8.5"></circle>
                        <path d="M3.8 12h16.4M12 3.5c2.2 2.4 3.3 5.2 3.3 8.5s-1.1 6.1-3.3 8.5c-2.2-2.4-3.3-5.2-3.3-8.5s1.1-6.1 3.3-8.5Z"></path>
                    </svg>
                </span>
                <span><strong>{{ $portal['sidebar_name'] ?? $portal['name'] }}</strong><small>{{ $portal['qualification'][1]['value'] }} · Khusus</small></span>
            </div>

            <nav class="member-navigation" aria-label="Navigasi portal pendaftar">
                @foreach ($navigationGroups as $group => $items)
                    <div class="member-navigation-group">
                        <p>{{ $group }}</p>
                        @foreach ($items as $item)
                            <a class="member-nav-link {{ $activePage === $item['key'] ? 'is-active' : '' }}" href="{{ route($item['route']) }}">
                                <span class="member-nav-icon" aria-hidden="true">
                                    @switch($item['icon'])
                                        @case('dashboard')
                                            <svg viewBox="0 0 24 24" fill="none"><rect x="4" y="4" width="6" height="6" rx="1"></rect><rect x="14" y="4" width="6" height="6" rx="1"></rect><rect x="4" y="14" width="6" height="6" rx="1"></rect><rect x="14" y="14" width="6" height="6" rx="1"></rect></svg>
                                            @break
                                        @case('profile')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M5 20V5h14v15M3 20h18M9 8h2m2 0h2m-6 4h2m2 0h2m-6 4h2m2 0h2"></path></svg>
                                            @break
                                        @case('submission')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20H6zM14 3.5v4h4M9 12h6m-6 4h6"></path></svg>
                                            @break
                                        @case('repair')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M20 7v5h-5M4 17v-5h5"></path><path d="M6.2 9a6.5 6.5 0 0 1 11-2L20 12M4 12l2.8 5a6.5 6.5 0 0 0 11-2"></path></svg>
                                            @break
                                        @case('agenda')
                                            <svg viewBox="0 0 24 24" fill="none"><rect x="4" y="6" width="16" height="14" rx="2"></rect><path d="M8 3.5v5M16 3.5v5M4 10h16"></path></svg>
                                            @break
                                        @case('notification')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"></path></svg>
                                            @break
                                        @case('faq')
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5h6a3 3 0 0 1 3 3v11a3 3 0 0 0-3-3H4zM20 5.5h-4a3 3 0 0 0-3 3v11a3 3 0 0 1 3-3h4z"></path></svg>
                                            @break
                                    @endswitch
                                </span>
                                <span class="member-nav-label">{{ $item['label'] }}</span>
                                @if ($item['count'] > 0)
                                    <span class="member-nav-count">{{ $item['count'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div class="member-sidebar-bottom">
                <div class="member-security-mini">
                    <span class="member-security-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 19 6v5c0 4.5-2.9 7.8-7 10-4.1-2.2-7-5.5-7-10V6z"></path><path d="m9 12 2 2 4-4"></path></svg>
                    </span>
                    <span><strong>Google Auth 2FA {{ $user->google2fa_enabled ? 'Aktif' : 'Belum Aktif' }}</strong><small>{{ $user->google2fa_enabled ? '1 Akun · 1 Sesi' : 'Aktifkan keamanan akun' }}</small></span>
                </div>
                <div class="member-user-row">
                    <div class="member-user-mini">
                        <span class="member-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                        <span><strong>{{ $user->name }}</strong><small>{{ $profile?->nama_perusahaan ?? 'Profil perusahaan' }}</small></span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="member-logout-icon" type="submit" aria-label="Keluar dari akun">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M13 5h5a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-5M10 8l4 4-4 4m4-4H3"></path></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="member-main">
            <header class="member-topbar {{ $activePage === 'faq' ? 'member-topbar-faq' : '' }}">
                <div class="member-breadcrumb {{ $activePage === 'faq' ? 'member-breadcrumb-faq' : '' }}">
                    @if (in_array($activePage, ['dashboard', 'faq', 'profile'], true) || View::hasSection('topbar-heading'))
                        <div class="member-topbar-heading-wrap">
                            <strong>{{ html_entity_decode(trim($__env->yieldContent('page-title'))) }}</strong>
                            @if ($activePage === 'faq' || View::hasSection('topbar-heading'))
                                <small>{{ html_entity_decode(trim($__env->yieldContent('page-subtitle'))) }}</small>
                            @endif
                        </div>
                    @else
                        <strong>{{ $portal['name'] }}</strong>
                        <span>·</span>
                        <span>Portal Pendaftar</span>
                    @endif
                </div>
                <div class="member-top-actions">
                    <span class="member-pill member-pill-success">{{ $user->google2fa_enabled ? '✓ 2FA Aktif · 1 Sesi' : '2FA Belum Aktif' }}</span>
                    <span class="member-pill">TA {{ now()->year }}</span>
                    <a class="member-icon-button member-bell-link" href="{{ route('pendaftar.notifications.page') }}" aria-label="Buka notifikasi">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="16" height="16"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                        @if ($activityCount > 0)
                            <span class="member-bell-badge">{{ $activityCount > 99 ? '99+' : $activityCount }}</span>
                        @endif
                    </a>
                    <a class="member-account-link" href="{{ route('pendaftar.account.page') }}">
                        <span class="member-avatar member-avatar-small">{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                        <span>{{ $user->name }}</span>
                    </a>
                </div>
            </header>

            <main class="member-content">
                @if (! in_array($activePage, ['dashboard', 'faq', 'profile'], true) && ! View::hasSection('topbar-heading'))
                    <header class="member-page-heading">
                        <div>
                            <p>{{ $portal['name'] }} · SIP MEDIA</p>
                            <h1>@yield('page-title')</h1>
                            <span>@yield('page-subtitle')</span>
                        </div>
                        <div class="member-page-actions">@yield('page-actions')</div>
                    </header>
                @endif

                @yield('portal-content')
            </main>
        </div>
    </div>
@endsection
