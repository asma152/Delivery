@extends('layouts.admin')

@section('title', 'Paiement #' . $operation->id)

@php
    $isOpen = $operation->status === 'open';
@endphp

@section('content')
<style>
.pay-show-page{display:grid;gap:16px;max-width:100%;overflow:hidden}
.pay-show-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap}
.pay-show-title h1{font-size:26px;font-weight:950;color:var(--ink);letter-spacing:-.04em;line-height:1.1}
.pay-show-title p{color:var(--muted);font-size:13px;font-weight:700;margin-top:4px}
.pay-show-actions{display:flex;gap:8px;flex-wrap:wrap}
.pay-btn{min-height:38px;padding:0 14px;border-radius:12px;border:1px solid var(--line);background:#fff;color:var(--ink);font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.pay-btn.dark{background:var(--ink);color:#fff;border-color:var(--ink)}
.pay-btn.success{background:#166534;color:#fff;border-color:#166534}
.pay-btn.warning{background:#3730a3;color:#fff;border-color:#3730a3}
.pay-summary-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.pay-summary-card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px;box-shadow:0 14px 32px rgba(15,23,42,.05)}
.pay-summary-card span{display:block;color:var(--muted);font-size:12px;font-weight:800}
.pay-summary-card strong{display:block;margin-top:8px;font-size:20px;font-weight:950;color:var(--ink)}
.pay-summary-card.green strong{color:#059669}
.pay-summary-card.purple strong{color:#7c3aed}
.pay-summary-card.orange strong{color:#ea580c}
.pay-status-pill{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;font-size:12px;font-weight:900;border:1px solid #c7d2fe;background:#eef2ff;color:#3730a3}
.pay-status-pill.closed{border-color:#bbf7d0;background:#ecfdf3;color:#166534}
.pay-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px;align-items:start}
.pay-box{min-width:0;background:#fff;border:1px solid var(--line);border-radius:20px;box-shadow:0 14px 34px rgba(15,23,42,.05);overflow:hidden}
.pay-box-head{padding:16px 18px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.pay-box-head h2{font-size:17px;font-weight:950;color:var(--ink)}
.pay-box-head p{margin-top:4px;color:var(--muted);font-size:12px;font-weight:700}
.pay-pill{display:inline-flex;align-items:center;justify-content:center;background:#f8fafc;border:1px solid #dfe7f1;border-radius:999px;padding:7px 12px;font-size:12px;font-weight:900;white-space:nowrap}
.pay-info{margin:0 18px;padding:12px 14px;border-radius:14px;background:#f8fafc;color:#475569;font-size:12px;font-weight:800}
.pay-info.notes{background:#fff7ed;color:#9a3412}
.pay-tools{padding:14px 18px;display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap}
.pay-search{height:36px;width:min(100%,270px);border:1px solid #dfe7f1;border-radius:11px;padding:0 12px;background:#fff;font-weight:700}
.pay-table-wrap{margin:0 18px 18px;border:1px solid #edf2f7;border-radius:14px;overflow:auto;max-height:360px}
.pay-table{width:100%;min-width:760px;border-collapse:collapse}
.pay-table th{position:sticky;top:0;z-index:1;background:#fff;padding:12px;border-bottom:1px solid var(--line);text-align:left;font-size:11px;font-weight:950;white-space:nowrap}
.pay-table td{padding:13px 12px;border-bottom:1px solid #edf2f7;font-size:12px;vertical-align:middle}
.pay-table tr:last-child td{border-bottom:0}
.client strong{display:block;color:var(--ink);font-weight:950}
.client span{display:block;color:var(--muted);font-size:11px;margin-top:2px}
.amount{font-weight:950;white-space:nowrap}
.badge{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:5px 10px;font-size:11px;font-weight:900;border:1px solid #bbf7d0;background:#ecfdf3;color:#16a34a}
.badge.pending{border-color:#c7d2fe;background:#eef2ff;color:#3730a3}
.empty-cell{text-align:center;padding:70px 20px!important;color:var(--muted);font-weight:900}
@media(max-width:1200px){.pay-layout{grid-template-columns:1fr}.pay-summary-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:700px){.pay-summary-grid{grid-template-columns:1fr}.pay-show-head{display:grid}.pay-show-actions{width:100%}.pay-btn{flex:1;justify-content:center}}
</style>

<div class="pay-show-page">
    <div class="pay-show-head">
        <div class="pay-show-title">
            <h1>Operation paiement #{{ $operation->id }}</h1>
            <p>{{ $isOpen ? 'Le lot est ouvert: les commandes sont en attente jusqu a validation finale.' : 'Le lot est confirme: les commandes sont marquees comme payees.' }}</p>
        </div>

        <div class="pay-show-actions">
            <span class="pay-status-pill {{ $isOpen ? '' : 'closed' }}">
                <i class="ti {{ $isOpen ? 'ti-clock-hour-4' : 'ti-circle-check' }}"></i>
                {{ $isOpen ? 'Ouvert' : 'Confirme' }}
            </span>
            <a class="pay-btn" href="{{ route('admin.payments.index') }}">
                <i class="ti ti-arrow-left"></i> Retour
            </a>
            <a class="pay-btn" href="{{ route('admin.payments.print', $operation) }}" target="_blank">
                <i class="ti ti-printer"></i> Imprimer
            </a>
            <form method="POST" action="{{ route('admin.payments.export', $operation) }}">
                @csrf
                <button class="pay-btn dark">
                    <i class="ti ti-file-export"></i> Exporter
                </button>
            </form>
            @if($isOpen)
                <form method="POST" action="{{ route('admin.payments.close', $operation) }}" onsubmit="return confirm('Confirmer et fermer cette operation paiement ?');">
                    @csrf
                    <button class="pay-btn success">
                        <i class="ti ti-checks"></i> Confirmer le paiement
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.payments.reopen', $operation) }}" onsubmit="return confirm('Rouvrir cette operation paiement ?');">
                    @csrf
                    <button class="pay-btn warning">
                        <i class="ti ti-refresh"></i> Rouvrir
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="pay-summary-grid">
        <div class="pay-summary-card orange">
            <span>Total brut</span>
            <strong>{{ number_format((float) $operation->total_amount, 2) }} DT</strong>
        </div>
        <div class="pay-summary-card purple">
            <span>Net total</span>
            <strong>{{ number_format((float) $operation->shipper_payment, 2) }} DT</strong>
        </div>
    </div>

    @if($operation->notes)
        <div class="pay-info notes">
            Notes: {{ $operation->notes }}
        </div>
    @endif

    <div class="pay-layout">
        <section class="pay-box">
            <div class="pay-box-head">
                <div>
                    <h2>Commandes en attente</h2>
                    <p>Total : {{ number_format((float) $pendingOrders->sum('total'), 2) }} DT</p>
                </div>
                <span class="pay-pill">{{ $pendingOrders->count() }} commandes</span>
            </div>

            <div class="pay-info">
                Ces commandes sont reservees dans cette operation et attendent encore la confirmation finale du paiement.
            </div>

            <div class="pay-tools">
                <input class="pay-search" data-filter="pendingTable" placeholder="Rechercher les commandes en attente...">
            </div>

            <div class="pay-table-wrap">
                <table class="pay-table" id="pendingTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th>Sous-statut</th>
                            <th>Contenu</th>
                            <th>Note privee</th>
                            <th>Paiement</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($pendingOrders as $order)
                        <tr>
                            <td><strong>#{{ $order->id }}</strong></td>
                            <td><div class="client"><strong>{{ $order->client_name }}</strong><span>{{ $order->phone }}</span></div></td>
                            <td><span class="badge">{{ $order->order_status }}</span></td>
                            <td>{{ $order->sub_status ?: '-' }}</td>
                            <td>{{ $order->content ?: '-' }}</td>
                            <td>{{ $order->private_note ?: '-' }}</td>
                            <td><span class="badge pending">{{ $order->payment_status }}</span></td>
                            <td class="amount">{{ number_format((float) $order->total, 2) }} DT</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-cell">Aucune commande en attente.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="pay-box">
            <div class="pay-box-head">
                <div>
                    <h2>Commandes confirmees</h2>
                    <p>Total : {{ number_format((float) $paidOrders->sum('total'), 2) }} DT</p>
                </div>
                <span class="pay-pill">{{ $paidOrders->count() }} commandes</span>
            </div>

            <div class="pay-info">
                Ces commandes ont ete validees comme payees au moment de la fermeture de l operation.
            </div>

            <div class="pay-tools">
                <input class="pay-search" data-filter="paidTable" placeholder="Rechercher les commandes confirmees...">
            </div>

            <div class="pay-table-wrap">
                <table class="pay-table" id="paidTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th>Sous-statut</th>
                            <th>Contenu</th>
                            <th>Note privee</th>
                            <th>Paiement</th>
                            <th>Total</th>
                            <th>Ville</th>
                            <th>Depot</th>
                            <th>Codes-barres</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($paidOrders as $order)
                        <tr>
                            <td><strong>#{{ $order->id }}</strong></td>
                            <td><div class="client"><strong>{{ $order->client_name }}</strong><span>{{ $order->phone }}</span></div></td>
                            <td><span class="badge">{{ $order->order_status }}</span></td>
                            <td>{{ $order->sub_status ?: '-' }}</td>
                            <td>{{ $order->content ?: '-' }}</td>
                            <td>{{ $order->private_note ?: '-' }}</td>
                            <td><span class="badge">{{ $order->payment_status }}</span></td>
                            <td class="amount">{{ number_format((float) $order->total, 2) }} DT</td>
                            <td>{{ $order->city ?: '-' }}</td>
                            <td>{{ $order->current_depot ?: '-' }}</td>
                            <td>{{ $order->external_barcode ?: $order->integration_barcode ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="empty-cell">Aucune commande confirmee.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script>
document.querySelectorAll('.pay-search').forEach((input) => {
    input.addEventListener('input', function () {
        const table = document.getElementById(this.dataset.filter);
        const value = this.value.toLowerCase();

        table?.querySelectorAll('tbody tr').forEach((row) => {
            row.style.display = row.innerText.toLowerCase().includes(value) ? '' : 'none';
        });
    });
});
</script>
@endsection
