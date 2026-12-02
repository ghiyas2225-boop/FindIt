@extends('layouts.app')

@section('title', 'Serah Terima')
@section('heading', 'Serah Terima Barang')
@section('subheading', 'Catat penyerahan barang kepada pemiliknya dan cetak bukti resmi.')

@section('content')
    <div class="master-grid">
        <form method="POST" action="{{ route('admin.handovers.store') }}" enctype="multipart/form-data" class="panel">
            @csrf
            <div class="panel-head">
                <div>
                    <h3>Catat Serah Terima</h3>
                    <p>Hanya klaim berstatus disetujui yang dapat diproses.</p>
                </div>
                <span class="chip-soft"><x-icon name="gift" :size="15" /></span>
            </div>

            @if ($approvedClaims->isEmpty())
                <div class="empty" style="padding:28px 10px">
                    <x-icon name="inbox" :size="34" />
                    <strong>Belum ada klaim disetujui</strong>
                    <span>Setujui klaim terlebih dahulu di halaman Klaim Barang.</span>
                    <a href="{{ route('admin.claims.index', ['status' => 'pending']) }}" class="btn btn-primary btn-sm">Buka Klaim</a>
                </div>
            @else
                <div class="field">
                    <label for="claim_id">Klaim / Barang</label>
                    <select class="input" id="claim_id" name="claim_id" required>
                        <option value="">Pilih klaim disetujui</option>
                        @foreach ($approvedClaims as $claim)
                            <option value="{{ $claim->id }}" @selected(old('claim_id') == $claim->id)>
                                {{ $claim->report->title }} — {{ $claim->user->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row-2">
                    <div class="field">
                        <label for="receiver_name">Nama penerima</label>
                        <input class="input" id="receiver_name" name="receiver_name" value="{{ old('receiver_name') }}" placeholder="Nama pemilik barang" required>
                    </div>
                    <div class="field">
                        <label for="handover_date">Tanggal serah terima</label>
                        <input class="input" type="datetime-local" id="handover_date" name="handover_date" value="{{ old('handover_date', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                </div>

                <div class="field">
                    <label for="notes">Catatan <span style="font-weight:400;color:var(--muted)">(opsional)</span></label>
                    <textarea class="input" id="notes" name="notes" placeholder="Kondisi barang, saksi, dan keterangan lain…">{{ old('notes') }}</textarea>
                </div>

                <div class="field">
                    <span class="label">Foto bukti <span style="font-weight:400;color:var(--muted)">(opsional)</span></span>
                    <label class="dropzone dropzone-sm">
                        <input type="file" name="proof_image" accept="image/*">
                        <x-icon name="upload" :size="24" />
                        <strong style="color:var(--ink)">Unggah foto bukti</strong>
                        <span class="hint">JPG / PNG, maksimal 3 MB</span>
                    </label>
                </div>

                <button class="btn btn-primary btn-block" type="submit"><x-icon name="handshake" :size="18" /> Simpan &amp; Buat Bukti</button>
            @endif
        </form>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h3>Riwayat Serah Terima</h3>
                    <p>{{ $handovers->total() }} transaksi tercatat</p>
                </div>
                <span class="chip-soft"><x-icon name="database" :size="15" /> Transaksi</span>
            </div>

            <div class="handover-list">
                @forelse ($handovers as $handover)
                    <div class="handover-item">
                        <span class="handover-ic"><x-icon name="gift" :size="19" /></span>
                        <div class="handover-body">
                            <strong>{{ $handover->claim->report->title ?? 'Laporan dihapus' }}</strong>
                            <small>
                                Diterima <b>{{ $handover->receiver_name }}</b> ·
                                {{ $handover->handover_date->translatedFormat('d M Y, H:i') }}
                            </small>
                            <small class="muted">Dicatat oleh {{ $handover->admin->name }}</small>
                        </div>
                        <div class="row-actions">
                            <a href="{{ route('admin.handovers.receipt', $handover) }}" target="_blank" class="icon-btn neutral" title="Buka bukti serah terima"><x-icon name="file-text" :size="17" /></a>
                            <form method="POST" action="{{ route('admin.handovers.destroy', $handover) }}" onsubmit="return confirm('Batalkan catatan serah terima ini?')">
                                @csrf @method('DELETE')
                                <button class="icon-btn" type="submit" title="Batalkan"><x-icon name="trash" :size="17" /></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="empty" style="padding:36px 12px">
                        <x-icon name="gift" :size="36" />
                        <strong>Belum ada serah terima</strong>
                        <span>Transaksi akan tercatat setelah kamu menyimpan formulir di samping.</span>
                    </div>
                @endforelse
            </div>

            {{ $handovers->links('vendor.pagination.findit') }}
        </div>
    </div>
@endsection
