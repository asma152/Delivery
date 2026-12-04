@php
    $isClosed = $runsheet->status === 'closed';
    $orders = $runsheet->orders ?? collect();

    $totalColis = $orders->sum(fn($o) => (int) ($o->package_count ?: 1));
    $totalAmount = $orders->sum('total');

    $deliveredStatuses = ['Livré'];
$returnedStatuses = ['Retour', 'Retour dépôt', 'Retour final', 'Retour reçu'];

$delivered = $orders
    ->whereIn('order_status', $deliveredStatuses)
    ->sum(fn($o) => (int) ($o->package_count ?: 1));

$returned = $orders
    ->whereIn('order_status', $returnedStatuses)
    ->sum(fn($o) => (int) ($o->package_count ?: 1));

$successRate = $totalColis > 0
    ? round(($delivered / $totalColis) * 100)
    : 0;

    $deliveredAmount = (float) ($runsheet->delivered_amount ?? 0);
    $serviceAmount = (float) ($runsheet->service_amount ?? 0);
    $amountToReturn = max($deliveredAmount - $serviceAmount, 0);

    $runsheetBarcode = 'RS' . str_pad($runsheet->id, 8, '0', STR_PAD_LEFT);

    $barcodeValue = function ($order) {
        return $order->external_barcode
            ?: $order->integration_barcode
            ?: str_pad($order->id, 12, '0', STR_PAD_LEFT);
    };
@endphp

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Bande de sortie #{{ $runsheet->id }}</title>

<style>
*{box-sizing:border-box}
body{margin:0;background:#e5e7eb;color:#000;font-family:Arial,Helvetica,sans-serif;font-size:10px}
.page{width:210mm;min-height:297mm;margin:0 auto;padding:8mm;background:#fff}

.header{display:grid;grid-template-columns:1fr 1fr 1fr;align-items:start;border-bottom:2px solid #000;padding-bottom:5px;margin-bottom:6px}
.logo{height:24px;max-width:110px;object-fit:contain}
.depot{text-align:center;font-size:9px;line-height:1.25}
.depot strong{display:block;font-size:13px}
.date{text-align:right;font-size:9px;line-height:1.3}

.box{border:2px solid #000;border-radius:6px;margin-bottom:6px;padding:7px}

.main-box{
    min-height:42mm;
    display:grid;
    grid-template-columns:30% 40% 30%;
    align-items:center;
    gap:10px;
    overflow:hidden;
}

.barcode-left{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;padding-left:6px}
.main-text{text-align:center}
.qr-right{display:flex;justify-content:flex-end;align-items:center;padding-right:10px}

.real-barcode svg{display:block}
.real-barcode.main svg{width:190px;height:42px}
.real-barcode.small svg{width:120px;height:28px;margin:0 auto}
.real-qr svg{width:105px;height:105px;display:block}

.muted{font-size:8px;line-height:1.1;text-align:center}

.driver-box{padding:8px 12px}
.driver-title{text-align:center;font-weight:900;font-size:11px;margin-bottom:8px}
.driver-grid{display:grid;grid-template-columns:1fr 1fr;gap:7px 70px;font-size:9px}

table{width:100%;border-collapse:collapse}
th{border-top:2px solid #000;border-bottom:2px solid #000;padding:5px 3px;font-size:8px;font-weight:900;text-align:center}
td{border-bottom:1px solid #000;border-right:1px solid #000;padding:5px 3px;font-size:8px;text-align:center;vertical-align:middle}
td:last-child{border-right:0}

.left{text-align:left}
.code,.price,.status{font-weight:900;white-space:nowrap}
.client strong,.shipper strong{display:block}
.client span,.shipper span{font-size:7px}
.address{line-height:1.25}
.barcode-cell{width:135px}

.summary-title{font-size:20px;font-weight:900;text-align:center;margin-bottom:4px}
.summary-grid{display:grid;grid-template-columns:repeat(4,1fr);text-align:center;border:1px solid #000;margin-top:10px}
.summary-grid div{padding:10px 4px;border-right:1px solid #000}
.summary-grid div:last-child{border-right:0}
.summary-grid strong{display:block;font-size:16px;margin-top:6px}
.money-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;margin-top:14px}
.money-grid strong{display:block;font-size:14px;margin-top:5px}
.return-money{text-align:center;font-size:16px;font-weight:900;color:#2563eb;margin-top:12px;padding-top:10px;border-top:1px solid #000}
.tickets{width:420px;margin:14px auto 0}
.tickets th,.tickets td{padding:10px;font-size:11px}

@media print{
    body{background:#fff}
    .page{width:auto;min-height:auto;margin:0;padding:0}
    @page{size:A4;margin:7mm}
}
</style>
</head>

<body onload="window.print()">
<div class="page">

    <div class="header">
        <div>
            <img class="logo" src="{{ asset('images/wassiliroute-logo.png') }}" alt="Wassili Route">
        </div>

        <div class="depot">
            Depot
            <strong>IZO-1</strong>
        </div>

        <div class="date">
            {{ now()->format('d/m/Y') }}<br>
            {{ now()->format('H:i:s') }}
        </div>
    </div>

    @if(!$isClosed)
        <div class="box main-box">
            <div class="barcode-left">
                <div class="real-barcode main">
                    {!! DNS1D::getBarcodeSVG($runsheetBarcode, 'C128', 1.5, 42, 'black', false) !!}
                </div>
                <div class="muted" style="width:190px;margin-top:3px">
                    {{ $runsheetBarcode }}
                </div>
            </div>

            <div class="main-text">
                <h1 style="margin:0;font-size:20px;font-weight:900;line-height:1.1">
                    Bande de<br>sortie
                </h1>

                <div style="font-size:18px;font-weight:900;margin-top:3px">
                    #{{ $runsheet->id }}
                </div>

                <div style="margin-top:12px;font-size:10px;line-height:1.7">
                    Ouvert par: <strong>{{ $runsheet->openedBy?->name ?? '-' }}</strong><br>
                    Total Colis: <strong>{{ $totalColis }}</strong>
                    &nbsp;&nbsp;
                    Total Montant:<br>
                    <strong>{{ number_format($totalAmount, 2, ',', ' ') }} DT</strong>
                </div>
            </div>

            <div class="qr-right">
                <div class="real-qr">
                    {!! DNS2D::getBarcodeSVG(route('admin.runsheets.show', $runsheet), 'QRCODE', 4, 4) !!}
                </div>
            </div>
        </div>

        <div class="box driver-box">
            <div class="driver-title">Informations Livreur</div>
            <div class="driver-grid">
    <div><strong>Depot:</strong> Dépôt Wassili Route</div>
    <div><strong>Nom:</strong> {{ $runsheet->driver?->name ?? '-' }}</div>
    <div><strong>CIN:</strong> {{ $runsheet->driver?->cin ?? '-' }}</div>
    <div><strong>Téléphone:</strong> {{ $runsheet->driver?->phone ?? '-' }}</div>
    <div><strong>Matricule:</strong> {{ $runsheet->driver?->vehicle_registration ?? '-' }}</div>
</div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>CODE</th>
                    <th>PRIX</th>
                    <th>ADRESSE</th>
                    <th>CLIENT</th>
                    <th>DÉSIGNATION</th>
                    <th>EXPÉDITEUR</th>
                    <th>TENTATIVE</th>
                    <th>BARCODE</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    @php($code = $barcodeValue($order))
                    <tr>
                        <td class="code">#{{ $order->id }}</td>
                        <td class="price">{{ number_format((float) $order->total, 2, ',', ' ') }}</td>
                        <td class="left address">
                            {{ $order->address ?: '-' }}<br>
                            <strong>{{ $order->city ?: '-' }}</strong>
                        </td>
                        <td class="client">
                            <strong>{{ $order->client_name ?: '-' }}</strong>
                            <span>({{ $order->phone ?: '-' }})</span>
                        </td>
                        <td>{{ $order->package_count ?: 1 }}</td>
                        <td class="shipper">
                            <strong>{{ $order->shipper?->name ?? '-' }}</strong>
                            <span>{{ $order->shipper?->phone ?? '-' }}</span>
                        </td>
                        <td class="status">
                            {{ $order->order_status === 'En livraison' ? '1' : $order->order_status }}
                        </td>
                        <td class="barcode-cell">
                            <div class="real-barcode small">
                                {!! DNS1D::getBarcodeSVG($code, 'C128', 1.1, 28, 'black', false) !!}
                            </div>
                            <div class="muted" style="margin-top:2px">
                                {{ $code }}
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">Aucune commande dans cette bande de sortie.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <div class="box center">
            <div class="summary-title">Résumé #{{ $runsheet->id }}</div>
            <div style="font-size:10px;line-height:1.7">
                Fermé par: {{ $runsheet->closedBy?->name ?? '-' }}<br>
                Total Colis: <strong>{{ $totalColis }}</strong>
                &nbsp;&nbsp;
                Taux Réussite: <strong>{{ number_format($successRate, 0, ',', ' ') }}%</strong>
            </div>
        </div>

        <div class="box driver-box">
            <div class="driver-title">Informations Livreur</div>
           <div class="driver-grid">
    <div>
        <strong>Depot:</strong>
        Dépôt Wassili Route
    </div>

    <div>
        <strong>Nom:</strong>
        {{ $runsheet->driver?->name ?? '-' }}
    </div>

    <div>
        <strong>CIN:</strong>
        {{ $runsheet->driver?->cin ?? '-' }}
    </div>

    <div>
        <strong>Téléphone:</strong>
        {{ $runsheet->driver?->phone ?? '-' }}
    </div>

    <div>
        <strong>Matricule:</strong>
        {{ $runsheet->driver?->vehicle_registration ?? '-' }}
    </div>
</div>
        </div>

        <div class="box">
            <div class="summary-grid">
                <div>Total Colis:<strong>{{ $totalColis }}</strong></div>
                <div>Livrés:<strong style="color:#16a34a">{{ $delivered }}</strong></div>
                <div>Retournés:<strong style="color:#f97316">{{ $returned }}</strong></div>
                <div>Taux de Réussite:<strong>{{ number_format($successRate, 0, ',', ' ') }}%</strong></div>
            </div>

            <div class="money-grid">
                <div>Montant Collecté:<strong>{{ number_format($deliveredAmount, 2, ',', ' ') }} DT</strong></div>
                <div>Frais Livraison:<strong>{{ number_format($serviceAmount, 2, ',', ' ') }} DT</strong></div>
                <div>Commission:<strong>{{ number_format($serviceAmount, 2, ',', ' ') }} DT</strong></div>
            </div>

            <div class="return-money">
                Montant à remettre:<br>
                {{ number_format($amountToReturn, 2, ',', ' ') }} DT
            </div>
        </div>

        <div class="box">
            <div class="driver-title">Décompte des Billets</div>
            <table class="tickets">
                <thead>
                    <tr>
                        <th>5 DT</th>
                        <th>10 DT</th>
                        <th>20 DT</th>
                        <th>50 DT</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>----------</td>
                        <td>----------</td>
                        <td>----------</td>
                        <td>----------</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif

</div>
</body>
</html>