@extends('layouts.app')

@php
    $mine = request()->boolean('mine');
    $me = auth()->user();
    $query = request()->query();
@endphp

@section('title', $mine ? 'Laporan Saya' : 'Daftar Laporan')
@section('heading', $mine ? 'Laporan Saya' : 'Daftar Laporan')
@section('subheading', $mine ? 'Semua laporan yang pernah kamu buat.' : 'Cari barang hilang atau temuan di lingkungan sekolah.')

@section('actions')
    @if ($me->isStaff())
        <a href="{{ route('admin.export.reports.excel', $query) }}" class="btn btn-light btn-sm topbar-btn" title="Export Excel">
            <x-icon name="download" :size="16" /> Excel
        </a>
    @endif
    <a href="{{ route('reports.create') }}" class="btn btn-primary btn-sm topbar-btn">
        <x-icon name="plus-circle" :size="16" /> Buat
    </a>
@endsection

@section('content')
    <div class="tabs">
        <a class="tab {{ ! $mine && ! request('type') ? 'on' : '' }}" href="{{ route('reports.index') }}">Semua</a>
        <a class="tab {{ ! $mine && request('type') === 'lost' ? 'on' : '' }}" href="{{ route('reports.index', array_merge(request()->except(['mine', 'page', 'type']), ['type' => 'lost'])) }}">Barang Hilang</a>
        <a class="tab {{ ! $mine && request('type') === 'found' ? 'on' : '' }}" href="{{ route('reports.index', array_merge(request()->except(['mine', 'page', 'type']), ['type' => 'found'])) }}">Barang Ditemukan</a>
        <a class="tab {{ $mine ? 'on' : '' }}" href="{{ route('reports.index', ['mine' => 1]) }}">Laporan Saya</a>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="filters filters-5">
        @if ($mine)<input type="hidden" name="mine" value="1">@endif
        @if (request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif

        <div class="input-icon">
            <x-icon name="search" :size="18" />
            <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau ciri barang…">
        </div>
        <select class="input" name="category">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select class="input" name="location">
            <option value="">Semua lokasi</option>
            @foreach ($locations as $l)
                <option value="{{ $l->id }}" @selected(request('location') == $l->id)>{{ $l->name }}</option>
            @endforeach
        </select>
        <select class="input" name="sort" aria-label="Urutkan">
            <option value="">Terbaru</option>
            <option value="oldest" @selected(request('sort') === 'oldest')>Terlama</option>
            <option value="title" @selected(request('sort') === 'title')>Nama A–Z</option>
            <option value="event_date" @selected(request('sort') === 'event_date')>Tanggal terbaru</option>
            <option value="event_date_asc" @selected(request('sort') === 'event_date_asc')>Tanggal terlama</option>
        </select>
        <button class="btn btn-primary" type="submit"><x-icon name="search" :size="18" /> Cari</button>
    </form>

    @if (request()->hasAny(['q', 'category', 'location', 'sort']))
        <div class="filter-summary">
            <span><x-icon name="filter" :size="15" /> Filter aktif · {{ $reports->total() }} hasil</span>
            <a href="{{ route('reports.index', $mine ? ['mine' => 1] : []) }}">Reset filter</a>
        </div>
    @endif

    @if ($reports->isEmpty())
        <div class="panel">
            <div class="empty">
                <x-icon name="inbox" :size="44" />
                <strong>Tidak ada laporan yang cocok</strong>
                <span>Coba ubah kata kunci atau filter, atau buat laporan baru.</span>
                <a href="{{ route('reports.create') }}" class="btn btn-primary btn-sm" style="margin-top:8px">Buat Laporan</a>
            </div>
        </div>
    @else
        <div class="grid-cards">
            @foreach ($reports as $report)
                @include('partials.report-card', ['report' => $report])
            @endforeach
        </div>

        {{ $reports->links('vendor.pagination.findit') }}
    @endif
@endsection
