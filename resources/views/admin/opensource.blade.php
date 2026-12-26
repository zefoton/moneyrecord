@extends('layouts.admin')

@section('title', 'Open Source & GitHub')
@section('page-title', 'Pengaturan Open Source & GitHub')

@section('content')
    <div class="admin-kpi mb-4">
        <div class="stat stat-brand">
            <div class="stat-label">Status Tautan Navbar</div>
            <p class="stat-value">{{ $config['show_navbar'] ? 'Aktif' : 'Tersembunyi' }}</p>
            <p class="stat-meta">{{ $config['show_navbar'] ? 'Tombol GitHub tampil di navbar publik' : 'Tombol GitHub disembunyikan' }}</p>
        </div>

        <div class="stat stat-info">
            <div class="stat-label">Lisensi Proyek</div>
            <p class="stat-value">{{ $config['license'] }}</p>
            <p class="stat-meta">Zefoton Technologies Open Source</p>
        </div>

        <div class="stat stat-income">
            <div class="stat-label">Label Tombol</div>
            <p class="stat-value">{{ $config['repo_label'] }}</p>
            <p class="stat-meta">Teks pada navigasi landing page</p>
        </div>
    </div>

    <div class="card">
        <div class="card-head flex items-center justify-between flex-wrap gap-2">
            <h2 class="font-semibold">
                <i class="fa-brands fa-github mr-2" aria-hidden="true"></i>
                Konfigurasi Repositori GitHub
            </h2>
            <a href="{{ $config['github_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-up-right-from-square mr-1" aria-hidden="true"></i>
                Buka Repositori
            </a>
        </div>

        <div class="card-body">
            <form action="{{ route('admin.opensource.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="field">
                    <label class="label" for="github_url">URL Repositori GitHub <span class="req">*</span></label>
                    <input
                        type="url"
                        id="github_url"
                        name="github_url"
                        class="input"
                        required
                        value="{{ old('github_url', $config['github_url']) }}"
                        placeholder="https://github.com/zefoton-technologies/moneyrecord"
                    >
                    <p class="field-hint">Tautan ini digunakan pada tombol GitHub di navbar dan bagian Open Source pada halaman landing.</p>
                    @error('github_url')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid-2 gap-3">
                    <div class="field">
                        <label class="label" for="repo_label">Label Tombol Navbar</label>
                        <input
                            type="text"
                            id="repo_label"
                            name="repo_label"
                            class="input"
                            maxlength="40"
                            value="{{ old('repo_label', $config['repo_label']) }}"
                            placeholder="GitHub"
                        >
                        @error('repo_label')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="license">Lisensi</label>
                        <input
                            type="text"
                            id="license"
                            name="license"
                            class="input"
                            maxlength="60"
                            value="{{ old('license', $config['license']) }}"
                            placeholder="MIT License"
                        >
                        @error('license')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="description">Ringkasan Open Source (Landing Page)</label>
                    <textarea
                        id="description"
                        name="description"
                        class="input textarea"
                        rows="3"
                        maxlength="300"
                        placeholder="Money Record adalah proyek open source oleh Zefoton Technologies..."
                    >{{ old('description', $config['description']) }}</textarea>
                    @error('description')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="check-line" for="show_navbar">
                        <input
                            type="checkbox"
                            id="show_navbar"
                            name="show_navbar"
                            value="1"
                            @checked(old('show_navbar', $config['show_navbar']))
                        >
                        <span>Tampilkan tombol GitHub di navbar halaman publik</span>
                    </label>
                </div>

                <div class="pt-3 border-t mt-4 flex justify-end gap-2">
                    <a href="{{ route('landing') }}" target="_blank" class="btn btn-secondary">
                        <i class="fa-solid fa-eye mr-1" aria-hidden="true"></i> Lihat Landing
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk mr-1" aria-hidden="true"></i> Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
