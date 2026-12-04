@extends($layoutName ?? 'layouts.admin')

@section('title', 'Créer une runsheet')
@section('page-title', 'Créer une runsheet')
@section('page-subtitle', 'Sélectionnez le livreur puis ajoutez les commandes par scan, ID ou recherche.')

@section('content')
@php
    $canSubmit   = $drivers->isNotEmpty() && $availableOrders->isNotEmpty();
    $ordersJson  = $availableOrders->map(fn ($o) => [
        'id'                  => (int)   $o->id,
        'client_name'         =>          $o->client_name,
        'phone'               =>          $o->phone,
        'city'                =>          $o->city,
        'address'             =>          $o->address,
        'total'               => (float) $o->total,
        'package_count'       => (int)   $o->package_count,
        'order_status'        =>          $o->order_status,
        'external_barcode'    =>          $o->external_barcode,
        'integration_barcode' =>          $o->integration_barcode,
        'created_at'          => optional($o->created_at)->format('d/m/Y H:i'),
    ])->values();
@endphp

<style>
/* ── Variables ─────────────────────────────────────────── */
:root{
    --rs-purple:#2e2161;--rs-purple2:#4f46e5;
    --rs-orange:#ea580c;--rs-green:#16a34a;--rs-red:#dc2626;
    --rs-ink:#0f172a;--rs-muted:#64748b;--rs-line:#e2e8f0;
    --rs-bg:#f8fafc;
}

/* ── Page ──────────────────────────────────────────────── */
.rs-create{display:grid;gap:14px;max-width:1100px;margin:0 auto}

/* ── Steps indicator ─────────────────────────────────── */
.rs-steps{
    display:flex;align-items:center;gap:0;
    background:#fff;border:1px solid var(--rs-line);
    border-radius:14px;padding:0;overflow:hidden;
}
.rs-step{
    flex:1;display:flex;align-items:center;gap:10px;
    padding:14px 18px;position:relative;cursor:pointer;
    transition:background .15s;
}
.rs-step:not(:last-child)::after{
    content:'';position:absolute;right:0;top:50%;transform:translateY(-50%);
    width:1px;height:60%;background:var(--rs-line);
}
.rs-step-num{
    width:28px;height:28px;border-radius:50%;
    display:grid;place-items:center;flex-shrink:0;
    font-size:12px;font-weight:900;
    background:#f1f5f9;color:#94a3b8;
    transition:all .2s;
}
.rs-step.done .rs-step-num{background:#f0fdf4;color:var(--rs-green)}
.rs-step.active .rs-step-num{background:linear-gradient(135deg,var(--rs-purple),var(--rs-purple2));color:#fff}
.rs-step-copy strong{font-size:13px;font-weight:800;color:var(--rs-ink);display:block}
.rs-step-copy span{font-size:11px;color:var(--rs-muted);font-weight:600}
.rs-step.done .rs-step-copy strong{color:var(--rs-green)}

/* ── Section cards ───────────────────────────────────── */
.rs-card{
    background:#fff;border:1px solid var(--rs-line);
    border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05);
    overflow:hidden;
}
.rs-card-head{
    padding:14px 18px;border-bottom:1px solid var(--rs-line);
    background:#fafbff;display:flex;align-items:center;justify-content:space-between;gap:10px;
}
.rs-card-head h2{font-size:15px;font-weight:800;color:var(--rs-ink);margin:0;display:flex;align-items:center;gap:8px}
.rs-card-body{padding:18px}

/* ── Driver selector ─────────────────────────────────── */
.rs-driver-grid{
    display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));
    gap:10px;max-height:260px;overflow-y:auto;
    padding:4px;scrollbar-width:thin;
}
.rs-driver-card{
    display:flex;align-items:center;gap:10px;
    padding:10px 12px;border-radius:12px;
    border:2px solid var(--rs-line);background:#fafbff;
    cursor:pointer;transition:all .15s;
    position:relative;
}
.rs-driver-card:hover{border-color:#c4b5fd;background:#f5f3ff}
.rs-driver-card.selected{border-color:var(--rs-purple2);background:#ede9fe}
.rs-driver-card.selected::after{
    content:'✓';position:absolute;top:6px;right:8px;
    font-size:11px;font-weight:900;color:var(--rs-purple2)
}
.rs-driver-av{
    width:36px;height:36px;border-radius:10px;
    background:linear-gradient(135deg,#ede9fe,#ddd6fe);
    color:var(--rs-purple2);font-size:13px;font-weight:900;
    display:grid;place-items:center;flex-shrink:0
}
.rs-driver-name{font-size:13px;font-weight:800;color:var(--rs-ink);line-height:1.2}
.rs-driver-sub{font-size:11px;color:var(--rs-muted);font-weight:600;margin-top:1px}

/* ── Scan zone ───────────────────────────────────────── */
.rs-scan-zone{
    background:linear-gradient(135deg,#faf9ff,#fff);
    border:2px dashed #c4b5fd;border-radius:14px;
    padding:16px;display:grid;gap:12px;
}
.rs-scan-label{
    font-size:13px;font-weight:800;color:var(--rs-purple);
    display:flex;align-items:center;gap:7px
}
.rs-scan-wrap{
    display:flex;align-items:center;gap:8px;
}
.rs-scan-input{
    flex:1;min-height:48px;padding:0 14px;
    border:2px solid #c4b5fd;border-radius:12px;
    font-size:15px;font-weight:700;color:var(--rs-ink);
    background:#fff;outline:none;
    transition:border .15s,box-shadow .15s
}
.rs-scan-input:focus{
    border-color:var(--rs-purple2);
    box-shadow:0 0 0 4px rgba(79,70,229,.1)
}
.rs-scan-btn{
    min-height:48px;padding:0 16px;border-radius:12px;
    border:none;background:linear-gradient(135deg,var(--rs-purple),var(--rs-purple2));
    color:#fff;font-size:13px;font-weight:800;cursor:pointer;
    display:flex;align-items:center;gap:7px;white-space:nowrap;
    transition:all .15s
}
.rs-scan-btn:hover{box-shadow:0 4px 14px rgba(46,33,97,.3);transform:translateY(-1px)}
.rs-scan-feedback{
    padding:10px 14px;border-radius:10px;font-size:12px;font-weight:800;
    display:none;align-items:center;gap:8px
}
.rs-scan-feedback.ok{background:#f0fdf4;border:1px solid #bbf7d0;color:var(--rs-green)}
.rs-scan-feedback.err{background:#fef2f2;border:1px solid #fecaca;color:var(--rs-red)}
.rs-scan-feedback.show{display:flex}

/* ── Filtres ─────────────────────────────────────────── */
.rs-filters{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.rs-search-input{
    flex:1;min-width:200px;min-height:40px;padding:0 12px;
    border:1.5px solid var(--rs-line);border-radius:10px;
    font-size:13px;font-weight:600;color:var(--rs-ink);background:var(--rs-bg);
    outline:none;transition:border .15s
}
.rs-search-input:focus{border-color:var(--rs-purple2);background:#fff}
.rs-city-chip{
    min-height:34px;padding:0 12px;border-radius:999px;
    border:1px solid var(--rs-line);background:#fff;
    color:var(--rs-muted);font-size:12px;font-weight:700;
    cursor:pointer;transition:all .15s
}
.rs-city-chip.active,.rs-city-chip:hover{
    background:#ede9fe;border-color:#c4b5fd;color:var(--rs-purple2)
}

/* ── Sélectées ──────────────────────────────────────── */
.rs-selected-head{
    display:flex;align-items:center;justify-content:space-between;
    flex-wrap:wrap;gap:8px;margin-bottom:12px
}
.rs-selected-badge{
    display:inline-flex;align-items:center;gap:6px;
    padding:4px 12px;border-radius:8px;
    font-size:12px;font-weight:800;
}
.rs-selected-badge.depot{background:#dbeafe;color:#1e40af}
.rs-selected-badge.return{background:#fef2f2;color:var(--rs-red)}
.rs-selected-badge.total{background:#f0fdf4;color:var(--rs-green)}

.rs-orders-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.rs-order-card{
    border:1px solid var(--rs-line);border-radius:12px;background:#fff;
    padding:12px;display:flex;align-items:center;justify-content:space-between;gap:10px
}
.rs-order-card.selected-item{
    border-color:#c4b5fd;background:#faf8ff
}
.rs-order-info{min-width:0;flex:1}
.rs-order-id{font-size:13px;font-weight:900;color:var(--rs-ink)}
.rs-order-meta{font-size:11px;color:var(--rs-muted);font-weight:600;margin-top:2px;line-height:1.4}
.rs-order-right{display:flex;flex-direction:column;align-items:flex-end;gap:5px;flex-shrink:0}
.rs-order-amount{font-size:13px;font-weight:900;color:var(--rs-purple2)}
.rs-order-status{
    font-size:10px;font-weight:800;padding:2px 8px;border-radius:6px;
    background:#f1f5f9;color:#475569;white-space:nowrap
}

.rs-btn-add,
.rs-btn-remove{
    min-height:32px;padding:0 10px;border-radius:8px;
    border:none;font-size:11px;font-weight:800;cursor:pointer;
    display:flex;align-items:center;gap:5px;transition:all .12s
}
.rs-btn-add{background:#ede9fe;color:var(--rs-purple2)}
.rs-btn-add:hover{background:#c4b5fd;color:var(--rs-purple)}
.rs-btn-remove{background:#fef2f2;color:var(--rs-red)}
.rs-btn-remove:hover{background:#fecaca}

.rs-empty{
    padding:32px;text-align:center;color:var(--rs-muted);
    font-size:13px;font-weight:700;grid-column:1/-1
}
.rs-empty i{font-size:32px;display:block;margin-bottom:8px;opacity:.3}

/* ── Notes & actions ─────────────────────────────────── */
.rs-notes-label{font-size:12px;font-weight:800;color:#344054;display:block;margin-bottom:6px}
.rs-textarea{
    width:100%;min-height:76px;padding:10px 12px;
    border:1.5px solid var(--rs-line);border-radius:10px;
    font-size:13px;font-weight:600;color:var(--rs-ink);
    background:var(--rs-bg);outline:none;resize:vertical;
    transition:border .15s
}
.rs-textarea:focus{border-color:var(--rs-purple2);background:#fff}

.rs-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}
.rs-action-btn{
    min-height:44px;padding:0 24px;border-radius:12px;
    font-size:13px;font-weight:800;cursor:pointer;
    display:inline-flex;align-items:center;gap:8px;
    text-decoration:none;border:none;transition:all .15s
}
.rs-action-btn.primary{
    background:linear-gradient(135deg,var(--rs-purple),var(--rs-purple2));
    color:#fff;box-shadow:0 4px 14px rgba(46,33,97,.25)
}
.rs-action-btn.primary:hover{box-shadow:0 6px 20px rgba(46,33,97,.35);transform:translateY(-1px)}
.rs-action-btn.primary:disabled{opacity:.5;cursor:not-allowed;transform:none}
.rs-action-btn.ghost{
    background:#fff;color:#334155;border:1.5px solid var(--rs-line)
}
.rs-action-btn.ghost:hover{background:#f8fafc;border-color:#c4b5fd;color:var(--rs-purple2)}

.rs-warning{
    padding:12px 16px;border-radius:12px;
    background:#fffbeb;border:1px solid #fde68a;color:#92400e;
    font-size:12px;font-weight:800;display:flex;align-items:center;gap:8px
}

/* ── Responsive ──────────────────────────────────────── */
@media(max-width:768px){
    .rs-steps{flex-direction:column}
    .rs-step:not(:last-child)::after{display:none}
    .rs-orders-grid{grid-template-columns:1fr}
    .rs-driver-grid{grid-template-columns:1fr 1fr}
    .rs-scan-wrap{flex-wrap:wrap}
    .rs-scan-input{min-width:0}
}
</style>

<div class="rs-create">

    {{-- ── STEPS INDICATOR ───────────────────────────── --}}
    <div class="rs-steps" id="stepsBar">
        <div class="rs-step active" id="step1Indicator">
            <div class="rs-step-num" id="step1Num">1</div>
            <div class="rs-step-copy">
                <strong>Sélectionner le livreur</strong>
                <span id="step1Sub">Choisissez le personnel assigné</span>
            </div>
        </div>
        <div class="rs-step" id="step2Indicator">
            <div class="rs-step-num">2</div>
            <div class="rs-step-copy">
                <strong>Ajouter les commandes</strong>
                <span>Scanner, saisir ou choisir dans la liste</span>
            </div>
        </div>
    </div>

    @if($drivers->isEmpty())
        <div class="rs-warning">
            <i class="ti ti-alert-triangle"></i>
            Aucun livreur actif disponible. Activez un compte livreur d'abord.
        </div>
    @endif

    @if($availableOrders->isEmpty())
        <div class="rs-warning">
            <i class="ti ti-package-off"></i>
            Aucune commande au dépôt disponible pour créer une runsheet.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.runsheets.store') }}" id="rsForm">
        @csrf

        {{-- ═══════════════════════════════════════════
             ÉTAPE 1 — SÉLECTION DU LIVREUR
        ══════════════════════════════════════════════ --}}
        <div class="rs-card" id="step1Card">
            <div class="rs-card-head">
                <h2>
                    <i class="ti ti-user-check" style="color:var(--rs-purple2)"></i>
                    Étape 1 — Livreur assigné
                </h2>
                <span id="selectedDriverBadge" style="display:none;font-size:12px;font-weight:800;background:#ede9fe;color:var(--rs-purple2);padding:4px 12px;border-radius:8px"></span>
            </div>
            <div class="rs-card-body">
                <input type="hidden" name="driver_id" id="driver_id_hidden" value="{{ old('driver_id') }}" required>

                @if($drivers->isEmpty())
                    <div class="rs-empty">
                        <i class="ti ti-user-off"></i>
                        Aucun livreur disponible
                    </div>
                @else
                    <div class="rs-driver-grid" id="driverGrid">
                        @foreach($drivers as $driver)
                            @php
                                $driverInitials = collect(preg_split('/\s+/', trim($driver->name)))
                                    ->filter()->take(2)
                                    ->map(fn($p) => strtoupper(mb_substr($p,0,1)))
                                    ->implode('');
                                $driverInitials = $driverInitials ?: 'LV';
                            @endphp
                            <div class="rs-driver-card {{ (string) old('driver_id') === (string) $driver->id ? 'selected' : '' }}"
                                 data-driver-id="{{ $driver->id }}"
                                 data-driver-name="{{ $driver->name }}">
                                <div class="rs-driver-av">{{ $driverInitials }}</div>
                                <div>
                                    <div class="rs-driver-name">{{ $driver->name }}</div>
                                    <div class="rs-driver-sub">
                                        {{ $driver->phone ?: 'Livreur' }}
                                        @if($driver->depots->isNotEmpty())
                                            · {{ $driver->depots->first()->code ?? $driver->depots->first()->name }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- ═══════════════════════════════════════════
             ÉTAPE 2 — AJOUT DES COMMANDES
        ══════════════════════════════════════════════ --}}
        <div class="rs-card" id="step2Card" style="display:none">
            <div class="rs-card-head">
                <h2>
                    <i class="ti ti-barcode" style="color:var(--rs-purple2)"></i>
                    Étape 2 — Commandes de la runsheet
                </h2>
                <div style="display:flex;gap:8px;align-items:center">
                    <span class="rs-selected-badge depot" id="badgeDepot">Dépôt 0</span>
                    <span class="rs-selected-badge return" id="badgeReturn">Retour 0</span>
                    <span class="rs-selected-badge total" id="badgeTotal">0 colis</span>
                </div>
            </div>
            <div class="rs-card-body" style="display:grid;gap:16px">

                {{-- ── Zone de scan ────────────── --}}
                <div class="rs-scan-zone">
                    <div class="rs-scan-label">
                        <i class="ti ti-barcode" style="font-size:18px"></i>
                        Scanner ou saisir un ID / code-barres
                    </div>
                    <div class="rs-scan-wrap" data-izo-scan-wrap>
                        <input
                            type="text"
                            id="scanInput"
                            class="rs-scan-input"
                            placeholder="Scanner avec douchette / téléphone ou taper l'ID..."
                            autocomplete="off"
                            autocorrect="off"
                            autocapitalize="off"
                            spellcheck="false"
                            inputmode="text"
                            autofocus
                        >
                        <button type="button" class="rs-scan-btn" id="scanAddBtn">
                            <i class="ti ti-plus"></i> Ajouter
                        </button>
                        {{-- Le bouton caméra sera injecté ici par IzoScan --}}
                    </div>
                    <div class="rs-scan-feedback" id="scanFeedback"></div>
                    <div style="font-size:11px;color:#7c3aed;font-weight:700;opacity:.8">
                        <i class="ti ti-info-circle"></i>
                        Douchette USB/Bluetooth : scannez directement. Téléphone : appuyez sur <strong>Caméra</strong>.
                        Saisie manuelle : tapez l'ID ou le barcode puis <kbd style="background:#ede9fe;padding:1px 5px;border-radius:4px">Entrée</kbd>
                    </div>
                </div>

                {{-- ── Filtres ─────────────────── --}}
                <div class="rs-filters" id="cityFilters">
                    <input type="text" id="searchInput" class="rs-search-input" placeholder="Rechercher client, ville, barcode...">
                    <button type="button" class="rs-city-chip active" data-city="all">Toutes</button>
                    @foreach($cityStats as $cs)
                        <button type="button" class="rs-city-chip" data-city="{{ $cs['city'] }}">
                            {{ $cs['city'] }} <span style="opacity:.7">{{ $cs['count'] }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- ── Commandes sélectionnées ── --}}
                <div>
                    <div class="rs-selected-head">
                        <strong style="font-size:13px;font-weight:800;color:var(--rs-ink)">
                            <i class="ti ti-circle-check" style="color:var(--rs-green)"></i>
                            Sélectionnées
                        </strong>
                        <span id="selectedCount" style="font-size:12px;color:var(--rs-muted);font-weight:700">0 commande(s)</span>
                    </div>
                    <div class="rs-orders-grid" id="selectedGrid">
                        <div class="rs-empty"><i class="ti ti-inbox"></i> Aucune commande ajoutée</div>
                    </div>
                </div>

                <hr style="border:none;border-top:1px solid var(--rs-line)">

                {{-- ── Commandes disponibles ────── --}}
                <div>
                    <div class="rs-selected-head">
                        <strong style="font-size:13px;font-weight:800;color:var(--rs-ink)">
                            <i class="ti ti-packages" style="color:var(--rs-purple2)"></i>
                            Disponibles
                        </strong>
                        <span id="availableCount" style="font-size:12px;color:var(--rs-muted);font-weight:700">0 visible(s)</span>
                    </div>
                    <div class="rs-orders-grid" id="availableGrid"></div>
                </div>

                {{-- ── Notes ───────────────────── --}}
                <div>
                    <label class="rs-notes-label" for="notes">Notes opérationnelles</label>
                    <textarea name="notes" id="notes" class="rs-textarea"
                              placeholder="Secteur, remarque, consigne de livraison...">{{ old('notes') }}</textarea>
                </div>

                {{-- Inputs cachés --}}
                <div id="hiddenOrderInputs" style="display:none"></div>

                {{-- Actions --}}
                <div class="rs-actions">
                    <button type="button" class="rs-action-btn ghost" id="backToStep1Btn">
                        <i class="ti ti-arrow-left"></i> Retour livreur
                    </button>
                    <a href="{{ route('admin.runsheets.index') }}" class="rs-action-btn ghost">
                        <i class="ti ti-x"></i> Annuler
                    </a>
                    <button type="submit" class="rs-action-btn primary" id="submitBtn" disabled>
                        <i class="ti ti-clipboard-plus"></i> Créer la runsheet
                    </button>
                </div>
            </div>
        </div>

        {{-- Bouton "Continuer" affiché quand étape 1 est complète --}}
        <div id="continueBar" style="display:none;justify-content:flex-end">
            <button type="button" class="rs-action-btn primary" id="toStep2Btn">
                <i class="ti ti-arrow-right"></i> Continuer → Ajouter les commandes
            </button>
        </div>

    </form>
</div>

<script>
/* ════════════════════════════════════════════════════════
   Runsheet Create — logique 2 étapes + IzoScan
════════════════════════════════════════════════════════ */
const allOrders       = @json($ordersJson);
const selectedIds     = new Set(@json($selectedOrderIds ?? []));
let   activeCity      = 'all';
let   searchTerm      = '';
let   izoScanEngine   = null;

/* ── Formatage ───────────────────────────────────────── */
const fmt = (v) => Number(v).toLocaleString('fr-FR', {minimumFractionDigits:2, maximumFractionDigits:2}) + ' DT';

/* ══════════════════════════════════════════════════════
   ÉTAPE 1 — Sélection livreur
══════════════════════════════════════════════════════ */
const driverCards   = document.querySelectorAll('.rs-driver-card');
const driverHidden  = document.getElementById('driver_id_hidden');
const driverBadge   = document.getElementById('selectedDriverBadge');
const continueBar   = document.getElementById('continueBar');
const step1Card     = document.getElementById('step1Card');
const step2Card     = document.getElementById('step2Card');
const step1Ind      = document.getElementById('step1Indicator');
const step2Ind      = document.getElementById('step2Indicator');
const step1Sub      = document.getElementById('step1Sub');
const step1Num      = document.getElementById('step1Num');
const toStep2Btn    = document.getElementById('toStep2Btn');
const backBtn       = document.getElementById('backToStep1Btn');

function selectDriver(card) {
    driverCards.forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    const name = card.dataset.driverName;
    const id   = card.dataset.driverId;
    driverHidden.value = id;
    driverBadge.textContent = '✓ ' + name;
    driverBadge.style.display = 'inline-flex';
    continueBar.style.display = 'flex';

    // Mettre à jour step indicator
    step1Sub.textContent = name;
}

driverCards.forEach(card => {
    card.addEventListener('click', () => selectDriver(card));
    // Restaurer la sélection old()
    if (card.dataset.driverId === driverHidden.value && driverHidden.value) {
        selectDriver(card);
    }
});

// Double-clic ou clic sur "Continuer" → étape 2
driverCards.forEach(card => {
    card.addEventListener('dblclick', () => { if (driverHidden.value) goToStep2(); });
});

function goToStep2() {
    if (!driverHidden.value) return;
    step1Card.style.display = 'none';
    step2Card.style.display = 'block';
    continueBar.style.display = 'none';

    step1Ind.classList.remove('active');
    step1Ind.classList.add('done');
    step1Num.innerHTML = '<i class="ti ti-check" style="font-size:13px"></i>';
    step2Ind.classList.add('active');

    // Initialiser IzoScan sur l'input de scan
    initScanEngine();
    renderAll();

    // Focus sur l'input de scan
    setTimeout(() => document.getElementById('scanInput')?.focus(), 100);
}

function goToStep1() {
    step2Card.style.display = 'none';
    step1Card.style.display = 'block';
    continueBar.style.display = 'flex';
    step1Ind.classList.remove('done');
    step1Ind.classList.add('active');
    step1Num.innerHTML = '1';
    step2Ind.classList.remove('active');
}

toStep2Btn?.addEventListener('click', goToStep2);
backBtn?.addEventListener('click', goToStep1);

/* ══════════════════════════════════════════════════════
   ÉTAPE 2 — IzoScan engine
══════════════════════════════════════════════════════ */
function initScanEngine() {
    if (izoScanEngine) return;
    const input = document.getElementById('scanInput');
    if (!input || !window.IzoScan) return;

    izoScanEngine = new window.IzoScan(input, {
        autoSubmit: false,
        refocus:    true,
        onFound: (value) => {
            const result = addOrderByValue(value.trim());
            if (result) {
                showScanFeedback('ok', '✓ Commande #' + result.id + ' — ' + result.client_name + ' ajoutée');
            } else {
                showScanFeedback('err', '✗ "' + value + '" — aucune commande trouvée');
            }
        },
    });

    // Ajouter le bouton caméra dans le rs-scan-wrap
    const wrap = document.querySelector('[data-izo-scan-wrap]');
    if (wrap) {
        izoScanEngine.addCameraButton(wrap, 'Caméra');
    }
}

/* Bouton "Ajouter" manuel */
document.getElementById('scanAddBtn')?.addEventListener('click', () => {
    const input = document.getElementById('scanInput');
    const val   = input?.value?.trim();
    if (!val) return;
    const result = addOrderByValue(val);
    if (result) {
        showScanFeedback('ok', '✓ Commande #' + result.id + ' — ' + result.client_name + ' ajoutée');
        input.value = '';
        input.focus();
    } else {
        showScanFeedback('err', '✗ "' + val + '" — introuvable ou déjà sélectionnée');
        input.select();
    }
});

/* Cherche par ID, barcode (external/integration) ou zéros initiaux ignorés */
function addOrderByValue(val) {
    const norm     = (s) => (s || '').toString().toLowerCase().trim();
    const stripZ   = (s) => s.replace(/^0+/, '') || '0'; // supprime zéros initiaux
    const v        = norm(val);
    const vStripped = stripZ(v);
    const order = allOrders.find(o => {
        if (selectedIds.has(o.id)) return false;
        const idStr = norm(o.id);
        return idStr === v
            || norm(o.external_barcode) === v
            || norm(o.integration_barcode) === v
            // Comparaison sans zéros initiaux (ex: "000000000046" ↔ id=46)
            || (vStripped !== '' && stripZ(idStr) === vStripped)
            || (o.external_barcode && stripZ(norm(o.external_barcode)) === vStripped)
            || (o.integration_barcode && stripZ(norm(o.integration_barcode)) === vStripped);
    });
    if (!order) return null;
    selectedIds.add(order.id);
    renderAll();
    return order;
}

/* Feedback scan */
function showScanFeedback(type, msg) {
    const fb = document.getElementById('scanFeedback');
    if (!fb) return;
    fb.className = 'rs-scan-feedback show ' + type;
    fb.innerHTML = '<i class="ti ' + (type === 'ok' ? 'ti-circle-check' : 'ti-alert-circle') + '"></i> ' + msg;
    clearTimeout(fb._timer);
    fb._timer = setTimeout(() => fb.classList.remove('show'), 3000);
}

/* ══════════════════════════════════════════════════════
   FILTRES
══════════════════════════════════════════════════════ */
document.getElementById('searchInput')?.addEventListener('input', e => {
    searchTerm = e.target.value.toLowerCase().trim();
    renderAvailable();
});

document.querySelectorAll('[data-city]').forEach(chip => {
    chip.addEventListener('click', () => {
        activeCity = chip.dataset.city;
        document.querySelectorAll('[data-city]').forEach(c => c.classList.remove('active'));
        chip.classList.add('active');
        renderAvailable();
    });
});

/* ══════════════════════════════════════════════════════
   RENDU
══════════════════════════════════════════════════════ */
function getSelected()   { return allOrders.filter(o => selectedIds.has(o.id)); }
function getAvailable()  {
    return allOrders.filter(o => {
        if (selectedIds.has(o.id)) return false;
        if (activeCity !== 'all' && o.city !== activeCity) return false;
        if (!searchTerm) return true;
        const hay = [o.id, o.client_name, o.phone, o.city, o.external_barcode].map(v => (v||'').toString().toLowerCase()).join(' ');
        return hay.includes(searchTerm);
    });
}

function renderSelected() {
    const orders = getSelected();
    const grid   = document.getElementById('selectedGrid');
    const count  = document.getElementById('selectedCount');
    const submit = document.getElementById('submitBtn');
    if (!grid) return;

    count.textContent = orders.length + ' commande(s)';
    submit.disabled   = orders.length === 0;

    // Badges
    const depot  = orders.filter(o => (o.order_status||'').includes('dépôt') || (o.order_status||'') === 'Au dépôt').length;
    const ret    = orders.filter(o => (o.order_status||'').toLowerCase().includes('retour')).length;
    const total  = orders.reduce((s, o) => s + Number(o.total), 0);
    document.getElementById('badgeDepot').textContent  = 'Dépôt ' + depot;
    document.getElementById('badgeReturn').textContent = 'Retour ' + ret;
    document.getElementById('badgeTotal').textContent  = fmt(total);

    if (!orders.length) {
        grid.innerHTML = '<div class="rs-empty"><i class="ti ti-inbox"></i> Aucune commande ajoutée</div>';
        return;
    }

    grid.innerHTML = orders.map(o => `
        <div class="rs-order-card selected-item">
            <div class="rs-order-info">
                <div class="rs-order-id">#${String(o.id).padStart(5,'0')} — ${o.client_name}</div>
                <div class="rs-order-meta">${o.city} · ${o.package_count} colis${o.external_barcode ? ' · ' + o.external_barcode : ''}</div>
            </div>
            <div class="rs-order-right">
                <div class="rs-order-amount">${fmt(o.total)}</div>
                <button type="button" class="rs-btn-remove" data-rem="${o.id}">
                    <i class="ti ti-x"></i> Retirer
                </button>
            </div>
        </div>
    `).join('');

    grid.querySelectorAll('[data-rem]').forEach(btn => {
        btn.addEventListener('click', () => {
            selectedIds.delete(Number(btn.dataset.rem));
            renderAll();
        });
    });
}

function renderAvailable() {
    const orders = getAvailable();
    const grid   = document.getElementById('availableGrid');
    const count  = document.getElementById('availableCount');
    if (!grid) return;

    count.textContent = orders.length + ' visible(s)';

    if (!orders.length) {
        grid.innerHTML = '<div class="rs-empty"><i class="ti ti-search-off"></i> Aucun résultat</div>';
        return;
    }

    grid.innerHTML = orders.slice(0, 40).map(o => `
        <div class="rs-order-card">
            <div class="rs-order-info">
                <div class="rs-order-id">#${String(o.id).padStart(5,'0')} — ${o.client_name}</div>
                <div class="rs-order-meta">${o.city} · ${o.package_count} colis${o.external_barcode ? ' · ' + o.external_barcode : ''}</div>
            </div>
            <div class="rs-order-right">
                <div class="rs-order-amount">${fmt(o.total)}</div>
                <button type="button" class="rs-btn-add" data-add="${o.id}">
                    <i class="ti ti-plus"></i> Ajouter
                </button>
            </div>
        </div>
    `).join('') + (orders.length > 40 ? `<div class="rs-empty" style="grid-column:1/-1;padding:12px;font-size:11px">… et ${orders.length - 40} autres — affinez la recherche</div>` : '');

    grid.querySelectorAll('[data-add]').forEach(btn => {
        btn.addEventListener('click', () => {
            selectedIds.add(Number(btn.dataset.add));
            renderAll();
        });
    });
}

function syncHiddenInputs() {
    const container = document.getElementById('hiddenOrderInputs');
    if (!container) return;
    container.innerHTML = '';
    selectedIds.forEach(id => {
        const inp = document.createElement('input');
        inp.type  = 'hidden';
        inp.name  = 'order_ids[]';
        inp.value = id;
        container.appendChild(inp);
    });
}

function renderAll() {
    syncHiddenInputs();
    renderSelected();
    renderAvailable();
}

/* Si old() avait des données → restaurer */
@if(old('driver_id'))
    goToStep2();
@endif
</script>
@endsection
