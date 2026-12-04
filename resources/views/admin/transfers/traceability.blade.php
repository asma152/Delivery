@extends($layoutName)
@section('title','Traçabilité commande')
@section('page-title','Traçabilité commande')
@section('page-subtitle','Historique complet : statuts, transferts, runsheets, livreur')
@section('content')
@include('admin.transfers._style')
<style>
.tr-card{background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:20px;margin-bottom:0}
.tr-section{font-size:10px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin:0 0 12px}
.tr-kv{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:7px 0;border-bottom:1px solid #f1f5f9;font-size:13px}
.tr-kv:last-child{border-bottom:none}
.tr-kv strong{color:#64748b;font-weight:700;flex-shrink:0;font-size:12px}
.tr-kv span{color:#1e293b;font-weight:800;text-align:right}
.tr-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:800}
.tr-pill.green{background:#f0fdf4;color:#16a34a}
.tr-pill.red{background:#fef2f2;color:#dc2626}
.tr-pill.orange{background:#fff7ed;color:#ea580c}
.tr-pill.blue{background:#eff6ff;color:#2563eb}
.tr-pill.purple{background:#f0eeff;color:#2e2161}
.tr-pill.yellow{background:#fffbeb;color:#d97706}
.tr-pill.gray{background:#f8fafc;color:#64748b}
.tr-route{display:flex;align-items:center;gap:6px;font-size:13px;font-weight:700;flex-wrap:wrap}
.tr-route-step{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:800}
.tr-route-step.origin{background:#eef2ff;color:#4f46e5}
.tr-route-step.hub{background:#fff7ed;color:#ea580c}
.tr-route-step.final{background:#f0fdf4;color:#16a34a}
.tr-route-arr{color:#94a3b8;font-size:12px}
/* timeline */
.tr-timeline{display:grid;gap:10px}
.tr-tl{display:flex;gap:12px;padding:12px 14px;border-radius:12px;border:1px solid #f1f5f9;background:#fafcff;align-items:flex-start}
.tr-tl.danger{border-color:#fecdd3;background:#fff8f8}
.tr-tl.reset{border-color:#fbd38d;background:#fffdf3}
.tr-tl.transfer{border-color:#c7d2fe;background:#f8f9ff}
.tr-tl.delivery{border-color:#bbf7d0;background:#f8fffe}
.tr-tl-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:4px}
.tr-tl-dot.gray{background:#94a3b8}
.tr-tl-dot.green{background:#16a34a}
.tr-tl-dot.red{background:#dc2626}
.tr-tl-dot.orange{background:#ea580c}
.tr-tl-dot.blue{background:#2563eb}
.tr-tl-dot.purple{background:#2e2161}
.tr-tl-dot.yellow{background:#d97706}
.tr-tl-body{flex:1;min-width:0}
.tr-tl-title{font-size:13px;font-weight:800;color:#1e293b}
.tr-tl-meta{font-size:11px;font-weight:700;color:#94a3b8;margin-top:3px}
.tr-tl-desc{font-size:12px;font-weight:700;color:#475569;margin-top:4px}
.tr-tl-changes{margin-top:6px;display:grid;gap:3px}
.tr-tl-change{font-size:11px;color:#64748b;background:#f8fafc;border-radius:6px;padding:4px 8px}
/* table */
.tr-table{width:100%;border-collapse:collapse;font-size:12px}
.tr-table th{padding:8px 12px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9}
.tr-table td{padding:10px 12px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.tr-table tr:last-child td{border-bottom:none}
.tr-empty{padding:30px;text-align:center;color:#94a3b8;font-size:12px;font-weight:700}
</style>

<div class="tf-page tf-shell">
    <div class="tf-top">
        <div class="tf-title">
            <h2>Traçabilité commande</h2>
            <p>Entrez un ID commande, un code-barres ou une référence pour voir tout l'historique</p>
        </div>
    </div>

    {{-- Barre de recherche --}}
    <div class="tf-card">
        <div class="tf-card-body">
            <form class="tf-inline" method="GET" action="{{ route('admin.transfers.traceability.index') }}">
                <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">
                <input class="tf-field" style="flex:1;min-width:280px;font-size:14px"
                       name="q" value="{{ $search }}"
                       placeholder="ID (ex: 127), code-barres, référence interne...">
                <button class="tf-btn primary" type="submit">
                    <i class="ti ti-search"></i> Rechercher
                </button>
            </form>
        </div>
    </div>

    @if($traceOrder)
    @php
        $o = $traceOrder;
        $order = $o['order'];

        $statusPill = match(true) {
            $o['is_missing']                                          => ['red',   'Manquant'],
            str_contains($o['current_status'], 'Livré')              => ['green', $o['current_status']],
            str_contains($o['current_status'], 'Retour')             => ['red',   $o['current_status']],
            str_contains($o['current_status'], 'livraison')          => ['blue',  $o['current_status']],
            str_contains($o['current_status'], 'dépôt')              => ['purple',$o['current_status']],
            str_contains($o['current_status'], 'attente')            => ['yellow',$o['current_status']],
            default                                                  => ['gray',  $o['current_status']],
        };
        $payPill = $o['payment_status'] === 'Payé' ? ['green','Payé'] : ($o['payment_status'] === 'En attente' ? ['yellow','En attente'] : ['red','Non payé']);
    @endphp

    {{-- ═══ 1. Infos générales ═══ --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">

        {{-- Infos client & colis --}}
        <div class="tr-card">
            <div class="tr-section">📦 Commande #{{ str_pad($order->id, 5,'0',STR_PAD_LEFT) }}</div>
            <div class="tr-kv"><strong>Client</strong><span>{{ $o['client_name'] }}</span></div>
            <div class="tr-kv"><strong>Téléphone</strong><span>{{ $o['phone'] ?: '—' }}</span></div>
            <div class="tr-kv"><strong>Destination</strong>
                <span>{{ $o['city'] }}{{ $o['locality'] ? ' · '.$o['locality'] : '' }}</span>
            </div>
            @if($o['address'])
            <div class="tr-kv"><strong>Adresse</strong><span>{{ $o['address'] }}</span></div>
            @endif
            <div class="tr-kv"><strong>Contenu</strong><span>{{ $o['content'] ?: '—' }}</span></div>
            <div class="tr-kv"><strong>Montant COD</strong>
                <span style="font-size:15px;font-weight:900;color:#2e2161">{{ $o['cod_amount'] }}</span>
            </div>
            <div class="tr-kv"><strong>Type colis</strong><span>{{ $o['package_type'] ?: '—' }}</span></div>
            <div class="tr-kv"><strong>Nombre colis</strong><span>{{ $o['package_count'] }}</span></div>
            @if($o['fragile'])
            <div class="tr-kv"><strong>Fragile</strong><span class="tr-pill orange">⚠ Fragile</span></div>
            @endif
            @if($o['allow_open'])
            <div class="tr-kv"><strong>Ouverture</strong><span class="tr-pill blue">✓ Autorisée</span></div>
            @endif
            @if($o['external_barcode'])
            <div class="tr-kv"><strong>Code-barres</strong>
                <span style="font-family:monospace;font-size:12px">{{ $o['external_barcode'] }}</span>
            </div>
            @endif
            @if($o['shipper_name'])
            <div class="tr-kv"><strong>Expéditeur</strong><span>{{ $o['shipper_name'] }}</span></div>
            @endif
        </div>

        {{-- Statut & position --}}
        <div class="tr-card">
            <div class="tr-section">📍 Statut & position</div>
            <div class="tr-kv"><strong>Statut commande</strong>
                <span class="tr-pill {{ $statusPill[0] }}">● {{ $statusPill[1] }}</span>
            </div>
            <div class="tr-kv"><strong>Paiement</strong>
                <span class="tr-pill {{ $payPill[0] }}">{{ $payPill[1] }}</span>
            </div>
            <div class="tr-kv"><strong>Position actuelle</strong>
                <span>{{ $o['current_depot'] ?: 'En attente de prise en charge' }}</span>
            </div>

            @if($o['voyage_number'])
            <div style="margin-top:14px;padding:12px;background:#f8f9ff;border:1px solid #c7d2fe;border-radius:12px">
                <div class="tr-section" style="margin-bottom:8px">🚛 Dernier camion</div>
                <div class="tr-kv"><strong>Bon de chargement</strong><span>#{{ $o['voyage_number'] }}</span></div>
                @if($o['driver_name'])
                <div class="tr-kv"><strong>Chauffeur</strong><span>{{ $o['driver_name'] }}</span></div>
                @endif
                @if($o['truck_registration'])
                <div class="tr-kv"><strong>Matricule</strong>
                    <span style="font-family:monospace;font-size:13px">{{ $o['truck_registration'] }}</span>
                </div>
                @endif
            </div>
            @endif

            @if($o['notes'])
            <div class="tr-kv" style="margin-top:8px"><strong>Instructions</strong><span style="font-style:italic">{{ $o['notes'] }}</span></div>
            @endif
        </div>
    </div>

    {{-- ═══ 2. Manifestes & Chargements ═══ --}}
    @if(count($o['manifests']) || count($o['loadings']))
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">

        {{-- Manifestes --}}
        @if(count($o['manifests']))
        <div class="tr-card">
            <div class="tr-section">📋 Lots de transfert ({{ count($o['manifests']) }})</div>
            <table class="tr-table">
                <thead>
                    <tr>
                        <th>N° Lot</th>
                        <th>Type</th>
                        <th>Route</th>
                        <th>Date</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($o['manifests'] as $m)
                    <tr>
                        <td><strong style="color:#2e2161">#{{ $m['number'] }}</strong></td>
                        <td>
                            <span class="tr-pill {{ $m['type']==='Retour'?'orange':'blue' }}" style="font-size:10px;padding:2px 7px">
                                {{ $m['type'] }}
                            </span>
                        </td>
                        <td style="font-size:11px;font-weight:700;color:#334155">{{ $m['route'] }}</td>
                        <td style="color:#94a3b8;font-size:11px">{{ $m['date'] }}</td>
                        <td>
                            @php
                                $mBadge = match($m['status']){
                                    'planned'=>['gray','Planifié'],'in_scan'=>['yellow','En scan'],
                                    'in_transit'=>['blue','En transit'],'closed'=>['green','Clôturé'],
                                    default=>['gray',$m['status']]
                                };
                            @endphp
                            <span class="tr-pill {{ $mBadge[0] }}" style="font-size:10px;padding:2px 7px">{{ $mBadge[1] }}</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- Chargements --}}
        @if(count($o['loadings']))
        <div class="tr-card">
            <div class="tr-section">🚛 Chargements camion ({{ count($o['loadings']) }})</div>
            <table class="tr-table">
                <thead>
                    <tr>
                        <th>Bon</th>
                        <th>Trajet</th>
                        <th>Chauffeur</th>
                        <th>Camion</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($o['loadings'] as $l)
                    <tr>
                        <td><strong style="color:#2e2161">#{{ $l['number'] }}</strong></td>
                        <td style="font-size:11px;font-weight:700">
                            {{ $l['route'] }}
                            @if($l['departed_at'])
                                <div style="color:#94a3b8;font-size:10px">Départ: {{ $l['departed_at'] }}</div>
                            @endif
                            @if($l['arrived_at'])
                                <div style="color:#16a34a;font-size:10px">Arrivé: {{ $l['arrived_at'] }}</div>
                            @endif
                        </td>
                        <td style="font-size:12px">{{ $l['driver_name'] ?: '—' }}</td>
                        <td style="font-family:monospace;font-size:11px">{{ $l['truck_registration'] ?: '—' }}</td>
                        <td>
                            @php
                                $lBadge = match($l['status']){
                                    'loading'=>['yellow','En chargement'],'en_route'=>['blue','En route'],
                                    'arrived'=>['green','Arrivé'],default=>['gray',$l['status']]
                                };
                            @endphp
                            <span class="tr-pill {{ $lBadge[0] }}" style="font-size:10px;padding:2px 7px">{{ $lBadge[1] }}</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
    @endif

    {{-- ═══ 3. Runsheets (tournées livreur) ═══ --}}
    @if(count($o['runsheets']))
    <div class="tr-card">
        <div class="tr-section">🛵 Tournées livreur ({{ count($o['runsheets']) }})</div>
        <table class="tr-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Livreur</th>
                    <th>Ouverture</th>
                    <th>Clôture</th>
                    <th>Statut</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach($o['runsheets'] as $rs)
                <tr>
                    <td><strong>#{{ $rs['id'] }}</strong></td>
                    <td>{{ $rs['driver'] }}</td>
                    <td style="color:#94a3b8;font-size:11px">{{ $rs['opened_at'] ?: '—' }}</td>
                    <td style="color:#94a3b8;font-size:11px">{{ $rs['closed_at'] ?: 'En cours' }}</td>
                    <td>
                        <span class="tr-pill {{ $rs['status']==='closed'?'green':($rs['status']==='open'?'blue':'gray') }}" style="font-size:10px;padding:2px 7px">
                            {{ $rs['status'] === 'closed' ? 'Clôturé' : ($rs['status'] === 'open' ? 'Ouvert' : $rs['status']) }}
                        </span>
                    </td>
                    <td style="font-size:11px;color:#64748b">{{ $rs['notes'] ?: '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- ═══ 4. Timeline complète ═══ --}}
    <div class="tr-card">
        <div class="tr-section">⏱ Historique complet ({{ count($o['timeline']) }} événements)</div>
        @if(count($o['timeline']) > 0)
        <div class="tr-timeline">
            @foreach($o['timeline'] as $item)
            @php
                $action = $item['action'] ?? '';
                $title  = strtolower($item['title'] ?? '');
                $desc   = strtolower($item['description'] ?? '');

                // Couleur du point selon le type d'action
                $dotColor = 'gray';
                $tlClass  = '';
                if(str_contains($action,'status') && (str_contains($title,'livr') || str_contains($desc,'livr'))){
                    $dotColor='green'; $tlClass='delivery';
                } elseif(str_contains($action,'status') && (str_contains($title,'retour') || str_contains($desc,'retour'))){
                    $dotColor='red'; $tlClass='danger';
                } elseif(str_contains($action,'status') && (str_contains($title,'reset') || str_contains($desc,'reset') || str_contains($desc,'ré-assign'))){
                    $dotColor='yellow'; $tlClass='reset';
                } elseif(str_contains($action,'transfer') || str_contains($title,'transfert') || str_contains($title,'scan') || str_contains($desc,'dépôt')){
                    $dotColor='blue'; $tlClass='transfer';
                } elseif(str_contains($action,'status')){
                    $dotColor='purple';
                } elseif(str_contains($title,'manquant') || str_contains($desc,'manquant') || str_contains($desc,'non scann')){
                    $dotColor='red'; $tlClass='danger';
                }
            @endphp
            <div class="tr-tl {{ $tlClass }}">
                <div class="tr-tl-dot {{ $dotColor }}"></div>
                <div class="tr-tl-body">
                    <div class="tr-tl-title">{{ $item['title'] }}</div>
                    <div class="tr-tl-meta">
                        {{ $item['date'] }} à {{ $item['time'] }}
                        — Par <strong>{{ $item['actor'] }}</strong>
                    </div>
                    @if($item['description'])
                    <div class="tr-tl-desc">{{ $item['description'] }}</div>
                    @endif
                    @if(!empty($item['private_note']))
                    <div class="tr-tl-desc" style="color:#7c3aed">Note privée: {{ $item['private_note'] }}</div>
                    @endif
                    @if(!empty($item['changes']))
                    <div class="tr-tl-changes">
                        @foreach($item['changes'] as $change)
                        <div class="tr-tl-change">
                            <strong>{{ $change['label'] ?? 'Champ' }}</strong>
                            @if(isset($change['old'], $change['new']))
                                : <span style="text-decoration:line-through;color:#dc2626">{{ $change['old'] ?: '—' }}</span>
                                → <span style="color:#16a34a;font-weight:800">{{ $change['new'] ?: '—' }}</span>
                            @elseif(isset($change['value']))
                                : <span style="color:#1e293b;font-weight:800">{{ $change['value'] ?: '—' }}</span>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="tr-empty">
            <i class="ti ti-history" style="font-size:28px;display:block;margin-bottom:8px;opacity:.4"></i>
            Aucun événement historique enregistré pour cette commande.
        </div>
        @endif
    </div>

    @elseif($search !== '')
    <div class="tf-card">
        <div class="tf-empty">
            <i class="ti ti-package-off" style="font-size:28px;display:block;margin-bottom:8px"></i>
            Aucune commande trouvée pour <strong>{{ $search }}</strong>.
            <div style="margin-top:6px;font-size:12px">Vérifiez l'ID, le code-barres ou la référence.</div>
        </div>
    </div>
    @endif

</div>
@endsection
