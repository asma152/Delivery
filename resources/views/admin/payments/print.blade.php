<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bordereau paiement</title>
    <style>
        *{box-sizing:border-box}
        @page{size:A4;margin:12mm}
        body{margin:0;background:#fff;color:#000;font-family:Arial,Helvetica,sans-serif;font-size:11px;font-weight:600}
        .sheet{width:100%;max-width:760px;margin:0 auto}
        .top{display:grid;grid-template-columns:1fr auto;gap:18px;align-items:start;margin-bottom:16px}
        .brand{display:flex;align-items:flex-start;gap:12px}
        .brand img{width:130px;height:auto;object-fit:contain}
        .brand-info{padding-top:8px;line-height:1.35}
        .brand-info strong{display:block;font-size:12px;margin-bottom:2px}
        .meta{text-align:right;line-height:1.55;font-size:10px}
        .meta strong{font-weight:800}
        .ticket{border:2px solid #000;border-radius:6px;padding:14px 16px;margin-bottom:24px;display:grid;grid-template-columns:1fr 1fr 210px;gap:18px;align-items:center;min-height:110px}
        .barcode{display:grid;gap:7px;justify-items:start}
        .barcode-lines{height:34px;width:230px;background:repeating-linear-gradient(90deg,#000 0 2px,transparent 2px 6px,#000 6px 7px,transparent 7px 11px)}
        .barcode small{font-size:10px;letter-spacing:.08em;font-weight:800}
        .ticket-copy{display:grid;gap:6px;align-content:center;text-align:center}
        .ticket-copy strong{font-size:18px;font-weight:900}
        .ticket-copy span{font-size:11px;font-weight:800}
        .shipper-box{border:2px solid #000;padding:10px 12px;display:grid;gap:5px;align-self:stretch}
        .shipper-box div{font-size:10px;line-height:1.45}
        .shipper-box strong{font-weight:900}
        .summary{width:100%;border-collapse:collapse;border:2px solid #000}
        .summary th,.summary td{border:1px solid #000;padding:9px 10px}
        .summary th{background:#f3f3f3;font-size:11px;font-weight:900;text-align:left}
        .summary th:nth-child(2),.summary th:nth-child(3),.summary td:nth-child(2),.summary td:nth-child(3){text-align:right}
        .summary td{font-size:11px;font-weight:650}
        .summary .label{font-weight:800}
        .summary .total-row td{font-size:12px;font-weight:900;background:#f7f7f7}
        .footer{margin-top:18px;padding-top:8px;border-top:1px dashed #999;display:flex;justify-content:space-between;gap:16px;color:#333;font-size:10px;font-weight:600}
        @media print{
            body{padding:0}
            .sheet{max-width:none}
        }
    </style>
</head>

<body onload="window.print()">
@php
    $shipper = $operation->shipper;
@endphp

<div class="sheet">
    <div class="top">
        <div class="brand">
            <img src="{{ asset('images/wassiliroute-logo.png') }}" alt="Wassili Route">
           
        </div>

        <div class="meta">
            <div><strong>Date :</strong> {{ now()->format('d/m/Y') }}</div>
        </div>
    </div>

    <div class="ticket">
        <div class="barcode">
            <div class="barcode-lines"></div>
            <small>PAY-{{ str_pad($operation->id, 6, '0', STR_PAD_LEFT) }}</small>
        </div>

        <div class="ticket-copy">
            <strong>Reglement expediteur</strong>
            <span>Ouvert par : {{ $operation->openedBy->name ?? 'Admin Wassili Route' }}</span>
            <span>{{ $operation->status === 'closed' ? 'Cloture le : ' . (optional($operation->closed_at)->format('d/m/Y H:i') ?: '-') : 'Lot en attente de cloture' }}</span>
        </div>

        <div class="shipper-box">
            <div><strong>Expediteur :</strong> {{ $operation->shipper_name ?: ($shipper->name ?? '-') }}</div>
            <div><strong>Adresse :</strong> {{ $shipper->address ?? '-' }}</div>
            <div><strong>Telephone :</strong> {{ $shipper->phone ?? '-' }}</div>
            <div><strong>MF :</strong> {{ $shipper->vat_number ?? '-' }}</div>
        </div>
    </div>

    <table class="summary">
        <thead>
            <tr>
                <th>DATE : {{ optional($operation->opened_at)->format('d/m/Y H:i') ?: now()->format('d/m/Y H:i') }}</th>
                <th>QTE/COLIS</th>
                <th>Montant</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="label">Contre remboursement</td>
                <td>{{ $operation->orders_count }}</td>
                <td>{{ number_format((float) $operation->total_amount, 2) }} DT</td>
            </tr>
            <tr>
                <td class="label">Frais colis livres</td>
                <td>{{ $operation->orders_count }}</td>
                <td>{{ number_format((float) $operation->delivery_fees, 2) }} DT</td>
            </tr>
            <tr>
                <td class="label">Frais colis retour</td>
                <td>0</td>
                <td>{{ number_format((float) $operation->return_fees, 2) }} DT</td>
            </tr>
            <tr>
                <td class="label">Retenue a la source</td>
                <td></td>
                <td>{{ number_format((float) $operation->source_withholding, 2) }} DT</td>
            </tr>
            <tr class="total-row">
                <td>Montant total</td>
                <td></td>
                <td>{{ number_format((float) $operation->shipper_payment, 2) }} DT</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <span>Wassili Route - Chaque livraison compte.</span>
        <span>Document genere le {{ now()->format('d/m/Y H:i') }}</span>
    </div>
</div>
</body>
</html>
