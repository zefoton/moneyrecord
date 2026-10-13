@php
    /**
     * The assistant is only rendered when it can actually work, so beginners
     * never meet a dead button. $aiState is prepared by the AppViewComposer.
     */
    $ai = $aiState ?? null;
    $scanAssets = $scanAssets ?? collect();
    $aiEnabled = (bool) ($ai['enabled'] ?? false);
    $aiReady   = (bool) ($ai['ready'] ?? false);
    $aiStatus  = $ai['status'] ?? 'unknown';
    $aiMessage = $ai['message'] ?? null;
@endphp

{{-- Mobile launcher --}}
@if ($aiEnabled)
    <button type="button" class="ai-fab" id="ai-fab"
            aria-label="Buka asisten AI" aria-expanded="false" aria-controls="ai-panel">
        <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
    </button>
@endif

<aside class="ai-panel" id="ai-panel" aria-label="Asisten AI Money Record" aria-hidden="true" data-width="380">
    <div class="ai-resizer" id="ai-resizer" role="separator" aria-orientation="vertical" aria-label="Ubah ukuran panel" title="Tarik untuk mengubah ukuran"></div>
    <div class="ai-head">
        <span class="ai-head-icon"><i class="fa-solid fa-sparkles" aria-hidden="true"></i></span>
        <div class="ai-head-text">
            <p class="ai-head-title">Asisten AI</p>
            <p class="ai-head-sub" id="ai-model-label">{{ $ai['model_label'] ?? 'Belum diatur' }}</p>
        </div>
        <div class="ai-head-actions">
            <button type="button" class="ai-icon-btn" id="ai-reset" title="Mulai obrolan baru" aria-label="Mulai obrolan baru">
                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
            </button>
            <button type="button" class="ai-icon-btn" id="ai-close" title="Tutup" aria-label="Tutup asisten AI">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    @if (! $aiEnabled)
        <div class="ai-status is-warn">
            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
            <div>
                <strong>Asisten AI sedang nonaktif.</strong><br>
                Aktifkan di <a href="{{ route('settings.ai') }}">Pengaturan AI</a> kalau kamu ingin bantuan AI.
            </div>
        </div>
    @elseif (! $aiReady)
        {{-- Plain-language explanation of exactly what is wrong --}}
        <div class="ai-status {{ in_array($aiStatus, ['expired', 'invalid_key', 'missing_key'], true) ? 'is-error' : 'is-warn' }}">
            <i class="fa-solid {{ $aiStatus === 'network_error' ? 'fa-wifi' : 'fa-triangle-exclamation' }}" aria-hidden="true"></i>
            <div>
                <strong>{{ $ai['title'] ?? 'AI belum siap digunakan' }}</strong><br>
                {{ $aiMessage }}<br>
                <a href="{{ route('settings.ai') }}">Perbaiki di Pengaturan AI &rarr;</a>
            </div>
        </div>
    @endif

    <div class="ai-log" id="ai-log" role="log" aria-live="polite">
        @include('partials.ai-chat-messages')
    </div>

    @if ($aiReady)
        <div class="ai-chips" id="ai-chips">
            <button type="button" class="ai-chip" data-prompt="Ringkasan kondisi keuangan saya bulan ini.">Ringkasan bulan ini</button>
            <button type="button" class="ai-chip" data-prompt="Ke mana uang saya paling banyak pengeluaran?">Ke mana uang keluar?</button>
            <button type="button" class="ai-chip" data-prompt="Bantu saya buat anggaran pengeluaran yang realistis.">Saran anggaran</button>
            <button type="button" class="ai-chip" data-prompt="Ada transaksi yang mencurigakan atau tidak wajar?">Cek transaksi aneh</button>
        </div>

        {{-- Receipt scan: only rendered when the AI is usable --}}
        <div class="ai-scan">
            <input type="file" id="ai-scan-file" accept="image/jpeg,image/png,image/webp" hidden>
            <button type="button" class="ai-chip" id="ai-scan-btn">
                <i class="fa-solid fa-camera" aria-hidden="true"></i> Pindai struk
            </button>
            <span class="ai-scan-status text-xs" id="ai-scan-status" aria-live="polite"></span>
        </div>
    @endif

    <form class="ai-compose" id="ai-form" autocomplete="off">
        <label class="sr-only" for="ai-input">Tulis pertanyaan</label>
        <textarea class="ai-compose-input" id="ai-input" name="message" rows="1"
                  placeholder="Tanya apa saja tentang keuanganmu…"
                  {{ $aiReady ? '' : 'disabled' }}></textarea>
        <button type="submit" class="ai-send" id="ai-send" {{ $aiReady ? '' : 'disabled' }}
                aria-label="Kirim pesan">
            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
        </button>
    </form>

    <p class="ai-foot-note">
        Pesan dikirim ke provider AI pilihanmu dengan API key milikmu sendiri.
    </p>
</aside>
