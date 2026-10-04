<?php

namespace App\Services;

use Illuminate\Support\Str;
use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Renders AI chat text as safe HTML.
 *
 * This is a deliberate trust boundary: model output is attacker-influenced
 * (prompt injection via a crafted transaction description, or a malicious
 * provider). So the text is escaped FIRST, given a tiny safe subset of
 * markdown formatting, then filtered again before it reaches the browser.
 *
 * Nothing survives that is not in the allow-list below — no scripts, no
 * styles, no event handlers, no javascript: URLs.
 */
class MarkdownSanitizer
{
    public function toHtml(?string $markdown): string
    {
        $markdown = (string) $markdown;

        if (trim($markdown) === '') {
            return '';
        }

        $html = $this->toLimitedHtml($markdown);

        return $this->purify($html);
    }

    /**
     * Escape everything, then re-introduce a small set of safe tags.
     */
    private function toLimitedHtml(string $markdown): string
    {
        // 1. Escape first. Nothing below can re-introduce a raw HTML entity.
        $text = e($markdown);

        // 2. Fenced code blocks (kept verbatim, still escaped).
        $blocks = [];
        $text = preg_replace_callback(
            '/```(\w*)\n?(.*?)```/s',
            function (array $m) use (&$blocks): string {
                $token = "\0CODE".count($blocks)."\0";
                $blocks[$token] = '<pre><code>'.rtrim($m[2]).'</code></pre>';

                return $token;
            },
            $text
        ) ?? $text;

        // 3. Inline code.
        $text = preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $text) ?? $text;

        // 4. Bold / italic.
        $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<![\*\w])\*(?!\s)(.+?)(?<!\s)\*(?![\*\w])/s', '<em>$1</em>', $text) ?? $text;

        // 5. Line breaks and lists.
        $text = nl2br($text, false);

        $text = preg_replace('/^[ \t]*[-*]\s+(.+)$/m', '<li>$1</li>', $text) ?? $text;
        $text = preg_replace('/^[ \t]*(\d+)\.\s+(.+)$/m', '<li>$2</li>', $text) ?? $text;
        $text = preg_replace('/(<li>.*?<\/li>)(?!\s*<li>)/s', '<ul>$1</ul>', $text) ?? $text;

        // 6. Headings.
        $text = preg_replace('/^###\s+(.+)$/m', '<h4>$1</h4>', $text) ?? $text;
        $text = preg_replace('/^##\s+(.+)$/m', '<h3>$1</h3>', $text) ?? $text;
        $text = preg_replace('/^#\s+(.+)$/m', '<h3>$1</h3>', $text) ?? $text;

        // 7. Restore code blocks.
        foreach ($blocks as $token => $block) {
            $text = str_replace($token, $block, $text);
        }

        // Markdown links: http(s) only, no javascript:/data: targets.
        $text = preg_replace_callback(
            '/\[([^\]]{1,120})\]\((https?:\/\/[^\s)]{1,300})\)/',
            fn (array $m) => sprintf(
                '<a href="%s" target="_blank" rel="noopener noreferrer nofollow">%s</a>',
                htmlspecialchars($m[2], ENT_QUOTES, 'UTF-8'),
                $m[1]
            ),
            $text
        ) ?? $text;

        return $text;
    }

    /**
     * Final HTMLPurifier pass. Defence in depth: even if the markdown parser
     * above had a flaw, anything script-like is stripped here.
     *
     * HTMLPurifier signals recoverable problems with trigger_error(), which
     * Laravel's handler turns into an ErrorException. Errors are therefore
     * suppressed around the call — the purifier still enforces its rules, it
     * just stops complaining about unused allow-list entries.
     */
    private function purify(string $html): string
    {
        static $purifier = null;

        if ($purifier instanceof HTMLPurifier) {
            return $purifier->purify($html);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,br,strong,b,em,i,ul,ol,li,h3,h4,pre,code,a[href|target|rel]');
        $config->set('HTML.AllowedAttributes', 'href,target,rel');
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.SafeIframe', false);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Nofollow', true);
        $config->set('HTML.TargetBlank', true);

        $purifier = new HTMLPurifier($config);

        $previous = error_reporting(0);

        try {
            return $purifier->purify($html);
        } finally {
            error_reporting($previous);
        }
    }

    /**
     * Re-purify HTML that is already stored, without re-escaping it.
     *
     * Used on the render path: chat rows are sanitised when written, but
     * sanitising again on output means a row written by an older version, an
     * import, or a future code path can never become stored XSS.
     */
    public function sanitizeStoredHtml(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        return $this->purify($html);
    }

    /**
     * Plain-text version used to build the AI system prompt context.
     */
    public function toPlainText(?string $markdown, int $limit = 200): string
    {
        return Str::limit(strip_tags((string) $markdown), $limit, '…');
    }
}
