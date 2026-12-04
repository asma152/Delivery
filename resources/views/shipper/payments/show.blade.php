@extends('layouts.shipper')

@section('title', 'Lot #'.str_pad($operation->id, 4, '0', STR_PAD_LEFT))
@section('page-title', 'Finance / Paiement')
@section('page-subtitle', 'Données réelles du lot #'.str_pad($operation->id, 4, '0', STR_PAD_LEFT).' synchronisées avec le module Finance')

@push('styles')
<style>
.pay-real-page{display:grid;gap:18px}
.pay-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.pay-btn{min-height:38px;padding:0 16px;border-radius:11px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;gap:7px;text-decoration:none;font-family:inherit}
.pay-btn:hover{background:#f8fafc}
.pay-btn.primary{background:#2e2161;color:#fff;border-color:#2e2161}
.pay-btn.primary:hover{background:#1a1040}
.pay-status{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;font-size:11px;font-weight:900}
.pay-status.open{background:#fff7ed;color:#c2410c}
.pay-status.closed{background:#ecfdf5;color:#047857}
.pay-status.accepted{background:#eef2ff;color:#4338ca}
.pay-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.pay-kpi{background:#fff;border:1px solid #e8edf5;border-radius:18px;padding:18px;box-shadow:0 2px 10px rgba(15,23,42,.04)}
.pay-kpi span{display:block;font-size:10px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em}
.pay-kpi strong{display:block;margin-top:8px;font-size:24px;font-weight:950;color:#1e293b}
.pay-kpi small{font-size:12px;color:#64748b;font-weight:800}
.pay-kpi.net strong{color:#16a34a}
.pay-kpi.fees strong{color:#dc2626}
.pay-box{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,.04)}
.pay-box-head{padding:16px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px}
.pay-box-head h3{font-size:15px;font-weight:900;color:#1e293b;margin:0}
.pay-table{width:100%;border-collapse:collapse;font-size:12px}
.pay-table th{padding:10px 14px;text-align:left;font-size:10px;font-weight:900;color:#94a3b8;background:#f8fafc;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap}
.pay-table td{padding:12px 14px;border-top:1px solid #f8fafc;color:#334155;vertical-align:middle}
.pay-table tr:hover td{background:#fafafe}
.pay-amount{font-weight:950;color:#1e293b;white-space:nowrap}
.pay-net{font-weight:950;color:#16a34a;white-space:nowrap}
.pay-fee{font-weight:900;color:#dc2626;white-space:nowrap}
.pay-note{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;border-radius:14px;padding:14px 16px;font-size:12px;font-weight:800}
@media(max-width:900px){.pay-kpis{grid-template-columns:repeat(2,1fr)}.pay-table{min-width:760px}.pay-box{overflow-x:auto}}
@media(max-width:520px){.pay-kpis{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    $op = $operation;
    $summary = method_exists($op, 'financialSummary')
        ? $op->financialSummary($shipper ?? auth()->user())
        : [
            'orders_count' => $op->orders_count ?? $op->orders->count(),
            'total_amount' => (float) $op->total_amount,
            'delivery_fees' => (float) $op->delivery_fees,
            'return_fees' => (float) $op->return_fees,
            'source_withholding' => (float) $op->source_withholding,
            'extra_fee' => (float) (($shipper ?? auth()->user())->shipper_extra_fee ?? 0),
            'stamp_fee' => 0.000,
            'total_fees' => (float) $op->delivery_fees + (float) $op->return_fees + (float) $op->source_withholding,
            'shipper_payment' => (float) $op->shipper_payment,
        ];

    $fmt = fn($v) => number_format((float) $v, 3, ',', ' ');
    $statusLabel = match($op->status) {
        'closed' => 'Clôturé',
        'open' => 'Ouvert',
        default => ucfirst((string) $op->status),
    };
@endphp

<div class="pay-real-page">
    <div class="pay-actions">
        <a href="{{ route('shipper.payments.index') }}" class="pay-btn">
            <i class="ti ti-arrow-left"></i> Retour finance
        </a>

        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <span class="pay-status {{ $op->status === 'closed' ? 'closed' : 'open' }}">
                <i class="ti ti-{{ $op->status === 'closed' ? 'lock' : 'lock-open' }}"></i>
                {{ $statusLabel }}
            </span>

            @if($op->shipper_accepted_at)
                <span class="pay-status accepted">
                    <i class="ti ti-check"></i>
                    Accepté le {{ $op->shipper_accepted_at->format('d/m/Y H:i') }}
                </span>
            @endif

            @if($op->status === 'open' && !$op->shipper_accepted_at)
                <form method="POST" action="{{ route('shipper.payments.accept', $op) }}" onsubmit="return confirm('Accepter ce lot paiement ?')">
                    @csrf
                    <button type="submit" class="pay-btn primary"><i class="ti ti-check"></i> Accepter le lot</button>
                </form>
            @endif

            <a href="{{ route('shipper.payments.print', $op) }}" target="_blank" class="pay-btn">
                <i class="ti ti-printer"></i> Imprimer
            </a>
        </div>
    </div>

    <div class="pay-note">
        <i class="ti ti-info-circle"></i>
        Cette page affiche les mêmes montants que le module Finance/Admin. Les totaux viennent du lot de paiement et de la table pivot des commandes.
    </div>

    <div class="pay-kpis">
        <div class="pay-kpi">
            <span>Commandes</span>
            <strong>{{ number_format((int) $summary['orders_count'], 0, ',', ' ') }}</strong>
            <small>dans ce lot</small>
        </div>
        <div class="pay-kpi">
            <span>COD brut réel</span>
            <strong>{{ $fmt($summary['total_amount']) }} <small>DT</small></strong>
            <small>total colis livrés</small>
        </div>
        <div class="pay-kpi fees">
            <span>Total frais</span>
            <strong>-{{ $fmt($summary['total_fees']) }} <small>DT</small></strong>
            <small>livraison + retour + retenue + annexes</small>
        </div>
        <div class="pay-kpi net">
            <span>Net à recevoir</span>
            <strong>{{ $fmt(max(0, $summary['shipper_payment'])) }} <small>DT</small></strong>
            <small>montant réel finance</small>
        </div>
    </div>

    <div class="pay-box">
        <div class="pay-box-head">
            <h3><i class="ti ti-calculator"></i> Détail financier</h3>
        </div>
        <table class="pay-table">
            <tbody>
                <tr>
                    <td>COD brut</td>
                    <td class="pay-amount">{{ $fmt($summary['total_amount']) }} DT</td>
                </tr>
                <tr>
                    <td>Frais livraison</td>
                    <td class="pay-fee">-{{ $fmt($summary['delivery_fees']) }} DT</td>
                </tr>
                <tr>
                    <td>Frais retour</td>
                    <td class="pay-fee">-{{ $fmt($summary['return_fees']) }} DT</td>
                </tr>
                <tr>
                    <td>Retenue / taxe expéditeur</td>
                    <td class="pay-fee">-{{ $fmt($summary['source_withholding']) }} DT</td>
                </tr>
                <tr>
                    <td>Services annexes</td>
                    <td class="pay-fee">-{{ $fmt($summary['extra_fee']) }} DT</td>
                </tr>
                <tr>
                    <td>Timbre fiscal</td>
                    <td class="pay-fee">-{{ $fmt($summary['stamp_fee']) }} DT</td>
                </tr>
                <tr>
                    <td><strong>Montant net à recevoir</strong></td>
                    <td class="pay-net">{{ $fmt(max(0, $summary['shipper_payment'])) }} DT</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="pay-box">
        <div class="pay-box-head">
            <h3><i class="ti ti-list-details"></i> Commandes du lot</h3>
        </div>
        <table class="pay-table">
            <thead>
                <tr>
                    <th>Réf.</th>
                    <th>Client</th>
                    <th>Ville</th>
                    <th>Statut</th>
                    <th>Brut</th>
                    <th>Frais</th>
                    <th>Net</th>
                </tr>
            </thead>
            <tbody>
                @forelse($op->orders as $order)
                    @php
                        $amount = (float) ($order->pivot?->amount ?? $order->total);
                        $delivery = (float) ($order->pivot?->delivery_fee ?? 0);
                        $return = (float) ($order->pivot?->return_fee ?? 0);
                        $source = (float) ($order->pivot?->source_withholding ?? 0);
                        $net = (float) ($order->pivot?->net_amount ?? ($amount - $delivery - $return - $source));
                    @endphp
                    <tr>
                        <td><strong>#{{ $order->external_barcode ?: str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</strong></td>
                        <td>{{ $order->client_name }}</td>
                        <td>{{ $order->city }}</td>
                        <td>{{ $order->order_status }}</td>
                        <td class="pay-amount">{{ $fmt($amount) }} DT</td>
                        <td class="pay-fee">-{{ $fmt($delivery + $return + $source) }} DT</td>
                        <td class="pay-net">{{ $fmt($net) }} DT</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:#94a3b8;font-weight:800;padding:28px">Aucune commande dans ce lot.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
