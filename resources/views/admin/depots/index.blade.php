@extends('layouts.admin')

@section('title', 'Depots')
@section('page-title', 'Depots')
@section('page-subtitle', 'Suivi realiste des sites logistiques Wassili Route.')

@section('content')
@php
    $alertRoutingHint = (string) (auth()->user()?->role ?? '') === 'chef_stock'
        ? 'Cette alerte sera envoyee directement a l administration.'
        : 'Cette alerte sera envoyee directement au responsable du depot selectionne.';
@endphp
<style>
.depots-page{display:grid;gap:16px;min-width:0;font-family:'Poppins','Segoe UI',sans-serif}
.depots-hero{position:relative;display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:18px 20px;border-radius:26px;background:radial-gradient(circle at top left,rgba(116,76,255,.16),transparent 34%),linear-gradient(180deg,#ffffff 0%,#fbfbff 100%);border:1px solid rgba(221,228,238,.92);box-shadow:0 24px 48px rgba(15,23,42,.055)}
.depots-hero-copy{display:grid;gap:7px;min-width:0}
.depots-hero-copy h2{font-size:28px;font-weight:900;letter-spacing:-.045em;color:#16142b}
.depots-hero-copy p{font-size:15px;font-weight:700;color:#667085;max-width:780px;line-height:1.6}
.depots-hero-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.depots-create-btn{min-height:42px;padding:0 18px;border-radius:14px;border:0;background:linear-gradient(135deg,#2f1f64,#6b42ff);color:#fff;font-size:13px;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:8px;box-shadow:0 18px 30px rgba(70,46,180,.18);white-space:nowrap}
.depots-link-btn{min-height:42px;padding:0 16px;border-radius:14px;border:1px solid #dbe4ef;background:#fff;color:#344054;font-size:15px;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:8px;white-space:nowrap}
.depots-alert-trigger{position:relative;width:42px;height:42px;border-radius:14px;border:1px solid #dbe4ef;background:#fff;color:#4f2edb;display:grid;place-items:center;box-shadow:0 12px 24px rgba(15,23,42,.05)}
.depots-alert-trigger-badge{position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#ef4444;color:#fff;font-size:9px;font-weight:900;display:grid;place-items:center}
.depots-alert-popover{position:absolute;top:72px;right:20px;width:min(430px,calc(100vw - 48px));padding:14px;border-radius:22px;background:#fff;border:1px solid rgba(221,228,238,.96);box-shadow:0 28px 60px rgba(15,23,42,.16);display:none;z-index:40}
.depots-alert-popover.active{display:grid;gap:12px}
.depots-alert-popover-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.depots-alert-popover-head h3{font-size:13px;font-weight:950;color:#101828}
.depots-alert-popover-head p{margin-top:4px;font-size:10px;font-weight:700;color:#667085}
.depots-alert-close{width:32px;height:32px;border-radius:10px;border:1px solid #e5e7eb;background:#fff;color:#667085;display:grid;place-items:center}
.depots-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.depots-stat{position:relative;overflow:hidden;background:#fff;border:1px solid rgba(222,228,238,.95);border-radius:22px;padding:14px 15px;box-shadow:0 18px 36px rgba(15,23,42,.04);display:grid;gap:9px;min-height:126px}
.depots-stat:before{content:"";position:absolute;inset:auto -20% -58% auto;width:118px;height:118px;border-radius:999px;background:rgba(109,76,255,.06)}
.depots-stat-top{display:flex;justify-content:space-between;align-items:center;gap:10px}
.depots-stat-top span{font-size:15px;font-weight:900;color:#475467}
.depots-stat-top i{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;font-size:17px}
.depots-stat.total i{background:#efeaff;color:#5b34d6}
.depots-stat.active i{background:#eafbf1;color:#16a34a}
.depots-stat.inactive i{background:#fff1f2;color:#ef4444}
.depots-stat.region i{background:#eef4ff;color:#2563eb}
.depots-stat strong{font-size:27px;line-height:1;font-weight:950;color:#101828;letter-spacing:-.05em}
.depots-stat small{font-size:10px;font-weight:800;color:#667085}
.depots-region-stat{display:grid;grid-template-columns:78px minmax(0,1fr);gap:9px;align-items:center}
.depots-region-chart-mini{position:relative;width:78px;height:78px;display:grid;place-items:center}
.depots-region-chart-mini canvas{width:78px !important;height:78px !important}
.depots-region-center{position:absolute;display:grid;place-items:center;text-align:center;pointer-events:none}
.depots-region-center strong{font-size:18px;line-height:1;font-weight:950;color:#101828}
.depots-region-center span{margin-top:2px;font-size:8px;font-weight:800;color:#667085}
.depots-region-mini-list{display:grid;gap:6px}
.depots-region-mini-item{display:flex;align-items:center;justify-content:space-between;gap:8px}
.depots-region-mini-copy{display:flex;align-items:center;gap:7px;min-width:0}
.depots-region-dot{width:9px;height:9px;border-radius:999px;flex-shrink:0}
.depots-region-mini-copy strong{font-size:9px;font-weight:800;color:#344054;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.depots-region-mini-item span{font-size:8.8px;font-weight:800;color:#667085;white-space:nowrap}
.depots-region-mini-more{font-size:8.7px;font-weight:900;color:#5b34d6}
.depots-filter-card,.depots-table-panel{background:#fff;border:1px solid rgba(221,228,238,.94);border-radius:24px;box-shadow:0 18px 40px rgba(15,23,42,.04)}
.depots-filter-card{padding:12px}
.depots-filter-form{display:grid;grid-template-columns:minmax(0,1.55fr) repeat(2,minmax(0,.8fr)) auto auto;gap:10px}
.depots-input,.depots-select,.depots-textarea{width:100%;border:1px solid #dde4ee;border-radius:13px;background:#f8fafc;color:#0f172a;font-size:11px;font-weight:700;outline:0}
.depots-input,.depots-select{min-height:40px;padding:0 12px}
.depots-textarea{min-height:80px;padding:10px 12px;resize:vertical}
.depots-input:focus,.depots-select:focus,.depots-textarea:focus{background:#fff;border-color:#5b34d6;box-shadow:0 0 0 4px rgba(91,52,214,.10)}
.depots-filter-btn{min-height:40px;padding:0 15px;border-radius:13px;border:1px solid #dbe4ef;background:#fff;color:#0f172a;font-size:11px;font-weight:800;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:7px}
.depots-filter-btn.primary{border-color:transparent;background:#f3efff;color:#4f2edb}
.depots-table-panel{padding:16px 16px 10px}
.depots-panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.depots-panel-head h3{font-size:17px;font-weight:950;color:#121826}
.depots-panel-head p{margin-top:4px;font-size:13.8px;font-weight:700;color:#667085}
.depots-table-wrap{overflow:visible}
.depots-table{width:100%;table-layout:fixed;border-collapse:separate;border-spacing:0}
.depots-table col:nth-child(1){width:33%}
.depots-table col:nth-child(2){width:8%}
.depots-table col:nth-child(3){width:9%}
.depots-table col:nth-child(4){width:14%}
.depots-table col:nth-child(5){width:16%}
.depots-table col:nth-child(6){width:6%}
.depots-table col:nth-child(7){width:7%}
.depots-table col:nth-child(8){width:7%}
.depots-table th{padding:11px 8px;border-bottom:1px solid #e8edf5;background:#f8fafc;color:#667085;font-size:11px;font-weight:950;text-transform:uppercase;letter-spacing:.09em;text-align:left}
.depots-table td{padding:14px 8px;border-bottom:1px solid #edf2f7;vertical-align:middle;background:#fff}
.depots-table tr:hover td{background:#fcfcff}
.depots-identity{display:grid;grid-template-columns:70px minmax(0,1fr);align-items:center;gap:12px}
.depots-thumb{width:70px;height:54px;border-radius:14px;object-fit:cover;border:1px solid #dbe4ef;background:#eef2ff}
.depots-name{min-width:0}
.depots-name strong{display:block;font-size:12.6px;font-weight:900;color:#101828;line-height:1.35}
.depots-name span{display:block;margin-top:4px;font-size:10px;font-weight:700;color:#667085;line-height:1.45;word-break:break-word}
.depots-row-badges{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.depots-chip,.depots-code{display:inline-flex;align-items:center;justify-content:center;min-height:23px;padding:0 8px;border-radius:999px;font-size:9.2px;font-weight:900}
.depots-chip{background:#eef4ff;color:#2563eb}
.depots-chip.default{background:#ede9fe;color:#5b34d6}
.depots-code{background:#f8fafc;color:#475467;border:1px solid #e2e8f0}
.depots-manager{display:flex;align-items:center;gap:8px;min-width:0}
.depots-manager-avatar,.depots-manager-avatar img{width:32px;height:32px;border-radius:11px;object-fit:cover}
.depots-manager-avatar{display:grid;place-items:center;background:#efeaff;color:#5b34d6;font-size:11px;font-weight:900;overflow:hidden;flex-shrink:0}
.depots-manager-copy{min-width:0}
.depots-manager-copy strong{display:block;font-size:11px;font-weight:900;color:#101828;line-height:1.35;word-break:break-word}
.depots-manager-copy span{display:block;margin-top:3px;font-size:9.5px;font-weight:800;color:#667085}
.depots-capacity{display:grid;gap:6px}
.depots-capacity strong{font-size:11px;font-weight:900;color:#101828}
.depots-progress{height:6px;border-radius:999px;background:#edf2ff;overflow:hidden}
.depots-progress span{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#4338ca,#7c3aed)}
.depots-capacity-meta{display:flex;justify-content:space-between;gap:8px;font-size:9.2px;font-weight:800;color:#667085}
.depots-drivers strong{display:block;font-size:11px;font-weight:900;color:#101828}
.depots-drivers span{display:block;margin-top:4px;font-size:9.3px;font-weight:800;color:#667085}
.depots-status{display:inline-flex;align-items:center;gap:6px;min-height:25px;padding:0 9px;border-radius:999px;font-size:9.3px;font-weight:900}
.depots-status.active{background:#ecfdf3;color:#16a34a}
.depots-status.inactive{background:#fff1f2;color:#ef4444}
.depots-status i{font-size:8px}
.depots-actions{display:flex;align-items:center;justify-content:flex-end;gap:6px}
.depots-action,.depots-delete-btn,.depot-alert-action{width:30px;height:30px;border-radius:10px;border:1px solid #dbe4ef;background:#fff;color:#475467;display:grid;place-items:center;text-decoration:none;transition:.18s ease}
.depots-action:hover,.depots-delete-btn:hover,.depot-alert-action:hover{transform:translateY(-1px);border-color:#cfc6ff;background:#faf8ff;color:#4f2edb}
.depots-delete-btn{color:#dc2626;background:#fff7f7;border-color:#fecaca}
.depots-panel-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-top:14px}
.depots-panel-footer span{font-size:10.4px;font-weight:800;color:#667085}
.depots-alert-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.depots-alert-stat{padding:10px;border-radius:14px;background:#fbfcff;border:1px solid #edf2f7}
.depots-alert-stat strong{display:block;font-size:16px;font-weight:950;color:#101828}
.depots-alert-stat span{display:block;margin-top:4px;font-size:9.2px;font-weight:800;color:#667085}
.depots-alert-form{display:grid;gap:9px}
.depots-alert-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.depots-alert-submit{min-height:40px;border:0;border-radius:13px;background:linear-gradient(135deg,#2f1f64,#6b42ff);color:#fff;font-size:11px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 14px 28px rgba(46,33,97,.14)}
.depots-alert-list-title{font-size:10px;font-weight:900;color:#344054}
.depots-alert-list{display:grid;gap:10px}
.depots-alert-item{padding:11px;border-radius:16px;border:1px solid #edf2f7;background:#fbfdff;display:grid;gap:8px}
.depots-alert-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.depots-alert-title{display:grid;gap:5px;min-width:0}
.depots-alert-title strong{font-size:10.6px;font-weight:900;color:#101828;line-height:1.4}
.depots-alert-title span{font-size:9.2px;font-weight:800;color:#667085;line-height:1.5;word-break:break-word}
.depots-alert-badges{display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-end}
.depot-badge{display:inline-flex;align-items:center;min-height:21px;padding:0 8px;border-radius:999px;font-size:8.8px;font-weight:900}
.depot-badge.priority-low{background:#eef4ff;color:#2563eb}
.depot-badge.priority-normal{background:#ecfdf3;color:#16a34a}
.depot-badge.priority-high{background:#fff7ed;color:#ea580c}
.depot-badge.priority-critical{background:#fff1f2;color:#e11d48}
.depot-badge.status-active{background:#ede9fe;color:#5b34d6}
.depot-badge.status-read{background:#eff6ff;color:#2563eb}
.depot-badge.status-resolved{background:#f3f4f6;color:#475467}
.depots-alert-meta{display:flex;flex-wrap:wrap;gap:8px;font-size:9px;font-weight:800;color:#667085}
.depots-alert-actions{display:flex;gap:8px;flex-wrap:wrap}
.depot-alert-action{width:auto;min-width:0;height:30px;padding:0 10px;font-size:9.6px;font-weight:900}
.depots-alert-empty,.depots-empty{padding:18px;text-align:center;border:1px dashed #dbe4ef;border-radius:18px;background:#fcfcff;color:#667085;font-size:15.4px;font-weight:800}
@media(max-width:1120px){.depots-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.depots-filter-form{grid-template-columns:1fr 1fr}.depots-table-wrap{overflow:auto}.depots-table{min-width:980px}.depots-alert-popover{position:fixed;top:86px;right:16px;left:16px;width:auto}}
@media(max-width:760px){.depots-stats,.depots-filter-form,.depots-alert-form-grid,.depots-alert-summary{grid-template-columns:1fr}.depots-create-btn,.depots-filter-btn,.depots-alert-submit{width:100%;justify-content:center}.depots-hero-actions{width:100%}.depots-alert-trigger{order:2}.depots-create-btn{flex:1}.depots-region-stat{grid-template-columns:1fr;justify-items:center}.depots-region-mini-list{width:100%}}
</style>

<div class="depots-page">
    <section class="depots-hero">
        <div class="depots-hero-copy">
            <h2>Depots</h2>
            <p>Suivi centralise des agences, hubs et depots Wassili Route avec responsables, capacite, photos de site et alertes operationnelles.</p>
        </div>

        <div class="depots-hero-actions">
            <a href="{{ route('admin.depot-attendance.today') }}" class="depots-link-btn">
                <i class="ti ti-calendar-user"></i>
                Presence depot
            </a>

            <a href="{{ route('admin.depot-attendance.history') }}" class="depots-link-btn">
                <i class="ti ti-history"></i>
                Historique
            </a>

            <button type="button" class="depots-alert-trigger" id="depotAlertToggle" aria-expanded="false" aria-controls="depotAlertPopover">
                <i class="ti ti-bell"></i>
                @if($alertStats['active'] > 0)
                    <span class="depots-alert-trigger-badge">{{ $alertStats['active'] > 99 ? '99+' : $alertStats['active'] }}</span>
                @endif
            </button>

            <a href="{{ route('admin.depots.create') }}" class="depots-create-btn">
                <i class="ti ti-plus"></i>
                Ajouter un depot
            </a>
        </div>

        <div class="depots-alert-popover" id="depotAlertPopover">
            <div class="depots-alert-popover-head">
                <div>
                    <h3>Alertes depot</h3>
                    <p>Envoyez, recevez et suivez les alertes sans charger la page.</p>
                </div>

                <button type="button" class="depots-alert-close" id="depotAlertClose">
                    <i class="ti ti-x"></i>
                </button>
            </div>

            <div class="depots-alert-summary">
                <div class="depots-alert-stat">
                    <strong>{{ number_format($alertStats['active'], 0, ',', ' ') }}</strong>
                    <span>Actives</span>
                </div>
                <div class="depots-alert-stat">
                    <strong>{{ number_format($alertStats['received'], 0, ',', ' ') }}</strong>
                    <span>Recues</span>
                </div>
                <div class="depots-alert-stat">
                    <strong>{{ number_format($alertStats['resolved_today'], 0, ',', ' ') }}</strong>
                    <span>Resolues</span>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.depots.alerts.store') }}" class="depots-alert-form">
                @csrf
                <div class="depots-alert-form-grid">
                    <select name="depot_id" class="depots-select" required>
                        <option value="">Choisir un depot</option>
                        @foreach($alertDepotOptions as $depotOption)
                            <option value="{{ $depotOption->id }}">{{ $depotOption->code }} - {{ $depotOption->name }}</option>
                        @endforeach
                    </select>

                    <select name="priority" class="depots-select" required>
                        <option value="normal">Priorite normale</option>
                        <option value="high">Priorite haute</option>
                        <option value="critical">Priorite critique</option>
                        <option value="low">Priorite faible</option>
                    </select>
                </div>

                <div class="depots-alert-stat">
                    <strong>Routage auto</strong>
                    <span>{{ $alertRoutingHint }}</span>
                </div>

                <input type="text" name="title" class="depots-input" maxlength="160" placeholder="Titre de l'alerte" required>
                <textarea name="message" class="depots-textarea" maxlength="1500" placeholder="Ex: saturation quai, incident reception, camion en retard..." required></textarea>

                <button type="submit" class="depots-alert-submit">
                    <i class="ti ti-send"></i>
                    Envoyer l'alerte
                </button>
            </form>

            <div class="depots-alert-list-title">Dernieres alertes</div>
            <div class="depots-alert-list">
                @forelse($alerts as $alert)
                    <article class="depots-alert-item">
                        <div class="depots-alert-top">
                            <div class="depots-alert-title">
                                <strong>{{ $alert['title'] }}</strong>
                                <span>{{ $alert['depot_code'] }} - {{ $alert['depot_name'] }}</span>
                            </div>

                            <div class="depots-alert-badges">
                                <span class="depot-badge priority-{{ $alert['priority_tone'] }}">{{ $alert['priority_label'] }}</span>
                                <span class="depot-badge status-{{ $alert['status_tone'] }}">{{ $alert['status_label'] }}</span>
                            </div>
                        </div>

                        <div class="depots-alert-title">
                            <span>{{ $alert['message'] }}</span>
                        </div>

                        <div class="depots-alert-meta">
                            <span>Par {{ $alert['sender_name'] }}</span>
                            <span>Pour {{ $alert['receiver_name'] }}</span>
                            <span>{{ $alert['created_label'] }}</span>
                        </div>

                        <div class="depots-alert-actions">
                            @if($alert['can_mark_read'])
                                <form method="POST" action="{{ route('admin.depots.alerts.read', $alert['id']) }}">
                                    @csrf
                                    <button type="submit" class="depot-alert-action">
                                        <i class="ti ti-check"></i>
                                        Recue
                                    </button>
                                </form>
                            @endif

                            @if($alert['can_resolve'])
                                <form method="POST" action="{{ route('admin.depots.alerts.resolve', $alert['id']) }}">
                                    @csrf
                                    <button type="submit" class="depot-alert-action">
                                        <i class="ti ti-checks"></i>
                                        Resoudre
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="depots-alert-empty">
                        Aucune alerte depot pour le moment.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="depots-stats">
        <article class="depots-stat total">
            <div class="depots-stat-top">
                <span>Total depots</span>
                <i class="ti ti-building-warehouse"></i>
            </div>
            <strong>{{ number_format($stats['total'], 0, ',', ' ') }}</strong>
           
        </article>

        <article class="depots-stat active">
            <div class="depots-stat-top">
                <span>Depots actifs</span>
                <i class="ti ti-home-check"></i>
            </div>
            <strong>{{ number_format($stats['active'], 0, ',', ' ') }}</strong>
            
        </article>

        <article class="depots-stat inactive">
            <div class="depots-stat-top">
                <span>Depots inactifs</span>
                <i class="ti ti-home-x"></i>
            </div>
            <strong>{{ number_format($stats['inactive'], 0, ',', ' ') }}</strong>
            
        </article>

        <article class="depots-stat region">
            <div class="depots-stat-top">
                <span>Repartition par region</span>
                <i class="ti ti-chart-donut-3"></i>
            </div>

            <div class="depots-region-stat">
                <div class="depots-region-chart-mini">
                    <canvas id="depotsRegionChartMini" width="78" height="78"></canvas>
                    <div class="depots-region-center">
                        <strong>{{ number_format(collect($regionBreakdown)->sum('count'), 0, ',', ' ') }}</strong>
                        <span>Regions</span>
                    </div>
                </div>

                <div class="depots-region-mini-list">
                    @forelse(collect($regionBreakdown)->take(2) as $entry)
                        <div class="depots-region-mini-item">
                            <div class="depots-region-mini-copy">
                                <span class="depots-region-dot" style="background: {{ $entry['color'] }}"></span>
                                <strong>{{ $entry['region'] }}</strong>
                            </div>

                            <span>{{ $entry['count'] }} ({{ $entry['percentage'] }}%)</span>
                        </div>
                    @empty
                        <small>Aucune region</small>
                    @endforelse

                    @if(collect($regionBreakdown)->count() > 2)
                        <div class="depots-region-mini-more">
                            +{{ collect($regionBreakdown)->count() - 2 }} autre(s) region(s)
                        </div>
                    @endif
                </div>
            </div>
        </article>
    </section>

    <section class="depots-filter-card">
        <form method="GET" action="{{ route('admin.depots.index') }}" class="depots-filter-form">
            <input type="search" name="search" class="depots-input" placeholder="Rechercher un depot..." value="{{ $filters['search'] }}">

            <select name="status" class="depots-select">
                @foreach($statusOptions as $statusOption)
                    <option value="{{ $statusOption['value'] }}" @selected($filters['status'] === $statusOption['value'])>{{ $statusOption['label'] }}</option>
                @endforeach
            </select>

            <select name="region" class="depots-select">
                <option value="">Region</option>
                @foreach($regionOptions as $regionOption)
                    <option value="{{ $regionOption }}" @selected($filters['region'] === $regionOption)>{{ $regionOption }}</option>
                @endforeach
            </select>

            <button type="submit" class="depots-filter-btn primary">
                <i class="ti ti-filter"></i>
                Filtrer
            </button>

            <a href="{{ route('admin.depots.index') }}" class="depots-filter-btn">
                <i class="ti ti-refresh"></i>
                Reinitialiser
            </a>
        </form>
    </section>

    <section class="depots-table-panel">
        <div class="depots-panel-head">
            <div>
                <h3>Liste des depots</h3>
                
            </div>
        </div>

        @if($depots->count())
            <div class="depots-table-wrap">
                <table class="depots-table">
                    <colgroup>
                        <col><col><col><col><col><col><col><col>
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Depot</th>
                            <th>Code</th>
                            <th>Region</th>
                            <th>Responsable</th>
                            <th>Capacite</th>
                            <th>Livreurs</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($depots as $depot)
                            @php
                                $managerInitial = strtoupper(substr(trim((string) ($depot->responsible_display_name ?? 'R')), 0, 1));
                            @endphp
                            <tr>
                                <td>
                                    <div class="depots-identity">
                                        <img src="{{ $depot->cover_image_url }}" alt="{{ $depot->name }}" class="depots-thumb" onerror="this.onerror=null;this.src='{{ asset('images/depot-placeholder.svg') }}';">

                                        <div class="depots-name">
                                            <strong>{{ $depot->name }}</strong>
                                            <span>Adresse : {{ $depot->address ?: 'Adresse non definie' }}</span>
                                            <span>{{ $depot->region_label }}</span>

                                            <div class="depots-row-badges">
                                                @if($depot->is_default)
                                                    <span class="depots-chip default">Depot principal</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="depots-code">{{ $depot->code }}</span></td>
                                <td><span class="depots-chip">{{ $depot->region_label }}</span></td>
                                <td>
                                    <div class="depots-manager">
                                        <div class="depots-manager-avatar">{{ $managerInitial }}</div>

                                        <div class="depots-manager-copy">
                                            <strong>{{ $depot->responsible_display_name }}</strong>
                                            <span>{{ $depot->responsible_display_phone }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="depots-capacity">
                                        <strong>{{ number_format((float) ($depot->capacity_sqm ?? 0), 0, ',', ' ') }} m&sup2;</strong>
                                        <div class="depots-progress"><span style="width: {{ min(100, max(0, (int) $depot->utilization_rate)) }}%"></span></div>
                                        <div class="depots-capacity-meta">
                                            <span>{{ (int) $depot->utilization_rate }}%</span>
                                            <span>{{ number_format((float) ($depot->used_capacity_sqm ?? 0), 0, ',', ' ') }} m&sup2; utilises</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="depots-drivers">
                                        <strong>{{ number_format((int) $depot->drivers_count, 0, ',', ' ') }}</strong>
                                        <span>Actifs</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="depots-status {{ $depot->status === 'active' ? 'active' : 'inactive' }}">
                                        <i class="ti ti-circle-filled"></i>
                                        {{ $depot->status === 'active' ? 'Actif' : 'Inactif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="depots-actions">
                                        <a href="{{ route('admin.depots.show', $depot) }}" class="depots-action" title="Voir">
                                            <i class="ti ti-eye"></i>
                                        </a>

                                        <a href="{{ route('admin.depots.edit', $depot) }}" class="depots-action" title="Modifier">
                                            <i class="ti ti-edit"></i>
                                        </a>

                                        <form method="POST" action="{{ route('admin.depots.destroy', $depot) }}" onsubmit="return confirm('Supprimer ce depot ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="depots-delete-btn" title="Supprimer">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="depots-panel-footer">
                <span>Affichage de {{ $depots->count() }} depot(s) sur {{ $depots->total() }}.</span>
                <div>{{ $depots->links() }}</div>
            </div>
        @else
            <div class="depots-empty">
                Aucun depot ne correspond a vos filtres actuels.
            </div>
        @endif
    </section>
</div>

<script>
    (() => {
        const miniChartNode = document.getElementById('depotsRegionChartMini');
        if (miniChartNode && typeof Chart !== 'undefined') {
            const regionData = @json($regionBreakdown);
            const hasData = Array.isArray(regionData) && regionData.length > 0;

            new Chart(miniChartNode, {
                type: 'doughnut',
                data: {
                    labels: hasData ? regionData.map(item => item.region) : ['Aucune donnee'],
                    datasets: [{
                        data: hasData ? regionData.map(item => item.count) : [1],
                        backgroundColor: hasData ? regionData.map(item => item.color) : ['#e5e7eb'],
                        borderWidth: 0,
                        hoverOffset: 1,
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '74%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: hasData },
                    }
                }
            });
        }

        const toggle = document.getElementById('depotAlertToggle');
        const closeButton = document.getElementById('depotAlertClose');
        const panel = document.getElementById('depotAlertPopover');

        if (!toggle || !panel) {
            return;
        }

        const setOpen = (open) => {
            panel.classList.toggle('active', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            setOpen(!panel.classList.contains('active'));
        });

        closeButton?.addEventListener('click', () => setOpen(false));

        document.addEventListener('click', (event) => {
            if (!panel.contains(event.target) && !toggle.contains(event.target)) {
                setOpen(false);
            }
        });
    })();
</script>
@endsection
