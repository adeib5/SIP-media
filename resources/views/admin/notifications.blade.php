@extends('layouts.admin')

@section('title', 'Notifikasi Admin')
@section('active-nav', '')
@section('page-title', 'Notifikasi & Log Aktivitas')

@section('admin-content')
    <article class="admin-card">
        <div class="admin-card-head">
            <div>
                <h2>Aktivitas Sistem Terbaru</h2>
                <p>Seluruh notifikasi telah ditandai sudah dibaca saat halaman ini dibuka.</p>
            </div>
            <span class="admin-pill admin-pill-success">{{ $activities->count() }} Aktivitas</span>
        </div>

        <div class="admin-timeline-list">
            @forelse ($activities as $activity)
                <div class="admin-timeline-item">
                    <span class="admin-timeline-dot" aria-hidden="true"></span>
                    <div>
                        <strong>{{ str($activity->description)->replace('.', ' · ')->replace('_', ' ')->headline() }}</strong>
                        <div style="color:#627f92; font-size:12px; margin-top:2px;">
                            {{ $activity->created_at?->format('d M Y · H:i') }}
                            @if ($activity->causer)
                                · oleh {{ $activity->causer->name }}
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="admin-empty">Belum ada aktivitas tercatat.</p>
            @endforelse
        </div>
    </article>
@endsection
