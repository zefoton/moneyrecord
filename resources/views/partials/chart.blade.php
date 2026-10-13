{{-- Server-rendered SVG chart honoring the page's ?chart= type (bar/line/area/
     pie). $rows is a list of ['label' => ..., 'value' => ...]. Set $horizontal
     when the natural form of the data is a ranked bar list (device, page,
     category) — it only changes the "bar" default. --}}
@php
    $type = $type ?? request('chart', 'bar');
    $rows = $rows ?? [];
    $rows = array_values(is_iterable($rows) ? (array) $rows : $rows);
    $horizontal = $horizontal ?? false;
    $max = $max ?? 31;
@endphp
{!! match ($type) {
    'line' => \App\Support\SvgChart::line($rows, $max),
    'area' => \App\Support\SvgChart::area($rows, $max),
    'pie'  => \App\Support\SvgChart::pie($rows, $max),
    default => $horizontal ? \App\Support\SvgChart::bars($rows, $max) : \App\Support\SvgChart::columns($rows, $max),
} !!}