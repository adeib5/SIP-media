@extends('layouts.pendaftar')

@section('title', 'Notifikasi')
@section('active-nav', 'notifications')
@section('page-title', 'Notifikasi & Pengingat Sistem')
@section('page-subtitle', 'Aktivitas akun yang tercatat pada SIP MEDIA.')

@section('portal-content')
    <section class="member-stat-grid member-stat-grid-three">
        <article class="member-stat-card"><span>Aktivitas tercatat</span><strong>{{ $activities->count() }}</strong><small>Aktivitas terbaru akun ini</small></article>
        <article class="member-stat-card"><span>Status 2FA</span><strong>{{ $user->google2fa_enabled ? 'Aktif' : 'Belum aktif' }}</strong><small>Keamanan akun individual</small></article>
        <article class="member-stat-card"><span>Pengajuan terakhir</span><strong>{{ $latestSubmission ? str($latestSubmission->status)->headline() : 'Belum ada' }}</strong><small>{{ $latestSubmission?->nomor_registrasi ?? 'Belum ada nomor registrasi' }}</small></article>
    </section>

    <section class="member-card">
        <div class="member-card-heading"><div><h2>Aktivitas Terbaru</h2><p>Daftar berasal dari audit log aktivitas akun, bukan email atau WhatsApp.</p></div><span class="member-chip">Read-only</span></div>
        @if ($activities->isNotEmpty())
            <div class="member-activity-list">
                @foreach ($activities as $activity)
                    <article><span class="member-activity-mark">•</span><div><strong>{{ str($activity->description)->replace('_', ' ')->headline() }}</strong><p>{{ $activity->created_at?->format('d M Y · H:i') }} · Aktivitas tercatat pada akun ini.</p></div></article>
                @endforeach
            </div>
        @else
            <div class="member-empty-state"><span>♧</span><strong>Belum ada aktivitas baru</strong><p>Perubahan profil, pengajuan, dan tindakan lain akan muncul setelah tercatat di audit log.</p></div>
        @endif
    </section>

    <section class="member-card member-note-card"><strong>Preferensi kanal notifikasi</strong><p>Pengiriman email dan WhatsApp belum dikonfigurasi. Untuk saat ini, pantau status melalui dashboard dan halaman riwayat.</p></section>
@endsection
