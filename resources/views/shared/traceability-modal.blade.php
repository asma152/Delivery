{{-- Modal Traçabilité flottante — résultats 100% inline, aucune navigation --}}
<div id="traceModal" style="display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;background:rgba(15,23,42,.6);backdrop-filter:blur(6px)" onclick="if(event.target===this)closeTraceModal()">
    <div id="traceModalBox" style="background:#fff;border-radius:22px;width:min(96vw,740px);max-height:92vh;display:flex;flex-direction:column;box-shadow:0 32px 80px rgba(15,23,42,.25);overflow:hidden" onclick="event.stopPropagation()">

        {{-- HEADER --}}
        <div style="padding:16px 18px 12px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;gap:10px">
            <div style="display:flex;align-items:center;gap:12px">
                <div style="width:42px;height:42px;border-radius:14px;background:linear-gradient(135deg,#2e2161,#4f46e5);display:grid;place-items:center;color:#fff;font-size:20px;flex-shrink:0">
                    <i class="ti ti-route-2"></i>
                </div>
                <div>
                    <h2 style="font-size:16px;font-weight:900;margin:0;color:#1e1545">Traçabilité colis</h2>
                    <p style="margin:2px 0 0;font-size:11px;color:#94a3b8;font-weight:600">Historique complet du parcours — en temps réel</p>
                </div>
            </div>
            <button onclick="closeTraceModal()" style="width:34px;height:34px;border-radius:10px;border:1px solid #e2e8f0;background:#f8fafc;color:#64748b;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="ti ti-x"></i>
            </button>
        </div>

        {{-- SEARCH BAR --}}
        <div style="padding:12px 16px;border-bottom:1px solid #f1f5f9;flex-shrink:0">
            <div style="display:flex;gap:10px">
                <div style="flex:1;display:flex;align-items:center;gap:8px;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:12px;padding:0 14px;transition:border .15s" id="traceSearchWrap">
                    <i class="ti ti-search" style="color:#94a3b8;font-size:16px;flex-shrink:0"></i>
                    <input id="traceInput" type="text"
                        placeholder="ID commande, code-barres, ou numéro de téléphone..."
                        style="flex:1;border:none;background:transparent;font-size:14px;font-weight:600;color:#1e293b;outline:none;min-height:40px"
                        onfocus="document.getElementById('traceSearchWrap').style.borderColor='#7c3aed';document.getElementById('traceSearchWrap').style.boxShadow='0 0 0 3px rgba(124,58,237,.1)'"
                        onblur="document.getElementById('traceSearchWrap').style.borderColor='#e2e8f0';document.getElementById('traceSearchWrap').style.boxShadow='none'"
                        onkeydown="if(event.key==='Enter'){event.preventDefault();doTrace()}">
                    <button onclick="document.getElementById('traceInput').value='';document.getElementById('traceResult').style.display='none'" style="color:#cbd5e1;background:none;border:none;cursor:pointer;font-size:16px;padding:0;display:flex;align-items:center" title="Effacer">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
                <button onclick="doTrace()" style="min-height:44px;padding:0 20px;border-radius:12px;border:none;background:linear-gradient(135deg,#2e2161,#4f46e5);color:#fff;font-size:13px;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:7px;flex-shrink:0;white-space:nowrap">
                    <i class="ti ti-search"></i> Rechercher
                </button>
            </div>
        </div>

        {{-- CONTENU SCROLLABLE --}}
        <div id="traceScrollArea" style="flex:1;overflow-y:auto;padding:0">

            {{-- ÉTAT INITIAL --}}
            <div id="traceInitial" style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:48px 24px;gap:12px">
                <div style="width:64px;height:64px;border-radius:20px;background:linear-gradient(135deg,#ede9fe,#ddd6fe);display:grid;place-items:center">
                    <i class="ti ti-route-2" style="font-size:30px;color:#7c3aed"></i>
                </div>
                <strong style="font-size:15px;font-weight:900;color:#1e293b">Tracer un colis</strong>
                <p style="font-size:12px;color:#94a3b8;font-weight:600;text-align:center;max-width:300px">Saisissez l'ID de commande (ex: 1234), le code barre ou le barcode integration</p>
            </div>

            {{-- LOADING --}}
            <div id="traceLoading" style="display:none;flex-direction:column;align-items:center;justify-content:center;padding:48px 24px;gap:12px">
                <div style="width:44px;height:44px;border-radius:50%;border:3px solid #ede9fe;border-top-color:#7c3aed;animation:traceSpin 0.8s linear infinite"></div>
                <p style="font-size:13px;color:#7c3aed;font-weight:800;margin:0">Recherche en cours...</p>
            </div>

            {{-- RÉSULTAT --}}
            <div id="traceResult" style="display:none">

                {{-- CARD INFO COLIS --}}
                <div id="traceOrderCard" style="margin:16px 24px 0;background:linear-gradient(135deg,#2e2161 0%,#4f46e5 100%);border-radius:16px;padding:20px;color:#fff;position:relative;overflow:hidden">
                    <div style="position:absolute;top:-40px;right:-30px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,.06)"></div>
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;position:relative">
                        <div>
                            <div id="traceOrderId" style="font-size:13px;font-weight:800;opacity:.7;margin-bottom:4px"></div>
                            <div id="traceClientName" style="font-size:20px;font-weight:900;letter-spacing:-.01em"></div>
                            <div id="tracePhone" style="font-size:12px;opacity:.75;margin-top:3px;font-weight:600"></div>
                        </div>
                        <div id="traceStatusBadge" style="padding:5px 14px;border-radius:999px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.3);font-size:12px;font-weight:900;white-space:nowrap;flex-shrink:0"></div>
                    </div>
                    <div id="traceOrderMeta" style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:16px;position:relative"></div>
                </div>

                {{-- BANNIÈRE PERSONNEL IMPLIQUÉ --}}
                <div id="tracePersonnelCard" style="display:none;margin:10px 24px 0;border:1.5px solid #e0e7ff;border-radius:14px;background:#f5f3ff;overflow:hidden">
                    <div style="padding:8px 14px;background:#ede9fe;border-bottom:1px solid #ddd6fe;font-size:10px;font-weight:900;color:#5b21b6;text-transform:uppercase;letter-spacing:.07em;display:flex;align-items:center;gap:6px">
                        <i class="ti ti-users" style="font-size:13px"></i> Personnel impliqué
                    </div>
                    <div id="tracePersonnelList" style="padding:10px 14px;display:flex;flex-wrap:wrap;gap:8px"></div>
                </div>

                {{-- CARTE DERNIÈRE POSITION --}}
                <div id="traceLastPosCard" style="display:none;margin:10px 24px 0">
                    <div id="traceLastPosBody"></div>
                </div>

                {{-- TABS --}}
                <div id="traceTabBar" style="margin:16px 24px 0;display:flex;gap:4px;background:#f8fafc;border-radius:12px;padding:4px">
                    <button class="trace-tab active" id="tabTimeline" onclick="switchTab('timeline')" style="flex:1;min-height:44px;border:none;border-radius:9px;font-size:13px;font-weight:800;cursor:pointer;background:#fff;color:#2e2161;box-shadow:0 1px 4px rgba(15,23,42,.08)">
                        <i class="ti ti-timeline"></i> Traçabilité
                    </button>
                    <button class="trace-tab" id="tabHistory" onclick="switchTab('history')" style="flex:1;min-height:44px;border:none;border-radius:9px;font-size:13px;font-weight:800;cursor:pointer;background:transparent;color:#64748b">
                        <i class="ti ti-history"></i> Historique
                    </button>
                    <button class="trace-tab" id="tabDrivers" onclick="switchTab('drivers')" style="display:none;flex:1;min-height:44px;border:none;border-radius:9px;font-size:13px;font-weight:800;cursor:pointer;background:transparent;color:#64748b">
                        🛵 Livreurs
                    </button>
                </div>

                {{-- TAB TIMELINE --}}
                <div id="panelTimeline" style="padding:16px 24px 24px">
                    <div id="traceTimeline"></div>
                </div>

                {{-- TAB HISTORY --}}
                <div id="panelHistory" style="display:none;padding:16px 24px 24px">
                    <div id="traceHistoryList"></div>
                </div>

                {{-- TAB LIVREURS --}}
                <div id="panelDrivers" style="display:none;padding:16px 24px 24px">
                    <div id="traceDriversList"></div>
                </div>
            </div>

            {{-- VIDE --}}
            <div id="traceEmpty" style="display:none;flex-direction:column;align-items:center;justify-content:center;padding:48px 24px;gap:12px">
                <div style="width:64px;height:64px;border-radius:20px;background:#fee2e2;display:grid;place-items:center">
                    <i class="ti ti-package-off" style="font-size:30px;color:#dc2626"></i>
                </div>
                <strong style="font-size:15px;font-weight:900;color:#1e293b">Colis introuvable</strong>
                <p style="font-size:12px;color:#94a3b8;font-weight:600;text-align:center">Vérifiez l'ID, le code barre ou le numéro de commande.</p>
            </div>

        </div>
    </div>
</div>

<style>
@keyframes traceSpin{from{transform:rotate(0)}to{transform:rotate(360deg)}}
.trace-meta-item{background:rgba(255,255,255,.12);border-radius:10px;padding:10px 12px;border:1px solid rgba(255,255,255,.15)}
.trace-meta-item small{display:block;font-size:10px;font-weight:800;opacity:.65;text-transform:uppercase;letter-spacing:.06em}
.trace-meta-item strong{display:block;margin-top:3px;font-size:13px;font-weight:900}
.trace-tl-item{position:relative;padding:0 0 16px 32px}
.trace-tl-item:last-child{padding-bottom:0}
.trace-tl-item::before{content:'';position:absolute;left:10px;top:20px;bottom:0;width:2px;background:#e2e8f0}
.trace-tl-item:last-child::before{display:none}
.trace-tl-dot{position:absolute;left:4px;top:5px;width:14px;height:14px;border-radius:50%;background:#fff;border:3px solid #6d28d9;flex-shrink:0}
.trace-tl-dot.ok{border-color:#22a574;background:#d1fae5}
.trace-tl-dot.err{border-color:#e6532e;background:#fee2e2}
.trace-tl-dot.info{border-color:#2563eb;background:#dbeafe}
.trace-tl-time{font-size:10px;font-weight:800;color:#94a3b8;margin-bottom:3px}
.trace-tl-title{font-size:13px;font-weight:900;color:#1e293b;margin:0 0 2px}
.trace-tl-sub{font-size:12px;color:#64748b;font-weight:600;margin:0}
.trace-tl-actor{font-size:10px;color:#94a3b8;font-weight:700;margin-top:3px}
.trace-hist-item{display:flex;gap:12px;padding:12px 0;border-bottom:1px solid #f1f5f9}
.trace-hist-item:last-child{border-bottom:none}
.trace-hist-icon{width:32px;height:32px;border-radius:10px;display:grid;place-items:center;font-size:15px;flex-shrink:0}
.trace-hist-body{}
.trace-hist-title{font-size:13px;font-weight:800;color:#1e293b;margin:0 0 2px}
.trace-hist-desc{font-size:12px;color:#64748b;font-weight:600;margin:0}
.trace-hist-meta{font-size:10px;color:#94a3b8;font-weight:700;margin-top:3px}
.trace-tab.active{background:#fff!important;color:#2e2161!important;box-shadow:0 1px 4px rgba(15,23,42,.08)!important}
.trace-tl-dot.warn{border-color:#f97316;background:#fff7ed}
.trace-tl-dot.return{border-color:#0284c7;background:#e0f2fe}
.trace-empty-state{display:flex;flex-direction:column;align-items:center;padding:24px;color:#94a3b8;text-align:center;gap:8px}
.trace-empty-state i{font-size:28px}
.trace-empty-state p{font-size:12px;font-weight:700;margin:0}
</style>

<script>
var _traceUrl = '{{ $traceabilityUrl ?? route("admin.transfers.traceability.index") }}';
var _traceCsrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function closeTraceModal() {
    document.getElementById('traceModal').style.display = 'none';
}

function openTraceModal() {
    document.getElementById('traceModal').style.display = 'flex';
    setTimeout(() => document.getElementById('traceInput')?.focus(), 100);
}

function switchTab(tab) {
    const tabs = ['timeline', 'history', 'drivers'];
    tabs.forEach(t => {
        const capT = t.charAt(0).toUpperCase() + t.slice(1);
        const btn = document.getElementById('tab' + capT);
        const panel = document.getElementById('panel' + capT);
        if (btn) btn.classList.toggle('active', t === tab);
        if (panel) panel.style.display = t === tab ? 'block' : 'none';
    });
}

async function doTrace() {
    const query = (document.getElementById('traceInput')?.value ?? '').trim();
    if (!query) return;

    // Show loading
    ['traceInitial','traceResult','traceEmpty'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
    const loadEl = document.getElementById('traceLoading');
    if (loadEl) loadEl.style.display = 'flex';

    try {
        const url = new URL(_traceUrl);
        url.searchParams.set('q', query);
        url.searchParams.set('json', '1');

        const resp = await fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': _traceCsrf,
            }
        });

        if (!resp.ok) throw new Error('HTTP ' + resp.status);
        const data = await resp.json();

        if (loadEl) loadEl.style.display = 'none';

        if (!data.found) {
            const el = document.getElementById('traceEmpty');
            if (el) el.style.display = 'flex';
            return;
        }

        renderTraceResult(data);
        const el = document.getElementById('traceResult');
        if (el) el.style.display = 'block';

    } catch(err) {
        if (loadEl) loadEl.style.display = 'none';
        const el = document.getElementById('traceEmpty');
        if (el) el.style.display = 'flex';
        console.error('Trace error:', err);
    }
}

function renderTraceResult(data) {
    const order = data.order;
    const renderChanges = (changes) => {
        if (!Array.isArray(changes) || changes.length === 0) {
            return '';
        }

        return `
            <div class="trace-hist-meta" style="margin-top:8px;display:grid;gap:4px">
                ${changes.map((change) => {
                    const label = change.label || 'Champ';
                    if (Object.prototype.hasOwnProperty.call(change, 'old') || Object.prototype.hasOwnProperty.call(change, 'new')) {
                        return `<span><strong>${label}</strong> : ${change.old ?? '—'} → ${change.new ?? '—'}</span>`;
                    }

                    return `<span><strong>${label}</strong> : ${change.value ?? '—'}</span>`;
                }).join('')}
            </div>
        `;
    };

    // Order ID & client
    const setId = document.getElementById('traceOrderId');
    const setName = document.getElementById('traceClientName');
    const setPhone = document.getElementById('tracePhone');
    const setStatus = document.getElementById('traceStatusBadge');

    if (setId) setId.textContent = '#CMD-' + String(order.id).padStart(4, '0') + (order.external_barcode ? ' · ' + order.external_barcode : '');
    if (setName) setName.textContent = order.client_name;
    if (setPhone) setPhone.textContent = [order.phone, order.city, order.address].filter(Boolean).join(' · ');
    if (setStatus) setStatus.textContent = order.current_status;

    // Meta grid (simple : dépôt + paiement)
    const metaEl = document.getElementById('traceOrderMeta');
    if (metaEl) {
        const metas = [
            { label: 'Dépôt actuel', value: order.current_depot || 'Non défini' },
            { label: 'Destination', value: order.destination || order.city || '—' },
            { label: 'Paiement', value: (order.payment_status || '-') + (order.total ? ' · ' + parseFloat(order.total).toFixed(2) + ' TND' : '') },
        ];
        metaEl.style.gridTemplateColumns = 'repeat(3,1fr)';
        metaEl.innerHTML = metas.map(m =>
            `<div class="trace-meta-item"><small>${m.label}</small><strong>${m.value}</strong></div>`
        ).join('');
    }

    // ─── BANNIÈRE PERSONNEL IMPLIQUÉ ─────────────────────────────────────────
    const loadings  = data.loadings  || [];
    const runsheets = data.runsheets || [];

    // Construire la liste des personnes (chauffeurs + livreurs dédupliqués par nom)
    const personnelMap = new Map();

    // Chauffeurs de transport (CHG)
    loadings.forEach(l => {
        if (!l.driver_name) return;
        const key = 'chg:' + l.driver_name;
        if (!personnelMap.has(key)) {
            personnelMap.set(key, {
                type: 'chauffeur',
                emoji: '🚚',
                color: '#1e40af',
                bg: '#dbeafe',
                name: l.driver_name,
                phone: l.driver_phone || null,
                detail: l.truck_registration || null,
                rides: [],
            });
        }
        personnelMap.get(key).rides.push(l.number + ' → ' + (l.destination || l.route || ''));
    });

    // Livreurs (runsheets)
    runsheets.forEach(rs => {
        if (!rs.driver) return;
        const key = 'rs:' + rs.driver;
        if (!personnelMap.has(key)) {
            personnelMap.set(key, {
                type: 'livreur',
                emoji: '🛵',
                color: '#065f46',
                bg: '#d1fae5',
                name: rs.driver,
                phone: rs.driver_phone || null,
                detail: null,
                rides: [],
            });
        }
        const rsStatus = rs.status === 'closed' ? 'Clôturée' : rs.status === 'open' ? 'Ouverte' : rs.status || '';
        personnelMap.get(key).rides.push(rsStatus + (rs.opened_at ? ' ' + rs.opened_at : ''));
    });

    const personnelCard = document.getElementById('tracePersonnelCard');
    const personnelList = document.getElementById('tracePersonnelList');

    if (personnelMap.size > 0 && personnelCard && personnelList) {
        personnelCard.style.display = 'block';
        personnelList.innerHTML = [...personnelMap.values()].map(p => `
            <div style="flex:1;min-width:200px;background:#fff;border:1.5px solid #e2e8f0;border-radius:12px;padding:10px 12px;display:flex;align-items:flex-start;gap:10px">
                <div style="width:36px;height:36px;border-radius:10px;background:${p.bg};display:grid;place-items:center;font-size:18px;flex-shrink:0">${p.emoji}</div>
                <div style="min-width:0">
                    <div style="font-size:13px;font-weight:900;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${p.name}</div>
                    ${p.phone
                        ? `<a href="tel:${p.phone}" style="font-size:12px;font-weight:800;color:#4f46e5;text-decoration:none;display:flex;align-items:center;gap:3px"><i class="ti ti-phone" style="font-size:12px"></i> ${p.phone}</a>`
                        : `<div style="font-size:11px;color:#94a3b8;font-weight:600">Pas de numéro</div>`
                    }
                    ${p.detail ? `<div style="font-size:10px;color:#64748b;font-weight:700;margin-top:2px">🚛 ${p.detail}</div>` : ''}
                    ${p.rides.length > 0 ? `<div style="font-size:10px;color:#94a3b8;font-weight:600;margin-top:2px">${p.rides.join(' · ')}</div>` : ''}
                </div>
            </div>`).join('');
    } else if (personnelCard) {
        personnelCard.style.display = 'none';
    }

    // ─── CARTE DERNIÈRE POSITION ─────────────────────────────────────────────
    const lastPosCard = document.getElementById('traceLastPosCard');
    const lastPosBody = document.getElementById('traceLastPosBody');
    if (lastPosCard && lastPosBody) {
        const tl     = data.timeline || [];
        const last   = tl.length > 0 ? tl[tl.length - 1] : null;
        const depot  = order.current_depot || '';
        const status = order.current_status || '';

        // Couleur du badge statut + bordure accent selon statut
        const statusLower = status.toLowerCase();
        let sBg = '#f1f5f9', sTxt = '#475569', borderColor = '#c4b5fd';
        if      (statusLower.includes('livré') && !statusLower.includes('non')) { sBg='#d1fae5'; sTxt='#065f46'; borderColor='#6ee7b7'; }
        else if (statusLower.includes('livraison') || statusLower.includes('en cours'))  { sBg='#dbeafe'; sTxt='#1d4ed8'; borderColor='#93c5fd'; }
        else if (statusLower.includes('dépôt') || statusLower.includes('depot'))         { sBg='#ede9fe'; sTxt='#5b21b6'; borderColor='#c4b5fd'; }
        else if (statusLower.includes('retour'))  { sBg='#fff7ed'; sTxt='#c2410c'; borderColor='#fdba74'; }
        else if (statusLower.includes('annul'))   { sBg='#fee2e2'; sTxt='#dc2626'; borderColor='#fca5a5'; }
        else if (statusLower.includes('attente')) { sBg='#fef3c7'; sTxt='#d97706'; borderColor='#fde68a'; }

        const dateStr = last
            ? (last.date || '') + (last.time ? ' · ' + last.time : '')
            : '—';
        const descStr = last ? (last.description || last.title || '—') : '—';

        lastPosBody.innerHTML = `
            <div style="border:2px solid ${borderColor};border-radius:14px;background:#fff;overflow:hidden">
                <div style="padding:8px 14px 7px;background:linear-gradient(90deg,#f5f3ff,#ede9fe);border-bottom:1px solid ${borderColor};display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
                    <span style="font-size:10.5px;font-weight:900;color:#5b21b6;text-transform:uppercase;letter-spacing:.07em;display:flex;align-items:center;gap:5px">
                        <i class="ti ti-map-pin" style="font-size:13px"></i> Dernière position
                    </span>
                    <span style="padding:2px 10px;border-radius:999px;font-size:11px;font-weight:900;background:${sBg};color:${sTxt}">${status || '—'}</span>
                </div>
                <div style="padding:12px 14px;display:flex;align-items:center;gap:12px">
                    <div style="width:44px;height:44px;border-radius:13px;background:linear-gradient(135deg,#4f46e5,#7c3aed);display:grid;place-items:center;font-size:22px;flex-shrink:0">📍</div>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:16px;font-weight:900;color:#1e1545;margin-bottom:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${depot || '—'}</div>
                        <div style="font-size:11px;font-weight:800;color:#94a3b8;margin-bottom:2px">🕐 ${dateStr}</div>
                        <div style="font-size:12px;font-weight:700;color:#475569;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${descStr}</div>
                    </div>
                </div>
            </div>
        `;
        lastPosCard.style.display = 'block';
    }

    // Tab "Livreurs" — peupler et afficher/masquer le bouton selon disponibilité
    const tabDriversBtn = document.getElementById('tabDrivers');
    const driversListEl = document.getElementById('traceDriversList');
    const allPersonnel = [...personnelMap.values()];
    if (tabDriversBtn) tabDriversBtn.style.display = allPersonnel.length > 0 ? 'flex' : 'none';
    if (driversListEl) {
        if (allPersonnel.length > 0) {
            driversListEl.innerHTML = `<div style="display:grid;gap:10px">
                ${allPersonnel.map(p => `
                <div style="border:1.5px solid #e2e8f0;border-radius:14px;padding:14px 16px;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
                    <div style="width:48px;height:48px;border-radius:14px;background:${p.bg};display:grid;place-items:center;font-size:24px;flex-shrink:0">${p.emoji}</div>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:15px;font-weight:900;color:#1e293b">${p.name}</div>
                        ${p.phone
                            ? `<a href="tel:${p.phone}" style="font-size:13px;font-weight:800;color:#4f46e5;text-decoration:none;display:flex;align-items:center;gap:4px;margin-top:2px"><i class="ti ti-phone" style="font-size:13px"></i> ${p.phone}</a>`
                            : `<div style="font-size:12px;color:#94a3b8;font-weight:600;margin-top:2px">Aucun numéro de téléphone enregistré</div>`
                        }
                        ${p.detail ? `<div style="font-size:11px;color:#475569;font-weight:700;margin-top:3px">🚛 Camion : ${p.detail}</div>` : ''}
                    </div>
                    <div style="text-align:right;flex-shrink:0">
                        <span style="padding:3px 10px;border-radius:20px;font-size:10px;font-weight:900;background:${p.bg};color:${p.color}">${p.type === 'chauffeur' ? 'Transport' : 'Livraison'}</span>
                        ${p.rides.length > 0 ? `<div style="font-size:10px;color:#94a3b8;margin-top:4px;font-weight:600;max-width:140px;text-align:right">${p.rides.join('<br>')}</div>` : ''}
                    </div>
                </div>`).join('')}
            </div>`;
        } else {
            driversListEl.innerHTML = '<div class="trace-empty-state"><i class="ti ti-user-off"></i><p>Aucun personnel trouvé pour ce colis.</p></div>';
        }
    }

    // ─── TIMELINE ───────────────────────────────────────────────────────────
    const tlEl = document.getElementById('traceTimeline');
    if (tlEl) {
        const timeline = data.timeline || [];
        if (timeline.length === 0) {
            tlEl.innerHTML = '<div class="trace-empty-state"><i class="ti ti-timeline"></i><p>Aucun événement transfert trouvé pour ce colis.</p></div>';
        } else {
            tlEl.innerHTML = timeline.map((item, idx) => {
                const type    = item.type || '';
                const title   = (item.title || '').toLowerCase();
                const desc    = (item.description || '').toLowerCase();
                const allText = title + ' ' + desc + ' ' + type;

                // ── Détection du type d'événement ─────────────────────────
                const isRunsheetClosed = type === 'runsheet_closed' || allText.includes('tournée clôturée') || (allText.includes('non livr') && allText.includes('tourn'));
                const isDepotReturn    = type === 'depot_return'    || (allText.includes('retour') && allText.includes('dépôt'));
                const isDelivered      = type === 'delivery'        || title.includes('livr') && !title.includes('non');
                const isMissing        = allText.includes('manquant') || desc.includes('non scann');
                const isFirst          = idx === 0;

                // ── Dot couleur ────────────────────────────────────────────
                let dotClass = 'info';
                let dotStyle = '';
                if (isMissing)        { dotClass = 'err'; }
                else if (isRunsheetClosed) { dotStyle = 'border-color:#f97316;background:#fff7ed'; }
                else if (isDepotReturn)    { dotStyle = 'border-color:#0284c7;background:#e0f2fe'; }
                else if (isDelivered)      { dotClass = 'ok'; }
                else if (isFirst)          { dotClass = 'ok'; }

                // ── Badge événement spécial ────────────────────────────────
                let badgeHtml = '';
                if (isRunsheetClosed) {
                    badgeHtml = `<span style="display:inline-flex;align-items:center;gap:4px;margin-top:4px;padding:2px 9px;border-radius:999px;font-size:9.5px;font-weight:900;background:#fff7ed;color:#c2410c;border:1px solid #fed7aa">
                        ❌ Non livré
                    </span>`;
                } else if (isDepotReturn) {
                    badgeHtml = `<span style="display:inline-flex;align-items:center;gap:4px;margin-top:4px;padding:2px 9px;border-radius:999px;font-size:9.5px;font-weight:900;background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd">
                        ↩ Retour dépôt
                    </span>`;
                } else if (isDelivered) {
                    badgeHtml = `<span style="display:inline-flex;align-items:center;gap:4px;margin-top:4px;padding:2px 9px;border-radius:999px;font-size:9.5px;font-weight:900;background:#d1fae5;color:#065f46;border:1px solid #a7f3d0">
                        ✅ Livré
                    </span>`;
                }

                // ── Wrapper spécial pour les événements clés ──────────────
                let wrapStyle = '';
                if (isRunsheetClosed) {
                    wrapStyle = 'background:#fff7ed;border:1.5px solid #fed7aa;border-radius:12px;padding:10px 12px;margin-bottom:4px';
                } else if (isDepotReturn) {
                    wrapStyle = 'background:#f0f9ff;border:1.5px solid #bae6fd;border-radius:12px;padding:10px 12px;margin-bottom:4px';
                }

                // ── Affichage transition de statut ─────────────────────────
                const statusChange = Array.isArray(item.changes)
                    ? item.changes.find(c => (c.label || '').toLowerCase().includes('statut'))
                    : null;
                const statusHtml = statusChange
                    ? `<div style="margin-top:5px;display:inline-flex;align-items:center;gap:5px;font-size:10.5px;font-weight:800;color:#475569">
                           <span style="padding:1px 7px;border-radius:6px;background:#f1f5f9;color:#475569">${statusChange.old || '—'}</span>
                           <span style="color:#94a3b8">→</span>
                           <span style="padding:1px 7px;border-radius:6px;background:#dbeafe;color:#1d4ed8">${statusChange.new || '—'}</span>
                       </div>`
                    : '';

                return `
                <div class="trace-tl-item">
                    <div class="trace-tl-dot ${dotClass}" style="${dotStyle}"></div>
                    <div class="trace-tl-time">${item.date || ''} ${item.time || ''}</div>
                    <div ${wrapStyle ? `style="${wrapStyle}"` : ''}>
                        <p class="trace-tl-title">${item.title || ''}</p>
                        <p class="trace-tl-sub">${item.description || ''}</p>
                        ${statusHtml}
                        ${badgeHtml}
                        <div class="trace-tl-actor" style="margin-top:4px">Par ${item.actor || 'Système'}${item.synthetic ? ' <span style="font-size:9px;color:#94a3b8;font-weight:600">(synthétique)</span>' : ''}</div>
                        ${item.private_note ? `<div class="trace-tl-actor" style="color:#f97316">📝 ${item.private_note}</div>` : ''}
                        ${renderChanges((item.changes || []).filter(c => !(c.label||'').toLowerCase().includes('statut')))}
                    </div>
                </div>`;
            }).join('');
        }
    }

    // ─── HISTORIQUE ─────────────────────────────────────────────────────────
    const histEl = document.getElementById('traceHistoryList');
    if (histEl) {
        const history = data.history || [];
        if (history.length === 0) {
            histEl.innerHTML = '<div class="trace-empty-state"><i class="ti ti-history"></i><p>Aucun historique disponible.</p></div>';
        } else {
            const iconMap = {
                'depot_return':     ['ti-home-move',      '#e0f2fe', '#0369a1'],
                'runsheet_closed':  ['ti-bike-off',        '#fff7ed', '#c2410c'],
                'transfer':         ['ti-transfer',        '#ede9fe', '#7c3aed'],
                'arrived':          ['ti-map-pin',         '#d1fae5', '#059669'],
                'loaded':           ['ti-truck-loading',   '#dbeafe', '#2563eb'],
                'unload':           ['ti-package-import',  '#ccfbf1', '#0d9488'],
                'missing':          ['ti-alert-triangle',  '#fee2e2', '#dc2626'],
                'scan':             ['ti-scan',            '#fef3c7', '#d97706'],
                'delivery':         ['ti-circle-check',    '#d1fae5', '#059669'],
                'status':           ['ti-refresh',         '#f1f5f9', '#475569'],
                'inventory':        ['ti-clipboard-check', '#fff7ed', '#ea580c'],
                'accepted':         ['ti-package-import',  '#d1fae5', '#059669'],
                'call':             ['ti-phone-call',      '#ede9fe', '#7c3aed'],
                'whatsapp':         ['ti-brand-whatsapp',  '#dcfce7', '#16a34a'],
            };

            histEl.innerHTML = history.map(h => {
                const type    = h.type || '';
                const action  = (h.action || '').toLowerCase();
                const allText = action + ' ' + (h.title||'').toLowerCase() + ' ' + (h.description||'').toLowerCase();

                // Détection spécifique
                const isNonLivr   = type === 'runsheet_closed' || allText.includes('non livr') || allText.includes('tournée clôt');
                const isRetDepot  = type === 'depot_return'    || (allText.includes('retour') && allText.includes('dépôt'));
                const isDelivered = type === 'delivery'        || (allText.includes('livr') && !allText.includes('non'));

                // Icon
                let iconData = ['ti-circle-dot', '#f1f5f9', '#64748b'];
                if      (isNonLivr)  iconData = iconMap['runsheet_closed'];
                else if (isRetDepot) iconData = iconMap['depot_return'];
                else if (isDelivered) iconData = iconMap['delivery'];
                else {
                    for (const [key, val] of Object.entries(iconMap)) {
                        if (action.includes(key)) { iconData = val; break; }
                    }
                }

                // Badges
                let badges = '';
                if (isNonLivr)  badges += `<span style="display:inline-flex;align-items:center;gap:3px;padding:1px 7px;border-radius:999px;font-size:9px;font-weight:900;background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;margin-right:4px">❌ Non livré</span>`;
                if (isRetDepot) badges += `<span style="display:inline-flex;align-items:center;gap:3px;padding:1px 7px;border-radius:999px;font-size:9px;font-weight:900;background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;margin-right:4px">↩ Retour dépôt</span>`;
                if (isDelivered) badges += `<span style="display:inline-flex;align-items:center;gap:3px;padding:1px 7px;border-radius:999px;font-size:9px;font-weight:900;background:#d1fae5;color:#065f46;border:1px solid #a7f3d0">✅ Livré</span>`;

                // Afficher changement de statut
                const statusChange = Array.isArray(h.changes)
                    ? h.changes.find(c => (c.label || '').toLowerCase().includes('statut'))
                    : null;
                const statusHtml = statusChange
                    ? `<div style="margin-top:4px;display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:800;color:#475569">
                           <span style="padding:1px 6px;border-radius:6px;background:#f1f5f9">${statusChange.old || '—'}</span>
                           <span style="color:#94a3b8">→</span>
                           <span style="padding:1px 6px;border-radius:6px;background:#dbeafe;color:#1d4ed8">${statusChange.new || '—'}</span>
                       </div>`
                    : '';

                return `
                <div class="trace-hist-item">
                    <div class="trace-hist-icon" style="background:${iconData[1]};color:${iconData[2]}">
                        <i class="ti ${iconData[0]}"></i>
                    </div>
                    <div class="trace-hist-body" style="flex:1">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;flex-wrap:wrap">
                            <p class="trace-hist-title">${h.title || h.action || ''}</p>
                            ${badges ? `<div style="display:flex;flex-wrap:wrap;gap:3px">${badges}</div>` : ''}
                        </div>
                        <p class="trace-hist-desc">${h.description || ''}</p>
                        ${statusHtml}
                        <div class="trace-hist-meta">Par ${h.actor || 'Système'} · ${h.date || ''} ${h.time || ''}</div>
                        ${h.private_note ? `<div class="trace-hist-meta" style="color:#f97316">📝 ${h.private_note}</div>` : ''}
                        ${renderChanges((h.changes||[]).filter(c => !(c.label||'').toLowerCase().includes('statut')))}
                    </div>
                </div>`;
            }).join('');
        }
    }

    // Reset to timeline tab
    switchTab('timeline');
}

// Keyboard shortcut
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeTraceModal();
});
</script>
