@extends('layouts.admin')
@section('title', 'Intégrations partenaires')

@section('content')
    @include('admin.integrations._style')

    {{-- ── OVERRIDE VISUEL — design Wassili unifié ─────────────────────── --}}
    <style>
    /* Reset du layout legacy */
    .integration-page { display:grid; gap:18px; min-width:0; }

    /* ── Surcharge couleurs orange → violet pour modals admin ───── */
    .integration-switch-input:checked ~ .integration-switch-track,
    .integration-switch-input:checked + .integration-switch-track{
        background:linear-gradient(135deg,#2e2161,#4f46e5) !important;
    }
    .integration-depot-tile:hover,
    .integration-depot-tile:has(.integration-depot-input:checked){
        border-color:#4f46e5 !important;
        background:#f5f3ff !important;
    }
    .integration-depot-input:checked + .integration-depot-marker{
        border-color:#4f46e5 !important;
        background:#4f46e5 !important;
        box-shadow:0 0 0 4px rgba(79,70,229,.12) !important;
    }
    .integration-form-shell-simple .integration-toggle-card,
    .integration-toggle-card{
        background:#f5f3ff !important;
        border:1px solid #ddd6fe !important;
    }
    .integration-form-shell-simple .input-field:focus,
    .integration-form-shell-simple .select-field:focus,
    .integration-form-shell-simple .textarea-field:focus,
    .integration-mini-modal .input-field:focus,
    .integration-mini-modal .select-field:focus,
    .integration-mini-modal .textarea-field:focus{
        border-color:#4f46e5 !important;
        box-shadow:0 0 0 4px rgba(79,70,229,.1) !important;
    }
    .integration-form-shell-simple input[type="file"].input-field::file-selector-button,
    .integration-mini-modal input[type="file"].input-field::file-selector-button{
        background:linear-gradient(135deg,#2e2161,#4f46e5) !important;
        box-shadow:0 4px 12px rgba(46,33,97,.2) !important;
    }
    .integration-form-actions-simple .action-btn.primary,
    .integration-actions-buttons .action-btn.primary{
        background:linear-gradient(135deg,#2e2161,#4f46e5) !important;
        border-color:transparent !important;
        box-shadow:0 6px 16px rgba(46,33,97,.25) !important;
    }
    .integration-kicker,.integration-section-kicker,
    .integration-inline-kicker,.integration-side-kicker{
        background:#ede9fe !important;
        color:#4f46e5 !important;
    }

    /* ── Header moderne ──────────────────────────────────────────────── */
    .iz-header {
        background:linear-gradient(135deg,#2e2161,#4f46e5);
        border-radius:16px; padding:22px 26px; color:#fff;
        display:flex; align-items:center; justify-content:space-between;
        gap:14px; flex-wrap:wrap; position:relative; overflow:hidden;
    }
    .iz-header::before{content:'';position:absolute;top:-50px;right:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06)}
    .iz-header h1{font-size:20px;font-weight:900;margin:0 0 3px;position:relative;z-index:1}
    .iz-header p{font-size:12px;opacity:.8;margin:0;font-weight:500;position:relative;z-index:1}
    .iz-header-btns{display:flex;gap:8px;position:relative;z-index:1}
    .iz-btn{min-height:40px;padding:0 16px;border-radius:10px;border:none;font-size:13px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:7px;text-decoration:none;transition:all .15s}
    .iz-btn.white{background:#fff;color:#4f46e5;box-shadow:0 4px 14px rgba(0,0,0,.15)}
    .iz-btn.white:hover{background:#f5f3ff}
    .iz-btn.ghost{background:rgba(255,255,255,.15);border:1.5px solid rgba(255,255,255,.3);color:#fff}
    .iz-btn.ghost:hover{background:rgba(255,255,255,.25)}

    /* ── KPIs ───────────────────────────────────────────────────────── */
    .iz-kpis {
        display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px;
    }
    .iz-kpi {
        background:#fff; border:1px solid #e2e8f0; border-radius:14px;
        padding:16px 18px; box-shadow:0 2px 10px rgba(15,23,42,.04);
        display:flex; align-items:center; gap:14px; position:relative; overflow:hidden;
    }
    .iz-kpi::after{content:'';position:absolute;right:-12px;bottom:-12px;width:58px;height:58px;border-radius:50%;background:var(--kic-soft);opacity:.6}
    .iz-kpi-icon{width:44px;height:44px;border-radius:13px;display:grid;place-items:center;font-size:20px;background:var(--kic-soft);color:var(--kic);flex-shrink:0;z-index:1}
    .iz-kpi-body{z-index:1}
    .iz-kpi-val{font-size:24px;font-weight:900;color:var(--kic);line-height:1}
    .iz-kpi-label{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:3px}
    .iz-kpi-sub{font-size:11px;font-weight:600;color:#64748b;margin-top:2px}
    .kic-indigo{--kic:#4f46e5;--kic-soft:#eef2ff}
    .kic-orange{--kic:#ea580c;--kic-soft:#fff7ed}
    .kic-violet{--kic:#7c3aed;--kic-soft:#f5f3ff}
    .kic-green{--kic:#16a34a;--kic-soft:#f0fdf4}

    /* ── Partenaires section ────────────────────────────────────────── */
    .iz-section-head{
        background:#fff;border:1px solid #e2e8f0;border-radius:16px;
        padding:16px 22px;display:flex;align-items:center;justify-content:space-between;
        gap:12px;flex-wrap:wrap;box-shadow:0 2px 10px rgba(15,23,42,.04)
    }
    .iz-section-head h2{margin:0;font-size:16px;font-weight:800;color:#1e293b;display:flex;align-items:center;gap:8px}
    .iz-section-head p{margin:3px 0 0;font-size:12px;font-weight:500;color:#64748b}

    /* ── Grille partenaires ─────────────────────────────────────────── */
    .iz-partner-grid {
        display:grid; grid-template-columns:repeat(auto-fit,minmax(340px,1fr)); gap:16px;
    }
    .iz-partner-card {
        background:#fff; border:1.5px solid #e2e8f0; border-radius:16px;
        box-shadow:0 2px 12px rgba(15,23,42,.05); overflow:hidden;
        transition:box-shadow .18s,transform .18s;
    }
    .iz-partner-card:hover{box-shadow:0 8px 28px rgba(15,23,42,.1);transform:translateY(-2px)}

    /* En-tête partenaire */
    .iz-pcard-head{padding:18px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:14px}
    .iz-pcard-logo{
        width:48px;height:48px;border-radius:14px;display:grid;place-items:center;
        font-size:16px;font-weight:900;color:#fff;flex-shrink:0;letter-spacing:.02em
    }
    .iz-pcard-logo img{width:48px;height:48px;border-radius:14px;object-fit:contain}
    .iz-pcard-info{min-width:0;flex:1}
    .iz-pcard-name{font-size:15px;font-weight:900;color:#1e293b;margin-bottom:2px;display:flex;align-items:center;gap:7px;flex-wrap:wrap}
    .iz-pcard-meta{font-size:11px;color:#94a3b8;font-weight:700}
    .iz-status-badge{font-size:10px;font-weight:900;padding:2px 8px;border-radius:6px}
    .iz-status-badge.active{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
    .iz-status-badge.inactive{background:#fffbeb;color:#d97706;border:1px solid #fde68a}

    /* Stats partenaire */
    .iz-pcard-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:0;padding:14px 20px;border-bottom:1px solid #f1f5f9;background:#fafbff}
    .iz-pcard-stat{text-align:center;padding:6px 4px}
    .iz-pcard-stat:not(:last-child){border-right:1px solid #f1f5f9}
    .iz-pcard-stat .val{font-size:18px;font-weight:900;color:#1e293b;line-height:1}
    .iz-pcard-stat .lbl{font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.04em;margin-top:3px}

    /* Infos partenaire */
    .iz-pcard-info-row{padding:12px 20px;border-bottom:1px solid #f1f5f9;display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
    .iz-pcard-info-item{display:flex;flex-direction:column;gap:2px}
    .iz-pcard-info-item .il{font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.04em}
    .iz-pcard-info-item .iv{font-size:11px;font-weight:700;color:#334155}

    /* Actions */
    .iz-pcard-actions{padding:14px 20px;display:flex;gap:8px;flex-wrap:wrap}
    .iz-pcard-btn{
        flex:1;min-width:0;min-height:38px;border-radius:9px;border:1.5px solid #e2e8f0;
        background:#f8fafc;color:#334155;font-size:12px;font-weight:800;cursor:pointer;
        display:inline-flex;align-items:center;justify-content:center;gap:6px;transition:all .12s
    }
    .iz-pcard-btn:hover{background:#ede9fe;border-color:#c4b5fd;color:#4f46e5}
    .iz-pcard-btn.primary{background:linear-gradient(135deg,#2e2161,#4f46e5);color:#fff;border:none;box-shadow:0 4px 12px rgba(46,33,97,.22)}
    .iz-pcard-btn.primary:hover{box-shadow:0 6px 18px rgba(46,33,97,.32)}

    /* Vide */
    .iz-empty{padding:48px 24px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
    .iz-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.3}

    /* Responsive */
    @media(max-width:900px){.iz-kpis{grid-template-columns:repeat(2,1fr)}}
    @media(max-width:600px){
        .iz-kpis{grid-template-columns:1fr 1fr}
        .iz-partner-grid{grid-template-columns:1fr}
        .iz-header{flex-direction:column;align-items:flex-start}
        .iz-pcard-stats{grid-template-columns:repeat(2,1fr)}
    }
    </style>

    <div class="integration-page">

        {{-- ── HEADER ──────────────────────────────────────────────────── --}}
        <div class="iz-header">
            <div>
                <h1><i class="ti ti-plug" style="margin-right:8px"></i>Intégrations partenaires</h1>
                <p>Gérez vos partenaires logistiques — règles d'envoi, réception, paiement et suivi en temps réel.</p>
            </div>
            <div class="iz-header-btns">
                <a href="{{ route('admin.integrations.pilotage') }}" class="iz-btn ghost">
                    <i class="ti ti-chart-bar"></i> Pilotage
                </a>
                <button type="button" class="iz-btn white" data-open-integration-modal="create">
                    <i class="ti ti-plus"></i> Nouveau partenaire
                </button>
            </div>
        </div>

        {{-- ── KPIs ─────────────────────────────────────────────────────── --}}
        <div class="iz-kpis">
            <div class="iz-kpi kic-indigo">
                <div class="iz-kpi-icon"><i class="ti ti-packages"></i></div>
                <div class="iz-kpi-body">
                    <div class="iz-kpi-val">{{ number_format($stats['total']) }}</div>
                    <div class="iz-kpi-label">Total commandes</div>
                    <div class="iz-kpi-sub">Avec intégration partenaire</div>
                </div>
            </div>
            <div class="iz-kpi kic-orange">
                <div class="iz-kpi-icon"><i class="ti ti-clock-hour-4"></i></div>
                <div class="iz-kpi-body">
                    <div class="iz-kpi-val">{{ number_format($stats['pending_payment']) }}</div>
                    <div class="iz-kpi-label">Paiement en attente</div>
                    <div class="iz-kpi-sub">Non confirmés partenaire</div>
                </div>
            </div>
            <div class="iz-kpi kic-violet">
                <div class="iz-kpi-icon"><i class="ti ti-truck-delivery"></i></div>
                <div class="iz-kpi-body">
                    <div class="iz-kpi-val">{{ number_format($stats['in_delivery']) }}</div>
                    <div class="iz-kpi-label">En livraison</div>
                    <div class="iz-kpi-sub">Flux actifs en cours</div>
                </div>
            </div>
            <div class="iz-kpi kic-green">
                <div class="iz-kpi-icon"><i class="ti ti-circle-check"></i></div>
                <div class="iz-kpi-body">
                    <div class="iz-kpi-val">{{ number_format($stats['delivered']) }}</div>
                    <div class="iz-kpi-label">Livrées</div>
                    <div class="iz-kpi-sub">Confirmées avec succès</div>
                </div>
            </div>
        </div>

        {{-- ── SECTION HEADER ──────────────────────────────────────────── --}}
        <div class="iz-section-head">
            <div>
                <h2><i class="ti ti-building-community" style="color:#4f46e5"></i>Partenaires actifs</h2>
                <p>Cliquez sur un partenaire pour gérer ses règles d'envoi, réception et paiement.</p>
            </div>
            <span style="font-size:12px;font-weight:800;background:#ede9fe;color:#4f46e5;padding:3px 10px;border-radius:8px">
                {{ $integrations->count() }} partenaire(s)
            </span>
        </div>

        {{-- ── GRILLE PARTENAIRES ───────────────────────────────────────── --}}
        @php
            $intColors = ['#4f46e5','#ea580c','#16a34a','#7c3aed','#2563eb','#d97706','#0d9488','#dc2626'];
        @endphp

        <div class="iz-partner-grid">
            @forelse($integrations as $idx => $integration)
                @php
                    $ic = $intColors[$idx % count($intColors)];
                    $orders = $integration->orders ?? collect();
                    $total    = $orders->count();
                    $delivered= $orders->where('order_status','Livré')->count();
                    $inDel    = $orders->whereIn('order_status',['En livraison','Au dépôt'])->count();
                    $pending  = $orders->whereIn('integration_status',['pending',''])->count();
                @endphp
                <div class="iz-partner-card">
                    {{-- En-tête --}}
                    <div class="iz-pcard-head">
                        @if($integration->logo_path)
                            <img class="iz-pcard-logo" src="{{ asset('storage/'.$integration->logo_path) }}" alt="{{ $integration->name }}">
                        @else
                            <div class="iz-pcard-logo" style="background:{{ $ic }}">
                                {{ strtoupper(substr($integration->short_name ?? $integration->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="iz-pcard-info">
                            <div class="iz-pcard-name">
                                {{ \Illuminate\Support\Str::title($integration->name) }}
                                <span class="iz-status-badge {{ $integration->status === 'active' ? 'active' : 'inactive' }}">
                                    {{ $integration->status === 'active' ? 'Actif' : 'Inactif' }}
                                </span>
                            </div>
                            <div class="iz-pcard-meta">
                                {{ strtoupper($integration->type ?? 'API') }}
                                · {{ strtoupper($integration->short_name ?? '') }}
                                @if($integration->depots->isNotEmpty())
                                    · {{ $integration->depots->pluck('name')->join(', ') }}
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Stats --}}
                    <div class="iz-pcard-stats">
                        <div class="iz-pcard-stat">
                            <div class="val" style="color:{{ $ic }}">{{ number_format($total) }}</div>
                            <div class="lbl">Total</div>
                        </div>
                        <div class="iz-pcard-stat">
                            <div class="val" style="color:#16a34a">{{ number_format($delivered) }}</div>
                            <div class="lbl">Livrés</div>
                        </div>
                        <div class="iz-pcard-stat">
                            <div class="val" style="color:#7c3aed">{{ number_format($inDel) }}</div>
                            <div class="lbl">En cours</div>
                        </div>
                        <div class="iz-pcard-stat">
                            <div class="val" style="color:#ea580c">{{ number_format($pending) }}</div>
                            <div class="lbl">En attente</div>
                        </div>
                    </div>

                    {{-- Infos config --}}
                    <div class="iz-pcard-info-row">
                        <div class="iz-pcard-info-item">
                            <span class="il">Tarif livraison</span>
                            <span class="iv">{{ number_format((float)$integration->delivery_rate, 2) }} DT</span>
                        </div>
                        <div class="iz-pcard-info-item">
                            <span class="il">Tarif retour</span>
                            <span class="iv">{{ number_format((float)$integration->return_rate, 2) }} DT</span>
                        </div>
                        <div class="iz-pcard-info-item">
                            <span class="il">Villes</span>
                            <span class="iv">{{ collect($integration->trigger_cities ?? [])->take(2)->join(', ') ?: 'Toutes' }}
                                @if(count($integration->trigger_cities ?? []) > 2)+{{ count($integration->trigger_cities)-2 }}@endif
                            </span>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="iz-pcard-actions">
                        <button type="button" class="iz-pcard-btn"
                                data-open-integration-modal="send-{{ $integration->id }}">
                            <i class="ti ti-send"></i> Envoi
                        </button>
                        <button type="button" class="iz-pcard-btn"
                                data-open-integration-modal="receive-{{ $integration->id }}">
                            <i class="ti ti-package-import"></i> Réception
                        </button>
                        <button type="button" class="iz-pcard-btn"
                                data-open-integration-modal="payment-{{ $integration->id }}">
                            <i class="ti ti-cash"></i> Paiement
                        </button>
                        <button type="button" class="iz-pcard-btn primary"
                                data-open-integration-modal="edit-{{ $integration->id }}">
                            <i class="ti ti-settings"></i>
                        </button>
                        <a href="{{ route('admin.integrations.operations', [$integration, 'payment']) }}"
                           class="iz-pcard-btn" style="flex:0;padding:0 12px" title="Opérations">
                            <i class="ti ti-arrow-right"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="iz-empty" style="grid-column:1/-1">
                    <i class="ti ti-plug-off"></i>
                    <p>Aucune intégration configurée.</p>
                    <button type="button" class="iz-btn white" data-open-integration-modal="create"
                            style="background:#4f46e5;color:#fff;margin-top:12px;border:none">
                        <i class="ti ti-plus"></i> Créer la première intégration
                    </button>
                </div>
            @endforelse
        </div>

        {{-- ══════════════════════════════════════════════════════════
             MODALS — ne pas modifier (JS et structure intacts)
             ══════════════════════════════════════════════════════════ --}}

        <div class="integration-mini-modal" data-integration-modal="create">
            <div class="integration-mini-panel">
                <div class="integration-mini-head">
                    <div>
                        <h3>Créer une nouvelle intégration</h3>
                        <p>Ajoutez un partenaire avec ses informations techniques.</p>
                    </div>
                    <button type="button" class="integration-mini-close" data-close-integration-modal>×</button>
                </div>
                <div class="integration-mini-body">
                    <form method="POST" action="{{ route('admin.integrations.store') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="integration_modal_target" value="create">
                        @include('admin.integrations._form', [
                            'integration' => new \App\Models\Integration(app(\App\Services\Settings\AppSettingsService::class)->newIntegrationPayload()),
                            'integrationUiMode' => 'simple-create',
                            'integrationUiContext' => 'mini-modal',
                            'integrationModalTarget' => 'create',
                        ])
                    </form>
                </div>
            </div>
        </div>

        @foreach($integrations as $integration)
            <div class="integration-mini-modal" data-integration-modal="send-{{ $integration->id }}">
                <div class="integration-mini-panel">
                    <div class="integration-mini-head">
                        <div><h3>Règles d'envoi</h3><p>{{ $integration->name }}</p></div>
                        <button type="button" class="integration-mini-close" data-close-integration-modal>×</button>
                    </div>
                    <form method="POST" action="{{ route('admin.integrations.update', $integration) }}" class="integration-mini-body">
                        @csrf @method('PUT')
                        <input type="hidden" name="integration_modal_target" value="send-{{ $integration->id }}">
                        @include('admin.integrations._update_hidden_fields', ['integration' => $integration, 'except' => ['send_allowed_statuses', 'send_allowed_payment_statuses']])
                        <div class="integration-mini-grid">
                            <label class="integration-field">
                                <span class="integration-label">Statuts éligibles à l'envoi</span>
                                <textarea class="textarea-field" name="send_allowed_statuses" rows="5">{{ old('send_allowed_statuses', implode("\n", $integration->send_allowed_statuses ?? ['Au depot'])) }}</textarea>
                            </label>
                            <label class="integration-field">
                                <span class="integration-label">Paiements éligibles à l'envoi</span>
                                <textarea class="textarea-field" name="send_allowed_payment_statuses" rows="5">{{ old('send_allowed_payment_statuses', implode("\n", $integration->send_allowed_payment_statuses ?? ['Non paye'])) }}</textarea>
                            </label>
                        </div>
                        <div class="integration-mini-actions">
                            <button type="button" class="action-btn secondary" data-close-integration-modal>Annuler</button>
                            <button class="action-btn primary">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="integration-mini-modal" data-integration-modal="receive-{{ $integration->id }}">
                <div class="integration-mini-panel">
                    <div class="integration-mini-head">
                        <div><h3>Règles de réception</h3><p>{{ $integration->name }}</p></div>
                        <button type="button" class="integration-mini-close" data-close-integration-modal>×</button>
                    </div>
                    <form method="POST" action="{{ route('admin.integrations.update', $integration) }}" class="integration-mini-body">
                        @csrf @method('PUT')
                        <input type="hidden" name="integration_modal_target" value="receive-{{ $integration->id }}">
                        @include('admin.integrations._update_hidden_fields', ['integration' => $integration, 'except' => ['receive_allowed_statuses']])
                        <label class="integration-field">
                            <span class="integration-label">Statuts éligibles à la réception</span>
                            <textarea class="textarea-field" name="receive_allowed_statuses" rows="5">{{ old('receive_allowed_statuses', implode("\n", $integration->receive_allowed_statuses ?? ['Inter-retour'])) }}</textarea>
                        </label>
                        <div class="integration-mini-actions">
                            <button type="button" class="action-btn secondary" data-close-integration-modal>Annuler</button>
                            <button class="action-btn primary">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="integration-mini-modal" data-integration-modal="payment-{{ $integration->id }}">
                <div class="integration-mini-panel">
                    <div class="integration-mini-head">
                        <div><h3>Règles de paiement</h3><p>{{ $integration->name }}</p></div>
                        <button type="button" class="integration-mini-close" data-close-integration-modal>×</button>
                    </div>
                    <form method="POST" action="{{ route('admin.integrations.update', $integration) }}" class="integration-mini-body">
                        @csrf @method('PUT')
                        <input type="hidden" name="integration_modal_target" value="payment-{{ $integration->id }}">
                        @include('admin.integrations._update_hidden_fields', ['integration' => $integration, 'except' => ['payment_allowed_statuses']])
                        <label class="integration-field">
                            <span class="integration-label">Paiements éligibles à la confirmation</span>
                            <textarea class="textarea-field" name="payment_allowed_statuses" rows="5">{{ old('payment_allowed_statuses', implode("\n", $integration->payment_allowed_statuses ?? ['Non paye'])) }}</textarea>
                        </label>
                        <div class="integration-mini-actions">
                            <button type="button" class="action-btn secondary" data-close-integration-modal>Annuler</button>
                            <button class="action-btn primary">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="integration-mini-modal" data-integration-modal="edit-{{ $integration->id }}">
                <div class="integration-mini-panel">
                    <div class="integration-mini-head">
                        <div><h3>Modifier l'intégration</h3><p>{{ $integration->name }} — configuration complète.</p></div>
                        <button type="button" class="integration-mini-close" data-close-integration-modal>×</button>
                    </div>
                    <div class="integration-mini-body">
                        <form method="POST" action="{{ route('admin.integrations.update', $integration) }}" enctype="multipart/form-data">
                            @csrf @method('PUT')
                            <input type="hidden" name="integration_modal_target" value="edit-{{ $integration->id }}">
                            @include('admin.integrations._form', [
                                'integration' => $integration,
                                'integrationUiMode' => 'simple-create',
                                'integrationUiContext' => 'mini-modal',
                                'integrationModalTarget' => 'edit-'.$integration->id,
                            ])
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <script>
        const paymentData = @json($paymentBreakdown);
        const statusData  = @json($statusBreakdown);

        document.addEventListener('DOMContentLoaded', function () {
            function openIntegrationModal(modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
            function closeIntegrationModal(modal) {
                modal.classList.remove('active');
                if (!document.querySelector('.integration-mini-modal.active')) {
                    document.body.style.overflow = '';
                }
            }
            document.querySelectorAll('[data-open-integration-modal]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const modal = document.querySelector('[data-integration-modal="' + btn.dataset.openIntegrationModal + '"]');
                    if (modal) openIntegrationModal(modal);
                });
            });
            document.querySelectorAll('[data-close-integration-modal]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const modal = btn.closest('.integration-mini-modal');
                    if (modal) closeIntegrationModal(modal);
                });
            });
            document.querySelectorAll('.integration-mini-modal').forEach(function (modal) {
                modal.addEventListener('click', function (event) {
                    if (event.target === modal) closeIntegrationModal(modal);
                });
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    document.querySelectorAll('.integration-mini-modal.active').forEach(closeIntegrationModal);
                }
            });
            const reopenTarget = @json(old('integration_modal_target'));
            if (reopenTarget) {
                const modal = document.querySelector('[data-integration-modal="' + reopenTarget + '"]');
                if (modal) openIntegrationModal(modal);
            }
        });
    </script>
@endsection
