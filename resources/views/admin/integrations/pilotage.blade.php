@extends('layouts.admin')

@section('title', $title)

@section('content')
@include('admin.integrations._style')

@php
    $badgeClass = static fn (string $tone): string => match ($tone) {
        'success', 'success-soft' => 'tone-success',
        'warning' => 'tone-warning',
        'danger', 'danger-soft' => 'tone-danger',
        'indigo' => 'tone-indigo',
        'primary', 'primary-soft' => 'tone-primary',
        default => 'tone-neutral',
    };
@endphp

<style>
.integration-command-center{
    display:grid;
    gap:14px;
    font-family:Nunito, system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
}

.integration-dashboard-hero{
    position:relative;
    overflow:hidden;
    display:grid;
    grid-template-columns:minmax(0,1.15fr) auto;
    gap:18px;
    align-items:center;
    padding:24px;
    border:1px solid rgba(46,35,99,.10);
    border-radius:28px;
    background:linear-gradient(135deg,#2f2363 0%,#24184f 62%,#3b2b78 100%);
    color:#fff;
    box-shadow:0 24px 60px rgba(47,35,99,.20);
}

.integration-dashboard-hero::before{
    content:"";
    position:absolute;
    right:-70px;
    top:-86px;
    width:230px;
    height:230px;
    border-radius:999px;
    background:rgba(255,122,47,.22);
}

.integration-dashboard-hero::after{
    content:"";
    position:absolute;
    left:48%;
    bottom:-110px;
    width:320px;
    height:190px;
    border-radius:999px;
    background:rgba(18,103,255,.14);
}

.integration-dashboard-hero > *{
    position:relative;
    z-index:1;
}

.hero-copy{
    display:grid;
    gap:8px;
    align-content:start;
}

.hero-kicker{
    display:inline-flex;
    align-items:center;
    gap:8px;
    width:fit-content;
    min-height:28px;
    padding:0 12px;
    border-radius:999px;
    background:rgba(255,255,255,.13);
    color:#fff;
    font-size:10px;
    font-weight:950;
    letter-spacing:.08em;
    text-transform:uppercase;
}

.hero-kicker i,
.hero-pill i{
    font-size:12px;
}

.hero-copy h1{
    color:#fff;
    font-size:clamp(25px,3vw,34px);
    line-height:1.04;
    letter-spacing:-.045em;
    font-weight:950;
}

.hero-copy p{
    max-width:760px;
    color:rgba(255,255,255,.78);
    font-size:13px;
    line-height:1.65;
    font-weight:750;
}

.hero-badges,
.hero-actions,
.toolbar-actions,
.detail-meta,
.detail-lot-head{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:wrap;
}

.hero-side{
    display:grid;
    gap:10px;
    align-content:start;
    justify-items:end;
}

.hero-pill{
    display:inline-flex;
    align-items:center;
    gap:8px;
    min-height:30px;
    padding:0 11px;
    border-radius:999px;
    border:1px solid rgba(255,255,255,.18);
    background:rgba(255,255,255,.12);
    color:rgba(255,255,255,.92);
    font-size:10.5px;
    font-weight:850;
}

.dashboard-btn{
    min-height:36px;
    padding:0 12px;
    border:none;
    border-radius:12px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    font-size:11.5px;
    font-weight:800;
    text-decoration:none;
    transition:transform .2s ease, box-shadow .2s ease, background .2s ease, border-color .2s ease;
}

.dashboard-btn i{
    font-size:13px;
}

.dashboard-btn:hover{
    transform:translateY(-2px);
}

.dashboard-btn.primary{
    background:#fff;
    color:#4f46e5;
    box-shadow:0 8px 20px rgba(0,0,0,.15);
}

.dashboard-btn.secondary{
    background:rgba(255,255,255,.15);
    border:1.5px solid rgba(255,255,255,.3);
    color:#fff;
}

.dashboard-btn.secondary:hover{
    background:rgba(255,255,255,.25);
    border-color:rgba(255,255,255,.5);
}

.dashboard-btn.soft{
    background:#f8fafc;
    border:1px solid #dbe4ef;
    color:#475569;
}

.integration-toolbar-card,
.integration-section-card,
.integration-kpi-card,
.chart-card,
.detail-card,
.detail-lot-card,
.mini-row-card{
    background:#fff;
    border:1px solid rgba(226,232,240,.92);
    border-radius:18px;
    box-shadow:0 8px 20px rgba(15,23,42,.04);
}

.integration-toolbar-card{
    padding:14px;
    display:grid;
    gap:12px;
}

.toolbar-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:10px;
}

.toolbar-field{
    display:grid;
    gap:5px;
}

.toolbar-field label{
    color:#475569;
    font-size:10px;
    font-weight:850;
    letter-spacing:.08em;
    text-transform:uppercase;
}

.toolbar-field select,
.toolbar-field input{
    width:100%;
    min-height:36px;
    padding:0 12px;
    border:1px solid #dbe4ef;
    border-radius:12px;
    background:#fff;
    color:var(--ink);
    font-size:12px;
    font-weight:700;
    outline:none;
    transition:border-color .2s ease, box-shadow .2s ease;
}

.toolbar-field select:focus,
.toolbar-field input:focus{
    border-color:rgba(46,33,97,.55);
    box-shadow:0 0 0 4px rgba(46,33,97,.08);
}

.toolbar-footer{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    flex-wrap:wrap;
}

.toolbar-note{
    color:#64748b;
    font-size:11px;
    font-weight:650;
}

.integration-kpi-grid{
    display:grid;
    grid-template-columns:repeat(5,minmax(0,1fr));
    gap:12px;
}

.integration-kpi-card{
    position:relative;
    overflow:hidden;
    min-height:112px;
    padding:14px 15px;
    display:grid;
    gap:8px;
    border-radius:24px;
    background:linear-gradient(180deg,#ffffff,#fbfcff);
    border:1px solid #e7edf5;
    box-shadow:0 16px 36px rgba(7,20,47,.055);
    transition:transform .2s ease, box-shadow .2s ease;
}

.integration-kpi-card:hover{
    transform:translateY(-2px);
    box-shadow:0 22px 44px rgba(7,20,47,.08);
}

.integration-kpi-card::after{
    content:"";
    position:absolute;
    right:-34px;
    bottom:-42px;
    width:116px;
    height:116px;
    border-radius:999px;
    background:var(--kpi-soft,#f4f1ff);
    opacity:.9;
}

.integration-kpi-card.tone-primary{--kpi-main:#2f2363;--kpi-soft:#f0ecff;}
.integration-kpi-card.tone-success{--kpi-main:#16a34a;--kpi-soft:#ecfdf3;}
.integration-kpi-card.tone-warning{--kpi-main:#f97316;--kpi-soft:#fff7ed;}
.integration-kpi-card.tone-danger{--kpi-main:#e11d48;--kpi-soft:#fff1f2;}
.integration-kpi-card.tone-indigo{--kpi-main:#4f46e5;--kpi-soft:#eef2ff;}
.integration-kpi-card.tone-neutral{--kpi-main:#475467;--kpi-soft:#f2f4f7;}

.integration-kpi-card span,
.section-copy p,
.table-caption,
.chart-card p,
.detail-card p,
.detail-lot-card p,
.mini-row-card p{
    color:#64748b;
    font-size:11px;
    font-weight:700;
    line-height:1.45;
}

.integration-kpi-card strong{
    position:relative;
    z-index:1;
    color:var(--kpi-main,#2f2363);
    font-size:27px;
    line-height:1;
    font-weight:950;
    letter-spacing:-.04em;
}

.kpi-label-row{
    position:relative;
    z-index:1;
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:8px;
}

.kpi-label-row h3{
    color:var(--ink);
    font-size:11.5px;
    line-height:1.3;
    font-weight:950;
}

.kpi-icon{
    width:34px;
    height:34px;
    border-radius:14px;
    display:grid;
    place-items:center;
    font-size:14px;
    background:var(--kpi-soft,#f4f1ff);
    color:var(--kpi-main,#2f2363);
    box-shadow:0 12px 24px rgba(7,20,47,.06);
}

.integration-section-card{
    padding:14px;
    display:grid;
    gap:12px;
}

.section-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:10px;
    flex-wrap:wrap;
}

.section-copy h2,
.chart-card h3,
.detail-card h3{
    color:var(--ink);
    font-size:16px;
    font-weight:820;
    letter-spacing:-.02em;
}



.alerts-grid{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:12px;
}

.alert-card{
    position:relative;
    overflow:hidden;
    min-height:118px;
    padding:13px 14px;
    border:1px solid #e8edf5;
    border-radius:22px;
    background:linear-gradient(180deg,#ffffff,#fbfcff);
    box-shadow:0 14px 32px rgba(15,23,42,.05);
    display:grid;
    gap:7px;
    transition:transform .22s ease, box-shadow .22s ease, border-color .22s ease;
}

.alert-card:hover{
    transform:translateY(-2px);
    border-color:#dbe4ef;
    box-shadow:0 20px 42px rgba(15,23,42,.08);
}

.alert-card::after{
    content:"";
    position:absolute;
    right:-38px;
    bottom:-44px;
    width:118px;
    height:118px;
    border-radius:999px;
    background:var(--alert-soft,#f4f1ff);
    opacity:.92;
}

.alert-card.tone-danger{--alert-main:#e11d48;--alert-soft:#fff1f2;}
.alert-card.tone-warning{--alert-main:#f97316;--alert-soft:#fff7ed;}
.alert-card.tone-success{--alert-main:#16a34a;--alert-soft:#ecfdf3;}
.alert-card.tone-primary{--alert-main:#2f2363;--alert-soft:#f4f1ff;}
.alert-card.tone-indigo{--alert-main:#4f46e5;--alert-soft:#eef2ff;}
.alert-card.tone-neutral{--alert-main:#475467;--alert-soft:#f2f4f7;}

.alert-leading,
.alert-meta,
.alert-actions,
.alert-copy,
.alert-card p,
.alert-count{
    position:relative;
    z-index:1;
}

.alert-leading{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:10px;
}

.alert-copy{
    display:grid;
    gap:6px;
}

.alert-meta{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:wrap;
}

.alert-title{
    color:var(--ink);
    font-size:12px;
    line-height:1.25;
    font-weight:950;
}

.alert-count{
    color:var(--alert-main,#2f2363);
    font-size:25px;
    line-height:1;
    font-weight:950;
    letter-spacing:-.04em;
}

.alert-card p{
    margin:0;
    color:#475569;
    font-size:11.5px;
    line-height:1.45;
    font-weight:700;
}

.badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:24px;
    padding:0 9px;
    border-radius:999px;
    background:var(--alert-soft,#f4f1ff);
    color:var(--alert-main,#2f2363);
    font-size:10px;
    font-weight:950;
}

.alert-icon-btn{
    position:relative;
    z-index:1;
    width:34px;
    height:34px;
    border:0;
    border-radius:14px;
    display:grid;
    place-items:center;
    color:var(--alert-main,#2f2363);
    background:#fff;
    box-shadow:0 10px 24px rgba(15,23,42,.07);
    cursor:pointer;
}

.alert-icon-btn:hover{
    background:var(--alert-soft,#f4f1ff);
}

.alert-actions{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:8px;
    margin-top:1px;
}

.alert-actions .dashboard-btn{
    min-height:32px;
    padding:0 12px;
    border-radius:12px;
    font-size:11px;
    background:#fff;
    border:1px solid #dfe7f1;
    color:#344054;
}

.alert-actions .dashboard-btn:hover{
    background:var(--alert-main,#2f2363);
    color:#fff;
    border-color:transparent;
}

.telemetry-note{
    color:#64748b;
    font-size:11px;
    font-weight:650;
}

.integration-charts-grid{
    display:grid;
    grid-template-columns:repeat(12, minmax(0, 1fr));
    gap:10px;
}

.chart-card{
    padding:14px;
    display:grid;
    gap:10px;
}

.chart-card.wide{
    grid-column:span 8;
}

.chart-card.medium{
    grid-column:span 6;
}

.chart-card.compact{
    grid-column:span 4;
}

.chart-shell{
    position:relative;
    min-height:208px;
}

.chart-shell.compact{
    min-height:168px;
}

.comparison-table,
.critical-table,
.detail-table{
    width:100%;
    border-collapse:collapse;
}

.comparison-table th,
.critical-table th,
.detail-table th{
    padding:12px 10px;
    border-bottom:1px solid #e8eef4;
    text-align:left;
    color:#64748b;
    font-size:10px;
    font-weight:850;
    letter-spacing:.06em;
    text-transform:uppercase;
}

.comparison-table td,
.critical-table td,
.detail-table td{
    padding:10px 9px;
    border-bottom:1px solid #edf2f7;
    color:#334155;
    font-size:11px;
    font-weight:700;
    vertical-align:top;
}

.comparison-table td strong,
.critical-table td strong,
.detail-table td strong{
    color:var(--ink);
}

.table-wrap{
    overflow:auto;
}

.detail-grid{
    display:grid;
    grid-template-columns:repeat(12, minmax(0, 1fr));
    gap:10px;
}

.detail-card{
    padding:14px;
    display:grid;
    gap:12px;
}

.detail-card.main{
    grid-column:span 4;
}

.detail-card.lots{
    grid-column:span 5;
}

.detail-card.recent{
    grid-column:span 3;
}

.detail-card.full{
    grid-column:1 / -1;
}

.detail-card.accent{
    background:
        radial-gradient(circle at top right, rgba(255,122,47,.12), transparent 24%),
        radial-gradient(circle at 14% 18%, rgba(46,33,97,.08), transparent 30%),
        linear-gradient(135deg, rgba(250,248,255,.98), rgba(255,255,255,.98));
    border-color:rgba(226,232,240,.92);
}

.detail-card.accent h3,
.detail-card.accent p,
.detail-card.accent strong,
.detail-card.accent .telemetry-note{
    color:var(--ink);
}

.detail-card.accent p,
.detail-card.accent .telemetry-note{
    color:#64748b;
}

.detail-card.accent .hero-pill{
    background:#fff;
    border-color:#e2e8f0;
    color:#475569;
}

.detail-identity{
    display:grid;
    gap:8px;
}

.detail-identity strong{
    color:var(--ink);
    font-size:21px;
    font-weight:850;
    letter-spacing:-.03em;
}

.detail-card.accent .detail-identity strong{
    color:var(--ink);
}

.detail-info-grid,
.detail-lots-grid,
.mini-list{
    display:grid;
    gap:10px;
}

.detail-info-grid{
    grid-template-columns:repeat(2, minmax(0, 1fr));
}

.detail-info-item,
.mini-row-card{
    padding:11px;
    border:1px solid #edf2f7;
    border-radius:14px;
    background:#fbfcfe;
}

.detail-info-item span,
.mini-row-card span{
    display:block;
    color:#64748b;
    font-size:10px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.05em;
}

.detail-info-item strong,
.mini-row-card strong{
    display:block;
    margin-top:5px;
    color:var(--ink);
    font-size:12px;
    font-weight:800;
    line-height:1.35;
}

.detail-lots-grid{
    grid-template-columns:repeat(3, minmax(0, 1fr));
}

.detail-lot-card{
    padding:12px;
    border:1px solid #edf2f7;
    border-radius:14px;
    background:#fbfcfe;
    display:grid;
    gap:8px;
}

.detail-lot-card h4{
    color:var(--ink);
    font-size:13px;
    font-weight:800;
}

.detail-lot-stack{
    display:grid;
    gap:8px;
}

.detail-lot-row{
    display:grid;
    gap:3px;
    padding:10px;
    border-radius:12px;
    background:#fff;
    border:1px solid #edf2f7;
}

.detail-lot-row strong{
    color:var(--ink);
    font-size:12px;
    font-weight:800;
}

.split-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:10px;
}

.activity-feed{
    display:grid;
    gap:10px;
}

.activity-item{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:10px;
    padding:12px;
    border:1px solid #edf2f7;
    border-radius:14px;
    background:#fbfcfe;
}

.activity-item strong{
    color:var(--ink);
    font-size:13px;
    font-weight:800;
}

.activity-item small{
    color:#64748b;
    font-size:10px;
    font-weight:700;
}

.inline-link{
    color:var(--p);
    font-size:11px;
    font-weight:800;
    text-decoration:none;
}

.inline-link:hover{
    text-decoration:underline;
}

.empty-state{
    padding:16px;
    border:1px dashed #dbe4ef;
    border-radius:14px;
    background:#f8fafc;
    text-align:center;
    color:#64748b;
    font-size:11px;
    font-weight:700;
}

.alert-leading{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:10px;
}

.alert-copy{
    display:grid;
    gap:5px;
}

.alert-icon-btn{
    width:26px;
    height:26px;
    border:none;
    border-radius:9px;
    display:grid;
    place-items:center;
    font-size:12px;
    color:var(--ink);
    background:#fff;
    box-shadow:0 4px 10px rgba(15,23,42,.05);
    cursor:pointer;
}

.alert-icon-btn:hover{
    background:#f8fafc;
    transform:none;
}

.alert-actions .dashboard-btn{
    min-height:30px;
    padding:0 10px;
    border-radius:10px;
    font-size:11px;
}

.integration-alert-modal .integration-mini-panel{
    width:min(560px,94vw);
    border-radius:20px;
    box-shadow:0 22px 54px rgba(15,23,42,.16);
}

.integration-alert-modal .integration-mini-head{
    padding:16px 18px 14px;
}

.integration-alert-modal .integration-mini-head h3{
    font-size:18px;
}

.integration-alert-modal .integration-mini-head p{
    font-size:12px;
}

.integration-alert-modal .integration-mini-close{
    width:34px;
    height:34px;
    border-radius:11px;
    font-size:18px;
}

.integration-alert-modal .integration-mini-body{
    padding:16px 18px 18px;
}

.integration-alert-modal-body{
    display:grid;
    gap:10px;
}

/* ── Surcharge couleurs orange → violet pour modals pilotage ── */
.integration-switch-input:checked ~ .integration-switch-track,
.integration-switch-input:checked + .integration-switch-track{
    background:linear-gradient(135deg,#2e2161,#4f46e5) !important;
}
.integration-depot-tile:hover,
.integration-depot-tile:has(.integration-depot-input:checked){
    border-color:#4f46e5 !important;background:#f5f3ff !important;
}
.integration-depot-input:checked + .integration-depot-marker{
    border-color:#4f46e5 !important;background:#4f46e5 !important;
    box-shadow:0 0 0 4px rgba(79,70,229,.12) !important;
}
.integration-form-shell-simple .integration-toggle-card,.integration-toggle-card{
    background:#f5f3ff !important;border:1px solid #ddd6fe !important;
}
.integration-form-shell-simple .input-field:focus,
.integration-form-shell-simple .select-field:focus,
.integration-form-shell-simple .textarea-field:focus,
.integration-mini-modal .input-field:focus,
.integration-mini-modal .select-field:focus,
.integration-mini-modal .textarea-field:focus{
    border-color:#4f46e5 !important;box-shadow:0 0 0 4px rgba(79,70,229,.1) !important;
}
.integration-form-shell-simple input[type="file"].input-field::file-selector-button,
.integration-mini-modal input[type="file"].input-field::file-selector-button{
    background:linear-gradient(135deg,#2e2161,#4f46e5) !important;
}
.integration-form-actions-simple .action-btn.primary,
.integration-actions-buttons .action-btn.primary{
    background:linear-gradient(135deg,#2e2161,#4f46e5) !important;
    border-color:transparent !important;
    box-shadow:0 6px 16px rgba(46,33,97,.25) !important;
}
.integration-kicker,.integration-section-kicker,
.integration-inline-kicker,.integration-side-kicker{
    background:#ede9fe !important;color:#4f46e5 !important;
}

.integration-alert-list{
    display:grid;
    gap:8px;
}

.integration-alert-item{
    display:grid;
    gap:4px;
    padding:10px 12px;
    border:1px solid #edf2f7;
    border-radius:12px;
    background:#fbfcfe;
}

.integration-alert-item strong{
    color:var(--ink);
    font-size:12px;
    font-weight:800;
}

.integration-alert-item p{
    color:#64748b;
    font-size:11px;
    font-weight:650;
    line-height:1.45;
}

@media (max-width: 1280px){
    .integration-kpi-grid{grid-template-columns:repeat(3, minmax(0, 1fr))}
    .alerts-grid{grid-template-columns:repeat(2, minmax(0, 1fr))}
    .chart-card.wide{grid-column:span 12}
    .chart-card.medium{grid-column:span 6}
    .chart-card.compact{grid-column:span 6}
    .detail-card.main,
    .detail-card.lots,
    .detail-card.recent{grid-column:span 12}
}

@media (max-width: 980px){
    .integration-dashboard-hero{grid-template-columns:1fr}
    .hero-side{justify-items:start}
    .toolbar-grid{grid-template-columns:repeat(2, minmax(0, 1fr))}
    .integration-kpi-grid{grid-template-columns:repeat(2, minmax(0, 1fr))}
    .alerts-grid,
    .split-grid,
    .detail-info-grid,
    .detail-lots-grid{grid-template-columns:1fr}
    .chart-card.medium,
    .chart-card.compact{grid-column:span 12}
}

@media (max-width: 720px){
    .integration-command-center{gap:14px}
    .integration-dashboard-hero,
    .integration-toolbar-card,
    .integration-section-card,
    .chart-card,
    .detail-card{padding:16px}
    .toolbar-grid,
    .integration-kpi-grid{grid-template-columns:1fr}
    .toolbar-footer,
    .activity-item{display:grid}
}
</style>

<div class="integration-command-center" data-integration-pilotage>
    <section class="integration-dashboard-hero">
        <div class="hero-copy">
            <span class="hero-kicker">
                <i class="ti ti-layout-dashboard"></i>
                Centre de pilotage
            </span>
            <h1>{{ $title }}</h1>
            <p>{{ $subtitle }}</p>

            <div class="hero-badges">
                <span class="hero-pill"><i class="ti ti-building-store"></i> {{ $integrations->count() }} intégration(s) configurée(s)</span>
                <span class="hero-pill"><i class="ti ti-layers-intersect"></i> {{ $operationsSummary['total'] }} lot(s) suivis</span>
                <span class="hero-pill"><i class="ti ti-plug-connected"></i> {{ $integrations->where('status', 'active')->count() }} API actives</span>
            </div>
        </div>

        <div class="hero-side">
            <div class="hero-actions">
                <button type="button" class="dashboard-btn primary" data-open-integration-modal="create">
                    <i class="ti ti-plus"></i>
                    Nouvelle intégration
                </button>

                <a href="{{ route('admin.integrations.index') }}" class="dashboard-btn secondary">
                    <i class="ti ti-settings"></i>
                    Modules intégration
                </a>
            </div>

            @if($selectedIntegration)
                <div class="hero-meta">
                    <span class="hero-pill">
                        <i class="ti ti-filter"></i>
                        Filtre actif : {{ $selectedIntegration->name }}
                    </span>
                </div>
            @endif
        </div>
    </section>

    <form method="GET" class="integration-toolbar-card">
        <div class="toolbar-grid">
            <div class="toolbar-field">
                <label for="integration_id">Intégration</label>
                <select id="integration_id" name="integration_id">
                    <option value="">Toutes les intégrations</option>
                    @foreach($integrations as $integration)
                        <option value="{{ $integration->id }}" @selected(($filters['integration_id'] ?? null) === $integration->id)>
                            {{ $integration->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="toolbar-field">
                <label for="shipper_id">Expéditeur</label>
                <select id="shipper_id" name="shipper_id">
                    <option value="">Tous les expéditeurs</option>
                    @foreach($shippers as $shipper)
                        <option value="{{ $shipper->id }}" @selected(($filters['shipper_id'] ?? null) === $shipper->id)>
                            {{ $shipper->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="toolbar-field">
                <label for="city">Ville</label>
                <select id="city" name="city">
                    <option value="">Toutes les villes</option>
                    @foreach($cities as $city)
                        <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>

            <div class="toolbar-field">
                <label for="order_status">Statut livraison</label>
                <select id="order_status" name="order_status">
                    <option value="">Tous les statuts</option>
                    @foreach($orderStatusOptions as $status)
                        <option value="{{ $status }}" @selected(($filters['order_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>

            <div class="toolbar-field">
                <label for="payment_status">Statut paiement</label>
                <select id="payment_status" name="payment_status">
                    <option value="">Tous les paiements</option>
                    @foreach($paymentStatusOptions as $status)
                        <option value="{{ $status }}" @selected(($filters['payment_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>

            <div class="toolbar-field">
                <label for="date_from">Date début</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </div>

            <div class="toolbar-field">
                <label for="date_to">Date fin</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </div>

            <div class="toolbar-field">
                <label>Vue courante</label>
                <div class="hero-pill" style="min-height:40px;">
                    <i class="ti ti-chart-arcs-3"></i>
                    {{ $selectedIntegration ? $selectedIntegration->name : 'Multi-intégrations' }}
                </div>
            </div>
        </div>

        <div class="toolbar-footer">
            <div class="toolbar-note">
                Quand vous sélectionnez une intégration spécifique, toute la page se filtre automatiquement avec ses KPI, lots, graphiques, paiements et anomalies.
            </div>

            <div class="toolbar-actions">
                <button type="submit" class="dashboard-btn secondary">
                    <i class="ti ti-filter"></i>
                    Appliquer
                </button>

                <button type="submit" name="action" value="export" class="dashboard-btn secondary">
                    <i class="ti ti-file-export"></i>
                    Exporter
                </button>

                <button type="submit" name="action" value="sync" class="dashboard-btn secondary">
                    <i class="ti ti-refresh"></i>
                    Synchroniser
                </button>

                <a href="{{ route('admin.integrations.pilotage') }}" class="dashboard-btn soft">
                    <i class="ti ti-rotate-2"></i>
                    Réinitialiser
                </a>
            </div>
        </div>
    </form>

    <section class="integration-kpi-grid">
        @foreach($kpiCards as $card)
            <article class="integration-kpi-card {{ $badgeClass($card['tone']) }}">
                <div class="kpi-label-row">
                    <div>
                        <h3>{{ $card['label'] }}</h3>
                    </div>

                    <div class="kpi-icon">
                        <i class="{{ $card['icon'] }}"></i>
                    </div>
                </div>

                <strong>{{ $card['value'] }}</strong>
                <p>{{ $card['meta'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="integration-section-card">
        <div class="section-head">
            <div class="section-copy">
                <h2>Alertes & anomalies</h2>
                <p>Lecture priorisée des incidents qui ralentissent l'intégration, la livraison, les paiements partenaire et le traitement des retours.</p>
            </div>

            <span class="badge tone-neutral">Priorité lisibilité</span>
        </div>

        <div class="alerts-grid">
            @foreach($alerts as $alert)
                <article class="alert-card {{ $badgeClass($alert['priority_tone']) }}">
                    <div class="alert-leading">
                        <div class="alert-copy">
                            <div class="alert-meta">
                                <span class="badge {{ $badgeClass($alert['priority_tone']) }}">{{ $alert['priority'] }}</span>
                                <span class="inline-link">{{ $alert['count'] }} élément(s)</span>
                            </div>

                            <div class="alert-title">{{ $alert['title'] }}</div>
                        </div>

                        <button type="button"
                                class="alert-icon-btn"
                                data-open-integration-modal="{{ $alert['modal_id'] }}"
                                aria-label="Ouvrir {{ $alert['title'] }}">
                            <i class="{{ $alert['icon'] }}"></i>
                        </button>
                    </div>

                    <div>
                        <div class="alert-count">{{ number_format($alert['count'], 0, ',', ' ') }}</div>
                    </div>

                    <p>{{ $alert['description'] }}</p>

                    <div class="alert-actions">
                        <span class="telemetry-note">{{ number_format($alert['count'], 0, ',', ' ') }} élément(s)</span>
                        <button type="button" class="dashboard-btn soft" data-open-integration-modal="{{ $alert['modal_id'] }}">Voir</button>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="telemetry-note">{{ $telemetryNote }}</div>
    </section>

    <section class="integration-charts-grid">
        <article class="chart-card wide">
            <div class="section-copy">
                <h3>Évolution des commandes par jour</h3>
                <p>Volume intégré, livraisons concrétisées et paiements partenaire confirmés sur la période analysée.</p>
            </div>

            <div class="chart-shell">
                <canvas id="integrationOrdersTimelineChart"></canvas>
            </div>
        </article>

        <article class="chart-card compact">
            <div class="section-copy">
                <h3>Statut livraison</h3>
                <p>Répartition compacte du flux logistique.</p>
            </div>

            <div class="chart-shell compact">
                <canvas id="integrationDeliveryDonutChart"></canvas>
            </div>
        </article>

        <article class="chart-card medium">
            <div class="section-copy">
                <h3>Performance par ville</h3>
                <p>Livrées, en livraison et retours pour les villes les plus actives.</p>
            </div>

            <div class="chart-shell">
                <canvas id="integrationCitiesChart"></canvas>
            </div>
        </article>

        <article class="chart-card medium">
            <div class="section-copy">
                <h3>Comparaison entre intégrations</h3>
                <p>Lecture comparative des volumes, livraisons et retours par partenaire.</p>
            </div>

            <div class="chart-shell">
                <canvas id="integrationComparisonChart"></canvas>
            </div>
        </article>

        <article class="chart-card compact">
            <div class="section-copy">
                <h3>Statut paiement partenaire</h3>
                <p>Montants et commandes réellement confirmés côté intégration.</p>
            </div>

            <div class="chart-shell compact">
                <canvas id="integrationPaymentDonutChart"></canvas>
            </div>
        </article>
    </section>

    <section class="integration-section-card" id="comparison-board">
        <div class="section-head">
            <div class="section-copy">
                <h2>Tableau comparatif des intégrations</h2>
                
            </div>
        </div>

        <div class="table-wrap">
            <table class="comparison-table">
                <thead>
                    <tr>
                        <th>Intégration</th>
                        <th>Statut API</th>
                        <th>Total commandes</th>
                        <th>Livrées</th>
                        <th>En livraison</th>
                        <th>Retours</th>
                        <th>Paiements collectés</th>
                        <th>Taux livraison</th>
                        <th>Taux erreur</th>
                        <th>Dernière synchronisation</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($comparisonRows as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['integration_name'] }}</strong><br>
                                <span>{{ $row['short_name'] ?: '—' }}</span>
                            </td>
                            <td><span class="badge {{ $badgeClass($row['status_tone']) }}">{{ $row['status_label'] }}</span></td>
                            <td>{{ number_format($row['total_orders'], 0, ',', ' ') }}</td>
                            <td>{{ number_format($row['delivered_orders'], 0, ',', ' ') }}</td>
                            <td>{{ number_format($row['in_delivery_orders'], 0, ',', ' ') }}</td>
                            <td>{{ number_format($row['returned_orders'], 0, ',', ' ') }}</td>
                            <td>
                                <strong>{{ number_format($row['partner_paid_amount'], 2, ',', ' ') }} DT</strong><br>
                                <span>{{ number_format($row['partner_paid_orders'], 0, ',', ' ') }} commande(s)</span>
                            </td>
                            <td>{{ number_format($row['delivery_rate'], 1, ',', ' ') }}%</td>
                            <td>{{ number_format($row['error_rate'], 1, ',', ' ') }}%</td>
                            <td>
                                <strong>{{ $row['last_sync_label'] }}</strong><br>
                                <span>{{ number_format($row['stalled_lots'], 0, ',', ' ') }} lot(s) à surveiller</span>
                            </td>
                            <td>
                                <a href="{{ $row['view_url'] }}" class="dashboard-btn soft">Voir détail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="empty-state">Aucune intégration ne remonte de données sur le périmètre sélectionné.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

       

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
                        'types' => \App\Models\Integration::TYPES,
                        'depots' => \App\Models\Depot::query()->orderBy('name')->get(),
                        'cities' => \App\Models\Order::query()
                            ->whereNotNull('city')
                            ->distinct()
                            ->orderBy('city')
                            ->pluck('city'),
                        'cityOptions' => \App\Models\Order::query()
                            ->whereNotNull('city')
                            ->distinct()
                            ->orderBy('city')
                            ->pluck('city')
                            ->toArray(),
                        'selectedCities' => [],
                        'integrationUiMode' => 'simple-create',
                        'integrationUiContext' => 'mini-modal',
                        'integrationModalTarget' => 'create',
                    ])
                </form>
            </div>
        </div>
    </div>

    @foreach($alerts as $alert)
        <div class="integration-mini-modal integration-alert-modal" data-integration-modal="{{ $alert['modal_id'] }}">
            <div class="integration-mini-panel">
                <div class="integration-mini-head">
                    <div>
                        <h3>{{ $alert['title'] }}</h3>
                        <p>{{ $alert['description'] }}</p>
                    </div>

                    <button type="button" class="integration-mini-close" data-close-integration-modal>×</button>
                </div>

                <div class="integration-mini-body integration-alert-modal-body">
                    <div class="detail-meta">
                        <span class="badge {{ $badgeClass($alert['priority_tone']) }}">{{ $alert['priority'] }}</span>
                        <span class="hero-pill">{{ number_format($alert['count'], 0, ',', ' ') }} élément(s)</span>
                    </div>

                    <div class="integration-alert-list">
                        @forelse($alert['items'] as $item)
                            <div class="integration-alert-item">
                                <strong>{{ $item['title'] }}</strong>
                                <p>{{ $item['meta'] }}</p>
                                <p>{{ $item['extra'] }}</p>
                                @if(!empty($item['link']))
                                    <a href="{{ $item['link'] }}" class="inline-link">Ouvrir</a>
                                @endif
                            </div>
                        @empty
                            <div class="empty-state">{{ $alert['empty_message'] }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<script>
window.integrationPilotageData = @json($chartPayload);
</script>
@endsection
