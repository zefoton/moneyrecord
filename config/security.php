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
    | Turnstile / WAF is the first line of defence; this is the second.
    |
    */
    'login_max_attempts' => 15,
    'login_decay_minutes' => 5,

    /*
    |--------------------------------------------------------------------------
    | Registration throttling
    |--------------------------------------------------------------------------
    */
    'register_max_attempts' => 30,
    'register_decay_hours' => 1,

    /*
    |--------------------------------------------------------------------------
    | AI assistant limits (protects the user's own API key from abuse)
    |--------------------------------------------------------------------------
    */
    'ai_messages_per_minute' => 30,
    'ai_scans_per_minute' => 20,
    'ai_max_context_messages' => 20,

    'upload_max_kb' => 8192,
];