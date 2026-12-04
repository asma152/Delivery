@extends(request()->routeIs('hr.*') ? 'layouts.hr' : (auth()->user()?->role === 'chef_stock' ? 'layouts.depot' : 'layouts.admin'))

@section('title', 'Fiche livreur — ' . $driver->name)
@section('page-title', $driver->name)
@section('page-subtitle', 'Profil complet · Documents · Performances · Historique')

@php
    $avatarUrl  = $driver->profilePhotoUrl();
    $initials   = collect(preg_split('/\s+/', trim((string) $driver->name)) ?: [])
        ->filter()->take(2)->map(fn($p) => strtoupper(mb_substr($p,0,1)))->implode('');
    $initials   = $initials ?: 'L';

    $isHrRoute         = request()->routeIs('hr.*');
    $indexRoute        = $isHrRoute ? route('hr.drivers.index')                  : route('admin.drivers.index');
    $editRoute         = $isHrRoute ? route('hr.drivers.edit', $driver)          : route('admin.drivers.edit', $driver);
    $toggleStatusRoute = $isHrRoute ? route('hr.drivers.toggle-status', $driver) : route('admin.drivers.toggle-status', $driver);

    $isActive         = $driver->status === 'active';
    $completionColor  = $profileCompletion >= 80 ? '#16a34a' : ($profileCompletion >= 50 ? '#f59e0b' : '#ef4444');
    $docPercent       = $documentsSummary['total'] > 0
        ? (int) round(($documentsSummary['valid'] / $documentsSummary['total']) * 100) : 0;

    $identityRows = [
        ['icon' => 'ti-mail',       'label' => 'Email',              'value' => $driver->email ?: '—'],
        ['icon' => 'ti-phone',      'label' => 'Téléphone',          'value' => $driver->phone ?: '—'],
        ['icon' => 'ti-map-pin',    'label' => 'Adresse',            'value' => $driver->address ?: '—'],
        ['icon' => 'ti-id-badge-2', 'label' => 'CIN',                'value' => $driver->cin ?: '—'],
        ['icon' => 'ti-calendar',   'label' => 'Date de naissance',  'value' => optional($driver->date_of_birth)->format('d/m/Y') ?: '—'],
        ['icon' => 'ti-users',      'label' => 'Situation familiale','value' => $driver->family_status ? ucfirst(str_replace('_',' ',$driver->family_status)) : '—'],
    ];

    $professionalRows = [
        ['label' => 'Type de livreur',  'value' => $driver->driver_type   ? ucfirst(str_replace('_',' ',$driver->driver_type))   : '—'],
        ['label' => 'Type de contrat',  'value' => $driver->contract_type ? ucfirst(str_replace('_',' ',$driver->contract_type)) : '—'],
        ['label' => 'Tarif livraison',  'value' => number_format((float)($driver->delivered_rate ?? 0),2,',',' ') . ' DT'],
        ['label' => 'Salaire net ref.', 'value' => number_format((float)($driver->net_salary     ?? 0),2,',',' ') . ' DT'],
        ['label' => 'Chef de famille',  'value' => $driver->is_head_of_family    ? 'Oui' : 'Non'],
        ['label' => 'Jeune entrepreneur','value'=> $driver->is_young_entrepreneur ? 'Oui' : 'Non'],
    ];

    $vehicleRows = [
        ['label' => 'Véhicule',          'value' => $driver->vehicle_name         ?: '—'],
        ['label' => 'Immatriculation',   'value' => $driver->vehicle_registration ?: '—'],
        ['label' => 'Marque / Modèle',   'value' => trim(($driver->vehicle_brand ?: '') . ' ' . ($driver->vehicle_model ?: '')) ?: '—'],
        ['label' => 'Couleur',           'value' => $driver->vehicle_color ?: '—'],
    ];

    $bankRows = [
        ['label' => 'Banque',           'value' => $driver->bank_name          ?: '—'],
        ['label' => 'RIB',              'value' => $driver->rib_number         ?: '—'],
        ['label' => 'Sécurité sociale', 'value' => $driver->social_security_number ?: '—'],
    ];
@endphp

@section('content')
<style>
/* ── Fiche livreur — design épuré 2026 ── */
.drv-page{display:grid;gap:16px}

/* Header */
.drv-header{background:#fff;border:1px solid #edf2f7;border-radius:20px;padding:22px 24px;display:flex;align-items:flex-start;justify-content:space-between;gap:20px;flex-wrap:wrap}
.drv-header-left{display:flex;align-items:center;gap:16px;min-width:0;flex:1}
.drv-avatar{width:72px;height:72px;border-radius:20px;background:linear-gradient(135deg,#efeaff,#ddd6fe);color:#5f38f5;font-size:26px;font-weight:900;display:grid;place-items:center;flex-shrink:0;overflow:hidden}
.drv-avatar img{width:100%;height:100%;object-fit:cover}
.drv-header-info{min-width:0}
.drv-name{font-size:22px;font-weight:900;color:#101828;letter-spacing:-.03em;line-height:1.2}
.drv-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:9px}
.drv-chip{display:inline-flex;align-items:center;gap:6px;min-height:28px;padding:0 10px;border-radius:999px;border:1px solid #e5e9f0;background:#f9fafc;color:#475467;font-size:10.5px;font-weight:700}
.drv-chip i{font-size:13px}
.drv-chip.active{background:#ecfdf3;border-color:#bbf7d0;color:#16a34a}
.drv-chip.inactive{background:#fff1f2;border-color:#fecaca;color:#ef4444}
.drv-header-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex-shrink:0}
.drv-btn{min-height:38px;padding:0 14px;border-radius:12px;font-size:11px;font-weight:800;display:inline-flex;align-items:center;gap:7px;text-decoration:none;border:1px solid #e5e9f0;background:#fff;color:#344054;cursor:pointer;transition:background .12s}
.drv-btn:hover{background:#f5f5ff}
.drv-btn.primary{background:linear-gradient(135deg,#4d2cc9,#7b61ff);border:0;color:#fff;box-shadow:0 6px 20px rgba(77,44,201,.22)}
.drv-btn.primary:hover{opacity:.9}
.drv-btn.danger{background:#fff1f2;border-color:#fecaca;color:#dc2626}
.drv-btn.danger:hover{background:#fee2e2}

/* KPI strip */
.drv-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.drv-kpi{background:#fff;border:1px solid #edf2f7;border-radius:18px;padding:16px 18px;display:flex;align-items:center;gap:14px}
.drv-kpi-icon{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;font-size:20px;flex-shrink:0}
.drv-kpi-icon.purple{background:#efeaff;color:#6c4cff}
.drv-kpi-icon.green{background:#ecfdf3;color:#16a34a}
.drv-kpi-icon.blue{background:#eff6ff;color:#3b82f6}
.drv-kpi-icon.amber{background:#fffbeb;color:#f59e0b}
.drv-kpi-body span{display:block;font-size:9.5px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em}
.drv-kpi-body strong{display:block;font-size:22px;font-weight:950;color:#101828;letter-spacing:-.03em;margin-top:2px}
.drv-kpi-body small{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:2px}

/* Main grid */
.drv-grid{display:grid;grid-template-columns:1.15fr .85fr;gap:16px;align-items:start}
.drv-stack{display:grid;gap:16px}
.drv-card{background:#fff;border:1px solid #edf2f7;border-radius:18px;padding:18px}
.drv-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px}
.drv-card-head h3{font-size:13px;font-weight:900;color:#101828;letter-spacing:-.02em}
.drv-card-head span{font-size:9.5px;font-weight:700;color:#94a3b8}

/* Info list */
.drv-info-list{display:grid;gap:8px}
.drv-info-row{display:flex;align-items:center;gap:10px;padding:9px 11px;border-radius:11px;background:#f9fafb;border:1px solid #f1f5f9}
.drv-info-icon{width:28px;height:28px;border-radius:8px;background:#efeaff;color:#6c4cff;display:grid;place-items:center;font-size:13px;flex-shrink:0}
.drv-info-label{font-size:9.5px;font-weight:800;color:#94a3b8;display:block;min-width:100px}
.drv-info-value{font-size:11px;font-weight:800;color:#101828}

/* Pro / vehicle / bank rows (compact grid) */
.drv-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.drv-detail-cell{padding:10px 12px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9}
.drv-detail-cell span{display:block;font-size:9.5px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em}
.drv-detail-cell strong{display:block;margin-top:4px;font-size:11.5px;font-weight:800;color:#101828;word-break:break-word}

/* Progress bars */
.drv-progress-wrap{margin-bottom:14px}
.drv-progress-label{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}
.drv-progress-label span{font-size:10px;font-weight:700;color:#64748b}
.drv-progress-label strong{font-size:10px;font-weight:900;color:#101828}
.drv-progress-bar{height:8px;border-radius:99px;background:#f1f5f9;overflow:hidden}
.drv-progress-fill{height:100%;border-radius:99px;transition:width .4s}

/* Depots */
.drv-depot-list{display:grid;gap:8px}
.drv-depot{display:flex;align-items:center;justify-content:space-between;padding:10px 12px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9}
.drv-depot strong{font-size:11.5px;font-weight:800;color:#101828}
.drv-depot span{font-size:10px;font-weight:700;color:#94a3b8}
.drv-depot-badge{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;font-size:9px;font-weight:900;background:#efeaff;color:#6c4cff}

/* Documents */
.drv-doc-list{display:grid;gap:8px}
.drv-doc{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9}
.drv-doc-info strong{display:block;font-size:11px;font-weight:800;color:#101828}
.drv-doc-info span{display:block;margin-top:2px;font-size:9.5px;font-weight:600;color:#94a3b8}
.drv-doc-pill{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;font-size:9px;font-weight:900}
.drv-doc-pill.validated{background:#ecfdf3;color:#16a34a}
.drv-doc-pill.pending{background:#fffbeb;color:#f59e0b}
.drv-doc-pill.rejected{background:#fff1f2;color:#ef4444}
.drv-doc-pill.missing{background:#f8fafc;color:#94a3b8}

/* History */
.drv-history{display:grid;gap:8px}
.drv-event{display:flex;gap:12px;align-items:flex-start;padding:10px 12px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9}
.drv-event-dot{width:8px;height:8px;border-radius:99px;background:#e5e9f0;margin-top:5px;flex-shrink:0}
.drv-event-dot.delivered{background:#16a34a}
.drv-event-dot.returned{background:#f59e0b}
.drv-event-dot.incident{background:#ef4444}
.drv-event-body strong{display:block;font-size:11px;font-weight:800;color:#101828}
.drv-event-body span{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:2px}

/* Empty */
.drv-empty{padding:22px;text-align:center;border:1px dashed #e5e9f0;border-radius:14px;color:#94a3b8;font-size:11px;font-weight:700}

@media(max-width:1100px){.drv-grid{grid-template-columns:1fr}.drv-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:680px){.drv-kpis,.drv-detail-grid{grid-template-columns:1fr}.drv-header{flex-direction:column}}
</style>

<div class="drv-page">

    {{-- ── HEADER ── --}}
    <div class="drv-header">
        <div class="drv-header-left">
            <div class="drv-avatar">
                @if($avatarUrl)
                    <img src="{{ $avatarUrl }}" alt="{{ $driver->name }}">
                @else
                    {{ $initials }}
                @endif
            </div>
            <div class="drv-header-info">
                <div class="drv-name">{{ $driver->name }}</div>
                <div class="drv-chips">
                    <span class="drv-chip {{ $isActive ? 'active' : 'inactive' }}">
                        <i class="ti ti-circle-dot"></i>
                        {{ $isActive ? 'Actif' : 'Inactif' }}
                    </span>
                    @if($driver->email)
                        <span class="drv-chip"><i class="ti ti-mail"></i>{{ $driver->email }}</span>
                    @endif
                    @if($driver->phone)
                        <span class="drv-chip"><i class="ti ti-phone"></i>{{ $driver->phone }}</span>
                    @endif
                    @if($driver->depots->count())
                        <span class="drv-chip"><i class="ti ti-building-warehouse"></i>{{ $driver->depots->pluck('code')->filter()->join(' · ') }}</span>
                    @endif
                    @if($driver->driver_type)
                        <span class="drv-chip"><i class="ti ti-motorbike"></i>{{ ucfirst(str_replace('_',' ',$driver->driver_type)) }}</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="drv-header-actions">
            <a href="{{ $indexRoute }}" class="drv-btn">
                <i class="ti ti-arrow-left"></i> Retour
            </a>
            <a href="{{ $editRoute }}" class="drv-btn primary">
                <i class="ti ti-pencil"></i> Modifier
            </a>
            <form method="POST" action="{{ $toggleStatusRoute }}">
                @csrf
                <button type="submit" class="drv-btn danger">
                    <i class="ti ti-power"></i>
                    {{ $isActive ? 'Désactiver' : 'Activer' }}
                </button>
            </form>
        </div>
    </div>

    {{-- ── KPI STRIP ── --}}
    <div class="drv-kpis">
        <div class="drv-kpi">
            <div class="drv-kpi-icon green"><i class="ti ti-package-check"></i></div>
            <div class="drv-kpi-body">
                <span>Livrées</span>
                <strong>{{ number_format((int)($performance['delivered'] ?? 0), 0, ',', ' ') }}</strong>
                <small>Commandes livrées</small>
            </div>
        </div>
        <div class="drv-kpi">
            <div class="drv-kpi-icon blue"><i class="ti ti-clipboard-list"></i></div>
            <div class="drv-kpi-body">
                <span>Assignées</span>
                <strong>{{ number_format((int)($performance['assigned'] ?? 0), 0, ',', ' ') }}</strong>
                <small>Total tournées</small>
            </div>
        </div>
        <div class="drv-kpi">
            <div class="drv-kpi-icon purple"><i class="ti ti-target"></i></div>
            <div class="drv-kpi-body">
                <span>Taux</span>
                <strong>{{ number_format((int)($performance['acceptance_rate'] ?? 0), 0, ',', ' ') }}%</strong>
                <small>Taux d'acceptation</small>
            </div>
        </div>
        <div class="drv-kpi">
            <div class="drv-kpi-icon amber"><i class="ti ti-star"></i></div>
            <div class="drv-kpi-body">
                <span>Note</span>
                <strong>{{ number_format((float)($performance['rating'] ?? 0), 1, ',', ' ') }}/5</strong>
                <small>Évaluation terrain</small>
            </div>
        </div>
    </div>

    {{-- ── MAIN GRID ── --}}
    <div class="drv-grid">
        {{-- COL LEFT --}}
        <div class="drv-stack">

            {{-- Informations personnelles --}}
            <div class="drv-card">
                <div class="drv-card-head">
                    <h3><i class="ti ti-user" style="color:#6c4cff;margin-right:6px"></i>Informations personnelles</h3>
                </div>
                <div class="drv-info-list">
                    @foreach($identityRows as $row)
                        <div class="drv-info-row">
                            <div class="drv-info-icon"><i class="ti {{ $row['icon'] }}"></i></div>
                            <span class="drv-info-label">{{ $row['label'] }}</span>
                            <span class="drv-info-value">{{ $row['value'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Infos professionnelles --}}
            <div class="drv-card">
                <div class="drv-card-head">
                    <h3><i class="ti ti-briefcase" style="color:#6c4cff;margin-right:6px"></i>Profil professionnel</h3>
                </div>
                <div class="drv-detail-grid">
                    @foreach($professionalRows as $row)
                        <div class="drv-detail-cell">
                            <span>{{ $row['label'] }}</span>
                            <strong>{{ $row['value'] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Véhicule --}}
            <div class="drv-card">
                <div class="drv-card-head">
                    <h3><i class="ti ti-motorbike" style="color:#6c4cff;margin-right:6px"></i>Véhicule</h3>
                </div>
                <div class="drv-detail-grid">
                    @foreach($vehicleRows as $row)
                        <div class="drv-detail-cell">
                            <span>{{ $row['label'] }}</span>
                            <strong>{{ $row['value'] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        {{-- COL RIGHT --}}
        <div class="drv-stack">

            {{-- Dossier --}}
            <div class="drv-card">
                <div class="drv-card-head">
                    <h3><i class="ti ti-chart-bar" style="color:#6c4cff;margin-right:6px"></i>Complétude du dossier</h3>
                </div>
                <div class="drv-progress-wrap">
                    <div class="drv-progress-label">
                        <span>Profil général</span>
                        <strong>{{ $profileCompletion }}%</strong>
                    </div>
                    <div class="drv-progress-bar">
                        <div class="drv-progress-fill" style="width:{{ $profileCompletion }}%;background:{{ $completionColor }}"></div>
                    </div>
                </div>
                <div class="drv-progress-wrap">
                    <div class="drv-progress-label">
                        <span>Documents validés</span>
                        <strong>{{ $documentsSummary['valid'] }}/{{ $documentsSummary['total'] }}</strong>
                    </div>
                    <div class="drv-progress-bar">
                        <div class="drv-progress-fill" style="width:{{ $docPercent }}%;background:#6c4cff"></div>
                    </div>
                </div>
            </div>

            {{-- Dépôts --}}
            <div class="drv-card">
                <div class="drv-card-head">
                    <h3><i class="ti ti-building-warehouse" style="color:#6c4cff;margin-right:6px"></i>Dépôts affectés</h3>
                    <span>{{ $driver->depots->count() }} dépôt(s)</span>
                </div>
                @if($driver->depots->isEmpty())
                    <div class="drv-empty">Aucun dépôt affecté.</div>
                @else
                    <div class="drv-depot-list">
                        @foreach($driver->depots as $depot)
                            <div class="drv-depot">
                                <div>
                                    <strong>{{ $depot->name }}</strong>
                                    <span>{{ $depot->address ?? '' }}</span>
                                </div>
                                <span class="drv-depot-badge">{{ $depot->code }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Documents --}}
            <div class="drv-card">
                <div class="drv-card-head">
                    <h3><i class="ti ti-id-badge-2" style="color:#6c4cff;margin-right:6px"></i>Documents RH</h3>
                    <span>{{ $documentsSummary['valid'] }}/{{ $documentsSummary['total'] }} validés</span>
                </div>
                @if(isset($documents) && $documents->isNotEmpty())
                    <div class="drv-doc-list">
                        @foreach($documents as $doc)
                            <div class="drv-doc">
                                <div class="drv-doc-info">
                                    <strong>{{ strtoupper($doc->type) }}</strong>
                                    <span>{{ $doc->original_name ?? 'Sans nom' }}</span>
                                </div>
                                <span class="drv-doc-pill {{ $doc->status }}">{{ ucfirst($doc->status) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="drv-empty">Aucun document enregistré.</div>
                @endif
            </div>

            {{-- Banque --}}
            <div class="drv-card">
                <div class="drv-card-head">
                    <h3><i class="ti ti-building-bank" style="color:#6c4cff;margin-right:6px"></i>Coordonnées bancaires</h3>
                </div>
                <div class="drv-detail-grid">
                    @foreach($bankRows as $row)
                        <div class="drv-detail-cell">
                            <span>{{ $row['label'] }}</span>
                            <strong>{{ $row['value'] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Historique récent --}}
            @if(isset($activityLog) && $activityLog->isNotEmpty())
            <div class="drv-card">
                <div class="drv-card-head">
                    <h3><i class="ti ti-history" style="color:#6c4cff;margin-right:6px"></i>Activité récente</h3>
                </div>
                <div class="drv-history">
                    @foreach($activityLog->take(6) as $event)
                        <div class="drv-event">
                            <div class="drv-event-dot {{ $event->event_type ?? '' }}"></div>
                            <div class="drv-event-body">
                                <strong>{{ $event->event_label ?? ucfirst($event->event_type ?? '—') }}</strong>
                                <span>{{ optional($event->created_at)->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>
    </div>
</div>
@endsection
