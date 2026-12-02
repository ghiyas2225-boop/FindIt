@extends('layouts.app')

@php $me = auth()->user(); @endphp

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan aktivitas FindIt hari ini.')

@section('actions')
    <a href="{{ route('reports.create') }}" class="btn btn-primary btn-sm topbar-btn">
        <x-icon name="plus-circle" :size="16" /> Laporan Baru
    </a>
@endsection

@section('content')
    <section class="hero">
        <div>
            <span class="eyebrow"><x-icon name="sparkles" :size="14" /> Lost &amp; Found Sekolah</span>
            <h2>Halo {{ explode(' ', $me->name)[0] }}, temukan <em>barangmu.</em></h2>
            <p>Barang hilang? Tenang, FindIt bantu! Cari dan temukan barang di lingkungan sekolah.</p>
            <div class="hero-actions">
                <a href="{{ route('reports.index') }}" class="btn btn-primary"><x-icon name="search" :size="18" /> Cari Barang</a>
                <a href="{{ route('reports.create') }}" class="btn btn-ghost"><x-icon name="plus-circle" :size="18" /> Buat Laporan</a>
            </div>
        </div>
    </section>

    <section class="stats">
        <div class="stat lost">
            <div>
                <div class="num">{{ $lostCount }}</div>
                <div class="lbl">Barang Hilang</div>
            </div>
            <span class="badge-ico"><x-icon name="package" :size="28" /></span>
        </div>
        <div class="stat found">
            <div>
                <div class="num">{{ $foundCount }}</div>
                <div class="lbl">Barang Ditemukan</div>
            </div>
            <span class="badge-ico"><x-icon name="check-circle" :size="28" /></span>
        </div>
        <div class="stat done">
            <div>
                <div class="num">{{ $resolvedCount }}</div>
                <div class="lbl">Sudah Kembali</div>
            </div>
            <span class="badge-ico"><x-icon name="sparkles" :size="28" /></span>
        </div>
        @if ($me->isStaff())
            <div class="stat pending">
                <div>
                    <div class="num">{{ $pendingCount }}</div>
                    <div class="lbl">Menunggu Verifikasi</div>
                </div>
                <span class="badge-ico"><x-icon name="clock" :size="28" /></span>
            </div>
        @else
            <div class="stat mine">
                <div>
                    <div class="num">{{ $me->reports()->count() }}</div>
                    <div class="lbl">Laporan Saya</div>
                </div>
                <span class="badge-ico"><x-icon name="user" :size="28" /></span>
            </div>
        @endif
    </section>

    @if ($me->isStaff() && ($pendingCount > 0 || $pendingClaims > 0))
        <div class="notice-grid">
            @if ($pendingCount > 0)
                <div class="notice">
                    <span class="notice-main"><x-icon name="clock" /> {{ $pendingCount }} laporan menunggu verifikasi</span>
                    <a href="{{ route('admin.verifications.index') }}">Tinjau <x-icon name="arrow-right" :size="15" /></a>
                </div>
            @endif
            @if ($pendingClaims > 0)
                <div class="notice notice-blue">
                    <span class="notice-main"><x-icon name="handshake" /> {{ $pendingClaims }} klaim barang menunggu</span>
                    <a href="{{ route('admin.claims.index') }}">Proses <x-icon name="arrow-right" :size="15" /></a>
                </div>
            @endif
        </div>
    @endif

    <div class="section-head">
        <h3>Laporan Terbaru</h3>
        <a href="{{ route('reports.index') }}" class="link-more">Lihat Semua <x-icon name="arrow-right" :size="18" /></a>
    </div>

    @if ($recent->isEmpty())
        <div class="panel">
            <div class="empty">
                <x-icon name="inbox" :size="44" />
                <strong>Belum ada laporan</strong>
                <span>Jadilah yang pertama membuat laporan barang hilang atau temuan.</span>
                <a href="{{ route('reports.create') }}" class="btn btn-primary btn-sm" style="margin-top:8px">Buat Laporan</a>
            </div>
        </div>
    @else
        <div class="grid-cards">
            @foreach ($recent as $report)
                @include('partials.report-card', ['report' => $report])
            @endforeach
        </div>
    @endif
@endsection
