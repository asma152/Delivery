@extends($layoutName ?? 'layouts.admin')

@section('title', 'Runsheet #' . $runsheet->id)

@php
    $isOpen = $runsheet->status === 'open';
    $availableOrdersJson = $availableOrders->map(fn ($order) => [
        'id'                  => (int) $order->id,
        'client_name'         => $order->client_name,
        'phone'               => $order->phone,
        'city'                => $order->city,
        'address'             => $order->address,
        'total'               => (float) $order->total,
        'package_count'       => (int) $order->package_count,
        'order_status'        => $order->order_status,
        'external_barcode'    => $order->external_barcode,
        'integration_barcode' => $order->integration_barcode,
        'created_at'          => optional($order->created_at)->format('d/m/Y H:i'),
    ])->values();
@endphp

@section('content')
<style>
.run-show{display:grid;gap:16px}
.run-show-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap}
.run-show-title h1{font-size:28px;font-weight:950;color:var(--ink);letter-spacing:-.04em}
.run-show-title p{margin-top:4px;color:var(--muted);font-size:13px;font-weight:700}
.run-show-actions{display:flex;gap:8px;flex-wrap:wrap}
.run-btn{min-height:40px;padding:0 16px;border-radius:12px;border:1px solid var(--line);background:#fff;color:var(--ink);font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.run-btn.primary{background:var(--ink);color:#fff;border-color:var(--ink)}
.run-btn.success{background:#166534;color:#fff;border-color:#166534}
.run-btn.warning{background:#3730a3;color:#fff;border-color:#3730a3}
.run-status{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;font-size:12px;font-weight:900;border:1px solid #bbf7d0;background:#ecfdf3;color:#166534}
.run-status.closed{border-color:#fecaca;background:#fff1f2;color:#dc2626}
.run-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.run-card{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 14px 34px rgba(15,23,42,.05)}
.run-card.pad{padding:16px}
.run-card span{display:block;color:var(--muted);font-size:12px;font-weight:800}
.run-card strong{display:block;margin-top:8px;font-size:21px;font-weight:950;color:var(--ink)}
.run-grid{display:grid;grid-template-columns:minmax(0,360px) minmax(0,1fr);gap:16px;align-items:start}
.run-section{display:grid;gap:14px}
.run-card-head{padding:16px 18px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.run-card-head h2{font-size:18px;font-weight:950;color:var(--ink)}
.run-card-head p{margin-top:4px;color:var(--muted);font-size:12px;font-weight:700}
.run-pill{display:inline-flex;align-items:center;justify-content:center;background:#f8fafc;border:1px solid #dfe7f1;border-radius:999px;padding:7px 12px;font-size:12px;font-weight:900;white-space:nowrap}
.run-form-body{padding:16px 18px;display:grid;gap:14px}
.run-field{display:grid;gap:8px}
.run-field label{font-size:13px;font-weight:850;color:var(--ink)}
.run-input,.run-select,.run-textarea{width:100%;border:1px solid #dfe7f1;border-radius:12px;background:#fff}
.run-input,.run-select{min-height:42px;padding:0 12px}
.run-textarea{min-height:88px;padding:12px;resize:vertical}
.run-note{padding:14px 16px;border-radius:16px;background:#f8fafc;color:#475569;font-size:12px;font-weight:800}
.run-note.warning{background:#fff7ed;color:#9a3412}
.run-actions-row{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}
.run-search-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px}
.run-select-stage{display:grid;gap:10px}
.run-select-empty{padding:14px 16px;border-radius:16px;border:1px dashed #dbe4ef;background:#fafcff;color:#64748b;font-size:13px;font-weight:800}
.run-order-card{display:grid;gap:8px;padding:14px;border-radius:16px;background:#fbfdff;border:1px solid #e5edf7}
.run-order-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.run-order-card strong{font-size:14px;color:var(--ink);font-weight:900}
.run-order-card span{color:#52627d;font-size:12px;font-weight:750;line-height:1.45}
.run-order-actions{display:flex;gap:8px;flex-wrap:wrap}
.run-mini-btn{min-height:34px;padding:0 12px;border-radius:10px;border:1px solid #dfe7f1;background:#fff;color:#334155;font-size:12px;font-weight:900;cursor:pointer}
.run-mini-btn.primary{background:#17213a;color:#fff;border-color:#17213a}
.run-mini-btn.success{background:#166534;color:#fff;border-color:#166534}
.run-mini-btn.warning{background:#b45309;color:#fff;border-color:#b45309}
.run-mini-btn.danger{background:#fff1f2;color:#dc2626;border-color:#fecaca}
.run-table-wrap{overflow:auto;padding:0 18px 18px}
.run-table{width:100%;min-width:1180px;border-collapse:collapse}
.run-table th{padding:12px;background:#f8fafc;border-bottom:1px solid var(--line);text-align:left;font-size:12px;white-space:nowrap}
.run-table td{padding:12px;border-bottom:1px solid #edf2f7;font-size:12px;vertical-align:middle}
.run-client strong{display:block;color:var(--ink);font-size:13px;font-weight:900}
.run-client span{display:block;color:var(--muted);font-size:11px;margin-top:2px}
.run-substatus{display:block;color:#64748b;font-size:11px;line-height:1.4}
.run-outcome-form{display:grid;gap:8px;min-width:220px}
.run-outcome-select,.run-outcome-input{width:100%;border:1px solid #dfe7f1;border-radius:10px;background:#fff}
.run-outcome-select{min-height:34px;padding:0 10px}
.run-outcome-input{min-height:34px;padding:0 10px}
@media(max-width:1180px){.run-grid{grid-template-columns:1fr}.run-summary-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:720px){.run-summary-grid{grid-template-columns:1fr}.run-show-head{display:grid}.run-show-actions{width:100%}.run-btn{flex:1;justify-content:center}}
</style>

<div class="run-show">
    <div class="run-show-head">
        <div class="run-show-title">
            <h1>Runsheet #{{ $runsheet->id }}</h1>
            <p>{{ $isOpen ? 'Tournee ouverte: vous pouvez reaffecter le livreur, ajouter des commandes et cloturer quand le lot est pret.' : 'Tournee cloturee: vous pouvez la rouvrir si une reprise terrain est necessaire.' }}</p>
        </div>

        <div class="run-show-actions">
            <span class="run-status {{ $isOpen ? '' : 'closed' }}">
                <i class="ti {{ $isOpen ? 'ti-truck-delivery' : 'ti-lock' }}"></i>
                {{ $isOpen ? 'Ouverte' : 'Cloturee' }}
            </span>
            <a class="run-btn" href="{{ route('admin.runsheets.index') }}">
                <i class="ti ti-arrow-left"></i> Retour
            </a>
            <a class="run-btn" href="{{ route('admin.runsheets.print', $runsheet) }}" target="_blank">
                <i class="ti ti-printer"></i> Imprimer
            </a>
            @if($isOpen)
                <form method="POST" action="{{ route('admin.runsheets.close', $runsheet) }}" onsubmit="return confirm('Fermer cette runsheet ?');">
                    @csrf
                    <button class="run-btn success">
                        <i class="ti ti-lock"></i> Fermer
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.runsheets.reopen', $runsheet) }}" onsubmit="return confirm('Rouvrir cette runsheet ?');">
                    @csrf
                    <button class="run-btn warning">
                        <i class="ti ti-refresh"></i> Rouvrir
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="run-summary-grid">
        <div class="run-card pad">
            <span>Livreur</span>
            <strong>{{ $runsheet->driver?->name ?? 'Non assigne' }}</strong>
        </div>
        <div class="run-card pad">
            <span>Commandes</span>
            <strong>{{ number_format((int) $runsheet->orders_count, 0, ',', ' ') }}</strong>
        </div>
        <div class="run-card pad">
            <span>Livrees</span>
            <strong>{{ number_format((int) $runsheet->delivered_orders_count, 0, ',', ' ') }}</strong>
        </div>
        <div class="run-card pad">
            <span>En cours</span>
            <strong>{{ number_format((int) $runsheet->remaining_orders_count, 0, ',', ' ') }}</strong>
        </div>
    </div>

    <div class="run-grid">
        <div class="run-section">
            @if($isOpen)
                <section class="run-card">
                    <div class="run-card-head">
                        <div>
                            <h2>Reaffecter le livreur</h2>
                            <p>Changez le responsable terrain sans recreer la tourne.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.runsheets.driver.update', $runsheet) }}">
                        @csrf
                        <div class="run-form-body">
                            <div class="run-field">
                                <label for="driver_id">Livreur</label>
                                <select name="driver_id" id="driver_id" class="run-select" required>
                                    <option value="">Selectionner un livreur</option>
                                    @foreach($drivers as $driver)
                                        <option value="{{ $driver->id }}" @selected((int) $runsheet->driver_id === (int) $driver->id)>{{ $driver->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="run-note">
                                La runsheet garde ses commandes. Seul le livreur responsable change.
                            </div>

                            <div class="run-actions-row">
                                <button class="run-btn primary">
                                    <i class="ti ti-user-up"></i> Mettre a jour
                                </button>
                            </div>
                        </div>
                    </form>
                </section>

                {{-- ── ZONE SCAN PROFESSIONNELLE ── --}}
                <section class="run-card" id="scanSection">
                    <div class="run-card-head">
                        <div>
                            <h2>Scanner les colis</h2>
                            <p>Douchette, téléphone ou saisie manuelle — le scan est toujours actif.</p>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px">
                            <span class="run-pill" id="selectedOrdersCounter">{{ count($selectedOrderIds) }} sélectionnée(s)</span>
                            <span id="scanModeIndicator" style="display:none;min-height:28px;padding:0 10px;border-radius:999px;background:#ecfdf3;border:1px solid #bbf7d0;color:#16a34a;font-size:10px;font-weight:900;display:inline-flex;align-items:center;gap:5px">
                                <span style="width:7px;height:7px;border-radius:99px;background:#16a34a;animation:scanPulse 1s infinite"></span>
                                SCAN ACTIF
                            </span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.runsheets.orders.store', $runsheet) }}" id="runsheetAddOrdersForm">
                        @csrf
                        <div class="run-form-body">

                            {{-- Barre de scan principale --}}
                            <div style="background:#f5f3ff;border:2px solid #6c4cff;border-radius:16px;padding:14px 16px;display:grid;gap:10px">
                                <div style="display:flex;align-items:center;gap:8px">
                                    <i class="ti ti-scan" style="font-size:22px;color:#6c4cff;flex-shrink:0"></i>
                                    <div style="flex:1">
                                        <input
                                            type="text"
                                            id="runsheetSearchInput"
                                            class="run-input"
                                            placeholder="Scannez un code-barres ou tapez un ID / nom..."
                                            autocomplete="off"
                                            autocorrect="off"
                                            autocapitalize="off"
                                            spellcheck="false"
                                            inputmode="text"
                                            enterkeyhint="go"
                                            autofocus
                                            style="border:none;background:transparent;font-size:15px;font-weight:700;color:#1e1545;padding:0;width:100%;outline:none"
                                        >
                                    </div>
                                    <button type="button" class="run-btn" id="runsheetAddFirstMatch"
                                            style="background:#6c4cff;color:#fff;border:0;flex-shrink:0">
                                        <i class="ti ti-plus"></i> Ajouter
                                    </button>
                                </div>
                                {{-- Feedback scan --}}
                                <div id="scanFeedback" style="display:none;align-items:center;gap:8px;font-size:12px;font-weight:800"></div>
                            </div>

                            {{-- Compteur résultats filtrés --}}
                            <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;font-weight:700;color:#64748b">
                                <span id="filteredCount"></span>
                                <button type="button" id="scanAutoSubmitToggle"
                                        style="min-height:28px;padding:0 10px;border-radius:8px;border:1px solid #e5e9f0;background:#fff;font-size:10px;font-weight:800;color:#475467;cursor:pointer;display:flex;align-items:center;gap:5px">
                                    <i class="ti ti-settings" style="font-size:12px"></i>
                                    <span id="autoSubmitLabel">Auto-ajout: OFF</span>
                                </button>
                            </div>

                            <div class="run-note warning" style="font-size:11px">
                                <i class="ti ti-alert-triangle" style="margin-right:5px"></i>
                                Les commandes sélectionnées passent de <strong>Au dépôt</strong> vers <strong>En livraison</strong>.
                            </div>

                            <div id="runsheetSelectedInputs" style="display:none;"></div>
                            <div class="run-select-stage" id="runsheetSelectionStage"></div>

                            <div class="run-actions-row">
                                <button class="run-btn primary" id="runsheetSubmitOrdersButton" @disabled($availableOrders->isEmpty())>
                                    <i class="ti ti-check"></i> Confirmer l'ajout à la runsheet
                                </button>
                            </div>
                        </div>
                    </form>
                </section>
            @else
                <section class="run-card">
                    <div class="run-card-head">
                        <div>
                            <h2>Runsheet cloturee</h2>
                            <p>La tournee est fermee. Rouvrez-la seulement si une reprise de traitement est necessaire.</p>
                        </div>
                    </div>

                    <div class="run-form-body">
                        <div class="run-note">
                            Cloturee le {{ optional($runsheet->closed_at)->format('d/m/Y H:i') ?: '-' }} par {{ $runsheet->closedBy?->name ?? '-' }}.
                        </div>
                    </div>
                </section>
            @endif
        </div>

        <section class="run-card">
            <div class="run-card-head">
                <div>
                    <h2>Commandes de la runsheet</h2>
                    <p>{{ number_format((float) $runsheet->orders_total_amount, 2, ',', ' ') }} DT planifies.</p>
                </div>
                <span class="run-pill">{{ number_format((int) $runsheet->orders_count, 0, ',', ' ') }} commande(s)</span>
            </div>

            <div class="run-table-wrap">
                <table class="run-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Expediteur</th>
                            <th>Ville</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Sous-statut</th>
                            <th>Barcode</th>
                            <th>Action terrain</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($runsheet->orders as $order)
                            <tr>
                                <td><strong>#{{ $order->id }}</strong></td>
                                <td>
                                    <div class="run-client">
                                        <strong>{{ $order->client_name }}</strong>
                                        <span>{{ $order->phone ?: '-' }}</span>
                                        <span>{{ $order->address ?: '-' }}</span>
                                    </div>
                                </td>
                                <td>{{ $order->shipper?->name ?: '-' }}</td>
                                <td>{{ $order->city ?: '-' }}</td>
                                <td>{{ number_format((float) $order->total, 2, ',', ' ') }} DT</td>
                                <td>{{ $order->order_status }}</td>
                                <td><span class="run-substatus">{{ $order->sub_status ?: '-' }}</span></td>
                                <td>{{ $order->external_barcode ?: '-' }}</td>
                                <td>
                                    @if($isOpen)
                                        <form method="POST" action="{{ route('admin.runsheets.orders.status.update', [$runsheet, $order]) }}" class="run-outcome-form" data-run-outcome-form data-sub-status-options='@json($outcomeSubStatusOptions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)'>
                                            @csrf
                                            <select name="order_status" class="run-outcome-select" required>
                                                @foreach($outcomeOptions as $option)
                                                    <option value="{{ $option['value'] }}" @selected($order->order_status === $option['value'])>{{ $option['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <select
                                                name="sub_status"
                                                class="run-outcome-select run-outcome-sub-status"
                                                data-current-sub-status="{{ $order->sub_status }}"
                                            ></select>
                                            <button class="run-mini-btn success">
                                                Valider
                                            </button>
                                        </form>
                                    @else
                                        <span class="run-substatus">Traitement verrouille: runsheet cloturee.</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">Aucune commande rattachee a cette runsheet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

@if($isOpen)
<style>
@keyframes scanPulse {
    0%,100%{opacity:1;transform:scale(1)}
    50%{opacity:.4;transform:scale(.85)}
}
@keyframes scanFlash {
    0%{background:#ecfdf3}50%{background:#bbf7d0}100%{background:#ecfdf3}
}
.scan-flash-ok  { animation: scanFlash .4s ease; }
.scan-feedback-ok  { color:#16a34a; }
.scan-feedback-err { color:#ef4444; }
</style>

<script>
/* ═══════════════════════════════════════════════
   RUNSHEET — Moteur scan (douchette + mobile)
   ═══════════════════════════════════════════════ */
(function() {
    const orders         = @json($availableOrdersJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    const initSelected   = @json($selectedOrderIds);
    const selected       = new Set(initSelected);

    /* DOM */
    const input          = document.getElementById('runsheetSearchInput');
    const stage          = document.getElementById('runsheetSelectionStage');
    const hiddenWrap     = document.getElementById('runsheetSelectedInputs');
    const counter        = document.getElementById('selectedOrdersCounter');
    const submitBtn      = document.getElementById('runsheetSubmitOrdersButton');
    const addBtn         = document.getElementById('runsheetAddFirstMatch');
    const feedback       = document.getElementById('scanFeedback');
    const filteredLbl    = document.getElementById('filteredCount');
    const autoToggleBtn  = document.getElementById('scanAutoSubmitToggle');
    const autoLabel      = document.getElementById('autoSubmitLabel');
    const modeIndicator  = document.getElementById('scanModeIndicator');

    /* État */
    let searchTerm = '';
    let autoSubmit = false; // auto-submit dès qu'un match exact est trouvé
    let feedbackTimer = null;
    let lastScanTs = 0;
    const BARCODE_SPEED_MS = 80; // saisie < 80ms/char = douchette

    /* ── Helpers ─────────────────────────── */
    const norm  = v => (v ?? '').toString().toLowerCase().trim();
    const money = v => `${Number(v||0).toLocaleString('fr-FR',{minimumFractionDigits:2,maximumFractionDigits:2})} DT`;

    const selectedList  = () => orders.filter(o => selected.has(o.id));
    const filteredList  = () => {
        return orders.filter(o => {
            if (selected.has(o.id)) return false;
            if (!searchTerm) return true;
            const h = [o.id, o.client_name, o.phone, o.city, o.address, o.external_barcode, o.integration_barcode]
                .map(norm).join(' ');
            return h.includes(searchTerm);
        });
    };

    const exactMatch = (query) => {
        const q = norm(query || input.value);
        if (!q) return filteredList()[0] || null;
        const stripZ = (s) => (s || '').toString().replace(/^0+/, '') || '0';
        const qStripped = stripZ(q);
        return filteredList().find(o =>
            norm(o.id) === q
            || norm(o.external_barcode) === q
            || norm(o.integration_barcode) === q
            || (qStripped && stripZ(norm(o.id)) === qStripped)
            || (o.external_barcode && stripZ(norm(o.external_barcode)) === qStripped)
            || (o.integration_barcode && stripZ(norm(o.integration_barcode)) === qStripped)
        ) || null;
    };

    /* ── Feedback visuel ─────────────────── */
    const showFeedback = (ok, text) => {
        clearTimeout(feedbackTimer);
        feedback.style.display = 'flex';
        feedback.className = `scan-feedback-${ok ? 'ok' : 'err'}`;
        feedback.innerHTML = `<i class="ti ${ok ? 'ti-circle-check' : 'ti-circle-x'}" style="font-size:16px;flex-shrink:0"></i> ${text}`;
        if (ok) {
            document.getElementById('scanSection').classList.add('scan-flash-ok');
            setTimeout(() => document.getElementById('scanSection').classList.remove('scan-flash-ok'), 400);
        }
        feedbackTimer = setTimeout(() => { feedback.style.display = 'none'; }, ok ? 1800 : 3000);
    };

    /* ── Sync inputs hidden ──────────────── */
    const syncHidden = () => {
        hiddenWrap.innerHTML = '';
        selectedList().forEach(o => {
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'order_ids[]'; inp.value = o.id;
            hiddenWrap.appendChild(inp);
        });
    };

    /* ── Ajouter une commande ─────────────── */
    const addOrder = (order, fromScan = false) => {
        if (!order) {
            showFeedback(false, 'Aucune commande trouvée avec ce code.');
            return false;
        }
        selected.add(order.id);
        input.value = '';
        searchTerm = '';
        renderStage();
        input.focus();
        showFeedback(true, `#${order.id} — ${order.client_name} ajouté ✓`);
        // Auto-submit si activé et scan rapide
        if (autoSubmit && fromScan && selected.size > 0) {
            setTimeout(() => {
                document.getElementById('runsheetAddOrdersForm').submit();
            }, 600);
        }
        return true;
    };

    /* ── Rendu de la zone de sélection ─── */
    const renderStage = () => {
        const sel = selectedList();
        const avail = filteredList();

        counter.textContent = `${sel.length} sélectionnée(s)`;
        submitBtn.disabled = sel.length === 0;
        syncHidden();
        filteredLbl.textContent = searchTerm
            ? `${avail.length} résultat(s) pour "${searchTerm}"`
            : `${avail.length} commande(s) disponibles`;

        /* Sélectionnées */
        const selHtml = sel.length
            ? `<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:14px;padding:12px 14px;margin-bottom:8px">
                 <div style="font-size:10px;font-weight:900;color:#16a34a;text-transform:uppercase;letter-spacing:.08em;margin-bottom:8px">
                   <i class="ti ti-check" style="margin-right:4px"></i>${sel.length} sélectionnée(s)
                 </div>
                 ${sel.map(o => `
                   <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 0;border-bottom:1px solid #dcfce7">
                     <div>
                       <strong style="font-size:12px;color:#101828">#${o.id} — ${o.client_name}</strong>
                       <span style="display:block;font-size:10.5px;color:#64748b">${o.city||'-'} · ${o.phone||'-'} · ${money(o.total)}</span>
                     </div>
                     <button type="button" class="run-mini-btn danger" data-remove="${o.id}"
                             style="min-height:28px;padding:0 9px;font-size:10px">
                       <i class="ti ti-x"></i>
                     </button>
                   </div>`).join('')}
               </div>`
            : `<div class="run-select-empty" style="font-size:12px">
                 <i class="ti ti-scan" style="margin-right:6px;color:#6c4cff"></i>
                 Scannez ou recherchez un colis pour l'ajouter à la tournée.
               </div>`;

        /* Disponibles (max 12 en mode recherche) */
        const show = searchTerm ? avail.slice(0,12) : avail.slice(0,8);
        const availHtml = show.length
            ? show.map(o => `
                <div class="run-order-card" style="border:1px solid #e5e9f0">
                  <div class="run-order-top">
                    <div>
                      <strong style="font-size:12px">#${o.id} — ${o.client_name}</strong>
                      <span style="font-size:10.5px;display:block;margin-top:2px;color:#64748b">
                        ${o.city||'-'} · ${o.phone||'-'}<br>
                        ${o.address||''} · <em style="color:#6c4cff">BC: ${o.external_barcode||'-'}</em> · ${money(o.total)}
                      </span>
                    </div>
                    <button type="button" class="run-mini-btn primary" data-add="${o.id}"
                            style="min-height:28px;padding:0 10px;font-size:10px">
                      <i class="ti ti-plus"></i> Add
                    </button>
                  </div>
                </div>`).join('')
            : (searchTerm ? `<div class="run-select-empty" style="color:#ef4444">Aucune commande disponible pour "<strong>${searchTerm}</strong>".</div>` : '');

        stage.innerHTML = selHtml + availHtml;

        stage.querySelectorAll('[data-remove]').forEach(b => {
            b.addEventListener('click', () => {
                selected.delete(Number(b.dataset.remove));
                renderStage(); input.focus();
            });
        });
        stage.querySelectorAll('[data-add]').forEach(b => {
            b.addEventListener('click', () => {
                const o = orders.find(x => x.id === Number(b.dataset.add));
                if (o) addOrder(o);
            });
        });
    };

    /* ── Gestion saisie / scan ─────────── */
    let charTimestamps = [];

    input?.addEventListener('keydown', e => {
        charTimestamps.push(Date.now());
        if (charTimestamps.length > 20) charTimestamps.shift();
    });

    input?.addEventListener('input', e => {
        searchTerm = norm(e.target.value);
        renderStage();
    });

    input?.addEventListener('keydown', e => {
        if (e.key !== 'Enter' && e.key !== 'Tab') return;
        if (!input.value.trim()) return;
        e.preventDefault();

        /* Détection douchette : inter-keystroke très court */
        const ts = charTimestamps;
        let fromScanner = false;
        if (ts.length >= 3) {
            const gaps = ts.slice(-3).reduce((acc, v, i, a) => i === 0 ? acc : [...acc, v - a[i-1]], []);
            fromScanner = gaps.every(g => g < BARCODE_SPEED_MS);
        }

        const match = exactMatch();
        if (match) {
            addOrder(match, fromScanner);
        } else {
            showFeedback(false, `Aucune commande trouvée pour "${input.value}".`);
            input.select();
        }
        charTimestamps = [];
    });

    addBtn?.addEventListener('click', () => {
        const match = exactMatch();
        if (match) addOrder(match, false);
        else showFeedback(false, 'Aucune correspondance trouvée.');
    });

    /* ── Auto-submit toggle ───────────── */
    autoToggleBtn?.addEventListener('click', () => {
        autoSubmit = !autoSubmit;
        autoLabel.textContent = `Auto-ajout: ${autoSubmit ? 'ON' : 'OFF'}`;
        autoToggleBtn.style.background = autoSubmit ? '#ecfdf3' : '#fff';
        autoToggleBtn.style.borderColor = autoSubmit ? '#bbf7d0' : '#e5e9f0';
        autoToggleBtn.style.color       = autoSubmit ? '#16a34a' : '#475467';
    });

    /* ── Indicateur de mode scan ──────── */
    const modeInd = document.getElementById('scanModeIndicator');
    input?.addEventListener('focus', () => { if(modeInd) modeInd.style.display='inline-flex'; });
    input?.addEventListener('blur',  () => { if(modeInd) modeInd.style.display='none'; });

    /* ── Refocus si clic hors d'un bouton ─ */
    document.addEventListener('keydown', e => {
        if (document.activeElement !== input && !['INPUT','SELECT','TEXTAREA','BUTTON'].includes(document.activeElement.tagName)) {
            if (e.key.length === 1 || e.key === 'Enter') {
                input.focus();
            }
        }
    });

    /* Init */
    renderStage();
    input?.focus();

})();
</script>
<script>
    (() => {
        const forms = document.querySelectorAll('[data-run-outcome-form]');

        forms.forEach((form) => {
            const statusSelect = form.querySelector('[name="order_status"]');
            const subStatusSelect = form.querySelector('.run-outcome-sub-status');
            const optionsMap = JSON.parse(form.dataset.subStatusOptions || '{}');

            if (!statusSelect || !subStatusSelect) {
                return;
            }

            const rebuildSubStatuses = () => {
                const status = statusSelect.value;
                const current = subStatusSelect.dataset.currentSubStatus || '';
                const options = Array.isArray(optionsMap[status]) ? optionsMap[status] : [];

                subStatusSelect.innerHTML = '<option value="">Aucune note</option>' + options
                    .map((option) => `<option value="${option}">${option}</option>`)
                    .join('');

                if (current && options.includes(current)) {
                    subStatusSelect.value = current;
                } else if (options.length === 1) {
                    subStatusSelect.value = options[0];
                }
            };

            statusSelect.addEventListener('change', () => {
                subStatusSelect.dataset.currentSubStatus = '';
                rebuildSubStatuses();
            });

            rebuildSubStatuses();
        });
    })();
</script>
@endif
@endsection
