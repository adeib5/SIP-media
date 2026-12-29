@extends('layouts.pendaftar')

@section('title', 'Agenda & Bukti Tayang')
@section('active-nav', 'agenda')
@section('page-title', 'Agenda, Bukti Tayang & MOU 3 Pihak')
@section('page-subtitle', 'Agenda dan laporan hanya tersedia setelah kemitraan berstatus berjalan.')

@section('portal-content')
    @forelse ($partnerships as $partnership)
        <section class="member-banner member-banner-success"><span class="member-banner-icon">✓</span><div><strong>{{ $partnership->submission?->category?->name ?? $portal['name'] }}</strong><p>MOU {{ $partnership->nomor_mou ?? 'belum tercatat' }} · Status {{ str($partnership->status_kerjasama)->headline() }}</p></div><span class="member-chip">{{ $partnership->tgl_selesai?->format('d M Y') ?? 'Tanpa tanggal akhir' }}</span></section>
    @empty
        <section class="member-banner member-banner-info"><span class="member-banner-icon">i</span><div><strong>Akses agenda belum aktif</strong><p>Agenda dan bukti tayang terbuka setelah pengajuan disetujui dan MOU 3 pihak berstatus berjalan.</p></div><a class="member-button member-button-outline" href="{{ route('pendaftar.repairs.page') }}">Lihat status pengajuan</a></section>
    @endforelse

    <div class="member-two-column">
        <section class="member-card">
            <div class="member-card-heading"><div><h2>Agenda Liputan</h2><p>Agenda yang sudah dibagikan untuk kemitraan aktif.</p></div></div>
            @if ($partnerships->isNotEmpty() && $agendas->isNotEmpty())
                <div class="member-agenda-list">
                    @foreach ($agendas as $agendaItem)
                        <article><span class="member-agenda-date">{{ $agendaItem->tanggal_kegiatan?->format('d M') }}</span><div><strong>{{ $agendaItem->judul }}</strong><p>{{ $agendaItem->deskripsi ?? $agendaItem->lokasi ?? 'Detail agenda tersedia melalui verifikator.' }}</p></div></article>
                    @endforeach
                </div>
            @else
                <div class="member-empty-state"><strong>Belum ada agenda untuk akun ini</strong><p>Agenda akan ditampilkan jika tersedia untuk kemitraan aktif Anda.</p></div>
            @endif
        </section>

        <section class="member-card">
            <div class="member-card-heading"><div><h2>Unggah Bukti Tayang</h2><p>Catat tautan berita dan bukti publikasi bulanan.</p></div></div>
            <div class="member-notice member-notice-info"><strong>Form laporan</strong><span>Pengiriman laporan dari halaman ini belum diaktifkan. Riwayat laporan tersimpan tetap dapat dilihat di bawah.</span></div>
            <div class="member-field"><span>Status kemitraan</span><div class="member-readonly">{{ $partnerships->isNotEmpty() ? 'Aktif' : 'Belum aktif' }}</div></div>
            <div class="member-field"><span>{{ $portal['qualification'][2]['label'] }}</span><div class="member-readonly">{{ $portal['qualification'][2]['value'] }}</div></div>
        </section>
    </div>

    <section class="member-card">
        <div class="member-card-heading"><div><h2>Riwayat Bukti Tayang</h2><p>Laporan yang telah tercatat pada kemitraan akun ini.</p></div></div>
        @if ($reports->isNotEmpty())
            <div class="member-table-wrap"><table class="member-table"><thead><tr><th>Periode</th><th>Judul</th><th>Agenda</th><th>Status</th></tr></thead><tbody>
                @foreach ($reports as $report)
                    <tr><td>{{ $report->bulan }}/{{ $report->tahun }}</td><td>{{ $report->judul_berita ?? 'Laporan bulanan' }}</td><td>{{ $report->agenda?->judul ?? '—' }}</td><td><span class="member-status">{{ str($report->status)->headline() }}</span></td></tr>
                @endforeach
            </tbody></table></div>
        @else
            <div class="member-empty-state"><strong>Belum ada bukti tayang tercatat</strong><p>Laporan akan muncul setelah dikirim melalui fitur yang tersedia.</p></div>
        @endif
    </section>
@endsection
