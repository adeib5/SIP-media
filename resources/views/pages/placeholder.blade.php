@extends('layouts.public')

@section('title', $title)

@section('content')
    <main class="placeholder-page">
        <a class="brand placeholder-brand" href="{{ route('home') }}" aria-label="Kembali ke SIP MEDIA">
            <span class="brand-mark" aria-hidden="true">SM</span>
            <span class="brand-copy">
                <strong>SIP MEDIA <span>— Diskominfo Kota Bandar Lampung</span></strong>
                <small>Sistem Informasi Pendaftaran, Verifikasi &amp; Monitoring Kerja Sama Media Massa</small>
            </span>
        </a>

        <section class="placeholder-card" aria-labelledby="placeholder-title">
            <span class="placeholder-symbol" aria-hidden="true">↗</span>
            <p class="eyebrow">SIP MEDIA · LAYANAN DIGITAL</p>
            <h1 id="placeholder-title">{{ $title }}</h1>
            <p>{{ $description }}</p>
            <p class="placeholder-note">Halaman ini akan dilengkapi pada tahap pengembangan berikutnya.</p>
            <a class="back-link" href="{{ route('home') }}">← Kembali ke halaman utama</a>
        </section>
    </main>
@endsection
