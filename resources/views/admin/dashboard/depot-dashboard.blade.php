@extends($layoutName)
@section('title', 'Tableau de bord depot')
@section('page-title', 'Tableau de bord')
@section('page-subtitle', 'Apercu global de votre depot')
@section('content')

<style>
.dd-page{display:grid;gap:18px}
.dd-welcome{background:linear-gradient(135deg,#2e2161 0%,#4f46e5 100%);border-radius:20px;padding:28px 32px;color:#fff;position:relative;overflow:hidden}
.dd-welcome::before{content:'';position:absolute;top:-60px;right:-40px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.06);pointer-events:none}
.dd-welcome::after{content:'';position:absolute;bottom:-80px;left:40%;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.04);pointer-events:none}
.dd-welcome h2{font-size:22px;font-weight:900;margin:0 0 4px;letter-spacing:-.01em}
.dd-welcome p{font-size:13px;opacity:.8;margin:0}
.dd-welcome .dd-depot-pill{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:999px;padding:4px 14px;font-size:12px;font-weight:800;margin-bottom:12px}

.dd-kpi-grid-main{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:10px}
.dd-kpi-grid-sec{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.dd-kpi-grid-sec .dd-kpi{padding:14px 16px}
.dd-kpi-grid-sec .dd-kpi-icon{width:36px;height:36px;font-size:18px;margin-bottom:10px;border-radius:10px}
.dd-kpi-grid-sec .dd-kpi-value{font-size:22px}
.dd-kpi-grid-sec .dd-kpi-label{font-size:10px}
.dd-kpi-grid-sec .dd-kpi-sub{font-size:10px}
.dd-kpi{background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:20px;position:relative;overflow:hidden;transition:box-shadow .18s,transform .18s}
.dd-kpi:hover{box-shadow:0 8px 28px rgba(15,23,42,.1);transform:translateY(-2px)}
.dd-kpi-icon{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;font-size:22px;margin-bottom:14px}
.dd-kpi-value{font-size:28px;font-weight:900;letter-spacing:-.02em;line-height:1}
.dd-kpi-label{font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-top:4px}
.dd-kpi-sub{font-size:11px;font-weight:700;color:#94a3b8;margin-top:3px}

.dd-kpi.purple .dd-kpi-icon{background:#ede9fe;color:#6d28d9}
.dd-kpi.purple .dd-kpi-value{color:#4c1d95}
.dd-kpi.green .dd-kpi-icon{background:#d1fae5;color:#059669}
.dd-kpi.green .dd-kpi-value{color:#065f46}
.dd-kpi.blue .dd-kpi-icon{background:#dbeafe;color:#2563eb}
.dd-kpi.blue .dd-kpi-value{color:#1e3a8a}
.dd-kpi.orange .dd-kpi-icon{background:#ffedd5;color:#ea580c}
.dd-kpi.orange .dd-kpi-value{color:#9a3412}
.dd-kpi.red .dd-kpi-icon{background:#fee2e2;color:#dc2626}
.dd-kpi.red .dd-kpi-value{color:#7f1d1d}
.dd-kpi.teal .dd-kpi-icon{background:#ccfbf1;color:#0d9488}
.dd-kpi.teal .dd-kpi-value{color:#134e4a}
.dd-kpi.slate .dd-kpi-icon{background:#f1f5f9;color:#475569}
.dd-kpi.slate .dd-kpi-value{color:#1e293b}
.dd-kpi.yellow .dd-kpi-icon{background:#fef3c7;color:#d97706}
.dd-kpi.yellow .dd-kpi-value{color:#78350f}

.dd-section-title{font-size:14px;font-weight:900;color:#1e293b;padding:0 0 8px;border-bottom:2px solid #e8edf5;display:flex;align-items:center;gap:8px}
.dd-quick-links{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.dd-ql-drivers{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:10px}
.dd-ql.driver-card{border-color:#dbeafe}
.dd-ql.driver-card:hover{border-color:#2563eb;background:#eff6ff;box-shadow:0 4px 16px rgba(37,99,235,.08)}
.dd-ql.driver-card i{color:#2563eb}
.dd-ql-section-lbl{font-size:11px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:6px;margin-top:14px;display:flex;align-items:center;gap:6px}
.dd-ql-section-lbl i{font-size:13px}
.dd-ql{background:#fff;border:1.5px solid #e8edf5;border-radius:14px;padding:16px;display:flex;flex-direction:column;align-items:flex-start;gap:8px;text-decoration:none;color:#1e293b;transition:all .18s}
.dd-ql:hover{border-color:#6d28d9;background:#faf8ff;box-shadow:0 4px 16px rgba(109,40,217,.08)}
.dd-ql i{font-size:24px;color:#6d28d9}
.dd-ql strong{font-size:13px;font-weight:900}
.dd-ql span{font-size:11px;color:#94a3b8;font-weight:600}

@media(max-width:1024px){
    .dd-kpi-grid-main,.dd-kpi-grid-sec{grid-template-columns:repeat(2,1fr)}
    .dd-quick-links,.dd-ql-drivers{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:600px){
    .dd-kpi-grid-main,.dd-kpi-grid-sec{grid-template-columns:1fr 1fr}
    .dd-quick-links,.dd-ql-drivers{grid-template-columns:1fr 1fr}
    .dd-kpi{padding:14px}
    .dd-kpi-value{font-size:22px}
    .dd-kpi-icon{width:36px;height:36px;font-size:18px;margin-bottom:10px}
    .dd-welcome{padding:18px 16px;border-radius:14px}
    .dd-welcome h2{font-size:17px}
    .dd-welcome p{font-size:12px}
    .dd-ql{padding:12px}
    .dd-ql strong{font-size:12px}
}
@media(max-width:360px){
    .dd-kpi-grid-main,.dd-kpi-grid-sec,.dd-quick-links,.dd-ql-drivers{grid-template-columns:1fr}
}
</style>

@php
    $hour = now()->hour;
    $greet = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon apres-midi' : 'Bonsoir');
    $userName = auth()->user()->name ?? 'Responsable';
    $isGlobalView = (bool) ($isGlobalView ?? false);
    $depotLabel = $isGlobalView
        ? 'Tous les depots'
        : ($depot?->displayLabel() ?? 'Depot non attribue');
    $activityLabel = $isGlobalView
        ? 'Apercu de l activite de tous les depots'
        : 'Apercu de l activite de votre depot';
    $pickupScopeLabel = $isGlobalView
        ? 'Tous les colis de tous les depots'
        : 'Tous les colis de ce depot';
    $depotRouteParams = $isGlobalView || !$depot?->id ? [] : ['depot_id' => $depot->id];
@endphp

<div class="dd-page">
    {{-- WELCOME BANNER --}}
    <div class="dd-welcome">
        <div class="dd-depot-pill"><i class="ti ti-building-warehouse"></i> {{ $depotLabel }}</div>
        <h2>{{ $greet }}, {{ $userName }} 👋</h2>
        <p>{{ $activityLabel }} — {{ now()->format('d/m/Y') }}</p>
    </div>

    {{-- KPIs --}}
    <div>
        <div class="dd-section-title"><i class="ti ti-chart-bar"></i> Indicateurs cles</div>
        <div style="margin-top:12px">

            {{-- Rangée principale : 4 grands KPIs --}}
            <div class="dd-kpi-grid-main">
                <div class="dd-kpi purple">
                    <div class="dd-kpi-icon"><i class="ti ti-package"></i></div>
                    <div class="dd-kpi-value">{{ number_format($stats['total_pickups']) }}</div>
                    <div class="dd-kpi-label">Total pick-up</div>
                    <div class="dd-kpi-sub">{{ $pickupScopeLabel }}</div>
                </div>
                <div class="dd-kpi green">
                    <div class="dd-kpi-icon"><i class="ti ti-circle-check"></i></div>
                    <div class="dd-kpi-value">{{ number_format($stats['delivered']) }}</div>
                    <div class="dd-kpi-label">Livres</div>
                    <div class="dd-kpi-sub">Commandes delivrees</div>
                </div>
                <div class="dd-kpi blue">
                    <div class="dd-kpi-icon"><i class="ti ti-building-warehouse"></i></div>
                    <div class="dd-kpi-value">{{ number_format($stats['at_depot']) }}</div>
                    <div class="dd-kpi-label">Au depot</div>
                    <div class="dd-kpi-sub">En attente de sortie</div>
                </div>
                <div class="dd-kpi teal">
                    <div class="dd-kpi-icon"><i class="ti ti-motorbike"></i></div>
                    <div class="dd-kpi-value">{{ number_format($stats['in_delivery']) }}</div>
                    <div class="dd-kpi-label">En livraison</div>
                    <div class="dd-kpi-sub">Chez les livreurs</div>
                </div>
            </div>

            {{-- Rangée secondaire : 4 KPIs plus petits --}}
            <div class="dd-kpi-grid-sec">
                <div class="dd-kpi orange">
                    <div class="dd-kpi-icon"><i class="ti ti-truck"></i></div>
                    <div class="dd-kpi-value">{{ number_format($stats['in_transit']) }}</div>
                    <div class="dd-kpi-label">En transit</div>
                    <div class="dd-kpi-sub">Inter-depot / Inter-retour</div>
                </div>
                <div class="dd-kpi red">
                    <div class="dd-kpi-icon"><i class="ti ti-arrow-back-up"></i></div>
                    <div class="dd-kpi-value">{{ number_format($stats['returns']) }}</div>
                    <div class="dd-kpi-label">Retournes</div>
                    <div class="dd-kpi-sub">Retour depot / final / recu</div>
                </div>
                <div class="dd-kpi yellow">
                    <div class="dd-kpi-icon"><i class="ti ti-alert-triangle"></i></div>
                    <div class="dd-kpi-value">{{ number_format($stats['anomalies']) }}</div>
                    <div class="dd-kpi-label">Anomalies</div>
                    <div class="dd-kpi-sub">Perdu / endommage / investigation</div>
                </div>
                <div class="dd-kpi slate">
                    <div class="dd-kpi-icon"><i class="ti ti-transfer"></i></div>
                    <div class="dd-kpi-value">{{ number_format($stats['manifests_active']) }}</div>
                    <div class="dd-kpi-label">Manifestes actifs</div>
                    <div class="dd-kpi-sub">{{ $stats['manifests_closed_today'] }} cloture(s) aujourd'hui</div>
                </div>
            </div>

        </div>
    </div>

    {{-- WIDGET CAISSE DU JOUR --}}
    @if(isset($cashRegister))
    @php
        $cashClosed = !$cashRegister->isOpen();
        $cashExpected = (float) $cashRegister->total_expected;
        $cashReceived = (float) $cashRegister->total_received;
        $cashMissing = (float) $cashRegister->total_missing;
        $cashEntries = $cashRegister->entries ?? collect();
        $cashColors = ['#2e2161','#7c3aed','#059669','#2563eb','#d97706','#dc2626','#0d9488','#ea580c'];
        $cashMissingDrivers = $cashEntries->filter(fn($e) => $e->status === 'missing');
    @endphp
    <div>
        <div class="dd-section-title" style="margin-bottom:12px">
            <i class="ti ti-cash-register"></i> Caisse du jour
            <a href="{{ route('admin.cash.index') }}" style="margin-left:auto;font-size:12px;font-weight:700;color:#4f46e5;text-decoration:none">
                Gérer la caisse <i class="ti ti-arrow-right" style="font-size:12px"></i>
            </a>
        </div>

        <div style="background:linear-gradient(135deg,#2e2161 0%,#4f46e5 100%);border-radius:18px;overflow:hidden;box-shadow:0 4px 20px rgba(46,33,97,.2)">
            {{-- Header --}}
            <div style="padding:18px 22px;display:flex;align-items:center;justify-content:space-between;color:#fff">
                <div>
                    <div style="font-size:13px;font-weight:800;opacity:.8">{{ $depot?->name ?? 'Dépôt' }} — {{ now()->format('d/m/Y') }}</div>
                    <div style="font-size:11px;opacity:.6;margin-top:2px">Caisse du {{ now()->translatedFormat('l') }}</div>
                </div>
                <span style="padding:5px 14px;border-radius:999px;font-size:12px;font-weight:800;{{ $cashClosed ? 'background:rgba(0,0,0,.25);border:1px solid rgba(255,255,255,.2)' : 'background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.35)' }};color:#fff">
                    <i class="ti ti-{{ $cashClosed ? 'lock' : 'lock-open' }}"></i>
                    {{ $cashClosed ? 'Clôturée' : 'Ouverte' }}
                </span>
            </div>

            {{-- KPIs --}}
            <div style="display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid rgba(255,255,255,.1)">
                <div style="padding:14px 18px;color:#fff;border-right:1px solid rgba(255,255,255,.1)">
                    <div style="font-size:10px;font-weight:700;opacity:.65;text-transform:uppercase;letter-spacing:.06em">Solde total du jour</div>
                    <div style="font-size:20px;font-weight:800;margin-top:5px">{{ number_format($cashExpected, 0, ',', ' ') }} <span style="font-size:13px;opacity:.8">TND</span></div>
                    <div style="font-size:10px;opacity:.55;margin-top:2px">Commandes livrees du jour</div>
                </div>
                <div style="padding:14px 18px;color:#fff;border-right:1px solid rgba(255,255,255,.1)">
                    <div style="font-size:10px;font-weight:700;opacity:.65;text-transform:uppercase;letter-spacing:.06em">Reçu livreurs</div>
                    <div style="font-size:20px;font-weight:800;margin-top:5px;color:#6ee7b7">{{ number_format($cashReceived, 0, ',', ' ') }} <span style="font-size:13px">TND</span></div>
                    <div style="font-size:10px;opacity:.55;margin-top:2px">{{ $cashEntries->where('status','complete')->count() }} livreur(s) remis</div>
                </div>
                <div style="padding:14px 18px;color:#fff">
                    <div style="font-size:10px;font-weight:700;opacity:.65;text-transform:uppercase;letter-spacing:.06em">Manque total</div>
                    <div style="font-size:20px;font-weight:800;margin-top:5px;color:{{ $cashMissing > 0 ? '#fca5a5' : '#6ee7b7' }}">
                        {{ number_format($cashMissing, 0, ',', ' ') }} <span style="font-size:13px">TND</span>
                    </div>
                    <div style="font-size:10px;opacity:.55;margin-top:2px">{{ $cashEntries->where('status','missing')->count() }} livreur(s) en écart</div>
                </div>
            </div>

            {{-- Alerte --}}
            @if($cashMissingDrivers->isNotEmpty())
                <div style="padding:10px 18px;background:rgba(251,191,36,.15);border-top:1px solid rgba(251,191,36,.25);font-size:12px;font-weight:700;color:#fde68a;display:flex;align-items:center;gap:8px">
                    <i class="ti ti-alert-triangle"></i>
                    <span>Manque détecté : {{ $cashMissingDrivers->map(fn($e) => $e->driver?->name ?? '?')->implode(', ') }} — vérifier la remise</span>
                </div>
            @endif

            {{-- Livreurs --}}
            <div style="background:#fff;border-radius:0 0 18px 18px">
                @if($cashEntries->isNotEmpty())
                    <div style="padding:10px 18px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;display:flex;justify-content:space-between;border-bottom:1px solid #f1f5f9">
                        <span>Remises par livreur</span>
                        <span>Attendu vs Reçu</span>
                    </div>
                    @foreach($cashEntries->take(4) as $ci => $ce)
                        @php
                            $cc = $cashColors[$ci % count($cashColors)];
                            $ceParts = explode(' ', trim($ce->driver?->name ?? '?'));
                            $ceInit = strtoupper(mb_substr($ceParts[0] ?? '?', 0, 1) . mb_substr($ceParts[1] ?? '', 0, 1));
                        @endphp
                        <div style="display:flex;align-items:center;gap:12px;padding:11px 18px;border-bottom:1px solid #f8fafc">
                            <div style="width:36px;height:36px;border-radius:50%;background:{{ $cc }};display:grid;place-items:center;font-size:12px;font-weight:800;color:#fff;flex-shrink:0">{{ $ceInit }}</div>
                            <div style="flex:1;min-width:0">
                                <div style="font-size:13px;font-weight:700;color:#1e293b">{{ $ce->driver?->name ?? '—' }}</div>
                                <div style="font-size:11px;color:#94a3b8;font-weight:600">{{ $ce->parcels_count }} colis</div>
                            </div>
                            <div style="text-align:right">
                                <div style="font-size:11px;color:#94a3b8;font-weight:600">{{ number_format($ce->expected_amount,0,',',' ') }} TND</div>
                                @if($ce->received_amount !== null)
                                    <div style="font-size:13px;font-weight:800;color:{{ $ce->status === 'missing' ? '#dc2626' : '#059669' }}">
                                        {{ number_format($ce->received_amount,0,',',' ') }} TND
                                    </div>
                                @endif
                            </div>
                            <span style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:800;{{ $ce->status === 'complete' ? 'background:#d1fae5;color:#065f46' : ($ce->status === 'missing' ? 'background:#fee2e2;color:#7f1d1d' : 'background:#f1f5f9;color:#475569') }}">
                                {{ $ce->status === 'complete' ? 'Complet' : ($ce->status === 'missing' ? 'Manque' : 'En attente') }}
                            </span>
                        </div>
                    @endforeach
                    @if($cashEntries->count() > 4)
                        <div style="padding:10px 18px;text-align:center;font-size:12px;font-weight:700;color:#64748b">
                            + {{ $cashEntries->count() - 4 }} autres livreurs
                        </div>
                    @endif
                @else
                    <div style="padding:20px;text-align:center;font-size:12px;color:#94a3b8;font-weight:600">
                        <i class="ti ti-users" style="font-size:20px;display:block;margin-bottom:6px"></i>
                        Aucune remise enregistrée pour l'instant
                    </div>
                @endif

                {{-- Footer caisse --}}
                <div style="padding:12px 18px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid #f1f5f9;background:#fafbff;border-radius:0 0 18px 18px">
                    <span style="font-size:11px;color:#94a3b8;font-weight:600">{{ $cashEntries->count() }} livreur(s) aujourd'hui</span>
                    @if(!$cashClosed)
                        <form method="POST" action="{{ route('admin.cash.close', $cashRegister->id) }}"
                              onsubmit="return confirm('Clôturer la caisse du jour ?')">
                            @csrf
                            <button type="submit" style="display:flex;align-items:center;gap:6px;padding:6px 16px;background:#2e2161;color:#fff;border:none;border-radius:999px;font-size:12px;font-weight:800;cursor:pointer">
                                <i class="ti ti-lock"></i> Fermer la caisse
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.cash.reopen', $cashRegister->id) }}">
                            @csrf
                            <button type="submit" style="display:flex;align-items:center;gap:6px;padding:6px 16px;background:#f1f5f9;color:#374151;border:1px solid #d1d5db;border-radius:999px;font-size:12px;font-weight:800;cursor:pointer">
                                <i class="ti ti-lock-open"></i> Rouvrir la caisse
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ACCES RAPIDES --}}
    <div>
        <div class="dd-section-title"><i class="ti ti-bolt"></i> Acces rapides</div>
        <div style="margin-top:12px">

            {{-- ── Opérations dépôt ── --}}
            <div class="dd-ql-section-lbl"><i class="ti ti-building-warehouse"></i> Opérations dépôt</div>
            <div class="dd-quick-links">
                @if(Route::has('admin.depot-attendance.today'))
                <a class="dd-ql" href="{{ route('admin.depot-attendance.today', $depotRouteParams) }}">
                    <i class="ti ti-calendar-user"></i>
                    <strong>Présence dépôt</strong>
                    <span>Gérer les présences du jour</span>
                </a>
                @endif
                <a class="dd-ql" href="{{ route('admin.transfers.manifests.index', $depotRouteParams) }}">
                    <i class="ti ti-file-description"></i>
                    <strong>Manifeste transfert</strong>
                    <span>Créer et suivre les lots</span>
                </a>
                <a class="dd-ql" href="{{ route('admin.stock.inventory', $depotRouteParams) }}">
                    <i class="ti ti-scan"></i>
                    <strong>Inventaire</strong>
                    <span>Marquer les anomalies</span>
                </a>
                <a class="dd-ql" href="{{ route('admin.stock.accept-parcel') }}">
                    <i class="ti ti-package-import"></i>
                    <strong>Accepter un colis</strong>
                    <span>Dépôt au guichet</span>
                </a>
                <a class="dd-ql" href="{{ route('admin.transfers.runsheet-transfer.index', $depotRouteParams) }}">
                    <i class="ti ti-clipboard-list"></i>
                    <strong>Runsheet Transfert</strong>
                    <span>État des déchargements</span>
                </a>
                <a class="dd-ql" href="{{ route('admin.runsheets.index') }}">
                    <i class="ti ti-file-text"></i>
                    <strong>Runsheets</strong>
                    <span>Feuilles de route</span>
                </a>
            </div>

            {{-- ── Livreurs de ce dépôt ── --}}
            @if(auth()->user()->canAccessAdminScope('drivers'))
            <div class="dd-ql-section-lbl" style="margin-top:18px"><i class="ti ti-motorbike"></i> Livreurs de ce dépôt</div>
            <div class="dd-ql-drivers">
                <a class="dd-ql driver-card" href="{{ route('admin.drivers.index', $depotRouteParams) }}">
                    <i class="ti ti-list-details"></i>
                    <strong>Liste des livreurs</strong>
                    <span>Voir tous les livreurs de ce dépôt</span>
                </a>
                <a class="dd-ql driver-card" href="{{ route('admin.drivers.create') }}">
                    <i class="ti ti-user-plus"></i>
                    <strong>Ajouter un livreur</strong>
                    <span>Créer un nouveau livreur</span>
                </a>
                <a class="dd-ql driver-card" href="{{ route('admin.runsheets.index') }}">
                    <i class="ti ti-route"></i>
                    <strong>Runsheets livreurs</strong>
                    <span>Tournées du jour</span>
                </a>
                @if(Route::has('admin.cash.index'))
                <a class="dd-ql driver-card" href="{{ route('admin.cash.index') }}">
                    <i class="ti ti-cash-banknote"></i>
                    <strong>Remises livreurs</strong>
                    <span>Suivi des encaissements</span>
                </a>
                @endif
            </div>
            @endif

        </div>
    </div>
</div>
@endsection
