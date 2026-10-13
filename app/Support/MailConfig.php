<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Mail provider configuration stored in `settings` so the panel can change
 * the transport without touching .env.
 *
 * The engine is always SMTP: Brevo, Mailgun, Resend and Postmark all relay
 * over SMTP, and their host/port/encryption presets below only prefill the
 * form. This keeps the module testable with every provider path exercising
 * the same transport code.
 */
class MailConfig
{
    public const PROVIDERS = [
        'smtp'     => 'SMTP Kustom',
        'brevo'    => 'Brevo (SMTP)',
        'mailgun'  => 'Mailgun (SMTP)',
        'resend'   => 'Resend (SMTP)',
        'postmark' => 'Postmark (SMTP)',
    ];

    /** Default host/port/encryption the preset fills in when picked. */
    public const PRESETS = [
        'smtp'     => ['host' => '', 'port' => 587, 'encryption' => 'tls'],
        'brevo'    => ['host' => 'smtp-relay.brevo.com', 'port' => 587, 'encryption' => 'tls'],
        'mailgun'  => ['host' => 'smtp.mailgun.org', 'port' => 587, 'encryption' => 'tls'],
        'resend'   => ['host' => 'smtp.resend.com', 'port' => 587, 'encryption' => 'tls'],
        'postmark' => ['host' => 'smtp.postmarkapp.com', 'port' => 587, 'encryption' => 'tls'],
    ];

    /**
     * @return array{
     *   provider: string, host: string, port: int, encryption: string,
     *   username: string, from_name: string, from_address: string
     * }
     */
    public static function config(): array
    {
        $provider = (string) Setting::get('mail.provider', 'smtp');
        $preset = self::PRESETS[$provider] ?? self::PRESETS['smtp'];

        return [
            'provider'     => $provider,
            'host'         => (string) Setting::get('mail.host', $preset['host']),
            'port'         => (int) Setting::get('mail.port', $preset['port']),
            'encryption'   => (string) Setting::get('mail.encryption', $preset['encryption']),
            'username'     => (string) Setting::get('mail.username', ''),
            'from_name'    => (string) Setting::get('mail.from_name', config('mail.from.name', 'Money Record')),
            'from_address' => (string) Setting::get('mail.from_address', config('mail.from.address', 'noreply@moneyrecord.app')),
        ];
    }

    /** The SMTP password is a secret — never returned by config(). */
    public static function password(): string
    {
        return (string) Setting::get('mail.password', '');
    }

    /** True once the panel has typed enough to build a transport. */
    public static function isConfigured(): bool
    {
        $config = self::config();

        return $config['host'] !== '' && $config['port'] > 0 && $config['from_address'] !== '';
    }

    /** @return array<string, mixed> Laravel mailer config for MailManager::buildMailer. */
    public static function transportConfig(): array
    {
        $config = self::config();

        return [
            'transport'  => 'smtp',
            'host'       => $config['host'],
            'port'       => $config['port'],
            'encryption' => $config['encryption'] === 'none' ? null : $config['encryption'],
            'username'   => $config['username'],
            'password'   => self::password(),
            'timeout'    => 15,
            'local_domain' => parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST),
        ];
    }
}