@extends('layouts.app')

@section('title', 'Kelola Laporan')
@section('heading', 'Kelola Laporan')
@section('subheading', 'Filter, urutkan, verifikasi, dan ekspor seluruh laporan.')

@section('actions')
    <a href="{{ route('admin.export.reports.excel', request()->query()) }}" class="btn btn-light btn-sm topbar-btn"><x-icon name="download" :size="16" /> Excel</a>
@endsection

@section('content')
    <div class="mini-stats">
        <div class="mini-stat"><span class="ic blue"><x-icon name="layers" :size="18" /></span><div><strong>{{ $stats['total'] }}</strong><small>Total laporan</small></div></div>
        <div class="mini-stat"><span class="ic amber"><x-icon name="clock" :size="18" /></span><div><strong>{{ $stats['pending'] }}</strong><small>Menunggu</small></div></div>
        <div class="mini-stat"><span class="ic teal"><x-icon name="check-circle" :size="18" /></span><div><strong>{{ $stats['approved'] }}</strong><small>Aktif</small></div></div>
        <div class="mini-stat"><span class="ic indigo"><x-icon name="sparkles" :size="18" /></span><div><strong>{{ $stats['resolved'] }}</strong><small>Selesai</small></div></div>
    </div>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="panel filter-panel">
        <div class="filters filters-6">
            <div class="input-icon">
                <x-icon name="search" :size="18" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul, deskripsi…">
            </div>
            <select class="input" name="type">
                <option value="">Semua jenis</option>
                <option value="lost" @selected(request('type') === 'lost')>Hilang</option>
                <option value="found" @selected(request('type') === 'found')>Ditemukan</option>
            </select>
            <select class="input" name="status">
                <option value="">Semua status</option>
                <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                <option value="approved" @selected(request('status') === 'approved')>Aktif</option>
                <option value="resolved" @selected(request('status') === 'resolved')>Selesai</option>
                <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
            </select>
            <select class="input" name="category">
                <option value="">Semua kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <select class="input" name="sort">
                <option value="">Terbaru</option>
                <option value="oldest" @selected(request('sort') === 'oldest')>Terlama</option>
                <option value="title" @selected(request('sort') === 'title')>Nama A–Z</option>
                <option value="event_date" @selected(request('sort') === 'event_date')>Tanggal terbaru</option>
            </select>
            <button class="btn btn-primary" type="submit"><x-icon name="filter" :size="17" /> Terapkan</button>
        </div>
        @if (request()->hasAny(['q', 'type', 'status', 'category', 'sort']))
            <div class="filter-summary">
                <span><x-icon name="filter" :size="15" /> Filter aktif · {{ $reports->total() }} hasil</span>
                <a href="{{ route('admin.reports.index') }}">Reset filter</a>
            </div>
        @endif
    </form>

    <div class="panel table-panel">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Pelapor</th>
                        <th>Kategori / Lokasi</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th class="right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        @php
                            $type = $report->normalizedType();
                            $status = $report->normalizedStatus();
                        @endphp
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-thumb">
                                        @if ($report->photo_url)
                                            <img src="{{ $report->photo_url }}" alt="">
                                        @else
                                            <x-icon name="image" :size="18" />
                                        @endif
                                    </span>
                                    <div>
                                        <a href="{{ route('reports.show', $report) }}" class="cell-title">{{ $report->title }}</a>
                                        <small class="muted">{{ \Illuminate\Support\Str::limit($report->description, 52) ?: 'Tanpa deskripsi' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge plain {{ $type }}">{{ $report->type_label }}</span></td>
                            <td>{{ $report->user?->name ?? '—' }}</td>
                            <td>
                                <small class="muted">{{ $report->category?->name ?? '—' }}</small><br>
                                <small class="muted">{{ $report->location?->name ?? '—' }}</small>
                            </td>
                            <td><small class="muted">{{ $report->event_date?->translatedFormat('d M Y') ?? $report->created_at->translatedFormat('d M Y') }}</small></td>
                            <td><span class="badge {{ $status }}">{{ $report->status_label }}</span></td>
                            <td>
                                <div class="row-actions">
                                    @if ($status === 'pending')
                                        <form method="POST" action="{{ route('admin.reports.approve', $report) }}">
                                            @csrf
                                            <button class="icon-btn ok" title="Setujui"><x-icon name="check" :size="17" /></button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.reports.reject', $report) }}">
                                            @csrf
                                            <button class="icon-btn" title="Tolak"><x-icon name="x" :size="17" /></button>
                                        </form>
                                    @endif
                                    <a href="{{ route('reports.show', $report) }}" class="icon-btn neutral" title="Lihat"><x-icon name="eye" :size="17" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty" style="padding:44px 12px">
                                    <x-icon name="inbox" :size="38" />
                                    <strong>Tidak ada laporan</strong>
                                    <span>Coba ubah filter pencarian.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $reports->links('vendor.pagination.findit') }}
@endsection
