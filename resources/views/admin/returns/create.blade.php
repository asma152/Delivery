@extends('layouts.admin')

@section('title', 'Ouvrir Retour')

@php
    $ordersJson = $availableOrders->map(function ($order) {
        return [
            'id' => (int) $order->id,
            'shipper_id' => (int) $order->shipper_id,
            'shipper_name' => $order->shipper?->name ?? $order->sender ?? 'Expediteur',
            'client_name' => $order->client_name,
            'phone' => $order->phone,
            'city' => $order->city,
            'address' => $order->address,
            'content' => $order->content,
            'notes' => $order->notes,
            'total' => (float) $order->total,
            'package_count' => (int) $order->package_count,
            'order_status' => $order->order_status,
            'external_barcode' => $order->external_barcode,
            'integration_barcode' => $order->integration_barcode,
            'current_depot' => $order->current_depot,
            'created_at' => optional($order->created_at)->format('d/m/Y H:i'),
        ];
    })->values();
@endphp

@section('content')
<style>
    .return-open-page{
        --ret-ink:#07142f;
        --ret-muted:#667085;
        --ret-line:#e6edf5;
        --ret-bg:#f8fafc;
        --ret-purple:#2d007f;
        --ret-purple-soft:#f2edff;
        --ret-orange:#ff7a2f;
        --ret-orange-soft:#fff2e9;
        --ret-green:#16a34a;
        --ret-green-soft:#ecfdf3;
        --ret-red:#dc2626;
        --ret-red-soft:#fff1f2;
        display:grid;
        gap:16px;
        animation:returnOpenFade .42s ease;
    }

    .return-open-page > *{
        min-width:0;
    }

    .return-crumbs{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
        color:#7c8aa5;
        font-size:12px;
        font-weight:800;
    }

    .return-crumbs span:last-child{
        color:var(--ret-ink);
    }

    .return-form{
        display:grid;
        gap:16px;
    }

    .return-head{
        display:grid;
        grid-template-columns:minmax(0, 1fr) minmax(420px, 460px);
        gap:18px;
        align-items:start;
    }

    .return-copy{
        display:grid;
        gap:6px;
    }

    .return-title{
        font-size:30px;
        line-height:1.03;
        font-weight:950;
        color:var(--ret-ink);
        letter-spacing:-.035em;
    }

    .return-subtitle{
        color:var(--ret-muted);
        font-size:14px;
        font-weight:700;
        max-width:760px;
    }

    .return-toolbar{
        display:grid;
        grid-template-columns:minmax(0, 1fr) minmax(0, .92fr);
        gap:10px;
    }

    .return-field{
        display:grid;
        gap:8px;
    }

    .return-field label{
        color:#344054;
        font-size:13px;
        font-weight:850;
    }

    .return-select,
    .return-scan-input,
    .return-textarea{
        width:100%;
        border:1px solid #dfe7f1;
        background:var(--ret-bg);
        border-radius:14px;
        color:var(--ret-ink);
        outline:none;
        transition:border-color .22s ease, box-shadow .22s ease, background-color .22s ease;
    }

    .return-select{
        min-height:44px;
        padding:0 14px;
        font-size:13px;
        font-weight:750;
    }

    .return-scan-input{
        min-height:44px;
        padding:0 14px;
        font-size:14px;
        font-weight:750;
    }

    .return-textarea{
        min-height:92px;
        resize:vertical;
        padding:12px 14px;
        font-size:13px;
        font-weight:750;
    }

    .return-select:focus,
    .return-scan-input:focus,
    .return-textarea:focus{
        border-color:var(--ret-orange);
        background:#fff;
        box-shadow:0 0 0 4px rgba(255,122,47,.10);
    }

    .scan-row{
        display:flex;
        flex-wrap:wrap;
        gap:8px;
        align-items:center;
    }
    .scan-row .return-scan-input{
        flex:1;
        min-width:140px;
        width:auto;
    }

    .scan-btn{
        min-width:104px;
        min-height:44px;
        border:none;
        border-radius:14px;
        background:linear-gradient(135deg,#ff934f,#ff7a2f);
        color:#fff;
        font-size:13px;
        font-weight:900;
        cursor:pointer;
        box-shadow:0 14px 26px rgba(255,122,47,.18);
        transition:transform .2s ease, box-shadow .2s ease;
    }

    .scan-btn:hover{
        transform:translateY(-1px);
        box-shadow:0 18px 30px rgba(255,122,47,.24);
    }

    .return-board{
        display:grid;
        gap:14px;
        padding:18px;
        border-radius:24px;
        background:rgba(255,255,255,.94);
        border:1px solid var(--ret-line);
        box-shadow:0 18px 44px rgba(7,20,47,.055);
    }

    .return-topline{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
    }

    .chip-stack{
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
    }

    .summary-chip{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:30px;
        padding:0 12px;
        border-radius:999px;
        font-size:12px;
        font-weight:900;
        border:1px solid transparent;
        white-space:nowrap;
    }

    .summary-chip.return{
        background:#fff1f2;
        color:#ef4444;
        border-color:#fecdd3;
    }

    .summary-chip.depot{
        background:#eef3ff;
        color:#315efb;
        border-color:#cfdcff;
    }

    .scan-feedback{
        min-height:46px;
        display:flex;
        align-items:center;
        gap:10px;
        padding:0 16px;
        border-radius:16px;
        border:1px solid #e5edf7;
        background:#fbfdff;
        color:#667085;
        font-size:13px;
        font-weight:800;
        transition:all .2s ease;
    }

    .scan-feedback.success{
        background:#ecfdf3;
        border-color:#86efac;
        color:#15803d;
    }

    .scan-feedback.error{
        background:#fff1f2;
        border-color:#fecdd3;
        color:#dc2626;
    }

    .scan-feedback.info{
        background:#f8fafc;
        border-color:#e5edf7;
        color:#52627d;
    }

    .return-stage{
        min-height:250px;
        display:grid;
        gap:12px;
        align-content:start;
        padding:18px;
        border-radius:22px;
        background:linear-gradient(180deg, rgba(248,250,252,.92), rgba(255,255,255,.98));
        border:1px solid #dfe7f1;
    }

    .return-stage-empty{
        min-height:210px;
        display:grid;
        place-items:center;
        text-align:center;
        gap:12px;
        color:#7c8aa5;
        font-size:15px;
        font-weight:700;
    }

    .return-stage-empty .icon{
        width:48px;
        height:48px;
        display:grid;
        place-items:center;
        border-radius:999px;
        border:2px solid #94a3b8;
        color:#64748b;
        font-size:22px;
        font-weight:950;
    }

    .return-stage-empty strong{
        display:block;
        color:var(--ret-ink);
        font-size:18px;
        font-weight:900;
        margin-top:2px;
    }

    .selected-head,
    .available-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
    }

    .selected-head h3,
    .available-head h3{
        color:var(--ret-ink);
        font-size:20px;
        font-weight:950;
    }

    .selected-head p,
    .available-head p{
        margin-top:4px;
        color:var(--ret-muted);
        font-size:13px;
        font-weight:700;
    }

    .counter-pill{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:34px;
        padding:0 12px;
        border-radius:999px;
        background:var(--ret-purple-soft);
        color:var(--ret-purple);
        font-size:12px;
        font-weight:950;
    }

    .selected-grid,
    .available-grid{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:12px;
    }

    .return-card{
        display:grid;
        gap:10px;
        padding:14px;
        border-radius:18px;
        background:#fff;
        border:1px solid #e8eef6;
        box-shadow:0 10px 24px rgba(7,20,47,.04);
    }

    .return-card-top{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
    }

    .return-card-title{
        color:var(--ret-ink);
        font-size:15px;
        font-weight:900;
    }

    .return-card-meta{
        color:var(--ret-muted);
        font-size:12px;
        font-weight:750;
        line-height:1.45;
    }

    .return-card-side{
        display:grid;
        gap:6px;
        justify-items:end;
        text-align:right;
    }

    .return-card-amount{
        color:#315efb;
        font-size:15px;
        font-weight:950;
    }

    .return-card-badge{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:28px;
        padding:0 10px;
        border-radius:999px;
        background:#f8fafc;
        color:#475467;
        font-size:11px;
        font-weight:900;
    }

    .card-action{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:34px;
        padding:0 12px;
        border:none;
        border-radius:12px;
        font-size:12px;
        font-weight:900;
        cursor:pointer;
        transition:transform .2s ease;
    }

    .card-action:hover{
        transform:translateY(-1px);
    }

    .card-action.add{
        background:#17213a;
        color:#fff;
    }

    .card-action.remove{
        background:#fff1f2;
        color:#dc2626;
    }

    .available-empty{
        padding:16px;
        border-radius:18px;
        border:1px dashed #d9e2ef;
        background:#fbfdff;
        color:var(--ret-muted);
        font-size:13px;
        font-weight:700;
    }

    .return-notes{
        display:grid;
        gap:8px;
    }

    .return-notes label{
        color:#344054;
        font-size:13px;
        font-weight:850;
    }

    .return-actions{
        display:flex;
        justify-content:flex-end;
        gap:10px;
        flex-wrap:wrap;
    }

    .return-actions .action-btn{
        min-height:44px;
        border-radius:14px;
        min-width:170px;
    }

    .hidden-order-inputs{
        display:none;
    }

    .return-inline-note{
        padding:14px 16px;
        border-radius:18px;
        background:var(--ret-orange-soft);
        color:#9a4b13;
        font-size:12px;
        font-weight:800;
    }

    @keyframes returnOpenFade{
        from{opacity:0;transform:translateY(10px);}
        to{opacity:1;transform:translateY(0);}
    }

    @media(max-width:1200px){
        .return-head{
            grid-template-columns:1fr;
        }

        .selected-grid,
        .available-grid{
            grid-template-columns:1fr;
        }
    }

    @media(max-width:900px){
        .return-toolbar{
            grid-template-columns:1fr;
        }
    }
    /* =========================================================
   Wassili Return Create - Premium Compact
========================================================= */

.return-create-crumbs,
.return-create-subtitle,
.return-create-help,
.return-create-empty p {
    display: none !important;
}

.return-create-head,
.returns-create-head,
.return-head {
    padding: 22px 26px !important;
    border-radius: 26px !important;
    background: linear-gradient(135deg, #ffffff, #f8fafc) !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 18px 42px rgba(15, 23, 42, .07) !important;
}

.return-create-title,
.returns-create-title,
.return-title {
    font-size: 32px !important;
    font-weight: 950 !important;
    letter-spacing: -.045em !important;
}

.return-create-card,
.returns-create-card,
.return-card {
    border-radius: 24px !important;
    background: rgba(255,255,255,.96) !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 18px 40px rgba(15, 23, 42, .07) !important;
}

.return-create-input,
.return-create-select,
.returns-create-input,
.returns-create-select,
.return-input,
.return-select {
    min-height: 44px !important;
    background: #f8fafc !important;
    border: 1px solid #dbe4ef !important;
    border-radius: 15px !important;
}

.return-create-alert,
.returns-create-alert,
.return-alert {
    border-radius: 18px !important;
    background: #fff7ed !important;
    border: 1px solid #fed7aa !important;
    color: #9a3412 !important;
}

.return-create-tabs,
.returns-create-tabs,
.return-tabs {
    gap: 12px !important;
}

.return-create-tab,
.returns-create-tab,
.return-tab {
    min-height: 36px !important;
    padding: 0 14px !important;
    border-radius: 999px !important;
    background: #eef2ff !important;
    border: 1px solid #c7d2fe !important;
    color: #2563eb !important;
    font-size: 12px !important;
    font-weight: 950 !important;
}

.return-create-tab.danger,
.returns-create-tab.danger,
.return-tab.danger {
    background: #fff1f2 !important;
    border-color: #fecdd3 !important;
    color: #ef4444 !important;
}

.izo-premium-btn,
.return-create-submit,
.returns-create-submit,
.return-submit,
button[type="submit"] {
    position: relative;
    overflow: hidden;
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 46px;
    padding: 0 22px;
    border: none !important;
    border-radius: 16px !important;
    background: linear-gradient(135deg, #1d1240 0%, #2e2161 100%) !important;
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 900;
    text-decoration: none;
    cursor: pointer;
    box-shadow:
        0 14px 26px rgba(46,33,97,.28),
        inset 0 1px 0 rgba(255,255,255,.12);
    transition: .22s ease;
}

.izo-premium-btn:hover,
.return-create-submit:hover,
.returns-create-submit:hover,
.return-submit:hover,
button[type="submit"]:hover {
    transform: translateY(-2px);
    box-shadow:
        0 18px 34px rgba(46,33,97,.36),
        inset 0 1px 0 rgba(255,255,255,.18);
}

.return-create-empty,
.returns-create-empty,
.return-empty {
    border-radius: 24px !important;
    background: linear-gradient(135deg, #ffffff, #f8fafc) !important;
    border: 1px dashed #dbe4ef !important;
}

@media(max-width: 900px) {
    .return-create-head,
    .returns-create-head,
    .return-head {
        padding: 18px !important;
    }

    .return-create-title,
    .returns-create-title,
    .return-title {
        font-size: 24px !important;
    }
}
</style>

<div class="return-open-page">
    <div class="return-crumbs">
        <span>Dashboard</span>
        <span>&rsaquo;</span>
        <span>Operations</span>
        <span>&rsaquo;</span>
        <span>Return</span>
        <span>&rsaquo;</span>
        <span>Open</span>
    </div>

    <form method="POST" action="{{ route('admin.returns.store') }}" class="return-form" id="returnOpenForm">
        @csrf

        <div class="return-head">
            <div class="return-copy">
                <h1 class="return-title">Ouvrir une operation Retour</h1>
                
            </div>

            <div class="return-toolbar">
                <div class="return-field">
                    <label for="shipper_id">Expediteur</label>
                    <select name="shipper_id" id="shipper_id" class="return-select" required>
                        <option value="">Selectionner un expediteur</option>
                        @foreach($shippers as $shipper)
                            <option value="{{ $shipper->id }}" @selected($selectedShipperId === (string) $shipper->id)>{{ $shipper->name }} ({{ $shipper->eligible_return_orders_count }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="return-field">
                    <label for="scanInput">Scanner Commande</label>
                    <div class="scan-row" data-izo-scan-wrap>
                        <input
                            type="text"
                            id="scanInput"
                            class="return-scan-input"
                            placeholder="ID Commande — douchette ou caméra mobile"
                            autocomplete="off"
                        >
                        <button type="button" class="scan-btn" id="scanButton">Scanner</button>
                        {{-- Bouton caméra auto-injecté par IzoScan --}}
                    </div>
                </div>
            </div>
        </div>

        @if($shippers->isEmpty() || $availableOrders->isEmpty())
            <div class="return-inline-note">
                @if($shippers->isEmpty())
                    Aucun expediteur avec commandes retour eligibles n est disponible pour le moment.
                @else
                    Aucune commande en statut Retour ou Retour depot n est disponible pour ouvrir une operation.
                @endif
            </div>
        @endif

        <section class="return-board">
            <div class="return-topline">
                <div class="chip-stack">
                    <span class="summary-chip depot">Retour depot {{ $summary['availableDepot'] }}</span>
                    <span class="summary-chip return">Retour {{ $summary['availableReturn'] }}</span>
                </div>

                <div class="chip-stack">
                    <span class="summary-chip depot" id="selectedDepotChip">Retour depot {{ $summary['selectedDepot'] }}</span>
                    <span class="summary-chip return" id="selectedReturnChip">Retour {{ $summary['selectedReturn'] }}</span>
                </div>
            </div>

            <div class="scan-feedback info" id="scanFeedback">
                Selectionnez un expediteur pour afficher ses commandes eligibles au retour.
            </div>

            <div class="return-stage" id="selectedStage"></div>

            <div>
                <div class="available-head">
                    <div>
                        <h3>Commandes eligibles</h3>
                        
                    </div>

                    <span class="counter-pill" id="availableCounter">0 visible(s)</span>
                </div>

                <div class="available-grid" id="availableGrid" style="margin-top:12px;"></div>
            </div>

            <div class="return-notes">
                <label for="notes">Notes operationnelles</label>
                <textarea name="notes" id="notes" class="return-textarea" placeholder="Consignes de retour, information de reception, remarque interne...">{{ old('notes') }}</textarea>
            </div>

            <div class="hidden-order-inputs" id="selectedOrderInputs"></div>

            <div class="return-actions">
                <a href="{{ route('admin.returns.index') }}" class="action-btn secondary" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">Retour liste</a>
                <button type="submit" class="action-btn primary" @disabled($shippers->isEmpty() || $availableOrders->isEmpty())>Ouvrir le retour</button>
            </div>
        </section>
    </form>
</div>

<script>
    const returnOrders = @json($ordersJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    const initialOrderIds = @json($selectedOrderIds);

    const shipperSelect = document.getElementById('shipper_id');
    const scanInput = document.getElementById('scanInput');
    const scanButton = document.getElementById('scanButton');
    const scanFeedback = document.getElementById('scanFeedback');
    const selectedStage = document.getElementById('selectedStage');
    const availableGrid = document.getElementById('availableGrid');
    const availableCounter = document.getElementById('availableCounter');
    const selectedOrderInputs = document.getElementById('selectedOrderInputs');
    const selectedReturnChip = document.getElementById('selectedReturnChip');
    const selectedDepotChip = document.getElementById('selectedDepotChip');

    const selectedOrderIds = new Set(initialOrderIds.map((id) => Number(id)));

    const money = (value) => `${Number(value || 0).toLocaleString('fr-FR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })} DT`;

    const text = (value, fallback = '-') => value === null || value === undefined || value === '' ? fallback : value;
    const normalize = (value) => (value || '').toString().toLowerCase().trim();

    const activeShipperId = () => Number(shipperSelect?.value || 0);

    const showFeedback = (message, tone = 'info') => {
        scanFeedback.textContent = message;
        scanFeedback.className = `scan-feedback ${tone}`;
    };

    const getSelectedOrders = () => returnOrders.filter((order) => selectedOrderIds.has(order.id));

    const getShipperOrders = () => {
        if (!activeShipperId()) {
            return [];
        }

        return returnOrders.filter((order) => order.shipper_id === activeShipperId());
    };

    const getAvailableOrders = () => {
        return getShipperOrders().filter((order) => !selectedOrderIds.has(order.id));
    };

    const syncHiddenInputs = () => {
        selectedOrderInputs.innerHTML = '';

        getSelectedOrders().forEach((order) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'order_ids[]';
            input.value = order.id;
            selectedOrderInputs.appendChild(input);
        });
    };

    const updateSelectedChips = () => {
        const selectedOrders = getSelectedOrders();
        const selectedReturn = selectedOrders.filter((order) => order.order_status === 'Retour').length;
        const selectedDepot = selectedOrders.filter((order) => order.order_status === 'Retour dépôt').length;

        selectedReturnChip.textContent = `Retour ${selectedReturn}`;
        selectedDepotChip.textContent = `Retour depot ${selectedDepot}`;
    };

    const renderSelectedStage = () => {
        const selectedOrders = getSelectedOrders().filter((order) => {
            return !activeShipperId() || order.shipper_id === activeShipperId();
        });

        if (!activeShipperId()) {
            selectedStage.innerHTML = `
                <div class="return-stage-empty">
                    <div class="icon">i</div>
                    <div>
                        Veuillez selectionner un expediteur pour voir les commandes eligibles
                        <strong>Selectionnez un expediteur pour commencer le scan retour.</strong>
                    </div>
                </div>
            `;
            return;
        }

        if (!selectedOrders.length) {
            selectedStage.innerHTML = `
                <div class="return-stage-empty">
                    <div class="icon">i</div>
                    <div>
                        Aucune commande selectionnee pour creer l operation
                        <strong>Scannez une commande ou saisissez son identifiant.</strong>
                    </div>
                </div>
            `;
            return;
        }

        const totalAmount = selectedOrders.reduce((sum, order) => sum + Number(order.total || 0), 0);

        selectedStage.innerHTML = `
            <div class="selected-head">
                <div>
                    <h3>Lot retour selectionne</h3>
                    <p>${selectedOrders.length} commande(s)  -  ${money(totalAmount)}  -  ${text(selectedOrders[0]?.shipper_name, 'Expediteur')}</p>
                </div>
                <span class="counter-pill">${selectedOrders.length} ajout(s)</span>
            </div>
            <div class="selected-grid">
                ${selectedOrders.map((order) => `
                    <div class="return-card">
                        <div class="return-card-top">
                            <div>
                                <div class="return-card-title">#${order.id}  -  ${text(order.client_name)}</div>
                                <div class="return-card-meta">
                                    ${text(order.phone)}  -  ${text(order.city)}<br>
                                    ${text(order.address)}<br>
                                    Barcode: ${text(order.external_barcode)}  -  Integration: ${text(order.integration_barcode)}
                                </div>
                            </div>
                            <div class="return-card-side">
                                <div class="return-card-amount">${money(order.total)}</div>
                                <span class="return-card-badge">${text(order.order_status)}</span>
                            </div>
                        </div>
                        <div class="return-card-top">
                            <div class="return-card-meta">
                                Depot: ${text(order.current_depot)}<br>
                                ${text(order.created_at)}
                            </div>
                            <button type="button" class="card-action remove" data-remove-order="${order.id}">Retirer</button>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;

        selectedStage.querySelectorAll('[data-remove-order]').forEach((button) => {
            button.addEventListener('click', () => {
                selectedOrderIds.delete(Number(button.dataset.removeOrder));
                renderAll();
                scanInput.focus();
            });
        });
    };

    const renderAvailableOrders = () => {
        if (!activeShipperId()) {
            availableCounter.textContent = '0 visible(s)';
            availableGrid.innerHTML = `
                <div class="available-empty">
                    Choisissez d abord un expediteur pour afficher les commandes retour qui lui appartiennent.
                </div>
            `;
            return;
        }

        const visibleOrders = getAvailableOrders();
        availableCounter.textContent = `${visibleOrders.length} visible(s)`;

        if (!visibleOrders.length) {
            availableGrid.innerHTML = `
                <div class="available-empty">
                    Aucune commande retour eligibile n est encore disponible pour cet expediteur.
                </div>
            `;
            return;
        }

        availableGrid.innerHTML = visibleOrders.map((order) => `
            <div class="return-card">
                <div class="return-card-top">
                    <div>
                        <div class="return-card-title">#${order.id}  -  ${text(order.client_name)}</div>
                        <div class="return-card-meta">
                            ${text(order.phone)}  -  ${text(order.city)}<br>
                            ${text(order.address)}<br>
                            Barcode: ${text(order.external_barcode)}  -  Integration: ${text(order.integration_barcode)}
                        </div>
                    </div>
                    <div class="return-card-side">
                        <div class="return-card-amount">${money(order.total)}</div>
                        <span class="return-card-badge">${text(order.order_status)}</span>
                    </div>
                </div>
                <div class="return-card-top">
                    <div class="return-card-meta">
                        Depot: ${text(order.current_depot)}<br>
                        ${text(order.created_at)}
                    </div>
                    <button type="button" class="card-action add" data-add-order="${order.id}">Ajouter</button>
                </div>
            </div>
        `).join('');

        availableGrid.querySelectorAll('[data-add-order]').forEach((button) => {
            button.addEventListener('click', () => {
                selectedOrderIds.add(Number(button.dataset.addOrder));
                showFeedback(`Commande #${button.dataset.addOrder} ajoutee au lot retour.`, 'success');
                renderAll();
                scanInput.value = '';
                scanInput.focus();
            });
        });
    };

    const renderAll = () => {
        const selectedForOtherShipper = getSelectedOrders().filter((order) => {
            return activeShipperId() && order.shipper_id !== activeShipperId();
        });

        selectedForOtherShipper.forEach((order) => selectedOrderIds.delete(order.id));

        syncHiddenInputs();
        updateSelectedChips();
        renderSelectedStage();
        renderAvailableOrders();
    };

    const findExactOrderMatch = (rawValue) => {
        const value = normalize(rawValue);

        if (!value || !activeShipperId()) {
            return null;
        }

        return getAvailableOrders().find((order) => {
            return normalize(order.id) === value
                || normalize(order.external_barcode) === value
                || normalize(order.integration_barcode) === value;
        }) || null;
    };

    const tryScan = () => {
        if (!activeShipperId()) {
            showFeedback('Selectionnez un expediteur avant de scanner une commande.', 'error');
            shipperSelect.focus();
            return;
        }

        const scannedValue = scanInput.value.trim();

        if (scannedValue === '') {
            showFeedback('Scannez un code ou saisissez un identifiant de commande.', 'error');
            scanInput.focus();
            return;
        }

        const matchedOrder = findExactOrderMatch(scannedValue);

        if (!matchedOrder) {
            showFeedback('Aucune commande eligibile ne correspond a ce scan pour cet expediteur.', 'error');
            scanInput.select();
            return;
        }

        selectedOrderIds.add(matchedOrder.id);
        showFeedback(`Commande #${matchedOrder.id} ajoutee avec succes au retour.`, 'success');
        scanInput.value = '';
        renderAll();
        scanInput.focus();
    };

    shipperSelect?.addEventListener('change', () => {
        renderAll();

        if (!activeShipperId()) {
            showFeedback('Selectionnez un expediteur pour afficher les commandes eligibles au retour.', 'info');
            return;
        }

        const shipperName = shipperSelect.options[shipperSelect.selectedIndex]?.textContent || 'Expediteur';
        showFeedback(`${shipperName} selectionne. Le champ de scan reste pret pour enchainer les colis.`, 'info');
        scanInput.focus();
    });

    scanButton?.addEventListener('click', tryScan);

    // IzoScan : gère Enter/Tab (douchette) + bouton caméra mobile
    if (window.IzoScan && scanInput) {
        const retEngine = new IzoScan(scanInput, {
            autoSubmit: false,
            refocus: false,
            onFound: () => { tryScan(); }
        });
        const scanRow = scanInput.closest('[data-izo-scan-wrap]') || scanInput.parentElement;
        if (scanRow) retEngine.addCameraButton(scanRow);
    }

    renderAll();
    scanInput?.focus();
</script>
@endsection

