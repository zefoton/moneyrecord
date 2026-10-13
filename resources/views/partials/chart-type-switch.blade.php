{{-- Chart type switcher: dropdown (Batang / Garis / Area / Pie)
     Preserves existing GET query parameters and swaps the "chart" value. --}}
@php
    static $chartDropdownSeq = 0;
    $chartDropdownSeq++;
    $chart = $chart ?? request('chart', 'bar');
    $queryKey = $paramName ?? 'chart';
    $suffix = $idSuffix ?? $chartDropdownSeq;
    $dropdownId = 'chart-type-select-' . $suffix;
    $queryParams = request()->except([$queryKey]);
    $navUrl = url()->current() . '?' . (count($queryParams) ? http_build_query($queryParams) . '&' : '') . $queryKey . '=';
@endphp
<div class="chart-type-dropdown-wrap">
    <label for="{{ $dropdownId }}" class="sr-only">Jenis Grafik</label>
    <select id="{{ $dropdownId }}"
            class="select select-compact input-auto-sm chart-type-select"
            data-on-change="navigate"
            data-navigate-url="{{ $navUrl }}"
            aria-label="Pilih jenis grafik">
        <option value="bar" @selected($chart === 'bar')>Grafik Batang</option>
        <option value="line" @selected($chart === 'line')>Grafik Garis</option>
        <option value="area" @selected($chart === 'area')>Grafik Area</option>
        <option value="pie" @selected($chart === 'pie')>Grafik Pie</option>
    </select>
</div>