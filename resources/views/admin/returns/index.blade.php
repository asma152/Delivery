@extends('layouts.admin')

@section('title', 'Retours')

@section('content')
<style>
    .returns-page{
        --ret-ink: var(--ink);
        --ret-muted: var(--muted);
        --ret-line: var(--line);
        --ret-bg: var(--bg);
        --ret-card: var(--card);
        --ret-purple: var(--p);
        --ret-purple-soft: var(--p3);
        --ret-orange: var(--o);
        --ret-orange-soft: var(--o2);
        --ret-green: var(--g);
        --ret-green-soft: var(--g2);
        --ret-red: var(--r);
        --ret-red-soft: var(--r2);
        display:grid;
        gap:16px;
        animation:returnsFade .42s ease;
    }

    .returns-page > *{
        min-width:0;
    }

    .returns-crumbs{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
        color:#7c8aa5;
        font-size:12px;
        font-weight:800;
    }

    .returns-crumbs span:last-child{
        color:var(--ret-ink);
    }

    .returns-head{
        display:grid;
        grid-template-columns:minmax(0, 1fr) auto;
        gap:12px 16px;
        align-items:start;
    }

    .returns-copy{
        display:grid;
        gap:6px;
        max-width:760px;
    }

    .returns-title{
        font-size:25px;
        line-height:1.04;
        font-weight:950;
        color:var(--ret-ink);
        letter-spacing:-.035em;
    }

    .returns-subtitle{
        color:var(--ret-muted);
        font-size:13px;
        font-weight:700;
        max-width:700px;
    }

    .returns-create-btn{
        min-height:42px;
        min-width:200px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:8px;
        border-radius:15px;
        padding:0 16px;
        text-decoration:none;
        font-size:13px;
        box-shadow:0 14px 30px rgba(46,33,97,.12);
    }

    .returns-stats{
        display:grid;
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:10px;
    }

    .returns-stat{
        position:relative;
        overflow:hidden;
        display:grid;
        grid-template-columns:auto 1fr;
        grid-template-areas:
            "icon value"
            "label label";
        gap:7px 10px;
        min-height:86px;
        padding:12px 14px;
        border-radius:18px;
        border:1px solid var(--ret-line);
        box-shadow:0 14px 28px rgba(7,20,47,.045);
        transition:transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }

    .returns-stat:hover{
        transform:translateY(-1px);
        border-color:#dbe4ef;
        box-shadow:0 18px 30px rgba(7,20,47,.06);
    }

    .returns-stat::after{
        content:'';
        position:absolute;
        right:-12px;
        bottom:-14px;
        width:40px;
        height:40px;
        border-radius:999px;
        background:rgba(255,255,255,.26);
    }

    .returns-stat.open{background:linear-gradient(135deg,#f8fbff,#eef5ff);}
    .returns-stat.closed{background:linear-gradient(135deg,#fff8f6,#fff0ea);}
    .returns-stat.received{background:linear-gradient(135deg,#f6fff8,#ecfff2);}
    .returns-stat.pending{background:linear-gradient(135deg,#faf8ff,#f2edff);}

    .returns-stat-icon{
        grid-area:icon;
        width:24px;
        height:24px;
        display:grid;
        place-items:center;
        border-radius:8px;
        background:rgba(255,255,255,.92);
        color:var(--ret-purple);
        font-size:7px;
        font-weight:950;
        box-shadow:0 6px 12px rgba(7,20,47,.04);
    }

    .returns-stat strong{
        grid-area:value;
        display:block;
        align-self:end;
        color:var(--ret-ink);
        font-size:22px;
        line-height:1;
        font-weight:950;
    }

    .returns-stat > span:not(.returns-stat-icon){
        grid-area:label;
        color:#344054;
        font-size:11px;
        font-weight:800;
    }

    .returns-filter-card,
    .returns-table-card{
        background:rgba(255,255,255,.92);
        border:1px solid var(--ret-line);
        border-radius:24px;
        box-shadow:0 16px 34px rgba(7,20,47,.05);
    }

    .returns-filter-card{
        padding:12px;
    }

    .returns-filters{
        display:grid;
        grid-template-columns:minmax(220px, 1.35fr) repeat(2, minmax(150px, .82fr)) repeat(2, minmax(130px, .76fr));
        gap:8px;
        align-items:start;
    }

    .returns-filter-input,
    .returns-filter-select,
    .returns-filter-date{
        width:100%;
        min-height:40px;
        padding:0 12px;
        border-radius:13px;
        border:1px solid #dfe7f1;
        background:var(--ret-bg);
        color:var(--ret-ink);
        font-size:12px;
        font-weight:750;
        outline:none;
        transition:border-color .22s ease, box-shadow .22s ease, background-color .22s ease;
    }

    .returns-filter-input:focus,
    .returns-filter-select:focus,
    .returns-filter-date:focus{
        border-color:var(--ret-orange);
        background:#fff;
        box-shadow:0 0 0 4px rgba(255,122,47,.10);
    }

    .returns-filter-actions{
        grid-column:1 / -1;
        display:flex;
        justify-content:flex-start;
        gap:8px;
        flex-wrap:wrap;
    }

    .returns-filter-actions .action-btn,
    .returns-reset-link{
        min-height:40px;
        padding:0 15px;
        border-radius:13px;
        font-size:12px;
    }

    .returns-reset-link{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        border:1px solid #dfe7f1;
        background:#fff;
        color:#475467;
        font-weight:850;
        text-decoration:none;
        transition:all .22s ease;
    }

    .returns-reset-link:hover{
        border-color:transparent;
        background:var(--ret-purple-soft);
        color:var(--ret-purple);
    }

    .returns-table-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        padding:18px 18px 0;
    }

    .returns-table-head h3{
        font-size:22px;
        font-weight:950;
        color:var(--ret-ink);
    }

    .returns-table-head p{
        margin-top:4px;
        color:var(--ret-muted);
        font-size:13px;
        font-weight:700;
    }

    .returns-count-pill{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:34px;
        padding:0 14px;
        border-radius:999px;
        background:var(--ret-purple-soft);
        color:var(--ret-purple);
        font-size:12px;
        font-weight:950;
    }

    .returns-table-wrap{
        overflow:auto;
        padding:14px 18px 0;
    }

    .returns-table{
        width:100%;
        min-width:1180px;
        border-collapse:collapse;
    }

    .returns-table th{
        background:#f8fafc;
        color:#344054;
        font-size:10px;
        font-weight:950;
        text-transform:uppercase;
        letter-spacing:.03em;
        padding:12px;
        text-align:left;
        border-top:1px solid #edf2f7;
        border-bottom:1px solid #edf2f7;
    }

    .returns-table td{
        padding:13px 12px;
        border-bottom:1px solid #edf2f7;
        vertical-align:top;
        font-size:12px;
    }

    .returns-table tbody tr:hover{
        background:#fbfdff;
    }

    .operation-id{
        display:inline-flex;
        align-items:center;
        min-height:34px;
        padding:0 12px;
        border-radius:12px;
        background:#f8fafc;
        color:var(--ret-purple);
        font-size:15px;
        font-weight:950;
    }

    .status-pill{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:30px;
        padding:0 10px;
        border-radius:999px;
        font-size:11px;
        font-weight:900;
        border:1px solid transparent;
        white-space:nowrap;
    }

    .status-pill.open{
        background:#eef5ff;
        color:#2563eb;
        border-color:#bfd5ff;
    }

    .status-pill.closed{
        background:#fff1f2;
        color:#dc2626;
        border-color:#fecdd3;
    }

    .status-pill.received{
        background:#ecfdf3;
        color:#15803d;
        border-color:#86efac;
    }

    .shipper-cell{
        display:grid;
        gap:4px;
    }

    .shipper-cell strong{
        color:var(--ret-ink);
        font-size:14px;
        font-weight:900;
    }

    .shipper-cell span{
        color:#fb923c;
        font-size:11px;
        font-weight:800;
    }

    .orders-cell{
        display:grid;
        gap:4px;
    }

    .orders-cell strong{
        color:var(--ret-orange);
        font-size:15px;
        font-weight:950;
    }

    .orders-cell span{
        color:var(--ret-muted);
        font-size:11px;
        font-weight:750;
    }

    .timestamp-cell{
        color:#52627d;
        font-size:12px;
        font-weight:800;
        line-height:1.45;
    }

    .timestamp-cell strong{
        display:block;
        margin-top:4px;
        color:var(--ret-purple);
        font-weight:900;
        font-size:12px;
    }

    .action-row{
        display:flex;
        align-items:center;
        gap:6px;
        flex-wrap:wrap;
        min-width:170px;
    }

    .icon-action{
        width:30px;
        height:30px;
        display:grid;
        place-items:center;
        border:none;
        border-radius:10px;
        background:#f8fafc;
        color:#475467;
        text-decoration:none;
        cursor:pointer;
        transition:transform .2s ease, background-color .2s ease, color .2s ease, box-shadow .2s ease;
    }

    .icon-action svg{
        width:14px;
        height:14px;
    }

    .icon-action:hover{
        transform:translateY(-1px);
        background:var(--ret-purple-soft);
        color:var(--ret-purple);
        box-shadow:0 10px 16px rgba(46,33,97,.08);
    }

    .icon-action.green:hover{
        background:var(--ret-green-soft);
        color:var(--ret-green);
    }

    .icon-action.orange:hover{
        background:var(--ret-orange-soft);
        color:#c2410c;
    }

    .icon-action.red:hover{
        background:var(--ret-red-soft);
        color:var(--ret-red);
    }

    .returns-footer{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        padding:14px 18px 18px;
        color:var(--ret-muted);
        font-size:13px;
        font-weight:750;
    }

    .returns-empty{
        display:grid;
        gap:12px;
        justify-items:start;
        margin:18px;
        padding:22px;
        border-radius:22px;
        background:linear-gradient(180deg, rgba(248,250,252,.95), rgba(255,255,255,.98));
        border:1px dashed #d9e2ef;
    }

    .returns-empty strong{
        color:var(--ret-ink);
        font-size:20px;
        font-weight:950;
    }

    .returns-empty p{
        color:var(--ret-muted);
        font-size:13px;
        font-weight:700;
        max-width:580px;
    }

    .returns-modal{
        position:fixed;
        inset:0;
        z-index:1000;
        display:grid;
        place-items:center;
        padding:16px;
        background:rgba(7,20,47,.45);
        backdrop-filter:blur(8px);
        opacity:0;
        visibility:hidden;
        pointer-events:none;
        transition:opacity .22s ease, visibility .22s ease;
    }

    .returns-modal.active{
        opacity:1;
        visibility:visible;
        pointer-events:auto;
    }

    .returns-modal-panel{
        width:min(540px, 100%);
        max-height:calc(100vh - 32px);
        overflow:auto;
        border-radius:24px;
        background:#fff;
        border:1px solid rgba(230,237,245,.9);
        box-shadow:0 28px 80px rgba(7,20,47,.22);
    }

    .returns-modal-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        padding:20px 20px 14px;
        border-bottom:1px solid #edf2f7;
    }

    .returns-modal-head h3{
        color:var(--ret-ink);
        font-size:24px;
        font-weight:950;
    }

    .returns-modal-head p{
        margin-top:6px;
        color:var(--ret-muted);
        font-size:13px;
        font-weight:700;
    }

    .returns-modal-close{
        width:38px;
        height:38px;
        border:none;
        border-radius:12px;
        background:#f8fafc;
        color:#475467;
        font-size:22px;
        cursor:pointer;
        transition:all .2s ease;
    }

    .returns-modal-close:hover{
        background:#fff1f2;
        color:#dc2626;
        transform:translateY(-1px);
    }

    .returns-modal-body{
        display:grid;
        gap:16px;
        padding:20px;
    }

    .export-grid{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:10px 18px;
        padding:16px;
        border-radius:18px;
        border:1px solid #e5edf7;
        background:#fbfdff;
    }

    .export-checkbox{
        display:flex;
        align-items:center;
        gap:10px;
        color:#344054;
        font-size:13px;
        font-weight:800;
    }

    .export-checkbox input{
        width:16px;
        height:16px;
    }

    .modal-warning{
        display:grid;
        gap:8px;
        padding:16px;
        border-radius:18px;
        border:1px solid #fed7aa;
        background:#fff7ed;
        color:#9a4b13;
        font-size:13px;
        font-weight:800;
    }

    .returns-modal-actions{
        display:flex;
        justify-content:flex-end;
        gap:10px;
        flex-wrap:wrap;
    }

    .returns-modal-actions .action-btn{
        min-height:42px;
        border-radius:14px;
        min-width:150px;
    }

    @keyframes returnsFade{
        from{opacity:0;transform:translateY(10px);}
        to{opacity:1;transform:translateY(0);}
    }

    @media(max-width:1320px){
        .returns-head{
            grid-template-columns:1fr;
        }

        .returns-stats{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }

        .returns-filters{
            grid-template-columns:repeat(3, minmax(0, 1fr));
        }

        .returns-filters > .returns-filter-input{
            grid-column:1 / -1;
        }
    }

    @media(max-width:900px){
        .returns-stats,
        .returns-filters,
        .export-grid{
            grid-template-columns:1fr;
        }

        .returns-create-btn{
            width:100%;
        }
    }
    /* =========================================================
   Wassili Returns Premium Compact
========================================================= */

.returns-crumbs,
.returns-subtitle,
.returns-table-head p,
.returns-empty p,
.returns-modal-head p {
    display: none;
}

.returns-head {
    padding: 22px 26px;
    border-radius:    26px;
    background: linear-gradient(135deg, #ffffff, #f8fafc);
    border: 1px solid #e2e8f0;
    box-shadow: 0 18px 42px rgba(15, 23, 42, .07);
    align-items: center;
}

.returns-title {
    font-size: 32px;
    font-weight: 950;
    letter-spacing: -.045em;
}

.returns-stats {
    gap: 14px;
}

.returns-stat {
    min-height: 92px;
    padding: 16px 18px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    gap: 16px;
    grid-template-columns: none;
    grid-template-areas: none;
    border: 1px solid rgba(255,255,255,.65);
    box-shadow: 0 16px 34px rgba(15, 23, 42, .08);
}

.returns-stat.open {
    background: linear-gradient(135deg, #dbeafe 0%, #7c6ee6 100%);
}

.returns-stat.closed {
    background: linear-gradient(135deg, #ffe4e6 0%, #fda4af 100%);
}

.returns-stat.received {
    background: linear-gradient(135deg, #dcfce7 0%, #7dd3b0 100%);
}

.returns-stat.pending {
    background: linear-gradient(135deg, #ffedd5 0%, #f4c46f 100%);
}

.returns-stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 15px;
    background: rgba(255,255,255,.58);
    color: #1e1545;
    font-size: 0;
    flex: 0 0 auto;
}

.returns-stat.open .returns-stat-icon::before {
    content: "\eb2d";
    font-family: "tabler-icons";
    font-size: 22px;
}

.returns-stat.closed .returns-stat-icon::before {
    content: "\ea5f";
    font-family: "tabler-icons";
    font-size: 22px;
}

.returns-stat.received .returns-stat-icon::before {
    content: "\ea5e";
    font-family: "tabler-icons";
    font-size: 22px;
}

.returns-stat.pending .returns-stat-icon::before {
    content: "\ec1f";
    font-family: "tabler-icons";
    font-size: 22px;
}

.returns-stat strong {
    font-size: 26px;
}

.returns-stat > span:not(.returns-stat-icon) {
    font-size: 12px;
    color: #1e293b;
}

.returns-filter-card,
.returns-table-card {
    border-radius: 24px;
    background: rgba(255,255,255,.96);
    border: 1px solid #e2e8f0;
    box-shadow: 0 18px 40px rgba(15, 23, 42, .07);
}

.returns-filter-input,
.returns-filter-select,
.returns-filter-date {
    min-height: 44px;
    background: #f8fafc;
    border-color: #dbe4ef;
}

.returns-table-head h3 {
    font-size: 22px;
}

.izo-premium-btn {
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
    background: linear-gradient(135deg, #1d1240 0%, #2e2161 100%);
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

.izo-premium-btn.small {
    min-height: 44px;
    padding: 0 18px;
    border-radius: 15px;
    font-size: 13px;
}

.izo-premium-btn:hover {
    transform: translateY(-2px);
    box-shadow:
        0 18px 34px rgba(46,33,97,.36),
        inset 0 1px 0 rgba(255,255,255,.18);
}

.izo-reset-premium {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 0 18px;
    border-radius: 15px;
    background: #ffffff;
    border: 1px solid #dbe4ef;
    color: #475569;
    font-size: 13px;
    font-weight: 900;
    text-decoration: none;
    transition: .2s ease;
}

.izo-reset-premium:hover {
    background: #f8fafc;
    color: #1e1545;
    transform: translateY(-1px);
}

.icon-action {
    border-radius: 12px;
}

.returns-modal-panel {
    border-radius: 24px;
}

@media(max-width: 900px) {
    .returns-head {
        padding: 18px;
    }

    .returns-title {
        font-size: 24px;
    }

    .returns-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="returns-page">
    <div class="returns-crumbs">
        <span>Dashboard</span>
        <span>&rsaquo;</span>
        <span>Operations</span>
        <span>&rsaquo;</span>
        <span>Return</span>
    </div>

    <div class="returns-head">
        <div class="returns-copy">
            <h1 class="returns-title">Retour Operations</h1>
            
        </div>

        <a href="{{ route('admin.returns.create') }}" class="izo-premium-btn returns-create-btn">
    <i class="ti ti-plus"></i>
    <span>Nouvelle opération retour</span>
</a>
    </div>

    <section class="returns-stats">
        <article class="returns-stat open">
            <span class="returns-stat-icon">OP</span>
            <strong>{{ number_format($stats['open'], 0, ',', ' ') }}</strong>
            <span>Retours ouverts</span>
        </article>

        <article class="returns-stat closed">
            <span class="returns-stat-icon">CL</span>
            <strong>{{ number_format($stats['closed'], 0, ',', ' ') }}</strong>
            <span>Retours fermes</span>
        </article>

        <article class="returns-stat received">
            <span class="returns-stat-icon">RC</span>
            <strong>{{ number_format($stats['received'], 0, ',', ' ') }}</strong>
            <span>Retours recus</span>
        </article>

        <article class="returns-stat pending">
            <span class="returns-stat-icon">PD</span>
            <strong>{{ number_format($stats['ordersPending'], 0, ',', ' ') }}</strong>
            <span>Commandes eligibles</span>
        </article>
    </section>

    <section class="returns-filter-card">
        <form method="GET" action="{{ route('admin.returns.index') }}" class="returns-filters">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                class="returns-filter-input"
                placeholder="Rechercher operation, commande, expediteur..."
            >

            <select name="status" class="returns-filter-select">
                <option value="">Statut</option>
                <option value="open" @selected($filters['status'] === 'open')>Ouvert</option>
                <option value="closed" @selected($filters['status'] === 'closed')>Ferme</option>
                <option value="received" @selected($filters['status'] === 'received')>Recu</option>
            </select>

            <select name="shipper_id" class="returns-filter-select">
                <option value="">Expediteur</option>
                @foreach($shippers as $shipper)
                    <option value="{{ $shipper->id }}" @selected($filters['shipper_id'] === (string) $shipper->id)>{{ $shipper->name }}</option>
                @endforeach
            </select>

            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="returns-filter-date">
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="returns-filter-date">

            <div class="returns-filter-actions">
                <button type="submit" class="izo-premium-btn small">
    <i class="ti ti-filter"></i>
    <span>Filtrer</span>
</button>

<a href="{{ route('admin.returns.index') }}" class="izo-reset-premium">
    Réinitialiser
</a>
            </div>
        </form>
    </section>

    <section class="returns-table-card">
        <div class="returns-table-head">
            <div>
                <h3>Liste des operations</h3>
                
            </div>

            <span class="returns-count-pill">{{ number_format($returnOperations->total(), 0, ',', ' ') }} operation(s)</span>
        </div>

        @if($returnOperations->count())
            <div class="returns-table-wrap">
                <table class="returns-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Statut</th>
                            <th>Expediteur</th>
                            <th>Commandes</th>
                            <th>Ouvert</th>
                            <th>Ferme</th>
                            <th>Recu</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($returnOperations as $operation)
                            <tr>
                                <td>
                                    <span class="operation-id">#{{ $operation->id }}</span>
                                </td>
                                <td>
                                    <span class="status-pill {{ $operation->status }}">
                                        {{ $operation->status === 'open' ? 'Ouvert' : ($operation->status === 'closed' ? 'Ferme' : 'Recu') }}
                                    </span>
                                </td>
                                <td>
                                    <div class="shipper-cell">
                                        <strong>{{ $operation->display_shipper_name }}</strong>
                                        <span>Expediteur</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="orders-cell">
                                        <strong>{{ number_format($operation->orders_count, 0, ',', ' ') }} commande(s)</strong>
                                        <span>{{ number_format($operation->received_orders_count, 0, ',', ' ') }} recue(s) • {{ number_format($operation->pending_orders_count, 0, ',', ' ') }} en attente</span>
                                        <span>{{ number_format((float) $operation->orders_total_amount, 2, ',', ' ') }} DT</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="timestamp-cell">
                                        {{ optional($operation->opened_at)->format('d/m/Y H:i') ?? '-' }}
                                        <strong>{{ $operation->openedBy?->name ?? 'Systeme' }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <div class="timestamp-cell">
                                        {{ optional($operation->closed_at)->format('d/m/Y H:i') ?? '-' }}
                                        <strong>{{ $operation->closedBy?->name ?? '-' }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <div class="timestamp-cell">
                                        {{ optional($operation->received_at)->format('d/m/Y H:i') ?? '-' }}
                                        <strong>{{ $operation->receivedBy?->name ?? '-' }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <a href="{{ route('admin.returns.show', $operation) }}" class="icon-action" title="Voir l operation">
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2 12C4.8 7.6 8.1 5.4 12 5.4C15.9 5.4 19.2 7.6 22 12C19.2 16.4 15.9 18.6 12 18.6C8.1 18.6 4.8 16.4 2 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.8"/></svg>
                                        </a>

                                        <a href="{{ route('admin.returns.print', $operation) }}" target="_blank" class="icon-action green" title="Imprimer">
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V4H17V8" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M7 14H17V20H7V14Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M5.8 9H18.2C19.19 9 20 9.81 20 10.8V15.2C20 16.19 19.19 17 18.2 17H17" stroke="currentColor" stroke-width="1.8"/><path d="M7 17H5.8C4.81 17 4 16.19 4 15.2V10.8C4 9.81 4.81 9 5.8 9H7" stroke="currentColor" stroke-width="1.8"/></svg>
                                        </a>

                                        <button
                                            type="button"
                                            class="icon-action orange"
                                            title="Exporter"
                                            data-export-open
                                            data-operation-id="{{ $operation->id }}"
                                            data-operation-label="#{{ $operation->id }}"
                                            data-operation-count="{{ $operation->orders_count }}"
                                            data-export-action="{{ route('admin.returns.export', $operation) }}"
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3V14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M8 10L12 14L16 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 16.6V18C5 19.1 5.9 20 7 20H17C18.1 20 19 19.1 19 18V16.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                        </button>

                                        @if($operation->status === 'open')
                                            <form method="POST" action="{{ route('admin.returns.close', $operation) }}" onsubmit="return confirm('Fermer cette operation retour ?');">
                                                @csrf
                                                <button type="submit" class="icon-action red" title="Fermer">
                                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 11V8.8C8 6.15 10.15 4 12.8 4C15.45 4 17.6 6.15 17.6 8.8V11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M7.8 11H17.2C18.19 11 19 11.81 19 12.8V18.2C19 19.19 18.19 20 17.2 20H7.8C6.81 20 6 19.19 6 18.2V12.8C6 11.81 6.81 11 7.8 11Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12.5" cy="15.5" r="1.2" fill="currentColor"/></svg>
                                                </button>
                                            </form>
                                        @else
                                            <button
                                                type="button"
                                                class="icon-action"
                                                title="Rouvrir"
                                                data-reopen-open
                                                data-reopen-action="{{ route('admin.returns.reopen', $operation) }}"
                                                data-operation-label="#{{ $operation->id }}"
                                                data-current-status="{{ $operation->status === 'received' ? 'Received' : 'Closed' }}"
                                            >
                                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 12A8 8 0 1 0 6.34 6.34" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M4 4V9H9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </button>
                                        @endif

                                        @if($operation->status !== 'received')
                                            <form method="POST" action="{{ route('admin.returns.receive', $operation) }}" onsubmit="return confirm('Marquer cette operation comme recue ?');">
                                                @csrf
                                                <button type="submit" class="icon-action green" title="Marquer recue">
                                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5L9.2 16.5L19 6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="returns-footer">
                <div>Total: {{ number_format($returnOperations->total(), 0, ',', ' ') }} element(s)</div>
                <div>{{ $returnOperations->links() }}</div>
            </div>
        @else
            <div class="returns-empty">
                <strong>Aucune operation retour pour le moment</strong>
                <p>Selectionnez un expediteur, scannez les commandes en retour, puis ouvrez votre premiere operation retour depuis cette interface.</p>
                <a href="{{ route('admin.returns.create') }}" class="izo-premium-btn small">
    <i class="ti ti-plus"></i>
    <span>Créer la première</span>
</a>
            </div>
        @endif
    </section>
</div>

<div class="returns-modal" id="returnExportModal">
    <div class="returns-modal-panel">
        <div class="returns-modal-head">
            <div>
                <h3>Exporter les commandes retour</h3>
                <p id="returnExportSubtitle">Selectionnez les colonnes a inclure dans l export.</p>
            </div>

            <button type="button" class="returns-modal-close" data-close-modal>&times;</button>
        </div>

        <form method="POST" id="returnExportForm">
            @csrf

            <div class="returns-modal-body">
                <div class="export-grid">
                    @foreach($exportColumns as $columnKey => $columnLabel)
                        <label class="export-checkbox">
                            <input type="checkbox" name="columns[]" value="{{ $columnKey }}" checked>
                            <span>{{ $columnLabel }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="returns-modal-actions">
                    <button type="button" class="izo-reset-premium" data-close-modal>Annuler</button>
<button type="submit" class="izo-premium-btn small">
    <i class="ti ti-download"></i>
    <span>Exporter CSV</span>
</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="returns-modal" id="returnReopenModal">
    <div class="returns-modal-panel">
        <div class="returns-modal-head">
            <div>
                <h3>Rouvrir l operation retour</h3>
                <p id="returnReopenSubtitle">Cette action remet l operation en cours de traitement.</p>
            </div>

            <button type="button" class="returns-modal-close" data-close-modal>&times;</button>
        </div>

        <form method="POST" id="returnReopenForm">
            @csrf

            <div class="returns-modal-body">
                <div class="modal-warning">
                    <div><strong id="returnReopenOperationLabel">Operation</strong></div>
                    <div>La reouverture remet les commandes traitees au statut Retour depot et efface les horodatages de cloture et de reception.</div>
                    <div>Utilisez cette action uniquement si l operation doit etre reprise.</div>
                </div>

                <div class="returns-modal-actions">
                    <button type="button" class="izo-reset-premium" data-close-modal>Annuler</button>
<button type="submit" class="izo-premium-btn small">
    <i class="ti ti-refresh"></i>
    <span>Rouvrir</span>
</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    const returnExportModal = document.getElementById('returnExportModal');
    const returnExportForm = document.getElementById('returnExportForm');
    const returnExportSubtitle = document.getElementById('returnExportSubtitle');
    const returnReopenModal = document.getElementById('returnReopenModal');
    const returnReopenForm = document.getElementById('returnReopenForm');
    const returnReopenSubtitle = document.getElementById('returnReopenSubtitle');
    const returnReopenOperationLabel = document.getElementById('returnReopenOperationLabel');

    const closeReturnModal = (modal) => {
        modal?.classList.remove('active');
    };

    document.querySelectorAll('[data-export-open]').forEach((button) => {
        button.addEventListener('click', () => {
            returnExportForm.action = button.dataset.exportAction;
            returnExportSubtitle.textContent = `Export de ${button.dataset.operationCount || '0'} commande(s) depuis le retour ${button.dataset.operationLabel}.`;
            returnExportModal.classList.add('active');
        });
    });

    document.querySelectorAll('[data-reopen-open]').forEach((button) => {
        button.addEventListener('click', () => {
            returnReopenForm.action = button.dataset.reopenAction;
            returnReopenOperationLabel.textContent = `Operation ${button.dataset.operationLabel}`;
            returnReopenSubtitle.textContent = `Statut actuel: ${button.dataset.currentStatus}. Cette operation va repasser en mode ouvert.`;
            returnReopenModal.classList.add('active');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((button) => {
        button.addEventListener('click', () => {
            closeReturnModal(returnExportModal);
            closeReturnModal(returnReopenModal);
        });
    });

    [returnExportModal, returnReopenModal].forEach((modal) => {
        modal?.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeReturnModal(modal);
            }
        });
    });
</script>
@endsection

