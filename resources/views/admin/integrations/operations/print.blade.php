<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $meta['label'] }} #{{ $operation->id }}</title>
    <style>
        *{box-sizing:border-box;}
        body{margin:0;padding:24px;font-family:Segoe UI,Arial,sans-serif;color:#07142f;background:#fff;}
        .sheet{max-width:1060px;margin:0 auto;display:grid;gap:18px;}
        .header{display:flex;justify-content:space-between;gap:18px;border-bottom:2px solid #e2e8f0;padding-bottom:14px;}
        .brand{display:flex;gap:14px;align-items:flex-start;}
        .brand img{width:104px;height:auto;object-fit:contain;}
        h1{margin:0;font-size:28px;}
        p{margin:4px 0;color:#64748b;font-size:13px;}
        .meta{text-align:right;font-size:12px;color:#334155;line-height:1.7;}
        .cards{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;}
        .card{border:1px solid #e2e8f0;border-radius:14px;padding:12px;background:#f8fafc;}
        .card span{display:block;color:#64748b;font-size:11px;text-transform:uppercase;font-weight:800;}
        .card strong{display:block;margin-top:6px;font-size:20px;}
        table{width:100%;border-collapse:collapse;}
        th{background:#f8fafc;color:#334155;text-align:left;font-size:10px;text-transform:uppercase;padding:9px;border-bottom:1px solid #cbd5e1;}
        td{font-size:11px;padding:9px;border-bottom:1px solid #e2e8f0;vertical-align:top;}
        .small{color:#64748b;font-size:10px;line-height:1.4;}
        @media print{body{padding:0;}.sheet{max-width:none;}}
    </style>
</head>
@php
    $isPartnerPayment = $type === 'payment';
    $companyName = $appSettings['company_name'] ?? 'Wassili Route';
    $logoUrl = $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png');
@endphp
<body onload="window.print()">
    <div class="sheet">
        <div class="header">
            <div class="brand">
                <img src="{{ $logoUrl }}" alt="{{ $companyName }}">
                <div>
                    <h1>{{ $isPartnerPayment ? 'Paiement partenaire' : $meta['label'] }} integration #{{ $operation->id }}</h1>
                    <p>{{ $integration->name }} · {{ $operation->status === 'open' ? 'Ouvert' : 'Cloture' }}</p>
                </div>
            </div>
            <div class="meta">
                <strong>Date:</strong> {{ now()->format('d/m/Y H:i') }}<br>
                <strong>Ouvert:</strong> {{ optional($operation->opened_at)->format('d/m/Y H:i') ?: '-' }}<br>
                <strong>Par:</strong> {{ $operation->openedBy->name ?? 'Systeme' }}<br>
                <strong>Integration:</strong> {{ $integration->short_name }}
            </div>
        </div>

        <div class="cards">
            <div class="card"><span>Commandes</span><strong>{{ $stats['orders'] }}</strong></div>
            <div class="card"><span>{{ $isPartnerPayment ? 'Confirmations partenaire' : 'Payees' }}</span><strong>{{ $stats['paid'] }}</strong></div>
            <div class="card"><span>Livrees</span><strong>{{ $stats['delivered'] }}</strong></div>
            <div class="card"><span>Total</span><strong>{{ number_format($stats['total_amount'], 2) }} DT</strong></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Client</th>
                    <th>Ville</th>
                    <th>Statut</th>
                    <th>{{ $isPartnerPayment ? 'Paiement partenaire' : 'Paiement' }}</th>
                    <th>Code integration</th>
                    <th>Contenu</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($operation->orders as $order)
                    @php
                        $partnerConfirmed = filled($order->integration_payment_confirmed_at)
                            || in_array($order->integration_status, ['payment_confirmed', 'paid'], true);
                    @endphp
                    <tr>
                        <td>#{{ $order->id }}</td>
                        <td><strong>{{ $order->client_name }}</strong><div class="small">{{ $order->phone }}</div></td>
                        <td>{{ $order->city ?: '-' }}<div class="small">{{ $order->address ?: '-' }}</div></td>
                        <td>{{ $order->order_status }}</td>
                        <td>
                            @if($isPartnerPayment)
                                <strong>{{ $partnerConfirmed ? 'Partenaire confirme' : 'En attente partenaire' }}</strong>
                                <div class="small">Client: {{ $order->payment_status ?: '-' }}</div>
                            @else
                                {{ $order->payment_status }}
                            @endif
                        </td>
                        <td>{{ $order->integration_barcode ?: '-' }}</td>
                        <td>{{ $order->content ?: '-' }}</td>
                        <td>{{ number_format((float) $order->total, 2) }} DT</td>
                    </tr>
                @empty
                    <tr><td colspan="8">Aucune commande dans cette operation.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
