<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy: connect-src allow-list
    |--------------------------------------------------------------------------
    |
    | Only these hosts may be contacted by the browser. Add an AI provider or
    | self-hosted model here when you enable it — nothing is allowed by
    | wildcard, so a compromised third party cannot exfiltrate page data.
    |
    */
    'csp_connect' => [
        'https://api.openai.com',
        'https://api.anthropic.com',
        'https://generativelanguage.googleapis.com',
        'https://openrouter.ai',
        'http://localhost:11434',
        'http://127.0.0.1:11434',
    ],

    /*
    |--------------------------------------------------------------------------
    | Login throttling
    |--------------------------------------------------------------------------
    |
    | Failed logins allowed per account per window, and per IP. Cloudflare
    | Turnstile is the first line of defence; this is the second.
    |
    */
    'login_max_attempts' => 5,
    'login_decay_minutes' => 15,

    /*
    |--------------------------------------------------------------------------
    | Registration throttling
    |--------------------------------------------------------------------------
    */
    'register_max_attempts' => 5,
    'register_decay_hours' => 24,

    /*
    |--------------------------------------------------------------------------
    | AI assistant limits (protects the user's own API key from abuse)
    |--------------------------------------------------------------------------
    */
    'ai_messages_per_minute' => 12,
    'ai_max_context_messages' => 20,

    'upload_max_kb' => 8192,
];