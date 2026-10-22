@extends('layouts.admin')

@section('title', ($changelog ? 'Edit' : 'Tambah') . ' Catatan Rilis')
@section('page-title', ($changelog ? 'Edit' : 'Tambah') . ' Catatan Rilis')

@section('content')
    <a href="{{ route('admin.changelog.index') }}" class="btn btn-ghost btn-sm mb-4">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Daftar
    </a>

    <form method="POST"
          action="{{ $changelog ? route('admin.changelog.update', $changelog) : route('admin.changelog.store') }}"
          class="card max-720">
        @csrf
        @if ($changelog)
            @method('PUT')
        @endif

        <div class="card-head">
            <h2 class="font-semibold">{{ $changelog ? 'Perbarui Catatan Rilis' : 'Catatan Rilis Baru' }}</h2>
        </div>

        <div class="card-body">
            <div class="grid-2">
                <div class="field">
                    <label class="label" for="cl_version">Nomor Versi <span class="req">*</span></label>
                    <input type="text" id="cl_version" name="version" class="input @error('version') is-invalid @enderror"
                           value="{{ old('version', $changelog?->version) }}"
                           placeholder="contoh: v3.0.0 atau ⚡ v2.0.0" required maxlength="50">
                    <p class="field-hint">Gunakan tanda hubung biasa (-), tanpa spasi ganda.</p>
                    @error('version')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label class="label" for="cl_release_date">Tanggal Rilis</label>
                    <input type="date" id="cl_release_date" name="release_date" class="input @error('release_date') is-invalid @enderror"
                           value="{{ old('release_date', $changelog?->release_date?->format('Y-m-d') ?: date('Y-m-d')) }}">
                    @error('release_date')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="field">
                <label class="label" for="cl_title">Judul Pembaruan <span class="req">*</span></label>
                <input type="text" id="cl_title" name="title" class="input @error('title') is-invalid @enderror"
                       value="{{ old('title', $changelog?->title) }}"
                       placeholder="contoh: Era Baru Money Record: Lebih Cerdas, Kolaboratif & Modern" required maxlength="255">
                @error('title')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid-2">
                <div class="field">
                    <label class="label" for="cl_badge_label">Label Badge</label>
                    <input type="text" id="cl_badge_label" name="badge_label" class="input @error('badge_label') is-invalid @enderror"
                           value="{{ old('badge_label', $changelog?->badge_label) }}"
                           placeholder="contoh: Rilis Mayor (Major Update), Fitur Baru">
                    @error('badge_label')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label class="label" for="cl_badge_class">Warna Badge</label>
                    <select id="cl_badge_class" name="badge_class" class="select">
                        <option value="badge-brand" @selected(old('badge_class', $changelog?->badge_class) === 'badge-brand')>Orange Brand (Utama)</option>
                        <option value="badge-neutral" @selected(old('badge_class', $changelog?->badge_class) === 'badge-neutral')>Abu-abu Netral</option>
                        <option value="badge-income" @selected(old('badge_class', $changelog?->badge_class) === 'badge-income')>Hijau (Fitur Baru)</option>
                        <option value="badge-danger" @selected(old('badge_class', $changelog?->badge_class) === 'badge-danger')>Merah (Kritis/Penting)</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label class="label" for="cl_summary">Ringkasan / Paragraf Pengantar</label>
                <textarea id="cl_summary" name="summary" class="input textarea" rows="3"
                          placeholder="Penjelasan singkat mengenai sorotan utama dari pembaruan ini">{{ old('summary', $changelog?->summary) }}</textarea>
                @error('summary')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="cl_items">Poin-poin Pembaruan (Satu per baris)</label>
                @php
                    $itemsVal = old('items_text', is_array($changelog?->items) ? implode("\n", $changelog->items) : '');
                @endphp
                <textarea id="cl_items" name="items_text" class="input textarea font-mono" rows="8"
                          placeholder="🟢 Baru - Nama Fitur: Keterangan fitur&#10;🔵 Peningkatan - Nama Optimasi: Keterangan peningkatan&#10;🟠 Perbaikan - Bug fix: Keterangan perbaikan">{{ $itemsVal }}</textarea>
                <p class="field-hint">Tiap baris akan menjadi satu butir daftar pada tampilan riwayat versi. Gunakan tanda hubung (-) biasa.</p>
                @error('items_text')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid-2">
                <div class="field">
                    <label class="label" for="cl_display_order">Urutan Tampil</label>
                    <input type="number" id="cl_display_order" name="display_order" class="input"
                           value="{{ old('display_order', $changelog?->display_order ?? 0) }}" min="0">
                    <p class="field-hint">Semakin kecil angkanya, semakin atas posisinya.</p>
                </div>

                <div class="field flex items-center pt-4">
                    <label class="check-line" for="cl_published">
                        <input type="checkbox" id="cl_published" name="is_published" value="1"
                               @checked(old('is_published', $changelog?->is_published ?? true))>
                        <span>Publikasikan Catatan Rilis Ini</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="card-foot flex items-center justify-between">
            <a href="{{ route('admin.changelog.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Catatan Rilis
            </button>
        </div>
    </form>
@endsection
