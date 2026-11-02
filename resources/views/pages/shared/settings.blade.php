@extends('layouts.app')

@section('title', 'Pengaturan · ' . $book->name)
@section('page-title', 'Pengaturan Catatan Bersama')
@section('page-subtitle', 'Kelola profil buku, preferensi, dan akses ' . $book->name)

@section('content')

@include('pages.shared.partials.shared-sidebar')

<div class="grid-2 mb-4" style="align-items: start;">
    {{-- Form Edit Informasi --}}
    <div class="card card-pad">
        <div class="flex items-center gap-2 mb-3">
            <span class="stat-icon stat-icon-sm stat-icon-brand"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span>
            <h2 class="font-semibold m-0">Informasi Catatan Bersama</h2>
        </div>
        <p class="text-sm text-muted mb-4">
            @if($isOwner)
                Perbarui nama, deskripsi, dan identitas visual buku catatan bersama ini.
            @else
                Hanya pemilik catatan yang dapat mengubah nama dan deskripsi. Anda dapat melihat informasi buku di bawah ini.
            @endif
        </p>

        @if($isOwner)
            <form method="POST" action="{{ route('shared.settings.update', $book) }}">
                @csrf
                @method('PUT')

                <div class="field mb-3">
                    <label class="label" for="book_name">Nama Catatan Bersama <span class="text-expense">*</span></label>
                    <input type="text" id="book_name" name="name" class="input"
                           value="{{ old('name', $book->name) }}" required maxlength="120"
                           placeholder="Contoh: Kas Rumah Tangga, Kas Usaha">
                    @error('name')
                        <p class="text-xs text-expense mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field mb-3">
                    <label class="label" for="book_description">Deskripsi / Peruntukan</label>
                    <textarea id="book_description" name="description" class="input" rows="3" maxlength="500"
                              placeholder="Keterangan singkat tentang peruntukan catatan keuangan ini">{{ old('description', $book->description) }}</textarea>
                    @error('description')
                        <p class="text-xs text-expense mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid-2 gap-2 mb-4">
                    <div class="field">
                        <label class="label" for="book_icon">Ikon (FontAwesome)</label>
                        <input type="text" id="book_icon" name="icon" class="input"
                               value="{{ old('icon', $book->icon ?? 'fa-solid fa-users') }}"
                               placeholder="fa-solid fa-users">
                    </div>
                    <div class="field">
                        <label class="label" for="book_color">Warna Tema (Hex)</label>
                        <div class="flex items-center gap-2">
                            <input type="color" id="book_color_picker" class="input" style="width: 50px; padding: 2px; height: 38px; cursor: pointer;"
                                   value="{{ old('color', $book->color ?? '#6366f1') }}"
                                   onchange="document.getElementById('book_color').value = this.value">
                            <input type="text" id="book_color" name="color" class="input flex-1"
                                   value="{{ old('color', $book->color ?? '#6366f1') }}"
                                   onchange="document.getElementById('book_color_picker').value = this.value"
                                   placeholder="#6366f1">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        @else
            <div class="field mb-3">
                <label class="label">Nama Catatan Bersama</label>
                <div class="input" style="background: var(--bg-subtle, #f8fafc); cursor: not-allowed;">{{ $book->name }}</div>
            </div>
            <div class="field mb-3">
                <label class="label">Deskripsi</label>
                <div class="input" style="background: var(--bg-subtle, #f8fafc); min-height: 60px; cursor: not-allowed;">{{ $book->description ?: 'Tidak ada deskripsi' }}</div>
            </div>
            <div class="field mb-3">
                <label class="label">Pemilik (Owner)</label>
                <div class="flex items-center gap-2 text-sm">
                    <span class="badge badge-brand">{{ $book->owner->name ?? $book->owner->username }}</span>
                    <span class="text-muted">(@ {{ $book->owner->username }})</span>
                </div>
            </div>
        @endif
    </div>

    {{-- Danger Zone Card --}}
    <div class="card card-pad" style="border: 1px solid #fca5a5; background: rgba(254, 242, 242, 0.4);">
        <div class="flex items-center gap-2 mb-3">
            <span class="stat-icon stat-icon-sm" style="background: #fee2e2; color: #dc2626;"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
            <h2 class="font-semibold m-0 text-expense" style="color: #dc2626;">Danger Zone</h2>
        </div>

        @if($isOwner)
            <p class="text-sm text-muted mb-4">
                Tindakan di zona ini berisiko tinggi dan bersifat permanen. Harap pastikan kembali sebelum melakukan tindakan ini.
            </p>

            <div class="p-3 mb-4 rounded" style="background: #ffffff; border: 1px solid #fecaca;">
                <h3 class="font-semibold text-sm mb-1 text-expense">Hapus Catatan Bersama Ini</h3>
                <p class="text-xs text-muted mb-3">
                    Menghapus buku catatan ini akan <strong>menghapus permanen</strong> seluruh riwayat transaksi, aset kas, kategori, dan mencabut akses semua anggota kolaborator. Data yang telah dihapus tidak dapat dipulihkan.
                </p>
                <form method="POST" action="{{ route('shared.destroy', $book) }}"
                      onsubmit="return confirm('PERINGATAN: Apakah Anda benar-benar yakin ingin menghapus catatan bersama &quot;{{ addslashes($book->name) }}&quot; beserta seluruh riwayat transaksi di dalamnya? Tindakan ini tidak dapat dibatalkan!');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn" style="background: #dc2626; color: #ffffff; border: none;">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Hapus Catatan Bersama Secara Permanen
                    </button>
                </form>
            </div>
        @else
            <p class="text-sm text-muted mb-4">
                Sebagai anggota, Anda dapat keluar dari buku catatan bersama ini kapan saja jika tidak lagi terlibat dalam pencatatan keuangan ini.
            </p>

            <div class="p-3 mb-4 rounded" style="background: #ffffff; border: 1px solid #fecaca;">
                <h3 class="font-semibold text-sm mb-1 text-expense">Keluar dari Catatan Bersama</h3>
                <p class="text-xs text-muted mb-3">
                    Anda akan kehilangan akses untuk melihat saldo, analisis, dan mencatat transaksi di dalam buku "<strong>{{ $book->name }}</strong>". Anda perlu diundang kembali oleh pemilik jika ingin bergabung lagi.
                </p>
                <form method="POST" action="{{ route('shared.leave', $book) }}"
                      onsubmit="return confirm('Apakah Anda yakin ingin keluar dari catatan bersama &quot;{{ addslashes($book->name) }}&quot;?');">
                    @csrf
                    <button type="submit" class="btn" style="background: #dc2626; color: #ffffff; border: none;">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Keluar dari Catatan Bersama
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>

@endsection
