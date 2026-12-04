<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Retour #{{ $returnOperation->id }}</title>
    <style>
        *{box-sizing:border-box;}
        body{
            margin:0;
            padding:26px;
            font-family:'Segoe UI',Arial,sans-serif;
            color:#0f172a;
            background:#fff;
        }

        .sheet{
            max-width:1040px;
            margin:0 auto;
            display:grid;
            gap:18px;
        }

        .header{
            display:flex;
            justify-content:space-between;
            align-items:flex-start;
            gap:18px;
            border-bottom:2px solid #e2e8f0;
            padding-bottom:16px;
        }

        .brand{
            display:grid;
            gap:10px;
        }

        .brand img{
            width:110px;
            height:auto;
            display:block;
        }

        .brand h1{
            margin:0;
            font-size:30px;
            line-height:1.05;
        }

        .brand p,
        .meta p{
            margin:0;
            color:#475569;
            font-size:13px;
            line-height:1.5;
        }

        .meta{
            display:grid;
            gap:4px;
            text-align:right;
        }

        .badge{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-height:28px;
            padding:0 12px;
            border-radius:999px;
            font-size:12px;
            font-weight:700;
            border:1px solid transparent;
        }

        .badge.open{
            background:#eef5ff;
            color:#2563eb;
            border-color:#bfd5ff;
        }

        .badge.closed{
            background:#fff1f2;
            color:#dc2626;
            border-color:#fecdd3;
        }

        .badge.received{
            background:#ecfdf3;
            color:#15803d;
            border-color:#86efac;
        }

        .cards{
            display:grid;
            grid-template-columns:repeat(4, minmax(0, 1fr));
            gap:12px;
        }

        .card{
            padding:14px;
            border:1px solid #e2e8f0;
            border-radius:16px;
            background:#f8fafc;
            display:grid;
            gap:6px;
        }

        .card h3{
            margin:0;
            font-size:12px;
            color:#475569;
            text-transform:uppercase;
            letter-spacing:.04em;
        }

        .card strong{
            font-size:20px;
        }

        .notes{
            padding:16px;
            border:1px solid #e2e8f0;
            border-radius:16px;
            background:#fbfdff;
            font-size:13px;
            line-height:1.6;
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        th{
            text-align:left;
            padding:12px 10px;
            background:#f8fafc;
            border-bottom:1px solid #cbd5e1;
            font-size:11px;
            text-transform:uppercase;
            letter-spacing:.04em;
            color:#475569;
        }

        td{
            padding:12px 10px;
            border-bottom:1px solid #e2e8f0;
            vertical-align:top;
            font-size:12px;
        }

        .small{
            color:#64748b;
            font-size:11px;
            line-height:1.45;
        }

        @media print{
            body{
                padding:0;
            }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="sheet">
        <div class="header">
            <div class="brand">
                <img src="{{ asset('images/wassiliroute-logo.png') }}" alt="Wassili Route">
                <div>
                    <h1>Retour #{{ $returnOperation->id }}</h1>
                    <p>Document d operation retour genere depuis la plateforme admin Wassili Route.</p>
                    <span class="badge {{ $returnOperation->status }}">{{ $returnOperation->status === 'open' ? 'Ouvert' : ($returnOperation->status === 'closed' ? 'Ferme' : 'Recu') }}</span>
                </div>
            </div>

            <div class="meta">
                <p><strong>Depot:</strong> {{ $depotLabel }}</p>
                <p><strong>Date:</strong> {{ now()->format('d/m/Y') }}</p>
                <p><strong>Expediteur:</strong> {{ $returnOperation->display_shipper_name }}</p>
                <p><strong>Telephone:</strong> {{ $returnOperation->shipper?->phone ?: '-' }}</p>
                <p><strong>Ouvert par:</strong> {{ $returnOperation->openedBy?->name ?? 'Systeme' }}</p>
            </div>
        </div>

        <div class="cards">
            <div class="card">
                <h3>Commandes</h3>
                <strong>{{ number_format($returnOperation->orders_count, 0, ',', ' ') }}</strong>
                <span class="small">Total rattache au retour</span>
            </div>

            <div class="card">
                <h3>Recues</h3>
                <strong>{{ number_format($returnOperation->received_orders_count, 0, ',', ' ') }}</strong>
                <span class="small">Retour recu et traite</span>
            </div>

            <div class="card">
                <h3>En attente</h3>
                <strong>{{ number_format($returnOperation->pending_orders_count, 0, ',', ' ') }}</strong>
                <span class="small">A finaliser dans le depot</span>
            </div>

            <div class="card">
                <h3>Montant total</h3>
                <strong>{{ number_format((float) $returnOperation->orders_total_amount, 2, ',', ' ') }} DT</strong>
                <span class="small">{{ $returnOperation->shipper?->address ?: 'Adresse expediteur non renseignee' }}</span>
            </div>
        </div>

        <div class="notes">
            <strong>Notes operationnelles</strong><br>
            {{ $returnOperation->notes ?: 'Aucune note operationnelle.' }}
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Client</th>
                    <th>Ville</th>
                    <th>Contenu</th>
                    <th>Expediteur</th>
                    <th>Statut</th>
                    <th>Montant</th>
                    <th>Barcode</th>
                </tr>
            </thead>
            <tbody>
                @forelse($returnOperation->orders as $order)
                    <tr>
                        <td>#{{ $order->id }}</td>
                        <td>
                            <strong>{{ $order->client_name }}</strong>
                            <div class="small">{{ $order->phone ?: '-' }}<br>{{ $order->address ?: '-' }}</div>
                        </td>
                        <td>{{ $order->city ?: '-' }}</td>
                        <td>{{ $order->content ?: '-' }}</td>
                        <td>{{ $order->shipper?->name ?? $returnOperation->display_shipper_name }}</td>
                        <td>{{ $order->order_status }}</td>
                        <td>{{ number_format((float) $order->total, 2, ',', ' ') }} DT</td>
                        <td>{{ $order->external_barcode ?: ($order->integration_barcode ?: '-') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">Aucune commande dans cette operation retour.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>

