@extends($layoutName ?? 'layouts.admin')

@section('title', $shipper->name . ' — Dashboard expéditeur')
@section('page-title', $shipper->name)
@section('page-subtitle', 'Dashboard expéditeur — pick-up, paiements, villes et intégrations')

@php
    $fmtInt   = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $fmtMoney = fn ($v) => number_format((float) $v, 2, '.', ' ');
    $fmtRate  = fn ($v) => number_format((float) $v, 1, ',', ' ');

    $paidLots  = (int) ($paymentSummary['closed_operations'] ?? 0);
    $totalLots = max(1, (int) ($paymentSummary['total_operations'] ?? 0));
    $paidLotsRate = round(($paidLots / $totalLots) * 100);

    $kpis = [
        ['label' => 'Total pick-up',    'value' => $summary['total_orders'] ?? 0,
         'sub'   => $fmtMoney($summary['total_amount'] ?? 0).' DT volume cumulé',
         'icon'  => 'ti-package','color' => '#6366f1','soft' => '#eef2ff'],
        ['label' => 'Livrés',           'value' => $summary['delivered_orders'] ?? 0,
         'sub'   => $fmtMoney($summary['delivered_amount'] ?? 0).' DT livrés',
         'icon'  => 'ti-circle-check','color' => '#16a34a','soft' => '#f0fdf4'],
        ['label' => 'À vérifier',       'value' => $summary['to_verify_orders'] ?? 0,
         'sub'   => 'En litige ou vérification',
         'icon'  => 'ti-shield-check','color' => '#ea580c','soft' => '#fff7ed'],
        ['label' => 'Retours',          'value' => $summary['return_orders'] ?? 0,
         'sub'   => $fmtMoney($summary['return_amount'] ?? 0).' DT retour',
         'icon'  => 'ti-refresh','color' => '#2563eb','soft' => '#dbeafe'],
        ['label' => 'Cash collecté',    'value' => $fmtMoney($summary['paid_amount'] ?? 0).' DT',
         'sub'   => $fmtInt($summary['paid_orders'] ?? 0).' colis déjà payés',
         'icon'  => 'ti-coins','color' => '#7c3aed','soft' => '#ede9fe'],
        ['label' => 'Net expéditeur',   'value' => $fmtMoney($paymentSummary['shipper_payment_total'] ?? 0).' DT',
         'sub'   => 'Projection cumulée des lots',
         'icon'  => 'ti-trending-up','color' => '#0d9488','soft' => '#ccfbf1'],
    ];

    $paymentRows = collect($paymentStages)->map(function ($stage) use ($summary) {
        $total = max(1, (int) ($summary['total_orders'] ?? 0));
        return [
            'label'   => $stage['label'],
            'count'   => (int) ($stage['count'] ?? 0),
            'percent' => round(((int)($stage['count'] ?? 0) / $total) * 100),
            'tone'    => $stage['tone'] ?? 'gray',
            'url'     => $stage['url'] ?? '#',
        ];
    })->values();

    $integrationTotal = max(1, (int) collect($integrationBreakdown)->sum('orders_count'));

    $statusLabel = match($shipper->status) {
        'active'    => 'Actif',
        'suspended' => 'Suspendu',
        'inactive'  => 'Inactif',
        'pending'   => 'En attente',
        default     => ucfirst($shipper->status),
    };
    $statusClass = match($shipper->status) {
        'active'    => 'ok',
        'suspended' => 'err',
        default     => 'warn',
    };

    $totalCreated  = collect($pickupCityStats)->sum('created_orders');
    $totalPicked   = collect($pickupCityStats)->sum('picked_up_orders');
    $totalCancelled= collect($pickupCityStats)->sum('cancelled_orders');
    $totalDelivRate= $totalCreated > 0
        ? round(collect($pickupCityStats)->sum(fn($r) => $r['created_orders'] * $r['delivered_rate']) / $totalCreated, 1)
        : 0;
    $totalRetRate  = $totalCreated > 0
        ? round(collect($pickupCityStats)->sum(fn($r) => $r['created_orders'] * $r['return_rate']) / $totalCreated, 1)
        : 0;
@endphp

@section('content')
<style>
:root{--sdp:#2e2161;--sdp2:#4f46e5;--sdborder:#e2e8f0}
.sd-page{display:grid;gap:16px}
.sd-card{background:#fff;border:1px solid var(--sdborder);border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05);overflow:hidden}

/* ── Header expéditeur ──────────────────────────────────────── */
.sd-header{
    background:linear-gradient(135deg,#2e2161,#4f46e5);
    border-radius:16px;padding:22px 24px;
    display:flex;align-items:center;justify-content:space-between;
    gap:14px;flex-wrap:wrap;
    position:relative;overflow:hidden;
    box-shadow:0 8px 24px rgba(46,33,97,.3)
}
.sd-header::before{content:'';position:absolute;top:-50px;right:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06);pointer-events:none}
.sd-profile{display:flex;align-items:center;gap:14px;min-width:0;position:relative;z-index:1}
.sd-av{
    width:56px;height:56px;border-radius:16px;
    background:rgba(255,255,255,.2);border:2px solid rgba(255,255,255,.25);
    color:#fff;font-size:22px;font-weight:900;
    display:grid;place-items:center;flex-shrink:0
}
.sd-name{font-size:18px;font-weight:900;color:#fff;margin:0 0 3px}
.sd-meta{font-size:12px;color:rgba(255,255,255,.8);font-weight:600;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.sd-chips{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.sd-chip{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:7px;font-size:11px;font-weight:800}
.sd-chip.ok{background:rgba(240,253,244,.92);color:#16a34a;border:1px solid rgba(187,247,208,.7)}
.sd-chip.warn{background:rgba(255,251,235,.92);color:#d97706;border:1px solid rgba(253,230,138,.7)}
.sd-chip.err{background:rgba(254,242,242,.92);color:#dc2626;border:1px solid rgba(254,202,202,.7)}
.sd-chip.blue{background:rgba(219,234,254,.92);color:#1e40af;border:1px solid rgba(147,197,253,.7)}
.sd-chip.gray{background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3)}
.sd-actions{display:flex;gap:8px;flex-wrap:wrap;position:relative;z-index:1}
.sd-btn{
    min-height:40px;padding:0 16px;border-radius:10px;
    background:rgba(255,255,255,.15);border:1.5px solid rgba(255,255,255,.3);
    color:#fff;font-size:12px;font-weight:800;
    display:inline-flex;align-items:center;gap:7px;text-decoration:none;
    cursor:pointer;transition:all .15s
}
.sd-btn:hover{background:rgba(255,255,255,.25);border-color:rgba(255,255,255,.5)}
.sd-btn.primary{background:#fff;border:none;color:#4f46e5;box-shadow:0 4px 14px rgba(0,0,0,.18)}
.sd-btn.primary:hover{background:#f5f3ff;box-shadow:0 6px 20px rgba(0,0,0,.22);transform:translateY(-1px)}

/* ── KPIs ────────────────────────────────────────────────────── */
.sd-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}
.sd-kpi{
    background:#fff;border:1px solid var(--sdborder);border-radius:14px;
    padding:16px;box-shadow:0 2px 10px rgba(15,23,42,.04);
    position:relative;overflow:hidden
}
.sd-kpi::after{
    content:'';position:absolute;right:-14px;bottom:-14px;
    width:60px;height:60px;border-radius:50%;
    background:var(--kc-soft);opacity:.7
}
.sd-kpi-icon{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;font-size:18px;background:var(--kc-soft);color:var(--kc);position:relative;z-index:1}
.sd-kpi-val{font-size:20px;font-weight:900;color:var(--kc);line-height:1.1;margin-top:10px;position:relative;z-index:1;word-break:break-word}
.sd-kpi-label{font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:3px;position:relative;z-index:1}
.sd-kpi-sub{font-size:10px;font-weight:600;color:#64748b;margin-top:3px;position:relative;z-index:1}

/* ── Panels ──────────────────────────────────────────────────── */
.sd-main{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:14px}
.sd-panel-head{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#fafbff}
.sd-panel-head h3{margin:0;font-size:14px;font-weight:800;color:#1e293b}
.sd-panel-head p{margin:2px 0 0;font-size:11px;color:#64748b;font-weight:500}
.sd-panel-body{padding:20px}

/* ── Chart paiements ─────────────────────────────────────────── */
.sd-pay-grid{display:grid;grid-template-columns:160px 1fr;gap:16px;align-items:center}
.sd-donut-wrap{position:relative;width:160px;height:160px}
.sd-donut-wrap canvas{width:160px!important;height:160px!important}
.sd-donut-center{position:absolute;inset:0;display:grid;place-items:center;text-align:center}
.sd-donut-center strong{font-size:22px;font-weight:900;color:#1e293b;display:block}
.sd-donut-center span{font-size:10px;color:#64748b;font-weight:700;display:block}
.sd-pay-legend{display:grid;gap:8px}
.sd-pay-row{display:grid;grid-template-columns:1fr auto;gap:8px;align-items:center;text-decoration:none;color:inherit;padding:8px 10px;border-radius:10px;transition:background .12s}
.sd-pay-row:hover{background:#f8fafc}
.sd-pay-name{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:800;color:#334155}
.sd-pay-dot{width:8px;height:8px;border-radius:50%;background:var(--dot);flex-shrink:0}
.sd-pay-count{font-size:12px;font-weight:900;color:#1e293b}
.sd-pay-bar{grid-column:1/-1;height:4px;background:#f1f5f9;border-radius:999px;overflow:hidden;margin-top:-2px}
.sd-pay-bar-fill{height:100%;background:var(--dot);width:var(--w);border-radius:999px}

/* ── Table villes ────────────────────────────────────────────── */
.sd-city-wrap{overflow-x:auto}
.sd-city-table{width:100%;border-collapse:collapse;min-width:560px}
.sd-city-table th{padding:10px 14px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.sd-city-table td{padding:11px 14px;border-bottom:1px solid #f8fafc;font-size:12px;color:#334155}
.sd-city-table tr:hover td{background:#faf8ff}
.sd-city-table tr.sd-total td{background:#f8fafc;font-weight:900;border-top:2px solid #dbeafe}
.sd-rate-bar{height:5px;background:#f1f5f9;border-radius:999px;overflow:hidden;margin-top:4px}
.sd-rate-fill{height:100%;border-radius:999px}
.sd-rate-fill.green{background:#16a34a}
.sd-rate-fill.orange{background:#ea580c}

/* ── Intégrations ────────────────────────────────────────────── */
.sd-integrations{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;padding:16px 20px}
.sd-int-card{background:#f8fafc;border:1px solid #e2e8f0;border-radius:13px;padding:14px;min-width:0}
.sd-int-badge{width:36px;height:36px;border-radius:10px;background:var(--ic);color:#fff;display:grid;place-items:center;font-size:14px;font-weight:900;margin-bottom:10px}
.sd-int-name{font-size:12px;font-weight:800;color:#1e293b;margin-bottom:4px}
.sd-int-count{font-size:22px;font-weight:900;color:var(--ic)}
.sd-int-label{font-size:10px;font-weight:700;color:#94a3b8;margin-top:2px}

/* ── Statut chips dans le header ────────────────────────────── */
.sd-status-badges{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}

/* ── Responsive ─────────────────────────────────────────────── */
@media(max-width:1200px){.sd-kpis{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){.sd-main{grid-template-columns:1fr}.sd-kpis{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px){.sd-kpis{grid-template-columns:1fr 1fr}.sd-header{flex-direction:column;align-items:flex-start}.sd-pay-grid{grid-template-columns:1fr}}
</style>

<div class="sd-page">

    {{-- HEADER ──────────────────────────────────────────────────────────── --}}
    <div class="sd-header">
        <div class="sd-profile">
            <div class="sd-av">{{ strtoupper(mb_substr($shipper->name ?? 'E', 0, 1)) }}</div>
            <div>
                <h2 class="sd-name">{{ $shipper->name }}</h2>
                <div class="sd-meta">
                    <span><i class="ti ti-mail" style="font-size:12px"></i> {{ $shipper->email }}</span>
                    @if($shipper->phone)
                        <span><i class="ti ti-phone" style="font-size:12px"></i> {{ $shipper->phone }}</span>
                    @endif
                    @if($shipper->city)
                        <span><i class="ti ti-map-pin" style="font-size:12px"></i> {{ $shipper->city }}</span>
                    @endif
                </div>
                <div class="sd-status-badges">
                    <span class="sd-chip {{ $statusClass }}">
                        <i class="ti {{ $shipper->status === 'active' ? 'ti-circle-check' : 'ti-circle-x' }}"></i>
                        {{ $statusLabel }}
                    </span>
                    <span class="sd-chip blue">
                        <i class="ti ti-truck"></i> Livré {{ $fmtMoney($shipper->delivered_rate) }} DT
                    </span>
                    <span class="sd-chip gray">
                        <i class="ti ti-refresh"></i> Retour {{ $fmtMoney($shipper->returned_rate) }} DT
                    </span>
                    @if($shipper->tax_rate > 0)
                        <span class="sd-chip gray">TVA {{ $fmtMoney($shipper->tax_rate) }}%</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="sd-actions">
            @unless($isSelfPortal ?? false)
                <a class="sd-btn" href="{{ $links['back'] }}"><i class="ti ti-arrow-left"></i> Retour</a>
            @endunless
            <a class="sd-btn" href="{{ $links['payments'] }}"><i class="ti ti-cash-banknote"></i> Paiements</a>
            <a class="sd-btn" href="{{ $links['returns'] }}"><i class="ti ti-arrow-back-up"></i> Retours</a>
            <a class="sd-btn primary" href="{{ $links['orders'] }}"><i class="ti ti-package"></i> Pick-up</a>
            <a class="sd-btn primary" href="{{ route('admin.shippers.edit', $shipper) }}">
                <i class="ti ti-edit"></i> Modifier
            </a>
        </div>
    </div>

    {{-- KPIs ─────────────────────────────────────────────────────────────── --}}
    <div class="sd-kpis">
        @foreach($kpis as $kpi)
            <div class="sd-kpi" style="--kc:{{ $kpi['color'] }};--kc-soft:{{ $kpi['soft'] }}">
                <div class="sd-kpi-icon"><i class="ti {{ $kpi['icon'] }}"></i></div>
                <div class="sd-kpi-val">
                    {{ is_numeric($kpi['value']) ? $fmtInt($kpi['value']) : $kpi['value'] }}
                </div>
                <div class="sd-kpi-label">{{ $kpi['label'] }}</div>
                <div class="sd-kpi-sub">{{ $kpi['sub'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- PANELS ─────────────────────────────────────────────────────────── --}}
    <div class="sd-main">

        {{-- Paiements --}}
        <div class="sd-card">
            <div class="sd-panel-head">
                <div>
                    <h3><i class="ti ti-cash-banknote" style="color:#4f46e5;margin-right:6px"></i>Paiements expéditeur</h3>
                    <p>Encaissements et lots de paiement</p>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <span style="font-size:11px;font-weight:800;background:#f0fdf4;color:#16a34a;padding:2px 8px;border-radius:7px">
                        {{ $fmtInt($paymentSummary['closed_operations'] ?? 0) }} lots clôturés
                    </span>
                    <span style="font-size:11px;font-weight:800;background:#fffbeb;color:#d97706;padding:2px 8px;border-radius:7px">
                        {{ $fmtInt($paymentSummary['open_operations'] ?? 0) }} ouverts
                    </span>
                </div>
            </div>
            <div class="sd-panel-body">
                <div class="sd-pay-grid">
                    <div class="sd-donut-wrap">
                        <canvas id="paymentMixChart"></canvas>
                        <div class="sd-donut-center">
                            <strong>{{ $fmtInt($summary['total_orders'] ?? 0) }}</strong>
                            <span>colis</span>
                        </div>
                    </div>
                    <div class="sd-pay-legend">
                        @foreach($paymentRows as $row)
                            @php
                                $dot = str_contains($row['tone'], 'paid') ? '#16a34a'
                                     : (str_contains($row['tone'], 'unpaid') ? '#dc2626' : '#ea580c');
                            @endphp
                            <a class="sd-pay-row" href="{{ $row['url'] }}" style="--dot:{{ $dot }};--w:{{ min(100,$row['percent']) }}%">
                                <span class="sd-pay-name"><i class="sd-pay-dot"></i>{{ $row['label'] }}</span>
                                <strong class="sd-pay-count">{{ $fmtInt($row['count']) }} ({{ $row['percent'] }}%)</strong>
                                <div class="sd-pay-bar"><div class="sd-pay-bar-fill"></div></div>
                            </a>
                        @endforeach
                    </div>
                </div>
                <div style="margin-top:14px;padding-top:14px;border-top:1px solid #f1f5f9;display:flex;gap:8px;flex-wrap:wrap">
                    <span class="sd-chip gray">
                        <i class="ti ti-cash"></i>
                        {{ $fmtMoney($paymentSummary['shipper_payment_pending'] ?? 0) }} DT en attente
                    </span>
                    <span class="sd-chip blue">
                        <i class="ti ti-trending-up"></i>
                        {{ $fmtMoney($paymentSummary['shipper_payment_total'] ?? 0) }} DT cumulé
                    </span>
                </div>
            </div>
        </div>

        {{-- Stats villes --}}
        <div class="sd-card">
            <div class="sd-panel-head">
                <div>
                    <h3><i class="ti ti-map-pin" style="color:#4f46e5;margin-right:6px"></i>Statistiques pick-up par ville</h3>
                    <p>Création, ramassage, annulation, taux livraison et retour</p>
                </div>
                <span style="font-size:11px;font-weight:800;background:var(--sp3,#ede9fe);color:#4f46e5;padding:2px 8px;border-radius:7px">
                    {{ collect($pickupCityStats)->count() }} ville(s)
                </span>
            </div>
            @if(collect($pickupCityStats)->isEmpty())
                <div style="padding:36px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700">
                    <i class="ti ti-map-off" style="font-size:30px;display:block;margin-bottom:8px;opacity:.3"></i>
                    Aucune statistique disponible
                </div>
            @else
                <div class="sd-city-wrap">
                    <table class="sd-city-table">
                        <thead>
                            <tr>
                                <th>Ville</th>
                                <th>Créés</th>
                                <th>Ramassés</th>
                                <th>Annulés</th>
                                <th>Livraison</th>
                                <th>Retour</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pickupCityStats as $cs)
                                <tr>
                                    <td><a href="{{ $cs['detail_url'] }}" style="color:#4f46e5;font-weight:800;text-decoration:none">{{ $cs['city_name'] }}</a></td>
                                    <td><strong>{{ $fmtInt($cs['created_orders']) }}</strong></td>
                                    <td>{{ $fmtInt($cs['picked_up_orders']) }}</td>
                                    <td style="color:#dc2626">{{ $fmtInt($cs['cancelled_orders']) }}</td>
                                    <td>
                                        <div style="font-size:11px;font-weight:800;color:#16a34a">{{ $fmtRate($cs['delivered_rate']) }}%</div>
                                        <div class="sd-rate-bar"><div class="sd-rate-fill green" style="width:{{ min(100,$cs['delivered_rate']) }}%"></div></div>
                                    </td>
                                    <td>
                                        <div style="font-size:11px;font-weight:800;color:#ea580c">{{ $fmtRate($cs['return_rate']) }}%</div>
                                        <div class="sd-rate-bar"><div class="sd-rate-fill orange" style="width:{{ min(100,$cs['return_rate']) }}%"></div></div>
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="sd-total">
                                <td>TOTAL</td>
                                <td>{{ $fmtInt($totalCreated) }}</td>
                                <td>{{ $fmtInt($totalPicked) }}</td>
                                <td style="color:#dc2626">{{ $fmtInt($totalCancelled) }}</td>
                                <td>
                                    <div style="font-size:11px;font-weight:900;color:#16a34a">{{ $fmtRate($totalDelivRate) }}%</div>
                                    <div class="sd-rate-bar"><div class="sd-rate-fill green" style="width:{{ min(100,$totalDelivRate) }}%"></div></div>
                                </td>
                                <td>
                                    <div style="font-size:11px;font-weight:900;color:#ea580c">{{ $fmtRate($totalRetRate) }}%</div>
                                    <div class="sd-rate-bar"><div class="sd-rate-fill orange" style="width:{{ min(100,$totalRetRate) }}%"></div></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- INTÉGRATIONS ──────────────────────────────────────────────────── --}}
    @if($integrationBreakdown->isNotEmpty())
    <div class="sd-card">
        <div class="sd-panel-head">
            <h3><i class="ti ti-plug" style="color:#4f46e5;margin-right:6px"></i>Intégrations partenaires</h3>
            <span style="font-size:11px;font-weight:800;background:#ede9fe;color:#4f46e5;padding:2px 8px;border-radius:7px">
                {{ $fmtInt(collect($integrationBreakdown)->sum('orders_count')) }} commandes intégrées
            </span>
        </div>
        <div class="sd-integrations">
            @php $intColors = ['#6366f1','#ea580c','#2563eb','#7c3aed','#16a34a','#d97706']; @endphp
            @foreach($integrationBreakdown->take(6) as $idx => $int)
                @php
                    $ic = $intColors[$idx % count($intColors)];
                    $cnt = (int)($int->orders_count ?? 0);
                    $pct = round(($cnt / $integrationTotal) * 100, 1);
                @endphp
                <div class="sd-int-card" style="--ic:{{ $ic }}">
                    <div class="sd-int-badge">{{ strtoupper(mb_substr($int->integration_label, 0, 2)) }}</div>
                    <div class="sd-int-name">{{ $int->integration_label }}</div>
                    <div class="sd-int-count">{{ $fmtInt($cnt) }}</div>
                    <div class="sd-int-label">{{ $pct }}% du volume</div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

</div>

<script>
(() => {
    if (typeof Chart === 'undefined') return;
    const canvas = document.getElementById('paymentMixChart');
    if (!canvas) return;
    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: @json($paymentRows->pluck('label')->values()),
            datasets: [{
                data: @json($paymentRows->pluck('count')->values()),
                backgroundColor: ['#16a34a','#dc2626','#ea580c'],
                borderColor: '#ffffff',
                borderWidth: 5,
                hoverOffset: 5,
            }],
        },
        options: {
            responsive: false,
            cutout: '72%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e1545',
                    padding: 10,
                    callbacks: { label: ctx => ' ' + ctx.parsed + ' colis' }
                },
            },
        },
    });
})();
</script>
@endsection
