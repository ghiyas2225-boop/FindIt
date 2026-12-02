<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Serah Terima FND-{{ str_pad((string) $handover->id, 5, '0', STR_PAD_LEFT) }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px 16px 48px;
            background: #f3f4f6;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.5;
        }
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            max-width: 760px;
            margin: 0 auto 16px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: #fff;
            color: #111827;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        .sheet {
            max-width: 760px;
            margin: 0 auto;
            padding: 34px 38px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }
        .head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 16px;
            border-bottom: 3px solid #2563eb;
        }
        .brand { font-size: 30px; font-weight: bold; color: #1f2937; line-height: 1; }
        .brand span { color: #2563eb; }
        .sub { margin-top: 4px; color: #6b7280; font-size: 11px; }
        .doc-no { text-align: right; color: #6b7280; font-size: 11px; line-height: 1.7; }
        h1 { margin: 26px 0 4px; font-size: 20px; text-align: center; }
        .caption { margin: 0 0 22px; text-align: center; color: #6b7280; font-size: 12px; }
        .card { padding: 16px 20px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; }
        .row { display: flex; gap: 12px; padding: 8px 0; border-bottom: 1px dashed #e5e7eb; }
        .row:last-child { border-bottom: 0; }
        .row .label { width: 170px; flex-shrink: 0; color: #6b7280; }
        .row .value { flex: 1; font-weight: bold; word-break: break-word; }
        .qr-wrap { margin-top: 22px; text-align: center; }
        .qr {
            display: inline-block;
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            background: #fff;
        }
        .qr svg { display: block; width: 150px; height: 150px; }
        .qr-caption { margin-top: 6px; color: #6b7280; font-size: 11px; }
        .sign { display: flex; justify-content: space-between; gap: 20px; margin-top: 44px; text-align: center; }
        .sign div { width: 45%; }
        .sign .line { margin-top: 54px; padding-top: 6px; border-top: 1px solid #111827; font-weight: bold; }
        .foot { margin-top: 30px; text-align: center; color: #6b7280; font-size: 10px; }

        @media print {
            body { padding: 0; background: #fff; }
            .toolbar { display: none; }
            .sheet { max-width: none; border: 0; border-radius: 0; padding: 12mm; }
            @page { size: A4; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('admin.handovers.index') }}" class="btn">&larr; Kembali</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="head">
            <div>
                <div class="brand">Find<span>It</span></div>
                <div class="sub">Cari &middot; Laporkan &middot; Temukan</div>
            </div>
            <div class="doc-no">
                No. Bukti: FND-{{ str_pad((string) $handover->id, 5, '0', STR_PAD_LEFT) }}<br>
                Tanggal cetak: {{ now()->translatedFormat('d F Y, H:i') }}
            </div>
        </div>

        <h1>BUKTI SERAH TERIMA BARANG</h1>
        <p class="caption">Telah dilakukan penyerahan barang temuan kepada pemilik yang sah.</p>

        <div class="card">
            <div class="row"><div class="label">Nama Barang</div><div class="value">{{ $handover->claim->report->title ?? '-' }}</div></div>
            <div class="row"><div class="label">Kategori</div><div class="value">{{ $handover->claim->report->category?->name ?? '-' }}</div></div>
            <div class="row"><div class="label">Lokasi Ditemukan</div><div class="value">{{ $handover->claim->report->location?->name ?? '-' }}</div></div>
            <div class="row"><div class="label">Dilaporkan Oleh</div><div class="value">{{ $handover->claim->report->user?->name ?? '-' }}</div></div>
            <div class="row"><div class="label">Diterima Oleh</div><div class="value">{{ $handover->receiver_name }}</div></div>
            <div class="row"><div class="label">Tanggal Serah Terima</div><div class="value">{{ $handover->handover_date->translatedFormat('l, d F Y, H:i') }}</div></div>
            <div class="row"><div class="label">Dicatat Oleh</div><div class="value">{{ $handover->admin->name }}</div></div>
            <div class="row"><div class="label">Catatan</div><div class="value">{{ $handover->notes ?: '-' }}</div></div>
        </div>

        <div class="qr-wrap">
            <div class="qr">{!! $qr !!}</div>
            <div class="qr-caption">Pindai untuk membuka detail laporan barang.</div>
        </div>

        <div class="sign">
            <div>
                <div>Penerima</div>
                <div class="line">{{ $handover->receiver_name }}</div>
            </div>
            <div>
                <div>Petugas FindIt</div>
                <div class="line">{{ $handover->admin->name }}</div>
            </div>
        </div>

        <div class="foot">Dokumen ini dibuat otomatis oleh sistem FindIt.</div>
    </div>
</body>
</html>
