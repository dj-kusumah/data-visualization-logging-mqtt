@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Realtime ESP32 sensor visualization via MQTT')

@section('content')
    <div class="d-flex justify-content-end mb-3">
        <button class="btn btn-sm btn-light shadow-sm" id="btnRefresh">
            <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="card stat-card stat-temp">
                <div class="card-body">
                    <i class="bi bi-thermometer-half stat-icon"></i>
                    <div class="stat-label">Temperature</div>
                    <div class="stat-value"><span id="lastT">{{ $stats['last_t'] ?? '-' }}</span><small style="font-size:1rem"> °C</small></div>
                    <div class="stat-foot">esp32/sensor/temperature</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card stat-card stat-hum">
                <div class="card-body">
                    <i class="bi bi-droplet-half stat-icon"></i>
                    <div class="stat-label">Humidity</div>
                    <div class="stat-value"><span id="lastH">{{ $stats['last_h'] ?? '-' }}</span><small style="font-size:1rem"> %</small></div>
                    <div class="stat-foot">esp32/sensor/humidity</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card stat-card stat-press">
                <div class="card-body">
                    <i class="bi bi-speedometer stat-icon"></i>
                    <div class="stat-label">Pressure</div>
                    <div class="stat-value"><span id="lastP">{{ $stats['last_p'] ?? '-' }}</span><small style="font-size:1rem"> hPa</small></div>
                    <div class="stat-foot">esp32/sensor/pressure</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card stat-card stat-total">
                <div class="card-body">
                    <i class="bi bi-database-fill stat-icon"></i>
                    <div class="stat-label">Total Log</div>
                    <div class="stat-value">{{ number_format($stats['total']) }}</div>
                    <div class="stat-foot">Last: <span id="lastAt">{{ optional($stats['last_at'])->format('Y-m-d H:i:s') ?? '-' }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card chart-card">
                <div class="card-header"><i class="bi bi-thermometer-half text-danger"></i> Temperature (°C) — per 30 min</div>
                <div class="card-body"><canvas id="chartTemp"></canvas></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card chart-card">
                <div class="card-header"><i class="bi bi-droplet-half text-primary"></i> Humidity (%) — per 30 min</div>
                <div class="card-body"><canvas id="chartHum"></canvas></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card chart-card">
                <div class="card-header"><i class="bi bi-speedometer text-success"></i> Pressure (hPa) — per 30 min</div>
                <div class="card-body"><canvas id="chartPress"></canvas></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card chart-card">
                <div class="card-header"><i class="bi bi-graph-up-arrow"></i> Combined (dual axis) — per 30 min</div>
                <div class="card-body"><canvas id="chartCombined"></canvas></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const charts = {};

function buildLine(ctx, label, data, labels, color) {
    return new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: label,
                data: data,
                borderColor: color,
                backgroundColor: color + '33',
                tension: 0.3,
                fill: true,
                spanGaps: true,
                pointRadius: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } } }
        }
    });
}

function buildCombined(ctx, labels, t, h, p) {
    return new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                { label: 'Temperature (°C)', data: t, borderColor: '#dc3545', tension: .3, yAxisID: 'y' },
                { label: 'Humidity (%)',     data: h, borderColor: '#0d6efd', tension: .3, yAxisID: 'y' },
                { label: 'Pressure (hPa)',   data: p, borderColor: '#198754', tension: .3, yAxisID: 'y1' },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y:  { type: 'linear', position: 'left' },
                y1: { type: 'linear', position: 'right', grid: { drawOnChartArea: false } },
                x:  { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }
            }
        }
    });
}

async function loadCharts() {
    const res = await fetch("{{ route('dashboard.chart') }}");
    const d = await res.json();

    if (charts.t) { charts.t.destroy(); charts.h.destroy(); charts.p.destroy(); charts.c.destroy(); }

    charts.t = buildLine(document.getElementById('chartTemp').getContext('2d'),
        'Temperature (°C)', d.temperature, d.labels, '#dc3545');
    charts.h = buildLine(document.getElementById('chartHum').getContext('2d'),
        'Humidity (%)', d.humidity, d.labels, '#0d6efd');
    charts.p = buildLine(document.getElementById('chartPress').getContext('2d'),
        'Pressure (hPa)', d.pressure, d.labels, '#198754');
    charts.c = buildCombined(document.getElementById('chartCombined').getContext('2d'),
        d.labels, d.temperature, d.humidity, d.pressure);
}

async function loadLatest() {
    const res = await fetch("{{ route('dashboard.latest') }}");
    const d = await res.json();
    if (d.id) {
        document.getElementById('lastT').textContent  = d.t  ?? '-';
        document.getElementById('lastH').textContent  = d.h  ?? '-';
        document.getElementById('lastP').textContent  = d.p  ?? '-';
        document.getElementById('lastAt').textContent = d.at ?? '-';
    }
}

document.getElementById('btnRefresh').addEventListener('click', () => { loadCharts(); loadLatest(); });

loadCharts();
loadLatest();
setInterval(loadLatest, 5000);
setInterval(loadCharts, 60000);
</script>
@endpush
