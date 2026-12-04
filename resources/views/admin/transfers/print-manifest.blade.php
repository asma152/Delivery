<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Manifeste {{ $manifest->number }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Arial,sans-serif;font-size:12px;color:#111;background:#fff}
.page-break{page-break-after:always}
.manifest-sheet{width:210mm;min-height:148mm;padding:12mm;border:1px solid #222;margin:0 auto 16mm;background:#fff;position:relative}
.ms-printbar{padding:12px;background:#f5f5f5;display:flex;gap:10px;align-items:center;border-bottom:1px solid #ddd}
.ms-printbar button{padding:8px 20px;background:#111;color:#fff;border:none;border-radius:6px;font-weight:700;font-size:13px;cursor:pointer}
.ms-header{display:flex;align-items:center;justify-content:space-between;padding-bottom:10px;border-bottom:1px solid #222}
.ms-logo{height:42px;object-fit:contain}
.ms-logo-text{font-size:20px;font-weight:900;letter-spacing:-0.02em}
.ms-manifest-no{font-size:14px;font-weight:900;letter-spacing:.08em}
.ms-bag-label{position:absolute;top:10mm;right:12mm;padding:4px 10px;border:1px solid #111;font-size:11px;font-weight:900;background:#fff}
.ms-codes{display:grid;justify-items:center;gap:10px;padding:16px 0 8px}
.ms-qr{width:120px;height:120px;display:grid;place-items:center}
.ms-qr svg{width:120px;height:120px;display:block}
.ms-barcode{display:grid;justify-items:center;gap:4px;width:100%}
.ms-barcode svg{width:260px;height:auto;display:block}
.ms-barcode-code{font-size:11px;font-weight:900;letter-spacing:.12em}
.ms-transfer-label{text-align:center;font-size:22px;font-weight:900;text-transform:uppercase;letter-spacing:.04em;padding:10px 0 14px}
.ms-route{border:1px solid #222;padding:10px 12px;margin-bottom:12px}
.ms-route small{display:block;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#555}
.ms-route strong{display:block;margin-top:4px;font-size:14px;font-weight:900}
.ms-info-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}
.ms-info-cell{border:1px solid #d7d7d7;padding:8px 10px;background:#fff}
.ms-info-cell small{display:block;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#555}
.ms-info-cell strong{display:block;margin-top:3px;font-size:13px;font-weight:900}
.ms-orders{margin-top:12px;border:1px solid #d7d7d7;padding:8px 10px}
.ms-orders-title{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#555;margin-bottom:6px}
.ms-orders-list{display:flex;flex-wrap:wrap;gap:6px}
.ms-orders-list span{font-size:10px;border:1px solid #d7d7d7;padding:2px 6px}
.ms-footer{margin-top:12px;padding-top:8px;border-top:1px solid #d7d7d7;display:flex;justify-content:space-between;gap:8px;font-size:10px;color:#444;font-weight:700}
@media print{
    body{print-color-adjust:exact;-webkit-print-color-adjust:exact}
    .manifest-sheet{margin:0 auto;page-break-inside:avoid}
    .no-print{display:none}
}
</style>
</head>
<body>

<div class="ms-printbar no-print">
    <button onclick="window.print()">Imprimer</button>
    <span>Manifeste {{ $manifest->number }} - {{ $manifest->destination_name }} - {{ $manifest->bags_count ?? 1 }} sac(s)</span>
</div>

@php
    $bagsCount = max(1, (int) ($manifest->bags_count ?? 1));
    $originLabel = $manifest->originDepot?->displayLabel() ?: ($manifest->originDepot?->name ?: 'Depot origine');
@endphp

@for($bag = 1; $bag <= $bagsCount; $bag++)
<div class="manifest-sheet {{ $bag < $bagsCount ? 'page-break' : '' }}">
    @if($bagsCount > 1)
        <div class="ms-bag-label">SAC {{ $bag }}/{{ $bagsCount }}</div>
    @endif

    <div class="ms-header">
        @if(!empty($appSettings['logo_url']))
            <img src="{{ $appSettings['logo_url'] }}" alt="Logo" class="ms-logo">
        @else
            <span class="ms-logo-text">Wassili Route</span>
        @endif
        <div class="ms-manifest-no">{{ $manifest->number }}</div>
    </div>

    <div class="ms-codes">
        @if($qrSvg)
            <div class="ms-qr">{!! $qrSvg !!}</div>
        @endif

        <div class="ms-barcode">
            @if($barcodeHtml)
                {!! $barcodeHtml !!}
            @else
                <div style="font-size:16px;font-weight:900;letter-spacing:.1em;padding:8px 14px;border:1px solid #222">{{ $manifest->number }}</div>
            @endif
            <div class="ms-barcode-code">{{ $manifest->number }}</div>
        </div>
    </div>

    <div class="ms-transfer-label">{{ strtoupper($transferLabel) }}</div>

    <div class="ms-route">
        <small>Trajet</small>
        <strong>{{ $routeLabel }}</strong>
    </div>

    <div class="ms-info-grid">
        <div class="ms-info-cell">
            <small>Destination finale</small>
            <strong>{{ $manifest->destination_name }}</strong>
        </div>
        <div class="ms-info-cell">
            <small>Transit hub</small>
            <strong>{{ $hubCity }}</strong>
        </div>
        <div class="ms-info-cell">
            <small>Date du lot</small>
            <strong>{{ optional($manifest->manifest_date)->format('d/m/Y') }}</strong>
        </div>
        <div class="ms-info-cell">
            <small>Total colis</small>
            {{-- Laissé vide pour inscription manuelle au stylo --}}
            <strong style="display:block;min-height:22px;border-bottom:2px solid #111;min-width:60px">
                {{ $manifest->orders->count() ?: '' }}
            </strong>
        </div>
        <div class="ms-info-cell">
            <small>Nombre de sacs</small>
            <strong>{{ $bagsCount }} sac(s)</strong>
        </div>
        @if($bagsCount > 1)
            <div class="ms-info-cell">
                <small>Sac imprime</small>
                <strong>{{ $bag }} / {{ $bagsCount }}</strong>
            </div>
        @endif
       
    </div>

    @if($manifest->orders->count())
        <div class="ms-orders">
            <div class="ms-orders-title">Colis du manifeste</div>
            <div class="ms-orders-list">
                @foreach($manifest->orders->take(24) as $order)
                    <span>#{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</span>
                @endforeach
                @if($manifest->orders->count() > 24)
                    <span>+{{ $manifest->orders->count() - 24 }} autres</span>
                @endif
            </div>
        </div>
    @endif

    <div class="ms-footer">
        <span>Imprime le: {{ now()->format('d/m/Y H:i') }}</span>
        <span>{{ $appSettings['company_name'] ?? 'Wassili Route' }}</span>
    </div>
</div>
@endfor

</body>
</html>
