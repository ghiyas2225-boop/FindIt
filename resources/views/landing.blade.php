<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FindIt · Cari, Laporkan, Temukan</title>
    <meta name="description" content="Platform barang hilang dan temuan sekolah. Laporkan, cari, dan kembalikan barang ke pemiliknya dengan mudah.">
    <link rel="stylesheet" href="{{ asset('css/findit.css') }}">
</head>
<body class="landing-body">
    <header class="landing-nav">
        <a href="{{ route('home') }}" class="brand" style="padding:0">
            <span class="brand-mark"><x-icon name="search" :size="22" /></span>
            <span>
                <span class="brand-name">Find<b>It</b></span>
                <span class="brand-tag">Cari · Laporkan · Temukan</span>
            </span>
        </a>
        <nav class="landing-links">
            <a href="#fitur">Fitur</a>
            <a href="#cara-kerja">Cara Kerja</a>
            <a href="#terbaru">Laporan</a>
        </nav>
        <div class="landing-actions">
            <a href="{{ route('login') }}" class="btn btn-light btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar Gratis</a>
        </div>
    </header>

    <main class="landing">
        <section class="landing-hero">
            <div class="landing-copy">
                <span class="eyebrow"><x-icon name="sparkles" :size="14" /> Lost &amp; Found Sekolah</span>
                <h1>Barang hilang?<br>Biar kami bantu <em>temukan.</em></h1>
                <p>FindIt menghubungkan siswa yang kehilangan barang dengan yang menemukannya. Laporkan dalam hitungan detik, temukan dengan mudah, dan kembalikan barang ke pemiliknya.</p>
                <div class="hero-actions">
                    <a href="{{ route('register') }}" class="btn btn-primary"><x-icon name="plus-circle" :size="18" /> Mulai Sekarang</a>
                    <a href="{{ route('login') }}" class="btn btn-ghost"><x-icon name="arrow-right" :size="18" /> Sudah punya akun</a>
                </div>
                <div class="landing-stats">
                    <div><strong>{{ $lostCount }}</strong><span>Barang hilang</span></div>
                    <div><strong>{{ $foundCount }}</strong><span>Barang ditemukan</span></div>
                    <div><strong>{{ $resolvedCount }}</strong><span>Sudah kembali</span></div>
                </div>
            </div>
        </section>

        <section id="fitur" class="landing-section">
            <div class="section-head"><h3>Semua yang kamu butuhkan</h3></div>
            <div class="feature-grid">
                <div class="feature-card">
                    <span class="feature-ic blue"><x-icon name="plus-circle" :size="22" /></span>
                    <h4>Laporkan cepat</h4>
                    <p>Buat laporan barang hilang atau temuan lengkap dengan foto, kategori, dan lokasi.</p>
                </div>
                <div class="feature-card">
                    <span class="feature-ic teal"><x-icon name="shield-check" :size="22" /></span>
                    <h4>Terverifikasi admin</h4>
                    <p>Setiap laporan ditinjau admin dan guru agar informasi tetap akurat dan aman.</p>
                </div>
                <div class="feature-card">
                    <span class="feature-ic indigo"><x-icon name="handshake" :size="22" /></span>
                    <h4>Klaim &amp; serah terima</h4>
                    <p>Ajukan klaim barang, lalu dapatkan bukti serah terima resmi ber-QR code.</p>
                </div>
                <div class="feature-card">
                    <span class="feature-ic amber"><x-icon name="chart" :size="22" /></span>
                    <h4>Statistik &amp; ekspor</h4>
                    <p>Pantau tren laporan lewat grafik interaktif serta ekspor data ke PDF dan Excel.</p>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="landing-section">
            <div class="section-head"><h3>Cara kerjanya</h3></div>
            <div class="steps">
                <div class="step"><span class="step-no">01</span><h4>Daftar akun</h4><p>Buat akun sebagai siswa atau guru dengan email sekolah.</p></div>
                <div class="step"><span class="step-no">02</span><h4>Buat laporan</h4><p>Isi detail barang, unggah foto, dan tentukan lokasi kejadian.</p></div>
                <div class="step"><span class="step-no">03</span><h4>Verifikasi</h4><p>Admin meninjau laporan sebelum ditampilkan untuk umum.</p></div>
                <div class="step"><span class="step-no">04</span><h4>Kembali ke pemilik</h4><p>Klaim, serah terima, dan unduh bukti resmi ber-QR.</p></div>
            </div>
        </section>

        @if ($recent->isNotEmpty())
            <section id="terbaru" class="landing-section">
                <div class="section-head">
                    <h3>Laporan terbaru</h3>
                    <a href="{{ route('login') }}" class="link-more">Masuk untuk melihat semua <x-icon name="arrow-right" :size="18" /></a>
                </div>
                <div class="grid-cards landing-cards">
                    @foreach ($recent as $report)
                        @php $type = $report->normalizedType(); @endphp
                        <div class="card-report">
                            <div class="card-photo">
                                @if ($report->photo_url)
                                    <img src="{{ $report->photo_url }}" alt="{{ $report->title }}">
                                @else
                                    <x-icon name="image" :size="44" />
                                @endif
                                <span class="badge {{ $type }}">{{ $report->type_label }}</span>
                            </div>
                            <div class="card-body">
                                <h4>{{ $report->title }}</h4>
                                <p>{{ \Illuminate\Support\Str::limit($report->description, 90) ?: 'Tanpa deskripsi.' }}</p>
                                <div class="meta">
                                    <span><x-icon name="map-pin" :size="15" /> {{ $report->location?->name ?? '—' }}</span>
                                    <span><x-icon name="calendar" :size="15" /> {{ $report->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="landing-cta">
            <div>
                <h2>Siap mengembalikan barang yang hilang?</h2>
                <p>Bergabung dengan FindIt dan bantu teman-temanmu menemukan barangnya kembali.</p>
            </div>
            <a href="{{ route('register') }}" class="btn btn-primary"><x-icon name="arrow-right" :size="18" /> Daftar Sekarang</a>
        </section>
    </main>

    <footer class="landing-foot">
        <span>© {{ date('Y') }} FindIt · Cari, Laporkan, Temukan.</span>
        <span>Dibuat untuk lingkungan sekolah yang lebih peduli.</span>
    </footer>
</body>
</html>
