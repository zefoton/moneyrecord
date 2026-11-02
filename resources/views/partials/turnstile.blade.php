@php
    $turnstileService = app(\App\Services\TurnstileService::class);
@endphp

@if ($turnstileService->isEnabled())
    <div class="turnstile-wrapper my-3 flex flex-col items-center justify-center">
        <div class="cf-turnstile" data-sitekey="{{ $turnstileService->getSiteKey() }}" data-theme="auto"></div>
        @error('turnstile')
            <p class="field-error mt-2 text-center" style="color: #ef4444; font-size: 0.85rem; font-weight: 500;">
                <i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> {{ $message }}
            </p>
        @enderror
    </div>
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif
