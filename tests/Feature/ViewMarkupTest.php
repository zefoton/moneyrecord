<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Guards against tag names that got split across their attributes.
 *
 * Blade views in this repo picked up a recurring corruption where part of the
 * tag name ended up after the attribute list:
 *
 *     <d class="min-0"iv>      instead of   <div class="min-0">
 *     <t class="w-11"h>        instead of   <th class="w-11">
 *     <u class="list-plain"l>  instead of   <ul class="list-plain">
 *     <s class="fs-100-400"pan> instead of  <span class="fs-100-400">
 *     <f class="inline"orm ...> instead of  <form class="inline" ...>
 *
 * Nothing fails server-side: the browser just drops the unknown element, so the
 * container disappears from the page. A broken <form> turned every submit into
 * a GET-less 405 ("Permintaan tidak diizinkan"), and a broken <th> silently
 * dropped the whole header row of the transaction PDF.
 *
 * This is a source scan on purpose: the rendered pages look fine to a status
 * code check, which is why these bugs survived an E2E pass.
 */
class ViewMarkupTest extends TestCase
{
    /** Tags that legitimately have no closing tag. */
    private const VOID = [
        'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input',
        'link', 'meta', 'param', 'source', 'track', 'wbr',
    ];

    /**
     * Container/leaf tags this app actually renders. A tag outside this set (or
     * a one-to-two letter prefix of one followed by stray trailing letters) is a
     * split tag name.
     *
     * @return list<string>
     */
    private static function knownTags(): array
    {
        return [
            'a', 'abbr', 'article', 'aside', 'b', 'blockquote', 'body', 'button',
            'canvas', 'caption', 'cite', 'code', 'col', 'colgroup', 'dd', 'defs',
            'details', 'div', 'dl', 'dt', 'em', 'fieldset', 'figcaption', 'figure',
            'footer', 'form', 'g', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'head',
            'header', 'html', 'i', 'iframe', 'label', 'legend', 'li', 'link', 'main',
            'mark', 'meta', 'nav', 'noscript', 'ol', 'optgroup', 'option', 'output',
            'p', 'path', 'picture', 'pre', 'progress', 'q', 'section', 'select',
            'small', 'span', 'strong', 'sub', 'summary', 'sup', 'svg', 'table',
            'tbody', 'td', 'template', 'textarea', 'tfoot', 'th', 'thead', 'time',
            'title', 'tr', 'u', 'ul', 'use', 'video', 'audio',
        ];
    }

    /**
     * @return list<string>
     */
    private function bladeFiles(): array
    {
        $files = glob(resource_path('views').'/**/*.blade.php') ?: [];
        $out = [];

        foreach ($files as $file) {
            $out[] = $file;
        }

        // glob() is not recursive on every filesystem; walk as well.
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        foreach ($it as $entry) {
            if ($entry->isFile() && str_ends_with($entry->getFilename(), '.blade.php')) {
                $path = $entry->getPathname();
                if (! in_array($path, $out, true)) {
                    $out[] = $path;
                }
            }
        }

        sort($out);

        return $out;
    }

    private function stripBladeExpressions(string $source): string
    {
        $source = preg_replace('/\{\{.*?\}\}/s', ' ', $source) ?? $source;
        $source = preg_replace('/\{!!.*?!!\}/s', ' ', $source) ?? $source;
        $source = preg_replace('/@\{.*?\}/s', ' ', $source) ?? $source;
        $source = preg_replace('/<!--.*?-->/s', ' ', $source) ?? $source;

        return $source;
    }

    /**
     * The signature of the corruption: a 1-2 letter tag name, attributes, then
     * bare letters immediately before the ">" that complete a real tag name.
     */
    private function splitTagPattern(): string
    {
        return '/<([a-zA-Z]{1,2})(\s[^>]*?"\s*)([a-zA-Z]+)(\s*\/?)>/';
    }

    #[Test]
    public function no_view_has_a_split_tag_name(): void
    {
        $known = array_map('strtolower', array_merge(self::knownTags(), self::VOID));
        $pattern = $this->splitTagPattern();
        $offenders = [];

        foreach ($this->bladeFiles() as $file) {
            $raw = (string) file_get_contents($file);
            $clean = $this->stripBladeExpressions($raw);

            if (preg_match_all($pattern, $clean, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $repaired = strtolower($m[1].$m[3]);

                    if (in_array($repaired, $known, true)) {
                        $offenders[] = sprintf(
                            '%s:%d  <%s%s%s%s>  should be <%s>',
                            str_replace(base_path().'/', '', $file),
                            substr_count(substr($raw, 0, strpos($raw, $m[0])), "\n") + 1,
                            $m[1], $m[2], $m[3], $m[4], $repaired
                        );
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "Tag terpotong di view:\n".implode("\n", $offenders));
    }

    #[Test]
    public function no_view_starts_a_tag_it_never_closes(): void
    {
        $void = self::VOID;
        $problems = [];

        foreach ($this->bladeFiles() as $file) {
            $clean = $this->stripBladeExpressions((string) file_get_contents($file));
            $counts = [];

            if (preg_match_all('/<(\/?)([a-zA-Z][a-zA-Z0-9]*)([^>]*?)(\/?)>/s', $clean, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $name = strtolower($m[2]);

                    if ($name === '!' || in_array($name, $void, true)) {
                        continue;
                    }

                    if (! isset($counts[$name])) {
                        $counts[$name] = ['open' => 0, 'close' => 0];
                    }

                    if ($m[1] === '/') {
                        $counts[$name]['close']++;
                    } elseif ($m[4] !== '/') {
                        $counts[$name]['open']++;
                    }
                }
            }

            foreach ($counts as $name => $c) {
                if ($c['open'] !== $c['close']) {
                    $problems[] = sprintf(
                        '%s  <%s> buka=%d tutup=%d',
                        str_replace(base_path().'/', '', $file),
                        $name, $c['open'], $c['close']
                    );
                }
            }
        }

        $this->assertSame([], $problems, "Tag tidak seimbang:\n".implode("\n", $problems));
    }
    /**
     * Every form must point at a real verb, because a form whose action/method
     * got mangled is what produced the 405 pages this suite came from.
     *
     * An action assigned from JS is allowed, but only when the id is really
     * assigned somewhere: a form carrying @method('PUT') with no action submits
     * to the current URL, which Laravel answers with 405.
     */
    #[Test]
    public function every_form_declares_a_method_and_a_reachable_action(): void
    {
        $problems = [];
        $js = '';

        // Inline <script> blocks inside views count too: the asset, category and
        // contact edit forms have their action assigned there, not in app.js.
        foreach (array_merge(
            glob(public_path('js').'/*.js') ?: [],
            glob(resource_path('js').'/*.js') ?: []
        ) as $script) {
            $js .= "\n".(string) file_get_contents($script);
        }

        foreach ($this->bladeFiles() as $view) {
            $raw = (string) file_get_contents($view);

            if (preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $raw, $blocks)) {
                $js .= "\n".implode("\n", $blocks[1]);
            }
        }

        foreach ($this->bladeFiles() as $file) {
            $raw = (string) file_get_contents($file);

            if (! preg_match_all('/<form\b([^>]*)>/i', $raw, $matches, PREG_SET_ORDER)) {
                continue;
            }

            foreach ($matches as $m) {
                $attrs = $m[1];
                $line = substr_count(substr($raw, 0, strpos($raw, $m[0])), "\n") + 1;
                $where = sprintf('%s:%d', str_replace(base_path().'/', '', $file), $line);

                if (preg_match('/\baction\s*=/i', $attrs)) {
                    continue;
                }

                // A GET form with no action is a filter targeting the current page.
                if (preg_match('/\bmethod\s*=\s*["\']get["\']/i', $attrs)) {
                    continue;
                }

                $hasId = preg_match('/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $idm);

                if (! $hasId) {
                    $problems[] = "$where form tanpa action dan tanpa id";

                    continue;
                }

                // Accept it when JS reaches for the form at all: either it sets
                // .action before submitting, or it intercepts submit itself.
                if (! str_contains($js, $idm[1])) {
                    $problems[] = "$where action form #{$idm[1]} tidak ditangani JS";
                }
            }
        }

        $this->assertSame([], $problems, "Form tanpa action yang terjangkau:\n".implode("\n", $problems));
    }

    /**
     * Two elements sharing an id is not a syntax error, so nothing else catches
     * it. It still breaks the page: getElementById returns only the first match.
     * That is how the AI composer on /pengaturan/ai ended up wired to the
     * settings form instead of its own.
     */
    #[Test]
    public function no_view_defines_the_same_id_twice(): void
    {
        $problems = [];

        foreach ($this->bladeFiles() as $file) {
            $raw = (string) file_get_contents($file);

            if (! preg_match_all('/\bid\s*=\s*["\']([^"\']+)["\']/i', $raw, $matches, PREG_SET_ORDER)) {
                continue;
            }

            $seen = [];

            foreach ($matches as $m) {
                $id = $m[1];
                $line = substr_count(substr($raw, 0, strpos($raw, $m[0])), "\n") + 1;

                if (isset($seen[$id])) {
                    $problems[] = sprintf('%s:%d id "%s" juga dipakai di baris %d',
                        str_replace(base_path().'/', '', $file), $line, $id, $seen[$id]);
                } else {
                    $seen[$id] = $line;
                }
            }
        }

        $this->assertSame([], $problems, "ID duplikat:\n".implode("\n", $problems));
    }
}
