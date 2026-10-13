<?php

namespace App\Support;

/**
 * Cache-busting for long-lived static assets.
 *
 * nginx serves /css and /js with `expires 1y` + `Cache-Control: public,
 * immutable`, and Cloudflare honours it (`cf-cache-status: HIT`). That is the
 * right trade for performance — but it means the URL has to change whenever the
 * file changes, otherwise an edited asset stays frozen in every browser and on
 * the CDN edge for up to a year.
 *
 * A modal fix shipped, was correct in the file, and still did not reach users
 * because /css/app.css was a cache hit. So every layout must reference assets
 * through {@see AssetUrl::of()} rather than the bare asset() helper.
 */
final class AssetUrl
{
    /**
     * Append the file's mtime as `?v=` so each edit produces a distinct URL.
     *
     * Falls back to filemtime() of the public path, then to a stable hash of
     * the path, so the helper never emits an unversioned URL.
     */
    public static function of(string $path): string
    {
        $url = asset($path);

        $file = public_path($path);

        $version = is_file($file)
            ? (string) filemtime($file)
            : substr(md5($path), 0, 8);

        return $url.'?v='.$version;
    }
}