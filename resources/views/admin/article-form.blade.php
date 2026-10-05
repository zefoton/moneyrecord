@extends('layouts.admin')

@php $editing = $article !== null; @endphp

@section('title', $editing ? 'Edit Artikel' : 'Tulis Artikel')
@section('page-title', $editing ? 'Edit Artikel' : 'Tulis Artikel')

@section('content')
    <a href="{{ route('admin.articles.index') }}" class="btn btn-ghost btn-sm mb-4">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Semua artikel
    </a>

    <form method="POST"
          action="{{ $editing ? route('admin.articles.update', $article) : route('admin.articles.store') }}"
          style="max-width:860px">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card mb-4">
            <div class="card-head"><h2 class="font-semibold">Informasi Dasar</h2></div>
            <div class="card-body">
                <div class="grid-2">
                    <div class="field" style="margin:0;grid-column:1/-1">
                        <label class="label" for="title">Judul <span class="req">*</span></label>
                        <input type="text" id="title" name="title" class="input" required maxlength="150"
                               value="{{ old('title', $article?->title) }}"
                               placeholder="Contoh: Cara Mengatur Anggaran Bulanan">
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="slug">Slug URL</label>
                        <input type="text" id="slug" name="slug" class="input" maxlength="100"
                               value="{{ old('slug', $article?->slug) }}" placeholder="dibuat otomatis">
                        <p class="field-hint">Kosongkan untuk dibuat otomatis dari judul.</p>
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="group">Kategori <span class="req">*</span></label>
                        <input type="text" id="group" name="group" class="input" required maxlength="50"
                               list="group-list" value="{{ old('group', $article?->group ?? 'Mulai') }}">
                        <datalist id="group-list">
                            @foreach ($groups as $g)
                                <option value="{{ $g }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="icon">Ikon Font Awesome</label>
                        <input type="text" id="icon" name="icon" class="input" maxlength="80"
                               value="{{ old('icon', $article?->icon ?? 'fa-solid fa-file-lines') }}">
                        <p class="field-hint">Contoh: <code>fa-solid fa-book</code></p>
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="display_order">Urutan</label>
                        <input type="number" id="display_order" name="display_order" class="input"
                               min="0" max="999" value="{{ old('display_order', $article?->display_order ?? 0) }}">
                    </div>

                    <div class="field" style="margin:0;grid-column:1/-1">
                        <label class="label" for="summary">Ringkasan <span class="req">*</span></label>
                        <textarea id="summary" name="summary" class="textarea" rows="2" required maxlength="500"
                                  placeholder="Satu kalimat yang menjelaskan isi artikel ini.">{{ old('summary', $article?->summary) }}</textarea>
                    </div>

                    <div class="field" style="margin:0;grid-column:1/-1">
                        <label class="switch">
                            <input type="checkbox" name="is_published" value="1"
                                   @checked(old('is_published', $article?->is_published ?? true))>
                            <span class="switch-track"></span>
                            <span>
                                <span class="font-semibold">Terbitkan</span><br>
                                <span class="text-sm text-muted">Kalau nonaktif, artikel hanya terlihat oleh admin.</span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-head">
                <h2 class="font-semibold">Isi Artikel</h2>
                <button type="button" class="btn btn-secondary btn-sm" id="add-section">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Bagian
                </button>
            </div>
            <div class="card-body" id="sections">
                {{-- existing / old sections, or one blank starter --}}
                @php
                    $sections = old('sections', $article?->sections ?? [['heading' => '', 'body' => []]]);
                @endphp

                @foreach ($sections as $i => $section)
                    <div class="card card-pad mb-3" style="box-shadow:none;background:var(--bg)" data-section>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <label class="font-semibold">Bagian {{ $i + 1 }}</label>
                            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-remove-section
                                    aria-label="Hapus bagian">
                                <i class="fa-solid fa-trash" style="color:var(--expense)"></i>
                            </button>
                        </div>

                        <div class="field">
                            <label class="label" for="heading-{{ $i }}">Judul Bagian <span class="req">*</span></label>
                            <input type="text" id="heading-{{ $i }}" class="input" required maxlength="150"
                                   name="sections[{{ $i }}][heading]"
                                   value="{{ $section['heading'] ?? '' }}"
                                   placeholder="Contoh: Langkah 1 — Buat akun">
                        </div>

                        <div class="field" style="margin-bottom:0">
                            <label class="label" for="body-{{ $i }}">Isi (satu baris per poin)</label>
                            <textarea id="body-{{ $i }}" class="textarea" rows="4"
                                      name="sections[{{ $i }}][body][]"
                                      placeholder="Tulis satu baris per poin">{{ implode("\n", $section['body'] ?? []) }}</textarea>
                            <p class="field-hint">
                                Tiap baris jadi satu poin. Tekan Enter untuk baris baru.
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                {{ $editing ? 'Simpan Perubahan' : 'Simpan Artikel' }}
            </button>
            <a href="{{ route('admin.articles.index') }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const host = document.getElementById('sections');
    if (!host) return;

    function renumber() {
        host.querySelectorAll('[data-section]').forEach(function (block, i) {
            block.querySelector('[name$="[heading]"]').name = 'sections[' + i + '][heading]';
            block.querySelector('[name$="[body][]"]').name = 'sections[' + i + '][body][]';
            block.querySelector('label').textContent = 'Bagian ' + (i + 1);

            const remove = block.querySelector('[data-remove-section]');
            if (remove) remove.hidden = host.querySelectorAll('[data-section]').length === 1;
        });
    }

    document.getElementById('add-section')?.addEventListener('click', function () {
        const block = document.createElement('div');
        block.className = 'card card-pad mb-3';
        block.style.boxShadow = 'none';
        block.style.background = 'var(--bg)';
        block.setAttribute('data-section', '');
        block.innerHTML =
            '<div class="flex items-center justify-between gap-2 mb-3">' +
                '<label class="font-semibold">Bagian</label>' +
                '<button type="button" class="btn btn-ghost btn-icon btn-sm" data-remove-section aria-label="Hapus bagian">' +
                    '<i class="fa-solid fa-trash" style="color:var(--expense)"></i>' +
                '</button>' +
            '</div>' +
            '<div class="field">' +
                '<label class="label">Judul Bagian <span class="req">*</span></label>' +
                '<input type="text" class="input" required maxlength="150" name="sections[][heading]">' +
            '</div>' +
            '<div class="field" style="margin-bottom:0">' +
                '<label class="label">Isi (satu baris per poin)</label>' +
                '<textarea class="textarea" rows="4" name="sections[][body][]"></textarea>' +
            '</div>';
        host.appendChild(block);
        renumber();
        block.querySelector('input').focus();
    });

    host.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-remove-section]');
        if (!btn) return;
        btn.closest('[data-section]').remove();
        renumber();
    });

    renumber();
});
</script>
@endpush
