<?php

namespace App\Support;

/**
 * Tiny server-rendered SVG charts used on the admin analytics page.
 *
 * Charts are static SVG so they are deterministic, print-proof, CSP-safe (no
 * executable bits) and never depend on a CDN. Values are numbers only; the
 * labels are escaped by the caller before they reach here.
 *
 * @param  list<array{label: string, value: int|float}>  $rows
 */
final class SvgChart
{
    /** ids for area gradients — deterministic per render order across a page. */
    private static int $areaCounter = 0;

    /**
     * Ranked horizontal bars drawn as <svg> (no inline style — CSP).
     *
     * @param  list<array{label: string, value: int|float}>  $rows
     */
    public static function bars(array $rows, int $max = 10): string
    {
        $rows = array_values(array_slice($rows, 0, $max));

        if ($rows === []) {
            return '<p class="text-muted sys-subhead">Belum ada data.</p>';
        }

        $top = max(1, max(array_map(fn ($r) => (int) $r['value'], $rows)));
        $rowH = 24;
        $lead = 190;
        $tail = 260;
        $width = 680;
        $height = $rowH * count($rows) + 4;

        $parts = ['<svg class="vis-columns" viewBox="0 0 '.$width.' '.$height.'" role="img" aria-label="Perangkingan">'];

        foreach ($rows as $i => $row) {
            $y = $i * $rowH + 4;
            $label = e(\Illuminate\Support\Str::limit((string) $row['label'], 26));
            $barWidth = round(((int) $row['value']) / $top * ($width - $lead - $tail));
            $value = e((string) number_format((int) $row['value']));

            $parts[] = '<text x="6" y="'.($y + 13).'" class="vis-svg-label">'.$label.'</text>';
            $parts[] = '<rect x="'.$lead.'" y="'.$y.'" width="'.max(2, $barWidth).'" height="11" rx="3" class="vis-svg-bar"><title>'.e((string) $row['label']).': '.$value.'</title></rect>';
            $parts[] = '<text x="'.($width - 6).'" y="'.($y + 13).'" text-anchor="end" class="vis-svg-value">'.$value.'</text>';
        }

        $parts[] = '</svg>';

        return implode('', $parts);
    }

    /**
     * Vertical column chart for a time series. Renders real <svg> so it scales
     * with the container.
     *
     * @param  list<array{label: string, value: int|float}>  $rows
     * @param  int  $maxPoints  collapse older points when the series is long
     */
    public static function columns(array $rows, int $maxPoints = 31): string
    {
        if ($rows === []) {
            return '<p class="text-muted sys-subhead">Belum ada data.</p>';
        }

        if (count($rows) > $maxPoints) {
            $rows = array_slice($rows, -$maxPoints);
        }

        $top = max(1, max(array_map(fn ($r) => (int) $r['value'], $rows)));
        $n = count($rows);
        $width = max(320, $n * 22 + 40);
        $height = 180;
        $padBottom = 26;

        $barWidth = 14;
        $gap = $n > 1 ? ($width - 40 - $barWidth * $n) / ($n - 1) : 0;

        $bars = '';
        $labels = '';

        foreach ($rows as $i => $row) {
            $value = max(0, (int) $row['value']);
            $h = $value === 0 ? 2 : round($value / $top * ($height - $padBottom - 14));
            $x = 20 + $i * ($barWidth + $gap);
            $y = $height - $padBottom - $h;
            $show = $n <= 31 || $i % max(1, (int) ceil($n / 15)) === 0;
            $bars .= '<rect x="'.$x.'" y="'.$y.'" width="'.$barWidth.'" height="'.$h.'" rx="3" fill="currentColor"><title>'.e((string) $row['label']).': '.number_format($value).'</title></rect>';
            $labels .= $show
                ? '<text x="'.($x + $barWidth / 2).'" y="'.($height - 8).'" text-anchor="middle" class="vis-axis-label">'.e((string) $row['label']).'</text>'
                : '';
        }

        return '<svg class="vis-columns" viewBox="0 0 '.$width.' '.$height.'" role="img" aria-label="Grafik tren">'.$bars.$labels.'</svg>';
    }

    /**
     * Hourly heatmap: 24 columns (0-23) over the requested rows.
     *
     * @param  list<array{hour: int, value: int}>  $rows
     */
    public static function heatmap(array $rows): string
    {
        $byHour = array_column($rows, 'value', 'hour');
        $top = max(1, max(array_column($rows, 'value') ?: [0]));

        $out = '<div class="vis-heat" role="img" aria-label="Jumlah kunjungan per jam">';

        for ($hour = 0; $hour < 24; $hour++) {
            $value = (int) ($byHour[$hour] ?? 0);
            $level = $value === 0 ? 0 : max(1, (int) round($value / $top * 4));
            $out .= '<span class="vis-heat-cell vis-heat-'.$level.'" title="'.$hour.':00 - '.$value.' kunjungan"></span>';
        }

        return $out.'</div><p class="sys-subhead text-muted">0 (gelap) s.d. 4 (terang) — dari kiri ke kanan jam 00.00 hingga 23.00.</p>';
    }

    /**
     * One shared chart geometry for line/area/column: an x-series of values
     * mapped onto an svg viewBox. Everything is numbers-only; labels are
     * escaped by the caller.
     *
     * @param  list<array{label: string, value: int|float}>  $rows
     * @return array{x: float, y: float, label: string}[]
     */
    private static function seriesPoints(array $rows): array
    {
        $top = max(1, max(array_map(fn ($r) => (int) $r['value'], $rows)));
        $n = count($rows);
        $width = max(320, $n * 24 + 40);
        $height = 180;
        $padTop = 14;
        $padBottom = 26;
        $plotH = $height - $padTop - $padBottom;

        $points = [];
        foreach ($rows as $i => $row) {
            $x = 20 + $i * (($width - 40) / max(1, $n - 1));
            $value = max(0, (int) $row['value']);
            $ratio = $value / $top;
            $y = $padTop + $plotH - ($ratio * $plotH);
            $points[] = [
                'x'     => round($x, 1),
                'y'     => round($value === 0 ? $padTop + $plotH : $y, 1),
                'label' => e((string) $row['label']),
                'value' => (int) $row['value'],
                'title' => e((string) $row['label']).': '.number_format((int) $row['value']),
                'show'  => $n <= 31 || $i % max(1, (int) ceil($n / 15)) === 0,
            ];
        }

        return $points;
    }

    private static function seriesSvgHeader(array $points): array
    {
        $n = count($points);
        return [max(320, $n * 24 + 40), 180];
    }

    /**
     * Line chart for a time series. Colored via the .vis-line CSS class (no
     * inline style — CSP).
     *
     * @param  list<array{label: string, value: int|float}>  $rows
     */
    public static function line(array $rows, int $maxPoints = 31): string
    {
        if ($rows === []) {
            return '<p class="text-muted sys-subhead">Belum ada data.</p>';
        }
        $rows = array_slice($rows, -$maxPoints);
        $points = self::seriesPoints($rows);
        $n = count($points);
        [$width, $height] = self::seriesSvgHeader($points);

        $coords = implode(' ', array_map(fn ($p) => $p['x'].','.$p['y'], $points));
        $labels = '';
        foreach ($points as $p) {
            $labels .= $p['show']
                ? '<text x="'.$p['x'].'" y="'.($height - 8).'" text-anchor="middle" class="vis-axis-label">'.$p['label'].'</text>'
                : '';
        }

        return '<svg class="vis-line-chart" viewBox="0 0 '.$width.' '.$height.'" role="img" aria-label="Grafik garis">'
            .'<polyline class="vis-line" points="'.$coords.'"><title>'.$points[$n - 1]['title'].'</title></polyline>'
            .'<g class="vis-line-dots">'
            .implode('', array_map(fn ($p) => '<circle cx="'.$p['x'].'" cy="'.$p['y'].'" r="3"><title>'.$p['title'].'</title></circle>', $points))
            .'</g>'.$labels.'</svg>';
    }

    /**
     * Area chart — the same series filled to the baseline with a soft
     * vertical gradient (defined in <defs>, colored by CSS stops because an
     * inline style= would violate the CSP).
     *
     * @param  list<array{label: string, value: int|float}>  $rows
     */
    public static function area(array $rows, int $maxPoints = 31): string
    {
        if ($rows === []) {
            return '<p class="text-muted sys-subhead">Belum ada data.</p>';
        }
        $rows = array_slice($rows, -$maxPoints);
        $points = self::seriesPoints($rows);
        [$width, $height] = self::seriesSvgHeader($points);

        $base = $height - 20;
        $coords = implode(' ', array_map(fn ($p) => $p['x'].','.$p['y'], $points));
        $close = $points[count($points) - 1]['x'].','.$base.' '.$points[0]['x'].','.$base;
        $labels = '';
        foreach ($points as $p) {
            $labels .= $p['show']
                ? '<text x="'.$p['x'].'" y="'.($height - 8).'" text-anchor="middle" class="vis-axis-label">'.$p['label'].'</text>'
                : '';
        }

        $gradId = 'vis-area-grad-'.(self::$areaCounter++ % 9);

        return '<svg class="vis-area-chart" viewBox="0 0 '.$width.' '.$height.'" role="img" aria-label="Grafik area">'
            .'<defs><linearGradient id="'.$gradId.'" x1="0" y1="0" x2="0" y2="1">'
            .'<stop offset="0%" class="vis-stop-top"/><stop offset="100%" class="vis-stop-bot"/>'
            .'</linearGradient></defs>'
            .'<polygon class="vis-area" points="'.implode(' ', array_map(fn ($p) => $p['x'].','.$p['y'], $points)).' '.$close.'" fill="url(#'.$gradId.').'
            .'<polyline class="vis-line" points="'.$coords.'"></polyline>'
            .'<g class="vis-line-dots">'
            .implode('', array_map(fn ($p) => '<circle cx="'.$p['x'].'" cy="'.$p['y'].'" r="3"><title>'.$p['title'].'</title></circle>', $points))
            .'</g>'.$labels.'</svg>';
    }

    /**
     * Donut chart for share-shaped data (income vs expense, per-category,
     * devices, pages…). Segments are circles with stroke-dasharray, colored
     * by CSS classes (vis-slice-N), with a legend beneath — no inline style.
     *
     * @param  list<array{label: string, value: int|float}>  $rows
     */
    public static function pie(array $rows, int $max = 8): string
    {
        $rows = array_values(array_filter($rows, fn ($r) => ((float) ($r['value'] ?? 0)) > 0));
        $rows = array_slice($rows, 0, $max);

        if ($rows === []) {
            return '<p class="text-muted sys-subhead">Belum ada data.</p>';
        }

        $total = array_sum(array_map(fn ($r) => (float) $r['value'], $rows));
        $total = max(1.0, $total);

        $r = 64;
        $circ = 2 * M_PI * $r;
        $offset = 0.0;
        $segments = '';

        foreach ($rows as $i => $row) {
            $len = ((float) $row['value']) / $total * $circ;
            $segments .= '<circle class="vis-slice-'.($i % 8).'" cx="100" cy="100" r="'.$r.'" fill="none" '
                .'stroke-width="34" stroke-dasharray="'.round($len, 2).' '.round(max(0, $circ - $len) + 2, 2).'" '
                .'stroke-dashoffset="'.round(-$offset, 2).'" transform="rotate(-90 100 100)">'
                .'<title>'.e((string) $row['label']).': '.number_format((float) $row['value']).'</title></circle>';
            $offset += $len;
        }

        $legend = '<div class="vis-pie-legend">';
        foreach ($rows as $i => $row) {
            $pct = round(((float) $row['value']) / $total * 100, 1);
            $legend .= '<div class="vis-pie-row">'
                .'<span class="vis-pie-dot vis-slice-'.($i % 8).'-dot" aria-hidden="true"></span>'
                .'<span class="vis-pie-name">'.e(\Illuminate\Support\Str::limit((string) $row['label'], 24)).'</span>'
                .'<span class="vis-pie-value">'.number_format($pct, 1).'%</span>'
                .'</div>';
        }
        $legend .= '</div>';

        return '<div class="vis-pie">'
            .'<svg viewBox="0 0 200 200" role="img" aria-label="Grafik pie">'.$segments.'</svg>'
            .$legend.'</div>';
    }
}