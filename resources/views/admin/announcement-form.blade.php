@extends('layouts.admin')

@section('title', $announcement ? 'Edit Pengumuman' : 'Buat Pengumuman')
@section('page-title', $announcement ? 'Edit Pengumuman' : 'Buat Pengumuman')

@section('content')
    <form method="POST"
          action="{{ $announcement ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}"
          class="card max-860">
        @csrf
        @if ($announcement)
            @method('PUT')
        @endif

        <div class="card-body">
            <div class="field">
                <label class="label" for="title">Judul <span class="req">*</span></label>
                <input type="text" id="title" name="title" class="input" required maxlength="150"
                       value="{{ old('title', $announcement?->title) }}" placeholder="Contoh: Pemeliharaan Mingguan">
                @error('title')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label class="label" for="body">
                    Isi (Markdown) <span class="req">*</span>
                </label>
                <textarea id="body" name="body" class="input" rows="8" required maxlength="4000"
                          placeholder="**Penting** — kami akan mematikan layanan…">{{ old('body', $announcement?->body) }}</textarea>
                <p class="field-hint">
                    Markdown didukung; HTML mentah dibersihkan otomatis saat tampil.
                </p>
                @error('body')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid-2">
                <div class="field">
                    <label class="label" for="starts_at">Mulai tampil</label>
                    <input type="datetime-local" id="starts_at" name="starts_at" class="input"
                           value="{{ old('starts_at', $announcement?->starts_at?->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="field">
                    <label class="label" for="ends_at">Sampai tanggal</label>
                    <input type="datetime-local" id="ends_at" name="ends_at" class="input"
                           value="{{ old('ends_at', $announcement?->ends_at?->format('Y-m-d\TH:i')) }}">
                </div>
            </div>
            <p class="field-hint -mt-1">
                Kosongkan keduanya untuk banner terus-menerus.
            </p>
            @error('ends_at')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <label class="switch mt-4 mb-2" for="is_published">
                <input type="checkbox" id="is_published" name="is_published" value="1"
                       @checked(old('is_published', $announcement?->is_published ?? false))>
                <span class="switch-track" aria-hidden="true"></span>
                <span>Langsung terbit</span>
            </label>
        </div>

        <div class="modal-foot">
            <a href="{{ route('admin.announcements.index') }}" class="btn btn-ghost">Kembali</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                {{ $announcement ? 'Simpan Perubahan' : 'Buat Pengumuman' }}
            </button>
        </div>
    </form>
@endsection