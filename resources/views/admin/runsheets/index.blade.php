@extends($layoutName ?? 'layouts.admin')

@section('title', 'Runsheet')

@php
    $canCreateRunsheet = $drivers->isNotEmpty() && $availableOrders->isNotEmpty();
@endphp

@section('content')
<style>
    .runsheet-page{
        --run-ink: var(--ink);
        --run-muted: var(--muted);
        --run-line: var(--line);
        --run-card: var(--card);
        --run-bg: var(--bg);
        --run-purple: var(--p);
        --run-purple-soft: var(--p3);
        --run-orange: var(--o);
        --run-orange-soft: var(--o2);
        --run-green: var(--g);
        --run-green-soft: var(--g2);
        --run-red: var(--r);
        --run-red-soft: var(--r2);
        --run-blue: var(--b);
        --run-blue-soft: var(--b2);
        display:grid;
        gap:16px;
        min-width:0;
        animation:runsheetFade .42s ease;
    }

    .runsheet-page > *{
        min-width:0;
        max-width:100%;
    }

    .runsheet-crumbs{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
        color:#7c8aa5;
        font-size:12px;
        font-weight:800;
    }

    .runsheet-crumbs span:last-child{
        color:var(--run-ink);
    }

    .runsheet-head{
        display:grid;
        grid-template-columns:minmax(0, 1fr) auto;
        gap:12px 16px;
        align-items:start;
    }

    .runsheet-copy{
        display:grid;
        gap:6px;
        max-width:720px;
    }

    .runsheet-title{
        font-size:25px;
        line-height:1.04;
        font-weight:950;
        color:var(--run-ink);
        letter-spacing:-.035em;
    }

    .runsheet-subtitle{
        color:var(--run-muted);
        font-size:13px;
        font-weight:700;
        max-width:680px;
    }

    .runsheet-create-btn{
        min-height:42px;
        min-width:188px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:8px;
        border-radius:15px;
        padding:0 16px;
        text-decoration:none;
        font-size:13px;
        box-shadow:0 14px 28px rgba(46,33,97,.12);
        animation:runsheetPanelIn .44s ease .06s both;
    }

    .runsheet-create-btn[aria-disabled="true"]{
        opacity:.56;
        pointer-events:none;
        box-shadow:none;
    }

    .runsheet-stats{
        display:grid;
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:10px;
    }

    .runsheet-stat{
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
        border:1px solid var(--run-line);
        box-shadow:0 14px 28px rgba(7,20,47,.045);
        transition:transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        animation:runsheetPanelIn .42s ease both;
    }

    .runsheet-stat:hover{
        transform:translateY(-1px);
        border-color:#dbe4ef;
        box-shadow:0 18px 30px rgba(7,20,47,.06);
    }

    .runsheet-stat::after{
        content:'';
        position:absolute;
        right:-12px;
        bottom:-14px;
        width:40px;
        height:40px;
        border-radius:999px;
        background:rgba(255,255,255,.24);
    }

    .runsheet-stat.open{background:linear-gradient(135deg,#f6fff8,#ecfff2);}
    .runsheet-stat.closed{background:linear-gradient(135deg,#fff8f6,#fff0ed);}
    .runsheet-stat.progress{background:linear-gradient(135deg,#faf8ff,#f2edff);}
    .runsheet-stat.value{background:linear-gradient(135deg,#f8fbff,#eef5ff);}
    .runsheet-stat:nth-child(2){animation-delay:.05s;}
    .runsheet-stat:nth-child(3){animation-delay:.1s;}
    .runsheet-stat:nth-child(4){animation-delay:.15s;}

    .runsheet-stat-icon{
        grid-area:icon;
        width:24px;
        height:24px;
        display:grid;
        place-items:center;
        border-radius:8px;
        background:rgba(255,255,255,.92);
        color:var(--run-purple);
        font-size:7px;
        font-weight:950;
        box-shadow:0 6px 12px rgba(7,20,47,.04);
    }

    .runsheet-stat strong{
        grid-area:value;
        display:block;
        align-self:end;
        color:var(--run-ink);
        font-size:22px;
        line-height:1;
        font-weight:950;
    }

    .runsheet-stat > span:not(.runsheet-stat-icon){
        grid-area:label;
        color:#344054;
        font-size:11px;
        font-weight:800;
    }

    .runsheet-filter-card,
    .runsheet-table-card{
        background:rgba(255,255,255,.92);
        border:1px solid var(--run-line);
        border-radius:24px;
        box-shadow:0 16px 34px rgba(7,20,47,.05);
    }

    .runsheet-filter-card{
        padding:12px;
        animation:runsheetPanelIn .44s ease .1s both;
    }

    .runsheet-filters{
        display:grid;
        grid-template-columns:minmax(220px, 1.35fr) repeat(2, minmax(150px, .82fr)) repeat(2, minmax(130px, .76fr));
        gap:8px;
        align-items:start;
    }

    .runsheet-filter-input,
    .runsheet-filter-select,
    .runsheet-filter-date{
        width:100%;
        min-height:40px;
        padding:0 12px;
        border-radius:13px;
        border:1px solid #dfe7f1;
        background:var(--run-bg);
        color:var(--run-ink);
        font-size:12px;
        font-weight:750;
        outline:none;
        transition:border-color .22s ease, box-shadow .22s ease, background-color .22s ease;
    }

    .runsheet-filter-input:focus,
    .runsheet-filter-select:focus,
    .runsheet-filter-date:focus{
        border-color:var(--run-orange);
        background:white;
        box-shadow:0 0 0 4px rgba(255,122,47,.10);
    }

    .runsheet-filter-actions{
        grid-column:1 / -1;
        display:flex;
        justify-content:flex-start;
        gap:8px;
        flex-wrap:wrap;
    }

    .runsheet-filter-actions .action-btn,
    .runsheet-filter-actions .runsheet-reset-link{
        min-height:40px;
        padding:0 15px;
        border-radius:13px;
        font-size:12px;
    }

    .runsheet-reset-link{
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

    .runsheet-reset-link:hover{
        border-color:transparent;
        background:var(--run-purple-soft);
        color:var(--run-purple);
    }

    .runsheet-inline-note{
        margin-top:12px;
        padding:13px 15px;
        border-radius:18px;
        background:var(--run-orange-soft);
        color:#9a4b13;
        font-size:12px;
        font-weight:800;
    }

    .runsheet-table-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        padding:18px 18px 0;
    }

    .runsheet-table-head h3{
        font-size:22px;
        font-weight:950;
        color:var(--run-ink);
    }

    .runsheet-table-head p{
        margin-top:4px;
        color:var(--run-muted);
        font-size:13px;
        font-weight:700;
    }

    .runsheet-count-pill{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:34px;
        padding:0 14px;
        border-radius:999px;
        background:var(--run-purple-soft);
        color:var(--run-purple);
        font-size:12px;
        font-weight:950;
    }

    .runsheet-table-wrap{
        overflow:auto;
        max-width:100%;
        padding:14px 18px 0;
    }

    .runsheet-table{
        width:100%;
        min-width:1120px;
        border-collapse:collapse;
    }

    .runsheet-table th{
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

    .runsheet-table td{
        padding:13px 12px;
        border-bottom:1px solid #edf2f7;
        vertical-align:top;
        font-size:12px;
    }

    .runsheet-table tbody tr{
        transition:background-color .2s ease;
    }

    .runsheet-table tbody tr:hover{
        background:#fbfdff;
    }

    .run-id{
        display:inline-flex;
        align-items:center;
        min-height:34px;
        padding:0 12px;
        border-radius:12px;
        background:#f8fafc;
        color:var(--run-purple);
        font-size:15px;
        font-weight:950;
    }

    .run-status{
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

    .run-status.open{
        background:var(--run-green-soft);
        color:var(--run-green);
        border-color:#86efac;
    }

    .run-status.closed{
        background:var(--run-red-soft);
        color:var(--run-red);
        border-color:#fecdd3;
    }

    .run-driver{
        display:grid;
        gap:4px;
    }

    .run-driver strong{
        color:var(--run-ink);
        font-size:14px;
        font-weight:900;
    }

    .run-driver span{
        color:#16a34a;
        font-size:11px;
        font-weight:800;
    }

    .run-orders{
        display:grid;
        gap:4px;
    }

    .run-orders strong{
        color:var(--run-orange);
        font-size:15px;
        font-weight:950;
    }

    .run-orders span{
        color:var(--run-muted);
        font-size:11px;
        font-weight:750;
    }

    .run-delivery{
        display:grid;
        gap:4px;
    }

    .run-delivery strong{
        color:var(--run-blue);
        font-size:15px;
        font-weight:950;
    }

    .run-delivery strong span{
        color:#16a34a;
        font-size:13px;
        font-weight:900;
    }

    .run-delivery em,
    .run-delivery span{
        color:#475467;
        font-size:11px;
        font-style:normal;
        font-weight:750;
        line-height:1.45;
    }

    .run-timestamp{
        color:#52627d;
        font-size:12px;
        font-weight:800;
        line-height:1.45;
    }

    .run-timestamp strong{
        display:block;
        margin-top:4px;
        color:var(--run-purple);
        font-weight:900;
        font-size:12px;
    }

    .run-actions{
        display:flex;
        align-items:center;
        gap:6px;
        flex-wrap:wrap;
        min-width:148px;
    }

    .run-action-btn{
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

    .run-action-btn svg{
        width:14px;
        height:14px;
    }

    .run-action-btn:hover{
        transform:translateY(-1px);
        background:var(--run-purple-soft);
        color:var(--run-purple);
        box-shadow:0 10px 16px rgba(46,33,97,.08);
    }

    .run-action-btn.danger:hover{
        background:var(--run-red-soft);
        color:var(--run-red);
    }

    .run-action-label{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:30px;
        padding:0 11px;
        border-radius:10px;
        background:#f8fafc;
        color:#475467;
        font-size:11px;
        font-weight:850;
    }

    .runsheet-footer{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        padding:14px 18px 18px;
        color:var(--run-muted);
        font-size:13px;
        font-weight:750;
    }

    .runsheet-empty{
        display:grid;
        gap:12px;
        justify-items:start;
        margin:18px;
        padding:22px;
        border-radius:22px;
        background:linear-gradient(180deg, rgba(248,250,252,.95), rgba(255,255,255,.98));
        border:1px dashed #d9e2ef;
    }

    .runsheet-empty strong{
        color:var(--run-ink);
        font-size:20px;
        font-weight:950;
    }

    .runsheet-empty p{
        color:var(--run-muted);
        font-size:13px;
        font-weight:700;
        max-width:580px;
    }

    .runsheet-modal{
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

    .runsheet-modal.active{
        opacity:1;
        visibility:visible;
        pointer-events:auto;
    }

    .runsheet-modal-panel{
        width:min(1100px, 100%);
        max-height:calc(100vh - 40px);
        overflow:auto;
        border-radius:26px;
        background:white;
        border:1px solid rgba(230,237,245,.9);
        box-shadow:0 28px 80px rgba(7,20,47,.22);
        animation:runsheetModalIn .24s ease;
    }

    .runsheet-modal-head{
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

    .runsheet-modal-title{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
    }

    .runsheet-modal-title h3{
        font-size:24px;
        font-weight:950;
        color:var(--run-ink);
        letter-spacing:-.03em;
    }

    .runsheet-modal-head p{
        margin-top:6px;
        color:var(--run-muted);
        font-size:13px;
        font-weight:700;
    }

    .runsheet-modal-close{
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

    .runsheet-modal-close:hover{
        background:#fff1f2;
        color:#dc2626;
        transform:translateY(-1px);
    }

    .runsheet-modal-body{
        display:grid;
        gap:16px;
        padding:20px;
    }

    .runsheet-modal-top{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
    }

    .runsheet-modal-actions{
        display:flex;
        gap:8px;
        flex-wrap:wrap;
    }

    .runsheet-print-link{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:40px;
        padding:0 16px;
        border-radius:13px;
        border:1px solid #dfe7f1;
        background:#fff;
        color:#475467;
        font-size:12px;
        font-weight:850;
        text-decoration:none;
        transition:all .22s ease;
    }

    .runsheet-print-link:hover{
        border-color:transparent;
        background:var(--run-purple-soft);
        color:var(--run-purple);
    }

    .runsheet-detail-grid{
        display:grid;
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:12px;
    }

    .runsheet-detail-card{
        display:grid;
        gap:8px;
        padding:16px;
        border-radius:18px;
        background:#fbfdff;
        border:1px solid #edf2f7;
    }

    .runsheet-detail-card.full{
        grid-column:1 / -1;
    }

    .runsheet-detail-card h4{
        color:var(--run-ink);
        font-size:14px;
        font-weight:900;
    }

    .runsheet-detail-card strong{
        color:var(--run-ink);
        font-size:18px;
        font-weight:950;
    }

    .runsheet-detail-card p,
    .runsheet-detail-card span{
        color:#475467;
        font-size:12px;
        font-weight:750;
        line-height:1.5;
    }

    .runsheet-order-table{
        width:100%;
        border-collapse:collapse;
        min-width:760px;
    }

    .runsheet-order-table th{
        background:#f8fafc;
        color:#344054;
        font-size:10px;
        font-weight:950;
        text-transform:uppercase;
        letter-spacing:.03em;
        padding:11px 12px;
        text-align:left;
        border-top:1px solid #edf2f7;
        border-bottom:1px solid #edf2f7;
    }

    .runsheet-order-table td{
        padding:12px;
        border-bottom:1px solid #edf2f7;
        vertical-align:top;
        font-size:12px;
    }

    .runsheet-order-client{
        display:grid;
        gap:3px;
    }

    .runsheet-order-client strong{
        color:var(--run-ink);
        font-size:13px;
        font-weight:900;
    }

    .runsheet-order-client span{
        color:#667085;
        font-size:11px;
        font-weight:750;
    }

    .runsheet-modal-empty{
        padding:16px;
        border-radius:18px;
        border:1px dashed #d9e2ef;
        background:#fafcff;
        color:#64748b;
        font-size:13px;
        font-weight:800;
    }

    @keyframes runsheetFade{
        from{opacity:0;transform:translateY(12px);}
        to{opacity:1;transform:translateY(0);}
    }

    @keyframes runsheetPanelIn{
        from{opacity:0;transform:translateY(10px) scale(.985);}
        to{opacity:1;transform:translateY(0) scale(1);}
    }

    @keyframes runsheetModalIn{
        from{opacity:0;transform:translateY(12px) scale(.985);}
        to{opacity:1;transform:translateY(0) scale(1);}
    }

    @media(max-width:1400px){
        .runsheet-head{
            grid-template-columns:1fr;
        }
    }

    @media(max-width:1280px){
        .runsheet-stats{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }

        .runsheet-filters{
            grid-template-columns:repeat(3, minmax(0, 1fr));
        }

        .runsheet-filters > .runsheet-filter-input{
            grid-column:1 / -1;
        }

        .runsheet-detail-grid{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width:980px){
        .runsheet-stats,
        .runsheet-filters,
        .runsheet-detail-grid{
            grid-template-columns:1fr;
        }

        .runsheet-create-btn{
            width:100%;
        }

        .runsheet-modal{
            padding:14px;
        }

        .runsheet-modal-head,
        .runsheet-modal-body{
            padding:18px;
        }
    }
    /* =========================================================
   Wassili Runsheet Premium Compact
========================================================= */

.runsheet-crumbs,
.runsheet-subtitle,
.runsheet-table-head p,
.runsheet-empty p,
.runsheet-modal-head p,
.runsheet-detail-card span:not(.run-status) {
    display: none;
}

.runsheet-head {
    padding: 22px 26px;
    border-radius: 26px;
    background: linear-gradient(135deg, #ffffff, #f8fafc);
    border: 1px solid #e2e8f0;
    box-shadow: 0 18px 42px rgba(15, 23, 42, .07);
    align-items: center;
}

.runsheet-title {
    font-size: 32px;
    font-weight: 950;
    letter-spacing: -.045em;
}

.runsheet-stats {
    gap: 14px;
}

.runsheet-stat {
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

.runsheet-stat.open {
    background: linear-gradient(135deg, #dcfce7 0%, #7dd3b0 100%);
}

.runsheet-stat.closed {
    background: linear-gradient(135deg, #ffe4e6 0%, #fda4af 100%);
}

.runsheet-stat.progress {
    background: linear-gradient(135deg, #dbeafe 0%, #7c6ee6 100%);
}

.runsheet-stat.value {
    background: linear-gradient(135deg, #ffedd5 0%, #f4c46f 100%);
}

.runsheet-stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 15px;
    background: rgba(255,255,255,.58);
    color: #1e1545;
    font-size: 0;
    flex: 0 0 auto;
}

.runsheet-stat.open .runsheet-stat-icon::before {
    content: "\eb2d";
    font-family: "tabler-icons";
    font-size: 22px;
}

.runsheet-stat.closed .runsheet-stat-icon::before {
    content: "\ea5f";
    font-family: "tabler-icons";
    font-size: 22px;
}

.runsheet-stat.progress .runsheet-stat-icon::before {
    content: "\ec1f";
    font-family: "tabler-icons";
    font-size: 22px;
}

.runsheet-stat.value .runsheet-stat-icon::before {
    content: "\eb66";
    font-family: "tabler-icons";
    font-size: 22px;
}

.runsheet-stat strong {
    font-size: 26px;
}

.runsheet-stat > span:not(.runsheet-stat-icon) {
    font-size: 12px;
    color: #1e293b;
}

.runsheet-filter-card,
.runsheet-table-card {
    border-radius: 24px;
    background: rgba(255,255,255,.96);
    border: 1px solid #e2e8f0;
    box-shadow: 0 18px 40px rgba(15, 23, 42, .07);
}

.runsheet-filter-input,
.runsheet-filter-select,
.runsheet-filter-date {
    min-height: 44px;
    background: #f8fafc;
    border-color: #dbe4ef;
}

.runsheet-table-head h3 {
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

.izo-premium-btn[aria-disabled="true"] {
    opacity: .55;
    pointer-events: none;
    box-shadow: none;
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

.run-action-btn {
    border-radius: 12px;
}

.runsheet-modal-panel {
    border-radius: 24px;
}

@media(max-width: 980px) {
    .runsheet-head {
        padding: 18px;
    }

    .runsheet-title {
        font-size: 24px;
    }

    .runsheet-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<style>
    .runsheet-manage-grid{
        display:grid;
        gap:14px;
    }

    .runsheet-manage-search{
        width:100%;
        min-height:42px;
        padding:0 13px;
        border-radius:13px;
        border:1px solid #dfe7f1;
        background:#f8fafc;
        color:var(--run-ink);
        font-size:13px;
        font-weight:750;
        outline:none;
    }

    .runsheet-manage-search:focus{
        border-color:var(--run-orange);
        box-shadow:0 0 0 4px rgba(255,122,47,.1);
        background:#fff;
    }

    .runsheet-manage-list{
        display:grid;
        gap:10px;
        max-height:320px;
        overflow:auto;
        padding-right:4px;
    }

    .runsheet-manage-order{
        display:grid;
        gap:8px;
        padding:14px;
        border-radius:18px;
        background:#fbfdff;
        border:1px solid #e5edf7;
    }

    .runsheet-manage-top{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
    }

    .runsheet-manage-order strong{
        color:var(--run-ink);
        font-size:14px;
        font-weight:900;
    }

    .runsheet-manage-order span{
        color:#52627d;
        font-size:12px;
        font-weight:750;
        line-height:1.5;
    }

    .runsheet-manage-selected{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
    }

    .runsheet-manage-chip{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:30px;
        padding:0 12px;
        border-radius:999px;
        background:var(--run-purple-soft);
        color:var(--run-purple);
        font-size:11px;
        font-weight:900;
    }

    .runsheet-manage-note,
    .runsheet-manage-empty{
        padding:14px 16px;
        border-radius:18px;
        background:#f8fafc;
        border:1px dashed #d9e2ef;
        color:#64748b;
        font-size:13px;
        font-weight:800;
    }

    .runsheet-manage-actions{
        display:flex;
        justify-content:flex-end;
        gap:10px;
        flex-wrap:wrap;
    }

    .runsheet-print-link[type="button"],
    .runsheet-print-link[type="submit"]{
        cursor:pointer;
    }

    .runsheet-print-link[disabled]{
        opacity:.55;
        cursor:not-allowed;
    }
</style>

<div class="runsheet-page">
    <div class="runsheet-crumbs">
        <span>Dashboard</span>
        <span>&rsaquo;</span>
        <span>Operations</span>
        <span>&rsaquo;</span>
        <span>Runsheet</span>
    </div>

    @if(session('error'))
        <div class="alert-error">{{ session('error') }}</div>
    @endif

    <div class="runsheet-head">
        <div class="runsheet-copy">
            <h1 class="runsheet-title">Runsheet Operations</h1>
            
        </div>

        <a
    href="{{ $canCreateRunsheet ? route('admin.runsheets.create') : '#' }}"
    class="izo-premium-btn runsheet-create-btn"
    aria-disabled="{{ $canCreateRunsheet ? 'false' : 'true' }}"
>
    <i class="ti ti-plus"></i>
    <span>Nouvelle runsheet</span>
</a>
    </div>

    <section class="runsheet-stats">
        <article class="runsheet-stat open">
            <span class="runsheet-stat-icon">OP</span>
            <strong>{{ number_format($stats['open'], 0, ',', ' ') }}</strong>
            <span>Runsheets ouvertes</span>
        </article>

        <article class="runsheet-stat closed">
            <span class="runsheet-stat-icon">CL</span>
            <strong>{{ number_format($stats['closed'], 0, ',', ' ') }}</strong>
            <span>Runsheets fermees</span>
        </article>

        <article class="runsheet-stat progress">
            <span class="runsheet-stat-icon">CMD</span>
            <strong>{{ number_format($stats['ordersInProgress'], 0, ',', ' ') }}</strong>
            <span>Commandes en livraison</span>
        </article>

        <article class="runsheet-stat value">
            <span class="runsheet-stat-icon">DT</span>
            <strong>{{ number_format((float) $stats['valueInProgress'], 2, ',', ' ') }}</strong>
            <span>Valeur en cours</span>
        </article>
    </section>

    <section class="runsheet-filter-card">
        <form method="GET" action="{{ route('admin.runsheets.index') }}" class="runsheet-filters">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                class="runsheet-filter-input"
                placeholder="Rechercher runsheet, commande, livreur..."
            >

            <select name="status" class="runsheet-filter-select">
                <option value="">Statut</option>
                <option value="open" @selected($filters['status'] === 'open')>Ouvert</option>
                <option value="closed" @selected($filters['status'] === 'closed')>Ferme</option>
            </select>

            <select name="driver_id" class="runsheet-filter-select">
                <option value="">Assigne a</option>
                @foreach($drivers as $driver)
                    <option value="{{ $driver->id }}" @selected($filters['driver_id'] === (string) $driver->id)>{{ $driver->name }}</option>
                @endforeach
            </select>

            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="runsheet-filter-date">
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="runsheet-filter-date">

            <div class="runsheet-filter-actions">
                <button type="submit" class="izo-premium-btn small">
    <i class="ti ti-filter"></i>
    <span>Filtrer</span>
</button>

<a href="{{ route('admin.runsheets.index') }}" class="izo-reset-premium">
    Réinitialiser
</a>
            </div>
        </form>

        @unless($canCreateRunsheet)
            <div class="runsheet-inline-note">
                @if($drivers->isEmpty())
                    Aucun livreur actif n'est disponible pour ouvrir une runsheet.
                @elseif($availableOrders->isEmpty())
                    Aucune commande <strong>Au depot</strong> n'est disponible pour lancer une nouvelle tournee.
                @endif
            </div>
        @endunless
    </section>

    <section class="runsheet-table-card">
        <div class="runsheet-table-head">
            <div>
                <h3>Liste des operations</h3>
                
            </div>
            <span class="runsheet-count-pill">{{ number_format($runsheets->total(), 0, ',', ' ') }} operation(s)</span>
        </div>

        @if($runsheets->count())
            <div class="runsheet-table-wrap">
                <table class="runsheet-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Statut</th>
                            <th>Assigne a</th>
                            <th>Commandes</th>
                            <th>Info livraison</th>
                            <th>Ouvert</th>
                            <th>Ferme</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($runsheets as $runsheet)
                            <tr>
                                <td>
                                    <span class="run-id">#{{ $runsheet->id }}</span>
                                </td>
                                <td>
                                    <span class="run-status {{ $runsheet->status }}">
                                        {{ $runsheet->status === 'open' ? 'Ouvert' : 'Ferme' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="run-driver">
                                        <strong>{{ $runsheet->driver?->name ?? 'Non assigne' }}</strong>
                                        <span>Livreur</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="run-orders">
                                        @if($runsheet->status === 'closed')
                                            <strong>{{ $runsheet->delivered_orders_count }} Livre &bull; {{ $runsheet->non_delivered_orders_count }} Non livre</strong>
                                            <span>{{ $runsheet->orders_count }} commande(s) au total</span>
                                        @else
                                            <strong>{{ $runsheet->orders_count }} commande(s)</strong>
                                            <span>{{ $runsheet->remaining_orders_count }} en cours @if($runsheet->delivered_orders_count > 0)&bull; {{ $runsheet->delivered_orders_count }} livree(s) @endif</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="run-delivery">
                                        @if($runsheet->status === 'closed')
                                            <strong>{{ number_format((float) $runsheet->delivered_amount, 2, ',', ' ') }} DT <span>({{ number_format((float) $runsheet->service_amount, 2, ',', ' ') }} DT)</span></strong>
                                            <span>{{ number_format((float) $runsheet->success_rate, 1, ',', ' ') }}% succes</span>
                                        @else
                                            <strong>-</strong>
                                            <em>{{ number_format((float) $runsheet->orders_total_amount, 2, ',', ' ') }} DT planifies</em>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="run-timestamp">
                                        {{ optional($runsheet->opened_at)->format('d/m/Y H:i') ?? '-' }}
                                        <strong>{{ $runsheet->openedBy?->name ?? 'Systeme' }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <div class="run-timestamp">
                                        {{ optional($runsheet->closed_at)->format('d/m/Y H:i') ?? '-' }}
                                        <strong>{{ $runsheet->closedBy?->name ?? '-' }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <div class="run-actions">
                                        <button type="button" class="run-action-btn" data-runsheet-view="{{ $runsheet->id }}" aria-label="Voir la runsheet" title="Voir la runsheet">
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2 12C4.8 7.6 8.1 5.4 12 5.4C15.9 5.4 19.2 7.6 22 12C19.2 16.4 15.9 18.6 12 18.6C8.1 18.6 4.8 16.4 2 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.8"/></svg>
                                        </button>

                                        <a href="{{ route('admin.runsheets.print', $runsheet) }}" target="_blank" class="run-action-btn" aria-label="Imprimer la runsheet" title="Imprimer la runsheet">
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V4H17V8" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M7 18H5.8C4.81 18 4 17.19 4 16.2V10.8C4 9.81 4.81 9 5.8 9H18.2C19.19 9 20 9.81 20 10.8V16.2C20 17.19 19.19 18 18.2 18H17" stroke="currentColor" stroke-width="1.8"/><path d="M7 14H17V20H7V14Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                                        </a>

                                        <a href="{{ route('admin.runsheets.show', $runsheet) }}" class="run-action-btn" aria-label="Gerer la runsheet" title="Gerer la runsheet">
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10.2 4H13.8L14.5 6.2C14.8 6.3 15.1 6.4 15.4 6.5L17.5 5.4L20 7.9L18.9 10C19 10.3 19.1 10.6 19.2 10.9L21.4 11.6V15.2L19.2 15.9C19.1 16.2 19 16.5 18.9 16.8L20 18.9L17.5 21.4L15.4 20.3C15.1 20.4 14.8 20.5 14.5 20.6L13.8 22.8H10.2L9.5 20.6C9.2 20.5 8.9 20.4 8.6 20.3L6.5 21.4L4 18.9L5.1 16.8C5 16.5 4.9 16.2 4.8 15.9L2.6 15.2V11.6L4.8 10.9C4.9 10.6 5 10.3 5.1 10L4 7.9L6.5 5.4L8.6 6.5C8.9 6.4 9.2 6.3 9.5 6.2L10.2 4Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="12" cy="13.2" r="2.7" stroke="currentColor" stroke-width="1.5"/></svg>
                                        </a>

                                        @if($runsheet->status === 'open')
                                            <form method="POST" action="{{ route('admin.runsheets.close', $runsheet) }}" onsubmit="return confirm('Fermer cette runsheet ?');">
                                                @csrf
                                                <button type="submit" class="run-action-btn danger" aria-label="Fermer la runsheet" title="Fermer la runsheet">
                                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 11V8.8C8 6.15 10.15 4 12.8 4C15.45 4 17.6 6.15 17.6 8.8V11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M7.8 11H17.2C18.19 11 19 11.81 19 12.8V18.2C19 19.19 18.19 20 17.2 20H7.8C6.81 20 6 19.19 6 18.2V12.8C6 11.81 6.81 11 7.8 11Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12.5" cy="15.5" r="1.2" fill="currentColor"/></svg>
                                                </button>
                                            </form>
                                        @else
                                            <span class="run-action-label">Cloturee</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="runsheet-footer">
                <div>Total: {{ number_format($runsheets->total(), 0, ',', ' ') }} element(s)</div>
                <div>{{ $runsheets->links() }}</div>
            </div>
        @else
            <div class="runsheet-empty">
                <strong>Aucune runsheet pour le moment</strong>
                <p>Ouvre une nouvelle runsheet a partir des commandes au depot pour commencer le suivi des tournees depuis cette vue admin.</p>
                @if($canCreateRunsheet)
                    <a href="{{ route('admin.runsheets.create') }}" class="izo-premium-btn small">
    <i class="ti ti-plus"></i>
    <span>Créer la première</span>
</a>
                @endif
            </div>
        @endif
    </section>
</div>

<div class="runsheet-modal" id="runsheetDetailModal">
    <div class="runsheet-modal-panel">
        <div class="runsheet-modal-head">
            <div>
                <div class="runsheet-modal-title">
                    <h3 id="detailRunsheetTitle">Runsheet</h3>
                    <span class="run-status open" id="detailRunsheetStatus">Ouverte</span>
                </div>
                <p id="detailRunsheetSubtitle">Consultez les chiffres et les commandes reelles rattachees a cette operation.</p>
            </div>

            <button type="button" class="runsheet-modal-close" id="closeRunsheetDetailModal">&times;</button>
        </div>

        <div class="runsheet-modal-body">
            <div class="runsheet-modal-top">
                <div class="runsheet-detail-card" style="min-width:260px;">
                    <h4>Resume</h4>
                    <strong id="detailRunsheetSummary">0 commande</strong>
                    <span id="detailRunsheetSummaryMeta">0% succes</span>
                </div>

                <div class="runsheet-modal-actions">
                    <a href="#" target="_blank" class="runsheet-print-link" id="detailRunsheetPrint">Imprimer</a>
                    <button type="button" class="runsheet-print-link" id="detailRunsheetManageDriver" hidden>Changer livreur</button>
                    <button type="button" class="runsheet-print-link" id="detailRunsheetManageOrders" hidden>Ajouter commandes</button>
                    <form method="POST" id="detailRunsheetCloseForm" hidden>
                        @csrf
                        <button type="submit" class="runsheet-print-link" onclick="return confirm('Fermer cette runsheet ?');">Fermer</button>
                    </form>
                    <button type="button" class="runsheet-print-link" id="detailRunsheetReopen" hidden>Rouvrir</button>
                </div>
            </div>

            <div class="runsheet-detail-grid">
                <div class="runsheet-detail-card">
                    <h4>Assigne a</h4>
                    <strong id="detailDriverName">-</strong>
                    <span>Livreur responsable de la tournee</span>
                </div>

                <div class="runsheet-detail-card">
                    <h4>Ouverture</h4>
                    <strong id="detailOpenedAt">-</strong>
                    <span id="detailOpenedBy">Systeme</span>
                </div>

                <div class="runsheet-detail-card">
                    <h4>Fermeture</h4>
                    <strong id="detailClosedAt">-</strong>
                    <span id="detailClosedBy">-</span>
                </div>

                <div class="runsheet-detail-card">
                    <h4>Livraison</h4>
                    <strong id="detailDeliveryAmount">0,00 DT</strong>
                    <span id="detailServiceAmount">0,00 DT de frais</span>
                </div>

                <div class="runsheet-detail-card full">
                    <h4>Notes</h4>
                    <span id="detailRunsheetNotes">Aucune note operationnelle.</span>
                </div>
            </div>

            <div class="runsheet-detail-card full">
                <h4>Commandes de la runsheet</h4>
                <div class="runsheet-table-wrap" style="padding:0;margin-top:6px;">
                    <table class="runsheet-order-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Expediteur</th>
                                <th>Ville</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Barcode</th>
                            </tr>
                        </thead>
                        <tbody id="detailRunsheetOrders"></tbody>
                    </table>
                </div>
                <div class="runsheet-modal-empty" id="detailRunsheetEmpty" style="display:none;">Aucune commande chargee dans cette runsheet.</div>
            </div>
        </div>
    </div>
</div>

<div class="runsheet-modal" id="runsheetDriverModal">
    <div class="runsheet-modal-panel" style="width:min(520px, 100%);">
        <div class="runsheet-modal-head">
            <div>
                <div class="runsheet-modal-title">
                    <h3>Changer le livreur</h3>
                </div>
                <p>Reaffectez la tournee a un autre livreur actif.</p>
            </div>

            <button type="button" class="runsheet-modal-close" data-runsheet-secondary-close>&times;</button>
        </div>

        <form method="POST" id="runsheetDriverForm">
            @csrf
            <div class="runsheet-modal-body">
                <div class="runsheet-detail-card full">
                    <h4>Livreur</h4>
                    <select name="driver_id" id="runsheetDriverSelect" class="runsheet-manage-search" required>
                        <option value="">Selectionner un livreur</option>
                        @foreach($drivers as $driver)
                            <option value="{{ $driver->id }}">{{ $driver->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="runsheet-manage-note">
                    La reaffectation garde les memes commandes et la meme tournee, mais change le livreur responsable sur le terrain.
                </div>

                <div class="runsheet-manage-actions">
                    <button type="button" class="runsheet-print-link" data-runsheet-secondary-close>Annuler</button>
                    <button type="submit" class="runsheet-print-link">Mettre a jour</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="runsheet-modal" id="runsheetOrdersModal">
    <div class="runsheet-modal-panel" style="width:min(860px, 100%);">
        <div class="runsheet-modal-head">
            <div>
                <div class="runsheet-modal-title">
                    <h3>Ajouter des commandes</h3>
                </div>
                <p>Recherche rapide par ID, client, ville ou code-barres. La douchette peut scanner directement dans ce champ.</p>
            </div>

            <button type="button" class="runsheet-modal-close" data-runsheet-secondary-close>&times;</button>
        </div>

        <form method="POST" id="runsheetOrdersForm">
            @csrf
            <div class="runsheet-modal-body">
                <div class="runsheet-manage-grid">
                    <input
                        type="text"
                        id="runsheetOrderSearchInput"
                        class="runsheet-manage-search"
                        placeholder="Scanner ou rechercher une commande..."
                        autocomplete="off"
                    >

                    <div class="runsheet-manage-selected">
                        <span class="runsheet-manage-chip" id="runsheetSelectedOrdersChip">0 commande ajoutee</span>
                        <span class="runsheet-manage-chip" id="runsheetVisibleOrdersChip">0 visible</span>
                    </div>

                    <div class="runsheet-manage-note">
                        Les commandes ajoutees passent immediatement du depot vers En livraison et rejoignent la tournee en cours.
                    </div>

                    <div class="runsheet-manage-list" id="runsheetOrdersList"></div>
                    <div class="runsheet-manage-empty" id="runsheetOrdersEmpty" style="display:none;">Aucune commande disponible avec ce filtre.</div>
                    <div id="runsheetOrdersInputs" style="display:none;"></div>
                </div>

                <div class="runsheet-manage-actions">
                    <button type="button" class="runsheet-print-link" data-runsheet-secondary-close>Annuler</button>
                    <button type="submit" class="runsheet-print-link" id="runsheetOrdersSubmit" disabled>Ajouter a la runsheet</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="runsheet-modal" id="runsheetReopenModal">
    <div class="runsheet-modal-panel" style="width:min(520px, 100%);">
        <div class="runsheet-modal-head">
            <div>
                <div class="runsheet-modal-title">
                    <h3>Rouvrir la runsheet</h3>
                </div>
                <p>Cette action remet la tournee en mode actif.</p>
            </div>

            <button type="button" class="runsheet-modal-close" data-runsheet-secondary-close>&times;</button>
        </div>

        <form method="POST" id="runsheetReopenForm">
            @csrf
            <div class="runsheet-modal-body">
                <div class="runsheet-manage-note" id="runsheetReopenNote">
                    La runsheet va repasser en statut ouvert pour permettre une reprise de traitement.
                </div>

                <div class="runsheet-manage-actions">
                    <button type="button" class="runsheet-print-link" data-runsheet-secondary-close>Annuler</button>
                    <button type="submit" class="runsheet-print-link">Rouvrir</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    const runsheetDataset = @json($runsheetPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    const runsheetDetailModal = document.getElementById('runsheetDetailModal');
    const detailRunsheetTitle = document.getElementById('detailRunsheetTitle');
    const detailRunsheetStatus = document.getElementById('detailRunsheetStatus');
    const detailRunsheetSummary = document.getElementById('detailRunsheetSummary');
    const detailRunsheetSummaryMeta = document.getElementById('detailRunsheetSummaryMeta');
    const detailDriverName = document.getElementById('detailDriverName');
    const detailOpenedAt = document.getElementById('detailOpenedAt');
    const detailOpenedBy = document.getElementById('detailOpenedBy');
    const detailClosedAt = document.getElementById('detailClosedAt');
    const detailClosedBy = document.getElementById('detailClosedBy');
    const detailDeliveryAmount = document.getElementById('detailDeliveryAmount');
    const detailServiceAmount = document.getElementById('detailServiceAmount');
    const detailRunsheetNotes = document.getElementById('detailRunsheetNotes');
    const detailRunsheetOrders = document.getElementById('detailRunsheetOrders');
    const detailRunsheetEmpty = document.getElementById('detailRunsheetEmpty');
    const detailRunsheetPrint = document.getElementById('detailRunsheetPrint');
    const closeRunsheetDetailModal = document.getElementById('closeRunsheetDetailModal');

    const money = (value) => `${Number(value || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} DT`;
    const text = (value, fallback = '-') => value === null || value === undefined || value === '' ? fallback : value;
    const escapeHtml = (value) => String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const openRunsheetDetail = (runsheetId) => {
        const data = runsheetDataset[String(runsheetId)] ?? runsheetDataset[runsheetId];

        if (!data) {
            return;
        }

        detailRunsheetTitle.textContent = `Runsheet #${data.id}`;
        detailRunsheetStatus.textContent = data.status_label;
        detailRunsheetStatus.className = `run-status ${data.status}`;
        detailRunsheetSummary.textContent = `${data.orders_count} commande(s)`;
        detailRunsheetSummaryMeta.textContent = `${data.delivered_orders_count} livree(s) • ${data.non_delivered_orders_count} non livree(s) • ${Number(data.success_rate || 0).toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}% succes`;
        detailDriverName.textContent = text(data.driver_name, 'Non assigne');
        detailOpenedAt.textContent = text(data.opened_at);
        detailOpenedBy.textContent = text(data.opened_by, 'Systeme');
        detailClosedAt.textContent = text(data.closed_at);
        detailClosedBy.textContent = text(data.closed_by);
        detailDeliveryAmount.textContent = data.status === 'closed' ? money(data.delivered_amount) : money(data.orders_total_amount);
        detailServiceAmount.textContent = data.status === 'closed'
            ? `${money(data.service_amount)} de frais`
            : `${data.remaining_orders_count} commande(s) encore en cours`;
        detailRunsheetNotes.textContent = text(data.notes, 'Aucune note operationnelle.');
        detailRunsheetPrint.href = `{{ url('/admin/runsheets') }}/${data.id}/print`;

        if (Array.isArray(data.orders) && data.orders.length > 0) {
            detailRunsheetOrders.innerHTML = data.orders.map((order) => `
                <tr>
                    <td>#${escapeHtml(order.id)}</td>
                    <td>
                        <div class="runsheet-order-client">
                            <strong>${escapeHtml(text(order.client_name))}</strong>
                            <span>${escapeHtml(text(order.phone))}</span>
                            <span>${escapeHtml(text(order.address))}</span>
                        </div>
                    </td>
                    <td>${escapeHtml(text(order.shipper_name))}</td>
                    <td>${escapeHtml(text(order.city))}</td>
                    <td>${escapeHtml(money(order.total))}</td>
                    <td>${escapeHtml(text(order.order_status))}</td>
                    <td>${escapeHtml(text(order.external_barcode))}</td>
                </tr>
            `).join('');

            detailRunsheetEmpty.style.display = 'none';
        } else {
            detailRunsheetOrders.innerHTML = '';
            detailRunsheetEmpty.style.display = 'block';
        }

        runsheetDetailModal.classList.add('active');
    };

    const closeRunsheetDetail = () => runsheetDetailModal?.classList.remove('active');

    document.querySelectorAll('[data-runsheet-view]').forEach((button) => {
        button.addEventListener('click', () => openRunsheetDetail(button.dataset.runsheetView));
    });

    closeRunsheetDetailModal?.addEventListener('click', closeRunsheetDetail);

    runsheetDetailModal?.addEventListener('click', (event) => {
        if (event.target === runsheetDetailModal) {
            closeRunsheetDetail();
        }
    });
    const runsheetBaseUrl = @json(url('/admin/runsheets'));

const runsheetDriverModal = document.getElementById('runsheetDriverModal');
const runsheetOrdersModal = document.getElementById('runsheetOrdersModal');
const runsheetDriverForm = document.getElementById('runsheetDriverForm');
const runsheetOrdersForm = document.getElementById('runsheetOrdersForm');
const detailRunsheetManageDriver = document.getElementById('detailRunsheetManageDriver');
const detailRunsheetManageOrders = document.getElementById('detailRunsheetManageOrders');
const runsheetDriverSelect = document.getElementById('runsheetDriverSelect');

let activeRunsheetData = null;

const openSecondaryRunsheetModal = (modal) => {
    modal?.classList.add('active');
};

const closeSecondaryRunsheetModals = () => {
    runsheetDriverModal?.classList.remove('active');
    runsheetOrdersModal?.classList.remove('active');
};

document.querySelectorAll('[data-runsheet-secondary-close]').forEach((button) => {
    button.addEventListener('click', closeSecondaryRunsheetModals);
});

const openRunsheetDetailOriginal = openRunsheetDetail;

openRunsheetDetail = (id) => {
    const data = runsheetDataset[id];

    if (!data) {
        return;
    }

    activeRunsheetData = data;

    openRunsheetDetailOriginal(id);

    detailRunsheetManageDriver.hidden = false;
    detailRunsheetManageOrders.hidden = false;

    if (runsheetDriverForm) {
        runsheetDriverForm.action = `${runsheetBaseUrl}/${data.id}/driver`;
    }

    if (runsheetOrdersForm) {
        runsheetOrdersForm.action = `${runsheetBaseUrl}/${data.id}/orders`;
    }

    if (runsheetDriverSelect) {
        runsheetDriverSelect.value = data.driver_id || '';
    }
};

detailRunsheetManageDriver?.addEventListener('click', () => {
    if (!activeRunsheetData) {
        return;
    }

    runsheetDriverForm.action = `${runsheetBaseUrl}/${activeRunsheetData.id}/driver`;
    runsheetDriverSelect.value = activeRunsheetData.driver_id || '';
    openSecondaryRunsheetModal(runsheetDriverModal);
});

detailRunsheetManageOrders?.addEventListener('click', () => {
    if (!activeRunsheetData) {
        return;
    }

    runsheetOrdersForm.action = `${runsheetBaseUrl}/${activeRunsheetData.id}/orders`;
    openSecondaryRunsheetModal(runsheetOrdersModal);
});
</script>
@endsection
