@php
    $messages = $aiMessages ?? [];
@endphp

@forelse ($messages as $message)
    <div class="ai-msg is-{{ $message->role }}">
        <span class="ai-msg-avatar" aria-hidden="true">
            <i class="{{ $message->role === 'user' ? 'fa-solid fa-user' : 'fa-solid fa-wand-magic-sparkles' }}"></i>
        </span>
        <div class="ai-msg-bubble">
            @if ($message->role === 'assistant')
                {{-- Assistant text is sanitised on write AND re-purified here,
                     so no stored row can ever inject markup. --}}
                {!! app(\App\Services\MarkdownSanitizer::class)->sanitizeStoredHtml($message->content) !!}
            @else
                {{-- The user's own message is plain text: always escape it. --}}
                {{ $message->content }}
            @endif
        </div>
    </div>
@empty
    <div class="ai-msg is-assistant">
        <span class="ai-msg-avatar" aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
        <div class="ai-msg-bubble">
            <p><strong>Halo! Saya asisten keuangan Money Record.</strong></p>
            <p>Saya bisa bantu kamu:</p>
            <ul>
                <li>Merangkum pemasukan &amp; pengeluaranmu</li>
                <li>Menunjukkan ke mana uang paling banyak keluar</li>
                <li>Menyarankan anggaran yang realistis</li>
                <li>Memindai struk dan membuatkan draf transaksi</li>
            </ul>
            <p>Mulai dengan bertanya apa saja di bawah.</p>
        </div>
    </div>
@endforelse
