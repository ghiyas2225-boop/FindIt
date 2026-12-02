@php
    $editing = isset($report);
    $currentType = old('type', $report->type ?? 'lost');
@endphp

<form method="POST" action="{{ $editing ? route('reports.update', $report) : route('reports.store') }}" enctype="multipart/form-data" class="panel form-card">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="label" style="margin-bottom:10px">Jenis laporan</div>
    <div class="type-switch">
        <label>
            <input type="radio" name="type" value="lost" @checked($currentType === 'lost' || $currentType === 'hilang')>
            <span class="type-card">
                <span class="ico-wrap"><x-icon name="search" :size="22" /></span>
                <span>
                    <strong>Barang Hilang</strong>
                    <small>Aku kehilangan sesuatu</small>
                </span>
            </span>
        </label>

        <label>
            <input type="radio" name="type" value="found" @checked($currentType === 'found' || $currentType === 'ditemukan')>
            <span class="type-card">
                <span class="ico-wrap"><x-icon name="check-circle" :size="22" /></span>
                <span>
                    <strong>Barang Ditemukan</strong>
                    <small>Aku menemukan barang orang</small>
                </span>
            </span>
        </label>
    </div>

    <div class="field">
        <label for="title">Nama barang</label>
        <input class="input" id="title" name="title" value="{{ old('title', $report->title ?? '') }}" placeholder="mis. Tas ransel hitam merk Eiger" required>
    </div>

    <div class="field">
        <label for="description">Ciri-ciri / deskripsi</label>
        <textarea class="input" id="description" name="description" placeholder="Warna, merk, isi, tanda khusus…">{{ old('description', $report->description ?? '') }}</textarea>
    </div>

    <div class="row-2">
        <div class="field">
            <label for="category_id">Kategori</label>
            <select class="input" id="category_id" name="category_id" required>
                <option value="">Pilih kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(old('category_id', $report->category_id ?? '') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="location_id">Lokasi</label>
            <select class="input" id="location_id" name="location_id" required>
                <option value="">Pilih lokasi</option>
                @foreach ($locations as $l)
                    <option value="{{ $l->id }}" @selected(old('location_id', $report->location_id ?? '') == $l->id)>{{ $l->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row-2">
        <div class="field">
            <label for="event_date">Tanggal kejadian</label>
            <input class="input" type="date" id="event_date" name="event_date" value="{{ old('event_date', isset($report) ? $report->event_date?->toDateString() : now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
        </div>
        <div class="field">
            <label for="contact">Kontak (WhatsApp)</label>
            <input class="input" id="contact" name="contact" value="{{ old('contact', $report->contact ?? '') }}" placeholder="08xx-xxxx-xxxx">
        </div>
    </div>

    <div class="field">
        <span class="label">Foto barang <span style="font-weight:400;color:var(--muted)">(opsional)</span></span>
        <label class="dropzone" id="dropzone">
            <input type="file" name="photo" id="photo" accept="image/*">
            <x-icon name="upload" :size="30" />
            <strong style="color:var(--ink)">Klik untuk unggah foto</strong>
            <span class="hint">JPG / PNG, maksimal 3 MB</span>
            <img id="preview" src="{{ $editing && $report->photo_url ? $report->photo_url : '' }}" alt="" @if (! $editing || ! $report->photo_url) hidden @endif>
        </label>
        @if ($editing && $report->photo_url)
            <label class="check" style="margin-top:10px">
                <input type="checkbox" name="remove_photo" value="1"> Hapus foto saat ini
            </label>
        @endif
    </div>

    <div class="actions" style="margin-top:8px">
        <button type="submit" class="btn btn-primary"><x-icon name="check" :size="18" /> {{ $editing ? 'Simpan Perubahan' : 'Kirim Laporan' }}</button>
        <a href="{{ $editing ? route('reports.show', $report) : route('reports.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>

@push('scripts')
<script>
    const photoInput = document.getElementById('photo');
    if (photoInput) {
        photoInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            const img = document.getElementById('preview');
            if (!file) return;
            img.src = URL.createObjectURL(file);
            img.hidden = false;
        });
    }
</script>
@endpush
