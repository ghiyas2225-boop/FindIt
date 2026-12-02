<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · FindIt</title>
    <meta name="description" content="FindIt — platform barang hilang & temuan sekolah. Cari, laporkan, dan kembalikan barang dengan mudah.">
    <link rel="stylesheet" href="{{ asset('css/findit.css') }}">
    @stack('head')
</head>
<body>
@php
    $me = auth()->user();
    $pendingCount = $me->isStaff() ? \App\Models\Report::where('status', 'pending')->count() : 0;
    $pendingClaims = $me->isStaff() ? \App\Models\Claim::where('status', 'pending')->count() : 0;
    $readyHandovers = $me->isStaff() ? \App\Models\Claim::where('status', 'approved')->whereDoesntHave('handoverTransaction')->count() : 0;
@endphp

<div class="app" id="app">
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark"><x-icon name="search" :size="22" /></span>
            <span>
                <span class="brand-name">Find<b>It</b></span>
                <span class="brand-tag">Cari · Laporkan · Temukan</span>
            </span>
        </a>

        <nav class="nav">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <x-icon name="home" /> Dashboard
            </a>
            <a href="{{ route('reports.create') }}" class="{{ request()->routeIs('reports.create') ? 'active' : '' }}">
                <x-icon name="plus-circle" /> Buat Laporan
            </a>
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.index', 'reports.show', 'reports.edit') && ! request('mine') ? 'active' : '' }}">
                <x-icon name="list" /> Daftar Laporan
            </a>
            <a href="{{ route('reports.index', ['mine' => 1]) }}" class="{{ request()->routeIs('reports.index') && request('mine') ? 'active' : '' }}">
                <x-icon name="user" /> Laporan Saya
            </a>

            @if ($me->isStaff())
                <div class="nav-sep"><span>Panel {{ $me->isAdmin() ? 'Admin' : 'Guru' }}</span></div>
                <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                    <x-icon name="clipboard" /> Kelola Laporan
                </a>
                <a href="{{ route('admin.verifications.index') }}" class="{{ request()->routeIs('admin.verifications.*') ? 'active' : '' }}">
                    <x-icon name="shield-check" /> Verifikasi
                    @if ($pendingCount > 0)<span class="count">{{ $pendingCount }}</span>@endif
                </a>
                <a href="{{ route('admin.claims.index') }}" class="{{ request()->routeIs('admin.claims.*') ? 'active' : '' }}">
                    <x-icon name="handshake" /> Klaim Barang
                    @if ($pendingClaims > 0)<span class="count">{{ $pendingClaims }}</span>@endif
                </a>
                <a href="{{ route('admin.handovers.index') }}" class="{{ request()->routeIs('admin.handovers.*') ? 'active' : '' }}">
                    <x-icon name="gift" /> Serah Terima
                    @if ($readyHandovers > 0)<span class="count">{{ $readyHandovers }}</span>@endif
                </a>

                <div class="nav-sep"><span>Data Master</span></div>
                <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                    <x-icon name="tag" /> Kategori
                </a>
                <a href="{{ route('admin.locations.index') }}" class="{{ request()->routeIs('admin.locations.*') ? 'active' : '' }}">
                    <x-icon name="map-pin" /> Lokasi
                </a>
                @if ($me->isAdmin())
                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                        <x-icon name="users" /> Pengguna
                    </a>
                @endif
            @endif

            <div class="nav-sep bare"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-btn"><x-icon name="log-out" /> Logout</button>
            </form>
        </nav>

        <div class="sidebar-foot">
            <span class="foot-ico"><x-icon name="sparkles" :size="16" /></span>
            Bantu teman menemukan barangnya kembali ✨
        </div>
    </aside>
    <div class="scrim" onclick="document.getElementById('app').classList.remove('open')"></div>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-btn" aria-label="Menu" onclick="document.getElementById('app').classList.toggle('open')">
                    <x-icon name="menu" />
                </button>
                <div>
                    <h1 class="page-title">@yield('heading', 'Dashboard')</h1>
                    <p class="page-sub">@yield('subheading')</p>
                </div>
            </div>
            <div class="topbar-right">
                @yield('actions')
                <div class="user-chip">
                    <div class="who">
                        <strong>{{ $me->name }}</strong>
                        <span class="role-pill {{ $me->role }}">{{ $me->role_label }}</span>
                    </div>
                    <div class="avatar">{{ $me->initials }}</div>
                </div>
            </div>
        </header>

        @if (session('success'))
            <div class="alert alert-success"><x-icon name="check-circle" /> <span>{{ session('success') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">
                <x-icon name="alert" />
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
