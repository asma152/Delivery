@extends('layouts.admin')

@section('title', 'Tableau de bord')

@php
    $hour = now()->hour;
    $welcomeGreeting = $hour < 18 ? 'Bonjour' : 'Bonsoir';
    $currentUserName = auth()->user()->name ?? 'Admin Wassili Route';

    $createOrderUrl = route('admin.orders.index', ['create' => 1]);
    $ordersUrl = Route::has('admin.orders.index') ? route('admin.orders.index') : '#';

    $statusOverviewCards = [
        ['label' => 'En attente', 'status' => 'En attente', 'icon' => 'ti-hourglass', 'tone' => 'orange'],
        ['label' => 'Au dépôt', 'status' => 'Au dépôt', 'icon' => 'ti-building-warehouse', 'tone' => 'purple'],
        ['label' => 'À vérifier', 'status' => 'À vérifier', 'icon' => 'ti-search', 'tone' => 'yellow'],
        ['label' => 'En livraison', 'status' => 'En livraison', 'icon' => 'ti-truck-delivery', 'tone' => 'blue'],
        ['label' => 'Livré', 'status' => 'Livré', 'icon' => 'ti-circle-check', 'tone' => 'green'],
        ['label' => 'Retour dépôt', 'status' => 'Retour dépôt', 'icon' => 'ti-corner-up-left', 'tone' => 'red'],
        ['label' => 'Retour', 'status' => 'Retour', 'icon' => 'ti-arrow-back-up', 'tone' => 'red'],
        ['label' => 'Retour final', 'status' => 'Retour final', 'icon' => 'ti-arrow-back-up', 'tone' => 'rose'],
        ['label' => 'Retour reçu', 'status' => 'Retour reçu', 'icon' => 'ti-package-export', 'tone' => 'teal'],
        ['label' => 'Inter-dépôt', 'status' => 'Inter-dépôt', 'icon' => 'ti-truck-loading', 'tone' => 'indigo'],
        ['label' => 'Inter-retour', 'status' => 'Inter-retour', 'icon' => 'ti-transfer', 'tone' => 'rose'],
        ['label' => 'Annulé', 'status' => 'Annulé', 'icon' => 'ti-circle-x', 'tone' => 'gray'],
    ];
@endphp

@section('page-title', $welcomeGreeting . ', ' . $currentUserName)
@section('page-subtitle', "Ravi de vous revoir ! Voici un aperçu raffiné de votre activité d'aujourd'hui.")

@section('content')

<style>
.izo-dashboard-capture{display:grid;gap:16px}
.quick-card,.panel-card{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 12px 32px rgba(15,23,42,.06)}
.quick-card{padding:18px 20px;display:flex;align-items:center;justify-content:space-between;gap:18px;width:100%}
.izo-dashboard-capture .quick-card h2{font-size:19px;font-weight:950;margin-bottom:10px;color:var(--ink)}
.quick-actions{display:flex;gap:10px;flex-wrap:wrap}
.izo-dashboard-capture .dash-btn{min-height:42px;padding:0 18px;border-radius:10px;text-decoration:none;font-size:14px;font-weight:900;display:inline-flex;align-items:center;gap:7px;transition:all .2s ease}
.dash-btn.primary{background:var(--p);color:#fff;box-shadow:0 8px 20px rgba(46,33,97,.25)}
.dash-btn.primary:hover{transform:translateY(-2px);box-shadow:0 12px 24px rgba(46,33,97,.35)}
.dash-btn.light{background:#fff;color:var(--ink);border:1px solid var(--line)}
.dash-btn.light:hover{border-color:var(--p);color:var(--p)}
.quick-logo img{width:135px;max-height:68px;object-fit:contain}

.dashboard-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:16px;align-items:start}
.left-zone,.right-zone{display:grid;gap:16px}

.status-overview{padding:2px 0 0}
.status-overview h2{margin:0 0 12px;color:#334155;font-size:15px;font-weight:900;letter-spacing:-.02em}
.status-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.status-card{min-width:0;min-height:66px;padding:11px 13px;display:flex;align-items:center;gap:11px;border:1px solid #edf2f7;border-radius:11px;background:linear-gradient(135deg,#fff 0%,#fbfcff 100%);box-shadow:0 4px 14px rgba(15,23,42,.035);color:#334155;text-decoration:none;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
.status-card:hover{transform:translateY(-1px);border-color:#dbe7f4;box-shadow:0 8px 18px rgba(15,23,42,.07)}
.status-card-icon{width:40px;height:40px;display:grid;place-items:center;border-radius:13px;flex:0 0 40px;font-size:20px}
.status-card-copy{min-width:0;display:grid;gap:2px}
.status-card-label{overflow:hidden;color:#64748b;font-size:11px;font-weight:850;line-height:1.15;text-overflow:ellipsis;white-space:nowrap}
.status-card-value{color:#233752;font-size:20px;font-weight:950;line-height:1}
.status-card-meta{color:#94a3b8;font-size:10px;font-weight:700;line-height:1.15}
.status-card--orange .status-card-icon{background:#fff4df;color:#f59e0b}.status-card--purple .status-card-icon{background:#f3edff;color:#8b5cf6}.status-card--yellow .status-card-icon{background:#fff6e4;color:#f59e0b}.status-card--blue .status-card-icon{background:#edf5ff;color:#3b82f6}.status-card--green .status-card-icon{background:#e8fbf1;color:#16a34a}.status-card--red .status-card-icon{background:#fff0f1;color:#fb7185}.status-card--rose .status-card-icon{background:#fff1f2;color:#f43f5e}.status-card--teal .status-card-icon{background:#e8fbf4;color:#10b981}.status-card--indigo .status-card-icon{background:#eef2ff;color:#6366f1}.status-card--gray .status-card-icon{background:#f1f5f9;color:#64748b}

.middle-grid{display:grid;grid-template-columns:1fr;gap:16px}
.panel-card{padding:18px}
.panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px}
.panel-head h3{margin:0;color:var(--ink);font-size:18px;font-weight:950}
.panel-head p{margin-top:4px;color:var(--muted);font-size:13px;font-weight:750}
.panel-chip{background:var(--o2);color:#9a3f00;border:1px solid #ffd7ba;border-radius:999px;padding:7px 12px;font-size:12px;font-weight:950;white-space:nowrap}
.chart-box{position:relative;height:248px}

.city-map-img{width:100%;height:160px;border-radius:14px;object-fit:cover;margin-bottom:12px;background:#eef6ff}
.city-table,.gov-table{width:100%;border-collapse:collapse}
.city-table th,.gov-table th{text-align:left;color:#475569;font-size:12px;font-weight:950;padding:10px 0;text-transform:uppercase}
.city-table th:last-child,.city-table td:last-child{text-align:right}
.city-table td{border-top:1px solid var(--line);padding:10px 0;color:var(--ink);font-size:14px;font-weight:850}
.gov-table-wrap{overflow:auto;border:1px solid var(--line);border-radius:14px}
.gov-table th{background:#f8fafc;padding:15px}
.gov-table td{border-top:1px solid var(--line);padding:15px;font-size:14px;font-weight:900;color:#111827}
.blue-value{color:#4f46e5!important}
.red-value{color:#ff3366!important}

.donut-box{width:180px;height:180px;margin:0 auto;position:relative}
.donut-legend{margin-top:12px;display:flex;flex-wrap:wrap;gap:8px 12px;justify-content:center}
.legend-item{display:flex;align-items:center;gap:6px;color:var(--ink);font-size:13px;font-weight:850}
.legend-dot{width:9px;height:9px;border-radius:999px;background:var(--legend)}

@media(max-width:1400px){
    .dashboard-layout{grid-template-columns:1fr}
}
@media(max-width:900px){
    .middle-grid{grid-template-columns:1fr}
    .quick-card{flex-direction:column;align-items:flex-start}
}
@media(max-width:760px){
    .status-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
    .status-card{min-height:64px;padding:10px}
    .status-card-label{font-size:10px}
}
.izo-network-banner{
    position:relative;
    overflow:hidden;
    padding:20px;
    border-radius:22px;
    background:
        linear-gradient(135deg,#2e2161 0%,#5b43b1 55%,#7c66db 100%);
    color:#fff;
    box-shadow:0 20px 45px rgba(46,33,97,.25);
    border:1px solid rgba(255,255,255,.08);
}

.izo-network-banner::after{
    content:"";
    position:absolute;
    right:-60px;
    top:-60px;
    width:180px;
    height:180px;
    border-radius:999px;
    background:rgba(255,255,255,.08);
}

.izo-network-top{
    position:relative;
    z-index:2;
    display:flex;
    gap:18px;
    align-items:flex-start;
}

.izo-network-logo{
    width:58px;
    height:58px;
    border-radius:18px;
    background:rgba(255,255,255,.12);
    display:grid;
    place-items:center;
    font-size:28px;
    flex-shrink:0;
}

.izo-network-content{
    flex:1;
}

.izo-network-badge{
    display:inline-flex;
    padding:7px 12px;
    border-radius:999px;
    background:rgba(255,255,255,.14);
    font-size:11px;
    font-weight:900;
    letter-spacing:.08em;
    margin-bottom:10px;
}

.izo-network-content h3{
    font-size:24px;
    font-weight:950;
    margin-bottom:8px;
    color:#fff;
}

.izo-network-content p{
    color:rgba(255,255,255,.88);
    line-height:1.7;
    font-size:14px;
    font-weight:600;
}

.izo-network-content small{
    display:block;
    margin-top:12px;
    color:rgba(255,255,255,.72);
    font-size:12px;
    font-weight:700;
}

</style>

<div class="izo-dashboard-capture">
    @if($announcement)

<article class="izo-network-banner">
    <div class="izo-network-top">
        <div class="izo-network-logo">
            <i class="ti ti-speakerphone"></i>
        </div>

        <div class="izo-network-content">
            <span class="izo-network-badge">
                WASSILI NETWORK
            </span>

            <h3>
                {{ $announcement->title }}
            </h3>

            <p>
                {{ $announcement->message }}
            </p>

            <small>
                Expire le :
                {{ $announcement->expires_at->format('d/m/Y H:i') }}
            </small>
        </div>
    </div>
</article>

@endif

    <div style="display: flex; justify-content: flex-end; gap: 12px; margin-bottom: 20px;">
        <a href="{{ $ordersUrl }}" class="dash-btn light">
            <i class="ti ti-list"></i> Voir tous mes pick up
        </a>
        <a href="{{ $createOrderUrl }}" class="dash-btn primary">
            <i class="ti ti-plus"></i> Creer un nouveau pick up
        </a>
    </div>

    <section class="status-overview" aria-labelledby="statusOverviewTitle">
        <h2 id="statusOverviewTitle">Vue d'ensemble</h2>
        <div class="status-grid">
            @foreach($statusOverviewCards as $card)
                <a href="{{ route('admin.orders.index', ['status' => $card['status']]) }}" class="status-card status-card--{{ $card['tone'] }}">
                    <span class="status-card-icon"><i class="ti {{ $card['icon'] }}"></i></span>
                    <span class="status-card-copy">
                        <span class="status-card-label">{{ $card['label'] }}</span>
                        <strong class="status-card-value">{{ $statuses[$card['status']] ?? 0 }}</strong>
                        <span class="status-card-meta">pick up</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="dashboard-layout">

        <div class="left-zone">

            <div class="middle-grid">
                <article class="panel-card">
                    <div class="panel-head">
                        <div>
                            <h3>Performance des 7 derniers jours</h3>
                            <p>Nombre créé et nombre livré</p>
                        </div>
                        <span class="panel-chip">Vue hebdo</span>
                    </div>
                    <div class="chart-box">
                        <canvas id="deliveryChart"></canvas>
                    </div>
                </article>

            </div>

            <article class="panel-card">
                <div class="panel-head">
                    <div>
                        <h3>Tableau par gouvernorat</h3>
                        <p>Colis créés, livrés, retours et taux retour</p>
                    </div>
                </div>

                <div class="gov-table-wrap">
                    <table class="gov-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Colis créé</th>
                                <th>Colis livré</th>
                                <th>Nombre retour</th>
                                <th>Taux retour</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($governorateStats as $row)
                                <tr>
                                    <td>{{ $row->governorate }}</td>
                                    <td class="blue-value">{{ $row->created_total }}</td>
                                    <td class="blue-value">{{ $row->delivered_total }}</td>
                                    <td class="blue-value">{{ $row->return_total }}</td>
                                    <td class="red-value">{{ $row->return_rate }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>

        </div>

        <aside class="right-zone">

            <article class="panel-card">
                <div class="panel-head">
                    <div>
                        <h3>Top villes</h3>
                        <p>Villes les plus actives</p>
                    </div>
                </div>

                <img class="city-map-img" src="{{ asset('images/maps.png') }}" alt="Carte Top villes">

                <table class="city-table">
                    <thead>
                        <tr>
                            <th>Ville</th>
                            <th>Créées</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cityStats as $city => $count)
                            <tr>
                                <td>{{ $city }}</td>
                                <td>{{ number_format($count, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2">Aucune donnée</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </article>

            <article class="panel-card">
                <div class="panel-head">
                    <div>
                        <h3>Livraisons &amp; retours</h3>
                        <p>Vue globale</p>
                    </div>
                </div>

                <div class="donut-box">
                    <canvas id="returnChart"></canvas>
                </div>

                <div class="donut-legend">
                    @php
                        $returnColors = ['#16a34a', '#22c55e', '#f47321', '#ef4444', '#2e2161'];
                    @endphp

                    @foreach(array_keys($returnStats ?? []) as $index => $label)
                        <div class="legend-item">
                            <span class="legend-dot" style="--legend: {{ $returnColors[$index] ?? '#94a3b8' }}"></span>
                            {{ $label }}
                        </div>
                    @endforeach
                </div>
            </article>

        </aside>

    </section>

</div>

<script>
const izoColors = {
    purple: '#2e2161', // Wassili Deep Purple
    orange: '#f47321', // Wassili Orange
    green: '#10b981',  // Emerald
    red: '#ef4444',    // Rose
    blue: '#3b82f6'    // Blue
};

const baseChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: { duration: 900, easing: 'easeOutQuart' },
    plugins: {
        tooltip: {
            backgroundColor: '#0f172a',
            padding: 12,
            cornerRadius: 12,
            titleFont: { weight: '900' },
            bodyFont: { weight: '800' }
        },
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                boxWidth: 8,
                boxHeight: 8,
                color: '#64748b',
                font: { weight: '800', size: 12 },
                padding: 16
            }
        }
    }
};

new Chart(document.getElementById('deliveryChart'), {
    type: 'bar',
    data: {
        labels: @json($deliveryChart['labels'] ?? []),
        datasets: [
            {
                label: 'Nbre créé',
                data: @json($deliveryChart['created'] ?? []),
                backgroundColor: izoColors.purple,
                borderRadius: 9,
                borderSkipped: false,
                barThickness: 22
            },
            {
                label: 'Nbre livré',
                data: @json($deliveryChart['delivered'] ?? []),
                backgroundColor: 'rgba(46, 33, 97, 0.25)',
                borderRadius: 9,
                borderSkipped: false,
                barThickness: 22
            },
            {
                label: 'Courbe livré',
                type: 'line',
                data: @json($deliveryChart['delivered'] ?? []),
                borderColor: izoColors.orange,
                backgroundColor: 'rgba(244, 115, 33, 0.12)',
                borderWidth: 3,
                pointBackgroundColor: izoColors.orange,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                tension: .42,
                fill: false
            }
        ]
    },
    options: {
        ...baseChartOptions,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0,
                    color: '#667085',
                    font: { weight: '800' }
                },
                grid: { color: '#edf2f7' },
                border: { display: false }
            },
            x: {
                ticks: {
                    color: '#475467',
                    font: { weight: '900' }
                },
                grid: { display: false },
                border: { display: false }
            }
        }
    }
});

new Chart(document.getElementById('returnChart'), {
    type: 'doughnut',
    data: {
        labels: @json(array_keys($returnStats ?? [])),
        datasets: [{
            data: @json(array_values($returnStats ?? [])),
            backgroundColor: [
                izoColors.green,
                '#22c55e',
                izoColors.orange,
                izoColors.red,
                izoColors.purple
            ],
            borderColor: '#ffffff',
            borderWidth: 5,
            hoverOffset: 8
        }]
    },
    options: {
        ...baseChartOptions,
        cutout: '68%'
    }
});
</script>

@endsection
