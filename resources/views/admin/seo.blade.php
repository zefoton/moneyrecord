@extends('layouts.admin')

@section('title', 'SEO & Meta')
@section('page-title', 'SEO & Meta')

@section('content')
    <div class="grid-2 items-start">
        <form method="POST" action="{{ route('admin.seo.store') }}" enctype="multipart/form-data" class="card max-860" data-seo-form>
            @csrf
            @method('PUT')

            <div class="card-head"><h2 class="font-semibold">Pengaturan Meta</h2></div>
            <div class="card-body">
                <div class="field">
                    <label class="label" for="seo_title">Judul situs</label>
                    <input type="text" id="seo_title" name="seo_title" class="input" maxlength="190"
                           value="{{ old('seo_title', $config['title']) }}"
                           placeholder="{{ \App\Support\Seo::DEFAULT_TITLE }}"
                           data-seo-title>
                    <p class="field-hint">Dipakai sebagai <code>og:title</code> halaman publik dan pratinjau di bawah.</p>
                </div>

                <div class="field">
                    <label class="label" for="seo_description">Deskripsi</label>
                    <textarea id="seo_description" name="seo_description" class="input textarea" maxlength="400" rows="3"
                              placeholder="{{ \App\Support\Seo::DEFAULT_DESCRIPTION }}"
                              data-seo-description>{{ old('seo_description', $config['description']) }}</textarea>
                    <p class="field-hint">Muncul di hasil pencarian dan kartu media sosial. <span data-seo-count>0</span> karakter.</p>
                </div>

                <div class="field">
                    <label class="label" for="seo_keywords">Kata kunci</label>
                    <input type="text" id="seo_keywords" name="seo_keywords" class="input" maxlength="500"
                           value="{{ old('seo_keywords', $config['keywords']) }}"
                           placeholder="catatan keuangan, uang, budget">
                </div>

                <div class="grid-2">
                    <div class="field m-0">
                        <label class="label" for="seo_og_image">Gambar OG (opsional)</label>
                        <input type="url" id="seo_og_image" name="seo_og_image" class="input" maxlength="500"
                               value="{{ old('seo_og_image', $config['og_image']) }}"
                               placeholder="https://domainmu.id/og.png">
                        @error('seo_og_image')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="field m-0">
                        <label class="label" for="seo_favicon">Favicon (URL atau Upload File)</label>
                        <input type="url" id="seo_favicon" name="seo_favicon" class="input" maxlength="500"
                               value="{{ old('seo_favicon', $config['favicon']) }}"
                               placeholder="https://domainmu.id/favicon.png">
                        <input type="file" name="seo_favicon_file" accept="image/png,image/x-icon,image/svg+xml" class="input mt-2 text-xs">
                        @error('seo_favicon')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="seo_organization_name">Nama organisasi / Aplikasi</label>
                    <input type="text" id="seo_organization_name" name="seo_organization_name" class="input" maxlength="120"
                           value="{{ old('seo_organization_name', $config['organization_name']) }}"
                           placeholder="PT Nama Anda">
                </div>

                <div class="grid-2">
                    <div class="field m-0">
                        <label class="label" for="seo_organization_url">URL organisasi</label>
                        <input type="url" id="seo_organization_url" name="seo_organization_url" class="input" maxlength="255"
                               value="{{ old('seo_organization_url', $config['organization_url']) }}"
                               placeholder="https://moneyrecord.app">
                        @error('seo_organization_url')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="field m-0">
                        <label class="label" for="seo_organization_logo">Logo Aplikasi (URL atau Upload PNG)</label>
                        <input type="url" id="seo_organization_logo" name="seo_organization_logo" class="input" maxlength="500"
                               value="{{ old('seo_organization_logo', $config['organization_logo']) }}"
                               placeholder="https://domainmu.id/logo.png">
                        <input type="file" name="seo_logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="input mt-2 text-xs">
                        @error('seo_organization_logo')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <label class="check-line" for="seo_robots_allow">
                    <input type="checkbox" id="seo_robots_allow" name="seo_robots_allow" value="1"
                           @checked($config['robots_allow'])>
                    <span>Izinkan mesin pencari mengindeks halaman publik</span>
                </label>
                <p class="field-hint">Matikan untuk memblokir Google/Bing dari mengindeks situs melalui <code>/robots.txt</code> dan meta robots.</p>
            </div>

            <div class="modal-foot">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Pengaturan SEO
                </button>
            </div>
        </form>

        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Pratinjau SERP &amp; Media Sosial</h2></div>
            <div class="card-body">
                <p class="sys-subhead text-muted mb-3">Perkiraan tampilan di hasil pencarian dan kartu tautan.</p>

                <div class="serp-preview" data-serp-preview>
                    <div class="serp-url">{{ \Illuminate\Support\Str::of($url)->replace(['https://', 'http://'], '')->rtrim('/') }}</div>
                    <div class="serp-title">{{ $config['title'] ?: \App\Support\Seo::DEFAULT_TITLE }}</div>
                    <div class="serp-desc">{{ $config['description'] ?: \App\Support\Seo::DEFAULT_DESCRIPTION }}</div>
                </div>

                <div class="serp-social" data-serp-social>
                    <div class="serp-social-card">
                        <div class="serp-social-body">
                            <div class="serp-social-site">{{ config('app.name', 'Money Record') }}</div>
                            <div class="serp-social-title">{{ $config['title'] ?: \App\Support\Seo::DEFAULT_TITLE }}</div>
                            <div class="serp-social-desc">{{ $config['description'] ?: \App\Support\Seo::DEFAULT_DESCRIPTION }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        (function () {
            var form = document.querySelector('[data-seo-form]');
            if (!form) { return; }

            var title = form.querySelector('[data-seo-title]');
            var description = form.querySelector('[data-seo-description]');
            var previewTitle = document.querySelector('.serp-title');
            var previewDesc = document.querySelector('.serp-desc');
            var socialTitle = document.querySelector('.serp-social-title');
            var socialDesc = document.querySelector('.serp-social-desc');
            var counter = document.querySelector('[data-seo-count]');

            function clamp(text, max) {
                if (!text) { return ''; }
                return text.length > max ? text.slice(0, max - 1) + '…' : text;
            }

            function refresh() {
                var t = clamp(title ? title.value : '', 60);
                var d = clamp(description ? description.value : '', 155);
                if (previewTitle) { previewTitle.textContent = t || '{{ \App\Support\Seo::DEFAULT_TITLE }}'; }
                if (previewDesc) { previewDesc.textContent = d || '{{ \App\Support\Seo::DEFAULT_DESCRIPTION }}'; }
                if (socialTitle) { socialTitle.textContent = t || '{{ \App\Support\Seo::DEFAULT_TITLE }}'; }
                if (socialDesc) { socialDesc.textContent = d || '{{ \App\Support\Seo::DEFAULT_DESCRIPTION }}'; }
                if (counter) { counter.textContent = String((description ? description.value : '').length); }
            }

            if (title) { title.addEventListener('input', refresh); }
            if (description) { description.addEventListener('input', refresh); }
            refresh();
        })();
    </script>
@endpush