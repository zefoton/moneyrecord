<?php

namespace App\Support;

/**
 * Device / bot classification from a user-agent string, minus any external
 * library. Good enough for analytics buckets: crawlers are dropped at capture
 * time instead of polluting the tables.
 */
final class Device
{
    /** @var list<string> UAs that are never human page views. */
    public const BOT_KEYWORDS = [
        'bot', 'crawl', 'spider', 'slurp', 'bingpreview', 'duckduckbot',
        'facebookexternalhit', 'linkedinbot', 'twitterbot', 'whatsapp',
        'telegrambot', 'yandex', 'baiduspider', 'semrush', 'ahrefs', 'mj12bot',
        'dotbot', 'rogerbot', 'curl', 'wget', 'python-requests', 'python-urllib',
        'go-http-client', 'okhttp', 'httpclient', 'java/', 'libwww', 'scrapy',
        'headlesschrome', 'phantomjs', 'puppeteer', 'playwright', 'lighthouse',
        'pagepeed', 'gtmetrix', 'pingdom', 'uptimerobot', 'monitoring', 'checker',
    ];

    public static function isBot(?string $userAgent): bool
    {
        $ua = mb_strtolower((string) $userAgent);

        if ($ua === '') {
            return false;
        }

        foreach (self::BOT_KEYWORDS as $keyword) {
            if (str_contains($ua, $keyword)) {
                return true;
            }
        }

        return false;
    }

    public static function detect(?string $userAgent): string
    {
        $ua = mb_strtolower((string) $userAgent);

        if (str_contains($ua, 'ipad')
            || str_contains($ua, 'tablet')
            || (str_contains($ua, 'android') && ! str_contains($ua, 'mobile'))) {
            return 'tablet';
        }

        if (preg_match('/mobile|android|iphone|ipod|windows phone|opera mini|blackberry/i', $ua)) {
            return 'mobile';
        }

        if ($ua === '') {
            return 'other';
        }

        return 'desktop';
    }
}