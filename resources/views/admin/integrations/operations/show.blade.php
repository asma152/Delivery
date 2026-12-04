@extends('layouts.admin')

@section('title', $meta['label'] . ' intégration #' . $operation->id)

@section('content')
@include('admin.integrations._style')

@php
    $summary = $operation->summary ?? [];
    $ordersCount = max((int) $stats['orders'], 1);
    $paymentRate = $summary['payment_rate'] ?? round(($stats['paid'] / $ordersCount) * 100, 1);
    $deliveryRate = $summary['delivery_rate'] ?? round(($stats['delivered'] / $ordersCount) * 100, 1);
    $deliveredAmount = $summary['delivered_amount'] ?? $operation->orders->where('order_status', 'Livré')->sum('total');
    $avgOrderValue = $summary['avg_order_value'] ?? ($stats['orders'] ? round($stats['total_amount'] / $stats['orders'], 2) : 0);
@endphp

<style>
.integration-modal-page{display:grid;gap:18px}
.integration-modal-card{background:#fff;border-radius:22px;border:1px solid #e2e8f0;box-shadow:0 18px 45px rgba(15,23,42,.08);overflow:hidden}
.integration-modal-head{padding:22px 26px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;gap:16px}
.integration-modal-title h1{font-size:18px;font-weight:800;color:#0f172a;margin:0 0 10px}
.integration-modal-meta{display:flex;gap:16px;flex-wrap:wrap;color:#64748b;font-size:13px}
.integration-modal-meta strong{color:#f43f5e}
.integration-close{width:32px;height:32px;border-radius:10px;border:1px solid #dbe3ef;background:#fff;font-size:20px;text-decoration:none;display:grid;place-items:center;color:#334155}
.integration-stats-grid{padding:24px 26px;display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.integration-chart-card{min-height:198px;border:1px solid #e2e8f0;border-radius:14px;display:grid;place-items:center;padding:18px;background:#fff}
.integration-chart-card{
    min-height:198px;
    border:1px solid #e2e8f0;
    border-radius:14px;
    display:grid;
    place-items:center;
    padding:18px;
    background:#fff;
}

.mini-chart{
    width:104px !important;
    height:104px !important;
}

.chart-label{
    text-align:center;
    margin-top:12px;
    color:#64748b;
    font-size:12px;
}

.chart-label strong{
    display:block;
    color:#0f172a;
    font-size:15px;
}
.chart-label{text-align:center;margin-top:12px;color:#64748b;font-size:12px}
.chart-label strong{display:block;color:#0f172a;font-size:15px}
.calc-box{margin:0 26px 22px;padding:18px;border-radius:14px;background:#ecfdf3;border:1px solid #bbf7d0;color:#059669}
.calc-title{font-weight:800;margin-bottom:14px}
.calc-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;text-align:center}
.calc-grid strong{display:block;font-size:18px}
.calc-grid span{font-size:12px}
.integration-orders-section{padding:0 26px 26px}
.orders-top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.orders-top h2{font-size:20px;font-weight:700;margin:0;color:#0f172a}
.action-line{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.soft-pill{background:#f1f5f9;color:#334155;border-radius:999px;padding:8px 12px;font-weight:700;font-size:12px}
.calc-btn,.view-btn{height:36px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;padding:0 14px;font-weight:700;color:#334155}
.calc-btn{color:#64748b}
.order-filter{width:250px;height:34px;border-radius:9px;border:1px solid #dbe3ef;padding:0 12px;margin-bottom:16px}
.clean-table-wrap{border:1px solid #e2e8f0;border-radius:12px;overflow:auto;max-height:360px}
.clean-table{width:100%;border-collapse:collapse;min-width:980px;background:#fff}
.clean-table th{padding:12px 10px;background:#fff;border-bottom:1px solid #e2e8f0;text-align:left;font-size:13px;color:#020617;white-space:nowrap}
.clean-table td{padding:12px 10px;border-bottom:1px solid #fed7aa;background:#fff7ed;font-size:13px;vertical-align:middle}
.client-cell strong{display:block;color:#0f172a}
.client-cell span{font-size:11px;color:#64748b}
.badge{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:5px 10px;font-size:12px;font-weight:700;border:1px solid transparent}
.badge.ok{background:#dcfce7;color:#16a34a;border-color:#bbf7d0}
.badge.warn{background:#fff7ed;color:#f97316;border-color:#fed7aa}
.badge.return{background:#fdf2f8;color:#a855f7;border-color:#f5d0fe}
.barcode{font-family:monospace;font-size:12px;color:#0f172a}
.total{font-weight:700;white-space:nowrap}
@media(max-width:1000px){.integration-stats-grid,.calc-grid{grid-template-columns:1fr}.integration-modal-head{padding:18px}.integration-orders-section,.integration-stats-grid{padding-left:18px;padding-right:18px}}
</style>

<div class="integration-modal-page">
    <div class="integration-modal-card">
        <div class="integration-modal-head">
            <div class="integration-modal-title">
                <h1>Integration Operation #{{ $operation->id }}</h1>
                <div class="integration-modal-meta">
                    <span><i class="ti ti-building"></i> {{ $integration->name }} ({{ $integration->short_name }})</span>
                    <span><i class="ti ti-calendar"></i> {{ optional($operation->opened_at)->format('d/m/Y H:i:s') }}</span>
                    <span><i class="ti ti-user"></i> by <strong>{{ $operation->openedBy->name ?? 'Système' }}</strong></span>
                </div>
            </div>

            <a class="integration-close" href="{{ route('admin.integrations.operations', [$integration, $type]) }}">×</a>
        </div>

        <div class="integration-stats-grid">
    <div class="integration-chart-card">
        <canvas
            class="mini-chart"
            data-label="{{ $type === 'payment' ? 'Confirme partenaire' : 'Paye' }}"
            data-empty="En attente"
            data-count="{{ $stats['paid'] }}"
            data-total="{{ $stats['orders'] }}"
            data-main="#22c55e"
            data-rest="#f59e0b">
        </canvas>
        <div class="chart-label">{{ $type === 'payment' ? 'Taux de confirmation partenaire :' : 'Taux de paiement :' }}<strong>{{ number_format($paymentRate, 1) }}%</strong></div>
    </div>

    <div class="integration-chart-card">
        <canvas
            class="mini-chart"
            data-label="No substatus"
            data-empty="Sous-statut"
            data-count="{{ $stats['returned'] }}"
            data-total="{{ $stats['orders'] }}"
            data-main="#9ca3af"
            data-rest="#e5e7eb">
        </canvas>
        <div class="chart-label">Répartition des sous-statuts :<strong>{{ $stats['returned'] }} / {{ $stats['orders'] }} Commandes</strong></div>
    </div>

    <div class="integration-chart-card">
        <canvas
            class="mini-chart"
            data-label="{{ $type === 'receive' ? 'Retour Reçu' : 'Livré' }}"
            data-empty="Autres"
            data-count="{{ $stats['delivered'] }}"
            data-total="{{ $stats['orders'] }}"
            data-main="#22c55e"
            data-rest="#a855f7">
        </canvas>
        <div class="chart-label">Taux de livraison :<strong>{{ number_format($deliveryRate, 1) }}%</strong></div>
    </div>
</div>
        </div>

        @if(!empty($summary['calculated_at']))
            <div class="calc-box">
                <div class="calc-title">📊 Résultats du calcul</div>
                <div class="calc-grid">
                    <div><strong>{{ $stats['delivered'] }}</strong><span>Commandes livrées</span></div>
                    <div><strong>{{ number_format($deliveryRate, 1) }}%</strong><span>Taux de livraison</span></div>
                    <div><strong>{{ number_format($stats['total_amount'], 2) }} DT</strong><span>Montant total</span></div>
                    <div><strong>{{ number_format($deliveredAmount, 2) }} DT</strong><span>Montant livré</span></div>
                    <div><strong>{{ number_format($avgOrderValue, 2) }} DT</strong><span>Panier moyen</span></div>
                </div>
                <div style="text-align:center;margin-top:10px;font-size:12px">Calculé le {{ $summary['calculated_at'] }}</div>
            </div>
        @endif

        <div class="integration-orders-section">
            <div class="orders-top">
                <h2>Commandes dans cette opération</h2>

                <div class="action-line">
                   <form method="POST" action="{{ route('admin.integrations.operations.calculate', [$integration, $type, $operation]) }}">
    @csrf
    <button class="action-btn primary">
        <i class="ti ti-calculator"></i>
        <span>Calculer</span>
    </button>
</form>

@if($operation->status === 'open')
    <a class="action-btn primary" href="{{ route('admin.integrations.operations.scan', [$integration, $type, $operation]) }}">
        <i class="ti ti-barcode"></i>
        <span>Scanner</span>
    </a>
@endif

<a class="action-btn secondary" target="_blank" href="{{ route('admin.integrations.operations.print', [$integration, $type, $operation]) }}">
    <i class="ti ti-printer"></i>
    <span>Imprimer</span>
</a>

<span class="soft-pill">{{ $stats['orders'] }} Commandes</span>
                </div>
            </div>

            <input class="order-filter" id="orderFilter" placeholder="Filtrer les éléments...">

            <div class="clean-table-wrap">
                <table class="clean-table" id="ordersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th>Sous-statut</th>
                            <th>Paiement</th>
                            <th>Codes-barres Extra</th>
                            <th>Total</th>
                            <th>Contenu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($operation->orders as $order)
                            <tr>
                                <td><strong>#{{ $order->id }}</strong></td>
                                <td>
                                    <div class="client-cell">
                                        <strong>{{ $order->client_name ?: '-' }}</strong>
                                        <span>{{ $order->phone ?: '-' }}</span>
                                    </div>
                                </td>
                                <td>
                                    @php $isReturn = str_contains($order->order_status ?? '', 'Retour'); @endphp
                                    <span class="badge {{ $order->order_status === 'Livré' ? 'ok' : ($isReturn ? 'return' : 'warn') }}">
                                        {{ $order->order_status ?: '-' }}
                                    </span>
                                </td>
                                <td>{{ $order->sub_status ?: '—' }}</td>
                                <td>
                                    <span class="badge {{ $type === 'payment' ? ((filled($order->integration_payment_confirmed_at) || in_array($order->integration_status, ['payment_confirmed', 'paid'], true)) ? 'ok' : 'warn') : ($order->payment_status === 'Payé' ? 'ok' : 'warn') }}">
                                        {{ $type === 'payment'
                                            ? ((filled($order->integration_payment_confirmed_at) || in_array($order->integration_status, ['payment_confirmed', 'paid'], true)) ? 'Partenaire confirmé' : 'En attente partenaire')
                                            : ($order->payment_status ?: '-') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="barcode">Int: {{ $order->integration_barcode ?: '-' }}</span>
                                </td>
                                <td class="total">{{ number_format((float) $order->total, 2) }} DT</td>
                                <td>{{ $order->content ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">Aucune commande dans cette opération.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('orderFilter')?.addEventListener('input', function () {
    const value = this.value.toLowerCase();
    document.querySelectorAll('#ordersTable tbody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(value) ? '' : 'none';
    });
});
</script>
<script>
document.querySelectorAll('.mini-chart').forEach((canvas) => {
    const count = Number(canvas.dataset.count || 0);
    const total = Number(canvas.dataset.total || 0);
    const rest = Math.max(total - count, 0);

    new Chart(canvas, {
        type: 'pie',
        data: {
            labels: total > 0
                ? [canvas.dataset.label, canvas.dataset.empty]
                : [canvas.dataset.empty],
            datasets: [{
                data: total > 0 ? [count, rest] : [1],
                backgroundColor: total > 0
                    ? [canvas.dataset.main, canvas.dataset.rest]
                    : [canvas.dataset.rest],
                borderWidth: 0,
                hoverOffset: 0
            }]
        },
        options: {
            responsive: false,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    enabled: true,
                    backgroundColor: '#ffffff',
                    titleColor: '#0f172a',
                    bodyColor: '#64748b',
                    borderColor: '#e2e8f0',
                    borderWidth: 1,
                    padding: 12,
                    displayColors: true,
                    callbacks: {
                        title: function(items) {
                            return items[0].label;
                        },
                        label: function(context) {
                            return 'Count: ' + context.raw;
                        }
                    }
                }
            }
        }
    });
});
</script>
@endsection
