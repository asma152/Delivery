@extends('layouts.admin')

@section('title', 'Commandes')

@php
    $shipperPayload = $shippers->map(fn ($shipper) => [
        'id' => $shipper->id,
        'name' => $shipper->name,
        'email' => $shipper->email,
        'phone' => $shipper->phone,
        'delivered_rate' => (float) $shipper->delivered_rate,
        'returned_rate' => (float) $shipper->returned_rate,
        'tax_rate' => (float) $shipper->tax_rate,
    ])->values();

    $pageTitle = $dashboardScopeMeta['title'] ?? 'Commandes';
    $pageSubtitle = $dashboardScopeMeta['subtitle'] ?? 'Pilotez vos commandes avec une vue operationnelle complete: creation, edition, statut, informations sensibles et historique reel en base.';
@endphp

@section('content')
<style>
    .orders-page{
        --orders-ink: var(--ink);
        --orders-muted: var(--muted);
        --orders-line: var(--line);
        --orders-card: var(--card);
        --orders-bg: var(--bg);
        --orders-purple: var(--p);
        --orders-purple-soft: var(--p3);
        --orders-orange: var(--o);
        --orders-orange-soft: var(--o2);
        --orders-green: var(--g);
        --orders-green-soft: var(--g2);
        --orders-red: var(--r);
        --orders-red-soft: var(--r2);
        --orders-blue: var(--b);
        --orders-blue-soft: var(--b2);
        --orders-yellow: var(--y);
        --orders-yellow-soft: var(--y2);
        display:grid;
        gap:16px;
        min-width:0;
        animation:ordersFade .42s ease;
    }

    .orders-page > *{
        min-width:0;
        max-width:100%;
    }

    .orders-head{
        display:grid;
        grid-template-columns:minmax(0, 1fr) auto;
        align-items:start;
        gap:12px 16px;
        min-width:0;
    }

    .orders-copy{
        display:grid;
        gap:6px;
        min-width:0;
        max-width:620px;
    }

    .orders-title{
        font-size:24px;
        line-height:1.04;
        font-weight:950;
        color:var(--orders-ink);
        letter-spacing:-.035em;
    }

    .orders-subtitle{
        color:var(--orders-muted);
        font-size:13px;
        font-weight:700;
        max-width:620px;
    }

    .orders-add-btn{
        min-height:40px;
        min-width:148px;
        border-radius:15px;
        padding:0 14px;
        font-size:12px;
        box-shadow:0 12px 24px rgba(46,33,97,.12);
        animation:ordersPanelIn .44s ease .08s both;
        justify-self:start;
    }

    .orders-scope-card{
        display:grid;
        grid-template-columns:minmax(0, 1fr) auto;
        gap:14px;
        align-items:center;
        padding:16px 18px;
        border-radius:24px;
        border:1px solid var(--orders-line);
        background:linear-gradient(135deg, rgba(255,255,255,.98), rgba(248,250,252,.96));
        box-shadow:0 14px 30px rgba(7,20,47,.05);
    }

    .orders-scope-card.scope-purple{background:linear-gradient(135deg,#f8f5ff,#ffffff);}
    .orders-scope-card.scope-orange{background:linear-gradient(135deg,#fff7f1,#ffffff);}
    .orders-scope-card.scope-blue{background:linear-gradient(135deg,#f5f9ff,#ffffff);}
    .orders-scope-card.scope-green{background:linear-gradient(135deg,#f2fdf7,#ffffff);}
    .orders-scope-card.scope-yellow{background:linear-gradient(135deg,#fffdf3,#ffffff);}
    .orders-scope-card.scope-red{background:linear-gradient(135deg,#fff7f8,#ffffff);}
    .orders-scope-card.scope-dark{background:linear-gradient(135deg,#f8fafc,#ffffff);}

    .orders-scope-copy{
        display:grid;
        gap:8px;
    }

    .orders-scope-chip{
        display:inline-flex;
        align-items:center;
        width:max-content;
        min-height:28px;
        padding:0 10px;
        border-radius:999px;
        background:var(--orders-purple-soft);
        color:var(--orders-purple);
        font-size:11px;
        font-weight:950;
    }

    .orders-scope-copy h2{
        margin:0;
        color:var(--orders-ink);
        font-size:20px;
        font-weight:950;
        letter-spacing:-.03em;
    }

    .orders-scope-copy p{
        margin:0;
        color:var(--orders-muted);
        font-size:13px;
        font-weight:700;
        max-width:720px;
    }

    .orders-scope-side{
        display:grid;
        gap:10px;
        justify-items:end;
    }

    .orders-scope-metrics{
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
        justify-content:flex-end;
    }

    .orders-scope-pill{
        display:inline-flex;
        align-items:center;
        min-height:34px;
        padding:0 12px;
        border-radius:999px;
        background:#fff;
        border:1px solid #e6edf5;
        color:#344054;
        font-size:12px;
        font-weight:900;
    }

    .orders-scope-actions{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
        justify-content:flex-end;
    }

    .orders-scope-link{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:36px;
        padding:0 12px;
        border-radius:12px;
        border:1px solid #dfe7f1;
        background:#fff;
        color:#344054;
        font-size:12px;
        font-weight:850;
        text-decoration:none;
        transition:all .2s ease;
    }

    .orders-scope-link:hover{
        border-color:transparent;
        background:var(--orders-purple-soft);
        color:var(--orders-purple);
    }

    .orders-stats{
        display:grid;
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:7px;
    }

    .orders-stat{
        position:relative;
        overflow:hidden;
        display:grid;
        grid-template-columns:auto 1fr;
        grid-template-areas:
            "icon value"
            "label label";
        align-items:end;
        gap:6px 9px;
        min-height:68px;
        padding:9px 11px;
        border-radius:16px;
        background:linear-gradient(180deg, rgba(255,255,255,.98), rgba(248,250,252,.96));
        border:1px solid var(--orders-line);
        box-shadow:0 10px 22px rgba(7,20,47,.04);
        transition:transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        animation:ordersPanelIn .42s ease both;
    }

    .orders-stat:hover{
        transform:translateY(-2px);
        border-color:#dbe4ef;
        box-shadow:0 16px 28px rgba(7,20,47,.07);
    }

    .orders-stat::after{
        content:'';
        position:absolute;
        right:-8px;
        bottom:-10px;
        width:28px;
        height:28px;
        border-radius:999px;
        background:rgba(255,255,255,.2);
    }

    .orders-stat.created{background:linear-gradient(135deg,#f8fbff,#eef5ff);}
    .orders-stat.pending{background:linear-gradient(135deg,#fffaf5,#fff1e8);}
    .orders-stat.delivery{background:linear-gradient(135deg,#f6f8ff,#eef3ff);}
    .orders-stat.delivered{background:linear-gradient(135deg,#f6fff8,#ecfff2);}

    .orders-stat:nth-child(2){animation-delay:.05s;}
    .orders-stat:nth-child(3){animation-delay:.1s;}
    .orders-stat:nth-child(4){animation-delay:.15s;}

    .orders-stat-icon{
        grid-area:icon;
        justify-self:start;
        align-self:start;
        width:30px;
        height:30px;
        display:grid;
        place-items:center;
        border-radius:10px;
        background:rgba(255,255,255,.96);
        color:var(--orders-purple);
        box-shadow:0 8px 14px rgba(7,20,47,.06);
    }

    .orders-stat.created .orders-stat-icon{color:#2563eb;}
    .orders-stat.pending .orders-stat-icon{color:#d97706;}
    .orders-stat.delivery .orders-stat-icon{color:#4f46e5;}
    .orders-stat.delivered .orders-stat-icon{color:#16a34a;}

    .orders-stat-icon svg{
        width:16px;
        height:16px;
        display:block;
    }

    .orders-stat strong{
        grid-area:value;
        align-self:end;
        display:block;
        font-size:17px;
        line-height:1;
        color:var(--orders-ink);
        font-weight:950;
    }

    .orders-stat > span:not(.orders-stat-icon){
        grid-area:label;
        color:#344054;
        font-size:9px;
        font-weight:800;
    }

    .orders-filters-card,
    .orders-table-card{
        background:rgba(255,255,255,.92);
        border:1px solid var(--orders-line);
        border-radius:24px;
        box-shadow:0 16px 34px rgba(7,20,47,.05);
    }

    .orders-filters-card{
        padding:12px;
        animation:ordersPanelIn .44s ease .12s both;
    }

    .orders-filters{
        display:grid;
        grid-template-columns:minmax(190px, 1.2fr) repeat(4, minmax(118px, .75fr));
        gap:8px;
        align-items:start;
    }

    .orders-filters > .orders-input,
    .orders-filters > .orders-select{
        min-width:0;
    }

    .orders-filter-actions{
        grid-column:1 / -1;
        display:flex;
        justify-content:flex-start;
        gap:8px;
        flex-wrap:wrap;
        padding-top:2px;
    }

    .orders-filter-actions .action-btn,
    .orders-filter-actions .orders-reset{
        min-height:38px;
        padding:0 14px;
        border-radius:13px;
        font-size:12px;
    }

    .orders-filter-actions .action-btn.primary{
        min-width:102px;
    }

    .orders-filter-actions .action-btn.secondary,
    .orders-filter-actions .orders-reset{
        min-width:92px;
    }

    .orders-input,
    .orders-select,
    .orders-textarea{
        width:100%;
        border:1px solid #dfe7f1;
        background:var(--orders-bg);
        border-radius:13px;
        padding:11px 12px;
        color:var(--orders-ink);
        font-size:12px;
        font-weight:750;
        outline:none;
        transition:border-color .22s ease, box-shadow .22s ease, background-color .22s ease;
    }

    .orders-input,
    .orders-select{
        min-height:40px;
    }

    .orders-textarea{
        min-height:96px;
        resize:vertical;
    }

    .orders-input:focus,
    .orders-select:focus,
    .orders-textarea:focus{
        border-color:var(--orders-orange);
        background:white;
        box-shadow:0 0 0 4px rgba(255,122,47,.10);
    }

    .orders-reset{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:40px;
        padding:0 14px;
        border-radius:13px;
        border:1px solid #dfe7f1;
        background:#fff;
        color:#475467;
        font-size:12px;
        font-weight:850;
        text-decoration:none;
        transition:all .22s ease;
    }

    .orders-reset:hover{
        border-color:transparent;
        background:var(--orders-purple-soft);
        color:var(--orders-purple);
    }

    .orders-table-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        padding:18px 18px 0;
    }

    .orders-table-head h3{
        font-size:21px;
        font-weight:950;
        color:var(--orders-ink);
    }

    .orders-table-head p{
        margin-top:4px;
        color:var(--orders-muted);
        font-size:13px;
        font-weight:700;
    }

    .orders-pill{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:34px;
        padding:0 14px;
        border-radius:999px;
        background:var(--orders-purple-soft);
        color:var(--orders-purple);
        font-size:12px;
        font-weight:950;
    }

    .orders-bulk-bar{
        margin:0 18px 14px;
        padding:14px 16px;
        border:1px solid #e6edf5;
        border-radius:18px;
        background:linear-gradient(135deg, #fcfcff, #f8fbff);
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
    }

    .orders-bulk-copy{
        display:grid;
        gap:5px;
    }

    .orders-bulk-copy strong{
        color:var(--orders-ink);
        font-size:14px;
        font-weight:950;
    }

    .orders-bulk-copy span{
        color:var(--orders-muted);
        font-size:12px;
        font-weight:800;
    }

    .orders-bulk-actions{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
    }

    .orders-bulk-btn{
        min-height:40px;
        padding:0 14px;
        border:none;
        border-radius:13px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:8px;
        font-size:12px;
        font-weight:900;
        cursor:pointer;
        transition:transform .2s ease, box-shadow .2s ease, opacity .2s ease;
    }

    .orders-bulk-btn.primary{
        background:linear-gradient(135deg, var(--orders-purple), #6d5cff);
        color:#fff;
        box-shadow:0 12px 24px rgba(46,33,97,.18);
    }

    .orders-bulk-btn.secondary{
        background:#fff;
        color:#344054;
        border:1px solid #dbe5f0;
    }

    .orders-bulk-btn.success{
        background:linear-gradient(135deg, #15803d, #16a34a);
        color:#fff;
        box-shadow:0 12px 24px rgba(21,128,61,.16);
    }

    .orders-bulk-btn:hover:not([disabled]){
        transform:translateY(-1px);
    }

    .orders-bulk-btn[disabled]{
        opacity:.45;
        cursor:not-allowed;
        box-shadow:none;
    }

    .orders-table-wrap{
        overflow:auto;
        max-width:100%;
        padding:14px 18px 0;
    }

    .orders-table{
        width:100%;
        min-width:840px;
        border-collapse:collapse;
    }

    .orders-table th{
        background:#f8fafc;
        color:#344054;
        font-size:10px;
        font-weight:950;
        text-transform:uppercase;
        letter-spacing:.03em;
        padding:12px 12px;
        text-align:left;
        border-top:1px solid #edf2f7;
        border-bottom:1px solid #edf2f7;
    }

    .orders-table td{
        padding:12px;
        border-bottom:1px solid #edf2f7;
        vertical-align:top;
        font-size:12px;
    }

    .orders-table tbody tr{
        transition:background-color .2s ease;
    }

    .orders-table tbody tr:hover{
        background:#fbfdff;
    }

    .orders-table tr.is-selected{
        background:#f8f6ff;
    }

    .orders-table th.selection-column,
    .orders-table td.selection-column{
        width:52px;
        min-width:52px;
        text-align:center;
        padding-left:10px;
        padding-right:10px;
    }

    .orders-select-all,
    .orders-row-check{
        width:18px;
        height:18px;
        accent-color:var(--orders-purple);
        cursor:pointer;
    }

    .order-id{
        color:var(--orders-purple);
        font-size:15px;
        font-weight:950;
    }

    .order-id-sub{
        margin-top:4px;
        color:var(--orders-muted);
        font-size:11px;
        font-weight:800;
    }

    .order-person{
        display:grid;
        gap:4px;
    }

    .order-person strong{
        color:var(--orders-ink);
        font-size:14px;
        font-weight:900;
    }

    .order-person span{
        color:var(--orders-muted);
        font-size:12px;
        font-weight:750;
    }

    .order-metric{
        color:var(--orders-ink);
        font-size:14px;
        font-weight:950;
    }

    .order-metric-sub{
        margin-top:4px;
        color:var(--orders-muted);
        font-size:12px;
        font-weight:750;
    }

    .orders-badges{
        display:flex;
        align-items:center;
        gap:6px;
        flex-wrap:wrap;
    }

    .orders-badge{
        display:inline-flex;
        align-items:center;
        gap:5px;
        min-height:30px;
        padding:0 10px;
        border-radius:999px;
        font-size:11px;
        font-weight:900;
        border:1px solid transparent;
        white-space:nowrap;
    }

    .orders-badge.large{
        min-height:34px;
        padding:0 12px;
        font-size:12px;
    }

    .orders-badge-dot{
        width:8px;
        height:8px;
        border-radius:999px;
        background:currentColor;
        box-shadow:0 0 0 4px rgba(255,255,255,.38);
        flex:0 0 auto;
    }

    .orders-badge.status-pending{
        background:var(--orders-yellow-soft);
        color:var(--orders-yellow);
        border-color:#fbd38d;
    }

    .orders-badge.status-delivery{
        background:var(--orders-blue-soft);
        color:var(--orders-blue);
        border-color:#bfdbfe;
    }

    .orders-badge.status-success{
        background:var(--orders-green-soft);
        color:var(--orders-green);
        border-color:#86efac;
    }

    .orders-badge.status-return{
        background:var(--orders-red-soft);
        color:var(--orders-red);
        border-color:#fecdd3;
    }

    .orders-badge.status-return-final{
        background:#fff4ed;
        color:#c2410c;
        border-color:#fdba74;
    }

    .orders-badge.status-return-received{
        background:#faf5ff;
        color:#9333ea;
        border-color:#d8b4fe;
    }

    .orders-badge.status-depot{
        background:var(--orders-purple-soft);
        color:var(--orders-purple);
        border-color:#d9c8ff;
    }

    .orders-badge.status-verify{
        background:#fff7ed;
        color:#ea580c;
        border-color:#fdba74;
    }

    .orders-badge.status-transfer{
        background:#fff7ed;
        color:#ef4444;
        border-color:#fca5a5;
    }

    .orders-badge.payment-paid{
        background:var(--orders-green-soft);
        color:var(--orders-green);
        border-color:#86efac;
    }

    .orders-badge.payment-unpaid{
        background:var(--orders-red-soft);
        color:var(--orders-red);
        border-color:#fecdd3;
    }

    .orders-status-choices{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:10px;
        margin-top:6px;
    }

    .orders-status-choices.compact{
        grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .orders-status-choice{
        min-height:54px;
        display:flex;
        align-items:center;
        justify-content:flex-start;
        padding:10px 12px;
        border-radius:16px;
        border:1px solid #dde6f2;
        background:linear-gradient(180deg, #ffffff, #f8fafc);
        cursor:pointer;
        transition:transform .2s ease, border-color .2s ease, box-shadow .2s ease, background-color .2s ease;
        text-align:left;
    }

    .orders-status-choice:hover{
        transform:translateY(-1px);
        border-color:#cfdcf0;
        box-shadow:0 12px 20px rgba(7,20,47,.06);
    }

    .orders-status-choice.active{
        border-color:rgba(46,33,97,.28);
        background:linear-gradient(180deg, #ffffff, #f4f0ff);
        box-shadow:0 14px 24px rgba(46,33,97,.10);
    }

    .orders-status-choice .orders-badge{
        pointer-events:none;
        max-width:100%;
    }

    .orders-table th:last-child,
    .orders-table td:last-child{
        width:170px;
        min-width:170px;
    }

    .order-actions{
        display:flex;
        align-items:center;
        gap:5px;
        flex-wrap:wrap;
        min-width:148px;
    }

    .order-action-btn{
        position:relative;
        width:30px;
        height:30px;
        display:grid;
        place-items:center;
        border:none;
        border-radius:10px;
        background:#f8fafc;
        color:#475467;
        cursor:pointer;
        transition:transform .2s ease, background-color .2s ease, color .2s ease, box-shadow .2s ease;
    }

    .order-action-btn svg{
        width:14px;
        height:14px;
    }

    .order-action-btn:hover{
        transform:translateY(-1px) scale(1.02);
        background:var(--orders-purple-soft);
        color:var(--orders-purple);
        box-shadow:0 10px 16px rgba(46,33,97,.08);
    }

    .order-action-btn.danger:hover{
        background:var(--orders-red-soft);
        color:var(--orders-red);
    }

    .order-action-btn::after{
        content:attr(data-tooltip);
        position:absolute;
        left:50%;
        bottom:calc(100% + 8px);
        transform:translateX(-50%) translateY(6px);
        background:#0f172a;
        color:white;
        padding:6px 9px;
        border-radius:9px;
        font-size:11px;
        font-weight:800;
        white-space:nowrap;
        opacity:0;
        pointer-events:none;
        transition:opacity .18s ease, transform .18s ease;
        box-shadow:0 18px 30px rgba(7,20,47,.22);
    }

    .order-action-btn:hover::after{
        opacity:1;
        transform:translateX(-50%) translateY(0);
    }

    .orders-empty{
        margin:14px 18px 18px;
        padding:20px;
        border-radius:20px;
        background:linear-gradient(180deg, rgba(248,250,252,.95), rgba(255,255,255,.98));
        border:1px dashed #d9e2ef;
        color:var(--orders-muted);
        font-size:13px;
        font-weight:800;
    }

    .orders-footer{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
        padding:14px 18px 18px;
        color:var(--orders-muted);
        font-size:13px;
        font-weight:750;
    }

    .orders-modal{
        position:fixed;
        inset:0;
        display:grid;
        place-items:center;
        padding:20px;
        background:rgba(7,20,47,.45);
        backdrop-filter:blur(8px);
        opacity:0;
        visibility:hidden;
        pointer-events:none;
        transition:opacity .22s ease, visibility .22s ease;
        z-index:1000;
    }

    .orders-modal.active{
        opacity:1;
        visibility:visible;
        pointer-events:auto;
    }

    .orders-modal-panel{
        width:min(1000px, 100%);
        max-height:calc(100vh - 40px);
        overflow:auto;
        border-radius:26px;
        background:white;
        border:1px solid rgba(230,237,245,.9);
        box-shadow:0 28px 80px rgba(7,20,47,.22);
        animation:ordersModalIn .24s ease;
    }

    .orders-modal-panel.narrow{
        width:min(680px, 100%);
    }

    .orders-modal-head{
        position:sticky;
        top:0;
        z-index:2;
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        padding:20px 20px 16px;
        background:rgba(255,255,255,.96);
        border-bottom:1px solid #edf2f7;
    }

    .orders-modal-title{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
    }

    .orders-modal-title h3{
        font-size:24px;
        font-weight:950;
        color:var(--orders-ink);
        letter-spacing:-.03em;
    }

    .orders-modal-head p{
        margin-top:6px;
        color:var(--orders-muted);
        font-size:13px;
        font-weight:700;
    }

    .orders-modal-close{
        width:38px;
        height:38px;
        border:none;
        border-radius:12px;
        background:#f8fafc;
        color:#475467;
        font-size:21px;
        cursor:pointer;
        transition:all .2s ease;
    }

    .orders-modal-close:hover{
        background:#fff1f2;
        color:#dc2626;
        transform:translateY(-2px);
    }

    .orders-modal-body{
        display:grid;
        gap:16px;
        padding:20px;
    }

    .orders-grid{
        display:grid;
        gap:14px;
    }

    .orders-grid.two{
        grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .orders-grid.three{
        grid-template-columns:repeat(3, minmax(0, 1fr));
    }

    .orders-card{
        display:grid;
        gap:12px;
        padding:16px;
        border-radius:20px;
        background:#fbfdff;
        border:1px solid #edf2f7;
    }

    .orders-card h4{
        font-size:18px;
        font-weight:950;
        color:var(--orders-ink);
    }

    .orders-card p{
        color:var(--orders-muted);
        font-size:13px;
        font-weight:700;
    }

    .orders-field{
        display:grid;
        gap:6px;
    }

    .orders-field label{
        color:#344054;
        font-size:12px;
        font-weight:850;
    }

    .orders-inline-note{
        padding:12px 14px;
        border-radius:16px;
        background:var(--orders-orange-soft);
        color:#9a3412;
        font-size:12px;
        font-weight:800;
    }

    .orders-soft-panel{
        display:grid;
        gap:10px;
        padding:14px;
        border-radius:18px;
        background:linear-gradient(135deg, #f7f9ff, #eef4ff);
        border:1px solid #dce6ff;
    }

    .orders-soft-panel strong{
        color:var(--orders-purple);
        font-size:14px;
        font-weight:950;
    }

    .orders-soft-panel span{
        color:#344054;
        font-size:13px;
        font-weight:800;
    }

    .orders-switch-row{
        display:flex;
        align-items:flex-start;
        gap:12px;
        flex-wrap:wrap;
    }

    .orders-check-card{
        flex:1 1 220px;
        padding:12px 14px;
        border-radius:16px;
        background:#fff;
        border:1px solid #e8eef6;
    }

    .orders-check-card input{
        width:16px;
        height:16px;
        accent-color:var(--orders-orange);
        vertical-align:middle;
        margin-right:8px;
    }

    .orders-check-card div{
        color:#94a3b8;
        font-size:12px;
        margin-top:6px;
    }

    .orders-create-layout{
        gap:18px;
    }

    .orders-create-chip,
    .orders-section-kicker{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        width:max-content;
        min-height:28px;
        padding:0 10px;
        border-radius:999px;
        font-size:11px;
        font-weight:950;
    }

    .orders-create-chip{
        background:var(--orders-orange-soft);
        color:#c2410c;
    }

    .orders-section-kicker{
        background:var(--orders-purple-soft);
        color:var(--orders-purple);
    }

    .orders-create-grid{
        display:grid;
        grid-template-columns:minmax(0, 1.06fr) minmax(0, .94fr);
        gap:16px;
    }

    .orders-create-grid.secondary{
        grid-template-columns:minmax(0, .9fr) minmax(0, 1.1fr);
    }

    .orders-card-accent{
        background:linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
        border-color:#e7eef8;
    }

    .orders-card-accent-alt{
        background:linear-gradient(180deg, #fffaf5 0%, #ffffff 100%);
        border-color:#ffe8d9;
    }

    .orders-card-wide{
        background:linear-gradient(180deg, #ffffff 0%, #fbfcff 100%);
    }

    .orders-card-header{
        display:grid;
        gap:6px;
    }

    .orders-card-header p{
        margin:0;
    }

    .orders-field-hint{
        color:#94a3b8;
        font-size:11px;
        font-weight:800;
    }

    .orders-inline-actions{
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
    }

    .orders-link-btn{
        border:none;
        padding:0;
        background:transparent;
        color:var(--orders-purple);
        font-size:12px;
        font-weight:900;
        cursor:pointer;
    }

    .orders-link-btn:hover{
        text-decoration:underline;
    }

    .orders-link-btn.muted{
        color:#64748b;
    }

    .orders-search-stack{
        display:grid;
        gap:14px;
    }

    .orders-search-toolbar{
        display:grid;
        grid-template-columns:minmax(0, 1fr) auto;
        gap:12px;
        align-items:end;
    }

    .orders-search-results{
        display:grid;
        gap:12px;
    }

    .orders-scanner-panel{
        display:grid;
        gap:12px;
        padding:14px;
        border-radius:18px;
        background:linear-gradient(180deg, #fbfdff 0%, #f7faff 100%);
        border:1px dashed #cfe0ff;
    }

    .orders-scanner-panel[hidden]{
        display:none !important;
    }

    .orders-scanner-frame{
        position:relative;
        overflow:hidden;
        min-height:260px;
        border-radius:18px;
        background:#07142f;
    }

    .orders-scanner-video{
        display:block;
        width:100%;
        height:260px;
        object-fit:cover;
    }

    .orders-scanner-overlay{
        position:absolute;
        inset:0;
        display:flex;
        align-items:center;
        justify-content:center;
        pointer-events:none;
    }

    .orders-scanner-guide{
        width:min(280px, 72%);
        height:118px;
        border-radius:18px;
        border:2px solid rgba(255,255,255,.96);
        box-shadow:0 0 0 9999px rgba(7,20,47,.22);
    }

    .orders-scanner-copy{
        display:grid;
        gap:6px;
    }

    .orders-scanner-copy strong{
        color:#07142f;
        font-size:14px;
        font-weight:950;
    }

    .orders-scanner-copy span{
        color:#64748b;
        font-size:12px;
        font-weight:800;
    }

    .orders-scanner-status{
        color:#344054;
        font-size:12px;
        font-weight:850;
    }

    .orders-search-result{
        display:grid;
        gap:12px;
        padding:14px;
        border-radius:18px;
        background:#fff;
        border:1px solid #e8eef6;
    }

    .orders-search-result-top{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
    }

    .orders-search-result-top strong{
        color:#07142f;
        font-size:14px;
        font-weight:900;
    }

    .orders-search-result-copy{
        display:grid;
        gap:6px;
    }

    .orders-search-result-meta{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
        color:#64748b;
        font-size:12px;
        font-weight:800;
    }

    .orders-search-result-grid{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:10px 14px;
    }

    .orders-search-result-grid span{
        display:grid;
        gap:4px;
        color:#64748b;
        font-size:12px;
        font-weight:800;
    }

    .orders-search-result-grid strong{
        color:#07142f;
        font-size:13px;
        font-weight:900;
    }

    .orders-search-empty{
        padding:16px;
        border-radius:16px;
        background:#f8fafc;
        border:1px dashed #d8e3f1;
        color:#64748b;
        font-size:12px;
        font-weight:800;
    }

    .orders-create-mini-note{
        color:#64748b;
        font-size:11px;
        font-weight:800;
    }

    .orders-toggle-grid{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:12px;
    }

    .orders-toggle-tile{
        position:relative;
        display:flex;
        align-items:center;
        gap:12px;
        min-height:78px;
        padding:14px 16px;
        border-radius:18px;
        background:#ffffff;
        border:1px solid #e6edf5;
        cursor:pointer;
        transition:transform .2s ease, border-color .2s ease, box-shadow .2s ease, background-color .2s ease;
    }

    .orders-toggle-tile:hover{
        transform:translateY(-1px);
        border-color:#d8e3f1;
        box-shadow:0 10px 20px rgba(7,20,47,.06);
    }

    .orders-toggle-tile input{
        position:absolute;
        opacity:0;
        pointer-events:none;
    }

    .orders-toggle-track{
        position:relative;
        flex:0 0 auto;
        width:46px;
        height:28px;
        border-radius:999px;
        background:#d8e1ee;
        transition:background-color .22s ease;
    }

    .orders-toggle-thumb{
        position:absolute;
        top:4px;
        left:4px;
        width:20px;
        height:20px;
        border-radius:999px;
        background:#ffffff;
        box-shadow:0 3px 8px rgba(7,20,47,.16);
        transition:transform .22s ease;
    }

    .orders-toggle-copy{
        display:grid;
        gap:4px;
    }

    .orders-toggle-copy strong{
        color:var(--orders-ink);
        font-size:13px;
        font-weight:900;
    }

    .orders-toggle-copy small{
        color:#64748b;
        font-size:11px;
        font-weight:800;
    }

    .orders-toggle-tile input:checked + .orders-toggle-track{
        background:linear-gradient(135deg, var(--orders-orange), #ff9d59);
    }

    .orders-toggle-tile input:checked + .orders-toggle-track .orders-toggle-thumb{
        transform:translateX(18px);
    }

    .orders-toggle-tile input:checked + .orders-toggle-track + .orders-toggle-copy strong{
        color:var(--orders-purple);
    }

    .orders-toggle-tile input:checked + .orders-toggle-track + .orders-toggle-copy small{
        color:#475467;
    }

    .orders-toggle-tile.active{
        border-color:#ffd9c4;
        background:linear-gradient(135deg, #fff8f3, #ffffff);
    }

    .orders-modal-actions{
        display:flex;
        justify-content:flex-end;
        gap:10px;
        flex-wrap:wrap;
    }

    .orders-modal-actions .action-btn{
        min-height:44px;
        border-radius:14px;
        min-width:150px;
    }

    .orders-kv{
        display:grid;
        gap:10px;
    }

    .orders-kv-row{
        display:grid;
        grid-template-columns:minmax(130px, 170px) 1fr;
        gap:12px;
        align-items:flex-start;
    }

    .orders-kv-row .key{
        color:#64748b;
        font-size:13px;
        font-weight:800;
    }

    .orders-kv-row .value{
        color:var(--orders-ink);
        font-size:14px;
        font-weight:850;
        word-break:break-word;
    }

    .orders-code{
        display:inline-flex;
        align-items:center;
        min-height:30px;
        padding:0 10px;
        border-radius:10px;
        background:#f8fafc;
        border:1px solid #e2e8f0;
        color:#334155;
        font-size:11px;
        font-weight:850;
    }

    .orders-history{
        display:grid;
        gap:12px;
    }

    .orders-history-day{
        display:grid;
        gap:8px;
    }

    .orders-history-day-title{
        color:var(--orders-ink);
        font-size:15px;
        font-weight:950;
    }

    .orders-history-item{
        display:grid;
        gap:10px;
        padding:14px 16px;
        border-radius:18px;
        border:1px solid #d7f0df;
        background:linear-gradient(135deg, #f4fff8, #effdf4);
    }

    .orders-history-item.alt{
        border-color:#e4e7ec;
        background:linear-gradient(135deg, #fbfdff, #f8fafc);
    }

    .orders-history-top{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:10px;
        flex-wrap:wrap;
    }

    .orders-history-top strong{
        color:var(--orders-ink);
        font-size:14px;
        font-weight:950;
    }

    .orders-history-top span{
        color:#64748b;
        font-size:11px;
        font-weight:850;
    }

    .orders-history-item p{
        margin:0;
        font-size:13px;
    }

    .orders-history-meta{
        color:#64748b;
        font-size:12px;
        font-weight:800;
    }

    .orders-history-note{
        padding:10px 12px;
        border-radius:14px;
        background:white;
        border:1px solid #e6edf5;
        color:#344054;
        font-size:12px;
        font-weight:800;
    }

    .orders-history-changes{
        display:grid;
        gap:6px;
    }

    .orders-history-change{
        display:grid;
        gap:4px;
        padding:10px 12px;
        border-radius:14px;
        background:white;
        border:1px solid #e6edf5;
    }

    .orders-history-change strong{
        color:var(--orders-ink);
        font-size:12px;
        font-weight:900;
    }

    .orders-history-change span{
        color:#64748b;
        font-size:11px;
        font-weight:800;
    }

    .orders-detail-empty{
        padding:16px;
        border-radius:18px;
        border:1px dashed #d9e2ef;
        background:#fafcff;
        color:#64748b;
        font-size:13px;
        font-weight:800;
    }

    @keyframes ordersFade{
        from{opacity:0;transform:translateY(12px);}
        to{opacity:1;transform:translateY(0);}
    }

    @keyframes ordersPanelIn{
        from{opacity:0;transform:translateY(10px) scale(.985);}
        to{opacity:1;transform:translateY(0) scale(1);}
    }

    @keyframes ordersModalIn{
        from{opacity:0;transform:translateY(12px) scale(.985);}
        to{opacity:1;transform:translateY(0) scale(1);}
    }

    @media(max-width:1400px){
        .orders-head{
            grid-template-columns:1fr;
        }

        .orders-add-btn{
            justify-self:start;
        }
    }

    @media(max-width:1320px){
        .orders-stats{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }

        .orders-filters{
            grid-template-columns:repeat(3, minmax(0, 1fr));
        }

        .orders-filters > .orders-input{
            grid-column:1 / -1;
        }
    }

    @media(max-width:1080px){
        .orders-filters{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }

        .orders-create-grid,
        .orders-create-grid.secondary{
            grid-template-columns:1fr;
        }

        .orders-filter-actions{
            justify-content:stretch;
        }

        .orders-filter-actions > *{
            flex:1 1 calc(50% - 5px);
        }
    }

    @media(max-width:980px){
        .orders-grid.two,
        .orders-grid.three{
            grid-template-columns:1fr;
        }

        .orders-stats,
        .orders-filters,
        .orders-toggle-grid{
            grid-template-columns:1fr;
        }

        .orders-head{
            align-items:stretch;
        }

        .orders-scope-card{
            grid-template-columns:1fr;
        }

        .orders-scope-side{
            justify-items:start;
        }

        .orders-scope-metrics,
        .orders-scope-actions{
            justify-content:flex-start;
        }

        .orders-add-btn{
            width:100%;
        }

        .orders-bulk-bar{
            margin-left:14px;
            margin-right:14px;
        }

        .orders-modal{
            padding:14px;
        }

        .orders-modal-head,
        .orders-modal-body{
            padding:18px;
        }

        .orders-filter-actions > *{
            flex:1 1 100%;
        }
    }

    @media(max-width:700px){
        .orders-title{
            font-size:26px;
        }

        .orders-modal-title h3{
            font-size:21px;
        }

        .orders-kv-row{
            grid-template-columns:1fr;
        }

        .orders-search-toolbar,
        .orders-search-result-grid{
            grid-template-columns:1fr;
        }
    }/* =========================================================
   Wassili - Création commande premium
========================================================= */

/* =========================================================
   Wassili - Création commande simple / moderne / compacte
========================================================= */

.izo-create-order-modal {
    padding: 18px;
    background: rgba(15, 23, 42, .42);
    backdrop-filter: blur(8px);
    z-index: 1000;
}

.izo-create-order-panel {
    width: min(860px, calc(100vw - 18px));
    max-width: calc(100vw - 18px);
    max-height: 92vh;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #e8eef6;
    box-shadow: 0 22px 60px rgba(15, 23, 42, .18);
}

.izo-create-order-head {
    padding: 14px 16px 12px;
    background: #ffffff;
    border-bottom: 1px solid #edf2f7;
}

.izo-modal-eyebrow {
    display: none;
}

.izo-create-order-head .orders-modal-title h3 {
    margin: 0;
    color: #07142f;
    font-size: 19px;
    line-height: 1.15;
    font-weight: 950;
    letter-spacing: -.03em;
}

.izo-create-order-head p {
    margin-top: 4px;
    color: #667085;
    font-size: 12px;
    font-weight: 700;
}

.izo-create-order-body {
    padding: 12px 14px 14px;
    gap: 10px;
}

.izo-create-order-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 16px;
}

.izo-create-order-grid.secondary {
    grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
}

.izo-form-card {
    display: grid;
    gap: 14px;
    padding: 18px;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #e8eef6;
    box-shadow: 0 10px 26px rgba(15, 23, 42, .04);
}

.izo-form-card-warm {
    background: #fffdfb;
    border-color: #ffe8d9;
}

.izo-form-card-full {
    background: #ffffff;
}

.izo-form-card-head {
    display: grid;
    gap: 5px;
}

.izo-form-card-head h4 {
    margin: 0;
    color: #07142f;
    font-size: 18px;
    line-height: 1.2;
    font-weight: 950;
    letter-spacing: -.02em;
}

.izo-form-card-head p {
    margin: 0;
    color: #667085;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.45;
}

.izo-create-order-modal .orders-section-kicker {
    min-height: 24px;
    padding: 0 9px;
    background: #f2edff;
    color: #2d007f;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 950;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.izo-create-order-modal .orders-field {
    gap: 6px;
}

.izo-create-order-modal .orders-field label {
    color: #1e293b;
    font-size: 11px;
    font-weight: 850;
}

.izo-create-order-modal .orders-input,
.izo-create-order-modal .orders-select,
.izo-create-order-modal .orders-textarea {
    border-radius: 13px;
    border: 1px solid #dbe4ef;
    background: #ffffff;
    color: #07142f;
    font-size: 12px;
    font-weight: 700;
    transition: .18s ease;
}

.izo-create-order-modal .orders-input,
.izo-create-order-modal .orders-select {
    min-height: 38px;
    padding: 0 11px;
}

.izo-create-order-modal .orders-textarea {
    min-height: 78px;
    padding: 10px 11px;
}

.izo-create-order-modal .orders-input:focus,
.izo-create-order-modal .orders-select:focus,
.izo-create-order-modal .orders-textarea:focus {
    border-color: #5f35f5;
    background: #ffffff;
    box-shadow: 0 0 0 4px rgba(95, 53, 245, .08);
}

.izo-create-order-modal .orders-grid.two {
    gap: 10px;
}

.izo-create-order-modal .orders-grid.three {
    gap: 10px;
}

.izo-create-order-modal .orders-soft-panel {
    padding: 11px 12px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}

.izo-create-order-modal .orders-soft-panel strong {
    color: #07142f;
    font-size: 14px;
    font-weight: 900;
}

.izo-create-order-modal .orders-soft-panel span {
    color: #64748b;
    font-size: 12px;
    font-weight: 700;
}

.izo-mini-note {
    padding: 10px 12px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e8eef6;
    color: #64748b;
    font-size: 11px;
    font-weight: 750;
}

.izo-create-order-modal .orders-toggle-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.izo-create-order-modal .orders-toggle-tile {
    min-height: 70px;
    padding: 12px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #e6edf5;
    box-shadow: none;
}

.izo-create-order-modal .orders-toggle-tile:hover {
    border-color: #d0d9e8;
    transform: translateY(-1px);
}

.izo-create-order-modal .orders-toggle-tile.active {
    border-color: #c7b9ff;
    background: #faf7ff;
}

.izo-create-order-modal .orders-toggle-copy strong {
    color: #07142f;
    font-size: 12px;
    font-weight: 900;
}

.izo-create-order-modal .orders-toggle-copy small {
    color: #64748b;
    font-size: 10px;
    line-height: 1.35;
    font-weight: 700;
}

.izo-create-order-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}

.izo-create-order-actions .action-btn {
    min-width: 145px;
    min-height: 42px;
    border-radius: 13px;
    font-size: 12px;
    font-weight: 900;
}

.izo-create-order-panel::-webkit-scrollbar {
    width: 8px;
}

.izo-create-order-panel::-webkit-scrollbar-thumb {
    background: #dbe4ef;
    border-radius: 999px;
}

@media(max-width: 1100px) {
    .izo-create-order-modal {
        padding: 0;
    }

    .izo-create-order-panel {
        width: 100%;
        max-height: 100vh;
        border-radius: 0;
    }

    .izo-create-order-head,
    .izo-create-order-body {
        padding: 18px;
    }

    .izo-create-order-grid,
    .izo-create-order-grid.secondary,
    .izo-create-order-modal .orders-grid.two,
    .izo-create-order-modal .orders-grid.three,
    .izo-create-order-modal .orders-toggle-grid {
        grid-template-columns: 1fr;
    }

    .izo-create-order-actions {
        flex-direction: column-reverse;
    }

    .izo-create-order-actions .action-btn {
        width: 100%;
    }
}
/* =========================================================
   Wassili Orders KPI - style dashboard capture
========================================================= */

.izo-orders-kpi {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.izo-order-kpi-card {
    position: relative;
    overflow: hidden;
    min-height: 108px;
    padding: 20px 22px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    gap: 16px;
    border: 1px solid rgba(255, 255, 255, .55);
    box-shadow: 0 16px 34px rgba(15, 23, 42, .08);
    transition: .22s ease;
}

.izo-order-kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 22px 42px rgba(15, 23, 42, .12);
}

.izo-order-kpi-card::after {
    content: "";
    position: absolute;
    right: -34px;
    top: -34px;
    width: 120px;
    height: 120px;
    border-radius: 999px;
    background: rgba(255, 255, 255, .35);
}

.izo-order-kpi-card.created {
    background: linear-gradient(135deg, #dbeafe 0%, #7c6ee6 100%);
}

.izo-order-kpi-card.pending {
    background: linear-gradient(135deg, #ffedd5 0%, #f4c46f 100%);
}

.izo-order-kpi-card.delivery {
    background: linear-gradient(135deg, #ccfbf1 0%, #67d7e5 100%);
}

.izo-order-kpi-card.delivered {
    background: linear-gradient(135deg, #dcfce7 0%, #7dd3b0 100%);
}

.izo-order-kpi-icon {
    position: relative;
    z-index: 2;
    width: 54px;
    height: 54px;
    border-radius: 16px;
    display: grid;
    place-items: center;
    background: rgba(255, 255, 255, .55);
    color: #1e1545;
    font-size: 27px;
    box-shadow: inset 0 1px 0 rgba(255,255,255,.5);
}

.izo-order-kpi-card strong {
    position: relative;
    z-index: 2;
    display: block;
    color: #07142f;
    font-size: 34px;
    line-height: 1;
    font-weight: 950;
    letter-spacing: -.04em;
}

.izo-order-kpi-card span {
    position: relative;
    z-index: 2;
    display: block;
    margin-top: 6px;
    color: #1e293b;
    font-size: 13px;
    font-weight: 850;
}

@media (max-width: 1200px) {
    .izo-orders-kpi {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .izo-orders-kpi {
        grid-template-columns: 1fr;
    }
}
/* =========================================================
   Wassili Premium Buttons
========================================================= */

.izo-premium-btn{
    position: relative;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;

    min-height: 52px;
    padding: 0 24px;

    border: none;
    border-radius: 18px;

    background: linear-gradient(135deg,#1d1240 0%, #2e2161 100%);
    color: #ffffff;

    font-size: 14px;
    font-weight: 900;

    text-decoration: none;
    cursor: pointer;

    box-shadow:
        0 14px 26px rgba(46,33,97,.28),
        inset 0 1px 0 rgba(255,255,255,.12);

    transition: .22s ease;
}

.izo-premium-btn.small{
    min-height: 46px;
    padding: 0 20px;
    border-radius: 15px;
    font-size: 13px;
}

.izo-premium-btn::before{
    content:'';
    position:absolute;
    top:-40px;
    right:-30px;

    width:100px;
    height:100px;

    border-radius:50%;

    background:rgba(255,255,255,.10);
}

.izo-premium-btn:hover{
    transform: translateY(-2px);
    box-shadow:
        0 18px 34px rgba(46,33,97,.36),
        inset 0 1px 0 rgba(255,255,255,.18);
}

.izo-premium-btn i{
    font-size:18px;
    position:relative;
    z-index:2;
}

.izo-premium-btn span{
    position:relative;
    z-index:2;
}
</style>
<style>
/* ── PK Pick Up Style (admin) ─────────────────────────────── */
:root{--pk-c:#2e2161;--pk-or:#ea580c}
.pk-btn{min-height:40px;padding:0 18px;border-radius:12px;border:none;display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:800;cursor:pointer;text-decoration:none;transition:.15s ease;font-family:inherit}
.pk-btn:hover{transform:translateY(-1px)}
.pk-btn.pk-primary{background:var(--pk-c);color:#fff;box-shadow:0 4px 14px rgba(46,33,97,.3)}
.pk-btn.pk-secondary{background:#fff;color:#334155;border:1px solid #e2e8f0}
.pk-btn.pk-orange{background:var(--pk-or);color:#fff;box-shadow:0 4px 14px rgba(234,88,12,.25)}
.pk-btn:disabled{opacity:.45;cursor:not-allowed;transform:none}
/* modal */
.pk-modal-inner{background:#fff;border-radius:22px;width:min(780px,100%);max-height:calc(100vh - 40px);overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.25)}
.pk-modal-head{position:sticky;top:0;z-index:2;padding:20px 24px 16px;border-bottom:1px solid #f1f5f9;background:#fff;display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
.pk-modal-head h3{font-size:19px;font-weight:900;color:#1e293b;margin:0}
.pk-modal-head p{font-size:12px;font-weight:700;color:#94a3b8;margin:4px 0 0}
.pk-modal-body{padding:24px}
.pk-modal-foot{padding:16px 0 0;border-top:1px solid #f1f5f9;margin-top:16px;display:flex;gap:10px;justify-content:flex-end}
.pk-close-btn{width:36px;height:36px;border:none;border-radius:10px;background:#f8fafc;color:#64748b;cursor:pointer;font-size:20px;display:grid;place-items:center;flex-shrink:0}
/* tabs */
.pk-tabs{display:flex;gap:4px;background:#f8fafc;border-radius:12px;padding:4px;margin-bottom:20px}
.pk-tab{flex:1;padding:9px;border-radius:10px;border:none;background:transparent;font-size:12px;font-weight:800;color:#64748b;cursor:pointer;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:7px;transition:.15s}
.pk-tab.active{background:#fff;color:var(--pk-c);box-shadow:0 2px 8px rgba(0,0,0,.08)}
.pk-tab-panel{display:none}.pk-tab-panel.active{display:block}
/* form */
.pk-form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px}
.pk-form-row.cols3{grid-template-columns:1fr 1fr 1fr}
.pk-form-row.full{grid-template-columns:1fr}
.pk-form-group{display:grid;gap:6px}
.pk-form-group label{font-size:11px;font-weight:800;color:#475569}
.pk-form-group label .req{color:#dc2626}
.pk-form-input,.pk-form-select{height:40px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;font-weight:700;color:#1e293b;background:#fff;outline:none;font-family:inherit;width:100%;box-sizing:border-box;transition:.15s}
.pk-form-input:focus,.pk-form-select:focus{border-color:var(--pk-c);box-shadow:0 0 0 3px rgba(46,33,97,.08)}
.pk-section-title{font-size:11px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin:16px 0 10px;border-top:1px solid #f1f5f9;padding-top:14px}
.pk-check-row{display:flex;gap:16px;flex-wrap:wrap}
.pk-check-item{display:flex;align-items:center;gap:7px;font-size:12px;font-weight:800;color:#475569;cursor:pointer}
.pk-check-item input{width:16px;height:16px;accent-color:var(--pk-c);cursor:pointer}
.pk-exchange-box{background:#f0eeff;border:1px solid #c4b5fd;border-radius:13px;padding:14px 16px;margin-bottom:14px;display:flex;align-items:flex-start;gap:14px}
/* import */
.pk-import-drop{border:2px dashed #c4b5fd;border-radius:14px;padding:32px;text-align:center;background:#faf9ff;cursor:pointer;transition:.15s;margin-bottom:14px}
.pk-import-drop:hover{border-color:var(--pk-c);background:#f5f3ff}
.pk-import-drop i{font-size:36px;color:#a78bfa;display:block;margin-bottom:10px}
.pk-import-drop p{font-size:13px;font-weight:800;color:#334155;margin:0}
.pk-import-drop small{font-size:11px;color:#94a3b8;font-weight:700}
.pk-cols-mini{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px}
.pk-col-tag{padding:4px 10px;border-radius:8px;font-size:11px;font-weight:800;background:#f0eeff;color:var(--pk-c)}
.pk-col-tag.req{background:#fef2f2;color:#dc2626}
/* table pk */
.pk-table-wrap{overflow-x:auto}
.pk-tbl{width:100%;min-width:960px;border-collapse:collapse;font-size:12px}
.pk-tbl th{padding:10px 16px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.pk-tbl td{padding:12px 16px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.pk-tbl tr:last-child td{border-bottom:none}
.pk-tbl tbody tr:hover td{background:#fafafe}
.pk-tbl tr.is-selected td{background:#f8f7ff}
.pk-ref{font-size:14px;font-weight:900;color:var(--pk-c)}
.pk-sub{display:block;font-size:10px;color:#94a3b8;font-weight:700;margin-top:3px}
/* badges */
.pk-bdg{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:800;white-space:nowrap}
.pk-bdg:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.bdg-pending{background:#fffbeb;color:#d97706}
.bdg-depot{background:#eef2ff;color:#4f46e5}
.bdg-delivery{background:#eff6ff;color:#2563eb}
.bdg-success{background:#f0fdf4;color:#16a34a}
.bdg-verify{background:#fff7ed;color:#ea580c}
.bdg-return{background:#fef2f2;color:#dc2626}
.bdg-muted{background:#f8fafc;color:#64748b}
.bdg-pay-paid{background:#f0fdf4;color:#16a34a}
.bdg-pay-pending{background:#fffbeb;color:#d97706}
.bdg-pay-unpaid{background:#fef2f2;color:#dc2626}
/* icon btn */
.pk-icon-btn{width:32px;height:32px;border:none;border-radius:9px;background:#f8fafc;color:#64748b;cursor:pointer;display:grid;place-items:center;font-size:16px;transition:.15s ease;text-decoration:none;flex-shrink:0}
.pk-icon-btn:hover{background:#f0eeff;color:var(--pk-c)}
.pk-icon-btn.del:hover{background:#fef2f2;color:#dc2626}
/* bulk bar */
.pk-bulk-bar{display:flex;align-items:center;justify-content:space-between;padding:12px 20px;background:#f8f7ff;border-bottom:1px solid #e8edf5;gap:12px;flex-wrap:wrap}
.pk-bulk-btn{min-height:34px;padding:0 14px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-family:inherit;transition:.15s}
.pk-bulk-btn:hover:not(:disabled){background:#f0eeff;color:var(--pk-c);border-color:#c4b5fd}
.pk-bulk-btn:disabled{opacity:.4;cursor:not-allowed}
/* status choice boutons */
.pk-status-choice:hover{background:#f0eeff!important;border-color:#c4b5fd!important;color:var(--pk-c)!important}
.pk-status-choice.active{background:#f0eeff!important;border-color:var(--pk-c)!important;color:var(--pk-c)!important;box-shadow:0 0 0 2px rgba(46,33,97,.15)}
/* modal overlay centrage */
.orders-modal{display:grid;place-items:center;padding:20px}
@media(max-width:700px){.pk-form-row,.pk-form-row.cols3{grid-template-columns:1fr}}
</style>

<div class="orders-page">
    <div class="orders-head">
        <div class="orders-copy">
            <h1 class="orders-title">{{ $pageTitle }}</h1>
            
        </div>

        <div style="display:flex;gap:10px;align-items:center">
            <button type="button" onclick="document.getElementById('adminImportModal').style.display='flex'"
                style="min-height:42px;padding:0 16px;border-radius:13px;border:1.5px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:7px;font-family:inherit;transition:.15s"
                onmouseover="this.style.background='#f0eeff';this.style.borderColor='#c4b5fd';this.style.color='#4f46e5'"
                onmouseout="this.style.background='#fff';this.style.borderColor='#e2e8f0';this.style.color='#334155'">
                <i class="ti ti-file-upload"></i> Importer
            </button>
            <button type="button" class="pk-btn pk-orange" id="openCreateOrderModal" style="min-height:44px;border-radius:14px;font-size:13px">
                <i class="ti ti-plus"></i> Nouveau pick up
            </button>
        </div>
    </div>

    {{-- Modal Import CSV/Excel admin --}}
    <div id="adminImportModal"
         style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(15,20,40,.5);backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:16px"
         onclick="if(event.target===this)this.style.display='none'">
        <div style="background:#fff;border-radius:20px;width:min(520px,100%);box-shadow:0 24px 80px rgba(0,0,0,.22);overflow:hidden">
            <div style="padding:20px 24px 16px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between">
                <div>
                    <h3 style="font-size:17px;font-weight:900;color:#1e293b;margin:0">Importer des commandes</h3>
                    <p style="font-size:12px;font-weight:700;color:#94a3b8;margin:4px 0 0">Fichier Excel (.xlsx) ou CSV accepté</p>
                </div>
                <button onclick="document.getElementById('adminImportModal').style.display='none'"
                        style="width:34px;height:34px;border:none;border-radius:10px;background:#f8fafc;color:#64748b;cursor:pointer;font-size:18px;display:grid;place-items:center">
                    <i class="ti ti-x"></i>
                </button>
            </div>
            <div style="padding:24px">
                <form method="POST" action="{{ route('admin.orders.import') }}" enctype="multipart/form-data" id="adminImportForm">
                    @csrf
                    <div onclick="document.getElementById('adminImportFile').click()"
                         style="border:2px dashed #c4b5fd;border-radius:14px;padding:32px;text-align:center;background:#faf9ff;cursor:pointer;transition:.15s;margin-bottom:16px"
                         onmouseover="this.style.borderColor='#6366f1';this.style.background='#f5f3ff'"
                         onmouseout="this.style.borderColor='#c4b5fd';this.style.background='#faf9ff'">
                        <i class="ti ti-file-spreadsheet" style="font-size:38px;color:#a78bfa;display:block;margin-bottom:10px"></i>
                        <p style="font-size:13px;font-weight:800;color:#334155;margin:0">Cliquez pour choisir un fichier</p>
                        <small style="font-size:11px;font-weight:700;color:#94a3b8">Excel .xlsx ou CSV — max 5 Mo</small>
                        <div id="adminImportFileName" style="display:none;margin-top:10px;font-size:12px;font-weight:800;color:#6366f1"></div>
                    </div>
                    <input type="file" id="adminImportFile" name="file" accept=".xlsx,.xls,.csv" style="display:none"
                           onchange="document.getElementById('adminImportFileName').textContent='Fichier : '+this.files[0].name;document.getElementById('adminImportFileName').style.display='block'">
                    <div style="display:flex;gap:10px;justify-content:flex-end">
                        <button type="button" onclick="document.getElementById('adminImportModal').style.display='none'"
                                style="min-height:38px;padding:0 16px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit">
                            Annuler
                        </button>
                        <button type="submit"
                                style="min-height:38px;padding:0 18px;border-radius:10px;border:none;background:#4f46e5;color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:7px">
                            <i class="ti ti-upload"></i> Importer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($dashboardScopeMeta)
        <section class="orders-scope-card scope-{{ $dashboardScopeMeta['accent'] }}">
            <div class="orders-scope-copy">
                <span class="orders-scope-chip">{{ $dashboardScopeMeta['chip'] }}</span>
                <h2>{{ $dashboardScopeMeta['title'] }}</h2>
                <p>{{ $dashboardScopeMeta['subtitle'] }}</p>
            </div>

            <div class="orders-scope-side">
                <div class="orders-scope-metrics">
                    <span class="orders-scope-pill">{{ number_format($filteredSummary['count'] ?? 0, 0, ',', ' ') }} commande(s)</span>
                    <span class="orders-scope-pill">{{ number_format($filteredSummary['total'] ?? 0, 2, ',', ' ') }} DT</span>
                </div>

                <div class="orders-scope-actions">
                    <a href="{{ route('admin.dashboard') }}" class="orders-scope-link">Retour dashboard</a>
                    <button type="button" class="pk-btn pk-orange" id="openCreateOrderSecondary" style="min-height:40px;border-radius:13px">
                        <i class="ti ti-plus"></i> Nouveau pick up
                    </button>
                </div>
            </div>
        </section>
    @endif

    <section class="izo-orders-kpi">

    <article class="izo-order-kpi-card created">
        <div class="izo-order-kpi-icon">
            <i class="ti ti-calendar-plus"></i>
        </div>

        <div>
            <strong>{{ $summary['createdToday'] ?? 0 }}</strong>
            <span>Commandes créées aujourd'hui</span>
        </div>
    </article>

    <article class="izo-order-kpi-card pending">
        <div class="izo-order-kpi-icon">
            <i class="ti ti-clock-hour-4"></i>
        </div>

        <div>
            <strong>{{ $summary['pending'] ?? 0 }}</strong>
            <span>Commandes en attente</span>
        </div>
    </article>

    <article class="izo-order-kpi-card delivery">
        <div class="izo-order-kpi-icon">
            <i class="ti ti-truck-delivery"></i>
        </div>

        <div>
            <strong>{{ $summary['inDelivery'] ?? 0 }}</strong>
            <span>Commandes en livraison</span>
        </div>
    </article>

    <article class="izo-order-kpi-card delivered">
        <div class="izo-order-kpi-icon">
            <i class="ti ti-clipboard-check"></i>
        </div>

        <div>
            <strong>{{ $summary['deliveredToday'] ?? 0 }}</strong>
            <span>Livrées aujourd'hui</span>
        </div>
    </article>

</section>

    <section class="orders-filters-card">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="orders-filters">
            @if($dashboardScope)
                <input type="hidden" name="dashboard_scope" value="{{ $dashboardScope }}">
            @endif

            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                class="orders-input"
                placeholder="Rechercher ID, client, telephone, ville ou code-barres..."
            >

            <select name="status" class="orders-select">
                <option value="">Statut</option>
                @if($filters['status'] !== '' && !in_array($filters['status'], $statusOptions, true))
                    <option value="{{ $filters['status'] }}" selected>{{ $filters['status'] }}</option>
                @endif
                @foreach($statusOptions as $statusOption)
                    <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>{{ $statusOption }}</option>
                @endforeach
            </select>

            <select name="payment_status" class="orders-select">
                <option value="">Paiement</option>
                @foreach($paymentStatusOptions as $paymentOption)
                    <option value="{{ $paymentOption }}" @selected($filters['payment_status'] === $paymentOption)>{{ $paymentOption }}</option>
                @endforeach
            </select>

            <select name="shipper_id" class="orders-select">
                <option value="">Expediteur</option>
                @foreach($shippers as $shipper)
                    <option value="{{ $shipper->id }}" @selected($filters['shipper_id'] === (string) $shipper->id)>{{ $shipper->name }}</option>
                @endforeach
            </select>

            <select name="integration" class="orders-select">
                <option value="">Integration</option>
                <option value="with" @selected($filters['integration'] === 'with')>Avec integration</option>
                <option value="without" @selected($filters['integration'] === 'without')>Sans integration</option>
            </select>

            <div class="orders-filter-actions">
                <button type="submit" class="izo-premium-btn small">
                    <i class="ti ti-filter"></i>
                    <span>Filtrer</span>
                </button>
                <button type="button" class="izo-premium-btn small" id="openImportOrderModal">
                    <i class="ti ti-file-import"></i>
                    <span>Importer</span>
                </button>
                <button type="button" class="izo-premium-btn small" id="openExchangeOrderModal">
                    <i class="ti ti-repeat"></i>
                    <span>Echange</span>
                </button>
                <a href="{{ route('admin.orders.index') }}" class="orders-reset">Reinitialiser</a>
                <button type="button" class="izo-premium-btn small" data-open-create-order>
                    <i class="ti ti-plus"></i>
                    <span>Créer</span>
                </button>
            </div>
        </form>
    </section>

    <section style="background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05)">
        <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:10px">
            <div>
                <h3 style="font-size:15px;font-weight:800;color:#1e293b;margin:0">Mes pick up</h3>
                <p style="font-size:11px;font-weight:700;color:#94a3b8;margin:3px 0 0">
                    {{ number_format($orders->total(), 0, ',', ' ') }} résultat(s)
                    @if(($filteredSummary['total'] ?? 0) > 0)
                        · {{ number_format((float)($filteredSummary['total'] ?? 0), 3, ',', ' ') }} DT
                    @endif
                </p>
            </div>
        </div>

        @if($orders->count())
            {{-- Barre bulk --}}
            <form method="POST" data-bulk-form>
                @csrf
                <div class="pk-bulk-bar">
                    <div>
                        <strong style="font-size:13px;font-weight:800;color:var(--pk-c)">Actions groupées</strong>
                        <span style="display:block;font-size:11px;font-weight:700;color:#64748b" data-bulk-count>Aucune commande sélectionnée.</span>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <button type="submit" class="pk-bulk-btn"
                                formaction="{{ route('admin.orders.documents.manifest') }}"
                                formtarget="_blank" data-bulk-submit disabled>
                            <i class="ti ti-file-text"></i> Manifeste
                        </button>
                        <button type="submit" class="pk-bulk-btn"
                                formaction="{{ route('admin.orders.documents.delivery-notes') }}"
                                formtarget="_blank" data-bulk-submit disabled>
                            <i class="ti ti-file-invoice"></i> Bordereau
                        </button>
                        <button type="submit" class="pk-bulk-btn"
                                formaction="{{ route('admin.orders.export.excel') }}"
                                data-bulk-submit disabled>
                            <i class="ti ti-file-spreadsheet"></i> Excel
                        </button>
                    </div>
                </div>
                <div data-bulk-hidden-inputs></div>
            </form>

            <div class="pk-table-wrap">
                <table class="pk-tbl">
                    <thead>
                        <tr>
                            <th style="width:36px">
                                <input type="checkbox" data-bulk-select-all
                                       style="width:15px;height:15px;accent-color:var(--pk-c);cursor:pointer">
                            </th>
                            <th>Référence</th>
                            <th>Client</th>
                            <th>Expéditeur</th>
                            <th>Contenu</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Paiement</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            @php
                                $stCls = match($order->order_status) {
                                    'En attente'   => 'bdg-pending',
                                    'Au dépôt'     => 'bdg-depot',
                                    'En livraison' => 'bdg-delivery',
                                    'Livré'        => 'bdg-success',
                                    'À vérifier'   => 'bdg-verify',
                                    'Retour','Retour dépôt','Retour final','Retour reçu','Inter-retour' => 'bdg-return',
                                    default        => 'bdg-muted',
                                };
                                $payCls = match($order->payment_status) {
                                    'Payé'       => 'bdg-pay-paid',
                                    'En attente' => 'bdg-pay-pending',
                                    default      => 'bdg-pay-unpaid',
                                };
                            @endphp
                            <tr data-bulk-row>
                                <td style="width:36px">
                                    <input type="checkbox" class="orders-row-check"
                                           value="{{ $order->id }}" data-bulk-order-checkbox
                                           style="width:15px;height:15px;accent-color:var(--pk-c);cursor:pointer">
                                </td>
                                <td>
                                    <span class="pk-ref">#{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}</span>
                                    @if($order->external_barcode)
                                        <span class="pk-sub">{{ $order->external_barcode }}</span>
                                    @endif
                                </td>
                                <td>
                                    <strong style="font-weight:800">{{ $order->client_name }}</strong>
                                    <span class="pk-sub">{{ $order->phone ?: '–' }}</span>
                                    <span class="pk-sub">{{ $order->city }}{{ $order->locality ? ' · '.$order->locality : '' }}</span>
                                </td>
                                <td>
                                    <strong style="font-weight:800">{{ $order->sender ?: ($order->shipper?->name ?: '–') }}</strong>
                                    <span class="pk-sub">{{ $order->shipper?->phone ?: '' }}</span>
                                </td>
                                <td style="max-width:140px">
                                    <span style="font-weight:800">{{ Str::limit($order->content ?? '', 30) }}</span>
                                    @if($order->package_type)
                                        <span class="pk-sub">{{ $order->package_type }}</span>
                                    @endif
                                </td>
                                <td>
                                    <strong style="font-size:14px;font-weight:900;color:#1e293b">
                                        {{ number_format((float)$order->total, 3, ',', ' ') }} DT
                                    </strong>
                                </td>
                                <td><span class="pk-bdg {{ $stCls }}">{{ $order->order_status }}</span></td>
                                <td><span class="pk-bdg {{ $payCls }}">{{ $order->payment_status }}</span></td>
                                <td style="white-space:nowrap;color:#94a3b8;font-size:11px;font-weight:700">
                                    {{ optional($order->created_at)->format('d/m/Y') }}<br>
                                    {{ optional($order->created_at)->format('H:i') }}
                                </td>
                                <td>
                                    <div style="display:flex;gap:5px;flex-wrap:wrap">
                                        <button type="button" class="pk-icon-btn"
                                                data-open-url="{{ request()->fullUrlWithQuery(['open_order' => $order->id, 'open_action' => 'view']) }}"
                                                onclick="return window.__handleAdminOrderActionClick(this, 'view', '{{ $order->id }}')"
                                                data-order-action="view" data-order-id="{{ $order->id }}" title="Voir">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                        <button type="button" class="pk-icon-btn"
                                                data-open-url="{{ request()->fullUrlWithQuery(['open_order' => $order->id, 'open_action' => 'edit']) }}"
                                                onclick="return window.__handleAdminOrderActionClick(this, 'edit', '{{ $order->id }}')"
                                                data-order-action="edit" data-order-id="{{ $order->id }}" title="Modifier">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                        <button type="button" class="pk-icon-btn"
                                                data-open-url="{{ request()->fullUrlWithQuery(['open_order' => $order->id, 'open_action' => 'status']) }}"
                                                onclick="return window.__handleAdminOrderActionClick(this, 'status', '{{ $order->id }}')"
                                                data-order-action="status" data-order-id="{{ $order->id }}" title="Statut">
                                            <i class="ti ti-list-check"></i>
                                        </button>
                                        <button type="button" class="pk-icon-btn"
                                                data-open-url="{{ request()->fullUrlWithQuery(['open_order' => $order->id, 'open_action' => 'sensitive']) }}"
                                                onclick="return window.__handleAdminOrderActionClick(this, 'sensitive', '{{ $order->id }}')"
                                                data-order-action="sensitive" data-order-id="{{ $order->id }}" title="Sensible">
                                            <i class="ti ti-settings-2"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}"
                                              onsubmit="return confirm('Supprimer ce pick up ?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="pk-icon-btn del" title="Supprimer">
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

            <div style="padding:14px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;font-size:12px;font-weight:700;color:#64748b;border-top:1px solid #f1f5f9">
                <span>{{ $orders->firstItem() }}–{{ $orders->lastItem() }} sur {{ $orders->total() }}</span>
                <div style="display:flex;gap:6px;align-items:center">
                    @if($orders->onFirstPage())
                        <span style="opacity:.4;min-width:34px;height:34px;border-radius:10px;border:1px solid #e2e8f0;display:inline-flex;align-items:center;justify-content:center"><i class="ti ti-chevron-left"></i></span>
                    @else
                        <a href="{{ $orders->previousPageUrl() }}" style="min-width:34px;height:34px;border-radius:10px;border:1px solid #e2e8f0;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;color:#334155"><i class="ti ti-chevron-left"></i></a>
                    @endif
                    @foreach($orders->getUrlRange(max(1,$orders->currentPage()-2),min($orders->lastPage(),$orders->currentPage()+2)) as $page => $url)
                        @if($page==$orders->currentPage())
                            <span style="min-width:34px;height:34px;border-radius:10px;background:var(--pk-c);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:12px">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" style="min-width:34px;height:34px;border-radius:10px;border:1px solid #e2e8f0;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;color:#334155;font-weight:800;font-size:12px">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if($orders->hasMorePages())
                        <a href="{{ $orders->nextPageUrl() }}" style="min-width:34px;height:34px;border-radius:10px;border:1px solid #e2e8f0;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;color:#334155"><i class="ti ti-chevron-right"></i></a>
                    @else
                        <span style="opacity:.4;min-width:34px;height:34px;border-radius:10px;border:1px solid #e2e8f0;display:inline-flex;align-items:center;justify-content:center"><i class="ti ti-chevron-right"></i></span>
                    @endif
                </div>
            </div>
        @else
            <div style="padding:40px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700">
                <i class="ti ti-package-off" style="font-size:40px;display:block;margin-bottom:10px;opacity:.4"></i>
                Aucun pick up pour ces critères
            </div>
        @endif
    </section>
</div>

{{-- ═══ MODALE CRÉATION PICK UP (style expéditeur) ═══ --}}
<div class="orders-modal" id="createOrderModal">
    <div class="pk-modal-inner">
        <div class="pk-modal-head">
            <div>
                <h3>Nouveau pick up</h3>
                <p>Remplissez les infos ou importez un fichier Excel/CSV</p>
            </div>
            <button type="button" class="pk-close-btn" data-close-modal="createOrderModal">
                <i class="ti ti-x"></i>
            </button>
        </div>
        <div class="pk-modal-body">

            {{-- Onglets --}}
            <div class="pk-tabs">
                <button class="pk-tab active" id="pkTabManual" type="button" onclick="pkSwitchTab('manual')">
                    <i class="ti ti-pencil"></i> Saisie manuelle
                </button>
                <button class="pk-tab" id="pkTabImport" type="button" onclick="pkSwitchTab('import')">
                    <i class="ti ti-file-spreadsheet"></i> Import Excel / CSV
                </button>
            </div>

            {{-- ── Panel saisie manuelle ── --}}
            <div class="pk-tab-panel active" id="pkPanelManual">
                <form method="POST" action="{{ route('admin.orders.store') }}" id="createOrderForm">
                    @csrf
                    <input type="hidden" name="form_context" value="create">
                    <input type="hidden" name="exchange_source_order_id" id="create_exchange_source_order_id" value="{{ old('exchange_source_order_id') }}">
                    {{-- champs caches utilises par l'auto-fill echange --}}
                    <input type="hidden" name="notes"               id="create_notes"               value="{{ old('notes') }}">
                    <input type="hidden" name="internal_reference"  id="create_internal_reference"  value="{{ old('internal_reference') }}">
                    <input type="hidden" name="external_barcode"    id="create_external_barcode"    value="{{ old('external_barcode') }}">

                    {{-- Expediteur (admin uniquement) --}}
                    <div class="pk-form-row full" style="margin-bottom:14px">
                        <div class="pk-form-group">
                            <label>Expediteur <span class="req">*</span></label>
                            <select name="shipper_id" id="create_shipper_id" class="pk-form-select"
                                    required {{ $shippers->isEmpty() ? 'disabled' : '' }}>
                                <option value="">{{ $shippers->isEmpty() ? 'Aucun expediteur actif' : 'Selectionner un expediteur...' }}</option>
                                @foreach($shippers as $shipper)
                                    <option value="{{ $shipper->id }}" @selected((string) old('shipper_id') === (string) $shipper->id)>
                                        {{ $shipper->name }}{{ $shipper->email ? ' - ' . $shipper->email : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Commande d'echange --}}
                    <div class="pk-exchange-box">
                        <label class="pk-check-item" style="margin:0;gap:10px;align-items:flex-start">
                            <input type="checkbox" name="is_exchange" id="create_is_exchange" value="1"
                                   {{ old('is_exchange') ? 'checked' : '' }}
                                   style="width:18px;height:18px;accent-color:var(--pk-c);margin-top:2px;cursor:pointer">
                            <div>
                                <span style="font-size:13px;font-weight:900;color:var(--pk-c)">Commande d'echange</span>
                                <span style="display:block;font-size:11px;font-weight:700;color:#7c3aed;margin-top:2px">
                                    Les frais de livraison sont supprimes. Entrez le telephone pour recuperer les infos client automatiquement.
                                </span>
                            </div>
                        </label>
                    </div>

                    {{-- Source echange preview --}}
                    <div id="createExchangeSourcePreview"
                         style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 14px;margin-bottom:12px;font-size:12px;font-weight:700;color:#334155"
                         @if(!old('exchange_source_order_id')) hidden @endif>
                        <strong style="display:block;margin-bottom:4px;color:var(--pk-c)">Commande source d'echange</strong>
                        <span id="createExchangeSourcePreviewText">
                            @if(old('exchange_source_order_id'))
                                Liaison source #{{ str_pad((string) old('exchange_source_order_id'), 7, '0', STR_PAD_LEFT) }} en attente de chargement.
                            @endif
                        </span>
                        <div style="display:flex;gap:8px;margin-top:8px">
                            <button type="button" class="pk-btn pk-secondary" id="changeCreateExchangeSource"
                                    style="min-height:28px;font-size:11px;padding:0 10px">Choisir une autre source</button>
                            <button type="button" class="pk-btn pk-secondary" id="clearCreateExchangeSource"
                                    style="min-height:28px;font-size:11px;padding:0 10px;color:#94a3b8">Retirer la liaison</button>
                        </div>
                    </div>

                    {{-- Telephone + Nom client --}}
                    <div class="pk-form-row">
                        <div class="pk-form-group">
                            <label>Telephone <span class="req">*</span></label>
                            <input type="text" name="phone" id="create_phone" class="pk-form-input"
                                   value="{{ old('phone') }}" placeholder="22 111 222" required>
                        </div>
                        <div class="pk-form-group">
                            <label>Nom client <span class="req">*</span></label>
                            <input type="text" name="client_name" id="create_client_name" class="pk-form-input"
                                   value="{{ old('client_name') }}" placeholder="Sarra Ben Salem" required>
                        </div>
                    </div>

                    {{-- Gouvernorat + Localite --}}
                    <div class="pk-form-row">
                        <div class="pk-form-group">
                            <label>Gouvernorat <span class="req">*</span></label>
                            <select name="city" id="create_city" class="pk-form-select" required>
                                <option value="">Selectionner...</option>
                                @foreach($cityOptions as $c)
                                    <option value="{{ $c }}" {{ old('city') === $c ? 'selected' : '' }}>{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pk-form-group">
                            <label>Localite / zone</label>
                            <select name="locality" id="create_locality" class="pk-form-select">
                                <option value="">Choisir le gouvernorat d'abord</option>
                            </select>
                        </div>
                    </div>

                    {{-- Adresse --}}
                    <div class="pk-form-row full">
                        <div class="pk-form-group">
                            <label>Adresse complete</label>
                            <input type="text" name="address" id="create_address" class="pk-form-input"
                                   value="{{ old('address') }}" placeholder="Rue, numero, etage...">
                        </div>
                    </div>

                    <div class="pk-section-title">Colis & Montant</div>

                    {{-- Type + Frais livraison + COD --}}
                    <div class="pk-form-row cols3">
                        <div class="pk-form-group">
                            <label>Type de colis <span class="req">*</span></label>
                            <select name="package_type" id="create_package_type" class="pk-form-select" required>
                                <option value="">Choisir...</option>
                                @foreach($packageTypeOptions as $pt)
                                    <option value="{{ $pt }}" {{ old('package_type') === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pk-form-group" id="pkAdminPriceGroup">
                            <label>Frais livraison (DT)</label>
                            <input type="number" name="package_price" id="pkAdminPackagePrice" class="pk-form-input"
                                   value="{{ old('package_price', '7') }}" min="0" step="0.001" placeholder="7.000">
                        </div>
                        <div class="pk-form-group">
                            <label>Montant COD (DT) <span class="req">*</span></label>
                            <input type="number" name="total" id="create_total" class="pk-form-input"
                                   value="{{ old('total') }}" min="0" step="0.001" placeholder="0.000" required>
                        </div>
                    </div>

                    {{-- Quantite + Colis + Articles --}}
                    <div class="pk-form-row cols3">
                        <div class="pk-form-group">
                            <label>Quantite <span class="req">*</span></label>
                            <input type="number" name="quantity" id="create_quantity" class="pk-form-input"
                                   value="{{ old('quantity', 1) }}" min="1" step="1" required>
                        </div>
                        <div class="pk-form-group">
                            <label>Nombre de colis <span class="req">*</span></label>
                            <input type="number" name="package_count" id="create_package_count" class="pk-form-input"
                                   value="{{ old('package_count', 1) }}" min="1" step="1" required>
                        </div>
                        <div class="pk-form-group">
                            <label>Nombre d'articles</label>
                            <input type="number" name="items_count" id="create_items_count" class="pk-form-input"
                                   value="{{ old('items_count', 1) }}" min="1" step="1">
                        </div>
                    </div>

                    {{-- Contenu + Note privee --}}
                    <div class="pk-form-row">
                        <div class="pk-form-group">
                            <label>Contenu du colis <span class="req">*</span></label>
                            <input type="text" name="content" id="create_content" class="pk-form-input"
                                   value="{{ old('content') }}" placeholder="Vetements, electronique..." required>
                        </div>
                        <div class="pk-form-group">
                            <label>Note privee</label>
                            <input type="text" name="private_note" id="create_private_note" class="pk-form-input"
                                   value="{{ old('private_note') }}" placeholder="Info interne...">
                        </div>
                    </div>

                    {{-- Options --}}
                    <div class="pk-form-row full">
                        <div class="pk-check-row">
                            <label class="pk-check-item">
                                <input type="checkbox" name="allow_open" id="create_allow_open" value="1" {{ old('allow_open') ? 'checked' : '' }}>
                                Ouverture autorisee
                            </label>
                            <label class="pk-check-item">
                                <input type="checkbox" name="fragile" id="create_fragile" value="1" {{ old('fragile') ? 'checked' : '' }}>
                                Fragile
                            </label>
                            {{-- Livraison gratuite supprimée --}}
                            <input type="hidden" name="free_delivery" id="create_free_delivery" value="0">
                        </div>
                    </div>

                    <div class="pk-modal-foot">
                        <button type="button" class="pk-btn pk-secondary" data-close-modal="createOrderModal">Annuler</button>
                        <button type="submit" class="pk-btn pk-orange" {{ $shippers->isEmpty() ? 'disabled' : '' }}>
                            <i class="ti ti-plus"></i> Creer le pick up
                        </button>
                    </div>
                </form>
            </div>

            {{-- Panel import --}}
            <div class="pk-tab-panel" id="pkPanelImport">
                <form method="POST" action="{{ route('admin.orders.import') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="form_context" value="import">

                    {{-- Expediteur par defaut --}}
                    <div class="pk-form-row full" style="margin-bottom:14px">
                        <div class="pk-form-group">
                            <label>Expediteur par defaut</label>
                            <select name="default_shipper_id" class="pk-form-select">
                                <option value="">Detecter depuis le fichier</option>
                                @foreach($shippers as $shipper)
                                    <option value="{{ $shipper->id }}">
                                        {{ $shipper->name }}{{ $shipper->email ? ' - ' . $shipper->email : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pk-import-drop" onclick="document.getElementById('pkAdminImportFile').click()">
                        <i class="ti ti-file-spreadsheet"></i>
                        <p>Cliquez ou glissez votre fichier ici</p>
                        <small>Excel (.xlsx) ou CSV (.csv) acceptés — max 5 Mo</small>
                        <div id="pkAdminImportFileName" style="margin-top:10px;font-size:12px;font-weight:800;color:var(--pk-c);display:none"></div>
                    </div>
                    <input type="file" id="pkAdminImportFile" name="file" accept=".xlsx,.xls,.csv" style="display:none"
                           onchange="let el=document.getElementById('pkAdminImportFileName');el.textContent='Fichier : '+this.files[0].name;el.style.display='block'">

                    <p style="font-size:12px;font-weight:800;color:#334155;margin-bottom:8px">Colonnes reconnues :</p>
                    <div class="pk-cols-mini">
                        <span class="pk-col-tag req">telephone</span>
                        <span class="pk-col-tag req">nom</span>
                        <span class="pk-col-tag req">ville</span>
                        <span class="pk-col-tag req">montant_total</span>
                        <span class="pk-col-tag req">contenu</span>
                        <span class="pk-col-tag">localite</span>
                        <span class="pk-col-tag">adresse</span>
                        <span class="pk-col-tag">type_colis</span>
                        <span class="pk-col-tag">expediteur_email</span>
                    </div>

                    <div class="pk-modal-foot">
                        <button type="button" class="pk-btn pk-secondary" data-close-modal="createOrderModal">Annuler</button>
                        <button type="submit" class="pk-btn pk-primary">
                            <i class="ti ti-upload"></i> Importer
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

{{-- ══ MODAL IMPORT — style pk pick up ══ --}}
<div class="orders-modal" id="importOrderModal">
    <div class="pk-modal-inner" style="width:min(720px,100%)">
        <div class="pk-modal-head">
            <div>
                <h3 style="font-size:19px;font-weight:900;color:#1e293b;margin:0">Importer des commandes</h3>
                <p>Fichier CSV ou Excel — l'expéditeur peut être détecté depuis le fichier ou forcé pour toutes les lignes.</p>
            </div>
            <button type="button" class="pk-close-btn" data-close-modal="importOrderModal"><i class="ti ti-x"></i></button>
        </div>

        <form method="POST" action="{{ route('admin.orders.import') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="form_context" value="import">

            <div class="pk-modal-body">

                {{-- Zone de dépôt fichier --}}
                <div class="pk-import-drop" onclick="document.getElementById('import_file_pk').click()">
                    <i class="ti ti-file-spreadsheet"></i>
                    <p>Cliquez ou glissez votre fichier ici</p>
                    <small>Excel (.xlsx, .xls) ou CSV — max 5 Mo</small>
                    <div id="importFilePkName" style="margin-top:10px;font-size:13px;font-weight:800;color:var(--pk-c);display:none"></div>
                </div>
                <input type="file" id="import_file_pk" name="file" accept=".csv,.xlsx,.xls" style="display:none" required
                       onchange="let el=document.getElementById('importFilePkName');el.textContent='✓ '+this.files[0].name;el.style.display='block'">

                {{-- Colonnes requises --}}
                <p style="font-size:12px;font-weight:800;color:#334155;margin-bottom:8px">Colonnes reconnues :</p>
                <div class="pk-cols-mini">
                    <span class="pk-col-tag req">nom</span>
                    <span class="pk-col-tag req">telephone</span>
                    <span class="pk-col-tag req">ville</span>
                    <span class="pk-col-tag req">montant_total</span>
                    <span class="pk-col-tag req">contenu</span>
                    <span class="pk-col-tag">expediteur</span>
                    <span class="pk-col-tag">expediteur_email</span>
                    <span class="pk-col-tag">depot</span>
                    <span class="pk-col-tag">code_barres_externe</span>
                    <span class="pk-col-tag">commande_source_id</span>
                    <span class="pk-col-tag">reference_interne</span>
                </div>

                <div class="pk-section-title">Configuration optionnelle</div>

                {{-- Expéditeur + Dépôt --}}
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Expéditeur par défaut</label>
                        <select name="default_shipper_id" id="import_default_shipper_id" class="pk-form-select">
                            <option value="">Détecter depuis le fichier</option>
                            @foreach($shippers as $shipper)
                                <option value="{{ $shipper->id }}" @selected((string) old('default_shipper_id') === (string) $shipper->id)>
                                    {{ $shipper->name }}{{ $shipper->email ? ' – ' . $shipper->email : '' }}
                                </option>
                            @endforeach
                        </select>
                        <span style="font-size:11px;color:#94a3b8;font-weight:700;margin-top:4px;display:block">Force un expéditeur pour toutes les lignes</span>
                    </div>
                    <div class="pk-form-group">
                        <label>Dépôt par défaut</label>
                        <select name="default_depot_id" id="import_default_depot_id" class="pk-form-select">
                            <option value="">Dépôt principal automatique</option>
                            @foreach($depotSelectOptions as $depot)
                                <option value="{{ $depot->id }}" @selected((string) old('default_depot_id') === (string) $depot->id)>
                                    {{ $depot->displayLabel() }}
                                </option>
                            @endforeach
                        </select>
                        <span style="font-size:11px;color:#94a3b8;font-weight:700;margin-top:4px;display:block">Quand la colonne dépôt est absente</span>
                    </div>
                </div>

                {{-- Règles --}}
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 14px;font-size:12px;font-weight:700;color:#64748b">
                    <i class="ti ti-info-circle" style="color:var(--pk-c)"></i>
                    Les lignes valides sont créées · Les lignes invalides sont ignorées avec détail dans le message de retour.
                    Si <code>commande_source_id</code> est fournie, la commande est automatiquement liée à sa source d'échange.
                </div>

                <div class="pk-modal-foot">
                    <button type="button" class="pk-btn pk-secondary" data-close-modal="importOrderModal">Annuler</button>
                    <button type="submit" class="pk-btn pk-primary">
                        <i class="ti ti-upload"></i> Lancer l'import
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ══ MODAL ÉCHANGE — style pk pick up ══ --}}
<div class="orders-modal" id="exchangeOrderModal">
    <div class="pk-modal-inner" style="width:min(720px,100%)">
        <div class="pk-modal-head">
            <div>
                <h3 style="font-size:19px;font-weight:900;color:#1e293b;margin:0">Commande d'échange</h3>
                <p>Recherchez la commande source, sélectionnez-la — le formulaire de création sera pré-rempli.</p>
            </div>
            <button type="button" class="pk-close-btn" data-close-modal="exchangeOrderModal"><i class="ti ti-x"></i></button>
        </div>

        <div class="pk-modal-body">

            {{-- Barre de recherche --}}
            <div class="pk-section-title" style="margin-top:0;padding-top:0;border-top:none">Recherche source</div>
            <div style="display:grid;grid-template-columns:1fr auto auto;gap:8px;align-items:end;margin-bottom:10px">
                <div class="pk-form-group">
                    <label>ID, client, téléphone, ville ou code-barres</label>
                    <input type="text" id="exchangeSearchInput" class="pk-form-input"
                           placeholder="Ex : 125, 22334455, client, barcode..."
                           autocomplete="off" style="font-size:14px">
                </div>
                <button type="button" class="pk-btn pk-secondary" id="exchangeCameraScanButton" style="min-height:40px">
                    <i class="ti ti-camera"></i> Scanner
                </button>
                <button type="button" class="pk-btn pk-primary" id="exchangeSearchButton" style="min-height:40px">
                    <i class="ti ti-search"></i> Rechercher
                </button>
            </div>
            <div style="font-size:11px;font-weight:700;color:#94a3b8;margin-bottom:16px">
                <i class="ti ti-info-circle" style="color:var(--pk-c)"></i>
                Douchette : placez le curseur dans le champ ci-dessus et scannez directement.
            </div>

            {{-- Scanner caméra --}}
            <div id="exchangeScannerPanel" style="display:none;margin-bottom:14px;border:2px dashed #c4b5fd;border-radius:14px;padding:16px;background:#faf9ff">
                <div style="font-size:13px;font-weight:800;color:#2e2161;margin-bottom:10px">
                    <i class="ti ti-camera"></i> Scan caméra — Cadrez le code-barres au centre
                </div>
                <div style="position:relative;overflow:hidden;border-radius:12px;background:#07142f;min-height:200px">
                    <video id="exchangeScannerVideo" playsinline muted style="display:block;width:100%;height:200px;object-fit:cover"></video>
                    <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none">
                        <div style="width:min(260px,72%);height:100px;border-radius:12px;border:2px solid rgba(255,255,255,.9);box-shadow:0 0 0 9999px rgba(7,20,47,.25)"></div>
                    </div>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:10px">
                    <span id="exchangeScannerStatus" style="font-size:12px;font-weight:700;color:#334155">Scanner prêt.</span>
                    <button type="button" id="exchangeCloseScannerButton" class="pk-btn pk-secondary" style="min-height:30px;font-size:11px;padding:0 10px">
                        <i class="ti ti-x"></i> Fermer le scan
                    </button>
                </div>
            </div>

            {{-- Résultats --}}
            <div class="pk-section-title">Résultats</div>
            <div id="exchangeSearchResults" style="max-height:320px;overflow-y:auto">
                <div style="padding:16px;text-align:center;color:#94a3b8;font-size:12px;font-weight:700;background:#f8fafc;border-radius:12px;border:1px dashed #e2e8f0">
                    <i class="ti ti-search" style="font-size:22px;display:block;margin-bottom:6px;opacity:.4"></i>
                    Lancez une recherche pour afficher les commandes compatibles avec un échange.
                </div>
            </div>

            <div class="pk-modal-foot">
                <button type="button" class="pk-btn pk-secondary" data-close-modal="exchangeOrderModal">Fermer</button>
                <button type="button" class="pk-btn pk-primary" id="openCreateOrderFromExchange">
                    <i class="ti ti-plus"></i> Créer sans source
                </button>
            </div>
        </div>
    </div>
</div>
<div class="orders-modal" id="viewOrderModal">
    <div class="orders-modal-panel">
        <div class="orders-modal-head">
            <div>
                <div class="orders-modal-title" id="viewOrderTitleRow"></div>
                <p>Vue detaillee de la commande, de ses informations systeme et de son historique d'actions.</p>
            </div>
            <button type="button" class="orders-modal-close" data-close-modal="viewOrderModal">×</button>
        </div>

        <div class="orders-modal-body">
            <div class="orders-grid two">
                <div class="orders-card">
                    <h4>Informations client</h4>
                    <div class="orders-kv" id="viewClientInfo"></div>
                </div>
                <div class="orders-card">
                    <h4>Expediteur</h4>
                    <div class="orders-kv" id="viewShipperInfo"></div>
                </div>
            </div>

            <div class="orders-grid two">
                <div class="orders-card">
                    <h4>Details de la commande</h4>
                    <div class="orders-kv" id="viewOrderDetails"></div>
                </div>
                <div class="orders-card">
                    <h4>Informations systeme</h4>
                    <div class="orders-kv" id="viewSystemInfo"></div>
                </div>
            </div>

            <div class="orders-grid two">
                <div class="orders-card">
                    <h4>Horodatage</h4>
                    <div class="orders-kv" id="viewTimingInfo"></div>
                </div>
                <div class="orders-card">
                    <h4>Informations supplementaires</h4>
                    <div class="orders-kv" id="viewAdditionalInfo"></div>
                </div>
            </div>

            <div class="orders-card">
                <h4>Historique de la commande</h4>
                <div class="orders-history" id="viewOrderHistory"></div>
            </div>

            <div class="orders-modal-actions">
                <button type="button" class="action-btn secondary" data-close-modal="viewOrderModal">Fermer</button>
            </div>
        </div>
    </div>
</div>

{{-- ══ MODAL ÉDITION — style pk pick up ══ --}}
<div class="orders-modal" id="editOrderModal">
    <div class="pk-modal-inner" style="width:min(820px,100%)">
        <div class="pk-modal-head">
            <div>
                <h3 id="editOrderTitleLabel" style="font-size:18px;font-weight:900;color:#1e293b;margin:0">Modifier le pick up</h3>
                <div id="editOrderTitleRow" style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap"></div>
            </div>
            <button type="button" class="pk-close-btn" data-close-modal="editOrderModal"><i class="ti ti-x"></i></button>
        </div>

        <form method="POST" id="editOrderForm">
            @csrf @method('PUT')
            <input type="hidden" name="form_context" id="editFormContext" value="">

            <div class="pk-modal-body">

                {{-- Expéditeur --}}
                <div class="pk-form-row full" style="margin-bottom:14px">
                    <div class="pk-form-group">
                        <label>Expéditeur <span class="req">*</span></label>
                        <select name="shipper_id" id="edit_shipper_id" class="pk-form-select" required>
                            <option value="">Sélectionner un expéditeur</option>
                            @foreach($shippers as $shipper)
                                <option value="{{ $shipper->id }}">{{ $shipper->name }}{{ $shipper->email ? ' – ' . $shipper->email : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Téléphone + Nom --}}
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Téléphone <span class="req">*</span></label>
                        <input type="text" name="phone" id="edit_phone" class="pk-form-input" placeholder="22 111 222" required>
                    </div>
                    <div class="pk-form-group">
                        <label>Nom client <span class="req">*</span></label>
                        <input type="text" name="client_name" id="edit_client_name" class="pk-form-input" placeholder="Sarra Ben Salem" required>
                    </div>
                </div>

                {{-- Gouvernorat + Localité --}}
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Gouvernorat <span class="req">*</span></label>
                        <select name="city" id="edit_city" class="pk-form-select" required>
                            <option value="">Sélectionner...</option>
                            @foreach($cityOptions as $c)
                                <option value="{{ $c }}">{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pk-form-group">
                        <label>Localité / zone</label>
                        <select name="locality" id="edit_locality" class="pk-form-select">
                            <option value="">Choisir le gouvernorat d'abord</option>
                        </select>
                    </div>
                </div>

                {{-- Adresse --}}
                <div class="pk-form-row full">
                    <div class="pk-form-group">
                        <label>Adresse complète</label>
                        <input type="text" name="address" id="edit_address" class="pk-form-input" placeholder="Rue, numéro, étage...">
                    </div>
                </div>

                <div class="pk-section-title">Colis & Montant</div>

                {{-- Type + Montant + Quantité --}}
                <div class="pk-form-row cols3">
                    <div class="pk-form-group">
                        <label>Type de colis <span class="req">*</span></label>
                        <select name="package_type" id="edit_package_type" class="pk-form-select">
                            <option value="">Choisir...</option>
                            @foreach($packageTypeOptions as $pt)
                                <option value="{{ $pt }}">{{ $pt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pk-form-group">
                        <label>Montant COD (DT) <span class="req">*</span></label>
                        <input type="number" step="0.001" min="0" name="total" id="edit_total" class="pk-form-input" placeholder="0.000" required>
                    </div>
                    <div class="pk-form-group">
                        <label>Quantité <span class="req">*</span></label>
                        <input type="number" min="1" name="quantity" id="edit_quantity" class="pk-form-input" required>
                    </div>
                </div>

                {{-- Nb colis + Nb articles --}}
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Nombre de colis <span class="req">*</span></label>
                        <input type="number" min="1" name="package_count" id="edit_package_count" class="pk-form-input" required>
                    </div>
                    <div class="pk-form-group">
                        <label>Nombre d'articles</label>
                        <input type="number" min="1" name="items_count" id="edit_items_count" class="pk-form-input">
                    </div>
                </div>

                {{-- Contenu + Ref interne --}}
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Contenu du colis</label>
                        <input type="text" name="content" id="edit_content" class="pk-form-input" placeholder="Vêtements, électronique...">
                    </div>
                    <div class="pk-form-group">
                        <label>Référence interne</label>
                        <input type="text" name="internal_reference" id="edit_internal_reference" class="pk-form-input">
                    </div>
                </div>

                {{-- Instructions --}}
                <div class="pk-form-row full">
                    <div class="pk-form-group">
                        <label>Instructions de livraison</label>
                        <input type="text" name="notes" id="edit_notes" class="pk-form-input" placeholder="Instructions, étage, repère...">
                    </div>
                </div>

                {{-- Champs cachés (compatibilité JS et envoi correct) --}}
                <div style="display:none">
                    <textarea name="private_note" id="edit_private_note"></textarea>
                    <input type="text" name="external_barcode" id="edit_external_barcode">
                    <input type="checkbox" id="edit_allow_open" name="allow_open" value="1">
                    <input type="checkbox" id="edit_fragile" name="fragile" value="1">
                    <input type="checkbox" id="edit_free_delivery" name="free_delivery" value="1">
                    <input type="checkbox" id="edit_is_exchange" name="is_exchange" value="1">
                </div>

                <div class="pk-modal-foot">
                    <button type="button" class="pk-btn pk-secondary" data-close-modal="editOrderModal">Annuler</button>
                    <button type="submit" class="pk-btn pk-primary">
                        <i class="ti ti-check"></i> Enregistrer les modifications
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ══ MODAL STATUT — style pk pick up ══ --}}
<div class="orders-modal" id="statusOrderModal">
    <div class="pk-modal-inner" style="width:min(620px,100%)">
        <div class="pk-modal-head">
            <div>
                <h3 style="font-size:18px;font-weight:900;color:#1e293b;margin:0">Changer le statut</h3>
                <div id="statusOrderTitleRow" style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap;align-items:center"></div>
            </div>
            <button type="button" class="pk-close-btn" data-close-modal="statusOrderModal"><i class="ti ti-x"></i></button>
        </div>

        <form method="POST" id="statusOrderForm">
            @csrf @method('PUT')
            <input type="hidden" name="form_context" id="statusFormContext" value="">
            <input type="hidden" name="order_status" id="status_order_status" required>

            <div class="pk-modal-body">
                <div class="pk-section-title" style="margin-top:0;padding-top:0;border-top:none">Nouveau statut</div>

                {{-- Grille de statuts --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px">
                    @php
                        $stMap = [
                            'En attente'   => ['bdg-pending', '●'],
                            'Au dépôt'     => ['bdg-depot',   '●'],
                            'En livraison' => ['bdg-delivery','●'],
                            'À vérifier'   => ['bdg-verify',  '●'],
                            'Livré'        => ['bdg-success', '●'],
                            'Retour'       => ['bdg-return',  '●'],
                            'Retour dépôt' => ['bdg-return',  '●'],
                            'Retour final' => ['bdg-return',  '●'],
                            'Retour reçu'  => ['bdg-return',  '●'],
                            'Inter-dépôt'  => ['bdg-muted',   '●'],
                            'Inter-retour' => ['bdg-muted',   '●'],
                        ];
                    @endphp
                    @foreach($statusOptions as $st)
                    @php $sc = $stMap[$st] ?? ['bdg-muted','●']; @endphp
                    <button type="button"
                            class="pk-status-choice"
                            id="stChoice_{{ Str::slug($st) }}"
                            data-status-target="status_order_status"
                            data-status-kind="status"
                            data-value="{{ $st }}"
                            style="display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:12px;border:1.5px solid #e2e8f0;background:#f8fafc;cursor:pointer;font-size:13px;font-weight:800;color:#334155;transition:.15s;text-align:left;font-family:inherit">
                        <span class="pk-bdg {{ $sc[0] }}" style="padding:2px 8px;font-size:11px">{{ $st }}</span>
                    </button>
                    @endforeach
                </div>

                {{-- Sous-statut + note --}}
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Sous-statut (optionnel)</label>
                        <input type="text" name="sub_status" id="status_sub_status" class="pk-form-input"
                               placeholder="Pas de réponse, client reporté, adresse incomplète...">
                    </div>
                    <div class="pk-form-group">
                        <label>Note interne (optionnel)</label>
                        <input type="text" name="private_note" id="status_private_note" class="pk-form-input"
                               placeholder="Note sur ce changement...">
                    </div>
                </div>

                <div class="pk-modal-foot">
                    <button type="button" class="pk-btn pk-secondary" data-close-modal="statusOrderModal">Annuler</button>
                    <button type="submit" class="pk-btn pk-primary">
                        <i class="ti ti-check"></i> Enregistrer le statut
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ══ MODAL CHAMPS SENSIBLES — style pk pick up ══ --}}
<div class="orders-modal" id="sensitiveOrderModal">
    <div class="pk-modal-inner" style="width:min(680px,100%)">
        <div class="pk-modal-head">
            <div>
                <h3 style="font-size:18px;font-weight:900;color:#1e293b;margin:0">Champs sensibles</h3>
                <div id="sensitiveOrderTitleRow" style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap;align-items:center"></div>
            </div>
            <button type="button" class="pk-close-btn" data-close-modal="sensitiveOrderModal"><i class="ti ti-x"></i></button>
        </div>

        <form method="POST" id="sensitiveOrderForm">
            @csrf @method('PUT')
            <input type="hidden" name="form_context" id="sensitiveFormContext" value="">

            <div class="pk-modal-body">

                {{-- Dépôt + Paiement --}}
                <div class="pk-section-title" style="margin-top:0;padding-top:0;border-top:none">Dépôt & Paiement</div>
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Dépôt actuel <span class="req">*</span></label>
                        <select name="current_depot" id="sensitive_current_depot" class="pk-form-select" required>
                            @foreach($depotOptions as $depotOption)
                                <option value="{{ $depotOption }}">{{ $depotOption }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pk-form-group">
                        <label>Mode de paiement <span class="req">*</span></label>
                        <select name="payment_method" id="sensitive_payment_method" class="pk-form-select" required>
                            @foreach($paymentMethodOptions as $pm)
                                <option value="{{ $pm }}">{{ $pm }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Statut paiement --}}
                <div class="pk-form-group" style="margin-bottom:14px">
                    <label>Statut paiement <span class="req">*</span></label>
                    <input type="hidden" name="payment_status" id="sensitive_payment_status" required>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px">
                        @php
                            $payMap = ['Non payé'=>'bdg-pay-unpaid','En attente'=>'bdg-pay-pending','Payé'=>'bdg-pay-paid'];
                        @endphp
                        @foreach($paymentStatusOptions as $po)
                        <button type="button"
                                class="pk-status-choice"
                                data-status-target="sensitive_payment_status"
                                data-status-kind="payment"
                                data-value="{{ $po }}"
                                style="display:flex;align-items:center;gap:7px;padding:8px 16px;border-radius:10px;border:1.5px solid #e2e8f0;background:#f8fafc;cursor:pointer;font-size:12px;font-weight:800;color:#334155;transition:.15s;font-family:inherit">
                            <span class="pk-bdg {{ $payMap[$po] ?? 'bdg-muted' }}" style="font-size:11px;padding:2px 8px">{{ $po }}</span>
                        </button>
                        @endforeach
                    </div>
                </div>

                <div class="pk-section-title">Tarifs expéditeur</div>
                <div class="pk-form-row cols3">
                    <div class="pk-form-group">
                        <label>Tarif livré (DT)</label>
                        <input type="number" step="0.01" min="0" name="shipper_delivered_rate" id="sensitive_shipper_delivered_rate" class="pk-form-input" required>
                    </div>
                    <div class="pk-form-group">
                        <label>Tarif retourné (DT)</label>
                        <input type="number" step="0.01" min="0" name="shipper_returned_rate" id="sensitive_shipper_returned_rate" class="pk-form-input" required>
                    </div>
                    <div class="pk-form-group">
                        <label>Taxe (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="shipper_tax_rate" id="sensitive_shipper_tax_rate" class="pk-form-input" required>
                    </div>
                </div>

                <div class="pk-section-title">Intégration</div>
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Intégration</label>
                        <select name="integration_name" id="sensitive_integration_name" class="pk-form-select" required>
                            @foreach($integrationOptions as $io)
                                <option value="{{ $io }}">{{ $io }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pk-form-group">
                        <label>Code intégration</label>
                        <input type="text" name="integration_barcode" id="sensitive_integration_barcode" class="pk-form-input">
                    </div>
                </div>
                <div class="pk-form-row">
                    <div class="pk-form-group">
                        <label>Tarif intég. livré (DT)</label>
                        <input type="number" step="0.01" min="0" name="integration_delivered_rate" id="sensitive_integration_delivered_rate" class="pk-form-input" required>
                    </div>
                    <div class="pk-form-group">
                        <label>Tarif intég. retourné (DT)</label>
                        <input type="number" step="0.01" min="0" name="integration_returned_rate" id="sensitive_integration_returned_rate" class="pk-form-input" required>
                    </div>
                </div>

                {{-- Options intégration --}}
                <div class="pk-form-row full" style="margin-top:8px">
                    <div class="pk-check-row">
                        <label class="pk-check-item">
                            <input type="checkbox" id="sensitive_tracking_enabled" name="tracking_enabled" value="1">
                            Tracking actif
                        </label>
                        <label class="pk-check-item">
                            <input type="checkbox" id="sensitive_resend_integration" name="resend_integration" value="1">
                            Marquer un re-send
                        </label>
                    </div>
                </div>
                <div id="sensitiveResendInfo" style="font-size:11px;font-weight:700;color:#94a3b8;margin-top:6px;padding:8px 12px;background:#f8fafc;border-radius:8px">
                    Aucun re-send enregistré pour cette commande.
                </div>

                <div class="pk-modal-foot">
                    <button type="button" class="pk-btn pk-secondary" data-close-modal="sensitiveOrderModal">Annuler</button>
                    <button type="submit" class="pk-btn pk-primary">
                        <i class="ti ti-check"></i> Enregistrer
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ── Fonctions pk pour les onglets et le modal création ── --}}
<script>
/* ── Onglets Saisie manuelle / Import ── */
function pkSwitchTab(name) {
    ['manual', 'import'].forEach(function(t) {
        var capT = t.charAt(0).toUpperCase() + t.slice(1);
        var tab   = document.getElementById('pkTab'   + capT);
        var panel = document.getElementById('pkPanel' + capT);
        if (tab)   tab.classList.toggle('active', t === name);
        if (panel) panel.classList.toggle('active', t === name);
    });
}

/* ── Nom du fichier import ── */
function pkAdminShowFileName(input) {
    var el = document.getElementById('pkAdminImportFileName');
    if (el && input.files.length) {
        el.textContent = 'Fichier : ' + input.files[0].name;
        el.style.display = 'block';
    }
}

/* ── Prix auto selon type de colis ── */
document.addEventListener('DOMContentLoaded', function() {
    var typeSelect = document.getElementById('create_package_type');
    var priceInput = document.getElementById('pkAdminPackagePrice');
    var priceGroup = document.getElementById('pkAdminPriceGroup');
    var exchChk    = document.getElementById('create_is_exchange');
    var prices     = {Petit: 7, Moyen: 10, Grand: 12};

    if (typeSelect && priceInput) {
        typeSelect.addEventListener('change', function() {
            if (prices[this.value] !== undefined && priceInput) {
                priceInput.value = prices[this.value].toFixed(3);
            }
        });
    }

    function applyExchangeMode(checked) {
        if (!priceGroup) return;
        priceGroup.style.opacity = checked ? '.35' : '1';
        priceGroup.style.pointerEvents = checked ? 'none' : 'auto';
        if (checked && priceInput) priceInput.value = '0.000';
    }

    if (exchChk) {
        exchChk.addEventListener('change', function() { applyExchangeMode(this.checked); });
        if (exchChk.checked) applyExchangeMode(true);
    }
});
</script>

<script>
    const orders = @json($ordersPayload);
    const shippers = @json($shipperPayload);
    const orderBaseUrl = @json(url('/admin/orders'));
    const exchangeSearchUrl = @json(route('admin.orders.exchange.search'));
    const initialOpenOrderId = @json($openOrderId);
    const modalContext = @json(old('form_context'));
    const oldInput = @json(session()->getOldInput());

    const orderMap = new Map(orders.map((order) => [String(order.id), order]));
    const shipperMap = new Map(shippers.map((shipper) => [String(shipper.id), shipper]));

    const modalIds = [
        'createOrderModal',
        'importOrderModal',
        'exchangeOrderModal',
        'viewOrderModal',
        'editOrderModal',
        'statusOrderModal',
        'sensitiveOrderModal',
    ];

    const statusClass = (status) => {
        if (['En attente'].includes(status)) return 'status-pending';
        if (['En livraison'].includes(status)) return 'status-delivery';
        if (['Livré'].includes(status)) return 'status-success';
        if (['Retour', 'Retour dépôt', 'Retour final', 'Retour reçu'].includes(status)) return 'status-return';
        return 'status-depot';
    };

    const paymentClass = (paymentStatus) => paymentStatus === 'Payé' ? 'payment-paid' : 'payment-unpaid';
    const money = (value) => `${Number(value || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} DT`;
    const percent = (value) => `${Number(value || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} %`;
    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
    
    const boolLabel = (value) => value ? 'Oui' : 'Non';
    const defaultSensitiveRates = {
        shipperDelivered: 8,
        shipperReturned: 4,
        shipperTax: 3,
        integrationDelivered: 5,
        integrationReturned: 0,
    };
    const isIntegrationTrackingVisible = (order) => {
    return Boolean(
        order.tracking_enabled &&
        order.integration_barcode &&
        order.payment_status === 'Payé'
    );
};
    const safeText = (value, fallback = '-') => {
        const text = String(value ?? '').trim();
        return text === '' ? fallback : text;
    };
    const hasOwn = (source, key) => Object.prototype.hasOwnProperty.call(source || {}, key);
    const parseBoolLike = (value, fallback = false) => {
        if (typeof value === 'boolean') {
            return value;
        }

        const normalized = String(value ?? '').trim().toLowerCase();

        if (['1', 'true', 'on', 'yes', 'oui'].includes(normalized)) {
            return true;
        }

        if (['0', 'false', 'off', 'no', 'non', ''].includes(normalized)) {
            return false;
        }

        return Boolean(fallback);
    };
    const checkboxState = (source, key, fallback) => hasOwn(source, key)
        ? parseBoolLike(source[key], fallback)
        : Boolean(fallback);
    const resolvedRate = (value, fallback, allowZero = false) => {
        if (value === null || value === undefined || value === '') {
            return fallback;
        }

        const numeric = Number(value);

        if (Number.isNaN(numeric)) {
            return fallback;
        }

        if (!allowZero && numeric <= 0) {
            return fallback;
        }

        return value;
    };

    let stopExchangeCameraScan = () => {};

    const openModal = (id) => {
        document.getElementById(id)?.classList.add('active');

        if (id === 'exchangeOrderModal') {
            window.setTimeout(() => {
                document.getElementById('exchangeSearchInput')?.focus();
            }, 60);
        }
    };

    const closeModal = (id) => {
        if (id === 'exchangeOrderModal') {
            stopExchangeCameraScan();
        }

        document.getElementById(id)?.classList.remove('active');
    };

    modalIds.forEach((id) => {
        const modal = document.getElementById(id);
        modal?.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(id);
            }
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((button) => {
        button.addEventListener('click', () => closeModal(button.dataset.closeModal));
    });

    const cleanLabel = (value) => {
        const text = String(value ?? '').trim();
        const broken = (label) => {
            try {
                return unescape(encodeURIComponent(label));
            } catch (error) {
                return label;
            }
        };
        const brokenTwice = (label) => broken(broken(label));
        const replacements = {
            [broken('Au dépôt')]: 'Au dépôt',
            [brokenTwice('Au dépôt')]: 'Au dépôt',
            [broken('Livré')]: 'Livré',
            [brokenTwice('Livré')]: 'Livré',
            [broken('Retour dépôt')]: 'Retour dépôt',
            [brokenTwice('Retour dépôt')]: 'Retour dépôt',
            [broken('Retour reçu')]: 'Retour reçu',
            [brokenTwice('Retour reçu')]: 'Retour reçu',
            [broken('À vérifier')]: 'À vérifier',
            [brokenTwice('À vérifier')]: 'À vérifier',
            [broken('Payé')]: 'Payé',
            [brokenTwice('Payé')]: 'Payé',
            [broken('Non payé')]: 'Non payé',
            [brokenTwice('Non payé')]: 'Non payé',
            [broken('Inter-dépôt')]: 'Inter-dépôt',
            [brokenTwice('Inter-dépôt')]: 'Inter-dépôt',
        };

        return replacements[text] ?? text;
    };

    const displayStatusClass = (status) => {
        const value = cleanLabel(status);

        if (value === 'En attente') return 'status-pending';
        if (value === 'Au dépôt') return 'status-depot';
        if (value === 'En livraison') return 'status-delivery';
        if (value === 'À vérifier') return 'status-verify';
        if (value === 'Livré') return 'status-success';
        if (value === 'Retour dépôt' || value === 'Retour') return 'status-return';
        if (value === 'Retour final') return 'status-return-final';
        if (value === 'Retour reçu') return 'status-return-received';
        if (value === 'Inter-dépôt' || value === 'Inter-retour') return 'status-transfer';

        return statusClass(value);
    };

    const displayPaymentClass = (paymentStatus) => {
        const value = cleanLabel(paymentStatus);
        return value === 'Payé' ? 'payment-paid' : 'payment-unpaid';
    };

    const renderStatusBadge = (status, large = false) => {
        const label = cleanLabel(safeText(status));
        return `<span class="orders-badge ${displayStatusClass(label)}${large ? ' large' : ''}"><span class="orders-badge-dot"></span>${escapeHtml(label)}</span>`;
    };

    const renderPaymentBadge = (paymentStatus, large = false) => {
        const label = cleanLabel(safeText(paymentStatus));
        return `<span class="orders-badge ${displayPaymentClass(label)}${large ? ' large' : ''}"><span class="orders-badge-dot"></span>${escapeHtml(label)}</span>`;
    };

    const syncChoiceGroup = (targetId) => {
        const input = document.getElementById(targetId);
        const currentValue = cleanLabel(input?.value || '');

        document.querySelectorAll(`[data-status-target="${targetId}"]`).forEach((button) => {
            const isActive = cleanLabel(button.dataset.value || '') === currentValue;
            button.classList.toggle('active', isActive);
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    };

    document.querySelectorAll('[data-status-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.dataset.statusTarget;
            const input = document.getElementById(targetId);

            if (!input) {
                return;
            }

            input.value = cleanLabel(button.dataset.value || '');
            syncChoiceGroup(targetId);
        });
    });

    const fillRatePreview = (target, source) => {
        if (!target) {
            return;
        }

        if (!source) {
            target.innerHTML = `
                <strong>Tarifs expediteur</strong>
                <span>Selectionnez un expediteur pour afficher ses tarifs par defaut.</span>
            `;
            return;
        }

        target.innerHTML = `
            <strong>${escapeHtml(source.name)}</strong>
            <span>Livré : ${money(source.delivered_rate)} • Retourné : ${money(source.returned_rate)} • Taxe : ${percent(source.tax_rate)}</span>
        `;
    };

    const createExchangeSourceInput = document.getElementById('create_exchange_source_order_id');
    const createExchangeSourcePreview = document.getElementById('createExchangeSourcePreview');
    const createExchangeSourcePreviewText = document.getElementById('createExchangeSourcePreviewText');

    const describeExchangeSource = (source) => {
        if (!source) {
            return 'Aucune commande source sélectionnée.';
        }

        const shipperName = safeText(source.shipper_name || source.shipper?.name, 'Expéditeur non renseigné');
        return `${safeText(source.display_id)} • ${safeText(source.client_name)} • ${safeText(source.phone)} • ${safeText(source.city)} • ${shipperName}`;
    };

    const renderCreateExchangeSource = (source) => {
        if (!createExchangeSourcePreview || !createExchangeSourcePreviewText || !createExchangeSourceInput) {
            return;
        }

        const hasSource = Boolean(source?.id);

        createExchangeSourceInput.value = hasSource ? String(source.id) : '';
        createExchangeSourcePreview.hidden = !hasSource;
        createExchangeSourcePreviewText.textContent = describeExchangeSource(source);

        const exchangeCheckbox = document.getElementById('create_is_exchange');
        if (exchangeCheckbox && hasSource) {
            exchangeCheckbox.checked = true;
            refreshToggleTile(exchangeCheckbox);
        }
    };

    const clearCreateExchangeSource = () => {
        renderCreateExchangeSource(null);

        const exchangeCheckbox = document.getElementById('create_is_exchange');
        if (exchangeCheckbox) {
            exchangeCheckbox.checked = false;
            refreshToggleTile(exchangeCheckbox);
        }
    };

    const applyExchangeSourceToCreateForm = (source) => {
        if (!source) {
            return;
        }

        const assignValue = (id, value) => {
            const field = document.getElementById(id);
            if (field) {
                field.value = value ?? '';
            }
        };

        assignValue('create_shipper_id', source.shipper_id ?? '');
        assignValue('create_client_name', source.client_name ?? '');
        assignValue('create_phone', source.phone ?? '');
        assignValue('create_city', source.city ?? '');
        assignValue('create_address', source.address ?? '');
        assignValue('create_quantity', source.quantity ?? 1);
        assignValue('create_total', source.total ?? 0);
        assignValue('create_package_count', source.package_count ?? 1);
        assignValue('create_items_count', source.items_count ?? '');
        assignValue('create_content', source.content ?? '');
        assignValue('create_package_type', source.package_type ?? '');
        assignValue('create_internal_reference', source.internal_reference ?? '');
        assignValue('create_notes', source.notes ?? '');
        assignValue('create_private_note', source.private_note ?? '');
        assignValue('create_external_barcode', '');

        const allowOpenInput = document.getElementById('create_allow_open');
        const fragileInput = document.getElementById('create_fragile');
        const freeDeliveryInput = document.getElementById('create_free_delivery');
        const exchangeInput = document.getElementById('create_is_exchange');
        const multiPackageInput = document.getElementById('create_multi_package');

        if (allowOpenInput) {
            allowOpenInput.checked = parseBoolLike(source.allow_open);
            refreshToggleTile(allowOpenInput);
        }

        if (fragileInput) {
            fragileInput.checked = parseBoolLike(source.fragile);
            refreshToggleTile(fragileInput);
        }

        if (freeDeliveryInput) {
            freeDeliveryInput.checked = parseBoolLike(source.free_delivery);
            refreshToggleTile(freeDeliveryInput);
        }

        if (exchangeInput) {
            exchangeInput.checked = true;
            refreshToggleTile(exchangeInput);
        }

        if (multiPackageInput) {
            multiPackageInput.checked = Number(source.package_count || 0) > 1;
            refreshToggleTile(multiPackageInput);
        }

        fillRatePreview(
            document.getElementById('createShipperRatePreview'),
            shipperMap.get(String(source.shipper_id ?? ''))
        );

        syncCreateMultiPackageFromCount();
        renderCreateExchangeSource(source);
    };

    const fetchExchangeMatches = async (query) => {
        const url = new URL(exchangeSearchUrl, window.location.origin);
        url.searchParams.set('query', query);

        const response = await fetch(url.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error('La recherche de commande source a échoué.');
        }

        const payload = await response.json();
        return Array.isArray(payload.data) ? payload.data : [];
    };

    const renderKvRows = (target, rows) => {
        target.innerHTML = rows.map((row) => `
            <div class="orders-kv-row">
                <div class="key">${escapeHtml(row.key)}</div>
                <div class="value">${row.value}</div>
            </div>
        `).join('');
    };

    const renderHistory = (target, histories) => {
        if (!histories || histories.length === 0) {
            target.innerHTML = `<div class="orders-detail-empty">Aucun historique disponible pour cette commande.</div>`;
            return;
        }

        const grouped = histories.reduce((carry, item) => {
            const key = item.day_label || 'Sans date';
            if (!carry[key]) {
                carry[key] = [];
            }
            carry[key].push(item);
            return carry;
        }, {});

        target.innerHTML = Object.entries(grouped).map(([day, items]) => `
            <div class="orders-history-day">
                <div class="orders-history-day-title">${escapeHtml(day)}</div>
                ${items.map((item, index) => `
                    <div class="orders-history-item ${index % 2 === 0 ? '' : 'alt'}">
                        <div class="orders-history-top">
                            <strong>${escapeHtml(item.title)}</strong>
                            <span>${escapeHtml(item.time_label || '')}</span>
                        </div>
                        ${item.description ? `<p>${escapeHtml(item.description)}</p>` : ''}
                        <div class="orders-history-meta">Mis a jour par ${escapeHtml(item.actor_name || 'System')}</div>
                        ${item.private_note ? `<div class="orders-history-note">Note privee: ${escapeHtml(item.private_note)}</div>` : ''}
                        ${item.field_changes && item.field_changes.length ? `
                            <div class="orders-history-changes">
                                ${item.field_changes.map((change) => `
                                    <div class="orders-history-change">
                                        <strong>${escapeHtml(change.label || 'Champ')}</strong>
                                        <span>Avant: ${escapeHtml(safeText(change.old, '-'))}</span>
                                        <span>Apres: ${escapeHtml(safeText(change.new, '-'))}</span>
                                    </div>
                                `).join('')}
                            </div>
                        ` : ''}
                    </div>
                `).join('')}
            </div>
        `).join('');
    };

    const populateViewModal = (order) => {
        const titleRow = document.getElementById('viewOrderTitleRow');
        const shipperName = order.shipper?.name || order.sender || 'Expediteur non lie';

        titleRow.innerHTML = `
            <h3>Commande ${escapeHtml(order.display_id)}</h3>
            ${renderStatusBadge(order.order_status)}
            ${renderPaymentBadge(order.payment_status)}
        `;

        renderKvRows(document.getElementById('viewClientInfo'), [
            { key: 'Nom', value: escapeHtml(safeText(order.client_name)) },
            { key: 'Telephone', value: escapeHtml(safeText(order.phone)) },
            { key: 'Ville', value: escapeHtml(safeText(order.city)) },
            { key: 'Adresse', value: escapeHtml(safeText(order.address, 'Adresse non renseignee')) },
        ]);

        renderKvRows(document.getElementById('viewShipperInfo'), [
            { key: 'Expediteur', value: escapeHtml(shipperName) },
            { key: 'Email', value: escapeHtml(safeText(order.shipper?.email, 'Non renseigne')) },
            { key: 'Telephone', value: escapeHtml(safeText(order.shipper?.phone, 'Non renseigne')) },
            { key: 'Tarif livre', value: escapeHtml(money(order.shipper_delivered_rate)) },
            { key: 'Tarif retourne', value: escapeHtml(money(order.shipper_returned_rate)) },
            { key: 'Taxe', value: escapeHtml(percent(order.shipper_tax_rate)) },
        ]);

        renderKvRows(document.getElementById('viewOrderDetails'), [
            { key: 'Quantite', value: escapeHtml(String(order.quantity || 0)) },
            { key: 'Montant', value: escapeHtml(money(order.total)) },
            { key: 'Colis', value: escapeHtml(String(order.package_count || 0)) },
            { key: 'Articles', value: escapeHtml(String(order.items_count || 0)) },
            { key: 'Designation', value: escapeHtml(safeText(order.content, 'Aucun contenu detaille')) },
            { key: 'Type de colis', value: escapeHtml(safeText(order.package_type, 'Non defini')) },
            { key: 'Reference interne', value: escapeHtml(safeText(order.internal_reference, 'Aucune reference')) },
            { key: 'Ouverture', value: escapeHtml(boolLabel(order.allow_open)) },
            { key: 'Fragile', value: escapeHtml(boolLabel(order.fragile)) },
            { key: 'Livraison gratuite', value: escapeHtml(boolLabel(order.free_delivery)) },
            { key: 'Echange', value: escapeHtml(boolLabel(order.is_exchange)) },
            { key: 'Code-barres', value: order.external_barcode ? `<span class="orders-code">${escapeHtml(order.external_barcode)}</span>` : '-' },
        ]);

        renderKvRows(document.getElementById('viewSystemInfo'), [
            { key: 'Depot', value: escapeHtml(safeText(order.current_depot)) },
            { key: 'Mode paiement', value: escapeHtml(safeText(order.payment_method)) },
            { key: 'Integration', value: escapeHtml(safeText(order.integration_name)) },
            {
                key: 'Code integration',
                value: isIntegrationTrackingVisible(order) ? `<span class="orders-code">${escapeHtml(order.integration_barcode)}</span>` : '<span class="orders-badge payment-unpaid"><i class="ti ti-lock"></i> Masque - paiement en attente</span>',
            },
            { key: 'Tarif integration livre', value: escapeHtml(money(order.integration_delivered_rate)) },
            { key: 'Tarif integration retourne', value: escapeHtml(money(order.integration_returned_rate)) },
            {
                key: 'Tracking',
                value: isIntegrationTrackingVisible(order) ? '<span class="orders-badge payment-paid"><i class="ti ti-target-arrow"></i> Tracking actif</span>' : '<span class="orders-badge payment-unpaid"><i class="ti ti-lock"></i> Non visible avant paiement</span>',
            },
        ]);

        renderKvRows(document.getElementById('viewTimingInfo'), [
            { key: 'Cree', value: escapeHtml(safeText(order.created_at)) },
            { key: 'Mis a jour', value: escapeHtml(safeText(order.updated_at)) },
        ]);

        renderKvRows(document.getElementById('viewAdditionalInfo'), [
            {
                key: 'Commande source',
                value: order.exchange_source ? `${escapeHtml(order.exchange_source.display_id)} - ${escapeHtml(safeText(order.exchange_source.client_name))} - ${escapeHtml(safeText(order.exchange_source.phone))}` : 'Aucune',
            },
            { key: 'Instructions', value: escapeHtml(safeText(order.notes, 'Aucune instruction')) },
            { key: 'Note privee', value: escapeHtml(safeText(order.private_note, 'Aucune note privee')) },
        ]);

        renderHistory(document.getElementById('viewOrderHistory'), order.histories || []);
    };

    const populateEditForm = (order, source = null) => {
        const data = source || order;

        const editTitleLabel = document.getElementById('editOrderTitleLabel');
        if (editTitleLabel) editTitleLabel.textContent = `Modifier ${escapeHtml(order.display_id)}`;
        document.getElementById('editOrderTitleRow').innerHTML = `
            ${renderStatusBadge(order.order_status)}
            ${renderPaymentBadge(order.payment_status)}
        `;

        document.getElementById('editOrderForm').action = `${orderBaseUrl}/${order.id}`;
        document.getElementById('editFormContext').value = `edit:${order.id}`;
        document.getElementById('edit_shipper_id').value = String(data.shipper_id ?? order.shipper_id ?? '');
        document.getElementById('edit_client_name').value = data.client_name ?? '';
        document.getElementById('edit_phone').value = data.phone ?? '';
        document.getElementById('edit_city').value = data.city ?? '';
        // Sync localité après avoir défini la ville
        syncEditLocalities();
        setTimeout(() => {
            const el = document.getElementById('edit_locality');
            if (el) el.value = data.locality ?? '';
        }, 60);
        document.getElementById('edit_address').value = data.address ?? '';
        document.getElementById('edit_quantity').value = data.quantity ?? 1;
        document.getElementById('edit_total').value = data.total ?? 0;
        document.getElementById('edit_package_count').value = data.package_count ?? 1;
        document.getElementById('edit_items_count').value = data.items_count ?? '';
        document.getElementById('edit_content').value = data.content ?? '';
        document.getElementById('edit_package_type').value = data.package_type ?? '';
        document.getElementById('edit_internal_reference').value = data.internal_reference ?? '';
        document.getElementById('edit_notes').value = data.notes ?? '';
        document.getElementById('edit_private_note').value = data.private_note ?? '';
        document.getElementById('edit_external_barcode').value = data.external_barcode ?? '';
        document.getElementById('edit_allow_open').checked = checkboxState(data, 'allow_open', order.allow_open);
        document.getElementById('edit_fragile').checked = checkboxState(data, 'fragile', order.fragile);
        document.getElementById('edit_free_delivery').checked = checkboxState(data, 'free_delivery', order.free_delivery);
        document.getElementById('edit_is_exchange').checked = checkboxState(data, 'is_exchange', order.is_exchange);

        const selectedShipper = shipperMap.get(String(data.shipper_id ?? order.shipper_id ?? ''));
        fillRatePreview(document.getElementById('editShipperRatePreview'), selectedShipper);
    };

    const populateStatusForm = (order, source = null) => {
        const data = source || order;

        document.getElementById('statusOrderTitleRow').innerHTML = `
            <span style="font-size:13px;font-weight:800;color:#64748b">${escapeHtml(order.display_id)}</span>
            ${renderStatusBadge(order.order_status)}
        `;

        document.getElementById('statusOrderForm').action = `${orderBaseUrl}/${order.id}/status`;
        document.getElementById('statusFormContext').value = `status:${order.id}`;
        const currentStatus = cleanLabel(data.order_status ?? order.order_status);
        document.getElementById('status_order_status').value = currentStatus;
        document.getElementById('status_sub_status').value = data.sub_status ?? order.sub_status ?? '';
        document.getElementById('status_private_note').value = data.private_note ?? '';
        // statusCurrentBadge est inclus dans statusOrderTitleRow.innerHTML ci-dessus — pas besoin de le définir séparément

        // Sync pk-status-choice buttons
        document.querySelectorAll('.pk-status-choice[data-status-target="status_order_status"]').forEach(btn => {
            const isActive = cleanLabel(btn.dataset.value || '') === currentStatus;
            btn.classList.toggle('active', isActive);
        });
        syncChoiceGroup('status_order_status');
    };

    const populateSensitiveForm = (order, source = null) => {
        const data = source || order;

        document.getElementById('sensitiveOrderTitleRow').innerHTML = `
            <span style="font-size:13px;font-weight:800;color:#64748b">${escapeHtml(order.display_id)}</span>
            ${renderStatusBadge(order.order_status)}
            ${renderPaymentBadge(order.payment_status)}
        `;

        document.getElementById('sensitiveOrderForm').action = `${orderBaseUrl}/${order.id}/sensitive`;
        document.getElementById('sensitiveFormContext').value = `sensitive:${order.id}`;
        document.getElementById('sensitive_current_depot').value = data.current_depot ?? order.current_depot ?? '';
        document.getElementById('sensitive_payment_status').value = cleanLabel(data.payment_status ?? order.payment_status ?? '');
        document.getElementById('sensitive_payment_method').value = data.payment_method ?? order.payment_method ?? '';
        document.getElementById('sensitive_shipper_delivered_rate').value = resolvedRate(
            data.shipper_delivered_rate ?? order.shipper_delivered_rate,
            defaultSensitiveRates.shipperDelivered
        );
        document.getElementById('sensitive_shipper_returned_rate').value = resolvedRate(
            data.shipper_returned_rate ?? order.shipper_returned_rate,
            defaultSensitiveRates.shipperReturned
        );
        document.getElementById('sensitive_shipper_tax_rate').value = resolvedRate(
            data.shipper_tax_rate ?? order.shipper_tax_rate,
            defaultSensitiveRates.shipperTax
        );
        document.getElementById('sensitive_integration_name').value = data.integration_name ?? order.integration_name ?? 'No Integration';
        document.getElementById('sensitive_integration_barcode').value = data.integration_barcode ?? order.integration_barcode ?? '';
        document.getElementById('sensitive_integration_delivered_rate').value = resolvedRate(
            data.integration_delivered_rate ?? order.integration_delivered_rate,
            defaultSensitiveRates.integrationDelivered
        );
        document.getElementById('sensitive_integration_returned_rate').value = resolvedRate(
            data.integration_returned_rate ?? order.integration_returned_rate,
            defaultSensitiveRates.integrationReturned,
            true
        );
        document.getElementById('sensitive_tracking_enabled').checked = checkboxState(data, 'tracking_enabled', order.tracking_enabled);
        document.getElementById('sensitive_resend_integration').checked = checkboxState(data, 'resend_integration', false);
        document.getElementById('sensitiveResendInfo').textContent = order.resend_requested_at
            ? `Dernier resend enregistre le ${order.resend_requested_at}.`
            : 'Aucun resend integration enregistre pour cette commande.';
        // Sync pk-status-choice pour payment
        const currentPay = cleanLabel(document.getElementById('sensitive_payment_status').value || '');
        document.querySelectorAll('.pk-status-choice[data-status-target="sensitive_payment_status"]').forEach(btn => {
            btn.classList.toggle('active', cleanLabel(btn.dataset.value || '') === currentPay);
        });
        syncChoiceGroup('sensitive_payment_status');
    };

    const createModalTriggers = [
        document.getElementById('openCreateOrderModal'),
        document.getElementById('openCreateOrderSecondary'),
        ...document.querySelectorAll('[data-open-create-order]'),
    ];
    const importModalTriggers = [document.getElementById('openImportOrderModal')];
    const exchangeModalTriggers = [document.getElementById('openExchangeOrderModal')];

    createModalTriggers.forEach((button) => {
        button?.addEventListener('click', () => openModal('createOrderModal'));
    });

    importModalTriggers.forEach((button) => {
        button?.addEventListener('click', () => openModal('importOrderModal'));
    });

    exchangeModalTriggers.forEach((button) => {
        button?.addEventListener('click', () => openModal('exchangeOrderModal'));
    });

    document.getElementById('changeCreateExchangeSource')?.addEventListener('click', () => {
        closeModal('createOrderModal');
        openModal('exchangeOrderModal');
    });

    document.getElementById('clearCreateExchangeSource')?.addEventListener('click', () => {
        clearCreateExchangeSource();
    });

    document.getElementById('openCreateOrderFromExchange')?.addEventListener('click', () => {
        clearCreateExchangeSource();
        closeModal('exchangeOrderModal');
        openModal('createOrderModal');
    });

    const openOrderAction = (kind, orderId) => {
        const order = orderMap.get(String(orderId));
        if (!order) {
            return false;
        }

        if (kind === 'view') {
            populateViewModal(order);
            openModal('viewOrderModal');
            return true;
        }

        if (kind === 'edit') {
            populateEditForm(order);
            openModal('editOrderModal');
            return true;
        }

        if (kind === 'status') {
            populateStatusForm(order);
            openModal('statusOrderModal');
            return true;
        }

        if (kind === 'sensitive') {
            populateSensitiveForm(order);
            openModal('sensitiveOrderModal');
            return true;
        }

        return false;
    };

    window.__openAdminOrderAction = openOrderAction;
    window.__handleAdminOrderActionClick = (button, kind, orderId) => {
        const opened = typeof window.__openAdminOrderAction === 'function'
            && window.__openAdminOrderAction(kind, orderId) === true;

        if (!opened && button?.dataset?.openUrl) {
            window.location.href = button.dataset.openUrl;
        }

        return false;
    };

    document.getElementById('create_shipper_id')?.addEventListener('change', (event) => {
        fillRatePreview(
            document.getElementById('createShipperRatePreview'),
            shipperMap.get(String(event.target.value))
        );
    });

    document.getElementById('edit_shipper_id')?.addEventListener('change', (event) => {
        fillRatePreview(
            document.getElementById('editShipperRatePreview'),
            shipperMap.get(String(event.target.value))
        );
    });

    const refreshToggleTile = (input) => {
        input.closest('.orders-toggle-tile')?.classList.toggle('active', input.checked);
    };

    document.querySelectorAll('.orders-toggle-tile input').forEach((input) => {
        refreshToggleTile(input);
        input.addEventListener('change', () => refreshToggleTile(input));
    });

    const createPackageCountInput = document.getElementById('create_package_count');
    const createMultiPackageInput = document.getElementById('create_multi_package');

    const syncCreateMultiPackageFromCount = () => {
        if (!createPackageCountInput || !createMultiPackageInput) {
            return;
        }

        createMultiPackageInput.checked = Number(createPackageCountInput.value || 0) > 1;
        refreshToggleTile(createMultiPackageInput);
    };

    createPackageCountInput?.addEventListener('input', syncCreateMultiPackageFromCount);

    createMultiPackageInput?.addEventListener('change', () => {
        if (!createPackageCountInput) {
            return;
        }

        if (createMultiPackageInput.checked && Number(createPackageCountInput.value || 0) <= 1) {
            createPackageCountInput.value = 2;
        }

        if (!createMultiPackageInput.checked && Number(createPackageCountInput.value || 0) > 1) {
            createPackageCountInput.value = 1;
        }

        refreshToggleTile(createMultiPackageInput);
    });

    const exchangeSearchInput = document.getElementById('exchangeSearchInput');
    const exchangeSearchButton = document.getElementById('exchangeSearchButton');
    const exchangeSearchResults = document.getElementById('exchangeSearchResults');
    const exchangeCameraScanButton = document.getElementById('exchangeCameraScanButton');
    const exchangeScannerPanel = document.getElementById('exchangeScannerPanel');
    const exchangeScannerVideo = document.getElementById('exchangeScannerVideo');
    const exchangeScannerStatus = document.getElementById('exchangeScannerStatus');
    const exchangeCloseScannerButton = document.getElementById('exchangeCloseScannerButton');
    let exchangeScannerStream = null;
    let exchangeScannerDetector = null;
    let exchangeScannerLoopId = null;
    let exchangeScannerRunning = false;
    let exchangeScannerBusy = false;
    let exchangeScannerAutoSearchTimer = null;
    let exchangeSearchInputLastAt = 0;

    const setExchangeScannerStatus = (message) => {
        if (exchangeScannerStatus) {
            exchangeScannerStatus.textContent = message;
        }
    };

    const clearExchangeScannerLoop = () => {
        if (exchangeScannerLoopId !== null) {
            window.clearTimeout(exchangeScannerLoopId);
            exchangeScannerLoopId = null;
        }
    };

    stopExchangeCameraScan = () => {
        exchangeScannerRunning = false;
        exchangeScannerBusy = false;
        clearExchangeScannerLoop();
        window.clearTimeout(exchangeScannerAutoSearchTimer);

        if (exchangeScannerVideo) {
            try {
                exchangeScannerVideo.pause();
            } catch (error) {
                // Ignore pause failures on detached streams.
            }

            exchangeScannerVideo.srcObject = null;
        }

        if (exchangeScannerStream) {
            exchangeScannerStream.getTracks().forEach((track) => track.stop());
            exchangeScannerStream = null;
        }

        exchangeScannerDetector = null;

        if (exchangeScannerPanel) {
            exchangeScannerPanel.style.display = 'none';
        }

        setExchangeScannerStatus('Scanner prêt.');
    };

    const runExchangeSearch = async (forcedQuery = null) => {
        const query = String(forcedQuery ?? (exchangeSearchInput?.value || '')).trim();

        if (exchangeSearchInput && forcedQuery !== null) {
            exchangeSearchInput.value = query;
        }

        if (!exchangeSearchResults) {
            return;
        }

        if (query === '' || (!/^\d+$/.test(query) && query.length < 2)) {
            exchangeSearchResults.innerHTML = '<div class="orders-search-empty">Saisissez au moins 2 caractères ou un identifiant numérique complet.</div>';
            return;
        }

        exchangeSearchResults.innerHTML = '<div class="orders-search-empty">Recherche en cours...</div>';

        try {
            const results = await fetchExchangeMatches(query);
            renderExchangeSearchResults(results);
        } catch (error) {
            exchangeSearchResults.innerHTML = `<div class="orders-search-empty">${escapeHtml(error.message || 'La recherche a échoué.')}</div>`;
        }
    };

    const scheduleExchangeScannerFrame = () => {
        if (!exchangeScannerRunning) {
            return;
        }

        exchangeScannerLoopId = window.setTimeout(scanExchangeCameraFrame, 180);
    };

    const scanExchangeCameraFrame = async () => {
        if (!exchangeScannerRunning || exchangeScannerBusy || !exchangeScannerDetector || !exchangeScannerVideo) {
            scheduleExchangeScannerFrame();
            return;
        }

        if (exchangeScannerVideo.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) {
            scheduleExchangeScannerFrame();
            return;
        }

        exchangeScannerBusy = true;

        try {
            const barcodes = await exchangeScannerDetector.detect(exchangeScannerVideo);
            const detectedValue = String(barcodes?.[0]?.rawValue ?? '').trim();

            if (detectedValue !== '') {
                setExchangeScannerStatus(`Code détecté: ${detectedValue}`);
                stopExchangeCameraScan();
                await runExchangeSearch(detectedValue);
                return;
            }
        } catch (error) {
            setExchangeScannerStatus("Lecture impossible pour le moment. Ajustez le cadrage ou l'éclairage.");
        } finally {
            exchangeScannerBusy = false;
        }

        scheduleExchangeScannerFrame();
    };

    const startExchangeCameraScan = async () => {
        if (!exchangeScannerPanel || !exchangeScannerVideo) {
            return;
        }

        stopExchangeCameraScan();
        exchangeScannerPanel.style.display = 'block';

        if (!navigator.mediaDevices?.getUserMedia) {
            setExchangeScannerStatus("La caméra n'est pas disponible sur cet appareil. Utilisez la douchette ou la recherche manuelle.");
            return;
        }

        if (typeof window.BarcodeDetector === 'undefined') {
            setExchangeScannerStatus("Le décodage caméra n'est pas pris en charge ici. Ouvrez la page dans Chrome mobile ou utilisez une douchette.");
            return;
        }

        setExchangeScannerStatus('Ouverture de la caméra...');

        try {
            const supportedFormats = typeof window.BarcodeDetector.getSupportedFormats === 'function'
                ? await window.BarcodeDetector.getSupportedFormats()
                : [];

            const preferredFormats = [
                'code_128',
                'ean_13',
                'ean_8',
                'upc_a',
                'upc_e',
                'code_39',
                'qr_code',
            ];

            const formats = supportedFormats.length
                ? preferredFormats.filter((format) => supportedFormats.includes(format))
                : preferredFormats;

            exchangeScannerDetector = new window.BarcodeDetector(
                formats.length ? { formats } : undefined
            );

            exchangeScannerStream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: {
                    facingMode: { ideal: 'environment' },
                },
            });

            exchangeScannerVideo.srcObject = exchangeScannerStream;
            await exchangeScannerVideo.play();

            exchangeScannerRunning = true;
            setExchangeScannerStatus("Cadrez le code-barres au centre. La lecture se fera automatiquement.");
            scheduleExchangeScannerFrame();
        } catch (error) {
            stopExchangeCameraScan();
            exchangeScannerPanel.style.display = 'block';
            setExchangeScannerStatus("Impossible d'ouvrir la caméra. Vérifiez l'autorisation navigateur puis réessayez.");
        }
    };

    const renderExchangeSearchResults = (results) => {
        if (!exchangeSearchResults) {
            return;
        }

        if (!results.length) {
            exchangeSearchResults.innerHTML = '<div class="orders-search-empty">Aucune commande trouvée pour cette recherche.</div>';
            return;
        }

        exchangeSearchResults.innerHTML = results.map((result) => `
            <article class="orders-search-result">
                <div class="orders-search-result-top">
                    <div class="orders-search-result-copy">
                        <strong>${escapeHtml(result.display_id)} • ${escapeHtml(safeText(result.client_name))}</strong>
                        <div class="orders-search-result-meta">
                            <span>${escapeHtml(safeText(result.phone))}</span>
                            <span>${escapeHtml(safeText(result.city))}</span>
                            <span>${escapeHtml(safeText(result.shipper_name, 'Expéditeur non renseigné'))}</span>
                        </div>
                    </div>

                    <div class="orders-inline-actions">
                        ${renderStatusBadge(result.order_status)}
                        ${renderPaymentBadge(result.payment_status)}
                        <button type="button" class="action-btn primary" data-select-exchange-order="${result.id}">Utiliser comme source</button>
                    </div>
                </div>

                <div class="orders-search-result-grid">
                    <span>Adresse<strong>${escapeHtml(safeText(result.address, 'Non renseignée'))}</strong></span>
                    <span>Montant<strong>${escapeHtml(money(result.total))}</strong></span>
                    <span>Colis / articles<strong>${escapeHtml(`${result.package_count || 0} / ${result.items_count || 0}`)}</strong></span>
                    <span>Code-barres<strong>${escapeHtml(safeText(result.external_barcode, 'Auto / absent'))}</strong></span>
                    <span>Contenu<strong>${escapeHtml(safeText(result.content, 'Sans contenu détaillé'))}</strong></span>
                    <span>Référence<strong>${escapeHtml(safeText(result.internal_reference, 'Aucune'))}</strong></span>
                </div>
            </article>
        `).join('');

        exchangeSearchResults.querySelectorAll('[data-select-exchange-order]').forEach((button) => {
            button.addEventListener('click', () => {
                const source = results.find((item) => String(item.id) === String(button.dataset.selectExchangeOrder));

                if (!source) {
                    return;
                }

                applyExchangeSourceToCreateForm(source);
                closeModal('exchangeOrderModal');
                openModal('createOrderModal');
            });
        });
    };

    exchangeSearchButton?.addEventListener('click', () => {
        runExchangeSearch();
    });

    exchangeSearchInput?.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') {
            return;
        }

        event.preventDefault();
        runExchangeSearch();
    });

    exchangeSearchInput?.addEventListener('input', (event) => {
        window.clearTimeout(exchangeScannerAutoSearchTimer);

        const query = String(exchangeSearchInput.value || '').trim();
        const now = Date.now();
        const elapsed = now - exchangeSearchInputLastAt;
        exchangeSearchInputLastAt = now;
        const chunkSize = String(event.data ?? '').length;
        const looksLikeScannerBurst = elapsed <= 80 || chunkSize >= 4 || event.inputType === 'insertFromPaste';

        if (query.length < 6 || !looksLikeScannerBurst) {
            return;
        }

        exchangeScannerAutoSearchTimer = window.setTimeout(() => {
            runExchangeSearch();
        }, 140);
    });

    exchangeCameraScanButton?.addEventListener('click', () => {
        startExchangeCameraScan();
    });

    exchangeCloseScannerButton?.addEventListener('click', () => {
        stopExchangeCameraScan();
    });

    fillRatePreview(
        document.getElementById('createShipperRatePreview'),
        shipperMap.get(String(document.getElementById('create_shipper_id')?.value || ''))
    );

    syncCreateMultiPackageFromCount();

    if (oldInput?.exchange_source_order_id) {
        const existingOrder = orderMap.get(String(oldInput.exchange_source_order_id));

        if (existingOrder) {
            renderCreateExchangeSource(existingOrder);
        } else {
            fetchExchangeMatches(String(oldInput.exchange_source_order_id))
                .then((results) => {
                    const source = results.find((item) => String(item.id) === String(oldInput.exchange_source_order_id));
                    if (source) {
                        renderCreateExchangeSource(source);
                    }
                })
                .catch(() => {});
        }
    }

    const reopenModalFromErrors = () => {
        if (!modalContext) {
            return;
        }

        if (modalContext === 'create') {
            openModal('createOrderModal');
            return;
        }

        if (modalContext === 'import') {
            openModal('importOrderModal');
            return;
        }

        const [kind, id] = String(modalContext).split(':');
        const order = orderMap.get(String(id));

        if (!order) {
            return;
        }

        if (kind === 'edit') {
            populateEditForm(order, oldInput);
            openModal('editOrderModal');
            return;
        }

        if (kind === 'status') {
            populateStatusForm(order, oldInput);
            openModal('statusOrderModal');
            return;
        }

        if (kind === 'sensitive') {
            populateSensitiveForm(order, oldInput);
            openModal('sensitiveOrderModal');
        }
    };

    const orderUrlParams = new URLSearchParams(window.location.search);
    const removeOpenOrderParam = () => {
        const nextParams = new URLSearchParams(window.location.search);
        nextParams.delete('open_order');
        nextParams.delete('open_action');

        const nextQuery = nextParams.toString();
        const nextUrl = `${window.location.pathname}${nextQuery ? `?${nextQuery}` : ''}`;
        window.history.replaceState({}, '', nextUrl);
    };

    const openOrderFromQuery = () => {
        if (!initialOpenOrderId || modalContext || orderUrlParams.get('create') === '1') {
            return;
        }

        const order = orderMap.get(String(initialOpenOrderId));
        const action = orderUrlParams.get('open_action') || 'view';

        if (!order) {
            return;
        }

        if (action === 'edit') {
            populateEditForm(order);
            openModal('editOrderModal');
            removeOpenOrderParam();
            return;
        }

        if (action === 'status') {
            populateStatusForm(order);
            openModal('statusOrderModal');
            removeOpenOrderParam();
            return;
        }

        if (action === 'sensitive') {
            populateSensitiveForm(order);
            openModal('sensitiveOrderModal');
            removeOpenOrderParam();
            return;
        }

        populateViewModal(order);
        openModal('viewOrderModal');
        removeOpenOrderParam();
    };

    if (orderUrlParams.get('create') === '1') {
        openModal('createOrderModal');
    }

    reopenModalFromErrors();
    openOrderFromQuery();

    const bulkForm = document.querySelector('[data-bulk-form]');
    const bulkCountLabel = document.querySelector('[data-bulk-count]');
    const bulkSelectAll = document.querySelector('[data-bulk-select-all]');
    const bulkCheckboxes = Array.from(document.querySelectorAll('[data-bulk-order-checkbox]'));
    const bulkSubmitButtons = Array.from(document.querySelectorAll('[data-bulk-submit]'));
    const bulkHiddenInputs = document.querySelector('[data-bulk-hidden-inputs]');

    const syncBulkSelection = () => {
        if (!bulkForm || !bulkCountLabel || !bulkHiddenInputs) {
            return;
        }

        const checkedOrders = bulkCheckboxes.filter((checkbox) => checkbox.checked);
        const selectedCount = checkedOrders.length;

        bulkCountLabel.textContent = selectedCount > 0 ? `${selectedCount} commande(s) selectionnee(s).` : 'Aucune commande selectionnee.';

        bulkSubmitButtons.forEach((button) => {
            button.disabled = selectedCount === 0;
        });

        bulkCheckboxes.forEach((checkbox) => {
            checkbox.closest('tr')?.classList.toggle('is-selected', checkbox.checked);
        });

        if (bulkSelectAll) {
            bulkSelectAll.checked = selectedCount > 0 && selectedCount === bulkCheckboxes.length;
            bulkSelectAll.indeterminate = selectedCount > 0 && selectedCount < bulkCheckboxes.length;
        }

        bulkHiddenInputs.innerHTML = checkedOrders
            .map((checkbox) => `<input type="hidden" name="order_ids[]" value="${checkbox.value}">`)
            .join('');
    };

    bulkSelectAll?.addEventListener('change', () => {
        bulkCheckboxes.forEach((checkbox) => {
            checkbox.checked = bulkSelectAll.checked;
        });

        syncBulkSelection();
    });

    bulkCheckboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', syncBulkSelection);
    });

    syncBulkSelection();
    const localityOptions = @json($localityOptions ?? []);

const citySelect = document.getElementById('create_city');
const localitySelect = document.getElementById('create_locality');

function syncLocalities() {
    if (!citySelect || !localitySelect) return;

    const city = citySelect.value;
    const localities = localityOptions[city] || [];

    localitySelect.innerHTML = '<option value="">Choisir une localité</option>';

    localities.forEach((locality) => {
        const option = document.createElement('option');
        option.value = locality;
        option.textContent = locality;
        localitySelect.appendChild(option);
    });
}

citySelect?.addEventListener('change', syncLocalities);
syncLocalities();

/* ── Localité pour le modal Édition ── */
const editCitySelect = document.getElementById('edit_city');
const editLocalitySelect = document.getElementById('edit_locality');

function syncEditLocalities() {
    if (!editCitySelect || !editLocalitySelect) return;
    const city = editCitySelect.value;
    const localities = localityOptions[city] || [];
    editLocalitySelect.innerHTML = '<option value="">Choisir le gouvernorat d\'abord</option>';
    localities.forEach(l => {
        const opt = document.createElement('option');
        opt.value = l; opt.textContent = l;
        editLocalitySelect.appendChild(opt);
    });
}
editCitySelect?.addEventListener('change', syncEditLocalities);

/* ── pk-status-choice : activer/désactiver ── */
document.querySelectorAll('.pk-status-choice').forEach(btn => {
    btn.addEventListener('click', function() {
        const target = this.dataset.statusTarget;
        const val    = this.dataset.value || '';
        const inp    = document.getElementById(target);
        if (inp) inp.value = val;
        // Désactiver tous du même groupe
        document.querySelectorAll(`.pk-status-choice[data-status-target="${target}"]`)
            .forEach(b => b.classList.remove('active'));
        this.classList.add('active');
    });
});
</script>
<script>
const localityOptions = @json($localityOptions ?? []);

document.addEventListener('DOMContentLoaded', function () {

    const citySelect =
        document.querySelector('select[name="city"]');

    const localitySelect =
        document.getElementById('create_locality');

    if (!citySelect || !localitySelect) {
        return;
    }

    function updateLocalities() {

        const city = citySelect.value;

        const localities =
            localityOptions[city] || [];

        localitySelect.innerHTML =
            '<option value="">Choisir une localité</option>';

        localities.forEach(function(locality) {

            const option =
                document.createElement('option');

            option.value = locality;
            option.textContent = locality;

            localitySelect.appendChild(option);
        });
    }

    citySelect.addEventListener(
        'change',
        updateLocalities
    );

    updateLocalities();
});
</script>
@endsection
