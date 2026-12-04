@extends($layoutName)
@section('title', 'Caisse du jour')
@section('page-title', 'Caisse du jour')
@section('page-subtitle', 'Gestion des remises livreurs — ' . now()->format('d/m/Y'))
@section('content')

@php
    $isClosed       = !$register->isOpen();
    $totalExpected  = (float) $register->total_expected;
    $totalReceived  = (float) $register->total_received;
    $totalMissing   = (float) $register->total_missing;
    $missingDrivers = $entries->filter(fn($e) => $e->status === 'missing');
    $colors         = ['#2e2161','#7c3aed','#059669','#2563eb','#d97706','#dc2626','#0d9488','#ea580c'];

    // Totaux colis passager pour les KPIs
    $totalWalkInAmount  = $entries->sum(fn($e) => (float) $e->walk_in_amount);
    $totalWalkInCount   = $entries->sum(fn($e) => (int) $e->walk_in_count);
    $totalShipperAmount = $totalExpected - $totalWalkInAmount;
@endphp

<style>
.caisse-page{display:grid;gap:18px}

/* Header bloc */
.caisse-header-bloc{
    background:linear-gradient(135deg,#2e2161 0%,#4f46e5 100%);
    border-radius:20px;padding:22px 26px;color:#fff;
    display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;
    position:relative;overflow:hidden;
}
.caisse-header-bloc::before{content:'';position:absolute;top:-60px;right:-40px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,.06)}
.caisse-header-bloc::after{content:'';position:absolute;bottom:-80px;left:30%;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.04)}
.caisse-header-info{position:relative;z-index:1}
.caisse-header-info h2{font-size:20px;font-weight:800;margin:0 0 4px;letter-spacing:-.01em}
.caisse-header-info p{font-size:12px;opacity:.8;margin:0;font-weight:500}
.caisse-status-badge{
    display:inline-flex;align-items:center;gap:7px;
    padding:7px 18px;border-radius:999px;font-size:13px;font-weight:800;
    position:relative;z-index:1;
}
.caisse-status-badge.open{background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.35)}
.caisse-status-badge.closed{background:rgba(0,0,0,.25);border:1.5px solid rgba(255,255,255,.15)}

/* KPI cards */
.caisse-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.caisse-kpi{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:20px;box-shadow:0 2px 10px rgba(15,23,42,.05)}
.caisse-kpi-label{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px}
.caisse-kpi-val{font-size:26px;font-weight:800;line-height:1;margin-bottom:4px}
.caisse-kpi-sub{font-size:11px;font-weight:600;color:#94a3b8}
.caisse-kpi.blue .caisse-kpi-val{color:#2563eb}
.caisse-kpi.green .caisse-kpi-val{color:#059669}
.caisse-kpi.red .caisse-kpi-val{color:#dc2626}
.caisse-kpi.blue{border-top:3px solid #2563eb}
.caisse-kpi.green{border-top:3px solid #059669}
.caisse-kpi.red{border-top:3px solid #dc2626}

/* Alert manque */
.caisse-alert{
    background:#fef3c7;border:1.5px solid #fbbf24;
    border-radius:12px;padding:13px 16px;
    font-size:13px;font-weight:700;color:#78350f;
    display:flex;align-items:center;gap:10px;flex-wrap:wrap;
}

/* Tableau livreurs */
.caisse-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 2px 10px rgba(15,23,42,.05);overflow:hidden}
.caisse-card-head{padding:15px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.caisse-card-head h3{margin:0;font-size:14px;font-weight:800;color:#1e293b}
.caisse-card-head p{margin:0;font-size:11px;color:#64748b;font-weight:500}

.driver-row{display:flex;align-items:center;gap:14px;padding:14px 20px;border-bottom:1px solid #f8fafc;transition:background .12s}
.driver-row:last-child{border-bottom:none}
.driver-row:hover{background:#faf8ff}
.driver-avatar{
    width:42px;height:42px;border-radius:50%;
    display:grid;place-items:center;
    font-size:13px;font-weight:800;color:#fff;flex-shrink:0;
}
.driver-info{flex:1;min-width:0}
.driver-name{font-size:14px;font-weight:700;color:#1e293b}
.driver-meta{font-size:11px;color:#64748b;font-weight:600;margin-top:1px}
.driver-amounts{display:flex;align-items:center;gap:20px;flex-shrink:0}
.driver-amount-col{text-align:right;min-width:90px}
.driver-amount-col .label{font-size:10px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.04em;display:block}
.driver-amount-col .value{font-size:15px;font-weight:800;display:block;margin-top:2px}
.driver-amount-col .value.green{color:#059669}
.driver-amount-col .value.red{color:#dc2626}
.driver-amount-col .diff{font-size:11px;font-weight:700;margin-top:1px;display:block}
.driver-badge{padding:4px 12px;border-radius:999px;font-size:11px;font-weight:800;white-space:nowrap;flex-shrink:0}
.driver-badge.complete{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0}
.driver-badge.missing{background:#fee2e2;color:#7f1d1d;border:1px solid #fca5a5}
.driver-badge.pending{background:#f1f5f9;color:#475569;border:1px solid #cbd5e1}

/* Walk-in sub-line dans la remise livreur */
.walkin-line{
    display:inline-flex;align-items:center;gap:5px;
    font-size:10px;font-weight:800;margin-top:4px;
    background:#fef3c7;border:1px solid #fde68a;
    color:#92400e;border-radius:6px;padding:2px 7px;
    white-space:nowrap;
}
.walkin-amount-line{
    font-size:10px;font-weight:800;color:#92400e;
    background:#fef3c7;border:1px solid #fde68a;
    border-radius:6px;padding:2px 7px;margin-top:3px;
    display:block;
}
/* Séparateur dans amounts */
.amount-separator{
    width:1px;height:36px;background:#f1f5f9;flex-shrink:0
}

/* Formulaire remise */
.caisse-form-row{display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;padding:16px 20px;background:#f8faff;border-top:1px solid #e2e8f0}
.caisse-form-group{display:grid;gap:5px;flex:1;min-width:140px}
.caisse-form-label{font-size:11px;font-weight:700;color:#374151;text-transform:uppercase;letter-spacing:.04em}
.caisse-form-input,.caisse-form-select{
    min-height:42px;border:1.5px solid #d1d5db;border-radius:10px;
    padding:0 12px;font-size:14px;font-weight:600;color:#1e293b;
    background:#fff;outline:none;transition:border .15s,box-shadow .15s;width:100%;
}
.caisse-form-input:focus,.caisse-form-select:focus{border-color:#4f46e5;box-shadow:0 0 0 3px rgba(79,70,229,.1)}
.caisse-btn{
    min-height:42px;padding:0 20px;border-radius:10px;
    font-size:13px;font-weight:800;cursor:pointer;border:none;
    display:inline-flex;align-items:center;gap:7px;white-space:nowrap;
    transition:all .18s;
}
.caisse-btn.primary{background:linear-gradient(135deg,#2e2161,#4f46e5);color:#fff;box-shadow:0 4px 12px rgba(46,33,97,.25)}
.caisse-btn.primary:hover{box-shadow:0 6px 18px rgba(46,33,97,.35);transform:translateY(-1px)}
.caisse-btn.danger{background:#dc2626;color:#fff}
.caisse-btn.success{background:#059669;color:#fff}
.caisse-btn.ghost{background:#fff;color:#374151;border:1.5px solid #d1d5db}
.caisse-btn.ghost:hover{background:#f9fafb}
.caisse-btn:disabled{opacity:.5;cursor:not-allowed;transform:none}

/* Section créer magasinier */
.mag-create-form{background:#fff;border:1.5px solid #e2e8f0;border-radius:16px;padding:20px;box-shadow:0 2px 10px rgba(15,23,42,.05)}
.mag-create-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-top:12px}

@media(max-width:768px){
    .caisse-kpis{grid-template-columns:1fr}
    .driver-amounts{gap:10px}
    .driver-amount-col{min-width:70px}
    .caisse-form-row{flex-direction:column}
    .mag-create-grid{grid-template-columns:1fr}
}
</style>

<div class="caisse-page">

    {{-- FLASH --}}
    @if(session('success'))
        <div style="padding:12px 16px;background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;color:#065f46;font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px">
            <i class="ti ti-circle-check" style="font-size:18px"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="padding:12px 16px;background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;color:#7f1d1d;font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px">
            <i class="ti ti-alert-circle" style="font-size:18px"></i> {{ session('error') }}
        </div>
    @endif

    {{-- HEADER CAISSE --}}
    <div class="caisse-header-bloc">
        <div class="caisse-header-info">
            <h2><i class="ti ti-cash-register" style="margin-right:8px"></i>Caisse du jour</h2>
            <p>
                <strong style="color:#4f46e5">{{ $depot?->name ?? 'Tous les dépôts' }}</strong>
                — {{ now()->translatedFormat('l d F Y') }}
            </p>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">
                <span style="font-size:11px;background:#ede9fe;color:#4f46e5;border-radius:7px;padding:2px 8px;font-weight:800">
                    <i class="ti ti-building-warehouse"></i>
                    Caisse {{ $depot?->name ?? 'Globale' }}
                </span>
                <span style="font-size:11px;background:#f0fdf4;color:#16a34a;border-radius:7px;padding:2px 8px;font-weight:800">
                    Runsheets de ce dépôt uniquement
                </span>
            </div>
        </div>
        <div class="caisse-status-badge {{ $isClosed ? 'closed' : 'open' }}">
            <i class="ti ti-{{ $isClosed ? 'lock' : 'lock-open' }}"></i>
            {{ $isClosed ? 'Clôturée' : 'Ouverte' }}
        </div>
    </div>

    {{-- KPIs --}}
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px">
        <div class="caisse-kpi blue">
            <div class="caisse-kpi-label">Solde total à remettre</div>
            <div class="caisse-kpi-val">{{ number_format($totalExpected, 0, ',', ' ') }} <span style="font-size:14px;font-weight:600">TND</span></div>
            <div class="caisse-kpi-sub" style="display:flex;flex-direction:column;gap:3px;margin-top:6px">
                <span>📦 Expéditeurs : <strong>{{ number_format($totalShipperAmount, 0, ',', ' ') }} TND</strong></span>
                @if($totalWalkInAmount > 0)
                    <span style="color:#92400e;font-weight:700">🏷️ Passager : <strong>{{ number_format($totalWalkInAmount, 0, ',', ' ') }} TND</strong> ({{ $totalWalkInCount }} colis)</span>
                @endif
            </div>
        </div>
        <div class="caisse-kpi green">
            <div class="caisse-kpi-label">Reçu des livreurs</div>
            <div class="caisse-kpi-val">{{ number_format($totalReceived, 0, ',', ' ') }} <span style="font-size:14px;font-weight:600">TND</span></div>
            <div class="caisse-kpi-sub">{{ $entries->where('status','complete')->count() }} livreur(s) complet · {{ $entries->where('status','pending')->count() }} en attente</div>
        </div>
        <div class="caisse-kpi {{ $totalMissing > 0 ? 'red' : 'green' }}">
            <div class="caisse-kpi-label">Manque total</div>
            <div class="caisse-kpi-val">{{ number_format($totalMissing, 0, ',', ' ') }} <span style="font-size:14px;font-weight:600">TND</span></div>
            <div class="caisse-kpi-sub">{{ $entries->where('status','missing')->count() }} livreur(s) en écart</div>
        </div>
    </div>

    {{-- ALERTE MANQUE --}}
    @if($missingDrivers->isNotEmpty())
        <div class="caisse-alert">
            <i class="ti ti-alert-triangle" style="font-size:20px;flex-shrink:0"></i>
            <span>
                <strong>Manque détecté :</strong>
                {{ $missingDrivers->map(fn($e) => $e->driver?->name ?? '?')->implode(', ') }}
                — vérifier la remise
            </span>
        </div>
    @endif

    {{-- TABLEAU LIVREURS --}}
    <div class="caisse-card">
        <div class="caisse-card-head">
            <div>
                <h3><i class="ti ti-users" style="margin-right:6px;color:#4f46e5"></i>Remises par livreur</h3>
                <p>{{ now()->format('d/m/Y') }} — Attendu vs Reçu</p>
            </div>
            <span style="font-size:12px;color:#64748b;font-weight:700">{{ $entries->count() }} livreur(s) aujourd'hui</span>
        </div>

        @if($entries->isEmpty())
            <div style="padding:36px;text-align:center;color:#94a3b8;font-size:13px;font-weight:600">
                <i class="ti ti-users" style="font-size:28px;display:block;margin-bottom:8px"></i>
                Aucun livreur dans la caisse pour l'instant.
                @if($isMagasinier || $isManager)
                    <br><span style="font-size:12px;margin-top:4px;display:block">Utilisez le formulaire ci-dessous pour ajouter un livreur.</span>
                @endif
            </div>
        @else
            @foreach($entries as $idx => $entry)
                @php
                    $color          = $colors[$idx % count($colors)];
                    $expected       = (float) $entry->expected_amount;
                    $received       = (float) ($entry->received_amount ?? 0);
                    $diff           = $received - $expected;
                    $walkInAmt      = (float) $entry->walk_in_amount;
                    $walkInCnt      = (int)   $entry->walk_in_count;
                    $shipperAmt     = max(0.0, $expected - $walkInAmt);
                    $shipperCnt     = max(0, $entry->parcels_count - $walkInCnt);
                    $hasWalkIn      = $walkInCnt > 0;
                @endphp
                <div class="driver-row" style="align-items:flex-start;padding:14px 20px 12px">
                    {{-- Avatar --}}
                    <div class="driver-avatar" style="background:{{ $color }};margin-top:2px">
                        {{ $entry->initials }}
                    </div>

                    {{-- Nom + méta --}}
                    <div class="driver-info">
                        <div class="driver-name">{{ $entry->driver?->name ?? '—' }}</div>
                        <div class="driver-meta">
                            {{ $entry->parcels_count }} colis total
                            @if($entry->driver?->phone) · {{ $entry->driver->phone }}@endif
                            @if($entry->recorded_at) · Remis à {{ $entry->recorded_at->format('H:i') }}@endif
                        </div>

                        {{-- Ventilation walk-in si présent --}}
                        @if($hasWalkIn)
                            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">
                                <span style="font-size:10px;font-weight:800;background:#ede9fe;color:#4f46e5;border-radius:6px;padding:2px 7px">
                                    📦 {{ $shipperCnt }} colis expéditeur
                                    · {{ number_format($shipperAmt, 0, ',', ' ') }} TND
                                </span>
                                <span class="walkin-line">
                                    🏷️ {{ $walkInCnt }} colis passager
                                    · {{ number_format($walkInAmt, 0, ',', ' ') }} TND
                                </span>
                            </div>
                        @endif

                        {{-- Note de remise --}}
                        @if($entry->notes)
                            <div style="font-size:10px;color:#94a3b8;font-weight:600;margin-top:4px;font-style:italic">
                                "{{ $entry->notes }}"
                            </div>
                        @endif
                    </div>

                    {{-- Montants attendu / reçu --}}
                    <div class="driver-amounts" style="margin-top:2px">
                        <div class="driver-amount-col">
                            <span class="label">Attendu</span>
                            <span class="value">{{ number_format($expected, 0, ',', ' ') }} TND</span>
                            @if($hasWalkIn)
                                <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-top:2px;display:block">
                                    dont 🏷️ {{ number_format($walkInAmt, 0, ',', ' ') }} TND passager
                                </span>
                            @endif
                        </div>
                        <div class="amount-separator"></div>
                        <div class="driver-amount-col">
                            <span class="label">Reçu</span>
                            @if($entry->received_amount !== null)
                                <span class="value {{ $diff >= 0 ? 'green' : 'red' }}">{{ number_format($received, 0, ',', ' ') }} TND</span>
                                @if($diff < 0)
                                    <span class="diff" style="color:#dc2626">−{{ number_format(abs($diff), 0, ',', ' ') }} TND</span>
                                @elseif($diff > 0)
                                    <span class="diff" style="color:#059669">+{{ number_format($diff, 0, ',', ' ') }} TND</span>
                                @endif
                            @else
                                <span class="value" style="color:#94a3b8">— En attente</span>
                            @endif
                        </div>
                    </div>

                    {{-- Statut badge --}}
                    <span class="driver-badge {{ $entry->status }}" style="margin-top:2px">
                        @if($entry->status === 'complete')
                            <i class="ti ti-check"></i> Complet
                        @elseif($entry->status === 'missing')
                            <i class="ti ti-x"></i> Manque {{ number_format(abs($diff), 0, ',', ' ') }} TND
                        @else
                            <i class="ti ti-clock"></i> En attente
                        @endif
                    </span>
                </div>
            @endforeach
        @endif

        {{-- FORMULAIRE ENREGISTRER REMISE (Magasinier seulement, caisse ouverte) --}}
        @if($isMagasinier && !$isClosed)
            <div class="caisse-form-row">
                <form method="POST" action="{{ route('admin.cash.entry.store') }}" style="display:contents">
                    @csrf
                    <input type="hidden" name="register_id" value="{{ $register->id }}">

                    <div class="caisse-form-group" style="flex:2">
                        <label class="caisse-form-label">Livreur</label>
                        <select class="caisse-form-select" name="driver_id" required>
                            <option value="">Choisir livreur...</option>
                            @foreach($driverOptions as $drv)
                                <option value="{{ $drv->id }}">{{ $drv->name }}@if($drv->phone) · {{ $drv->phone }}@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="caisse-form-group" style="flex:1">
                        <label class="caisse-form-label">Montant reçu</label>
                        <div style="position:relative">
                            <input class="caisse-form-input" style="padding-right:50px" type="number" name="received_amount" placeholder="0" min="0" step="0.01" required>
                            <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:12px;font-weight:700;color:#64748b">TND</span>
                        </div>
                    </div>
                    <div class="caisse-form-group" style="flex:1">
                        <label class="caisse-form-label">Note</label>
                        <input class="caisse-form-input" type="text" name="notes" placeholder="Optionnel...">
                    </div>
                    <button class="caisse-btn primary" type="submit">
                        <i class="ti ti-check"></i> Valider
                    </button>
                </form>
            </div>

            {{-- Ajouter un livreur manuellement --}}
            <div style="padding:12px 20px;background:#fffbeb;border-top:1px solid #fde68a;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <form method="POST" action="{{ route('admin.cash.driver.add') }}" style="display:flex;gap:8px;align-items:center;flex:1">
                    @csrf
                    <input type="hidden" name="register_id" value="{{ $register->id }}">
                    <select class="caisse-form-select" name="driver_id" style="flex:1" required>
                        <option value="">+ Ajouter un livreur à la caisse...</option>
                        @foreach($driverOptions as $drv)
                            <option value="{{ $drv->id }}">{{ $drv->name }}</option>
                        @endforeach
                    </select>
                    <button class="caisse-btn ghost" type="submit">
                        <i class="ti ti-user-plus"></i> Ajouter
                    </button>
                </form>
                <span style="font-size:11px;color:#92400e;font-weight:600">Le solde du jour se met a jour automatiquement avec les commandes livrees aujourd hui</span>
            </div>
        @endif

        {{-- FOOTER CAISSE --}}
        <div style="padding:14px 20px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid #f1f5f9;background:#fafbff;flex-wrap:wrap;gap:10px">
            <span style="font-size:12px;color:#64748b;font-weight:600">
                {{ $entries->count() }} livreur(s) aujourd'hui
                @if($register->opener)
                    · Ouverte par {{ $register->opener?->name }}
                @endif
                @if($isClosed && $register->closer)
                    · Clôturée par {{ $register->closer?->name }} à {{ optional($register->closed_at)->format('H:i') }}
                @endif
            </span>

            @if($isManager)
                @if(!$isClosed)
                    <form method="POST" action="{{ route('admin.cash.close', $register->id) }}"
                          onsubmit="return confirm('Clôturer définitivement la caisse du jour ?')">
                        @csrf
                        <button class="caisse-btn danger" type="submit">
                            <i class="ti ti-lock"></i> Fermer la caisse
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.cash.reopen', $register->id) }}">
                        @csrf
                        <button class="caisse-btn ghost" type="submit">
                            <i class="ti ti-lock-open"></i> Rouvrir la caisse
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </div>

    {{-- SECTION CRÉER MAGASINIER (chef_stock seulement) --}}
    @if($isManager)
        <div class="mag-create-form">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px">
                <div style="width:36px;height:36px;border-radius:10px;background:#ede9fe;display:grid;place-items:center;font-size:18px;color:#6d28d9">
                    <i class="ti ti-user-plus"></i>
                </div>
                <div>
                    <div style="font-size:14px;font-weight:800;color:#1e293b">Ajouter un magasinier</div>
                    <div style="font-size:11px;color:#64748b;font-weight:600">Créer un compte magasinier subordonné à votre dépôt</div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.cash.magasinier.create') }}">
                @csrf
                <div class="mag-create-grid">
                    <div>
                        <label class="caisse-form-label" style="display:block;margin-bottom:5px">Nom complet <span style="color:#dc2626">*</span></label>
                        <input class="caisse-form-input" type="text" name="name" value="{{ old('name') }}" placeholder="Ali Ben Salah" required>
                    </div>
                    <div>
                        <label class="caisse-form-label" style="display:block;margin-bottom:5px">Email <span style="color:#dc2626">*</span></label>
                        <input class="caisse-form-input" type="email" name="email" value="{{ old('email') }}" placeholder="ali@wassili-route.com" required>
                    </div>
                    <div>
                        <label class="caisse-form-label" style="display:block;margin-bottom:5px">Téléphone</label>
                        <input class="caisse-form-input" type="tel" name="phone" value="{{ old('phone') }}" placeholder="06 12 345 678">
                    </div>
                    <div>
                        <label class="caisse-form-label" style="display:block;margin-bottom:5px">Mot de passe <span style="color:#dc2626">*</span></label>
                        <input class="caisse-form-input" type="password" name="password" placeholder="Min. 8 caractères" minlength="8" required>
                    </div>
                </div>
                <div style="margin-top:14px">
                    <button class="caisse-btn primary" type="submit">
                        <i class="ti ti-user-plus"></i> Créer le compte magasinier
                    </button>
                    <span style="font-size:12px;color:#64748b;font-weight:600;margin-left:12px">
                        Le magasinier sera assigné à votre dépôt et aura accès à la caisse, aux transferts et aux runsheets.
                    </span>
                </div>
            </form>

            {{-- Liste magasiniers existants --}}
            @php
                $existingMags = \App\Models\User::query()
                    ->where('role', 'magasinier')
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get(['id', 'name', 'email', 'phone']);
            @endphp
            @if($existingMags->isNotEmpty())
                <div style="margin-top:16px;padding-top:14px;border-top:1px solid #e2e8f0">
                    <div style="font-size:12px;font-weight:700;color:#475569;margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em">Magasiniers actifs</div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px">
                        @foreach($existingMags as $mag)
                            <div style="display:flex;align-items:center;gap:8px;padding:6px 12px;background:#f1f5f9;border-radius:999px;font-size:12px;font-weight:700;color:#334155">
                                <i class="ti ti-user-check" style="color:#6d28d9"></i>
                                {{ $mag->name }}
                                <span style="color:#94a3b8;font-weight:600">{{ $mag->email }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

</div>
@endsection
