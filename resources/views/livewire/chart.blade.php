@php
    $id = uniqid();
@endphp
<div {!! $main_attributes !!}>
    <canvas data-chart-id="{{ $id }}"></canvas>
    <div class="chart-legend" id="legend-container-{{ $id }}"></div>
</div>

<script>
    window.chartData = window.chartData || {};
    window.chartData['{{ $id }}'] = @json($chartData);
</script>

