@extends('layouts.commercial')
@section('title', 'Profil — '.$shipper->name)
@section('page-title', $shipper->name)
@section('page-subtitle', 'Tableau de bord expéditeur · Vue commerciale')

@push('styles')
<style>
:root{--cm:#6366f1}
.sd-topbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:4px}
.sd-btn{min-height:36px;padding:0 14px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:7px;text-decoration:none;font-family:inherit;transition:.15s}
.sd-btn:hover{background:#f0eeff;color:var(--cm);border-color:#c4b5fd}
.sd-kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.sd-kpi{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:16px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.sd-kpi-label{font-size:10px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em}
.sd-kpi-val{font-size:26px;font-weight:900;color:var(--kv,#1e293b);margin-top:8px;line-height:1}
.sd-kpi-meta{font-size:11px;font-weight:700;color:#64748b;margin-top:5px}
.kv-i{--kv:#6366f1} .kv-g{--kv:#16a34a} .kv-o{--kv:#ea580c} .kv-r{--kv:#dc2626} .kv-b{--kv:#2563eb} .kv-t{--kv:#0d9488}
.sd-grid{display:grid;grid-template-columns:2fr 1fr;gap:14px}
.sd-card{background:#fff;border:1px solid #e8edf5;border-radius:16px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.sd-card-head{padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between}
.sd-card-head h3{font-size:14px;font-weight:800;color:#1e293b;margin:0}
.sd-table{width:100%;border-collapse:collapse;font-size:12px}
.sd-table th{padding:9px 14px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.sd-table td{padding:11px 14px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.sd-table tr:last-child td{border-bottom:none}
.sd-table tr:hover td{background:#fafafe}
.sd-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:800}
.sd-badge:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.b-ok{background:#f0fdf4;color:#16a34a} .b-att{background:#fffbeb;color:#d97706}
.b-ret{background:#fef2f2;color:#dc2626} .b-dep{background:#eef2ff;color:#4f46e5}
.sd-info-row{display:flex;justify-content:space-between;padding:10px 18px;border-bottom:1px solid #f8fafc;font-size:12px}
.sd-info-row:last-child{border-bottom:none}
.sd-info-key{font-weight:800;color:#64748b}
.sd-info-val{font-weight:800;color:#1e293b;text-align:right}
.sd-taux-bar{height:6px;border-radius:3px;background:#f1f5f9;margin-top:4px;overflow:hidden}
.sd-taux-fill{height:100%;border-radius:3px}
@media(max-width:800px){.sd-kpi-row{grid-template-columns:repeat(2,1fr)}.sd-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    $s       = $summary ?? null;
    $payS    = $paymentSummary ?? null;
    $retS    = $returnSummary ?? null;
    $cities  = $cityBreakdown ?? collect();
    $recent  = $recentOrders ?? collect();

    $fmt  = fn($v) => number_format((float)$v, 3, ',', ' ');
    $fmtN = fn($v) => number_format((int)$v, 0, ',', ' ');

    $total     = (int) ($s?->total_orders ?? 0);
    $delivered = (int) ($s?->delivered_orders ?? 0);
    $returns   = (int) ($s?->return_orders ?? 0);
    $toVerify  = (int) ($s?->to_verify_orders ?? 0);
    $tauxLivr  = $total > 0 ? round(($delivered / $total) * 100, 1) : 0;
    $tauxRet   = $total > 0 ? round(($returns / $total) * 100, 1) : 0;

    $statusCls = fn($st) => match($st) {
        'Livré' => 'b-ok', 'En attente' => 'b-att',
        'Au dépôt','En livraison' => 'b-dep',
        'Retour','Retour dépôt','Retour final','Retour reçu' => 'b-ret',
        default => 'b-att',
    };
@endphp

{{-- Navigation --}}
<div class="sd-topbar">
    <div style="display:flex;align-items:center;gap:10px">
        <a href="{{ route('commercial.shippers') }}" class="sd-btn"><i class="ti ti-arrow-left"></i> Retour</a>
        <span style="font-size:13px;font-weight:800;color:#94a3b8">
            {{ $shipper->city ? '📍 '.$shipper->city : '' }}
            · {{ $shipper->email }}
        </span>
    </div>
    <div style="display:flex;gap:8px">
        <a href="{{ route('commercial.shippers.edit', $shipper) }}" class="sd-btn" style="background:#4f46e5;color:#fff;border-color:#4f46e5">
            <i class="ti ti-edit"></i> Modifier
        </a>
        <a href="{{ route('admin.shippers.show', $shipper) }}" class="sd-btn" target="_blank">
            <i class="ti ti-external-link"></i> Vue admin
        </a>
    </div>
</div>

{{-- Profile header --}}
<div style="background:linear-gradient(135deg,#6366f1,#4f46e5);border-radius:18px;padding:22px;color:#fff;display:flex;align-items:center;gap:18px">
    <div style="width:64px;height:64px;border-radius:18px;background:rgba(255,255,255,.2);display:grid;place-items:center;font-size:26px;font-weight:900;flex-shrink:0">
        {{ strtoupper(mb_substr($shipper->name, 0, 1)) }}
    </div>
    <div style="flex:1">
        <div style="font-size:22px;font-weight:900;line-height:1">{{ $shipper->name }}</div>
        <div style="font-size:12px;opacity:.8;margin-top:4px">{{ $shipper->email }} · {{ $shipper->phone }}</div>
        <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap">
            @php
                $stLbl = match($shipper->status) { 'active' => 'Actif', 'pending' => 'En attente', 'inactive' => 'Inactif', 'suspended' => 'Suspendu', default => $shipper->status };
                $stBg  = match($shipper->status) { 'active' => 'rgba(22,163,74,.2)', 'pending' => 'rgba(217,119,6,.2)', default => 'rgba(220,38,38,.2)' };
            @endphp
            <span style="padding:3px 10px;border-radius:8px;background:{{ $stBg }};font-size:11px;font-weight:800">{{ $stLbl }}</span>
            @if($shipper->vat_number)
                <span style="padding:3px 10px;border-radius:8px;background:rgba(255,255,255,.15);font-size:11px;font-weight:800">MF {{ $shipper->vat_number }}</span>
            @endif
            <span style="padding:3px 10px;border-radius:8px;background:rgba(255,255,255,.15);font-size:11px;font-weight:800">
                Livr. {{ $fmt($shipper->delivered_rate) }} DT · Retour {{ $fmt($shipper->returned_rate) }} DT
            </span>
        </div>
    </div>
    <div style="text-align:right">
        <div style="font-size:11px;opacity:.7;font-weight:800">Dernière activité</div>
        <div style="font-size:14px;font-weight:900;margin-top:4px">
            {{ $shipper->last_shipper_activity_at?->diffForHumans() ?? 'Jamais' }}
        </div>
        <div style="font-size:10px;opacity:.6;margin-top:2px">
            {{ $shipper->last_shipper_activity_at?->format('d/m/Y H:i') ?? '' }}
        </div>
    </div>
</div>

{{-- KPIs --}}
<div class="sd-kpi-row">
    <div class="sd-kpi kv-i">
        <div class="sd-kpi-label">Total pick up</div>
        <div class="sd-kpi-val">{{ $fmtN($total) }}</div>
        <div class="sd-kpi-meta">{{ $fmt($s?->total_amount ?? 0) }} DT</div>
    </div>
    <div class="sd-kpi kv-g">
        <div class="sd-kpi-label">Livrés</div>
        <div class="sd-kpi-val">{{ $fmtN($delivered) }}</div>
        <div class="sd-kpi-meta">Taux : {{ $tauxLivr }}%</div>
    </div>
    <div class="sd-kpi kv-r">
        <div class="sd-kpi-label">Retours</div>
        <div class="sd-kpi-val">{{ $fmtN($returns) }}</div>
        <div class="sd-kpi-meta">Taux : {{ $tauxRet }}%</div>
    </div>
    <div class="sd-kpi kv-t">
        <div class="sd-kpi-label">Net expéditeur</div>
        <div class="sd-kpi-val" style="font-size:18px">{{ $fmt($payS?->shipper_payment_total ?? 0) }} <span style="font-size:13px">DT</span></div>
        <div class="sd-kpi-meta">{{ $payS?->closed_operations ?? 0 }} lot(s) fermés</div>
    </div>
</div>

{{-- Grille principale --}}
<div class="sd-grid">

    {{-- Commandes récentes --}}
    <div class="sd-card">
        <div class="sd-card-head">
            <h3><i class="ti ti-packages" style="color:var(--cm)"></i> Commandes récentes</h3>
            <a href="{{ route('admin.orders.index', ['shipper_id' => $shipper->id]) }}" style="font-size:12px;font-weight:800;color:var(--cm);text-decoration:none" target="_blank">Tout voir →</a>
        </div>
        @if($recent->isNotEmpty())
            <table class="sd-table">
                <thead>
                    <tr><th>Réf.</th><th>Client</th><th>Ville</th><th>Statut</th><th>Montant</th><th>Date</th></tr>
                </thead>
                <tbody>
                    @foreach($recent->take(10) as $order)
                        <tr>
                            <td style="font-weight:900;color:var(--cm)">#{{ str_pad($order->id,5,'0',STR_PAD_LEFT) }}</td>
                            <td>
                                <span style="font-weight:800">{{ $order->client_name }}</span>
                                <div style="font-size:10px;color:#94a3b8">{{ $order->phone }}</div>
                            </td>
                            <td style="color:#64748b">{{ $order->city }}</td>
                            <td><span class="sd-badge {{ $statusCls($order->order_status) }}">{{ $order->order_status }}</span></td>
                            <td style="font-weight:800">{{ $fmt($order->total) }} DT</td>
                            <td style="font-size:11px;color:#94a3b8;white-space:nowrap">{{ optional($order->created_at)->format('d/m/Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div style="padding:32px;text-align:center;color:#94a3b8;font-size:12px;font-weight:700">Aucune commande</div>
        @endif
    </div>

    {{-- Infos + Taux par ville --}}
    <div style="display:grid;gap:14px">
        {{-- Infos compte --}}
        <div class="sd-card">
            <div class="sd-card-head"><h3>Informations compte</h3></div>
            <div class="sd-info-row"><span class="sd-info-key">Inscription</span><span class="sd-info-val">{{ optional($shipper->created_at)->format('d/m/Y') }}</span></div>
            <div class="sd-info-row"><span class="sd-info-key">Statut</span>
                <span class="sd-badge {{ match($shipper->status) { 'active' => 'b-ok', 'pending' => 'b-att', default => 'b-ret' } }}">
                    {{ match($shipper->status) { 'active' => 'Actif', 'pending' => 'En attente', 'inactive' => 'Inactif', default => 'Suspendu' } }}
                </span>
            </div>
            <div class="sd-info-row"><span class="sd-info-key">Frais livraison</span><span class="sd-info-val">{{ $fmt($shipper->delivered_rate) }} DT</span></div>
            <div class="sd-info-row"><span class="sd-info-key">Frais retour</span><span class="sd-info-val">{{ $fmt($shipper->returned_rate) }} DT</span></div>
            <div class="sd-info-row"><span class="sd-info-key">Retenue (%)</span><span class="sd-info-val">{{ $shipper->tax_rate }}%</span></div>
            <div class="sd-info-row"><span class="sd-info-key">Paiement</span><span class="sd-info-val">{{ $shipper->shipper_payment_type ?? '—' }}</span></div>
            <div class="sd-info-row"><span class="sd-info-key">Lots ouverts</span><span class="sd-info-val">{{ $payS?->open_operations ?? 0 }}</span></div>
            <div class="sd-info-row"><span class="sd-info-key">Net en attente</span><span class="sd-info-val" style="color:#ea580c">{{ $fmt($payS?->shipper_payment_pending ?? 0) }} DT</span></div>
        </div>

        {{-- Performance taux livraison --}}
        <div class="sd-card" style="padding:16px">
            <div style="font-size:12px;font-weight:900;color:#1e293b;margin-bottom:12px">
                <i class="ti ti-chart-bar" style="color:var(--cm)"></i> Performance livraison
            </div>
            <div style="display:grid;gap:10px">
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:800;margin-bottom:5px">
                        <span style="color:#334155">Taux livraison</span>
                        <span style="color:#16a34a;font-weight:900">{{ $tauxLivr }}%</span>
                    </div>
                    <div class="sd-taux-bar"><div class="sd-taux-fill" style="width:{{ $tauxLivr }}%;background:#16a34a"></div></div>
                </div>
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:800;margin-bottom:5px">
                        <span style="color:#334155">Taux retour</span>
                        <span style="color:#dc2626;font-weight:900">{{ $tauxRet }}%</span>
                    </div>
                    <div class="sd-taux-bar"><div class="sd-taux-fill" style="width:{{ $tauxRet }}%;background:#dc2626"></div></div>
                </div>
            </div>
            @if($cities->isNotEmpty())
                <div style="font-size:11px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin-top:14px;margin-bottom:8px">Par ville</div>
                @foreach($cities->take(5) as $city)
                    <div style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid #f8fafc;font-size:11px;font-weight:800">
                        <span style="color:#334155">{{ $city['city_name'] }}</span>
                        <span>
                            <span style="color:#16a34a">{{ $city['delivered_rate'] }}%</span>
                            <span style="color:#94a3b8;margin:0 3px">·</span>
                            <span style="color:#dc2626">{{ $city['return_rate'] }}% ret.</span>
                        </span>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>

{{-- ═══════════════ DIAGRAMMES ═══════════════ --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

@php
    // Données statuts pour donut
    $statusBreakdown = $statusBreakdown ?? collect();
    $statusLabels = ['En attente','Au dépôt','En livraison','Livré','À vérifier','Retour dépôt','Retour final','Retour reçu'];
    $statusColors = ['#d97706','#4f46e5','#2563eb','#16a34a','#ea580c','#dc2626','#b91c1c','#7f1d1d'];
    $statusValues = array_map(fn($l) => (int)($statusBreakdown->get($l)?->orders_count ?? 0), $statusLabels);

    // Données paiement
    $payBreakdown = $paymentBreakdown ?? collect();
    $payLabels = ['Payé','En attente','Non payé'];
    $payColors = ['#16a34a','#d97706','#dc2626'];
    $payValues = array_map(fn($l) => (int)($payBreakdown->get($l)?->orders_count ?? 0), $payLabels);

    // Données villes pour bar chart
    $cityLabels = $cities->pluck('city_name')->take(8)->toArray();
    $cityDelivered = $cities->take(8)->pluck('delivered_rate')->toArray();
    $cityReturns = $cities->take(8)->pluck('return_rate')->toArray();
@endphp

<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px">

    {{-- Donut statuts --}}
    <div class="sd-card" style="padding:20px">
        <div style="font-size:13px;font-weight:800;color:#1e293b;margin-bottom:16px">
            <i class="ti ti-chart-pie" style="color:var(--cm)"></i> Répartition des statuts
        </div>
        <div style="position:relative;height:200px;display:flex;align-items:center;justify-content:center">
            <canvas id="chartStatuts" style="max-height:200px"></canvas>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;margin-top:14px">
            @foreach($statusLabels as $i => $lbl)
                @if($statusValues[$i] > 0)
                    <div style="display:flex;align-items:center;gap:6px;font-size:11px;font-weight:700;color:#475569">
                        <span style="width:8px;height:8px;border-radius:50%;background:{{ $statusColors[$i] }};flex-shrink:0"></span>
                        {{ $lbl }}: <strong style="color:{{ $statusColors[$i] }}">{{ $statusValues[$i] }}</strong>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Donut paiements --}}
    <div class="sd-card" style="padding:20px">
        <div style="font-size:13px;font-weight:800;color:#1e293b;margin-bottom:16px">
            <i class="ti ti-receipt" style="color:var(--cm)"></i> Statuts paiement
        </div>
        <div style="position:relative;height:200px;display:flex;align-items:center;justify-content:center">
            <canvas id="chartPaiement" style="max-height:200px"></canvas>
        </div>
        <div style="display:grid;gap:8px;margin-top:14px">
            @foreach($payLabels as $i => $lbl)
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <div style="display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#475569">
                        <span style="width:10px;height:10px;border-radius:3px;background:{{ $payColors[$i] }};flex-shrink:0"></span>
                        {{ $lbl }}
                    </div>
                    <strong style="font-size:13px;color:{{ $payColors[$i] }}">{{ $payValues[$i] }}</strong>
                </div>
            @endforeach
            <div style="padding-top:8px;border-top:1px solid #f1f5f9;display:flex;justify-content:space-between;font-size:12px;font-weight:800">
                <span style="color:#64748b">Net total</span>
                <strong style="color:#16a34a">{{ number_format((float)($payS?->shipper_payment_total ?? 0),3,',',' ') }} DT</strong>
            </div>
        </div>
    </div>

    {{-- Bar taux par ville --}}
    <div class="sd-card" style="padding:20px">
        <div style="font-size:13px;font-weight:800;color:#1e293b;margin-bottom:16px">
            <i class="ti ti-chart-bar" style="color:var(--cm)"></i> Taux livraison/retour par ville
        </div>
        <div style="position:relative;height:200px">
            <canvas id="chartVilles" style="max-height:200px"></canvas>
        </div>
        <div style="display:flex;gap:14px;margin-top:12px;font-size:11px;font-weight:800;color:#64748b">
            <span><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#16a34a;margin-right:4px"></span>Livraison %</span>
            <span><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#dc2626;margin-right:4px"></span>Retour %</span>
        </div>
    </div>

</div>

@push('scripts')
<script>
const ctxS = document.getElementById('chartStatuts').getContext('2d');
new Chart(ctxS, {
    type: 'doughnut',
    data: {
        labels: @json($statusLabels),
        datasets: [{
            data: @json($statusValues),
            backgroundColor: @json($statusColors),
            borderWidth: 2,
            borderColor: '#fff',
        }]
    },
    options: {
        cutout: '68%',
        plugins: { legend: { display: false }, tooltip: { callbacks: {
            label: ctx => ' ' + ctx.label + ': ' + ctx.parsed
        }}},
        animation: { animateScale: true }
    }
});

const ctxP = document.getElementById('chartPaiement').getContext('2d');
new Chart(ctxP, {
    type: 'doughnut',
    data: {
        labels: @json($payLabels),
        datasets: [{
            data: @json($payValues),
            backgroundColor: @json($payColors),
            borderWidth: 2,
            borderColor: '#fff',
        }]
    },
    options: {
        cutout: '68%',
        plugins: { legend: { display: false } },
        animation: { animateScale: true }
    }
});

const ctxV = document.getElementById('chartVilles').getContext('2d');
new Chart(ctxV, {
    type: 'bar',
    data: {
        labels: @json($cityLabels),
        datasets: [
            { label: 'Livraison %', data: @json($cityDelivered), backgroundColor: 'rgba(22,163,74,.75)', borderRadius: 6, borderSkipped: false },
            { label: 'Retour %',    data: @json($cityReturns),   backgroundColor: 'rgba(220,38,38,.65)', borderRadius: 6, borderSkipped: false },
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size: 10, weight: '700' }, maxRotation: 30 } },
            y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 }, callback: v => v + '%' }, max: 100 }
        }
    }
});
</script>
@endpush

@endsection
