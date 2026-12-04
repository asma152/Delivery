@extends('layouts.shipper')

@section('title', 'API Wassili Route')
@section('page-title', 'API Wassili Route')
@section('page-subtitle', 'Intégrez Wassili Route directement dans votre plateforme via notre API sécurisée')

@push('styles')
<style>
.api-page{display:grid;gap:18px}

/* Hero */
.api-hero{background:linear-gradient(135deg,#1e1545 0%,#2e2161 60%,#3d2d80 100%);border-radius:20px;padding:28px 30px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;position:relative;overflow:hidden}
.api-hero::before{content:'';position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.04)}
.api-hero::after{content:'';position:absolute;left:40%;bottom:-40px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.03)}
.api-hero-copy{position:relative;z-index:1}
.api-hero-badge{display:inline-flex;align-items:center;gap:7px;padding:4px 13px;border-radius:999px;background:rgba(255,255,255,.12);color:rgba(255,255,255,.9);font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-bottom:10px}
.api-hero-badge i{font-size:13px}
.api-hero-copy h2{font-size:24px;font-weight:900;color:#fff;letter-spacing:-.03em;margin:0}
.api-hero-copy p{font-size:12px;font-weight:600;color:rgba(255,255,255,.65);margin-top:7px;line-height:1.6;max-width:520px}
.api-hero-actions{position:relative;z-index:1;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.api-hero-btn{min-height:40px;padding:0 18px;border-radius:12px;font-size:11.5px;font-weight:800;display:inline-flex;align-items:center;gap:8px;text-decoration:none;border:0;cursor:pointer;transition:all .15s}
.api-hero-btn.white{background:#fff;color:#1e1545}
.api-hero-btn.white:hover{background:#f5f3ff}
.api-hero-btn.ghost{background:rgba(255,255,255,.12);color:#fff;border:1px solid rgba(255,255,255,.2)}
.api-hero-btn.ghost:hover{background:rgba(255,255,255,.18)}
.api-hero-btn.red{background:rgba(239,68,68,.2);color:#fca5a5;border:1px solid rgba(239,68,68,.35)}
.api-hero-btn.red:hover{background:rgba(239,68,68,.3)}

/* Grid */
.api-grid{display:grid;grid-template-columns:1fr 380px;gap:18px;align-items:start}
.api-main{display:grid;gap:16px}
.api-side{display:grid;gap:14px;position:sticky;top:80px}

/* Card */
.api-card{background:#fff;border:1px solid #edf2f7;border-radius:18px;overflow:hidden}
.api-card-head{display:flex;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.api-card-head-icon{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;font-size:17px;flex-shrink:0}
.api-card-head-icon.purple{background:#efeaff;color:#6c4cff}
.api-card-head-icon.green{background:#ecfdf3;color:#16a34a}
.api-card-head-icon.amber{background:#fffbeb;color:#f59e0b}
.api-card-title{font-size:13px;font-weight:900;color:#101828;letter-spacing:-.02em}
.api-card-sub{font-size:10px;font-weight:600;color:#94a3b8;margin-top:2px}
.api-card-body{padding:18px 20px}

/* API key box */
.api-key-box{display:flex;align-items:center;gap:10px;padding:13px 16px;border-radius:14px;background:#f9fafb;border:1px solid #edf2f7;margin-bottom:14px}
.api-key-val{flex:1;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;font-weight:700;color:#101828;word-break:break-all;letter-spacing:.02em}
.api-key-val.masked{color:#94a3b8;letter-spacing:.1em}
.api-key-actions{display:flex;gap:7px;flex-shrink:0}
.api-key-btn{min-height:32px;padding:0 11px;border-radius:9px;border:1px solid #e5e9f0;background:#fff;color:#475467;font-size:10px;font-weight:800;display:inline-flex;align-items:center;gap:5px;cursor:pointer;transition:all .13s}
.api-key-btn:hover{background:#f5f3ff;border-color:#c4b5fd;color:#6c4cff}
.api-key-btn.danger:hover{background:#fff1f2;border-color:#fecaca;color:#dc2626}

/* Status badge */
.api-status-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 14px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9;margin-bottom:10px}
.api-status-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;font-size:10px;font-weight:900}
.api-status-badge.active{background:#ecfdf3;color:#16a34a}
.api-status-badge.inactive{background:#fff1f2;color:#ef4444}
.api-status-badge i{font-size:12px}

/* KPI strip */
.api-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:14px}
.api-kpi{padding:12px 14px;border-radius:14px;background:#f9fafb;border:1px solid #f1f5f9;text-align:center}
.api-kpi span{display:block;font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em}
.api-kpi strong{display:block;font-size:20px;font-weight:950;color:#101828;margin-top:3px;letter-spacing:-.03em}

/* Endpoint list */
.api-endpoints{display:grid;gap:10px}
.api-endpoint{border-radius:14px;border:1px solid #edf2f7;overflow:hidden}
.api-endpoint-head{display:flex;align-items:center;gap:10px;padding:11px 15px;cursor:pointer;user-select:none;background:#f9fafb}
.api-endpoint-head:hover{background:#f5f3ff}
.api-method{display:inline-flex;align-items:center;min-height:24px;padding:0 10px;border-radius:6px;font-size:10px;font-weight:900;font-family:ui-monospace,monospace;flex-shrink:0}
.api-method.post{background:#eff6ff;color:#3b82f6}
.api-method.get{background:#ecfdf3;color:#16a34a}
.api-endpoint-path{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11.5px;font-weight:800;color:#101828;flex:1}
.api-endpoint-label{font-size:10px;font-weight:700;color:#64748b;flex-shrink:0}
.api-endpoint-chevron{font-size:14px;color:#94a3b8;transition:transform .2s;flex-shrink:0}
.api-endpoint[open] .api-endpoint-chevron{transform:rotate(180deg)}
.api-endpoint-body{padding:14px 16px;border-top:1px solid #f1f5f9;background:#fff}
.api-endpoint-desc{font-size:11px;font-weight:600;color:#64748b;margin-bottom:12px;line-height:1.6}
.api-fields-table{width:100%;border-collapse:collapse;font-size:10.5px}
.api-fields-table th{padding:7px 10px;background:#f8fafc;border-bottom:1px solid #edf2f7;text-align:left;font-size:9px;font-weight:900;color:#94a3b8;letter-spacing:.08em;text-transform:uppercase}
.api-fields-table td{padding:7px 10px;border-bottom:1px solid #f8f9fa;vertical-align:top}
.api-fields-table tr:last-child td{border-bottom:none}
.api-field-name{font-family:ui-monospace,monospace;font-size:10px;font-weight:800;color:#6c4cff}
.api-field-req{color:#ef4444;margin-left:2px}
.api-field-type{font-size:9.5px;font-weight:700;color:#94a3b8}
.api-field-desc{font-size:10.5px;font-weight:600;color:#64748b;line-height:1.5}
.api-example{margin-top:12px}
.api-example-label{font-size:9px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em;margin-bottom:6px}
.api-code{background:#1e1e2e;color:#cdd6f4;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:10.5px;padding:12px 14px;border-radius:12px;overflow-x:auto;line-height:1.6;white-space:pre}
.api-code .key{color:#89b4fa}
.api-code .val{color:#a6e3a1}
.api-code .str{color:#f9e2af}

/* Logs table */
.api-log-table{width:100%;border-collapse:separate;border-spacing:0}
.api-log-table th{padding:9px 12px;background:#f8fafc;border-bottom:1px solid #edf2f7;text-align:left;font-size:9px;font-weight:900;color:#94a3b8;letter-spacing:.08em;text-transform:uppercase}
.api-log-table td{padding:10px 12px;border-bottom:1px solid #f1f5f9;font-size:10.5px;font-weight:600;color:#344054;vertical-align:middle}
.api-log-table tr:last-child td{border-bottom:none}
.api-log-table tr:hover td{background:#fafaff}
.api-status-pill{display:inline-flex;align-items:center;min-height:20px;padding:0 8px;border-radius:999px;font-size:9px;font-weight:900}
.api-status-pill.ok{background:#ecfdf3;color:#16a34a}
.api-status-pill.err{background:#fff1f2;color:#ef4444}
.api-status-pill.warn{background:#fffbeb;color:#f59e0b}

/* Env badge */
.env-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;font-size:10px;font-weight:800}
.env-badge.prod{background:#ecfdf3;border:1px solid #bbf7d0;color:#16a34a}

/* No key state */
.api-no-key{padding:32px;text-align:center}
.api-no-key i{font-size:48px;color:#e5e9f0;display:block;margin-bottom:14px}
.api-no-key p{font-size:13px;font-weight:700;color:#94a3b8;margin-bottom:6px}
.api-no-key span{font-size:11px;font-weight:600;color:#94a3b8;display:block;margin-bottom:20px}

@media(max-width:1200px){.api-grid{grid-template-columns:1fr}.api-side{position:static}}
@media(max-width:760px){.api-kpis{grid-template-columns:1fr 1fr}.api-hero{flex-direction:column}}
</style>
@endpush

@section('content')
<div class="api-page">

    {{-- ── HERO ── --}}
    <div class="api-hero">
        <div class="api-hero-copy">
            <span class="api-hero-badge"><i class="ti ti-api"></i> Wassili Route API v1</span>
            <h2>Intégrez Wassili Route dans votre plateforme</h2>
            <p>
                Vous avez une boutique en ligne ou un système de gestion ?
                Automatisez la création de vos pick-up, suivez vos colis en temps réel et
                récupérez les statuts directement depuis votre système via notre API REST sécurisée.
            </p>
        </div>
        <div class="api-hero-actions">
            @if($shipper->api_key)
                <form method="POST" action="{{ route('shipper.api.generate') }}" style="margin:0">
                    @csrf
                    <button class="api-hero-btn white" type="submit">
                        <i class="ti ti-refresh"></i> Régénérer la clé
                    </button>
                </form>
                <form method="POST" action="{{ route('shipper.api.revoke') }}" style="margin:0">
                    @csrf
                    <button class="api-hero-btn red" type="submit">
                        <i class="ti ti-trash"></i> Révoquer
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('shipper.api.generate') }}" style="margin:0">
                    @csrf
                    <button class="api-hero-btn white" type="submit">
                        <i class="ti ti-key"></i> Générer ma clé API
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Flash --}}
    @if(session('success'))
        <div style="padding:12px 16px;border-radius:14px;background:#ecfdf3;border:1px solid #bbf7d0;color:#16a34a;font-size:11.5px;font-weight:700;display:flex;align-items:center;gap:8px">
            <i class="ti ti-circle-check" style="font-size:17px"></i>{{ session('success') }}
        </div>
    @endif

    <div class="api-grid">

        {{-- ── COL GAUCHE : Documentation ── --}}
        <div class="api-main">

            {{-- Clé API --}}
            <div class="api-card">
                <div class="api-card-head">
                    <div class="api-card-head-icon purple"><i class="ti ti-key"></i></div>
                    <div>
                        <div class="api-card-title">Votre clé d'accès API</div>
                        <div class="api-card-sub">Incluez ce token dans chaque requête — champ <code>token</code></div>
                    </div>
                </div>
                <div class="api-card-body">
                    @if($shipper->api_key)
                        {{-- Status --}}
                        <div class="api-status-row">
                            <span style="font-size:11px;font-weight:700;color:#344054">Statut de l'API</span>
                            <div style="display:flex;align-items:center;gap:10px">
                                <span class="api-status-badge {{ $shipper->api_enabled ? 'active' : 'inactive' }}">
                                    <i class="ti {{ $shipper->api_enabled ? 'ti-circle-check' : 'ti-circle-x' }}"></i>
                                    {{ $shipper->api_enabled ? 'Active' : 'Désactivée' }}
                                </span>
                                <form method="POST" action="{{ route('shipper.api.toggle') }}" style="margin:0">
                                    @csrf
                                    <button class="api-key-btn" type="submit" style="font-size:9.5px">
                                        <i class="ti {{ $shipper->api_enabled ? 'ti-player-pause' : 'ti-player-play' }}"></i>
                                        {{ $shipper->api_enabled ? 'Désactiver' : 'Activer' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        {{-- Token --}}
                        <div class="api-key-box">
                            <div class="api-key-val masked" id="apiTokenDisplay" data-token="{{ $shipper->api_key }}">
                                {{ str_repeat('•', 20) }}{{ substr($shipper->api_key, -8) }}
                            </div>
                            <div class="api-key-actions">
                                <button class="api-key-btn" onclick="toggleToken()" id="toggleBtn">
                                    <i class="ti ti-eye"></i> Afficher
                                </button>
                                <button class="api-key-btn" onclick="copyToken()">
                                    <i class="ti ti-copy"></i> Copier
                                </button>
                            </div>
                        </div>

                        <div style="font-size:10px;font-weight:600;color:#94a3b8;display:flex;align-items:center;gap:6px">
                            <i class="ti ti-calendar" style="font-size:13px"></i>
                            Générée le {{ optional($shipper->api_key_generated_at)->format('d/m/Y à H:i') ?? 'date inconnue' }}
                        </div>
                    @else
                        <div class="api-no-key">
                            <i class="ti ti-key"></i>
                            <p>Aucune clé API générée</p>
                            <span>Cliquez sur "Générer ma clé API" pour commencer à intégrer Wassili Route dans votre système.</span>
                            <form method="POST" action="{{ route('shipper.api.generate') }}">
                                @csrf
                                <button class="api-hero-btn white" type="submit" style="background:#5f38f5;color:#fff;margin:auto">
                                    <i class="ti ti-key"></i> Générer ma clé API
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Base URL & remarques --}}
            <div class="api-card">
                <div class="api-card-head">
                    <div class="api-card-head-icon green"><i class="ti ti-server"></i></div>
                    <div>
                        <div class="api-card-title">Environnement & Règles</div>
                        <div class="api-card-sub">Informations essentielles pour bien utiliser l'API</div>
                    </div>
                </div>
                <div class="api-card-body">
                    <div style="display:grid;gap:10px;margin-bottom:16px">
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 13px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9">
                            <div>
                                <span style="font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;display:block">Base URL</span>
                                <code style="font-size:12px;font-weight:800;color:#101828;font-family:ui-monospace,monospace">{{ url('') }}</code>
                            </div>
                            <span class="env-badge prod"><i class="ti ti-circle-dot" style="font-size:11px"></i> Production</span>
                        </div>
                        <div style="padding:10px 13px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9">
                            <span style="font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;display:block;margin-bottom:8px">Version API</span>
                            <code style="font-size:12px;font-weight:800;color:#101828;font-family:ui-monospace,monospace">v1</code>
                            <span style="font-size:10px;font-weight:600;color:#94a3b8;margin-left:8px">—</span>
                            <span style="font-size:10px;font-weight:600;color:#64748b;margin-left:4px">Tous les endpoints : <code style="color:#6c4cff">/api/v1/...</code></span>
                        </div>
                    </div>
                    <div style="display:grid;gap:7px">
                        @foreach([
                            ['icon' => 'ti-lock', 'text' => 'Tous les endpoints authentifiés exigent le champ <code>token</code> dans le body JSON.'],
                            ['icon' => 'ti-arrow-bar-right', 'text' => 'Méthode HTTP : <strong>POST</strong> pour toutes les opérations sauf <code>/api/v1/zones</code> (GET ou POST).'],
                            ['icon' => 'ti-code', 'text' => 'Content-Type : <code>application/json</code> obligatoire.'],
                            ['icon' => 'ti-shield-check', 'text' => 'Votre clé est liée à votre compte expéditeur — ne la partagez pas.'],
                            ['icon' => 'ti-refresh', 'text' => 'En cas de compromission, régénérez immédiatement votre clé depuis cette page.'],
                        ] as $rule)
                            <div style="display:flex;align-items:flex-start;gap:9px;padding:8px 12px;border-radius:10px;background:#f8fafc;border:1px solid #f1f5f9">
                                <i class="ti {{ $rule['icon'] }}" style="font-size:15px;color:#6c4cff;flex-shrink:0;margin-top:1px"></i>
                                <span style="font-size:10.5px;font-weight:600;color:#344054;line-height:1.55">{!! $rule['text'] !!}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Endpoints --}}
            <div class="api-card">
                <div class="api-card-head">
                    <div class="api-card-head-icon purple"><i class="ti ti-api-app"></i></div>
                    <div>
                        <div class="api-card-title">Endpoints disponibles</div>
                        <div class="api-card-sub">Cliquez sur un endpoint pour voir sa documentation détaillée</div>
                    </div>
                </div>
                <div class="api-card-body">
                    <div class="api-endpoints">

                        {{-- POST /api/v1/pickups --}}
                        <details class="api-endpoint">
                            <summary class="api-endpoint-head">
                                <span class="api-method post">POST</span>
                                <span class="api-endpoint-path">/api/v1/pickups</span>
                                <span class="api-endpoint-label">Créer un pickup</span>
                                <i class="ti ti-chevron-down api-endpoint-chevron"></i>
                            </summary>
                            <div class="api-endpoint-body">
                                <p class="api-endpoint-desc">Crée une nouvelle commande (pickup) dans Wassili Route. La commande est immédiatement visible dans votre espace expéditeur. Un numéro de tracking unique est retourné.</p>
                                <table class="api-fields-table">
                                    <thead><tr><th>Champ</th><th>Type</th><th>Description</th></tr></thead>
                                    <tbody>
                                        @foreach([
                                            ['token','string','Votre clé API', true],
                                            ['nomResponsableDestination','string','Nom du destinataire', true],
                                            ['telContactDestination','string','Téléphone destinataire', true],
                                            ['adresseDestination','string','Adresse de livraison', true],
                                            ['gouvernoratDestination','string','Gouvernorat (ex: Tunis)', true],
                                            ['delegationDestination','string','Délégation', true],
                                            ['localiteDestination','string','Localité', true],
                                            ['nomProduit','string','Nom du produit', true],
                                            ['description','string','Description du colis', true],
                                            ['quantite','number','Nombre de pièces', true],
                                            ['prixTotal','number','Valeur totale COD (DT)', true],
                                            ['reference','string','Votre référence interne', false],
                                            ['fragile','boolean','Colis fragile (true/false)', false],
                                            ['allowOpening','boolean','Autoriser l\'ouverture', false],
                                            ['nomContactSource','string','Nom contact expéditeur', false],
                                        ] as [$name, $type, $desc, $req])
                                            <tr>
                                                <td><span class="api-field-name">{{ $name }}</span>@if($req)<span class="api-field-req">*</span>@endif</td>
                                                <td><span class="api-field-type">{{ $type }}</span></td>
                                                <td><span class="api-field-desc">{{ $desc }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div class="api-example">
                                    <div class="api-example-label">Exemple de requête</div>
                                    <div class="api-code">POST {{ url('api/v1/pickups') }}
Content-Type: application/json

{
  <span class="key">"token"</span>: <span class="str">"{{ $shipper->api_key ? substr($shipper->api_key,0,12).'...' : 'VOTRE_API_KEY' }}"</span>,
  <span class="key">"nomResponsableDestination"</span>: <span class="str">"Ahmed Ben Ali"</span>,
  <span class="key">"telContactDestination"</span>: <span class="str">"25123456"</span>,
  <span class="key">"adresseDestination"</span>: <span class="str">"Rue de la Liberté"</span>,
  <span class="key">"gouvernoratDestination"</span>: <span class="str">"Tunis"</span>,
  <span class="key">"delegationDestination"</span>: <span class="str">"Le Bardo"</span>,
  <span class="key">"localiteDestination"</span>: <span class="str">"Centre"</span>,
  <span class="key">"nomProduit"</span>: <span class="str">"Chaussures Nike"</span>,
  <span class="key">"description"</span>: <span class="str">"Boîte carton 30x30x15"</span>,
  <span class="key">"quantite"</span>: <span class="val">1</span>,
  <span class="key">"prixTotal"</span>: <span class="val">120</span>,
  <span class="key">"reference"</span>: <span class="str">"CMD-2026-001"</span>,
  <span class="key">"fragile"</span>: <span class="val">false</span>
}</div>
                                    <div class="api-example-label" style="margin-top:12px">Réponse (201 Created)</div>
                                    <div class="api-code">{
  <span class="key">"pickup"</span>: {
    <span class="key">"id"</span>: <span class="val">1234</span>,
    <span class="key">"trackingNumber"</span>: <span class="str">"WR-2026-0001234"</span>,
    <span class="key">"status"</span>: <span class="str">"Created"</span>,
    <span class="key">"reference"</span>: <span class="str">"CMD-2026-001"</span>,
    <span class="key">"prix total"</span>: <span class="val">120</span>,
    <span class="key">"destination"</span>: <span class="str">"Ahmed Ben Ali"</span>,
    <span class="key">"created_at"</span>: <span class="str">"2026-06-06 14:30:00"</span>
  },
  <span class="key">"expediteur"</span>: <span class="str">"{{ $shipper->name }}"</span>
}</div>
                                </div>
                            </div>
                        </details>

                        {{-- POST /api/v1/pickups/{tracking}/status --}}
                        <details class="api-endpoint">
                            <summary class="api-endpoint-head">
                                <span class="api-method post">POST</span>
                                <span class="api-endpoint-path">/api/v1/pickups/{trackingNumber}/status</span>
                                <span class="api-endpoint-label">Statut d'un pickup</span>
                                <i class="ti ti-chevron-down api-endpoint-chevron"></i>
                            </summary>
                            <div class="api-endpoint-body">
                                <p class="api-endpoint-desc">Récupère le statut actuel d'un pickup appartenant à votre compte. Accepte l'ID numérique ou le numéro de tracking complet.</p>
                                <table class="api-fields-table">
                                    <thead><tr><th>Champ</th><th>Type</th><th>Description</th></tr></thead>
                                    <tbody>
                                        <tr><td><span class="api-field-name">token</span><span class="api-field-req">*</span></td><td><span class="api-field-type">string</span></td><td>Votre clé API</td></tr>
                                        <tr><td><span class="api-field-name">trackingNumber</span><span class="api-field-req">*</span></td><td><span class="api-field-type">URL param</span></td><td>ID ou numéro de tracking (ex: WR-2026-0001234)</td></tr>
                                    </tbody>
                                </table>
                                <div class="api-example">
                                    <div class="api-example-label">Réponse (200)</div>
                                    <div class="api-code">{
  <span class="key">"pickupId"</span>: <span class="str">"1234"</span>,
  <span class="key">"trackingNumber"</span>: <span class="str">"WR-2026-0001234"</span>,
  <span class="key">"status"</span>: <span class="str">"En livraison"</span>,
  <span class="key">"sub_status"</span>: <span class="val">null</span>,
  <span class="key">"reference"</span>: <span class="str">"CMD-2026-001"</span>,
  <span class="key">"client_name"</span>: <span class="str">"Ahmed Ben Ali"</span>,
  <span class="key">"client_phone"</span>: <span class="str">"25123456"</span>,
  <span class="key">"city"</span>: <span class="str">"Tunis"</span>,
  <span class="key">"updated_at"</span>: <span class="str">"2026-06-06 10:30:00"</span>
}</div>
                                </div>
                            </div>
                        </details>

                        {{-- POST /api/v1/pickups/statuses --}}
                        <details class="api-endpoint">
                            <summary class="api-endpoint-head">
                                <span class="api-method post">POST</span>
                                <span class="api-endpoint-path">/api/v1/pickups/statuses</span>
                                <span class="api-endpoint-label">Statuts en masse</span>
                                <i class="ti ti-chevron-down api-endpoint-chevron"></i>
                            </summary>
                            <div class="api-endpoint-body">
                                <p class="api-endpoint-desc">Récupère les statuts de plusieurs pickups en une seule requête. Maximum 100 tracking numbers par appel.</p>
                                <div class="api-example">
                                    <div class="api-example-label">Exemple de requête</div>
                                    <div class="api-code">{
  <span class="key">"token"</span>: <span class="str">"VOTRE_API_KEY"</span>,
  <span class="key">"tracking_numbers"</span>: [<span class="str">"WR-2026-0001234"</span>, <span class="str">"WR-2026-0001235"</span>, <span class="val">1236</span>]
}</div>
                                </div>
                            </div>
                        </details>

                        {{-- POST /api/v1/track --}}
                        <details class="api-endpoint">
                            <summary class="api-endpoint-head">
                                <span class="api-method post">POST</span>
                                <span class="api-endpoint-path">/api/v1/track</span>
                                <span class="api-endpoint-label">Suivi public</span>
                                <i class="ti ti-chevron-down api-endpoint-chevron"></i>
                            </summary>
                            <div class="api-endpoint-body">
                                <p class="api-endpoint-desc">Suivi public d'un colis avec son historique complet. Aucun token requis — peut être intégré dans une page de suivi client.</p>
                                <div class="api-example">
                                    <div class="api-example-label">Exemple</div>
                                    <div class="api-code">{ <span class="key">"track"</span>: <span class="str">"WR-2026-0001234"</span> }</div>
                                </div>
                            </div>
                        </details>

                        {{-- GET /api/v1/zones --}}
                        <details class="api-endpoint">
                            <summary class="api-endpoint-head">
                                <span class="api-method get">GET</span>
                                <span class="api-endpoint-path">/api/v1/zones</span>
                                <span class="api-endpoint-label">Zones disponibles</span>
                                <i class="ti ti-chevron-down api-endpoint-chevron"></i>
                            </summary>
                            <div class="api-endpoint-body">
                                <p class="api-endpoint-desc">Retourne toutes les villes et localités disponibles pour la livraison. Utilisez ces valeurs exactes pour les champs gouvernoratDestination, delegationDestination et localiteDestination.</p>
                            </div>
                        </details>

                        {{-- POST /api/v1/profile --}}
                        <details class="api-endpoint">
                            <summary class="api-endpoint-head">
                                <span class="api-method post">POST</span>
                                <span class="api-endpoint-path">/api/v1/profile</span>
                                <span class="api-endpoint-label">Profil expéditeur</span>
                                <i class="ti ti-chevron-down api-endpoint-chevron"></i>
                            </summary>
                            <div class="api-endpoint-body">
                                <p class="api-endpoint-desc">Retourne les informations de votre compte expéditeur (tarifs, statut, compteurs d'activité).</p>
                            </div>
                        </details>

                    </div>
                </div>
            </div>

            {{-- Codes d'erreur --}}
            <div class="api-card">
                <div class="api-card-head">
                    <div class="api-card-head-icon amber"><i class="ti ti-alert-triangle"></i></div>
                    <div>
                        <div class="api-card-title">Codes de réponse</div>
                        <div class="api-card-sub">Statuts HTTP retournés par l'API</div>
                    </div>
                </div>
                <div class="api-card-body">
                    <div style="display:grid;gap:8px">
                        @foreach([
                            ['200','OK','Requête réussie'],
                            ['201','Created','Pickup créé avec succès'],
                            ['401','Unauthorized','Token manquant ou invalide'],
                            ['403','Forbidden','Compte désactivé ou accès API refusé'],
                            ['404','Not Found','Pickup introuvable'],
                            ['422','Unprocessable','Données invalides ou champs requis manquants'],
                            ['500','Server Error','Erreur interne — contactez Wassili Route'],
                        ] as [$code, $label, $desc])
                            <div style="display:flex;align-items:center;gap:12px;padding:9px 13px;border-radius:11px;background:#f9fafb;border:1px solid #f1f5f9">
                                <code style="font-size:12px;font-weight:900;color:{{ in_array($code,['200','201']) ? '#16a34a' : ($code==='401'||$code==='403'?'#ef4444':'#f59e0b') }};font-family:ui-monospace,monospace;min-width:36px">{{ $code }}</code>
                                <strong style="font-size:10.5px;font-weight:800;color:#101828;min-width:110px">{{ $label }}</strong>
                                <span style="font-size:10.5px;font-weight:600;color:#64748b">{{ $desc }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

        </div>

        {{-- ── COL DROITE : Stats + Logs ── --}}
        <div class="api-side">

            {{-- Stats --}}
            <div class="api-card">
                <div class="api-card-head">
                    <div class="api-card-head-icon green"><i class="ti ti-chart-bar"></i></div>
                    <div>
                        <div class="api-card-title">Activité API</div>
                        <div class="api-card-sub">Vos appels API</div>
                    </div>
                </div>
                <div class="api-card-body">
                    <div class="api-kpis">
                        <div class="api-kpi">
                            <span>Aujourd'hui</span>
                            <strong>{{ $stats['calls_today'] }}</strong>
                        </div>
                        <div class="api-kpi">
                            <span>Ce mois</span>
                            <strong>{{ $stats['calls_month'] }}</strong>
                        </div>
                        <div class="api-kpi">
                            <span>Total</span>
                            <strong>{{ $stats['total_calls'] }}</strong>
                        </div>
                    </div>
                    <div style="display:grid;gap:8px">
                        <div style="display:flex;justify-content:space-between;padding:9px 12px;border-radius:11px;background:#f9fafb;border:1px solid #f1f5f9">
                            <span style="font-size:10.5px;font-weight:700;color:#64748b">Pickups créés via API</span>
                            <strong style="font-size:11px;font-weight:900;color:#101828">{{ $stats['pickups_created'] }}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:9px 12px;border-radius:11px;background:#f9fafb;border:1px solid #f1f5f9">
                            <span style="font-size:10.5px;font-weight:700;color:#64748b">Taux de succès</span>
                            <strong style="font-size:11px;font-weight:900;color:#16a34a">{{ $stats['success_rate'] }}%</strong>
                        </div>
                        @if($stats['last_call'])
                            <div style="display:flex;justify-content:space-between;padding:9px 12px;border-radius:11px;background:#f9fafb;border:1px solid #f1f5f9">
                                <span style="font-size:10.5px;font-weight:700;color:#64748b">Dernier appel</span>
                                <strong style="font-size:10.5px;font-weight:800;color:#101828">{{ \Carbon\Carbon::parse($stats['last_call'])->diffForHumans() }}</strong>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Logs récents --}}
            <div class="api-card">
                <div class="api-card-head">
                    <div class="api-card-head-icon purple"><i class="ti ti-history"></i></div>
                    <div>
                        <div class="api-card-title">Journal des appels</div>
                        <div class="api-card-sub">15 derniers appels API</div>
                    </div>
                </div>
                <div style="overflow-x:auto">
                    @if($logs->isEmpty())
                        <div style="padding:24px;text-align:center;color:#94a3b8;font-size:11px;font-weight:700">
                            <i class="ti ti-history" style="font-size:28px;color:#e5e9f0;display:block;margin-bottom:8px"></i>
                            Aucun appel API enregistré.
                        </div>
                    @else
                        <table class="api-log-table">
                            <thead>
                                <tr>
                                    <th>Endpoint</th>
                                    <th>Statut</th>
                                    <th>Ms</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($logs as $log)
                                    <tr>
                                        <td>
                                            <span style="font-family:ui-monospace,monospace;font-size:9.5px;color:#64748b">
                                                {{ Str::limit($log->endpoint, 28) }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="api-status-pill {{ $log->status_code < 300 ? 'ok' : ($log->status_code < 500 ? 'warn' : 'err') }}">
                                                {{ $log->status_code }}
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size:10px;color:#94a3b8">{{ $log->response_time_ms ?? '—' }}</span>
                                        </td>
                                        <td>
                                            <span style="font-size:9.5px;color:#94a3b8;white-space:nowrap">
                                                {{ optional($log->created_at)->format('d/m H:i') }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>

<script>
let shown = false;
const display = document.getElementById('apiTokenDisplay');
const btn = document.getElementById('toggleBtn');
const token = display ? display.dataset.token : '';

function toggleToken() {
    shown = !shown;
    if (shown) {
        display.textContent = token;
        display.classList.remove('masked');
        btn.innerHTML = '<i class="ti ti-eye-off"></i> Masquer';
    } else {
        display.textContent = '••••••••••••••••••••' + token.slice(-8);
        display.classList.add('masked');
        btn.innerHTML = '<i class="ti ti-eye"></i> Afficher';
    }
}

function copyToken() {
    if (!token) return;
    navigator.clipboard.writeText(token).then(() => {
        const orig = btn.previousElementSibling?.nextElementSibling || document.querySelector('[onclick="copyToken()"]');
        const copyBtn = document.querySelector('[onclick="copyToken()"]');
        const origHtml = copyBtn.innerHTML;
        copyBtn.innerHTML = '<i class="ti ti-check"></i> Copié !';
        copyBtn.style.color = '#16a34a';
        setTimeout(() => { copyBtn.innerHTML = origHtml; copyBtn.style.color = ''; }, 2000);
    });
}
</script>
@endsection
