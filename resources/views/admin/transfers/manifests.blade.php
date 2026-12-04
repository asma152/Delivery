@extends($layoutName)
@section('title', 'Lots de transfert')
@section('page-title', 'Lots de transfert')
@section('page-subtitle', 'Créez et gérez les lots inter-dépôts — routage via hub Sousse')
@section('content')
@include('admin.transfers._style')

@php
    $statusLabel = fn($v) => match((string)$v) {
        'planned' => 'Planifié', 'in_scan' => 'En scan',
        'in_transit' => 'En transit', 'closed' => 'Clôturé', default => $v
    };
    $statusClass = fn($v) => match((string)$v) {
        'planned' => 'gray', 'in_scan' => 'warn', 'in_transit' => 'blue', 'closed' => 'ok', default => 'gray'
    };
    $hubCity = $hubCity ?? 'Sousse';
    $originName = $selectedDepot?->name ?? ($isAdmin ? 'Tous les depots' : $hubCity);
    $originSubtitle = $isAdmin && !$selectedDepot ? 'Vue admin globale' : null;
    $isHub = $isFromHub ?? false;
    // Routing map pour JS (depuis le service)
    $routingMapJson = json_encode($originDepotRoutingMap ?? []);
@endphp

<style>
/* Route diagram live */
.route-diagram {
    display:flex;align-items:center;gap:10px;padding:16px 18px;
    background:linear-gradient(135deg,#f8faff,#ede9fe 200%);
    border:1.5px solid #c4b5fd;border-radius:14px;margin-top:14px;flex-wrap:wrap;
}
.route-node {
    display:flex;flex-direction:column;align-items:center;gap:5px;min-width:70px;
}
.route-node-circle {
    width:46px;height:46px;border-radius:50%;display:grid;place-items:center;
    font-size:20px;border:2.5px solid;transition:all .25s;
}
.route-node-circle.origin { border-color:#2e2161;background:#ede9fe;color:#2e2161; }
.route-node-circle.hub { border-color:#ea580c;background:#ffedd5;color:#ea580c; }
.route-node-circle.final { border-color:#059669;background:#d1fae5;color:#059669; }
.route-node-circle.inactive { border-color:#cbd5e1;background:#f8fafc;color:#94a3b8;border-style:dashed; }
.route-node-label { font-size:11px;font-weight:700;color:#334155;text-align:center;max-width:80px;word-break:break-word; }
.route-node-sub { font-size:10px;font-weight:600;color:#94a3b8;text-align:center; }
.route-arrow { font-size:22px;color:#6d28d9;flex-shrink:0;transition:color .25s; }
.route-arrow.faded { color:#cbd5e1; }
.route-leg-badge {
    display:inline-flex;align-items:center;gap:4px;padding:2px 10px;
    border-radius:999px;font-size:10px;font-weight:800;margin-top:2px;
}
.route-leg-badge.leg1 { background:#ffedd5;color:#c2410c; }
.route-leg-badge.leg2 { background:#d1fae5;color:#065f46; }
.route-leg-badge.direct { background:#dbeafe;color:#1e40af; }

/* Info box routing */
.routing-info {
    padding:13px 16px;border-radius:12px;font-size:13px;font-weight:600;
    display:flex;align-items:flex-start;gap:10px;margin-top:10px;
}
.routing-info.via-hub { background:#fff7ed;border:1.5px solid #fed7aa;color:#7c2d12; }
.routing-info.direct { background:#f0fdf4;border:1.5px solid #86efac;color:#14532d; }
.routing-info i { font-size:18px;flex-shrink:0;margin-top:1px; }
</style>

<div class="tf-page">

    {{-- FLASH --}}
    @if(session('success'))
        <div class="tf-alert ok"><i class="ti ti-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="tf-alert err"><i class="ti ti-alert-circle"></i> {{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="tf-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    {{-- HEADER --}}
    <div class="tf-header">
        <div class="tf-header-title">
            <h2>Lots de transfert</h2>
            <p>Dépôt d'origine : <strong>{{ $originName }}</strong>
                @if($isHub)
                    <span class="tf-badge hub" style="margin-left:6px"><i class="ti ti-star"></i> Hub central</span>
                @endif
            </p>
            @if($originSubtitle)
                <p>{{ $originSubtitle }}</p>
            @endif
        </div>
        <div class="tf-header-actions">
            <a class="tf-btn" href="{{ route('admin.transfers.sessions.index', ['depot_id' => $selectedDepot?->id]) }}">
                <i class="ti ti-scan"></i> Ouvrir scan
            </a>
            <button class="tf-btn primary" onclick="document.getElementById('formCreateManifest').scrollIntoView({behavior:'smooth'})">
                <i class="ti ti-plus"></i> Nouveau lot
            </button>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="tf-stats">
        <div class="tf-stat hub">
            <div class="tf-stat-icon"><i class="ti ti-packages"></i></div>
            <div class="tf-stat-val">{{ number_format((int)$manifestStats['total_parcels']) }}</div>
            <div class="tf-stat-label">Total colis</div>
        </div>
        <div class="tf-stat warn">
            <div class="tf-stat-icon"><i class="ti ti-loader-2"></i></div>
            <div class="tf-stat-val">{{ number_format((int)$manifestStats['in_progress']) }}</div>
            <div class="tf-stat-label">En cours</div>
        </div>
        <div class="tf-stat ok">
            <div class="tf-stat-icon"><i class="ti ti-circle-check"></i></div>
            <div class="tf-stat-val">{{ number_format((int)$manifestStats['delivered']) }}</div>
            <div class="tf-stat-label">Livrés</div>
        </div>
        <div class="tf-stat err">
            <div class="tf-stat-icon"><i class="ti ti-arrow-back-up"></i></div>
            <div class="tf-stat-val">{{ number_format((int)$manifestStats['returns']) }}</div>
            <div class="tf-stat-label">Retours</div>
        </div>
    </div>

    {{-- FORMULAIRE CRÉATION --}}
    <div class="tf-card" id="formCreateManifest">
        <div class="tf-card-head">
            <div>
                <h3><i class="ti ti-plus" style="margin-right:6px"></i>Créer un nouveau lot</h3>
                <p>Le système calcule automatiquement le trajet selon les règles hub Sousse</p>
            </div>
        </div>
        <div class="tf-card-body">
            <form method="POST" action="{{ route('admin.transfers.manifests.store') }}" id="manifestForm">
                @csrf
                <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">

                <div class="tf-grid tf-grid-2" style="margin-bottom:14px">
                    <div>
                        <label class="tf-label">Dépôt d'origine</label>
                        {{-- Dépôt verrouillé sur le dépôt actif — pas de choix multiple --}}
                        <input type="hidden" name="origin_depot_id"
                               id="originSelect"
                               value="{{ $selectedDepot?->id }}"
                               data-routing-city="{{ $selectedOriginRouteCity ?? $selectedDepot?->name }}"
                               data-is-hub="{{ $isFromHub ? '1' : '0' }}">
                        <div class="tf-field" style="background:#f0eeff;color:#2e2161;font-weight:800;cursor:default;border-color:#c4b5fd;display:flex;align-items:center;gap:8px">
                            <i class="ti ti-building-warehouse"></i>
                            {{ $selectedDepot?->displayLabel() ?? 'Dépôt non sélectionné' }}
                            <span style="font-size:10px;background:#2e2161;color:#fff;border-radius:6px;padding:2px 7px;margin-left:auto">
                                {{ $isFromHub ? 'HUB' : 'DÉPÔT' }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="tf-label">Type de lot</label>
                        <select class="tf-select" name="manifest_type" id="manifestType" onchange="onTypeChange(this)">
                            <option value="delivery" @selected(old('manifest_type','delivery')==='delivery')>📦 Livraison</option>
                            <option value="return" @selected(old('manifest_type')==='return')>↩️ Retour hub</option>
                        </select>
                    </div>
                </div>

                <div style="margin:-2px 0 14px;font-size:12px;color:#475569;font-weight:700">
                    Depart du lot : <span id="originRoutingCityLabel">{{ $selectedOriginLabel ?? ($selectedDepot?->displayLabel() ?? $selectedOriginRouteCity ?? $selectedDepot?->name) }}</span>
                </div>

                <div class="tf-grid tf-grid-3" style="margin-bottom:14px">
                    <div>
                        <label class="tf-label">Route / Destination <span style="color:#dc2626">*</span></label>
                        <select class="tf-select" name="destination_name" id="destSelect" onchange="updateRouteDiagram()" style="font-size:13px">
                            <option value="" @selected(old('destination_name') === null || old('destination_name') === '')>Choisir la destination finale</option>
                            @foreach($destinationOptionsForOrigin as $route)
                                <option value="{{ $route['value'] }}"
                                        data-value="{{ $route['value'] }}"
                                        @selected(old('destination_name') === $route['value'])>
                                    {{ $route['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="tf-label">Date du lot</label>
                        <input class="tf-field" type="date" name="manifest_date" value="{{ old('manifest_date', now()->toDateString()) }}">
                    </div>
                    <div>
                        <label class="tf-label">Nombre de sacs</label>
                        <select class="tf-select" name="bags_count">
                            @for($i=1;$i<=10;$i++)
                                <option value="{{ $i }}" @selected(old('bags_count',1)==$i)>{{ $i }} sac{{ $i>1?'s':'' }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                {{-- ROUTE DIAGRAM LIVE — simple Départ → Destination --}}
                <div id="routeDiagram" class="route-diagram">
                    <div class="route-node">
                        <div class="route-node-circle origin"><i class="ti ti-building-warehouse"></i></div>
                        <div class="route-node-label" id="diagramOriginLabel">{{ $selectedOriginLabel ?? ($selectedOriginRouteCity ?? $selectedDepot?->name) }}</div>
                        <div class="route-node-sub">Départ</div>
                    </div>
                    <i class="ti ti-arrow-right route-arrow"></i>
                    <div class="route-node">
                        <div class="route-node-circle final" id="diagramFinalCircle"><i class="ti ti-map-pin"></i></div>
                        <div class="route-node-label" id="diagramFinalLabel">—</div>
                        <div class="route-node-sub">Destination</div>
                    </div>
                </div>

                {{-- INFO BOX --}}
                <div id="routingInfoBox" class="routing-info direct">
                    <i class="ti ti-info-circle"></i>
                    <div id="routingInfoText">Sélectionnez une destination...</div>
                </div>

                <div style="display:flex;gap:10px;align-items:center;margin-top:16px">
                    <button class="tf-btn primary" type="submit">
                        <i class="ti ti-arrow-right"></i> Créer ce lot
                    </button>
                    <span style="font-size:12px;color:#64748b;font-weight:600">
                        Après création → page scan s'ouvre automatiquement
                    </span>
                </div>
            </form>
        </div>
    </div>

    {{-- FILTRES --}}
    <div class="tf-card">
        <div class="tf-card-body">
            <form class="tf-inline" method="GET" action="{{ route('admin.transfers.manifests.index') }}">
                <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">
                <input class="tf-field" style="flex:1;min-width:200px" name="q" value="{{ $filters['q'] }}" placeholder="N° lot, destination, chauffeur...">
                <select class="tf-select" style="width:150px" name="status">
                    <option value="">Tous statuts</option>
                    @foreach($manifestStatusOptions as $k => $v)
                        <option value="{{ $k }}" @selected($filters['status']===$k)>{{ $v }}</option>
                    @endforeach
                </select>
                <select class="tf-select" style="width:140px" name="type">
                    <option value="">Tous types</option>
                    @foreach($manifestTypeOptions as $k => $v)
                        <option value="{{ $k }}" @selected($filters['type']===$k)>{{ $v }}</option>
                    @endforeach
                </select>
                <button class="tf-btn" type="submit"><i class="ti ti-search"></i> Filtrer</button>
                <a class="tf-btn" href="{{ route('admin.transfers.manifests.index', ['depot_id' => $selectedDepot?->id]) }}">
                    <i class="ti ti-x"></i>
                </a>
            </form>
        </div>
    </div>

    {{-- TABLEAU MANIFESTES --}}
    <div class="tf-card">
        <div class="tf-table-wrap">
            <table class="tf-table">
                <thead>
                    <tr>
                        <th>N° Lot</th>
                        <th>Type</th>
                        <th>Trajet complet</th>
                        <th>Étape camion</th>
                        <th>Colis</th>
                        <th>Sacs</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($manifests as $manifest)
                    <tr>
                        <td><span class="tf-ref">#{{ $manifest->number }}</span></td>
                        <td>
                            <span class="tf-badge {{ $manifest->manifest_type === 'return' ? 'warn' : 'hub' }}">
                                {{ $manifest->manifest_type === 'return' ? '↩ Retour' : '📦 Livraison' }}
                            </span>
                        </td>
                        <td>
                            {{-- Trajet complet : Sfax → Sousse → Nabeul --}}
                            <div style="display:flex;align-items:center;gap:5px;font-size:13px;font-weight:600;flex-wrap:wrap">
                                <span style="color:#334155">{{ $manifest->originDepot?->name ?? 'Hub' }}</span>
                                <i class="ti ti-arrow-right" style="color:#94a3b8;font-size:12px"></i>
                                @if($manifest->via_hub && $manifest->final_destination_name)
                                    <span style="color:#ea580c;font-weight:700">{{ $manifest->destination_name }}</span>
                                    <i class="ti ti-arrow-right" style="color:#94a3b8;font-size:12px"></i>
                                    <span style="color:#059669;font-weight:800">{{ $manifest->final_destination_name }}</span>
                                    <span class="tf-badge warn" style="font-size:9px;padding:2px 7px">via hub</span>
                                @else
                                    <span style="color:#2e2161;font-weight:800">{{ $manifest->destination_name }}</span>
                                    <span class="tf-badge ok" style="font-size:9px;padding:2px 7px">direct</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            {{-- Étape courante + statut escale --}}
                            @if($manifest->via_hub)
                                @php
                                    $hubSt = $manifest->hub_unload_status;
                                    $leg2Done = in_array($hubSt, ['leg2_loading', 'leg2_transit']);
                                @endphp
                                @if($hubSt === 'hub_arrived')
                                    <span class="tf-badge" style="background:#ede9fe;color:#4f46e5;border-color:#c4b5fd">
                                        <i class="ti ti-transfer"></i> Escale Sousse ✓
                                    </span>
                                    <div style="font-size:10px;color:#4f46e5;font-weight:700;margin-top:2px">
                                        → Leg 2 : {{ $manifest->final_destination_name }}
                                    </div>
                                @elseif($leg2Done)
                                    <span class="tf-badge ok" style="font-size:10px">
                                        <i class="ti ti-truck"></i> Leg 2 en route → {{ $manifest->final_destination_name }}
                                    </span>
                                @else
                                    <span style="font-size:12px;color:#ea580c;font-weight:700">
                                        → Sousse (Leg 1)
                                    </span>
                                    <div style="font-size:10px;color:#94a3b8;font-weight:600">puis → {{ $manifest->final_destination_name }}</div>
                                @endif
                            @else
                                <span style="font-size:12px;color:#475569;font-weight:600">
                                    → <strong>{{ $manifest->destination_name }}</strong>
                                </span>
                                <div style="font-size:10px;color:#94a3b8;font-weight:600">Direct</div>
                            @endif
                        </td>
                        <td><strong>{{ number_format((int)($manifest->orders_count ?? $manifest->total_parcels)) }}</strong></td>
                        <td style="color:#64748b">{{ $manifest->bags_count ?? 1 }}</td>
                        <td>
                            <span class="tf-badge {{ $statusClass($manifest->status) }}">
                                {{ $statusLabel($manifest->status) }}
                            </span>
                        </td>
                        <td style="white-space:nowrap;color:#64748b;font-size:12px">
                            {{ optional($manifest->manifest_date)->format('d/m/Y') }}
                        </td>
                        <td>
                            <div style="display:flex;gap:5px">
                                <a class="tf-btn sm" href="{{ route('admin.transfers.sessions.index', ['depot_id' => $selectedDepot?->id]) }}" title="Scanner">
                                    <i class="ti ti-scan"></i>
                                </a>
                                <a class="tf-btn sm" href="{{ route('admin.transfers.manifests.print', $manifest->id) }}" target="_blank" title="Imprimer">
                                    <i class="ti ti-printer"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="tf-table-empty">
                        <i class="ti ti-inbox" style="font-size:24px;display:block;margin-bottom:6px"></i>
                        Aucun lot de transfert.
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="tf-pagination">{{ $manifests->links() }}</div>
    </div>
</div>

<script>
const HUB = '{{ $hubCity }}';
// Ville de routage du dépôt actif (ex: "Bizerte", "Sousse", ...)
const ORIGIN_ROUTING_CITY = '{{ $selectedOriginRouteCity ?? $selectedDepot?->name ?? "" }}';
const ORIGIN_DISPLAY_LABEL = '{{ $selectedOriginLabel ?? ($selectedDepot?->displayLabel() ?? ($selectedOriginRouteCity ?? $selectedDepot?->name ?? "")) }}';
const ORIGIN_NAME = ORIGIN_ROUTING_CITY; // rétrocompatibilité
const ALL_DESTS = @json($destinationOptions);

function getSelectedOriginCity() {
    // Le dépôt est verrouillé — on utilise toujours la ville de routage du dépôt actif
    return ORIGIN_ROUTING_CITY || HUB;
}

function isHubCity(city) {
    return city.toLowerCase().trim() === HUB.toLowerCase().trim();
}

// Pas de changement d'origine possible (dépôt verrouillé)
function onOriginChange(sel) { /* dépôt verrouillé */ }

function onTypeChange(sel) {
    const type = sel.value;
    const originCity = getSelectedOriginCity();
    updateDestinationOptions(originCity, type);
    updateRouteDiagram();
}

function updateDestinationOptions(originCity, type) {
    const destSel = document.getElementById('destSelect');
    if (!destSel) return;
    destSel.innerHTML = '';
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Choisir la destination finale';
    destSel.appendChild(placeholder);

    if (type === 'return') {
        const opt = document.createElement('option');
        opt.value = HUB;
        opt.textContent = 'Retour → ' + HUB + ' (Hub central)';
        destSel.appendChild(opt);
        destSel.value = HUB;
        updateRouteDiagram();
        return;
    }

    const originNorm = originCity.toLowerCase().trim();

    // Affichage avec chemin complet : "Bizerte → Sousse → Medenine (via hub)" pour les trajets indirects
    const hubNorm = HUB.toLowerCase().trim();
    ALL_DESTS.filter(d => d.toLowerCase().trim() !== originNorm).forEach(dest => {
        const opt = document.createElement('option');
        opt.value = dest;
        const isDirectToHub = dest.toLowerCase().trim() === hubNorm;
        const isFromHub     = originNorm === hubNorm;
        opt.textContent = (isDirectToHub || isFromHub)
            ? originCity + ' → ' + dest
            : originCity + ' → ' + HUB + ' → ' + dest + ' (via hub)';
        destSel.appendChild(opt);
    });

    updateRouteDiagram();
}

function updateRouteDiagram() {
    const type = document.getElementById('manifestType')?.value;
    const originCity = getSelectedOriginCity();
    const destSel = document.getElementById('destSelect');
    const destVal = destSel?.value || '';
    const isReturn = type === 'return';
    const goesViaHub = !isReturn && !isHubCity(originCity) && !isHubCity(destVal);
    const finalLabel = document.getElementById('diagramFinalLabel');
    const originLabel = document.getElementById('diagramOriginLabel');
    const finalCircle = document.getElementById('diagramFinalCircle');
    const infoBox = document.getElementById('routingInfoBox');
    const infoText = document.getElementById('routingInfoText');

    if (originLabel) {
        originLabel.textContent = ORIGIN_DISPLAY_LABEL || originCity || HUB;
    }

    if (!destVal) {
        if (finalLabel) finalLabel.textContent = '-';
        if (infoText) infoText.textContent = 'Selectionnez une destination...';
        return;
    }

    if (finalLabel) finalLabel.textContent = isReturn ? HUB : destVal;
    if (finalCircle) finalCircle.className = 'route-node-circle final';

    if (isReturn) {
        if (infoBox) infoBox.className = 'routing-info direct';
        if (infoText) infoText.innerHTML = '<strong>Lot retour</strong> - '
            + ORIGIN_DISPLAY_LABEL + ' -> <strong>' + HUB + '</strong>. Un seul camion, une seule etape.';
        return;
    }

    if (goesViaHub) {
        if (infoBox) infoBox.className = 'routing-info via-hub';
        if (infoText) infoText.innerHTML = '<strong>Trajet</strong> - '
            + ORIGIN_DISPLAY_LABEL + ' -> <strong>' + HUB + '</strong> -> <strong>' + destVal + '</strong>. '
            + 'Le passage par Sousse sera automatique.';
        return;
    }

    if (infoBox) infoBox.className = 'routing-info direct';
    if (infoText) infoText.innerHTML = '<strong>Trajet</strong> - '
        + ORIGIN_DISPLAY_LABEL + ' -> <strong>' + destVal + '</strong>. Un seul camion, un seul lot.';
}

document.addEventListener('DOMContentLoaded', () => {
    updateRouteDiagram();
});
</script>
@endsection
