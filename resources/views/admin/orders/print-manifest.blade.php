<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    
    <style>
        *{box-sizing:border-box}
        @page{size:A4;margin:10mm}
        body{margin:0;background:#f4f4f5;color:#111827;font-family:Arial,Helvetica,sans-serif;font-size:11px}
        .print-stage{min-height:100vh;padding:22px 0}
        .sheet{width:210mm;min-height:297mm;margin:0 auto;background:#fff;box-shadow:0 16px 38px rgba(15,23,42,.12);padding:18mm 14mm}
        .header{display:grid;grid-template-columns:minmax(0,1fr) minmax(220px,auto);gap:16px;align-items:start}
        .brand{display:flex;align-items:flex-start;gap:18px}
        .brand img{width:130px;height:auto;object-fit:contain}
        .brand-copy{display:grid;gap:4px;padding-top:4px}
        .brand-copy small,.meta small{color:#6b7280;font-size:10px;font-weight:700}
        .brand-copy strong{font-size:15px;font-weight:900}
        .meta{display:grid;gap:8px;justify-items:end;text-align:right}
        .meta-row{display:grid;gap:5px}
        .meta-row div{font-size:11px;font-weight:700}
        .summary-box{margin-top:20px;border:2px solid #111827;border-radius:12px;padding:18px 20px;display:grid;gap:12px}
        .summary-title{text-align:center;font-size:20px;font-weight:900;letter-spacing:.04em}
        .summary-metrics{display:flex;justify-content:center;gap:26px;flex-wrap:wrap}
        .metric{min-width:120px;text-align:center}
        .metric span{display:block;color:#6b7280;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.05em}
        .metric strong{display:block;margin-top:4px;font-size:15px;font-weight:900}
        table{width:100%;border-collapse:collapse;margin-top:14px;border:2px solid #111827;border-radius:10px;overflow:hidden}
        thead th,tfoot td{background:#f3f4f6;border:1px solid #111827;padding:9px 7px;font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.03em}
        tbody td{border:1px solid #111827;padding:8px 7px;vertical-align:top;font-size:10px;font-weight:700}
        tfoot td{font-size:10px}
        .code-cell strong{display:block;font-size:11px}
        .code-cell span{display:block;margin-top:3px;color:#6b7280;font-size:9px}
        .address-cell,.client-cell,.shipper-cell{line-height:1.45}
        .tfoot-note{margin-top:16px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;color:#6b7280;font-size:10px;font-weight:700}
        @media print{
            body{background:#fff}
            .print-stage{padding:0}
            .sheet{box-shadow:none;margin:0;width:auto;min-height:auto}
        }
    </style>
</head>
<body onload="window.print()">
<div class="print-stage">
    <div class="sheet">
        <div class="header">
            <div class="brand">
                <img src="{{ $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png') }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
                
            </div>

            <div class="meta">
                <div class="meta-row">
                    <div><strong>Date:</strong> {{ $generatedAt->format('d/m/Y') }}</div>
                    <div><strong>Expediteur:</strong> {{ $shipperName }}</div>
                    <div><strong>Adresse:</strong> {{ $shipperAddress }}</div>
                    <div><strong>Telephone:</strong> {{ $shipperPhone }}</div>
                    <div><strong>MF:</strong> {{ $shipperVatNumber }}</div>
                </div>
            </div>
        </div>

        <div class="summary-box">
            <div class="summary-title">MANIFESTE</div>

            <div class="summary-metrics">
                <div class="metric">
                    <span>Total commandes</span>
                    <strong>{{ $totalOrders }}</strong>
                </div>

                <div class="metric">
                    <span>Total colis</span>
                    <strong>{{ $totalPackages }}</strong>
                </div>

                <div class="metric">
                    <span>Total montant</span>
                    <strong>{{ number_format($totalAmount, 2, '.', ' ') }} DT</strong>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Prix</th>
                    <th>Adresse</th>
                    <th>Client</th>
                    <th>Designation</th>
                    <th>Expediteur</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td class="code-cell">
                            <strong>#{{ str_pad((string) $order->id, 7, '0', STR_PAD_LEFT) }}</strong>
                            <span>{{ $order->external_barcode ?: '0000' . str_pad((string) $order->id, 8, '0', STR_PAD_LEFT) }}</span>
                        </td>
                        <td>{{ number_format((float) $order->total, 2, '.', ' ') }}</td>
                        <td class="address-cell">
                            {{ $order->address ?: '-' }}<br>
                            {{ $order->city ?: '-' }}{{ $order->locality ? ', ' . $order->locality : '' }}
                        </td>
                        <td class="client-cell">
                            {{ $order->client_name ?: '-' }}<br>
                            {{ $order->phone ?: '-' }}
                        </td>
                        <td>{{ $order->content ?: '-' }}</td>
                        <td class="shipper-cell">
                            {{ $order->shipper?->name ?: $order->sender ?: '-' }}<br>
                            {{ $order->shipper?->phone ?: '-' }}
                        </td>
                        <td>{{ $order->order_status ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7">Fin de manifeste - {{ $totalOrders }} commande(s) / {{ $totalPackages }} colis / {{ number_format($totalAmount, 2, '.', ' ') }} DT</td>
                </tr>
            </tfoot>
        </table>

        <div class="tfoot-note">
            <span>{{ $appSettings['manifest_footer'] ?? 'Wassili Route - Manifeste genere depuis la plateforme.' }}</span>
            <span>Edition {{ $generatedAt->format('d/m/Y H:i') }}</span>
        </div>
    </div>
</div>
</body>
</html>
