{{-- Chart type switcher: batang / garis / area / pie served as GET links that
     keep every other query param (bulan, periode, from, to, …) intact and only
     swap the "chart" value. Server-rendered SVG — no client charting libs.
     Pass Chart::of() ... i.e. the current $chart ('bar' default). --}}
@php $chart = $chart ?? 'bar'; @endphp
<div class="chart-type-switch" role="group" aria-label="Jenis grafik">
    @foreach (['bar' => 'Batang', 'line' => 'Garis', 'area' => 'Area', 'pie' => 'Pie'] as $val => $label)
        @php
            $url = url()->current().'?'.http_build_query(array_merge(
                request()->except(['chart']),
                ['chart' => $val]
            ));
        @endphp
        <a href="{{ $url }}"
           class="chart-type-btn {{ $chart === $val ? 'is-active' : '' }}"
           aria-pressed="{{ $chart === $val ? 'true' : 'false' }}"
           @if($chart === $val) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</div>