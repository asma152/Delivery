@extends('layouts.admin')

@section('title', 'Configuration')
@section('page-title', 'Configuration')
@section('page-subtitle', 'Parametres, roles, statuts, depots et integrations.')

@section('content')
@php
    $selectedCities = collect($settings['integration_trigger_cities'] ?? []);
    $announcementTargetRoles = collect($announcement?->target_roles ?? []);
    $colorLabels = collect($announcementColorOptions)->pluck('label', 'value');
    $directionLabels = collect($announcementDirectionOptions)->pluck('label', 'value');
    $sectionLinks = [
        ['id' => 'annonces',         'label' => 'Annonces',          'icon' => 'ti ti-speakerphone'],
        ['id' => 'roles',            'label' => 'Rôles',             'icon' => 'ti ti-user-shield'],
        ['id' => 'depots',           'label' => 'Dépôts',            'icon' => 'ti ti-building-warehouse'],
        ['id' => 'statuts',          'label' => 'Statuts',           'icon' => 'ti ti-rosette-discount-check'],
        ['id' => 'operations',       'label' => 'Règles opérations', 'icon' => 'ti ti-adjustments-horizontal'],
        ['id' => 'stock',            'label' => 'Réception stock',   'icon' => 'ti ti-package-import'],
        ['id' => 'integration-rules','label' => 'Règles intégration','icon' => 'ti ti-plug-connected'],
        ['id' => 'villes',           'label' => 'Villes',            'icon' => 'ti ti-map-pin'],
        ['id' => 'integrations',     'label' => 'Intégrations',      'icon' => 'ti ti-plug'],
        ['id' => 'preferences',      'label' => 'Préférences',       'icon' => 'ti ti-settings'],
    ];
@endphp

<style>
.config-shell{
    display:grid;
    gap:14px;
    font-family:Inter, system-ui, -apple-system, sans-serif;
    color:#10213d;
    min-width:0;
}

.config-hero,
.config-card,
.config-nav,
.metric-chip,
.config-modal-panel{
    border:1px solid rgba(218,226,239,.95);
    background:#fff;
    box-shadow:0 8px 22px rgba(15,23,42,.04);
}

.config-hero{
    display:grid;
    gap:14px;
    padding:16px;
    border-radius:20px;
}

.config-hero-main{
    display:flex;
    justify-content:space-between;
    gap:16px;
    align-items:flex-start;
    flex-wrap:wrap;
}

.config-kicker{
    display:inline-flex;
    align-items:center;
    gap:7px;
    min-height:26px;
    padding:0 9px;
    border-radius:999px;
    background:rgba(79,70,229,.08);
    color:#4532a8;
    font-size:9.5px;
    font-weight:800;
    letter-spacing:.08em;
    text-transform:uppercase;
}

.config-hero h2{
    margin:8px 0 4px;
    font-size:22px;
    line-height:1.1;
    font-weight:800;
    color:#112246;
}

.config-hero p{
    max-width:820px;
    color:#64748b;
    font-size:11.25px;
    line-height:1.6;
    font-weight:500;
}

.config-hero-actions,
.section-actions,
.card-actions,
.config-chip-row,
.inline-checks,
.modal-actions{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    align-items:center;
}

.config-btn{
    min-height:30px;
    padding:0 10px;
    border-radius:10px;
    border:1px solid #d8e0ef;
    background:#fff;
    color:#1f2f53;
    font-size:10.5px;
    font-weight:700;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    transition:all .18s ease;
    cursor:pointer;
}

.config-btn:hover{
    border-color:#c8d4ea;
    transform:translateY(-1px);
}

.config-btn.primary{
    border-color:#3d2a8e;
    background:linear-gradient(135deg,#3d2a8e,#5c3dc1);
    color:#fff;
}

.config-btn.soft{
    background:#f8faff;
}

.config-btn.tiny{
    min-height:27px;
    padding:0 9px;
    font-size:10px;
}

.metrics-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:10px;
}

.metric-chip{
    border-radius:16px;
    padding:10px 12px;
    min-width:0;
}

.metric-chip span{
    display:block;
    color:#64748b;
    font-size:9px;
    font-weight:700;
    letter-spacing:.08em;
    text-transform:uppercase;
}

.metric-chip strong{
    display:block;
    margin-top:8px;
    color:#0f172a;
    font-size:16px;
    line-height:1;
    font-weight:800;
}

.config-layout{
    display:grid;
    grid-template-columns:210px minmax(0,1fr);
    gap:14px;
    align-items:start;
    min-width:0;
}

.config-nav{
    position:sticky;
    top:84px;
    border-radius:18px;
    padding:10px;
    display:grid;
    gap:4px;
    min-width:0;
}

.config-nav-title{
    padding:6px 8px 10px;
    color:#94a3b8;
    font-size:10px;
    font-weight:800;
    letter-spacing:.1em;
    text-transform:uppercase;
}

.config-nav button{
    min-height:34px;
    padding:0 10px;
    border-radius:10px;
    display:flex;
    align-items:center;
    gap:9px;
    color:#334155;
    font-size:11px;
    font-weight:600;
    border:0;
    background:transparent;
    text-align:left;
    cursor:pointer;
}

.config-nav button:hover,
.config-nav button:focus,
.config-nav button.is-active{
    background:#f5f7ff;
    color:#2f2363;
}

.config-content{
    display:grid;
    gap:14px;
    min-width:0;
}

.config-card{
    display:none;
    border-radius:18px;
    padding:14px;
    min-width:0;
}

.config-card.is-active{
    display:grid;
    gap:12px;
}

.section-head{
    display:flex;
    justify-content:space-between;
    gap:12px;
    align-items:flex-start;
    flex-wrap:wrap;
    margin-bottom:14px;
}

.section-copy h3{
    margin:0;
    color:#122243;
    font-size:16px;
    line-height:1.15;
    font-weight:800;
}

.section-copy p{
    margin:5px 0 0;
    color:#64748b;
    font-size:10.75px;
    line-height:1.55;
    font-weight:500;
}

.config-alert{
    display:flex;
    gap:10px;
    align-items:flex-start;
    padding:10px 11px;
    border-radius:14px;
    background:#f4f8ff;
    border:1px solid #d9e6ff;
    color:#345;
    font-size:10.75px;
    font-weight:500;
}

.config-alert i{
    margin-top:1px;
    font-size:14px;
    color:#4f46e5;
}

.config-chip{
    display:inline-flex;
    align-items:center;
    gap:6px;
    min-height:22px;
    padding:4px 8px;
    border-radius:999px;
    border:1px solid #dde5f1;
    background:#f8fafc;
    color:#334155;
    font-size:9.75px;
    font-weight:700;
    line-height:1;
    white-space:normal;
    word-break:break-word;
}

.config-chip.role{
    background:rgba(79,70,229,.06);
    border-color:rgba(79,70,229,.12);
}

.config-chip.success{
    color:#167a44;
    border-color:#bde6cb;
    background:#f0fff5;
}

.config-chip.warning{
    color:#b86a07;
    border-color:#f2d6a5;
    background:#fff9ed;
}

.config-chip.danger{
    color:#bf3148;
    border-color:#f6c0cc;
    background:#fff1f4;
}

.config-chip.info{
    color:#3156c5;
    border-color:#d7e1ff;
    background:#f4f7ff;
}

.empty-copy{
    color:#94a3b8;
    font-size:10px;
    font-weight:600;
}

.role-table-wrap{
    overflow:auto;
}

.role-table{
    width:100%;
    min-width:720px;
    border-collapse:collapse;
    table-layout:fixed;
}

.role-table th,
.role-table td{
    padding:8px 9px;
    text-align:left;
    vertical-align:top;
    border-bottom:1px solid #ecf0f6;
}

.role-table th{
    color:#475569;
    font-size:9.5px;
    font-weight:800;
    letter-spacing:.04em;
}

.role-table td{
    color:#162847;
    font-size:10.5px;
    font-weight:600;
}

.role-name{
    display:flex;
    align-items:center;
    gap:8px;
    min-width:120px;
    font-size:11px;
    font-weight:700;
}

.role-name i{
    font-size:12px;
}

.depot-grid,
.status-grid,
.rule-grid,
.integration-grid,
.preference-grid{
    display:grid;
    gap:10px;
}

.depot-grid{
    grid-template-columns:repeat(3, minmax(0, 1fr));
}

.status-grid{
    grid-template-columns:repeat(4, minmax(0, 1fr));
}

.rule-grid{
    grid-template-columns:repeat(3, minmax(0, 1fr));
}

.integration-grid{
    grid-template-columns:repeat(2, minmax(0, 1fr));
}

.preference-grid{
    grid-template-columns:repeat(2, minmax(0, 1fr));
}

.mini-card{
    border:1px solid #e5ebf5;
    border-radius:16px;
    padding:11px;
    background:#fff;
    min-width:0;
}

.mini-card h4{
    margin:0;
    color:#132446;
    font-size:12px;
    line-height:1.2;
    font-weight:800;
}

.mini-card p{
    margin:5px 0 0;
    color:#64748b;
    font-size:10.5px;
    line-height:1.55;
    font-weight:500;
}

.mini-card dl{
    margin:10px 0 0;
    display:grid;
    gap:7px;
}

.mini-card .meta-row{
    display:flex;
    justify-content:space-between;
    gap:8px;
    align-items:flex-start;
}

.mini-card dt{
    color:#94a3b8;
    font-size:9px;
    font-weight:700;
    text-transform:uppercase;
    letter-spacing:.06em;
}

.mini-card dd{
    margin:0;
    color:#132446;
    font-size:10.5px;
    font-weight:700;
    text-align:right;
}

.status-card{
    position:relative;
    overflow:hidden;
}

.status-card .status-foot{
    margin-top:12px;
    display:flex;
    justify-content:space-between;
    gap:8px;
    align-items:center;
}

.status-card small{
    color:#94a3b8;
    font-size:9px;
    font-weight:700;
}

.section-note{
    margin-top:12px;
    color:#94a3b8;
    font-size:9.75px;
    font-weight:600;
}

.form-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:10px;
}

.form-grid.cols-3{
    grid-template-columns:repeat(3, minmax(0, 1fr));
}

.form-grid.cols-4{
    grid-template-columns:repeat(4, minmax(0, 1fr));
}

.field{
    display:grid;
    gap:5px;
}

.field.full{
    grid-column:1 / -1;
}

.field label{
    color:#475569;
    font-size:9px;
    font-weight:800;
    letter-spacing:.08em;
    text-transform:uppercase;
}

.field input,
.field select,
.field textarea{
    width:100%;
    min-height:34px;
    padding:8px 10px;
    border-radius:10px;
    border:1px solid #d9e1ef;
    background:#fff;
    color:#14274a;
    font-size:11px;
    font-weight:600;
    resize:vertical;
    outline:none;
}

.field textarea{
    min-height:82px;
}

.field input:focus,
.field select:focus,
.field textarea:focus{
    border-color:#9db1db;
    box-shadow:0 0 0 3px rgba(79,70,229,.08);
}

.check-grid{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:8px;
}

.check-grid.cols-4{
    grid-template-columns:repeat(4, minmax(0, 1fr));
}

.check-item,
.city-item{
    display:flex;
    align-items:center;
    gap:8px;
    min-height:34px;
    padding:6px 10px;
    border:1px solid #dfe6f2;
    border-radius:10px;
    background:#fff;
    color:#233558;
    font-size:10.5px;
    font-weight:600;
}

.check-item input,
.city-item input{
    width:15px;
    height:15px;
    accent-color:#3d2a8e;
}

.city-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:8px;
}

.announcement-panel{
    display:grid;
    grid-template-columns:minmax(0, 1.2fr) auto;
    gap:14px;
    align-items:start;
}

.announcement-copy h4{
    margin:0;
    color:#10213d;
    font-size:12px;
    font-weight:800;
}

.announcement-copy p{
    margin:8px 0 0;
    color:#58677e;
    font-size:10.5px;
    line-height:1.6;
    font-weight:500;
    white-space:pre-line;
}

.stack-list{
    display:grid;
    gap:8px;
}

.integration-summary{
    display:grid;
    gap:12px;
}

.integration-head{
    display:flex;
    justify-content:space-between;
    gap:8px;
    align-items:flex-start;
}

.integration-stats{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:8px;
}

.integration-stats div{
    border:1px solid #edf1f8;
    border-radius:14px;
    padding:8px 10px;
    background:#fbfcff;
}

.integration-stats span{
    display:block;
    color:#94a3b8;
    font-size:8.5px;
    font-weight:800;
    text-transform:uppercase;
}

.integration-stats strong{
    display:block;
    margin-top:5px;
    color:#0f172a;
    font-size:12px;
    font-weight:800;
}

.config-modal{
    position:fixed;
    inset:0;
    z-index:60;
    display:none;
    align-items:center;
    justify-content:center;
    padding:20px;
    background:rgba(15,23,42,.45);
}

.config-modal.is-open{
    display:flex;
}

.config-modal-panel{
    width:min(920px, 100%);
    max-height:min(92vh, 980px);
    overflow:auto;
    border-radius:20px;
    padding:14px;
}

.config-modal-small{
    width:min(860px, 100%);
}

.modal-head{
    display:flex;
    justify-content:space-between;
    gap:12px;
    align-items:flex-start;
    margin-bottom:14px;
}

.modal-head h3{
    margin:0;
    color:#132446;
    font-size:17px;
    font-weight:800;
}

.modal-head p{
    margin:5px 0 0;
    color:#64748b;
    font-size:10.5px;
    font-weight:500;
}

.icon-close{
    width:34px;
    height:34px;
    border:none;
    border-radius:12px;
    background:#f8faff;
    color:#334155;
    font-size:16px;
    cursor:pointer;
}

.switch-row{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
}

.switch-row label{
    text-transform:none;
    letter-spacing:0;
    font-size:11.5px;
    font-weight:700;
    color:#334155;
}

.sr-only{
    position:absolute;
    width:1px;
    height:1px;
    padding:0;
    margin:-1px;
    overflow:hidden;
    clip:rect(0, 0, 0, 0);
    white-space:nowrap;
    border:0;
}

/* ── Roles section redesign ──────────────────────────────── */
.roles-layout{display:grid;gap:16px}
.roles-add-card{
    background:linear-gradient(135deg,#faf9ff,#fff);
    border:1.5px dashed #c4b5fd;border-radius:16px;padding:20px;
}
.roles-add-header{
    display:flex;align-items:center;gap:12px;
    margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid #ede9fe
}
.roles-add-icon{
    width:40px;height:40px;border-radius:12px;background:#ede9fe;color:#4f46e5;
    display:grid;place-items:center;font-size:18px;flex-shrink:0
}
.roles-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.role-edit-card{
    background:#fff;border:1px solid #e2e8f0;border-radius:16px;
    overflow:hidden;box-shadow:0 2px 12px rgba(15,23,42,.05)
}
.role-edit-header{
    padding:14px 18px;background:#fafbff;border-bottom:1px solid #f1f5f9;
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap
}
.role-edit-title{display:flex;align-items:center;gap:9px}
.role-edit-title i{font-size:18px}
.role-edit-title span{font-size:14px;font-weight:800;color:#1e293b}
.role-edit-badges{display:flex;gap:6px;flex-wrap:wrap}
.role-edit-body{padding:16px 18px;display:grid;gap:14px}
.role-fields-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px}
.role-options-row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.role-option-item{
    display:flex;align-items:center;gap:7px;min-height:36px;padding:5px 12px;
    border:1px solid #e2e8f0;border-radius:9px;background:#f8fafc;
    color:#334155;font-size:12px;font-weight:600;cursor:pointer;transition:all .12s
}
.role-option-item:hover{border-color:#c4b5fd;background:#f5f3ff;color:#4f46e5}
.role-option-item input{width:14px;height:14px;accent-color:#4f46e5;flex-shrink:0}
.role-access-block{display:grid;gap:8px}
.role-access-label{
    font-size:10px;font-weight:900;color:#94a3b8;
    text-transform:uppercase;letter-spacing:.06em
}
.role-check-grid-4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px}
.role-ck{
    display:flex;align-items:center;gap:6px;min-height:30px;padding:4px 9px;
    border:1px solid #e2e8f0;border-radius:7px;background:#f8fafc;
    color:#334155;font-size:11px;font-weight:600;cursor:pointer;transition:all .12s
}
.role-ck:hover{border-color:#c4b5fd;background:#f5f3ff;color:#4f46e5}
.role-ck input{width:13px;height:13px;accent-color:#4f46e5;flex-shrink:0}
.role-edit-footer{
    padding:12px 18px;background:#fafbff;border-top:1px solid #f1f5f9;
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap
}

@media(max-width:1180px){
    .roles-grid-2{grid-template-columns:1fr}
    .role-fields-row{grid-template-columns:1fr 1fr}
}
@media(max-width:800px){
    .role-fields-row{grid-template-columns:1fr}
    .role-check-grid-4{grid-template-columns:repeat(2,minmax(0,1fr))}
}

@media (max-width: 1180px){
    .metrics-grid,
    .status-grid,
    .depot-grid,
    .rule-grid,
    .city-grid,
    .check-grid.cols-4,
    .form-grid.cols-4{
        grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .integration-grid,
    .preference-grid,
    .form-grid.cols-3,
    .check-grid,
    .integration-stats{
        grid-template-columns:repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 980px){
    .config-layout{
        grid-template-columns:1fr;
    }

    .config-nav{
        position:static;
        grid-auto-flow:column;
        overflow:auto;
        white-space:nowrap;
    }

    .announcement-panel,
    .config-hero-main{
        grid-template-columns:1fr;
    }
}

@media (max-width: 720px){
    .metrics-grid,
    .status-grid,
    .depot-grid,
    .rule-grid,
    .integration-grid,
    .preference-grid,
    .integration-stats,
    .form-grid,
    .form-grid.cols-3,
    .form-grid.cols-4,
    .city-grid,
    .check-grid,
    .check-grid.cols-4{
        grid-template-columns:1fr;
    }

    .config-card,
    .config-hero,
    .config-modal-panel{
        padding:12px;
    }
}
</style>

<div class="config-shell">
    <section class="config-hero">
        <div class="config-hero-main">
            <div>
                        <span class="config-kicker"><i class="ti ti-settings"></i> Configuration</span>
                <h2>Paramètres</h2>
                <p>Pilotez les rôles, statuts, dépôts, règles d'opérations, intégrations et préférences globales de la plateforme.</p>
            </div>

            <div class="config-hero-actions">
                <a href="{{ route('admin.integrations.pilotage') }}" class="config-btn soft">
                    <i class="ti ti-layout-dashboard"></i>
                    Pilotage integrations
                </a>
                <a href="{{ route('admin.integrations.index') }}" class="config-btn soft">
                    <i class="ti ti-plug"></i>
                    Integrations
                </a>
                <button type="button" class="config-btn primary" data-open-modal="announcement-modal">
                    <i class="ti ti-plus"></i>
                    Annonce
                </button>
            </div>
        </div>

        <div class="metrics-grid">
            <article class="metric-chip">
                <span>Roles actifs</span>
                <strong>{{ $metrics['roles'] }}</strong>
            </article>
            <article class="metric-chip">
                <span>Statuts visibles</span>
                <strong>{{ $metrics['statuses'] }}</strong>
            </article>
            <article class="metric-chip">
                <span>Depots actifs</span>
                <strong>{{ $metrics['active_depots'] }}</strong>
            </article>
            <article class="metric-chip">
                <span>Integrations actives</span>
                <strong>{{ $metrics['active_integrations'] }}</strong>
            </article>
        </div>
    </section>

    @if(session('success'))
        <div class="config-alert">
            <i class="ti ti-circle-check"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="config-alert" style="background:#fff5f6;border-color:#f2c7cf;">
            <i class="ti ti-alert-circle" style="color:#c2410c;"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="config-alert" style="background:#fff5f6;border-color:#f2c7cf;">
            <i class="ti ti-alert-circle" style="color:#c2410c;"></i>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <div class="config-layout">
        <aside class="config-nav">
            <div class="config-nav-title">Sections</div>
            @foreach($sectionLinks as $link)
                <button
                    type="button"
                    data-config-nav="{{ $link['id'] }}"
                    class="{{ $loop->first ? 'is-active' : '' }}"
                    aria-controls="section-{{ $link['id'] }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                >
                    <i class="{{ $link['icon'] }}"></i>
                    <span>{{ $link['label'] }}</span>
                </button>
            @endforeach
        </aside>

        <div class="config-content">
            <section class="config-card is-active" id="section-annonces" data-config-section="annonces">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Annonces</h3>
                        <p>Messages visibles depuis l'espace admin et relies au module Wassili Network.</p>
                    </div>

                    <div class="section-actions">
                        <a href="{{ route('admin.izo-network.index') }}" class="config-btn tiny soft">
                            <i class="ti ti-external-link"></i>
                            Wassili Network
                        </a>
                        <button type="button" class="config-btn tiny primary" data-open-modal="announcement-modal">
                            <i class="ti ti-edit"></i>
                            {{ $announcement ? 'Modifier' : 'Creer' }}
                        </button>
                    </div>
                </div>

                @if($announcement)
                    <div class="announcement-panel">
                        <div class="announcement-copy">
                            <div class="config-chip-row">
                                <span class="config-chip role">{{ $colorLabels[$announcement->color] ?? $announcement->color }}</span>
                                <span class="config-chip info">{{ $directionLabels[$announcement->direction] ?? $announcement->direction }}</span>
                                <span class="config-chip {{ $announcement->is_published ? 'success' : 'warning' }}">
                                    {{ $announcement->is_published ? 'Publiee' : 'Brouillon' }}
                                </span>
                            </div>
                            <h4>{{ $announcement->title }}</h4>
                            <p>{{ $announcement->message }}</p>
                        </div>

                        <div class="stack-list">
                            <div class="mini-card">
                                <h4>Roles cibles</h4>
                                <div class="config-chip-row" style="margin-top:10px;">
                                    @forelse($announcementTargetRoles as $roleKey)
                                        <span class="config-chip role">{{ $roleCatalog[$roleKey]['label'] ?? $roleKey }}</span>
                                    @empty
                                        <span class="empty-copy">Tous les roles si aucune restriction.</span>
                                    @endforelse
                                </div>
                            </div>
                            <div class="mini-card">
                                <h4>Publication</h4>
                                <p>
                                    @if($announcement->published_at)
                                        {{ $announcement->published_at->format('d/m/Y H:i') }}
                                    @else
                                        Non publiee
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="mini-card">
                        <h4>Aucune annonce parametres</h4>
                        <p>Ajoutez une annonce ciblee par role pour informer les equipes des changements de process, depots ou integrations.</p>
                    </div>
                @endif
            </section>

            <section class="config-card" id="section-roles" data-config-section="roles">

                {{-- En-tête section --}}
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Rôles &amp; accès</h3>
                        <p>Gérez les rôles du système, leurs portails, couleurs, options et accès modules.</p>
                    </div>
                </div>

                {{-- Matrice des permissions --}}
                <div class="role-table-wrap">
                    <table class="role-table">
                        <thead>
                            <tr>
                                <th>Rôle</th>
                                <th>Permissions commandes</th>
                                <th>Permissions opérations</th>
                                <th>Actions intégration</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($roleMatrixRows as $row)
                                <tr>
                                    <td>
                                        <div class="role-name" style="color:{{ $row['color'] }}">
                                            <i class="{{ $row['icon'] }}"></i>
                                            <span>{{ $row['label'] }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="config-chip-row">
                                            @foreach($row['command_permissions'] as $p)
                                                <span class="config-chip">{{ $p }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>
                                        <div class="config-chip-row">
                                            @foreach($row['operation_permissions'] as $p)
                                                <span class="config-chip">{{ $p }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>
                                        <div class="config-chip-row">
                                            @forelse($row['integration_permissions'] as $p)
                                                <span class="config-chip info">{{ $p }}</span>
                                            @empty
                                                <span class="empty-copy">—</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Gestion des rôles --}}
                <div class="roles-layout">

                    {{-- Formulaire — Ajouter un rôle --}}
                    <div class="roles-add-card">
                        <div class="roles-add-header">
                            <div class="roles-add-icon"><i class="ti ti-plus"></i></div>
                            <div>
                                <div style="font-size:14px;font-weight:800;color:#1e293b">Ajouter un rôle</div>
                                <div style="font-size:11px;color:#64748b;margin-top:2px">Les rôles portail Admin peuvent recevoir des accès modules. Les autres portails gardent leur logique métier dédiée.</div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.settings.roles.store') }}">
                            @csrf
                            <div class="role-fields-row">
                                <div class="field">
                                    <label>Nom du rôle <span style="color:#dc2626">*</span></label>
                                    <input name="label" value="{{ old('label') }}" placeholder="Ex: Superviseur qualité" required>
                                </div>
                                <div class="field">
                                    <label>Code interne</label>
                                    <input name="key" value="{{ old('key') }}" placeholder="ex: superviseur_qualite">
                                </div>
                                <div class="field">
                                    <label>Portail <span style="color:#dc2626">*</span></label>
                                    <select name="portal" required>
                                        @foreach(['admin' => 'Admin', 'hr' => 'RH', 'driver' => 'Livreur', 'shipper' => 'Expéditeur'] as $pv => $pl)
                                            <option value="{{ $pv }}" @selected(old('portal','admin') === $pv)>{{ $pl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label>Couleur</label>
                                    <input name="color" value="{{ old('color','#4f46e5') }}" placeholder="#4f46e5" required>
                                </div>
                                <div class="field">
                                    <label>Icône</label>
                                    <input name="icon" value="{{ old('icon','ti ti-user-shield') }}" placeholder="ti ti-user-shield" required>
                                </div>
                                <div class="field">
                                    <label>Options</label>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                                        <label class="role-option-item">
                                            <input type="checkbox" name="manages_depots" value="1" @checked(old('manages_depots'))>
                                            Gère dépôts
                                        </label>
                                        <label class="role-option-item">
                                            <input type="checkbox" name="available_for_registration" value="1" @checked(old('available_for_registration',true))>
                                            Visible à l'inscription
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="role-access-block" style="margin-top:14px">
                                <div class="role-access-label">Accès par défaut</div>
                                <div class="role-check-grid-4">
                                    @foreach($accessDefinitions as $scopeKey => $def)
                                        <label class="role-ck">
                                            <input type="checkbox" name="default_scopes[]" value="{{ $scopeKey }}" @checked(in_array($scopeKey,old('default_scopes',[]),true))>
                                            <span>{{ $def['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="role-access-block" style="margin-top:10px">
                                <div class="role-access-label">Accès obligatoires</div>
                                <div class="role-check-grid-4">
                                    @foreach($accessDefinitions as $scopeKey => $def)
                                        <label class="role-ck">
                                            <input type="checkbox" name="mandatory_scopes[]" value="{{ $scopeKey }}" @checked(in_array($scopeKey,old('mandatory_scopes',[]),true))>
                                            <span>{{ $def['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div style="margin-top:14px;display:flex;justify-content:flex-end">
                                <button type="submit" class="config-btn primary">
                                    <i class="ti ti-plus"></i> Créer le rôle
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Rôles existants --}}
                    <div class="roles-grid-2">
                        @foreach($roleCatalog as $roleKey => $role)
                            <div class="role-edit-card">

                                {{-- Header de la carte rôle --}}
                                <div class="role-edit-header">
                                    <div class="role-edit-title">
                                        <i class="{{ $role['icon'] }}" style="color:{{ $role['color'] }}"></i>
                                        <span style="color:{{ $role['color'] }}">{{ $role['label'] }}</span>
                                    </div>
                                    <div class="role-edit-badges">
                                        <span class="config-chip role">{{ strtoupper($role['portal']) }}</span>
                                        <span class="config-chip {{ ($role['is_system'] ?? false) ? 'warning' : 'success' }}">
                                            {{ ($role['is_system'] ?? false) ? 'Système' : 'Custom' }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Formulaire d'édition --}}
                                <form method="POST" action="{{ route('admin.settings.roles.update', $roleKey) }}">
                                    @csrf @method('PUT')

                                    <div class="role-edit-body">
                                        <div class="role-fields-row">
                                            <div class="field">
                                                <label>Nom du rôle</label>
                                                <input name="label" value="{{ old('label', $role['label']) }}" required>
                                            </div>
                                            <div class="field">
                                                <label>Code interne</label>
                                                <input name="key" value="{{ old('key', $roleKey) }}"
                                                    @readonly($role['is_system'] ?? false)
                                                    placeholder="ex: superviseur_qualite">
                                            </div>
                                            <div class="field">
                                                <label>Portail</label>
                                                @if($role['is_system'] ?? false)
                                                    <input type="hidden" name="portal" value="{{ $role['portal'] ?? 'admin' }}">
                                                @endif
                                                <select name="portal" required @disabled($role['is_system'] ?? false)>
                                                    @foreach(['admin'=>'Admin','hr'=>'RH','driver'=>'Livreur','shipper'=>'Expéditeur'] as $pv => $pl)
                                                        <option value="{{ $pv }}" @selected(($role['portal'] ?? 'admin') === $pv)>{{ $pl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="field">
                                                <label>Couleur</label>
                                                <input name="color" value="{{ old('color', $role['color']) }}" required>
                                            </div>
                                            <div class="field">
                                                <label>Icône</label>
                                                <input name="icon" value="{{ old('icon', $role['icon']) }}" required>
                                            </div>
                                            <div class="field">
                                                <label>Options</label>
                                                <div style="display:flex;gap:8px;flex-wrap:wrap">
                                                    <label class="role-option-item">
                                                        <input type="checkbox" name="manages_depots" value="1"
                                                            @checked($role['manages_depots'] ?? false)
                                                            @disabled(($role['portal'] ?? 'admin') !== 'admin')>
                                                        Gère dépôts
                                                    </label>
                                                    <label class="role-option-item">
                                                        <input type="checkbox" name="available_for_registration" value="1"
                                                            @checked($role['available_for_registration'] ?? true)>
                                                        Visible inscription
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="role-access-block">
                                            <div class="role-access-label">Accès par défaut</div>
                                            <div class="role-check-grid-4">
                                                @foreach($accessDefinitions as $scopeKey => $def)
                                                    <label class="role-ck">
                                                        <input type="checkbox" name="default_scopes[]" value="{{ $scopeKey }}"
                                                            @checked(in_array($scopeKey, $role['default_scopes'] ?? [], true))
                                                            @disabled(($role['portal'] ?? 'admin') !== 'admin')>
                                                        <span>{{ $def['label'] }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="role-access-block">
                                            <div class="role-access-label">Accès obligatoires</div>
                                            <div class="role-check-grid-4">
                                                @foreach($accessDefinitions as $scopeKey => $def)
                                                    <label class="role-ck">
                                                        <input type="checkbox" name="mandatory_scopes[]" value="{{ $scopeKey }}"
                                                            @checked(in_array($scopeKey, $role['mandatory_scopes'] ?? [], true))
                                                            @disabled(($role['portal'] ?? 'admin') !== 'admin')>
                                                        <span>{{ $def['label'] }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <div class="role-edit-footer">
                                        <span style="font-size:11px;color:#94a3b8;font-weight:600">
                                            @if($role['is_system'] ?? false)
                                                Rôle système — code et portail verrouillés
                                            @else
                                                Rôle personnalisé — modifiable librement
                                            @endif
                                        </span>
                                        <button type="submit" class="config-btn primary">
                                            <i class="ti ti-device-floppy"></i> Enregistrer
                                        </button>
                                    </div>
                                </form>

                                @unless($role['is_system'] ?? false)
                                    <div style="padding:10px 18px 14px">
                                        <form method="POST" action="{{ route('admin.settings.roles.destroy', $roleKey) }}"
                                              onsubmit="return confirm('Supprimer le rôle « {{ $role['label'] }} » ?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="config-btn tiny"
                                                    style="background:#fff1f2;color:#be123c;border-color:#fecdd3">
                                                <i class="ti ti-trash"></i> Supprimer ce rôle
                                            </button>
                                        </form>
                                    </div>
                                @endunless
                            </div>
                        @endforeach
                    </div>

                </div>{{-- /roles-layout --}}
            </section>

            <section class="config-card" id="section-depots" data-config-section="depots">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Depots</h3>
                        <p>Lecture rapide des depots reels, de leur responsable et de leur statut de disponibilite.</p>
                    </div>

                    <div class="section-actions">
                        <a href="{{ route('admin.depots.create') }}" class="config-btn tiny primary">
                            <i class="ti ti-plus"></i>
                            Nouveau depot
                        </a>
                        <a href="{{ route('admin.depots.index') }}" class="config-btn tiny soft">
                            <i class="ti ti-list"></i>
                            Voir tout
                        </a>
                    </div>
                </div>

                <div class="depot-grid">
                    @forelse($depots as $depot)
                        <article class="mini-card">
                            <div class="card-actions" style="justify-content:space-between;">
                                <h4>{{ $depot->name }}</h4>
                                <span class="config-chip {{ $depot->status === 'active' ? 'success' : 'warning' }}">
                                    {{ $depot->status === 'active' ? 'Actif' : ucfirst((string) $depot->status) }}
                                </span>
                            </div>
                            <p>{{ $depot->displayLabel() }}</p>
                            <dl>
                                <div class="meta-row">
                                    <dt>Region</dt>
                                    <dd>{{ $depot->region ?: '-' }}</dd>
                                </div>
                                <div class="meta-row">
                                    <dt>Responsable</dt>
                                    <dd>{{ $depot->responsible?->name ?: ($depot->responsible_name ?: '-') }}</dd>
                                </div>
                                <div class="meta-row">
                                    <dt>Ville</dt>
                                    <dd>{{ $depot->location ?: '-' }}</dd>
                                </div>
                            </dl>
                            <div class="section-actions" style="margin-top:12px;">
                                <a href="{{ route('admin.depots.show', $depot) }}" class="config-btn tiny soft">
                                    <i class="ti ti-eye"></i>
                                    Detail
                                </a>
                                <a href="{{ route('admin.depots.edit', $depot) }}" class="config-btn tiny soft">
                                    <i class="ti ti-pencil"></i>
                                    Modifier
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="mini-card">
                            <h4>Aucun depot</h4>
                            <p>Creer un depot pour relier la configuration aux flux reels de stock et de presence.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="config-card" id="section-statuts" data-config-section="statuts">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Statuts</h3>
                        <p>Catalogue compact des statuts commandes et paiements visibles dans le projet, avec les statuts manquants ajoutes pour rester alignes au workflow reel.</p>
                    </div>
                </div>

                <div class="status-grid">
                    @foreach($statusCatalog as $status)
                        <article class="mini-card status-card">
                            <div class="config-chip-row">
                                <span class="config-chip" style="color:{{ $status['color'] }};border-color:{{ $status['color'] }}33;background:{{ $status['color'] }}12;">
                                    {{ $status['label'] }}
                                </span>
                            </div>
                            <div class="status-foot">
                                <small>{{ $status['kind'] === 'order' ? 'Commande' : 'Paiement' }}</small>
                                <span class="config-chip {{ $status['active'] ? 'success' : 'warning' }}">
                                    {{ $status['active'] ? 'Actif' : 'Catalogue' }}
                                </span>
                            </div>
                        </article>
                    @endforeach

                    @foreach($paymentStatusCatalog as $status)
                        <article class="mini-card status-card">
                            <div class="config-chip-row">
                                <span class="config-chip" style="color:{{ $status['color'] }};border-color:{{ $status['color'] }}33;background:{{ $status['color'] }}12;">
                                    {{ $status['label'] }}
                                </span>
                            </div>
                            <div class="status-foot">
                                <small>Paiement</small>
                                <span class="config-chip success">Actif</span>
                            </div>
                        </article>
                    @endforeach
                </div>

                <p class="section-note">Les statuts systeme sont affiches ici comme reference de configuration. Les actions metier restent gerees par les modules commandes, retours, paiements et integrations.</p>
            </section>

            <section class="config-card" id="section-operations" data-config-section="operations">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Workflow integrations</h3>
                        <p>Rappel compact des regles metier par operation principale: pickup, runsheet, paiement, retour et stock.</p>
                    </div>
                </div>

                <div class="rule-grid">
                    @foreach($operationRuleCards as $card)
                        <article class="mini-card">
                            <div class="integration-head">
                                <div>
                                    <h4>{{ $card['title'] }}</h4>
                                    <p>{{ $card['description'] }}</p>
                                </div>
                                <a href="{{ $card['route'] }}" class="config-btn tiny soft">
                                    <i class="ti ti-arrow-up-right"></i>
                                    Ouvrir
                                </a>
                            </div>
                            <dl>
                                <div class="meta-row">
                                    <dt>View</dt>
                                    <dd>{{ implode(', ', $card['view_roles']) ?: '-' }}</dd>
                                </div>
                                <div class="meta-row">
                                    <dt>Execute</dt>
                                    <dd>{{ implode(', ', $card['execute_roles']) ?: '-' }}</dd>
                                </div>
                                <div class="meta-row">
                                    <dt>Statuts</dt>
                                    <dd>{{ implode(', ', $card['allowed_statuses']) ?: '-' }}</dd>
                                </div>
                                <div class="meta-row">
                                    <dt>Effet</dt>
                                    <dd>{{ $card['target_status'] ?: '-' }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="config-card" id="section-stock" data-config-section="stock">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Ajouter au stock</h3>
                        <p>Cette regle est branchee directement sur la table <code>stock_rules</code> et pilote le scan depot.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.settings.stock-rule.update') }}" class="stack-list">
                    @csrf
                    @method('PUT')

                    <div class="form-grid cols-3">
                        <div class="field">
                            <label for="stock_name">Nom</label>
                            <input id="stock_name" type="text" name="name" value="{{ old('name', $stockRule->name) }}" required>
                        </div>
                        <div class="field">
                            <label for="stock_icon">Icone</label>
                            <select id="stock_icon" name="icon" required>
                                @foreach($stockIconOptions as $icon)
                                    <option value="{{ $icon }}" @selected(old('icon', $stockRule->icon) === $icon)>{{ $icon }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="stock_active">Activation</label>
                            <div class="check-item" style="min-height:36px;">
                                <input id="stock_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $stockRule->is_active))>
                                <span>Regle active</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label>Roles autorises en lecture</label>
                            <div class="check-grid">
                                @foreach($stockRoleOptions as $role)
                                    <label class="check-item">
                                        <input type="checkbox" name="view_roles[]" value="{{ $role['value'] }}" @checked(in_array($role['value'], old('view_roles', $stockRule->view_roles ?? []), true))>
                                        <span>{{ $role['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="field">
                            <label>Roles autorises en execution</label>
                            <div class="check-grid">
                                @foreach($stockRoleOptions as $role)
                                    <label class="check-item">
                                        <input type="checkbox" name="execute_roles[]" value="{{ $role['value'] }}" @checked(in_array($role['value'], old('execute_roles', $stockRule->execute_roles ?? []), true))>
                                        <span>{{ $role['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="section-actions">
                        <button type="submit" class="config-btn primary">
                            <i class="ti ti-device-floppy"></i>
                            Enregistrer la regle stock
                        </button>
                    </div>
                </form>
            </section>

            <section class="config-card" id="section-integration-rules" data-config-section="integration-rules">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Integration operation rules</h3>
                        <p>Configuration reelle des operations d'envoi, reception et paiement des integrations.</p>
                    </div>
                </div>

                <div class="rule-grid">
                    @foreach($integrationRules as $ruleKey => $rule)
                        <article class="mini-card">
                            <div class="integration-head">
                                <div>
                                    <h4>{{ $rule['name'] }}</h4>
                                    <p>{{ $rule['description'] }}</p>
                                </div>
                                <button type="button" class="config-btn tiny primary" data-open-modal="rule-modal-{{ $ruleKey }}">
                                    <i class="ti ti-edit"></i>
                                    Modifier
                                </button>
                            </div>

                            <div class="config-chip-row" style="margin:10px 0 0;">
                                <span class="config-chip {{ $rule['is_active'] ? 'success' : 'warning' }}">
                                    {{ $rule['is_active'] ? 'Active' : 'Inactive' }}
                                </span>
                                <span class="config-chip info">{{ $rule['type'] }}</span>
                                <span class="config-chip">{{ $rule['icon'] }}</span>
                            </div>

                            <dl>
                                <div class="meta-row">
                                    <dt>View roles</dt>
                                    <dd>{{ implode(', ', $rule['view_roles']) ?: '-' }}</dd>
                                </div>
                                <div class="meta-row">
                                    <dt>Execute roles</dt>
                                    <dd>{{ implode(', ', $rule['execute_roles']) ?: '-' }}</dd>
                                </div>
                                <div class="meta-row">
                                    <dt>Allowed statuses</dt>
                                    <dd>{{ implode(', ', $rule['allowed_statuses']) ?: '-' }}</dd>
                                </div>
                                <div class="meta-row">
                                    <dt>Allowed payment</dt>
                                    <dd>{{ implode(', ', $rule['allowed_payment_statuses']) ?: '-' }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="config-card" id="section-villes" data-config-section="villes">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Villes</h3>
                        <p>Villes qui declenchent la disponibilite des integrations et de leurs workflows globaux.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.settings.workflow.update') }}" class="stack-list">
                    @csrf
                    @method('PUT')

                    @foreach($settings['integration_default_send_statuses'] ?? [] as $value)
                        <input type="hidden" name="integration_default_send_statuses[]" value="{{ $value }}">
                    @endforeach
                    @foreach($settings['integration_default_send_payment_statuses'] ?? [] as $value)
                        <input type="hidden" name="integration_default_send_payment_statuses[]" value="{{ $value }}">
                    @endforeach
                    @foreach($settings['integration_default_receive_statuses'] ?? [] as $value)
                        <input type="hidden" name="integration_default_receive_statuses[]" value="{{ $value }}">
                    @endforeach
                    @foreach($settings['integration_default_payment_statuses'] ?? [] as $value)
                        <input type="hidden" name="integration_default_payment_statuses[]" value="{{ $value }}">
                    @endforeach
                    <input type="hidden" name="integration_requires_barcode" value="{{ ($settings['integration_requires_barcode'] ?? true) ? 1 : 0 }}">

                    <div class="city-grid">
                        @foreach($cityOptions as $city)
                            <label class="city-item">
                                <input type="checkbox" name="integration_trigger_cities[]" value="{{ $city }}" @checked($selectedCities->contains($city))>
                                <span>{{ $city }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="section-actions">
                        <button type="submit" class="config-btn primary">
                            <i class="ti ti-device-floppy"></i>
                            Enregistrer les villes
                        </button>
                    </div>
                </form>
            </section>

            <section class="config-card" id="section-integrations" data-config-section="integrations">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Integrations</h3>
                        <p>Resume reel des integrations deja creees, de leur statut API et de leur rattachement depot.</p>
                    </div>

                    <div class="section-actions">
                        <a href="{{ route('admin.integrations.create') }}" class="config-btn tiny primary">
                            <i class="ti ti-plus"></i>
                            Nouvelle integration
                        </a>
                    </div>
                </div>

                <div class="integration-grid">
                    @forelse($integrations as $integration)
                        <article class="mini-card integration-summary">
                            <div class="integration-head">
                                <div>
                                    <h4>{{ $integration->name }}</h4>
                                    <p>{{ $integration->short_name ?: $integration->type }}</p>
                                </div>
                                <span class="config-chip {{ $integration->status === 'active' ? 'success' : 'warning' }}">
                                    {{ $integration->status === 'active' ? 'Active' : ucfirst((string) $integration->status) }}
                                </span>
                            </div>

                            <div class="integration-stats">
                                <div>
                                    <span>Commandes</span>
                                    <strong>{{ $integration->orders_count }}</strong>
                                </div>
                                <div>
                                    <span>Operations</span>
                                    <strong>{{ $integration->operations_count }}</strong>
                                </div>
                                <div>
                                    <span>Depots</span>
                                    <strong>{{ $integration->depots_count }}</strong>
                                </div>
                            </div>

                            <div class="section-actions">
                                <a href="{{ route('admin.integrations.edit', $integration) }}" class="config-btn tiny soft">
                                    <i class="ti ti-pencil"></i>
                                    Modifier
                                </a>
                                <a href="{{ route('admin.integrations.operations', [$integration, 'send']) }}" class="config-btn tiny soft">
                                    <i class="ti ti-arrow-up-right"></i>
                                    Ouvrir
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="mini-card">
                            <h4>Aucune integration</h4>
                            <p>Creer une integration pour activer les flux envoi, reception et paiement partenaires.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="config-card" id="section-preferences" data-config-section="preferences">
                <div class="section-head">
                    <div class="section-copy">
                        <h3>Preferences</h3>
                        <p>Branding, contact support et etiquette de document utilises dans les impressions et interfaces admin.</p>
                    </div>
                </div>

                <div class="preference-grid">
                    <form method="POST" action="{{ route('admin.settings.branding.update') }}" enctype="multipart/form-data" class="mini-card stack-list">
                        @csrf
                        @method('PUT')

                        <input type="hidden" name="label_title" value="{{ old('label_title', $settings['label_title']) }}">
                        <input type="hidden" name="label_footer" value="{{ old('label_footer', $settings['label_footer']) }}">

                        <h4>Identite</h4>

                        <div class="form-grid">
                            <div class="field">
                                <label for="company_name">Nom societe</label>
                                <input id="company_name" type="text" name="company_name" value="{{ old('company_name', $settings['company_name']) }}" required>
                            </div>
                            <div class="field">
                                <label for="support_phone">Telephone support</label>
                                <input id="support_phone" type="text" name="support_phone" value="{{ old('support_phone', $settings['support_phone']) }}">
                            </div>
                            <div class="field">
                                <label for="support_email">Email support</label>
                                <input id="support_email" type="email" name="support_email" value="{{ old('support_email', $settings['support_email']) }}">
                            </div>
                            <div class="field">
                                <label for="logo">Logo</label>
                                <input id="logo" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,.svg">
                            </div>
                        </div>

                        <div class="section-actions">
                            <button type="submit" class="config-btn primary">
                                <i class="ti ti-device-floppy"></i>
                                Enregistrer branding
                            </button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.settings.branding.update') }}" class="mini-card stack-list">
                        @csrf
                        @method('PUT')

                        <input type="hidden" name="company_name" value="{{ old('company_name', $settings['company_name']) }}">
                        <input type="hidden" name="support_phone" value="{{ old('support_phone', $settings['support_phone']) }}">
                        <input type="hidden" name="support_email" value="{{ old('support_email', $settings['support_email']) }}">

                        <h4>Documents</h4>

                        <div class="form-grid">
                            <div class="field">
                                <label for="label_title">Titre etiquette</label>
                                <input id="label_title" type="text" name="label_title" value="{{ old('label_title', $settings['label_title']) }}">
                            </div>
                            <div class="field full">
                                <label for="label_footer">Pied de page</label>
                                <textarea id="label_footer" name="label_footer">{{ old('label_footer', $settings['label_footer']) }}</textarea>
                            </div>
                        </div>

                        <div class="section-actions">
                            <button type="submit" class="config-btn primary">
                                <i class="ti ti-device-floppy"></i>
                                Enregistrer etiquette
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
</div>

<div class="config-modal" id="announcement-modal" data-modal>
    <div class="config-modal-panel config-modal-small">
        <div class="modal-head">
            <div>
                <h3>{{ $announcement ? 'Modifier annonce' : 'Nouvelle annonce' }}</h3>
                <p>Annonce globale reliee au module Wassili Network avec ciblage des roles.</p>
            </div>
            <button type="button" class="icon-close" data-close-modal aria-label="Fermer">
                <i class="ti ti-x"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.settings.announcements.update') }}" class="stack-list">
            @csrf
            @method('PUT')

            @if($announcement)
                <input type="hidden" name="post_id" value="{{ $announcement->id }}">
            @endif

            <div class="form-grid cols-3">
                <div class="field full">
                    <label for="announcement_title">Titre</label>
                    <input id="announcement_title" type="text" name="title" value="{{ old('title', $announcement?->title) }}" required>
                </div>
                <div class="field full">
                    <label for="announcement_message">Contenu</label>
                    <textarea id="announcement_message" name="message" required>{{ old('message', $announcement?->message) }}</textarea>
                </div>
                <div class="field">
                    <label for="announcement_color">Couleur</label>
                    <select id="announcement_color" name="color" required>
                        @foreach($announcementColorOptions as $option)
                            <option value="{{ $option['value'] }}" @selected(old('color', $announcement?->color ?? 'indigo') === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="announcement_direction">Direction</label>
                    <select id="announcement_direction" name="direction" required>
                        @foreach($announcementDirectionOptions as $option)
                            <option value="{{ $option['value'] }}" @selected(old('direction', $announcement?->direction ?? 'ltr') === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Publication</label>
                    <label class="check-item">
                        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $announcement?->is_published))>
                        <span>Publier l'annonce</span>
                    </label>
                </div>
            </div>

            <div class="field">
                <label>Roles cibles</label>
                <div class="check-grid cols-4">
                    @foreach($roleCatalog as $roleKey => $role)
                        <label class="check-item">
                            <input type="checkbox" name="target_roles[]" value="{{ $roleKey }}" @checked($announcementTargetRoles->contains($roleKey))>
                            <span>{{ $role['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="modal-actions" style="justify-content:flex-end;">
                <button type="button" class="config-btn soft" data-close-modal>Annuler</button>
                <button type="submit" class="config-btn primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

@foreach($integrationRules as $ruleKey => $rule)
    <div class="config-modal" id="rule-modal-{{ $ruleKey }}" data-modal>
        <div class="config-modal-panel">
            <div class="modal-head">
                <div>
                    <h3>Edit {{ $rule['name'] }}</h3>
                    <p>Regle reelle enregistree dans <code>app_settings.integration_operation_rules</code>.</p>
                </div>
                <button type="button" class="icon-close" data-close-modal aria-label="Fermer">
                    <i class="ti ti-x"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.settings.integration-rule.update', $ruleKey) }}" class="stack-list">
                @csrf
                @method('PUT')

                <div class="form-grid cols-3">
                    <div class="field">
                        <label for="name_{{ $ruleKey }}">Nom</label>
                        <input id="name_{{ $ruleKey }}" type="text" name="name" value="{{ $rule['name'] }}" required>
                    </div>
                    <div class="field">
                        <label for="icon_{{ $ruleKey }}">Icone</label>
                        <input id="icon_{{ $ruleKey }}" type="text" name="icon" value="{{ $rule['icon'] }}" required>
                    </div>
                    <div class="field">
                        <label for="type_{{ $ruleKey }}">Type</label>
                        <input id="type_{{ $ruleKey }}" type="text" name="type" value="{{ $rule['type'] }}" required>
                    </div>
                    <div class="field full">
                        <label for="description_{{ $ruleKey }}">Description</label>
                        <textarea id="description_{{ $ruleKey }}" name="description">{{ $rule['description'] }}</textarea>
                    </div>
                </div>

                <div class="inline-checks">
                    <label class="check-item">
                        <input type="checkbox" name="is_active" value="1" @checked($rule['is_active'])>
                        <span>Active</span>
                    </label>
                    <label class="check-item">
                        <input type="checkbox" name="integration_tracking" value="1" @checked($rule['integration_tracking'])>
                        <span>Integration tracking</span>
                    </label>
                    <label class="check-item">
                        <input type="checkbox" name="requires_barcode" value="1" @checked($rule['requires_barcode'])>
                        <span>Requires barcode</span>
                    </label>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>View permitted roles</label>
                        <div class="check-grid">
                            @foreach($roleCatalog as $roleName => $role)
                                <label class="check-item">
                                    <input type="checkbox" name="view_roles[]" value="{{ $roleName }}" @checked(in_array($roleName, $rule['view_roles'], true))>
                                    <span>{{ $role['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="field">
                        <label>Execute permitted roles</label>
                        <div class="check-grid">
                            @foreach($roleCatalog as $roleName => $role)
                                <label class="check-item">
                                    <input type="checkbox" name="execute_roles[]" value="{{ $roleName }}" @checked(in_array($roleName, $rule['execute_roles'], true))>
                                    <span>{{ $role['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>Allowed statuses</label>
                        <div class="check-grid">
                            @foreach($statusCatalog as $status)
                                <label class="check-item">
                                    <input type="checkbox" name="allowed_statuses[]" value="{{ $status['label'] }}" @checked(in_array($status['label'], $rule['allowed_statuses'], true))>
                                    <span>{{ $status['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="field">
                        <label>Allowed payment statuses</label>
                        <div class="check-grid">
                            @foreach($paymentStatusCatalog as $status)
                                <label class="check-item">
                                    <input type="checkbox" name="allowed_payment_statuses[]" value="{{ $status['label'] }}" @checked(in_array($status['label'], $rule['allowed_payment_statuses'], true))>
                                    <span>{{ $status['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="form-grid cols-3">
                    <div class="field">
                        <label for="effect_order_status_{{ $ruleKey }}">Effect order status</label>
                        <select id="effect_order_status_{{ $ruleKey }}" name="effect_order_status">
                            <option value="">Aucun</option>
                            @foreach($statusCatalog as $status)
                                <option value="{{ $status['label'] }}" @selected(($rule['effect_order_status'] ?? '') === $status['label'])>{{ $status['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="effect_payment_status_{{ $ruleKey }}">Effect payment status</label>
                        <select id="effect_payment_status_{{ $ruleKey }}" name="effect_payment_status">
                            <option value="">Aucun</option>
                            @foreach($paymentStatusCatalog as $status)
                                <option value="{{ $status['label'] }}" @selected(($rule['effect_payment_status'] ?? '') === $status['label'])>{{ $status['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="modal-actions" style="justify-content:flex-end;">
                    <button type="button" class="config-btn soft" data-close-modal>Annuler</button>
                    <button type="submit" class="config-btn primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modals = Array.from(document.querySelectorAll('[data-modal]'));
    const navButtons = Array.from(document.querySelectorAll('[data-config-nav]'));
    const sections = Array.from(document.querySelectorAll('[data-config-section]'));
    const firstSection = navButtons[0]?.dataset.configNav ?? 'annonces';

    const closeModal = (modal) => {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
    };

    const openModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) {
            return;
        }

        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
    };

    const activateSection = (id) => {
        const targetId = sections.some((section) => section.dataset.configSection === id)
            ? id
            : firstSection;

        sections.forEach((section) => {
            section.classList.toggle('is-active', section.dataset.configSection === targetId);
        });

        navButtons.forEach((button) => {
            const isActive = button.dataset.configNav === targetId;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });

        if (window.location.hash !== `#${targetId}`) {
            history.replaceState(null, '', `#${targetId}`);
        }
    };

    navButtons.forEach((button) => {
        button.addEventListener('click', () => activateSection(button.dataset.configNav));
    });

    document.querySelectorAll('[data-open-modal]').forEach((button) => {
        button.addEventListener('click', () => openModal(button.getAttribute('data-open-modal')));
    });

    document.querySelectorAll('[data-close-modal]').forEach((button) => {
        button.addEventListener('click', () => {
            const modal = button.closest('[data-modal]');
            if (modal) {
                closeModal(modal);
            }
        });
    });

    modals.forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            modals.forEach((modal) => closeModal(modal));
        }
    });

    const sectionFromHash = window.location.hash.replace('#', '');
    activateSection(sectionFromHash || firstSection);
});
</script>
@endsection
