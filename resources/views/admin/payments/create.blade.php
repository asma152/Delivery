@extends('layouts.admin')

@section('title', 'Ouvrir une operation paiement')

@section('content')
<style>
.pay-create{display:grid;gap:16px}
.pay-top{display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap}
.pay-top h1{font-size:28px;font-weight:950;color:var(--ink);letter-spacing:-.04em}
.pay-top p{color:var(--muted);font-weight:700}
.shipper-box{display:grid;gap:6px;min-width:260px}
.shipper-box label,.pay-notes label{font-weight:850;color:var(--ink)}
.pay-select,.pay-search,.pay-notes textarea{border:1px solid #dfe7f1;border-radius:12px;background:#fff}
.pay-select,.pay-search{height:40px;padding:0 12px}
.pay-summary,.pay-table-card{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 14px 34px rgba(15,23,42,.05)}
.pay-summary{padding:16px;display:grid;gap:16px}
.pay-summary-head{display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap}
.pay-summary-head strong{font-size:14px;color:var(--ink)}
.pay-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.pay-kpi span{display:block;color:var(--muted);font-size:12px;font-weight:700}
.pay-kpi strong{display:block;margin-top:6px;font-size:15px;font-weight:950}
.green{color:#059669}.blue{color:#2563eb}.orange{color:#ea580c}.purple{color:#7c3aed}
.pay-soft-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}
.pay-soft{border:1px solid #c7d2fe;background:#eef2ff;border-radius:14px;padding:14px;color:#3730a3}
.pay-soft strong{display:block;font-size:16px;margin-top:8px}
.pay-soft.info{border-color:#bbf7d0;background:#ecfdf3;color:#166534}
.pay-section-head{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}
.pay-section-head h2{font-size:20px;font-weight:950;color:var(--ink)}
.pay-pill{background:#f1f5f9;border-radius:999px;padding:8px 12px;font-weight:850;font-size:12px}
.pay-table-toolbar{padding:14px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
.pay-table-wrap{overflow:auto;max-height:410px}
.pay-table{width:100%;min-width:1050px;border-collapse:collapse}
.pay-table th{padding:12px;background:#f8fafc;border-bottom:1px solid var(--line);text-align:left;font-size:12px;white-space:nowrap}
.pay-table td{padding:12px;border-bottom:1px solid #edf2f7;font-size:12px;vertical-align:middle}
.pay-badge{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:5px 10px;font-weight:850;font-size:11px;border:1px solid #bbf7d0;background:#ecfdf3;color:#16a34a}
.pay-badge.pending{border-color:#c7d2fe;background:#eef2ff;color:#3730a3}
.client strong{display:block}.client span{display:block;color:var(--muted);font-size:11px}
.pay-notes{padding:16px;border-top:1px solid #edf2f7;display:grid;gap:8px}
.pay-notes textarea{min-height:92px;padding:12px 14px;resize:vertical}
.pay-fixed{position:sticky;bottom:0;background:rgba(255,255,255,.92);backdrop-filter:blur(10px);border-top:1px solid var(--line);padding:12px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center}
.pay-btn{min-height:42px;padding:0 18px;border-radius:12px;border:1px solid var(--line);background:#fff;color:var(--ink);font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.pay-btn.primary{background:var(--ink);color:#fff;border-color:var(--ink)}
.pay-footer-actions{display:flex;gap:10px;flex-wrap:wrap}
.pay-empty{text-align:center;padding:80px 20px;color:var(--muted);font-size:16px;font-weight:800}
@media(max-width:900px){.pay-kpis,.pay-soft-grid{grid-template-columns:1fr}.pay-fixed{justify-content:flex-end}}
</style>

<div class="pay-create">
    <div class="pay-top">
        <div>
            <h1>Ouvrir une operation paiement</h1>
            <p>Selectionnez un expediteur puis les commandes livrees a placer en attente de paiement.</p>
        </div>

        <form class="shipper-box" method="GET" action="{{ route('admin.payments.create') }}">
            <label>Expediteur</label>
            <select class="pay-select" name="shipper_id" onchange="this.form.submit()">
                <option value="">Selectionner un expediteur</option>
                @foreach($shippers as $shipper)
                    <option value="{{ $shipper->id }}" @selected((int) $selectedShipperId === (int) $shipper->id)>
                        {{ $shipper->name }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    @if(!$selectedShipperId)
        <div class="pay-empty">
            <i class="ti ti-info-circle" style="font-size:44px"></i>
            <div>Veuillez selectionner un expediteur pour voir les commandes eligibles.</div>
        </div>
    @else
        <form method="POST" action="{{ route('admin.payments.store') }}" id="paymentCreateForm">
            @csrf
            <input type="hidden" name="shipper_id" value="{{ $selectedShipperId }}">

            <div class="pay-summary">
                <div class="pay-summary-head">
                    <strong>Resume du paiement</strong>
                    <span class="pay-pill" id="selectedOrdersPill">{{ $orders->count() }} selectionnee(s)</span>
                </div>

                <div class="pay-kpis">
                    <div class="pay-kpi"><span>Montant total</span><strong class="green">{{ number_format($summary['total_amount'], 2) }} DT</strong></div>
                    <div class="pay-kpi"><span>Frais de livraison</span><strong class="blue">{{ number_format($summary['delivery_fees'], 2) }} DT</strong></div>
                    <div class="pay-kpi"><span>Retenue a la source</span><strong class="orange">{{ number_format($summary['source_withholding'], 2) }} DT</strong></div>
                    <div class="pay-kpi"><span>A payer expediteur</span><strong class="purple">{{ number_format($summary['shipper_payment'], 2) }} DT</strong></div>
                </div>

                <div class="pay-soft-grid">
                    <div class="pay-soft">
                        Operation ouverte
                        <strong>Les commandes passent en attente</strong>
                        <span>Elles ne seront marquees payees qu au moment de la confirmation finale.</span>
                    </div>
                    <div class="pay-soft info">
                        Verification terrain
                        <strong>{{ number_format($orders->count(), 0, ',', ' ') }} commande(s) prêtes</strong>
                        <span>Imprimez, controlez puis confirmez le paiement depuis la fiche operation.</span>
                    </div>
                </div>
            </div>

            <div class="pay-section-head" style="margin-top:16px">
                <h2>Selectionner les commandes</h2>
                <span class="pay-pill" id="visibleOrdersPill">{{ $orders->count() }} sur {{ $orders->count() }} visible(s)</span>
            </div>

            <div class="pay-table-card">
                <div class="pay-table-toolbar">
                    <input class="pay-search" id="paymentSearch" placeholder="Rechercher les commandes...">
                    <button type="button" class="pay-btn" id="toggleAllOrders">
                        Tout selectionner
                    </button>
                </div>

                <div class="pay-table-wrap">
                    <table class="pay-table" id="paymentOrdersTable">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="masterPaymentCheck" checked></th>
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
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td><input class="order-check" type="checkbox" name="order_ids[]" value="{{ $order->id }}" checked></td>
                                <td><strong>#{{ $order->id }}</strong></td>
                                <td><div class="client"><strong>{{ $order->client_name }}</strong><span>{{ $order->phone }}</span></div></td>
                                <td><span class="pay-badge">{{ $order->order_status }}</span></td>
                                <td>{{ $order->sub_status ?: '-' }}</td>
                                <td>{{ $order->content ?: '-' }}</td>
                                <td>{{ $order->private_note ?: '-' }}</td>
                                <td><span class="pay-badge pending">{{ $order->payment_status }}</span></td>
                                <td><strong>{{ number_format((float) $order->total, 2) }} DT</strong></td>
                                <td>{{ $order->city ?: '-' }}</td>
                                <td>{{ $order->current_depot ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="pay-empty">Aucune commande eligible.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="pay-notes">
                    <label for="paymentNotes">Notes operationnelles</label>
                    <textarea name="notes" id="paymentNotes" placeholder="Reference virement, lot, remarque comptable, point de controle...">{{ old('notes') }}</textarea>
                </div>

                <div class="pay-fixed">
                    <div class="pay-pill" id="checkedOrdersCounter">{{ $orders->count() }} commande(s) cochee(s)</div>
                    <div class="pay-footer-actions">
                        <a class="pay-btn" href="{{ route('admin.payments.index') }}">Annuler</a>
                        <button class="pay-btn primary" @disabled($orders->isEmpty())>
                            <i class="ti ti-plus"></i> Ouvrir l operation paiement
                        </button>
                    </div>
                </div>
            </div>
        </form>
    @endif
</div>

<script>
const paymentSearchInput = document.getElementById('paymentSearch');
const paymentRows = Array.from(document.querySelectorAll('#paymentOrdersTable tbody tr'));
const paymentChecks = Array.from(document.querySelectorAll('.order-check'));
const masterPaymentCheck = document.getElementById('masterPaymentCheck');
const checkedOrdersCounter = document.getElementById('checkedOrdersCounter');
const selectedOrdersPill = document.getElementById('selectedOrdersPill');
const visibleOrdersPill = document.getElementById('visibleOrdersPill');
const toggleAllOrdersButton = document.getElementById('toggleAllOrders');

const updatePaymentCounters = () => {
    const checkedCount = paymentChecks.filter((checkbox) => checkbox.checked).length;
    const visibleCount = paymentRows.filter((row) => row.style.display !== 'none').length;

    if (checkedOrdersCounter) {
        checkedOrdersCounter.textContent = `${checkedCount} commande(s) cochee(s)`;
    }

    if (selectedOrdersPill) {
        selectedOrdersPill.textContent = `${checkedCount} selectionnee(s)`;
    }

    if (visibleOrdersPill) {
        visibleOrdersPill.textContent = `${visibleCount} sur ${paymentRows.length} visible(s)`;
    }

    if (masterPaymentCheck) {
        masterPaymentCheck.checked = paymentChecks.length > 0 && paymentChecks.every((checkbox) => checkbox.checked);
    }

    if (toggleAllOrdersButton) {
        toggleAllOrdersButton.textContent = checkedCount === paymentChecks.length && paymentChecks.length > 0
            ? 'Tout deselectionner'
            : 'Tout selectionner';
    }
};

paymentSearchInput?.addEventListener('input', function () {
    const value = this.value.toLowerCase();

    paymentRows.forEach((row) => {
        row.style.display = row.innerText.toLowerCase().includes(value) ? '' : 'none';
    });

    updatePaymentCounters();
});

masterPaymentCheck?.addEventListener('change', function () {
    paymentChecks.forEach((checkbox) => {
        checkbox.checked = this.checked;
    });

    updatePaymentCounters();
});

toggleAllOrdersButton?.addEventListener('click', () => {
    const shouldCheckAll = paymentChecks.some((checkbox) => !checkbox.checked);

    paymentChecks.forEach((checkbox) => {
        checkbox.checked = shouldCheckAll;
    });

    updatePaymentCounters();
});

paymentChecks.forEach((checkbox) => {
    checkbox.addEventListener('change', updatePaymentCounters);
});

updatePaymentCounters();
</script>
@endsection
