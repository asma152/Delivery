@extends('layouts.admin')

@section('title', 'Voir Retour')

@php
    $statusLabel = match ($returnOperation->status) {
        'open' => 'Ouvert',
        'closed' => 'Ferme',
        'received' => 'Recu',
        default => ucfirst((string) $returnOperation->status),
    };
@endphp

@section('content')
<style>
.return-view-page{display:grid;gap:16px}
.return-view-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap}
.return-view-copy{display:grid;gap:8px;max-width:780px}
.return-view-title-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.return-view-title{font-size:28px;font-weight:950;color:var(--ink);letter-spacing:-.04em}
.return-view-subtitle{color:var(--muted);font-size:13px;font-weight:700}
.return-view-actions{display:flex;gap:8px;flex-wrap:wrap}
.return-status{display:inline-flex;align-items:center;justify-content:center;min-height:32px;padding:0 12px;border-radius:999px;font-size:12px;font-weight:900;border:1px solid transparent}
.return-status.open{background:#eef2ff;color:#3730a3;border-color:#c7d2fe}
.return-status.closed{background:#fff7ed;color:#c2410c;border-color:#fed7aa}
.return-status.received{background:#ecfdf3;color:#166534;border-color:#86efac}
.return-inline-meta{display:flex;align-items:center;gap:12px 18px;flex-wrap:wrap;padding:14px 16px;border-radius:18px;border:1px solid var(--line);background:#fff;box-shadow:0 12px 28px rgba(7,20,47,.04)}
.return-inline-meta span{color:#475467;font-size:12px;font-weight:800}
.return-inline-meta strong{color:var(--ink);font-weight:950}
.return-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.return-summary-card{display:grid;gap:8px;min-height:92px;padding:16px;border-radius:18px;border:1px solid var(--line);background:#fff;box-shadow:0 14px 28px rgba(7,20,47,.045)}
.return-summary-card h3{color:#475467;font-size:12px;font-weight:900;text-transform:uppercase;letter-spacing:.04em}
.return-summary-card strong{color:var(--ink);font-size:22px;font-weight:950}
.return-summary-card span{color:var(--muted);font-size:12px;font-weight:750}
.return-section{display:grid;gap:14px;border-radius:24px;border:1px solid var(--line);background:rgba(255,255,255,.94);box-shadow:0 16px 34px rgba(7,20,47,.05)}
.return-section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:18px 18px 0}
.return-section-head h3{color:var(--ink);font-size:20px;font-weight:950}
.return-section-head p{margin-top:4px;color:var(--muted);font-size:13px;font-weight:700}
.return-count-pill{display:inline-flex;align-items:center;justify-content:center;min-height:34px;padding:0 12px;border-radius:999px;background:#eef2ff;color:#3730a3;font-size:12px;font-weight:950}
.return-table-wrap{overflow-x:auto;overflow-y:hidden;padding:0 18px 18px}
.return-table{width:100%;min-width:1100px;border-collapse:collapse}
.return-table th{background:#f8fafc;color:#344054;font-size:10px;font-weight:950;text-transform:uppercase;letter-spacing:.03em;padding:11px 10px;text-align:left;border-top:1px solid #edf2f7;border-bottom:1px solid #edf2f7}
.return-table td{padding:11px 10px;border-bottom:1px solid #edf2f7;vertical-align:top;font-size:11px}
.return-table tbody tr:hover{background:#fbfdff}
.client-cell{display:grid;gap:3px}
.client-cell strong{color:var(--ink);font-size:12px;font-weight:900}
.client-cell span{color:#667085;font-size:10px;font-weight:750}
.mini-badge,.payment-badge{display:inline-flex;align-items:center;justify-content:center;min-height:28px;padding:0 10px;border-radius:999px;font-size:11px;font-weight:900;white-space:nowrap;border:1px solid transparent}
.mini-badge{background:#f8fafc;color:#475467}
.payment-badge.paid{background:#ecfdf3;color:#15803d;border-color:#86efac}
.payment-badge.unpaid{background:#fff1f2;color:#dc2626;border-color:#fecdd3}
.barcode-stack,.date-stack{display:grid;gap:3px}
.barcode-stack span,.date-stack span{color:#667085;font-size:10px;font-weight:750}
.return-empty{margin:0 18px 18px;padding:16px;border-radius:18px;border:1px dashed #d9e2ef;background:#fafcff;color:#64748b;font-size:13px;font-weight:800}
@media(max-width:1200px){.return-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:980px){.return-summary-grid{grid-template-columns:1fr}.return-view-head{display:grid}}
</style>

<div class="return-view-page">
    <div class="return-view-head">
        <div class="return-view-copy">
            <div class="return-view-title-row">
                <h1 class="return-view-title">Operation retour #{{ $returnOperation->id }}</h1>
                <span class="return-status {{ $returnOperation->status }}">{{ $statusLabel }}</span>
            </div>
            <p class="return-view-subtitle">Pilotage detaille de l operation retour avec separation claire entre les commandes encore en traitement et celles deja recues.</p>
        </div>

        <div class="return-view-actions">
            <a href="{{ route('admin.returns.print', $returnOperation) }}" class="action-btn secondary" target="_blank">Imprimer</a>
            @if($returnOperation->status === 'open')
                <form method="POST" action="{{ route('admin.returns.close', $returnOperation) }}" onsubmit="return confirm('Fermer cette operation retour ?');">
                    @csrf
                    <button type="submit" class="action-btn secondary">Fermer</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.returns.reopen', $returnOperation) }}" onsubmit="return confirm('Rouvrir cette operation retour ?');">
                    @csrf
                    <button type="submit" class="action-btn secondary">Rouvrir</button>
                </form>
            @endif
            @if($returnOperation->status !== 'received')
                <form method="POST" action="{{ route('admin.returns.receive', $returnOperation) }}" onsubmit="return confirm('Marquer cette operation comme recue ?');">
                    @csrf
                    <button type="submit" class="action-btn primary">Marquer recue</button>
                </form>
            @endif
            <a href="{{ route('admin.returns.index') }}" class="action-btn primary">Retour a la liste</a>
        </div>
    </div>

    <div class="return-inline-meta">
        <span><strong>Expediteur :</strong> {{ $returnOperation->display_shipper_name }}</span>
        <span><strong>Telephone :</strong> {{ $returnOperation->shipper?->phone ?: '-' }}</span>
        <span><strong>Ouverture :</strong> {{ optional($returnOperation->opened_at)->format('d/m/Y H:i') ?? '-' }}</span>
        <span><strong>Fermeture :</strong> {{ optional($returnOperation->closed_at)->format('d/m/Y H:i') ?? '-' }}</span>
        <span><strong>Reception :</strong> {{ optional($returnOperation->received_at)->format('d/m/Y H:i') ?? '-' }}</span>
    </div>

    @if($returnOperation->notes)
        <div class="return-inline-meta">
            <span><strong>Notes :</strong> {{ $returnOperation->notes }}</span>
        </div>
    @endif

    <section class="return-summary-grid">
        <article class="return-summary-card">
            <h3>Commandes en attente</h3>
            <strong>{{ number_format($summary['unprocessed_count'], 0, ',', ' ') }}</strong>
            <span>{{ number_format((float) $summary['unprocessed_total'], 2, ',', ' ') }} DT</span>
        </article>

        <article class="return-summary-card">
            <h3>Commandes recues</h3>
            <strong>{{ number_format($summary['returned_count'], 0, ',', ' ') }}</strong>
            <span>{{ number_format((float) $summary['returned_total'], 2, ',', ' ') }} DT</span>
        </article>

        <article class="return-summary-card">
            <h3>Total commandes</h3>
            <strong>{{ number_format($summary['all_orders_count'], 0, ',', ' ') }}</strong>
            <span>{{ number_format((float) $summary['all_orders_total'], 2, ',', ' ') }} DT</span>
        </article>

        <article class="return-summary-card">
            <h3>Expediteur</h3>
            <strong>{{ $returnOperation->display_shipper_name }}</strong>
            <span>{{ $returnOperation->shipper?->email ?: 'Email non renseigne' }}</span>
        </article>
    </section>

    <section class="return-section">
        <div class="return-section-head">
            <div>
                <h3>Commandes en attente</h3>
                <p>Commandes encore presentes dans le flux retour et non recues definitivement.</p>
            </div>
            <span class="return-count-pill">{{ number_format($summary['unprocessed_count'], 0, ',', ' ') }} commande(s)</span>
        </div>

        @if($unprocessedOrders->count())
            <div class="return-table-wrap">
                <table class="return-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th>Sous-statut</th>
                            <th>Contenu</th>
                            <th>Note privee</th>
                            <th>Paiement</th>
                            <th>Montant</th>
                            <th>Ville</th>
                            <th>Depot</th>
                            <th>Codes-barres</th>
                            <th>Cree le</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unprocessedOrders as $order)
                            @php
                                $isPaid = in_array($order->payment_status, ['Paye', 'Payé'], true);
                                $barcodes = collect([
                                    $order->external_barcode ? 'Ext: ' . $order->external_barcode : null,
                                    $order->integration_barcode ? 'Int: ' . $order->integration_barcode : null,
                                ])->filter()->values();
                            @endphp
                            <tr>
                                <td>#{{ $order->id }}</td>
                                <td>
                                    <div class="client-cell">
                                        <strong>{{ $order->client_name }}</strong>
                                        <span>{{ $order->phone ?: '-' }}</span>
                                    </div>
                                </td>
                                <td><span class="mini-badge">{{ $order->order_status }}</span></td>
                                <td>{{ $order->sub_status ?: '-' }}</td>
                                <td>{{ $order->content ?: '-' }}</td>
                                <td>{{ $order->private_note ?: '-' }}</td>
                                <td><span class="payment-badge {{ $isPaid ? 'paid' : 'unpaid' }}">{{ $order->payment_status ?: '-' }}</span></td>
                                <td>{{ number_format((float) $order->total, 2, ',', ' ') }} DT</td>
                                <td>
                                    <div class="client-cell">
                                        <strong>{{ $order->city ?: '-' }}</strong>
                                        <span>{{ $order->address ?: '-' }}</span>
                                    </div>
                                </td>
                                <td>{{ $order->current_depot ?: '-' }}</td>
                                <td>
                                    @if($barcodes->isNotEmpty())
                                        <div class="barcode-stack">
                                            @foreach($barcodes as $barcode)
                                                <span>{{ $barcode }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <div class="date-stack">
                                        <strong>{{ optional($order->created_at)->format('d/m/Y') ?: '-' }}</strong>
                                        <span>{{ optional($order->created_at)->format('H:i:s') ?: '-' }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="return-empty">Aucune commande en attente dans cette operation.</div>
        @endif
    </section>

    <section class="return-section">
        <div class="return-section-head">
            <div>
                <h3>Commandes recues</h3>
                <p>Commandes deja recues et finalisees dans cette operation retour.</p>
            </div>
            <span class="return-count-pill">{{ number_format($summary['returned_count'], 0, ',', ' ') }} commande(s)</span>
        </div>

        @if($returnedOrders->count())
            <div class="return-table-wrap">
                <table class="return-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th>Sous-statut</th>
                            <th>Contenu</th>
                            <th>Note privee</th>
                            <th>Paiement</th>
                            <th>Montant</th>
                            <th>Ville</th>
                            <th>Depot</th>
                            <th>Codes-barres</th>
                            <th>Cree le</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($returnedOrders as $order)
                            @php
                                $isPaid = in_array($order->payment_status, ['Paye', 'Payé'], true);
                                $barcodes = collect([
                                    $order->external_barcode ? 'Ext: ' . $order->external_barcode : null,
                                    $order->integration_barcode ? 'Int: ' . $order->integration_barcode : null,
                                ])->filter()->values();
                            @endphp
                            <tr>
                                <td>#{{ $order->id }}</td>
                                <td>
                                    <div class="client-cell">
                                        <strong>{{ $order->client_name }}</strong>
                                        <span>{{ $order->phone ?: '-' }}</span>
                                    </div>
                                </td>
                                <td><span class="mini-badge">{{ $order->order_status }}</span></td>
                                <td>{{ $order->sub_status ?: '-' }}</td>
                                <td>{{ $order->content ?: '-' }}</td>
                                <td>{{ $order->private_note ?: '-' }}</td>
                                <td><span class="payment-badge {{ $isPaid ? 'paid' : 'unpaid' }}">{{ $order->payment_status ?: '-' }}</span></td>
                                <td>{{ number_format((float) $order->total, 2, ',', ' ') }} DT</td>
                                <td>
                                    <div class="client-cell">
                                        <strong>{{ $order->city ?: '-' }}</strong>
                                        <span>{{ $order->address ?: '-' }}</span>
                                    </div>
                                </td>
                                <td>{{ $order->current_depot ?: '-' }}</td>
                                <td>
                                    @if($barcodes->isNotEmpty())
                                        <div class="barcode-stack">
                                            @foreach($barcodes as $barcode)
                                                <span>{{ $barcode }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <div class="date-stack">
                                        <strong>{{ optional($order->created_at)->format('d/m/Y') ?: '-' }}</strong>
                                        <span>{{ optional($order->created_at)->format('H:i:s') ?: '-' }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="return-empty">Aucune commande recue dans cette operation pour le moment.</div>
        @endif
    </section>
</div>
@endsection
