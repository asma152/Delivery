<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de livraison</title>
    <style>
        *{box-sizing:border-box}
        @page{size:A4;margin:10mm}
        body{margin:0;background:#f4f4f5;color:#111827;font-family:Arial,Helvetica,sans-serif;font-size:11px}
        .print-stage{padding:22px 0}
        .sheet{width:210mm;min-height:297mm;margin:0 auto 18px;background:#fff;box-shadow:0 16px 38px rgba(15,23,42,.12);padding:18mm 14mm;page-break-after:always}
        .sheet:last-child{page-break-after:auto}
        .header{display:grid;grid-template-columns:minmax(0,1fr) minmax(220px,auto);gap:14px;align-items:start}
        .brand{display:flex;align-items:flex-start;gap:18px}
        .brand img{width:130px;height:auto;object-fit:contain}
        .brand-copy{display:grid;gap:4px;padding-top:4px}
        .brand-copy small,.meta small{color:#6b7280;font-size:10px;font-weight:700}
        .brand-copy strong{font-size:15px;font-weight:900}
        .meta{display:grid;gap:5px;text-align:right;font-size:11px;font-weight:700}
        .hero-box{margin-top:18px;padding:14px 16px;border:2px solid #111827;border-radius:12px;display:grid;grid-template-columns:minmax(0,1fr) auto minmax(92px,auto);gap:18px;align-items:center}
        .barcode-panel{display:grid;justify-items:start;gap:4px}
        .barcode-svg svg{width:100%;max-width:270px;height:auto;display:block}
        .barcode-caption{color:#6b7280;font-size:10px;font-weight:800;letter-spacing:.04em}
        .hero-city{font-size:23px;font-weight:900;text-align:center;letter-spacing:-.02em}
        .qr-box{width:92px;height:92px;display:grid;place-items:center}
        .qr-box svg{width:92px;height:92px;display:block}
        .title-box{margin-top:14px;padding:10px 14px;border:2px solid #111827;border-radius:10px;text-align:center;font-size:16px;font-weight:900}
        .info-grid{margin-top:14px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .info-card{border:2px solid #111827;border-radius:10px;padding:12px;display:grid;gap:8px;min-height:92px}
        .kv{display:grid;grid-template-columns:92px 1fr;gap:8px;font-size:11px;font-weight:700}
        .kv strong{font-weight:900}
        .instructions{margin-top:16px;border:2px solid #111827;border-radius:10px;overflow:hidden}
        .instructions-title{padding:10px 12px;border-bottom:2px solid #111827;text-align:center;font-size:14px;font-weight:900}
        .instructions-body{padding:12px;display:grid;gap:10px}
        .instructions-note{border:1px solid #6b7280;border-radius:8px;padding:10px;font-size:11px;font-weight:700;line-height:1.5}
        .footer-barcode{margin-top:14px;display:grid;justify-items:center;gap:4px}
        .footer-barcode svg{width:240px;height:auto}
        .footer-caption{color:#6b7280;font-size:10px;font-weight:800}
        .fragile-flag{margin-top:10px;font-size:34px;font-weight:900;letter-spacing:.18em;color:#dc2626;text-transform:uppercase}
        .footer-meta{margin-top:16px;display:flex;justify-content:space-between;gap:12px;color:#6b7280;font-size:10px;font-weight:700}
        @media print{
            body{background:#fff}
            .print-stage{padding:0}
            .sheet{box-shadow:none;margin:0;width:auto;min-height:auto}
        }
    </style>
</head>
<body onload="window.print()">
<div class="print-stage">
    @foreach($documents as $document)
        @php
            $order = $document['order'];
            $note = trim((string) ($order->notes ?? ''));
        @endphp

        <div class="sheet">
            <div class="header">
                <div class="brand">
                    <img src="{{ $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png') }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
                    <div class="brand-copy">
                        <small>Document</small>
                        <strong>{{ $appSettings['label_title'] ?? 'BON DE LIVRAISON' }}</strong>
                    </div>
                </div>

                <div class="meta">
                    <div><strong>Date:</strong> {{ optional($order->created_at)->format('d/m/Y') ?: $generatedAt->format('d/m/Y') }}</div>
                    <div><strong>Expediteur:</strong> {{ $document['shipper_name'] }}</div>
                    <div><strong>Adresse:</strong> {{ $document['shipper_address'] }}</div>
                    <div><strong>Telephone:</strong> {{ $document['shipper_phone'] }}</div>
                </div>
            </div>

            <div class="hero-box">
                <div class="barcode-panel">
                    <div class="barcode-svg">{!! $document['barcode_svg'] !!}</div>
                    <div class="barcode-caption">{{ $document['barcode'] }}</div>
                </div>

                <div class="hero-city">{{ $order->city ?: 'Destination' }}</div>

                <div class="qr-box">{!! $document['qr_svg'] !!}</div>
            </div>

            <div class="title-box">
                {{ $appSettings['label_title'] ?? 'BON DE LIVRAISON' }} N&deg; {{ $document['barcode'] }}
            </div>

            <div class="info-grid">
                <div class="info-card">
                    <div class="kv"><strong>Date BLF:</strong><span>{{ optional($order->created_at)->format('d/m/Y') ?: $generatedAt->format('d/m/Y') }}</span></div>
                    <div class="kv"><strong>Destination:</strong><span>{{ $order->city ?: '-' }}{{ $order->locality ? ' / ' . $order->locality : '' }}</span></div>
                    <div class="kv"><strong>Reference:</strong><span>{{ $document['display_id'] }}</span></div>
                    <div class="kv"><strong>Montant:</strong><span>{{ number_format((float) $order->total, 2, '.', ' ') }} DT</span></div>
                </div>

                <div class="info-card">
                    <div class="kv"><strong>Destinataire:</strong><span>{{ $order->client_name ?: '-' }}</span></div>
                    <div class="kv"><strong>Adresse:</strong><span>{{ $order->address ?: '-' }}</span></div>
                    <div class="kv"><strong>Telephone:</strong><span>{{ $order->phone ?: '-' }}</span></div>
                    <div class="kv"><strong>Contenu:</strong><span>{{ $order->content ?: '-' }}</span></div>
                </div>
            </div>

            <div class="instructions">
                <div class="instructions-title">Instructions diverses</div>
                <div class="instructions-body">
                    <div class="instructions-note">
                        <strong>Ouverture colis :</strong> {{ $order->allow_open ? 'Oui' : 'Non' }}
                    </div>

                    @if($note !== '')
                        <div class="instructions-note">{{ $note }}</div>
                    @endif
                </div>
            </div>

            <div class="footer-barcode">
                {!! $document['barcode_footer_svg'] !!}
                <div class="footer-caption">{{ $document['barcode'] }}</div>
                @if($order->fragile)
                    <div class="fragile-flag">FRAGILE</div>
                @endif
            </div>

            <div class="footer-meta">
                <span>{{ $appSettings['label_footer'] ?? 'Wassili Route - Bon genere depuis l admin.' }}</span>
                <span>Edition {{ $generatedAt->format('d/m/Y H:i') }}</span>
            </div>
        </div>
    @endforeach
</div>
</body>
</html>
