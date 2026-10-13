<?php

namespace App\Http\Controllers;

use App\Support\HelpArticles;
use App\Support\Seo;
use Illuminate\Http\Response;

/**
 * Bagian 4 — dynamic robots.txt and sitemap.xml driven by the SEO settings.
 *
 * Served from routes instead of static files so "allow indexing" and the site
 * host can change from the panel without a deploy. Content types match the
 * file formats (robots for search crawlers, xml for sitemap readers).
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $config = Seo::config();

        $host = parse_url((string) $config['organization_url'], PHP_URL_HOST)
            ?: request()->getHost();

        $lines = $config['robots_allow']
            ? ['User-agent: *', 'Allow: /']
            : ['User-agent: *', 'Disallow: /'];

        if ($host !== '') {
            $lines[] = 'Sitemap: '.$config['organization_url'].'/sitemap.xml';
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function sitemap(): Response
    {
        $config = Seo::config();

        $base = rtrim((string) $config['organization_url'], '/') ?: url('/');

        $urls = [
            ['loc' => $base.'/', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => $base.'/login', 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => $base.'/register', 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => $base.'/help', 'changefreq' => 'monthly', 'priority' => '0.6'],
        ];

        foreach (HelpArticles::all() as $article) {
            $urls[] = [
                'loc' => $base.'/help/'.$article['slug'],
                'changefreq' => 'monthly',
                'priority' => '0.5',
            ];
        }

        $urls[] = ['loc' => $base.'/syarat-ketentuan', 'changefreq' => 'yearly', 'priority' => '0.3'];
        $urls[] = ['loc' => $base.'/kebijakan-privasi', 'changefreq' => 'yearly', 'priority' => '0.3'];
        $urls[] = ['loc' => $base.'/hubungi-kontak', 'changefreq' => 'yearly', 'priority' => '0.3'];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $loc = e($url['loc']);
            $xml .= "  <url>\n"
                ."    <loc>{$loc}</loc>\n"
                ."    <changefreq>{$url['changefreq']}</changefreq>\n"
                ."    <priority>{$url['priority']}</priority>\n"
                ."  </url>\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}