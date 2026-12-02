<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · FindIt</title>
    <link rel="stylesheet" href="{{ asset('css/findit.css') }}">
</head>
<body>
<div class="auth">
    <section class="auth-side">
        <a href="{{ route('home') }}" class="brand" style="padding:0">
            <span class="brand-mark"><x-icon name="search" :size="22" /></span>
            <span>
                <span class="brand-name">Find<b>It</b></span>
                <span class="brand-tag">Cari · Laporkan · Temukan</span>
            </span>
        </a>

        <div>
            <h1>Barang hilang?<br>Biar kami bantu <em>temukan.</em></h1>
            <p>Platform barang hilang &amp; temuan untuk lingkungan sekolah. Laporkan, cari, dan kembalikan barang ke pemiliknya dengan mudah.</p>
            <div class="auth-points">
                <div><span class="ic"><x-icon name="plus-circle" /></span> Buat laporan dalam hitungan detik</div>
                <div><span class="ic"><x-icon name="shield-check" /></span> Setiap laporan diverifikasi admin</div>
                <div><span class="ic"><x-icon name="check-circle" /></span> Tandai selesai saat barang kembali</div>
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <small style="color:#7f93bd">© {{ date('Y') }} FindIt</small>
            <a href="{{ route('home') }}" style="color:#aebfe3;font-size:13px;display:inline-flex;align-items:center;gap:6px">
                <x-icon name="arrow-left" :size="15" /> Beranda
            </a>
        </div>
    </section>

    <section class="auth-main">
        <div class="auth-box">
            @yield('content')
        </div>
    </section>
</div>
</body>
</html>
