@extends('layouts.admin')

@section('title', 'Donasi & Dukungan')
@section('page-title', 'Donasi & Dukungan')

@section('content')
    <form class="max-860" method="POST" action="{{ route('admin.donasi.store') }}">
        @method('PUT')
        @csrf

        <div class="card mb-4">
            <div class="card-head">
                <h2 class="font-semibold"><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i> Banner</h2>
            </div>

            <div class="card-body">
                <div class="grid-2">
                    <div class="field m-0 col-full">
                        <label class="label" for="dp-title">Judul <span class="req">*</span></label>
                        <input type="text" id="dp-title" name="title" class="input" required maxlength="120"
                               value="{{ old('title', $current['title']) }}"
                               placeholder="Contoh: Dukung Server Kami">
                    </div>

                    <div class="field m-0 col-full">
                        <label class="label" for="dp-desc">Deskripsi ajakan <span class="req">*</span></label>
                        <textarea id="dp-desc" name="description" class="input" rows="3" required maxlength="300"
                                  placeholder="Ceritakan apa yang kamu dukung.">{{ old('description', $current['description']) }}</textarea>
                    </div>

                    <div class="field m-0">
                        <label class="label" for="dp-icon">Ikon widget <span class="req">*</span></label>
                        <select id="dp-icon" name="icon" class="select">
                            @foreach ($icons as $class => $name)
                                <option value="{{ $class }}" @selected(old('icon', $current['icon']) === $class)>
                                    {{ $name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field m-0">
                        <label class="label" for="dp-visible">Visibilitas</label>
                        <label class="switch">
                            <input type="checkbox" name="visible" value="1"
                                   id="dp-visible" @checked(old('visible', $current['visible']))>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span>Tampilkan widget di sidebar aplikasi</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-head">
                <h2 class="font-semibold"><i class="fa-solid fa-link" aria-hidden="true"></i> Tautan Platform</h2>
            </div>

            <div class="card-body">
                <p class="sys-log-meta text-muted mb-3">
                    Masing-masing platform boleh punya lebih dari satu tautan (misal undian dan donasi langsung).
                    Seluruh tautan dibuka di tab baru.
                </p>

                <div id="platform-rows">
                    @forelse (old('platforms', $current['platforms']) as $row)
                        @include('admin.donasi-row', ['row' => $row])
                    @empty
                        @include('admin.donasi-row', ['row' => ['platform' => 'trakteer', 'url' => '', 'label' => '']])
                    @endforelse
                </div>

                <template id="platform-row-template">
                    <div class="platform-row">
                        <select name="platforms[__INDEX__][platform]" class="select">
                            @foreach ($platforms as $key => $meta)
                                <option value="{{ $key }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                        <input name="platforms[__INDEX__][url]" type="url" class="input" placeholder="https://trakteer.id/…"
                               aria-label="URL platform">
                        <input name="platforms[__INDEX__][label]" type="text" class="input" maxlength="80"
                               placeholder="Label singkat" aria-label="Label">
                        <button type="button" class="btn btn-ghost btn-icon js-remove-platform" aria-label="Hapus baris">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        </button>
                    </div>
                </template>

                <button type="button" class="btn btn-ghost btn-sm" id="add-platform">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah tautan
                </button>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-head">
                <h2 class="font-semibold"><i class="fa-solid fa-eye" aria-hidden="true"></i> Pratinjau Widget</h2>
            </div>
            <div class="card-body col-full">
                <div class="donation-widget demo">
                    <i class="{{ old('icon', $current['icon']) }} donation-widget-icon" aria-hidden="true"></i>
                    <strong>{{ old('title', $current['title']) }}</strong>
                    <p>{{ old('description', $current['description']) ?: 'Dukung server kami tetap hidup.' }}</p>
                    <div class="donation-widget-links">
                        <span class="donation-widget-link demo">
                            <i class="fa-solid fa-heart" aria-hidden="true"></i> Trakteer
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-foot">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </div>
    </form>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    var rows = document.getElementById('platform-rows');
    var add = document.getElementById('add-platform');

    rows.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-remove-platform');
        if (!btn) return;
        var remaining = rows.querySelectorAll('.platform-row').length;
        if (remaining > 1) btn.closest('.platform-row').remove();
    });

    add.addEventListener('click', function () {
        var template = document.getElementById('platform-row-template');
        if (!template || rows.querySelectorAll('.platform-row').length >= 12) return;
        var clone = template.content.firstElementChild.cloneNode(true);
        var uniqueIdx = Date.now();
        clone.querySelectorAll('[name*="__INDEX__"]').forEach(function (el) {
            el.name = el.name.replace('__INDEX__', uniqueIdx);
        });
        rows.appendChild(clone);
    });
});
</script>
@endpush