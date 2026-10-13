@extends('layouts.app')

@section('title', 'Pengaturan AI')
@section('page-title', 'Asisten AI')
@section('page-subtitle', 'Pakai API key milikmu sendiri — kami tidak menyediakan key')

@section('content')
    <a href="{{ route('settings.index') }}" class="btn btn-ghost btn-sm mb-4">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Pengaturan
    </a>

    {{-- ---------- status banner: always explains the current state ---------- --}}
    @php
        $tone = match (true) {
            ! $status['enabled']             => 'warning',
            $status['status'] === 'ok'       => 'success',
            in_array($status['status'], ['expired', 'invalid_key', 'missing_key'], true) => 'error',
            default                          => 'warning',
        };
    @endphp

    <div class="alert alert-{{ $tone }} mb-4" role="status">
        <i class="fa-solid {{ $status['status'] === 'ok' ? 'fa-circle-check' : 'fa-circle-info' }} alert-icon" aria-hidden="true"></i>
        <div>
            <strong>{{ $status['title'] }}</strong>
            @if ($status['message'])
                <br>{{ $status['message'] }}
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Konfigurasi</h2>
        </div>
        <div class="card-body">
            <form class="max-640" method="POST" action="{{ route('settings.ai.save') }}" id="ai-settings-form">
                @csrf
                @method('PUT')

                <div class="card card-pad mb-4 card-subtle">
                    <label class="switch">
                        <input type="checkbox" name="enabled" value="1" id="ai-enabled"
                               @checked(old('enabled', $setting?->enabled))>
                        <span class="switch-track"></span>
                        <span>
                            <span class="font-semibold">Aktifkan Asisten AI</span><br>
                            <span class="text-sm text-muted">
                                Saat nonaktif, tombol AI dan fitur pindai struk disembunyikan sepenuhnya.
                            </span>
                        </span>
                    </label>
                </div>

                <div class="field">
                    <label class="label" for="provider">Provider <span class="req">*</span></label>
                    <select id="provider" name="provider" class="select" required>
                        @foreach ($providers as $provider)
                            <option value="{{ $provider->value }}"
                                    data-needs-base="{{ $provider->needsBaseUrl() ? '1' : '0' }}"
                                    data-requires-key="{{ $provider->requiresApiKey() ? '1' : '0' }}"
                                    data-default-base="{{ $provider->defaultBaseUrl() }}"
                                    @selected(old('provider', $setting?->provider) === $provider->value)>
                                {{ $provider->label() }}
                            </option>
                        @endforeach
                    </select>
                    <p class="field-hint" id="provider-hint"></p>
                </div>

                <div class="field">
                    <label class="label" for="api_key">API Key</label>
                    <div class="input-group">
                        <input type="password" id="api_key" name="api_key" class="input"
                               value="" autocomplete="off" spellcheck="false"
                               placeholder="{{ $setting?->maskedKey() ?? 'Tempel API key di sini' }}">
                        <button type="button" class="input-affix cursor-pointer" data-toggle-password="api_key" aria-label="Tampilkan API key">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="field-hint">
                        @if ($setting?->api_key)
                            Tersimpan sebagai <code>{{ $setting->maskedKey() }}</code>. Biarkan kosong kalau tidak ingin mengubahnya.
                        @else
                            Diambil dari dashboard provider pilihanmu. Disimpan terenkripsi, tidak pernah ditampilkan utuh.
                        @endif
                    </p>
                    @error('api_key')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                {{-- base URL: only for Ollama / Custom --}}
                <div class="field" id="base-url-field" hidden>
                    <label class="label" for="base_url">Base URL</label>
                    <input type="url" id="base_url" name="base_url" class="input"
                           placeholder="http://localhost:11434"
                           value="{{ old('base_url', $setting?->base_url) }}">
                    <p class="field-hint">Alamat server model. Untuk Ollama biasanya <code>http://localhost:11434</code>.</p>
                    @error('base_url')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label class="label" for="model">Model</label>
                    <div class="flex gap-2">
                        <select id="model" class="select" disabled>
                            <option value="">{{ ($setting?->available_models ?? []) !== [] ? 'Pilih model…' : 'Isi API key dulu, lalu muat daftar model' }}</option>
                            @foreach ($setting?->available_models ?? [] as $m)
                                <option value="{{ $m['id'] }}" @selected(old('model', $setting?->model) === $m['id'])>
                                    {{ $m['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-secondary nowrap" id="load-models">
                            <i class="fa-solid fa-rotate" aria-hidden="true"></i> Muat Model
                        </button>
                    </div>
                    <input type="hidden" id="model-hidden" name="model" value="{{ old('model', $setting?->model) }}">
                    <p class="field-hint" id="model-hint">
                        Daftar model baru bisa dimuat setelah API key disimpan.
                    </p>
                    @error('model')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="label" for="max_tokens">Panjang Jawaban Maks</label>
                        <select id="max_tokens" name="max_tokens" class="select">
                            @foreach ([512 => 'Pendek', 1024 => 'Sedang', 2048 => 'Panjang', 4096 => 'Sangat panjang'] as $v => $l)
                                <option value="{{ $v }}" @selected((int) old('max_tokens', $setting?->max_tokens ?? 1024) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label class="label" for="temperature">Kreativitas <span id="temp-value">{{ old('temperature', $setting?->temperature ?? 0.7) }}</span></label>
                        <input type="range" id="temperature" name="temperature" min="0" max="2" step="0.1"
                               value="{{ old('temperature', $setting?->temperature ?? 0.7) }}"
                               class="w-full">
                        <p class="field-hint">0 = konsisten, 1 = seimbang, 2 = lebih bervariasi.</p>
                    </div>
                </div>

                <div class="flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengaturan
                    </button>
                    <button type="button" class="btn btn-secondary" id="test-ai">
                        <i class="fa-solid fa-plug" aria-hidden="true"></i> Tes Koneksi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-pad mt-4 bg-fog">
        <h2 class="font-semibold mb-2">Kenapa pakai API key sendiri?</h2>
        <ul class="grid-2 text-sm text-muted ps-18-gap-8">
            <li>Money Record tidak pernah memakai uangmu untuk AI.</li>
            <li>Key disimpan terenkripsi dan tidak pernah ditampilkan utuh.</li>
            <li>Kamu bebas pindah provider kapan saja.</li>
            <li>Fitur lain tetap jalan tanpa key sama sekali.</li>
        </ul>
    </div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const App = window.MoneyRecord;
    const providerEl = document.getElementById('provider');
    const baseField = document.getElementById('base-url-field');
    const baseEl = document.getElementById('base_url');
    const hintEl = document.getElementById('provider-hint');
    const modelSel = document.getElementById('model');
    const modelHidden = document.getElementById('model-hidden');
    const keyEl = document.getElementById('api_key');
    const tempEl = document.getElementById('temperature');
    const tempVal = document.getElementById('temp-value');

    function syncProvider() {
        const opt = providerEl.selectedOptions[0];
        if (!opt) return;
        const needsBase = opt.dataset.needsBase === '1';
        baseField.hidden = !needsBase;
        hintEl.textContent = opt.textContent.trim();

        // Offer the provider's default base URL when switching to one that needs it.
        if (needsBase && !baseEl.value && opt.dataset.defaultBase) {
            baseEl.value = opt.dataset.defaultBase;
        }
        unlockModels();
    }

    function syncModel() {
        // Keep the real (hidden) input in sync so the form posts one value.
        if (modelSel.value) {
            modelHidden.value = modelSel.value;
        }
    }

    function unlockModels() {
        const opt = providerEl.selectedOptions[0];
        const requiresKey = opt ? opt.dataset.requiresKey !== '0' : true;
        const hasKey = keyEl.value.trim() !== '';
        const saved = @json((bool) $setting?->api_key);
        const ready = !requiresKey || hasKey || saved;

        modelSel.disabled = !ready;

        if (ready) {
            if (modelSel.options.length <= 1) {
                const current = modelHidden.value;
                modelSel.innerHTML = '<option value="">Pilih model…</option>' +
                    (current ? '<option value="' + App.escape(current) + '" selected>' + App.escape(current) + '</option>' : '');
            } else if (modelSel.options[0].value === '') {
                modelSel.options[0].textContent = 'Pilih model…';
            }
            modelHidden.value = modelSel.value || modelHidden.value;
        } else if (modelSel.options.length <= 1) {
            modelSel.innerHTML = '<option value="">Isi API key dulu, lalu muat daftar model</option>';
        }
    }

    providerEl.addEventListener('change', syncProvider);
    modelSel.addEventListener('change', function () { modelHidden.value = modelSel.value; });
    keyEl.addEventListener('input', unlockModels);
    tempEl.addEventListener('input', function () { tempVal.textContent = tempEl.value; });

    syncProvider();
    syncModel();

    document.getElementById('load-models')?.addEventListener('click', async function () {
        const btn = this;
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memuat…';

        const payload = {
            provider: providerEl.value,
            api_key: keyEl.value,
            base_url: baseEl.value,
        };
        const { ok, data } = await App.request('/pengaturan/ai/models', { method: 'POST', body: payload });
        btn.disabled = false;
        btn.innerHTML = original;

        const hint = document.getElementById('model-hint');

        // Inline color writes are blocked by the nonce-only style-src; levels
        // are expressed with the text-* utility classes instead.
        const paintHint = function (level) {
            hint.classList.remove('text-income', 'text-warning', 'text-expense');
            hint.classList.add('text-' + level);
        };

        if (!ok || !data) {
            hint.textContent = 'Gagal menghubungi server. Cek internet kamu.';
            paintHint('expense');
            return;
        }

        if (!data.ok) {
            hint.textContent = data.message;
            paintHint('expense');
            App.toast(data.message, 'error');
            return;
        }

        const models = data.models || [];
        if (!models.length) {
            hint.textContent = 'Provider tidak mengembalikan model apa pun untuk key ini.';
            paintHint('warning');
            return;
        }

        modelSel.disabled = false;
        modelSel.innerHTML = '<option value="">Pilih model…</option>' +
            models.map(function (m) {
                return '<option value="' + m.id + '">' + m.label + '</option>';
            }).join('');
        syncModel();

        paintHint('income');
        hint.textContent = models.length + ' model tersedia. Pilih salah satu lalu simpan.';
        App.toast(data.message, 'success');
    });

    document.getElementById('test-ai')?.addEventListener('click', async function () {
        const btn = this;
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengetes…';

        const payload = {
            provider: providerEl.value,
            api_key: keyEl.value,
            base_url: baseEl.value,
            model: modelHidden.value || modelSel.value,
        };
        const { ok, data } = await App.request('/pengaturan/ai/test', { method: 'POST', body: payload });

        btn.disabled = false;
        btn.innerHTML = original;

        if (data) {
            App.toast(data.message, data.ok ? 'success' : 'error', data.ok ? 4000 : 8000);
        } else if (!ok) {
            App.toast('Gagal menghubungi server.', 'error');
        }
    });
});
</script>
@endpush
