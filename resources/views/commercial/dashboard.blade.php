@extends('layouts.commercial')
@section('title','Tableau de bord commercial')
@section('page-title','Tableau de bord')
@section('page-subtitle','Performance expéditeurs · Pick-up · Chiffre d\'affaires')

@push('styles')
<style>
:root{--cm:#6366f1;--cm2:#4f46e5;--cm3:#ede9fe}

/* ── Barre de période ──────────────────────────────────────────── */
.cm-period-bar{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;
    padding:14px 18px;display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;
    box-shadow:0 2px 10px rgba(0,0,0,.04)
}
.cm-period-shortcuts{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.cm-shortcut{
    min-height:34px;padding:0 12px;border-radius:9px;border:1px solid #e2e8f0;
    background:#f8fafc;font-size:12px;font-weight:800;color:#475569;
    cursor:pointer;display:inline-flex;align-items:center;gap:5px;
    text-decoration:none;transition:all .15s;white-space:nowrap
}
.cm-shortcut:hover,.cm-shortcut.active{
    background:var(--cm3);border-color:#c4b5fd;color:var(--cm2)
}
.cm-sep{width:1px;height:28px;background:#e2e8f0;flex-shrink:0}
.cm-field-row{display:flex;gap:8px;align-items:flex-end}
.cm-field label{font-size:11px;font-weight:800;color:#94a3b8;display:block;margin-bottom:4px}
.cm-input{
    height:38px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;
    font-size:13px;font-weight:700;color:#1e293b;background:#f8fafc;
    outline:none;font-family:inherit;box-sizing:border-box
}
.cm-input:focus{border-color:var(--cm);background:#fff;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
.cm-search-wrap{
    position:relative;display:flex;align-items:center;flex:1;min-width:180px
}
.cm-search-wrap i{position:absolute;left:11px;color:#94a3b8;font-size:15px;pointer-events:none}
.cm-search-input{
    width:100%;height:38px;padding:0 12px 0 34px;border:1px solid #e2e8f0;
    border-radius:10px;font-size:12px;font-weight:700;color:#1e293b;
    background:#f8fafc;outline:none;font-family:inherit
}
.cm-search-input:focus{border-color:var(--cm);background:#fff}
.cm-filter-btn{
    min-height:38px;padding:0 16px;border-radius:10px;border:none;
    background:var(--cm);color:#fff;font-size:12px;font-weight:800;
    cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px;
    white-space:nowrap
}
.cm-reset-btn{
    min-height:38px;padding:0 12px;border-radius:10px;border:1px solid #e2e8f0;
    background:#fff;color:#475569;font-size:12px;font-weight:800;
    cursor:pointer;display:flex;align-items:center;gap:5px;text-decoration:none
}
.cm-period-label{
    font-size:11px;font-weight:800;color:#94a3b8;
    padding:5px 10px;background:#f1f5f9;border-radius:8px;white-space:nowrap
}

/* ── Alertes ────────────────────────────────────────────────────── */
.cm-alerts{display:flex;gap:8px;flex-wrap:wrap}
.cm-alert{
    flex:1;min-width:200px;padding:10px 14px;border-radius:12px;
    display:flex;align-items:center;gap:10px;font-size:12px;font-weight:800;
    border:1px solid transparent
}
.cm-alert i{font-size:18px;flex-shrink:0}
.cm-alert a{margin-left:auto;font-size:11px;font-weight:900;text-decoration:none;
    padding:3px 10px;border-radius:7px;background:rgba(0,0,0,.08);flex-shrink:0}

/* ── KPI Row ─────────────────────────────────────────────────────── */
.cm-kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.cm-kpi{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;
    padding:18px 20px;display:flex;align-items:center;gap:16px;
    position:relative;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.04)
}
.cm-kpi:after{
    content:"";position:absolute;right:-20px;bottom:-20px;
    width:80px;height:80px;border-radius:50%;background:var(--kc-soft);opacity:.5
}
.cm-kpi-icon{
    width:48px;height:48px;border-radius:14px;display:grid;place-items:center;
    font-size:22px;background:var(--kc-soft);color:var(--kc);flex-shrink:0;z-index:1
}
.cm-kpi-body{z-index:1;min-width:0}
.cm-kpi-val{font-size:26px;font-weight:900;color:var(--kc);line-height:1;white-space:nowrap}
.cm-kpi-label{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:3px}
.cm-kpi-sub{font-size:11px;font-weight:700;color:#64748b;margin-top:3px}
.kc-indigo{--kc:#6366f1;--kc-soft:#eef2ff}
.kc-green{--kc:#16a34a;--kc-soft:#f0fdf4}
.kc-teal{--kc:#0d9488;--kc-soft:#ccfbf1}
.kc-blue{--kc:#2563eb;--kc-soft:#eff6ff}
.kc-orange{--kc:#ea580c;--kc-soft:#fff7ed}
.kc-red{--kc:#dc2626;--kc-soft:#fef2f2}
.kc-amber{--kc:#d97706;--kc-soft:#fffbeb}
.kc-violet{--kc:#7c3aed;--kc-soft:#f5f3ff}

/* ── Cards ──────────────────────────────────────────────────────── */
.cm-card{
    background:#fff;border:1px solid #e8edf5;border-radius:18px;
    overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.04)
}
.cm-card-head{
    padding:16px 20px;border-bottom:1px solid #f1f5f9;
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap
}
.cm-card-head h3{font-size:14px;font-weight:800;color:#1e293b;margin:0;display:flex;align-items:center;gap:7px}
.cm-card-head-right{display:flex;align-items:center;gap:8px}

/* ── Chart ──────────────────────────────────────────────────────── */
.cm-chart-wrap{padding:16px 20px 12px;height:180px;position:relative}

/* ── Table expéditeurs ─────────────────────────────────────────── */
.cm-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
.cm-table{width:100%;border-collapse:collapse;font-size:12px;min-width:820px}
.cm-table th{
    padding:10px 14px;text-align:left;font-size:10px;font-weight:900;
    text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;
    border-bottom:1px solid #f1f5f9;white-space:nowrap
}
.cm-table td{padding:12px 14px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.cm-table tr:last-child td{border-bottom:none}
.cm-table tr.cm-row:hover td{background:#f8f7ff;cursor:pointer}
.cm-name-cell strong{font-weight:800;color:#1e293b;font-size:13px}
.cm-name-cell .cm-email{font-size:10px;color:#94a3b8;font-weight:600}
.cm-name-cell .cm-city{font-size:10px;color:#94a3b8;font-weight:700;margin-top:1px}
.cm-taux{
    display:inline-flex;align-items:center;gap:4px;
    padding:3px 9px;border-radius:8px;font-size:11px;font-weight:900
}
.taux-ok{background:#f0fdf4;color:#16a34a}
.taux-warn{background:#fffbeb;color:#d97706}
.taux-bad{background:#fef2f2;color:#dc2626}
.cm-bar-wrap{position:relative;height:6px;background:#f1f5f9;border-radius:3px;width:80px}
.cm-bar{height:100%;border-radius:3px;transition:width .3s}
.cm-inactive-dot{
    display:inline-block;width:7px;height:7px;border-radius:50%;
    background:#dc2626;margin-right:4px;animation:blink 1.5s infinite
}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}
.cm-actions{display:flex;gap:5px}
.cm-action-btn{
    width:30px;height:30px;border-radius:8px;border:1px solid #e2e8f0;
    background:#f8fafc;color:#475569;display:grid;place-items:center;
    font-size:14px;cursor:pointer;text-decoration:none;transition:all .15s
}
.cm-action-btn:hover{background:var(--cm3);border-color:#c4b5fd;color:var(--cm2)}

/* ── Bottom row ─────────────────────────────────────────────────── */
.cm-bottom-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px}
.cm-stat-list{display:grid;gap:7px;padding:14px 16px}
.cm-stat-item{
    display:flex;align-items:center;justify-content:space-between;
    background:#f8fafc;border-radius:12px;padding:10px 14px;text-decoration:none;
    transition:background .15s
}
.cm-stat-item:hover{background:#f0eeff}
.cm-stat-name{font-size:12px;font-weight:800;color:#334155}
.cm-stat-sub{font-size:10px;color:#94a3b8;font-weight:600;margin-top:2px}
.cm-stat-badge{font-size:11px;font-weight:900;padding:3px 9px;border-radius:8px}
.cm-badge-warn{background:#fffbeb;color:#d97706}
.cm-badge-top{background:var(--cm3);color:var(--cm2)}
.cm-badge-ok{background:#f0fdf4;color:#16a34a}
.cm-badge-err{background:#fef2f2;color:#dc2626}

/* ── Funnel ─────────────────────────────────────────────────────── */
.cm-funnel{padding:16px 20px;display:grid;gap:8px}
.cm-funnel-step{
    border-radius:10px;padding:10px 14px;display:flex;
    align-items:center;justify-content:space-between;gap:8px;font-size:12px;font-weight:800
}

/* ── No data ────────────────────────────────────────────────────── */
.cm-empty{padding:40px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.cm-empty i{font-size:36px;display:block;margin-bottom:10px;opacity:.3}


/* ──────────────────────────────────────────────────────────────
   MOBILE COMMERCIAL — uniquement téléphone, PC inchangé
   Corrige : filtre, évolution pick-up, portefeuille, tableau performance
────────────────────────────────────────────────────────────── */
.cm-main-grid{display:grid;grid-template-columns:2fr 1fr;gap:14px}

@media(max-width:768px){
    html,body{max-width:100%;overflow-x:hidden!important}

    .cm-period-bar,
    .cm-kpi-row,
    .cm-main-grid,
    .cm-bottom-row,
    .cm-card,
    .cm-table-wrap{
        width:100%!important;
        max-width:100%!important;
        min-width:0!important;
        box-sizing:border-box!important;
    }

    /* Header des cartes */
    .cm-card{border-radius:16px!important;overflow:hidden!important}
    .cm-card-head{
        padding:12px 14px!important;
        align-items:flex-start!important;
        gap:8px!important;
    }
    .cm-card-head h3{
        font-size:14px!important;
        line-height:1.25!important;
        min-width:0!important;
        word-break:normal!important;
    }
    .cm-card-head h3 span{
        display:block!important;
        margin:6px 0 0 0!important;
        max-width:100%!important;
        font-size:11px!important;
        line-height:1.25!important;
        white-space:normal!important;
    }

    /* Filtres : plus de débordement */
    .cm-period-bar{
        display:grid!important;
        grid-template-columns:1fr!important;
        padding:14px!important;
        gap:14px!important;
        align-items:stretch!important;
    }
    .cm-period-bar > div{
        width:100%!important;
        max-width:100%!important;
        min-width:0!important;
    }
    .cm-sep{display:none!important}

    .cm-period-shortcuts{
        display:grid!important;
        grid-template-columns:repeat(2,minmax(0,1fr))!important;
        gap:8px!important;
        width:100%!important;
    }
    .cm-shortcut{
        width:100%!important;
        min-height:44px!important;
        padding:0 10px!important;
        justify-content:center!important;
        font-size:12px!important;
        text-align:center!important;
    }

    .cm-field-row{
        display:grid!important;
        grid-template-columns:1fr 1fr!important;
        gap:8px!important;
        width:100%!important;
        align-items:end!important;
    }
    .cm-field-row > div{
        width:100%!important;
        min-width:0!important;
    }
    .cm-field-row label,
    .cm-period-bar label{
        display:block!important;
        font-size:10px!important;
        font-weight:900!important;
        color:#94a3b8!important;
        margin:0 0 4px!important;
    }
    .cm-input{
        width:100%!important;
        max-width:100%!important;
        height:44px!important;
        font-size:12px!important;
    }
    .cm-field-row .cm-filter-btn{
        grid-column:1/3!important;
        width:100%!important;
        justify-content:center!important;
        min-height:44px!important;
    }

    .cm-search-wrap{
        width:100%!important;
        min-width:0!important;
        flex:1 1 auto!important;
    }
    .cm-search-input{
        height:46px!important;
        width:100%!important;
        font-size:13px!important;
    }
    .cm-period-bar > div:nth-last-child(2) > div:last-child{
        display:grid!important;
        grid-template-columns:minmax(0,1fr) 54px!important;
        gap:8px!important;
    }
    .cm-period-bar > div:nth-last-child(2) .cm-filter-btn{
        width:54px!important;
        min-width:54px!important;
        padding:0!important;
        justify-content:center!important;
    }
    .cm-period-label{
        width:100%!important;
        text-align:center!important;
        white-space:normal!important;
    }

    /* KPI : 2 colonnes propres */
    .cm-kpi-row{
        display:grid!important;
        grid-template-columns:repeat(2,minmax(0,1fr))!important;
        gap:10px!important;
    }
    .cm-kpi{
        padding:12px!important;
        gap:10px!important;
        min-width:0!important;
        align-items:center!important;
    }
    .cm-kpi-icon{
        width:40px!important;
        height:40px!important;
        min-width:40px!important;
        font-size:18px!important;
        border-radius:12px!important;
    }
    .cm-kpi-body{min-width:0!important;overflow:hidden!important}
    .cm-kpi-val{
        font-size:22px!important;
        line-height:1.05!important;
        white-space:nowrap!important;
        overflow:hidden!important;
        text-overflow:ellipsis!important;
    }
    .cm-kpi-label{
        font-size:9px!important;
        line-height:1.2!important;
    }
    .cm-kpi-sub{
        font-size:11px!important;
        line-height:1.25!important;
        white-space:normal!important;
    }

    /* Evolution + portefeuille : empilés sur téléphone */
    .cm-main-grid{
        display:grid!important;
        grid-template-columns:1fr!important;
        gap:12px!important;
    }
    .cm-chart-wrap{
        height:220px!important;
        padding:12px 12px 10px!important;
        overflow:hidden!important;
    }
    .cm-chart-wrap canvas{
        max-width:100%!important;
    }

    .cm-funnel{
        display:grid!important;
        grid-template-columns:1fr!important;
        gap:8px!important;
        padding:12px!important;
    }
    .cm-funnel-step{
        width:100%!important;
        min-width:0!important;
        display:flex!important;
        align-items:center!important;
        justify-content:space-between!important;
        gap:10px!important;
        padding:12px!important;
        font-size:12px!important;
        line-height:1.25!important;
    }
    .cm-funnel-step > div{
        flex:1 1 auto!important;
        min-width:0!important;
        display:flex!important;
        align-items:center!important;
        gap:8px!important;
    }
    .cm-funnel-step span{
        white-space:normal!important;
        word-break:normal!important;
        overflow-wrap:anywhere!important;
    }
    .cm-funnel-step strong{
        flex:0 0 auto!important;
        font-size:20px!important;
    }

    /* Tableau performance : vrai tableau compact avec scroll horizontal */
    .cm-table-wrap{
        overflow-x:auto!important;
        overflow-y:hidden!important;
        -webkit-overflow-scrolling:touch!important;
        border-top:1px solid #f1f5f9!important;
    }
    .cm-table-wrap::-webkit-scrollbar{height:6px}
    .cm-table-wrap::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:999px}

    .cm-table{
        width:auto!important;
        min-width:980px!important;
        table-layout:auto!important;
        border-collapse:collapse!important;
        font-size:10px!important;
    }
    .cm-table th{
        padding:8px 9px!important;
        font-size:9px!important;
        line-height:1.1!important;
        white-space:nowrap!important;
    }
    .cm-table td{
        padding:9px!important;
        font-size:10px!important;
        line-height:1.2!important;
        white-space:nowrap!important;
        vertical-align:middle!important;
    }
    .cm-table td:first-child,
    .cm-table th:first-child{
        width:42px!important;
        min-width:42px!important;
        text-align:center!important;
    }
    .cm-name-cell{
        width:190px!important;
        min-width:190px!important;
        max-width:190px!important;
        white-space:normal!important;
    }
    .cm-name-cell > div{
        min-width:0!important;
        width:100%!important;
    }
    .cm-name-cell > div > div:last-child{
        min-width:0!important;
        max-width:135px!important;
        overflow:hidden!important;
    }
    .cm-name-cell strong,
    .cm-name-cell .cm-email{
        display:block!important;
        max-width:135px!important;
        overflow:hidden!important;
        text-overflow:ellipsis!important;
        white-space:nowrap!important;
        word-break:normal!important;
    }
    .cm-name-cell strong{
        font-size:12px!important;
        line-height:1.15!important;
    }
    .cm-name-cell .cm-email{
        font-size:9px!important;
        margin-top:2px!important;
    }
    .cm-bar-wrap{
        width:70px!important;
        min-width:70px!important;
    }
    .cm-taux{
        font-size:10px!important;
        padding:3px 7px!important;
    }
    .cm-actions{
        display:flex!important;
        flex-wrap:nowrap!important;
        gap:4px!important;
    }
    .cm-action-btn{
        width:28px!important;
        height:28px!important;
        min-width:28px!important;
        font-size:13px!important;
    }

    /* Bottom cards */
    .cm-bottom-row{
        display:grid!important;
        grid-template-columns:1fr!important;
        gap:12px!important;
    }
    .cm-stat-list{padding:12px!important}
    .cm-stat-item{
        min-width:0!important;
        gap:8px!important;
        padding:10px!important;
    }
    .cm-stat-item > div:first-child{
        min-width:0!important;
        overflow:hidden!important;
    }
    .cm-stat-name{
        font-size:12px!important;
        overflow:hidden!important;
        text-overflow:ellipsis!important;
        white-space:nowrap!important;
    }
    .cm-stat-sub{
        font-size:10px!important;
        white-space:normal!important;
    }
}

@media(max-width:380px){
    .cm-period-shortcuts{grid-template-columns:1fr!important}
    .cm-kpi-row{grid-template-columns:1fr!important}
}


/* ── Responsive ─────────────────────────────────────────────────── */
@media(max-width:1100px){.cm-kpi-row{grid-template-columns:repeat(4,1fr)}}
@media(max-width:900px){
    .cm-kpi-row{grid-template-columns:repeat(2,1fr)}
    .cm-bottom-row{grid-template-columns:1fr}
}
@media(max-width:600px){
    .cm-kpi-row{grid-template-columns:1fr 1fr}
    .cm-kpi{padding:12px}
    .cm-kpi-val{font-size:clamp(16px,5vw,22px);white-space:nowrap}
    .cm-kpi-label{font-size:9px;word-break:break-word}
    .cm-kpi-icon{width:38px;height:38px;font-size:18px;border-radius:10px}
    .cm-period-bar{flex-direction:column;align-items:stretch}
    .cm-bottom-row{grid-template-columns:1fr}
    .cm-card{border-radius:12px}
    .cm-card-head{padding:10px 12px;flex-wrap:wrap;gap:6px}
    .cm-card-head h3{font-size:12px}
    .cm-stat-list{padding:10px 12px;gap:5px}
    .cm-stat-item{padding:8px 10px}
    .cm-stat-name{font-size:11px}
    .cm-funnel-step{padding:8px 10px;font-size:11px}
    .cm-field-row{flex-direction:column}
}
</style>
@endpush

@section('content')
@php
    $fmtN  = fn($v) => number_format((int)$v, 0, ',', ' ');
    $fmtC  = fn($v) => number_format((float)$v, 2, ',', ' ').' DT';
    $pct   = fn($v) => number_format((float)$v, 1).'%';
    $hasFilter = $filters['date_from'] || $filters['date_to'] || $filters['period'];

    // Label période actif
    $periodLabel = match($filters['period'] ?? '') {
        'today'      => 'Aujourd\'hui',
        'week'       => 'Cette semaine',
        'month'      => 'Ce mois',
        'last_month' => 'Mois dernier',
        'quarter'    => '3 derniers mois',
        'year'       => 'Cette année',
        default      => ($filters['date_from'] || $filters['date_to'])
            ? (($filters['date_from'] ?? '…').' → '.($filters['date_to'] ?? '…'))
            : 'Toutes les dates',
    };

    $totalActive  = \App\Models\User::whereIn('role',['expediteur','shipper'])->where('status','active')->count();
    $totalPending = \App\Models\User::whereIn('role',['expediteur','shipper'])->where('status','pending')->count();
    $totalInactive = $inactiveShippers->count();
@endphp

{{-- ── BARRE DES TÂCHES ─────────────────────────────────────────── --}}
@if($pendingRequests > 0 || $totalInactive > 0 || $retours > 0)
<div style="background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:10px 16px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;box-shadow:0 2px 8px rgba(0,0,0,.04)">
    <span style="font-size:11px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap;flex-shrink:0">
        <i class="ti ti-checklist" style="font-size:13px;color:#6366f1"></i> Mes tâches
    </span>
    <div style="width:1px;height:20px;background:#e2e8f0;flex-shrink:0"></div>
    @if($pendingRequests > 0)
        <a href="{{ route('commercial.requests') }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:9px;background:#fef2f2;border:1px solid #fecaca;color:#dc2626;font-size:12px;font-weight:800;text-decoration:none">
            <i class="ti ti-user-plus"></i>
            {{ $pendingRequests }} demande{{ $pendingRequests > 1 ? 's' : '' }} à valider
        </a>
    @endif
    @if($totalInactive > 0)
        <a href="{{ route('commercial.shippers', ['status' => 'active', 'inactive_30' => '1']) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:9px;background:#fffbeb;border:1px solid #fde68a;color:#d97706;font-size:12px;font-weight:800;text-decoration:none">
            <i class="ti ti-clock-pause"></i>
            {{ $totalInactive }} inactif{{ $totalInactive > 1 ? 's' : '' }} à relancer
        </a>
    @endif
    @if($retours > 0)
        <a href="{{ route('commercial.orders', ['status' => 'returns']) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:9px;background:#fef2f2;border:1px solid #fca5a5;color:#dc2626;font-size:12px;font-weight:800;text-decoration:none">
            <i class="ti ti-arrow-back-up"></i>
            {{ $retours }} retour{{ $retours > 1 ? 's' : '' }} à traiter
        </a>
    @endif
    @php $highReturnCount = $shippersData->filter(fn($s) => $s['alert_retour'])->count(); @endphp
    @if($highReturnCount > 0)
        <a href="{{ route('commercial.shippers') }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:9px;background:#fff7ed;border:1px solid #fed7aa;color:#ea580c;font-size:12px;font-weight:800;text-decoration:none">
            <i class="ti ti-alert-triangle"></i>
            {{ $highReturnCount }} expéditeur{{ $highReturnCount > 1 ? 's' : '' }} taux retour &gt; 25%
        </a>
    @endif
    <div style="margin-left:auto;font-size:11px;font-weight:700;color:#94a3b8">
        {{ now()->format('d/m/Y H:i') }}
    </div>
</div>
@endif

{{-- ── ALERTES COMMERCIALES ─────────────────────────────────────── --}}
@if(count($alertes) > 0)
<div class="cm-alerts">
    @foreach($alertes as $al)
        @php
            $alBg = match($al['type']) {
                'pending'  => '#fef2f2',
                'retour'   => '#fffbeb',
                'inactive' => '#f5f3ff',
                default    => '#f8fafc',
            };
            $alBorder = match($al['type']) {
                'pending'  => '#fecaca',
                'retour'   => '#fde68a',
                'inactive' => '#ddd6fe',
                default    => '#e2e8f0',
            };
            $alIcon = match($al['type']) {
                'pending'  => 'ti-user-plus',
                'retour'   => 'ti-alert-triangle',
                'inactive' => 'ti-clock-pause',
                default    => 'ti-info-circle',
            };
        @endphp
        <div class="cm-alert" style="background:{{ $alBg }};border-color:{{ $alBorder }};color:{{ $al['color'] }}">
            <i class="ti {{ $alIcon }}"></i>
            <span>{{ $al['msg'] }}</span>
            <a href="{{ $al['url'] }}" style="color:{{ $al['color'] }}">Voir →</a>
        </div>
    @endforeach
</div>
@endif

{{-- ── BARRE DE FILTRES COMPACTE — tout sur une ligne ─────────────── --}}
<style>
/* Barre filtre mono-ligne */
.cm-filterbar{
    background:#fff;border:1px solid #e8edf5;border-radius:14px;
    padding:10px 14px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;
    box-shadow:0 2px 8px rgba(0,0,0,.04);
}
.cm-filterbar-sep{width:1px;height:24px;background:#e2e8f0;flex-shrink:0;margin:0 2px}
.cm-sc{
    min-height:32px;padding:0 10px;border-radius:8px;border:1px solid #e2e8f0;
    background:#f8fafc;font-size:11px;font-weight:800;color:#475569;
    cursor:pointer;display:inline-flex;align-items:center;gap:4px;
    text-decoration:none;transition:all .12s;white-space:nowrap
}
.cm-sc:hover,.cm-sc.active{background:#ede9fe;border-color:#c4b5fd;color:#4f46e5}
.cm-sc.reset{color:#dc2626;border-color:#fca5a5;background:#fff}
.cm-sc.reset:hover{background:#fef2f2}
.cm-date-in{
    height:32px;padding:0 10px;border:1px solid #e2e8f0;border-radius:8px;
    font-size:12px;font-weight:700;color:#1e293b;background:#f8fafc;
    outline:none;font-family:inherit;min-width:140px;
}
.cm-date-in:focus{border-color:#6366f1;background:#fff;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
.cm-date-label{font-size:10px;font-weight:900;color:#94a3b8;white-space:nowrap;flex-shrink:0}
.cm-srch-wrap{position:relative;display:flex;align-items:center;min-width:180px;flex:1 1 180px;max-width:260px}
.cm-srch-wrap i{position:absolute;left:10px;color:#94a3b8;font-size:14px;pointer-events:none}
.cm-srch-in{
    width:100%;height:32px;padding:0 10px 0 30px;border:1px solid #e2e8f0;
    border-radius:8px;font-size:12px;font-weight:700;color:#1e293b;
    background:#f8fafc;outline:none;font-family:inherit
}
.cm-srch-in:focus{border-color:#6366f1;background:#fff}
.cm-apply-btn{
    min-height:32px;padding:0 14px;border-radius:8px;border:none;
    background:#6366f1;color:#fff;font-size:11px;font-weight:800;
    cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:5px;
    white-space:nowrap;flex-shrink:0
}
.cm-apply-btn:hover{background:#4f46e5}
.cm-active-tag{
    display:inline-flex;align-items:center;gap:5px;
    padding:3px 10px;border-radius:8px;background:#ede9fe;
    color:#4f46e5;font-size:10px;font-weight:800;white-space:nowrap;flex-shrink:0
}
@media(max-width:768px){
    .cm-filterbar{gap:6px;padding:10px}
    .cm-filterbar-sep{display:none}
    .cm-srch-wrap{max-width:none;flex:1 1 100%}
    .cm-date-in{min-width:0;flex:1}
}
</style>

<form method="GET" action="{{ route('commercial.dashboard') }}" class="cm-filterbar" id="filterForm">

    {{-- Raccourcis période rapide — tous sur la même ligne --}}
    @foreach([
        'today'      => 'Auj.',
        'week'       => 'Semaine',
        'month'      => 'Mois',
        'last_month' => 'Mois préc.',
        'quarter'    => '3 mois',
        'year'       => 'Année',
    ] as $key => $label)
        <a href="{{ route('commercial.dashboard', array_merge(request()->except(['period','date_from','date_to','page']), ['period' => $key])) }}"
           class="cm-sc {{ ($filters['period'] ?? '') === $key ? 'active' : '' }}">
            {{ $label }}
        </a>
    @endforeach

    <div class="cm-filterbar-sep"></div>

    {{-- Dates personnalisées --}}
    <span class="cm-date-label">Du</span>
    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="cm-date-in">
    <span class="cm-date-label">Au</span>
    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="cm-date-in">

    <div class="cm-filterbar-sep"></div>

    {{-- Recherche --}}
    <div class="cm-srch-wrap">
        <i class="ti ti-search"></i>
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
               class="cm-srch-in" placeholder="Nom, email, ville...">
    </div>

    <button type="submit" class="cm-apply-btn">
        <i class="ti ti-filter"></i> Appliquer
    </button>

    @if($hasFilter || ($filters['q'] ?? ''))
        <a href="{{ route('commercial.dashboard') }}" class="cm-sc reset">
            <i class="ti ti-x"></i> Effacer
        </a>
        <span class="cm-active-tag">
            <i class="ti ti-calendar-check" style="font-size:11px"></i>
            {{ $periodLabel }}
        </span>
    @endif

</form>

{{-- ── KPIs filtrés par la période — 2 lignes de 4 blocs cliquables ──────────── --}}
<style>
.cm-kpi-row2{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:12px}
.cm-kpi{text-decoration:none;transition:transform .15s,box-shadow .15s;cursor:pointer}
.cm-kpi:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,0,0,.1);border-color:var(--kc)}
.cm-kpi-label-sub{display:flex;align-items:center;justify-content:space-between;margin-top:6px}
.cm-kpi-sub-badge{font-size:10px;font-weight:800;padding:2px 8px;border-radius:6px;background:var(--kc-soft);color:var(--kc)}
@media(max-width:900px){.cm-kpi-row2{grid-template-columns:repeat(2,1fr)}}
@media(max-width:480px){.cm-kpi-row2{grid-template-columns:1fr}}
</style>

{{-- Ligne 1 : métriques opérationnelles (Total · En attente · En cours · Livrés) --}}
<div class="cm-kpi-row2">
    <a href="{{ route('commercial.orders', array_merge(request()->only(['date_from','date_to']), ['status'=>'all'])) }}" class="cm-kpi kc-indigo" style="text-decoration:none">
        <div class="cm-kpi-icon"><i class="ti ti-packages"></i></div>
        <div class="cm-kpi-body">
            <div class="cm-kpi-val">{{ $fmtN($totalPickup) }}</div>
            <div class="cm-kpi-label">Total Pick-up</div>
            <div class="cm-kpi-label-sub">
                <span class="cm-kpi-sub">{{ $periodLabel }}</span>
                <span class="cm-kpi-sub-badge">Voir →</span>
            </div>
        </div>
    </a>

    <a href="{{ route('commercial.orders', array_merge(request()->only(['date_from','date_to']), ['status'=>'pending'])) }}" class="cm-kpi kc-amber" style="text-decoration:none">
        <div class="cm-kpi-icon"><i class="ti ti-clock-hour-4"></i></div>
        <div class="cm-kpi-body">
            <div class="cm-kpi-val">{{ $fmtN($enAttente) }}</div>
            <div class="cm-kpi-label">En attente</div>
            <div class="cm-kpi-label-sub">
                <span class="cm-kpi-sub">{{ $fmtN($enCoursDep) }} au dépôt</span>
                <span class="cm-kpi-sub-badge">Voir →</span>
            </div>
        </div>
    </a>

    <a href="{{ route('commercial.orders', array_merge(request()->only(['date_from','date_to']), ['status'=>'depot'])) }}" class="cm-kpi kc-blue" style="text-decoration:none">
        <div class="cm-kpi-icon"><i class="ti ti-motorbike"></i></div>
        <div class="cm-kpi-body">
            <div class="cm-kpi-val">{{ $fmtN($enCoursDep) }}</div>
            <div class="cm-kpi-label">En cours / Dépôt</div>
            <div class="cm-kpi-label-sub">
                <span class="cm-kpi-sub">Transit actif</span>
                <span class="cm-kpi-sub-badge">Voir →</span>
            </div>
        </div>
    </a>

    <a href="{{ route('commercial.orders', array_merge(request()->only(['date_from','date_to']), ['status'=>'delivered'])) }}" class="cm-kpi kc-green" style="text-decoration:none">
        <div class="cm-kpi-icon"><i class="ti ti-circle-check"></i></div>
        <div class="cm-kpi-body">
            <div class="cm-kpi-val">{{ $fmtN($livre) }}</div>
            <div class="cm-kpi-label">Livrés</div>
            <div class="cm-kpi-label-sub">
                <span class="cm-kpi-sub">Taux : {{ $pct($tauxLivraison) }}</span>
                <span class="cm-kpi-sub-badge">Voir →</span>
            </div>
        </div>
    </a>
</div>

{{-- Ligne 2 : métriques performance (Retours · CA · Taux · Expéditeurs · Demandes) --}}
<div class="cm-kpi-row2">
    <a href="{{ route('commercial.orders', array_merge(request()->only(['date_from','date_to']), ['status'=>'returns'])) }}" class="cm-kpi kc-red" style="text-decoration:none">
        <div class="cm-kpi-icon"><i class="ti ti-arrow-back-up"></i></div>
        <div class="cm-kpi-body">
            <div class="cm-kpi-val">{{ $fmtN($retours) }}</div>
            <div class="cm-kpi-label">Retours</div>
            <div class="cm-kpi-label-sub">
                <span class="cm-kpi-sub">Taux : {{ $pct($tauxRetour) }}</span>
                <span class="cm-kpi-sub-badge">Voir →</span>
            </div>
        </div>
    </a>

    <a href="{{ route('commercial.payments') }}" class="cm-kpi kc-teal" style="text-decoration:none">
        <div class="cm-kpi-icon"><i class="ti ti-currency-dollar"></i></div>
        <div class="cm-kpi-body">
            <div class="cm-kpi-val" style="font-size:16px">{{ $fmtC($caTotal) }}</div>
            <div class="cm-kpi-label">CA Collecté (COD)</div>
            <div class="cm-kpi-label-sub">
                <span class="cm-kpi-sub">Colis livrés uniquement</span>
                <span class="cm-kpi-sub-badge">Voir →</span>
            </div>
        </div>
    </a>

    <a href="{{ route('commercial.orders', array_merge(request()->only(['date_from','date_to']), ['status'=>'delivered'])) }}" class="cm-kpi kc-violet" style="text-decoration:none">
        <div class="cm-kpi-icon"><i class="ti ti-chart-pie"></i></div>
        <div class="cm-kpi-body">
            <div class="cm-kpi-val">{{ $pct($tauxLivraison) }}</div>
            <div class="cm-kpi-label">Taux livraison</div>
            <div class="cm-kpi-label-sub">
                <span class="cm-kpi-sub" style="color:{{ $tauxLivraison >= 80 ? '#16a34a' : ($tauxLivraison >= 60 ? '#d97706' : '#dc2626') }}">
                    {{ $tauxLivraison >= 80 ? 'Objectif atteint ✓' : ($tauxLivraison >= 60 ? 'En progression' : 'En dessous de 80%') }}
                </span>
                <span class="cm-kpi-sub-badge">Voir →</span>
            </div>
        </div>
    </a>

    <a href="{{ route('commercial.requests') }}" class="cm-kpi kc-orange" style="text-decoration:none">
        <div class="cm-kpi-icon"><i class="ti ti-user-plus"></i></div>
        <div class="cm-kpi-body">
            <div class="cm-kpi-val" style="display:flex;align-items:baseline;gap:8px">
                {{ $pendingRequests }}
                @if($pendingRequests > 0)
                    <span style="font-size:11px;font-weight:800;background:#fef9c3;color:#b45309;padding:2px 7px;border-radius:6px;margin-left:4px">Nouveau</span>
                @endif
            </div>
            <div class="cm-kpi-label">Demandes en attente</div>
            <div class="cm-kpi-label-sub">
                <span class="cm-kpi-sub">{{ $totalActive }} actifs · +{{ $newShippersMonth }} ce mois</span>
                <span class="cm-kpi-sub-badge" style="background:#fff7ed;color:#ea580c">Traiter →</span>
            </div>
        </div>
    </a>
</div>

{{-- ── GRAPHIQUE ÉVOLUTION + FUNNEL ─────────────────────────────── --}}
<div class="cm-main-grid">

    {{-- Graphique pick-up hebdomadaire --}}
    <div class="cm-card">
        <div class="cm-card-head">
            <h3><i class="ti ti-chart-line" style="color:var(--cm)"></i> Évolution pick-up (8 semaines)</h3>
            <span style="font-size:11px;font-weight:700;color:#94a3b8">Toutes origines confondues</span>
        </div>
        <div class="cm-chart-wrap">
            <canvas id="cmWeeklyChart"></canvas>
        </div>
    </div>

    {{-- Funnel commercial --}}
    <div class="cm-card">
        <div class="cm-card-head">
            <h3><i class="ti ti-filter" style="color:#6366f1"></i> Portefeuille expéditeurs</h3>
        </div>
        <div class="cm-funnel">
            <a href="{{ route('commercial.shippers', ['status' => 'active']) }}" class="cm-funnel-step" style="background:#eef2ff;color:#3730a3;text-decoration:none;cursor:pointer">
                <div style="display:flex;align-items:center;gap:8px">
                    <i class="ti ti-users"></i>
                    <span>Total actifs</span>
                </div>
                <strong style="font-size:18px">{{ $totalActive }}</strong>
            </a>
            <a href="{{ route('commercial.shippers', ['status' => 'active']) }}" class="cm-funnel-step" style="background:#f0fdf4;color:#166534;text-decoration:none;cursor:pointer">
                <div style="display:flex;align-items:center;gap:8px">
                    <i class="ti ti-activity"></i>
                    <span>Actifs récents (30j)</span>
                </div>
                <strong style="font-size:18px">{{ $totalActive - $totalInactive }}</strong>
            </a>
            @if($totalInactive > 0)
            <a href="{{ route('commercial.shippers', ['status' => 'active', 'inactive_30' => '1']) }}" class="cm-funnel-step" style="background:#fffbeb;color:#78350f;text-decoration:none;cursor:pointer">
                <div style="display:flex;align-items:center;gap:8px">
                    <i class="ti ti-clock-pause"></i>
                    <span>Inactifs (30j+)</span>
                </div>
                <strong style="font-size:18px">{{ $totalInactive }}</strong>
            </a>
            @endif
            <a href="{{ route('commercial.shippers', ['status' => 'pending']) }}" class="cm-funnel-step" style="background:#fef2f2;color:#7f1d1d;text-decoration:none;cursor:pointer">
                <div style="display:flex;align-items:center;gap:8px">
                    <i class="ti ti-user-plus"></i>
                    <span>En attente</span>
                </div>
                <strong style="font-size:18px">{{ $totalPending }}</strong>
            </a>
            <a href="{{ route('commercial.shippers', ['status' => 'active']) }}" class="cm-funnel-step" style="background:#f1f5f9;color:#475569;text-decoration:none;cursor:pointer">
                <div style="display:flex;align-items:center;gap:8px">
                    <i class="ti ti-user-plus"></i>
                    <span>Nouveaux ce mois</span>
                </div>
                <strong style="font-size:18px;color:#16a34a">+{{ $newShippersMonth }}</strong>
            </a>
        </div>
    </div>
</div>

{{-- ── TABLE EXPÉDITEURS ENRICHIE ───────────────────────────────── --}}
<div class="cm-card">
    <div class="cm-card-head">
        <h3>
            <i class="ti ti-building-store" style="color:var(--cm)"></i>
            Performance expéditeurs
            <span style="font-size:11px;font-weight:700;color:#94a3b8;font-weight:600;background:#f1f5f9;padding:2px 8px;border-radius:6px;margin-left:4px">
                {{ $shippersData->count() }} résultat(s) · {{ $periodLabel }}
            </span>
        </h3>
        <div class="cm-card-head-right">
            <a href="{{ route('commercial.shippers') }}"
               style="font-size:12px;font-weight:800;color:var(--cm);text-decoration:none;display:flex;align-items:center;gap:4px">
                <i class="ti ti-settings"></i> Gérer →
            </a>
        </div>
    </div>

    @if($shippersData->isNotEmpty())
    <div class="cm-table-wrap">
        <table class="cm-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Expéditeur</th>
                    <th>Ville</th>
                    <th>Total</th>
                    <th>Livrés</th>
                    <th>En cours</th>
                    <th>Retours</th>
                    <th>
                        <span title="Taux de livraison (Livré / Total)">Taux liv.</span>
                    </th>
                    <th>
                        <span title="Taux de retour (Retours / Total)">Taux ret.</span>
                    </th>
                    <th>CA (DT)</th>
                    <th>Dernière activité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($shippersData as $i => $s)
                    @php
                        $tauxLivCls = $s['taux_livraison'] >= 80 ? 'taux-ok' : ($s['taux_livraison'] >= 60 ? 'taux-warn' : 'taux-bad');
                        $tauxRetCls = $s['taux_retour'] <= 10 ? 'taux-ok' : ($s['taux_retour'] <= 25 ? 'taux-warn' : 'taux-bad');
                        $isInactive = $s['is_inactive'];
                    @endphp
                    <tr class="cm-row" onclick="window.location='{{ route('commercial.shippers.show', $s['id']) }}'">
                        {{-- Rang --}}
                        <td style="color:#94a3b8;font-size:11px;font-weight:800">
                            @if($i === 0) 🥇 @elseif($i === 1) 🥈 @elseif($i === 2) 🥉 @else {{ $i + 1 }} @endif
                        </td>
                        {{-- Nom --}}
                        <td class="cm-name-cell">
                            <div style="display:flex;align-items:center;gap:8px">
                                <div style="width:32px;height:32px;border-radius:10px;background:#eef2ff;display:grid;place-items:center;font-size:13px;font-weight:900;color:#4f46e5;flex-shrink:0">
                                    {{ mb_strtoupper(mb_substr($s['name'], 0, 1)) }}
                                </div>
                                <div>
                                    <strong>
                                        @if($isInactive)<span class="cm-inactive-dot"></span>@endif
                                        {{ $s['name'] }}
                                    </strong>
                                    <div class="cm-email">{{ $s['email'] }}</div>
                                </div>
                            </div>
                        </td>
                        {{-- Ville --}}
                        <td>
                            <span style="color:#64748b;font-weight:700">{{ $s['city'] ?: '—' }}</span>
                        </td>
                        {{-- Total --}}
                        <td>
                            <strong style="font-size:15px;color:#2e2161">{{ $s['total'] }}</strong>
                            @if($s['total'] > 0)
                                <div class="cm-bar-wrap" style="margin-top:4px">
                                    <div class="cm-bar" style="width:{{ min(100, $s['taux_livraison']) }}%;background:#6366f1"></div>
                                </div>
                            @endif
                        </td>
                        {{-- Livrés --}}
                        <td>
                            <span style="font-weight:800;color:#16a34a;font-size:14px">{{ $s['livre'] }}</span>
                        </td>
                        {{-- En cours --}}
                        <td>
                            <span style="font-weight:700;color:#d97706">{{ $s['en_cours'] }}</span>
                        </td>
                        {{-- Retours --}}
                        <td>
                            <span style="font-weight:800;color:#dc2626;font-size:13px">{{ $s['retours'] }}</span>
                        </td>
                        {{-- Taux livraison --}}
                        <td>
                            <span class="cm-taux {{ $tauxLivCls }}">{{ $s['taux_livraison'] }}%</span>
                        </td>
                        {{-- Taux retour --}}
                        <td>
                            <span class="cm-taux {{ $tauxRetCls }}">{{ $s['taux_retour'] }}%</span>
                        </td>
                        {{-- CA --}}
                        <td>
                            <strong style="font-size:13px;color:#0d9488">{{ number_format($s['ca'], 0, ',', ' ') }}</strong>
                            @if($s['ca'] > 0)<div style="font-size:9px;color:#94a3b8;font-weight:700">DT COD</div>@endif
                        </td>
                        {{-- Activité --}}
                        <td style="font-size:11px;font-weight:700;color:{{ $isInactive ? '#dc2626' : '#94a3b8' }}">
                            {{ $s['last_activity'] }}
                        </td>
                        {{-- Actions --}}
                        <td onclick="event.stopPropagation()">
                            <div class="cm-actions">
                                <a href="{{ route('commercial.shippers.show', $s['id']) }}"
                                   class="cm-action-btn" title="Voir le profil">
                                    <i class="ti ti-eye"></i>
                                </a>
                                @if($s['phone'])
                                    <a href="tel:{{ $s['phone'] }}" class="cm-action-btn" title="Appeler {{ $s['phone'] }}">
                                        <i class="ti ti-phone"></i>
                                    </a>
                                @endif
                                <a href="mailto:{{ $s['email'] }}" class="cm-action-btn" title="Envoyer un email">
                                    <i class="ti ti-mail"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
        <div class="cm-empty">
            <i class="ti ti-building-store"></i>
            {{ ($filters['q'] ?? '') ? 'Aucun résultat pour "'.$filters['q'].'"' : 'Aucun expéditeur actif pour cette période' }}
        </div>
    @endif
</div>

{{-- ── BOTTOM ROW : Top 5 · Inactifs · Alertes retour ─────────── --}}
<div class="cm-bottom-row">

    {{-- Top 5 expéditeurs --}}
    <div class="cm-card">
        <div class="cm-card-head">
            <h3><i class="ti ti-trophy" style="color:#d97706"></i> Top 5 expéditeurs</h3>
            <span style="font-size:11px;color:#94a3b8;font-weight:700">Par volume · {{ $periodLabel }}</span>
        </div>
        @if($topShippers->isNotEmpty())
            <div class="cm-stat-list">
                @foreach($topShippers as $i => $s)
                    @php $medal = ['🥇','🥈','🥉','4','5'][$i] ?? ($i+1); @endphp
                    <a href="{{ route('commercial.shippers.show', $s['id']) }}" class="cm-stat-item" style="text-decoration:none">
                        <div style="display:flex;align-items:center;gap:10px">
                            <div style="width:28px;height:28px;border-radius:8px;background:#f1f5f9;display:grid;place-items:center;font-size:13px;font-weight:900;flex-shrink:0">
                                {{ $medal }}
                            </div>
                            <div>
                                <div class="cm-stat-name">{{ $s['name'] }}</div>
                                <div class="cm-stat-sub">{{ $s['livre'] }} livrés · {{ $s['taux_livraison'] }}% taux</div>
                            </div>
                        </div>
                        <div style="text-align:right">
                            <span class="cm-stat-badge cm-badge-top">{{ $s['total'] }} colis</span>
                            @if($s['ca'] > 0)
                                <div style="font-size:10px;color:#0d9488;font-weight:800;margin-top:2px">{{ number_format($s['ca'],0,',','') }} DT</div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="cm-empty">Aucune donnée</div>
        @endif
    </div>

    {{-- Expéditeurs inactifs — masqué si 0 --}}
    @if($inactiveShippers->isNotEmpty())
    <div class="cm-card">
        <div class="cm-card-head">
            <h3><i class="ti ti-clock-pause" style="color:#d97706"></i> Inactifs (30j+)</h3>
            <a href="{{ route('commercial.shippers', ['status' => 'active', 'inactive_30' => '1']) }}"
               style="font-size:12px;font-weight:800;background:#fffbeb;color:#d97706;padding:2px 8px;border-radius:8px;text-decoration:none">
                {{ $inactiveShippers->count() }} → Voir
            </a>
        </div>
        <div class="cm-stat-list">
            @foreach($inactiveShippers->take(7) as $s)
                <a href="{{ route('commercial.shippers.show', $s->id) }}" class="cm-stat-item" style="text-decoration:none">
                    <div>
                        <div class="cm-stat-name">{{ $s->name }}</div>
                        <div class="cm-stat-sub">
                            {{ $s->last_shipper_activity_at
                                ? 'Dernier : '.$s->last_shipper_activity_at->format('d/m/Y')
                                : 'Jamais actif' }}
                        </div>
                    </div>
                    <span class="cm-stat-badge cm-badge-warn">Relancer</span>
                </a>
            @endforeach
            @if($inactiveShippers->count() > 7)
                <a href="{{ route('commercial.shippers', ['status' => 'active', 'inactive_30' => '1']) }}"
                   style="text-align:center;padding:6px;font-size:11px;font-weight:800;color:#94a3b8;display:block;text-decoration:none">
                    + {{ $inactiveShippers->count() - 7 }} autres →
                </a>
            @endif
        </div>
    </div>
    @endif

    {{-- Expéditeurs à haut taux de retour --}}
    <div class="cm-card">
        <div class="cm-card-head">
            <h3><i class="ti ti-alert-triangle" style="color:#dc2626"></i> Taux retour &gt; 25%</h3>
            @php $highReturnList = $shippersData->filter(fn($s) => $s['alert_retour']); @endphp
            <span style="font-size:12px;font-weight:800;background:#fef2f2;color:#dc2626;padding:2px 8px;border-radius:8px">{{ $highReturnList->count() }}</span>
        </div>
        @if($highReturnList->isNotEmpty())
            <div class="cm-stat-list">
                @foreach($highReturnList->take(7) as $s)
                    <a href="{{ route('commercial.shippers.show', $s['id']) }}" class="cm-stat-item" style="text-decoration:none">
                        <div>
                            <div class="cm-stat-name">{{ $s['name'] }}</div>
                            <div class="cm-stat-sub">{{ $s['total'] }} colis · {{ $s['retours'] }} retours</div>
                        </div>
                        <span class="cm-stat-badge cm-badge-err">{{ $s['taux_retour'] }}%</span>
                    </a>
                @endforeach
                @if($highReturnList->count() > 7)
                    <div style="text-align:center;padding:6px;font-size:11px;font-weight:800;color:#94a3b8">
                        + {{ $highReturnList->count() - 7 }} autres
                    </div>
                @endif
            </div>
        @else
            <div class="cm-empty">
                <i class="ti ti-circle-check"></i>
                <p>Aucun taux élevé</p>
            </div>
        @endif
    </div>
</div>

@endsection

@push('scripts')
<script>
// ── Graphique évolution pick-up ─────────────────────────────────
(function() {
    const ctx = document.getElementById('cmWeeklyChart');
    if (!ctx || typeof Chart === 'undefined') return;

    const labels = @json($weeklyLabels);
    const data   = @json($weeklyCounts);
    const max    = Math.max(...data, 1);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Pick-up',
                data,
                backgroundColor: data.map(v => {
                    const ratio = v / max;
                    return ratio > 0.7 ? 'rgba(99,102,241,.85)' :
                           ratio > 0.4 ? 'rgba(99,102,241,.55)' :
                                         'rgba(99,102,241,.3)';
                }),
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e1545',
                    padding: 10,
                    callbacks: {
                        label: ctx => ' ' + ctx.parsed.y + ' colis'
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10, weight: '700' }, color: '#94a3b8' }
                },
                y: {
                    grid: { color: '#f1f5f9' },
                    ticks: { font: { size: 10 }, color: '#94a3b8', precision: 0 },
                    beginAtZero: true
                }
            }
        }
    });
})();
</script>
@endpush
