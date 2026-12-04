@extends('layouts.admin')

@section('title', 'Ajouter au stock')

@php
    $canManageStockConfig = auth()->user()?->role === 'admin';
    $canExecuteStock = $rule->is_active && ($rule->allowsRole(auth()->user()?->role, 'execute') || $canManageStockConfig);
@endphp

@section('content')
<style>
    .stock-page{
        --stock-ink: var(--ink);
        --stock-muted: var(--muted);
        --stock-line: var(--line);
        --stock-card: var(--card);
        --stock-bg: var(--bg);
        --stock-purple: var(--p);
        --stock-purple-soft: var(--p3);
        --stock-orange: var(--o);
        --stock-orange-soft: var(--o2);
        --stock-green: var(--g);
        --stock-green-soft: var(--g2);
        --stock-red: var(--r);
        --stock-red-soft: var(--r2);
        --stock-blue: var(--b);
        --stock-blue-soft: var(--b2);
        display:grid;
        gap:16px;
        min-width:0;
        animation:stockFade .42s ease;
    }

    .stock-page > *{
        min-width:0;
        max-width:100%;
    }

    .stock-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
    }

    .stock-copy{
        display:grid;
        gap:6px;
        max-width:760px;
    }

    .stock-title{
        font-size:26px;
        line-height:1.04;
        font-weight:950;
        color:var(--stock-ink);
        letter-spacing:-.03em;
    }

    .stock-subtitle{
        color:var(--stock-muted);
        font-size:13px;
        font-weight:700;
    }

    .stock-head-side{
        display:grid;
        gap:8px;
        justify-items:end;
    }

    .stock-live-pill,
    .stock-target-pill{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:34px;
        padding:0 14px;
        border-radius:999px;
        font-size:12px;
        font-weight:950;
        white-space:nowrap;
    }

    .stock-live-pill{
        background:var(--stock-orange-soft);
        color:var(--stock-orange);
    }

    .stock-target-pill{
        background:var(--stock-blue-soft);
        color:var(--stock-blue);
    }

    .stock-stats{
        display:grid;
        grid-template-columns:repeat(3, minmax(0, 1fr));
        gap:10px;
    }

    .stock-stat{
        position:relative;
        overflow:hidden;
        display:grid;
        grid-template-columns:auto 1fr;
        grid-template-areas:
            "icon value"
            "label label";
        gap:7px 10px;
        min-height:82px;
        padding:12px 14px;
        border-radius:18px;
        border:1px solid var(--stock-line);
        box-shadow:0 14px 28px rgba(7,20,47,.045);
        transition:transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        animation:stockPanelIn .42s ease both;
    }

    .stock-stat:hover{
        transform:translateY(-1px);
        border-color:#dbe4ef;
        box-shadow:0 18px 30px rgba(7,20,47,.06);
    }

    .stock-stat::after{
        content:'';
        position:absolute;
        right:-10px;
        bottom:-12px;
        width:34px;
        height:34px;
        border-radius:999px;
        background:rgba(255,255,255,.24);
    }

    .stock-stat.purple{background:linear-gradient(135deg,#faf8ff,#f2edff);}
    .stock-stat.orange{background:linear-gradient(135deg,#fffaf5,#fff1e8);}
    .stock-stat.blue{background:linear-gradient(135deg,#f8fbff,#eef5ff);}

    .stock-stat-icon{
        grid-area:icon;
        width:24px;
        height:24px;
        display:grid;
        place-items:center;
        border-radius:8px;
        background:rgba(255,255,255,.92);
        color:var(--stock-purple);
        font-size:7px;
        font-weight:950;
        box-shadow:0 6px 12px rgba(7,20,47,.04);
    }

    .stock-stat strong{
        grid-area:value;
        align-self:end;
        display:block;
        color:var(--stock-ink);
        font-size:24px;
        line-height:1;
        font-weight:950;
    }

    .stock-stat span:not(.stock-stat-icon){
        grid-area:label;
        color:#344054;
        font-size:11px;
        font-weight:800;
    }

    .stock-workspace{
        display:grid;
        grid-template-columns:minmax(0, 1.2fr) minmax(320px, .8fr);
        gap:18px;
        align-items:start;
    }

    .stock-card{
        background:rgba(255,255,255,.92);
        border:1px solid var(--stock-line);
        border-radius:24px;
        box-shadow:0 16px 34px rgba(7,20,47,.05);
    }

    .stock-card-body{
        padding:20px;
    }

    .stock-card-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
        margin-bottom:16px;
    }

    .stock-card-head h3{
        font-size:21px;
        font-weight:950;
        color:var(--stock-ink);
    }

    .stock-card-head p{
        margin-top:4px;
        color:var(--stock-muted);
        font-size:13px;
        font-weight:700;
    }

    .stock-card-pill{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:34px;
        padding:0 14px;
        border-radius:999px;
        background:var(--stock-orange-soft);
        color:var(--stock-orange);
        font-size:12px;
        font-weight:950;
    }

    .stock-inline-error{
        margin-bottom:14px;
    }

    .stock-note{
        padding:13px 15px;
        border-radius:18px;
        background:var(--stock-red-soft);
        border:1px solid #fecdd3;
        color:#b42318;
        font-size:12px;
        font-weight:800;
    }

    .scan-shell{
        display:grid;
        gap:16px;
    }

    .scan-box{
        display:grid;
        gap:16px;
        padding:18px;
        border-radius:22px;
        background:linear-gradient(180deg, rgba(248,250,252,.95), rgba(255,255,255,.98));
        border:1px solid #edf2f7;
    }

    .scan-copy{
        display:grid;
        gap:6px;
    }

    .scan-copy h4{
        font-size:18px;
        font-weight:950;
        color:var(--stock-ink);
    }

    .scan-copy p{
        color:var(--stock-muted);
        font-size:13px;
        font-weight:700;
    }

    .scan-settings{
        display:grid;
        grid-template-columns:minmax(0, 1fr) minmax(230px, 320px);
        gap:12px;
        align-items:end;
    }

    .scan-field{
        display:grid;
        gap:8px;
    }

    .scan-field label{
        color:#344054;
        font-size:12px;
        font-weight:850;
    }

    .scan-select,
    .scan-input{
        width:100%;
        min-height:48px;
        padding:0 14px;
        border-radius:15px;
        border:1px solid #dfe7f1;
        background:#fff;
        color:var(--stock-ink);
        font-size:13px;
        font-weight:750;
        outline:none;
        transition:border-color .2s ease, box-shadow .2s ease, background-color .2s ease;
    }

    .scan-input{
        min-height:54px;
        padding:0 16px;
        font-size:14px;
    }

    .scan-select:focus,
    .scan-input:focus{
        border-color:var(--stock-orange);
        box-shadow:0 0 0 4px rgba(255,122,47,.10);
        background:white;
    }

    .scan-form{
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
    }

    .scan-submit,
    .scan-camera-btn{
        min-height:54px;
        border-radius:16px;
        padding:0 18px;
        font-size:14px;
    }

    .scan-reader-status{
        display:inline-flex;
        align-items:center;
        gap:8px;
        min-height:40px;
        padding:0 14px;
        border-radius:14px;
        background:#f8fafc;
        border:1px solid #dfe7f1;
        color:#344054;
        font-size:12px;
        font-weight:850;
    }

    .scan-reader-dot{
        width:10px;
        height:10px;
        border-radius:999px;
        background:#16a34a;
        box-shadow:0 0 0 6px rgba(22,163,74,.10);
        flex:0 0 10px;
    }

    .camera-shell{
        display:none;
        gap:12px;
        padding:16px;
        border-radius:20px;
        border:1px solid #dfe7f1;
        background:#fff;
    }

    .camera-shell.active{
        display:grid;
    }

    .camera-head{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
    }

    .camera-head strong{
        color:var(--stock-ink);
        font-size:14px;
        font-weight:900;
    }

    .camera-head span{
        color:var(--stock-muted);
        font-size:12px;
        font-weight:750;
    }

    .camera-close{
        min-height:38px;
        padding:0 14px;
        border:none;
        border-radius:12px;
        background:#f3f6fb;
        color:#475467;
        font-size:12px;
        font-weight:850;
        cursor:pointer;
    }

    .camera-stage{
        position:relative;
        overflow:hidden;
        border-radius:18px;
        border:1px solid #dfe7f1;
        background:#0f172a;
        min-height:240px;
    }

    .camera-video{
        width:100%;
        min-height:240px;
        display:block;
        object-fit:cover;
    }

    .camera-overlay{
        position:absolute;
        inset:0;
        display:grid;
        place-items:center;
        pointer-events:none;
    }

    .camera-frame{
        width:min(72%, 360px);
        aspect-ratio:2.6 / 1;
        border:2px solid rgba(255,255,255,.92);
        border-radius:18px;
        box-shadow:0 0 0 999px rgba(7,20,47,.18);
    }

    .camera-status{
        padding:12px 14px;
        border-radius:16px;
        background:#f8fafc;
        border:1px solid #dfe7f1;
        color:#344054;
        font-size:12px;
        font-weight:800;
    }

    .camera-status.error{
        background:var(--stock-red-soft);
        border-color:#fecdd3;
        color:#b42318;
    }

    .stock-help{
        display:grid;
        gap:10px;
        padding:16px 18px;
        border-radius:20px;
        background:#fff;
        border:1px dashed #dfe7f1;
    }

    .stock-help strong{
        color:var(--stock-ink);
        font-size:13px;
        font-weight:900;
    }

    .stock-help p{
        color:var(--stock-muted);
        font-size:13px;
        font-weight:700;
    }

    .stock-help-list{
        display:grid;
        gap:8px;
        color:#344054;
        font-size:13px;
        font-weight:800;
    }

    .stock-help-item{
        display:flex;
        align-items:flex-start;
        gap:10px;
    }

    .stock-help-dot{
        width:10px;
        height:10px;
        margin-top:4px;
        border-radius:999px;
        background:var(--stock-orange);
        flex:0 0 10px;
    }

    .stock-summary{
        display:grid;
        gap:12px;
    }

    .stock-summary-box{
        display:grid;
        gap:10px;
        padding:16px;
        border-radius:20px;
        background:#fbfdff;
        border:1px solid #edf2f7;
    }

    .stock-summary-box strong{
        color:var(--stock-ink);
        font-size:14px;
        font-weight:900;
    }

    .stock-summary-line{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:10px;
        color:#475467;
        font-size:13px;
        font-weight:800;
    }

    .stock-summary-line span:last-child{
        color:var(--stock-ink);
        font-weight:900;
    }

    .stock-table-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        padding:18px 18px 0;
    }

    .stock-table-head h3{
        font-size:21px;
        font-weight:950;
        color:var(--stock-ink);
    }

    .stock-table-head p{
        margin-top:4px;
        color:var(--stock-muted);
        font-size:13px;
        font-weight:700;
    }

    .stock-count{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:34px;
        padding:0 14px;
        border-radius:999px;
        background:var(--stock-purple-soft);
        color:var(--stock-purple);
        font-size:12px;
        font-weight:950;
    }

    .stock-table-wrap{
        overflow:auto;
        max-width:100%;
        padding:14px 18px 0;
    }

    .stock-table{
        width:100%;
        min-width:980px;
        border-collapse:collapse;
    }

    .stock-table th{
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

    .stock-table td{
        padding:12px;
        border-bottom:1px solid #edf2f7;
        vertical-align:top;
        font-size:12px;
    }

    .stock-table tbody tr:hover{
        background:#fbfdff;
    }

    .stock-order-id{
        color:var(--stock-purple);
        font-size:14px;
        font-weight:950;
    }

    .stock-table td strong{
        color:var(--stock-ink);
        font-weight:900;
    }

    .stock-badge{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:28px;
        padding:0 10px;
        border-radius:999px;
        font-size:11px;
        font-weight:900;
        border:1px solid transparent;
        white-space:nowrap;
    }

    .stock-badge.pending{
        background:#fff7dd;
        color:#d97706;
        border-color:#fbd38d;
    }

    .stock-badge.active{
        background:var(--stock-green-soft);
        color:var(--stock-green);
        border-color:#86efac;
    }

    .stock-badge.inactive{
        background:var(--stock-red-soft);
        color:var(--stock-red);
        border-color:#fecdd3;
    }

    .queue-actions{
        display:flex;
        justify-content:flex-end;
        padding:14px 18px 18px;
    }

    .queue-actions .action-btn{
        min-width:240px;
        min-height:48px;
        border-radius:16px;
    }

    .empty-stock{
        display:grid;
        gap:12px;
        justify-items:start;
        padding:22px;
        margin:18px;
        border-radius:22px;
        background:linear-gradient(180deg, rgba(248,250,252,.95), rgba(255,255,255,.98));
        border:1px dashed #d9e2ef;
    }

    .empty-stock h3{
        font-size:20px;
        font-weight:950;
        color:var(--stock-ink);
    }

    .empty-stock p{
        color:var(--stock-muted);
        font-size:13px;
        font-weight:700;
        max-width:520px;
    }

    .stock-settings{
        display:grid;
        gap:18px;
    }

    .settings-table{
        width:100%;
        border-collapse:collapse;
    }

    .settings-table th{
        background:#f8fafc;
        color:#344054;
        font-size:11px;
        font-weight:950;
        padding:12px;
        text-align:left;
        border-top:1px solid #edf2f7;
        border-bottom:1px solid #edf2f7;
    }

    .settings-table td{
        padding:14px 12px;
        border-bottom:1px solid #edf2f7;
        font-size:13px;
        vertical-align:top;
    }

    .settings-chip{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:26px;
        padding:0 10px;
        border-radius:999px;
        border:1px solid #dfe7f1;
        background:#fff;
        color:#475467;
        font-size:11px;
        font-weight:850;
        margin:0 6px 6px 0;
    }

    .settings-action-btn{
        width:32px;
        height:32px;
        display:grid;
        place-items:center;
        border:none;
        border-radius:10px;
        background:#f8fafc;
        color:#475467;
        cursor:pointer;
        transition:all .2s ease;
    }

    .settings-action-btn:hover{
        background:var(--stock-purple-soft);
        color:var(--stock-purple);
    }

    .settings-action-btn svg{
        width:15px;
        height:15px;
    }

    .settings-toolbar{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
        padding:0 18px 6px;
    }

    .settings-search-shell{
        display:flex;
        align-items:center;
        min-width:min(320px, 100%);
        flex:1 1 260px;
    }

    .settings-search{
        width:100%;
        min-height:44px;
        padding:0 14px;
        border:1px solid #dfe7f1;
        border-radius:14px;
        background:#fff;
        color:var(--stock-ink);
        font-size:13px;
        font-weight:750;
        outline:none;
        transition:border-color .22s ease, box-shadow .22s ease;
    }

    .settings-search:focus{
        border-color:var(--stock-orange);
        box-shadow:0 0 0 4px rgba(255,122,47,.10);
    }

    .settings-display-btn{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:8px;
        min-height:44px;
        padding:0 14px;
        border:1px solid #dfe7f1;
        border-radius:14px;
        background:#fff;
        color:var(--stock-ink);
        font-size:13px;
        font-weight:850;
        cursor:pointer;
        transition:all .22s ease;
    }

    .settings-display-btn:hover{
        border-color:#cfd9e5;
        box-shadow:0 8px 18px rgba(7,20,47,.05);
        transform:translateY(-1px);
    }

    .settings-display-btn svg{
        width:15px;
        height:15px;
    }

    .settings-section.compact .settings-table th,
    .settings-section.compact .settings-table td{
        padding-top:10px;
        padding-bottom:10px;
    }

    .settings-meta{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
        margin-top:6px;
    }

    .default-chip{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:22px;
        padding:0 8px;
        border-radius:999px;
        background:var(--stock-blue-soft);
        color:var(--stock-blue);
        font-size:10px;
        font-weight:900;
    }

    .stock-modal{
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

    .stock-modal.active{
        opacity:1;
        visibility:visible;
        pointer-events:auto;
    }

    .stock-modal-panel{
        width:min(820px, 100%);
        max-height:calc(100vh - 40px);
        overflow:auto;
        border-radius:26px;
        background:white;
        border:1px solid rgba(230,237,245,.9);
        box-shadow:0 28px 80px rgba(7,20,47,.22);
        animation:stockModalIn .24s ease;
    }

    .stock-modal-head{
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

    .stock-modal-head h3{
        font-size:24px;
        font-weight:950;
        color:var(--stock-ink);
    }

    .stock-modal-head p{
        margin-top:6px;
        color:var(--stock-muted);
        font-size:13px;
        font-weight:700;
    }

    .stock-modal-close{
        width:38px;
        height:38px;
        border:none;
        border-radius:12px;
        background:#f8fafc;
        color:#475467;
        font-size:21px;
        cursor:pointer;
    }

    .stock-modal-body{
        display:grid;
        gap:18px;
        padding:20px;
    }

    .stock-modal-grid{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:14px;
    }

    .stock-field{
        display:grid;
        gap:8px;
    }

    .stock-field.full{
        grid-column:1 / -1;
    }

    .stock-field label{
        color:#344054;
        font-size:13px;
        font-weight:850;
    }

    .stock-input,
    .stock-select,
    .stock-textarea{
        width:100%;
        border:1px solid #dfe7f1;
        background:#f8fafc;
        border-radius:14px;
        padding:12px 14px;
        color:var(--stock-ink);
        font-size:13px;
        font-weight:750;
        outline:none;
        transition:border-color .22s ease, box-shadow .22s ease, background-color .22s ease;
    }

    .stock-select{
        min-height:46px;
        padding-top:0;
        padding-bottom:0;
    }

    .stock-textarea{
        min-height:90px;
        resize:vertical;
    }

    .stock-input:focus,
    .stock-select:focus,
    .stock-textarea:focus{
        border-color:var(--stock-orange);
        background:white;
        box-shadow:0 0 0 4px rgba(255,122,47,.10);
    }

    .toggle-row{
        display:flex;
        align-items:center;
        gap:10px;
        color:#0f172a;
        font-size:14px;
        font-weight:850;
    }

    .check-grid{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:10px;
    }

    .check-pill{
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:14px;
        border:1px solid #dfe7f1;
        background:#fff;
        color:#344054;
        font-size:13px;
        font-weight:800;
    }

    .stock-modal-actions{
        display:flex;
        justify-content:flex-end;
        gap:10px;
        flex-wrap:wrap;
    }

    .stock-modal-actions .action-btn{
        min-height:46px;
        min-width:160px;
        border-radius:14px;
    }

    @keyframes stockFade{
        from{opacity:0;transform:translateY(12px);}
        to{opacity:1;transform:translateY(0);}
    }

    @keyframes stockPanelIn{
        from{opacity:0;transform:translateY(10px) scale(.985);}
        to{opacity:1;transform:translateY(0) scale(1);}
    }

    @keyframes stockModalIn{
        from{opacity:0;transform:translateY(12px) scale(.985);}
        to{opacity:1;transform:translateY(0) scale(1);}
    }

    @media(max-width:1180px){
        .stock-workspace{
            grid-template-columns:1fr;
        }

        .scan-settings{
            grid-template-columns:1fr;
        }
    }

    @media(max-width:900px){
        .stock-stats{
            grid-template-columns:1fr;
        }

        .stock-modal-grid,
        .check-grid{
            grid-template-columns:1fr;
        }
    }

    @media(max-width:760px){
        .scan-form{
            flex-direction:column;
            align-items:stretch;
        }

        .scan-submit,
        .scan-camera-btn{
            width:100%;
        }
    }

    @media(max-width:640px){
        .stock-title{
            font-size:24px;
        }

        .stock-card-body,
        .stock-modal-body,
        .stock-modal-head{
            padding:18px;
        }

        .stock-card-head,
        .stock-table-head{
            flex-direction:column;
            align-items:flex-start;
        }
    }
    /* =========================================================
   Wassili Stock Premium Interface
========================================================= */

.stock-head {
    padding: 26px 28px;
    border-radius: 26px;
    background: linear-gradient(135deg, #ffffff, #f8fafc);
    border: 1px solid #e2e8f0;
    box-shadow: 0 18px 42px rgba(15, 23, 42, .07);
}

.stock-title {
    font-size: 34px;
    font-weight: 950;
    letter-spacing: -.045em;
}

.stock-head-side {
    display: flex;
    align-items: center;
    gap: 10px;
}

.stock-live-pill,
.stock-target-pill,
.stock-card-pill {
    background: #fef3c7;
    color: #1e1545;
    border: 1px solid #fed7aa;
}

.izo-stock-kpi {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.izo-stock-kpi-card {
    position: relative;
    overflow: hidden;
    min-height: 112px;
    padding: 20px 22px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    gap: 16px;
    border: 1px solid rgba(255, 255, 255, .65);
    box-shadow: 0 16px 34px rgba(15, 23, 42, .08);
    transition: .22s ease;
}

.izo-stock-kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 22px 42px rgba(15, 23, 42, .12);
}

.izo-stock-kpi-card::after {
    content: "";
    position: absolute;
    right: -34px;
    top: -34px;
    width: 120px;
    height: 120px;
    border-radius: 999px;
    background: rgba(255, 255, 255, .35);
}

.izo-stock-kpi-card.scanned {
    background: linear-gradient(135deg, #dbeafe 0%, #7c6ee6 100%);
}

.izo-stock-kpi-card.packages {
    background: linear-gradient(135deg, #ffedd5 0%, #f4c46f 100%);
}

.izo-stock-kpi-card.value {
    background: linear-gradient(135deg, #ccfbf1 0%, #67d7e5 100%);
}

.izo-stock-kpi-icon {
    position: relative;
    z-index: 2;
    width: 54px;
    height: 54px;
    border-radius: 16px;
    display: grid;
    place-items: center;
    background: rgba(255, 255, 255, .58);
    color: #1e1545;
    font-size: 27px;
}

.izo-stock-kpi-card strong {
    position: relative;
    z-index: 2;
    display: block;
    color: #07142f;
    font-size: 34px;
    line-height: 1;
    font-weight: 950;
    letter-spacing: -.04em;
}

.izo-stock-kpi-card span {
    position: relative;
    z-index: 2;
    display: block;
    margin-top: 6px;
    color: #1e293b;
    font-size: 13px;
    font-weight: 850;
}

.stock-card {
    border-radius: 26px;
    background: rgba(255, 255, 255, .96);
    border: 1px solid #e2e8f0;
    box-shadow: 0 18px 40px rgba(15, 23, 42, .07);
}

.stock-card-head p,
.scan-copy p,
.stock-help p,
.stock-table-head p,
.empty-stock p,
.stock-modal-head p {
    display: none;
}

.scan-box {
    background: linear-gradient(135deg, #ffffff, #f8fafc);
    border-radius: 22px;
}

.scan-copy h4 {
    font-size: 20px;
}

.scan-input,
.scan-select,
.settings-search,
.stock-input,
.stock-select,
.stock-textarea {
    background: #f8fafc;
    border-color: #dbe4ef;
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
    min-height: 46px;
    padding: 0 20px;
    border-radius: 15px;
    font-size: 13px;
}

.izo-premium-btn:hover {
    transform: translateY(-2px);
    box-shadow:
        0 18px 34px rgba(46,33,97,.36),
        inset 0 1px 0 rgba(255,255,255,.18);
}

.izo-premium-btn:disabled {
    opacity: .55;
    cursor: not-allowed;
    transform: none;
}

.queue-actions {
    justify-content: flex-end;
}

.queue-actions .izo-premium-btn {
    min-width: 240px;
}

.empty-stock {
    background: linear-gradient(135deg, #ffffff, #f8fafc);
}

.empty-stock h3 {
    font-size: 22px;
}

.stock-settings .stock-card {
    background: #ffffff;
}

.settings-display-btn,
.camera-close,
.stock-modal-close {
    border-radius: 14px;
}

@media(max-width: 1180px) {
    .izo-stock-kpi {
        grid-template-columns: 1fr;
    }

    .stock-head-side {
        width: 100%;
        justify-content: flex-start;
        flex-wrap: wrap;
    }
}
.stock-unknown-wrap{
    margin-top:18px;
}

.stock-unknown-head{
    padding:4px 0 14px;
}

.stock-unknown-head h3{
    font-size:18px;
    font-weight:900;
    color:#07142f;
}
</style>

<div class="stock-page">
    <header class="stock-head">
        <div class="stock-copy">
            <h1 class="stock-title">Ajouter au stock</h1>
           
        </div>

        <div class="stock-head-side">
            <span class="stock-live-pill">{{ $selectedDepot?->displayLabel() ?? 'Aucun dépôt actif' }}</span>
            <span class="stock-target-pill">Statut cible: {{ $rule->target_status }}</span>
        </div>
    </header>

    @if(!$rule->is_active)
        <div class="stock-note">La règle d ajout stock est inactive. Active-la dans les paramètres avant d utiliser le scan dépôt.</div>
    @endif

   <section class="stock-stats izo-stock-kpi">
    <article class="izo-stock-kpi-card scanned">
        <div class="izo-stock-kpi-icon">
            <i class="ti ti-barcode"></i>
        </div>

        <div>
            <strong>{{ $summary['scanned'] }}</strong>
            <span>Commandes scannées</span>
        </div>
    </article>

    <article class="izo-stock-kpi-card packages">
        <div class="izo-stock-kpi-icon">
            <i class="ti ti-packages"></i>
        </div>

        <div>
            <strong>{{ $summary['packages'] }}</strong>
            <span>Total colis</span>
        </div>
    </article>

    <article class="izo-stock-kpi-card value">
        <div class="izo-stock-kpi-icon">
            <i class="ti ti-cash"></i>
        </div>

        <div>
            <strong>{{ number_format($summary['total'], 2, ',', ' ') }}</strong>
            <span>Valeur du lot</span>
        </div>
    </article>
</section>

    <section class="stock-workspace">
        <article class="stock-card">
            <div class="stock-card-body">
                <div class="stock-card-head">
                    <div>
                        <h3>Zone de scan</h3>
                        
                    </div>
                    <span class="stock-card-pill">{{ $rule->name }}</span>
                </div>

                @if(session('error'))
                    <div class="alert-error stock-inline-error">{{ session('error') }}</div>
                @endif

                @if(session('success'))
                    <div class="alert-success stock-inline-error">{{ session('success') }}</div>
                @endif

                <div class="scan-shell">
                    <div class="scan-box">
                        <div class="scan-copy">
                            <h4>Scanner le code-barres de la commande</h4>
                            
                        </div>

                        <form method="POST" action="{{ route('admin.stock.scan') }}" id="stockScanForm">
                            @csrf

                            <div class="scan-settings">
                                <div class="scan-field">
                                    <label for="scanDepotSelect">Dépôt cible</label>
                                    <select name="depot_id" id="scanDepotSelect" class="scan-select" @disabled(!$canExecuteStock || ($rule->requires_depot && $activeDepots->isEmpty()))>
                                        @forelse($activeDepots as $depot)
                                            <option value="{{ $depot->id }}" @selected($selectedDepot?->id === $depot->id)>{{ $depot->displayLabel() }}</option>
                                        @empty
                                            <option value="">Aucun dépôt actif</option>
                                        @endforelse
                                    </select>
                                </div>

                                <div class="scan-field">
                                    <label>Effet de la règle</label>
                                    <div class="stock-live-pill" style="justify-content:flex-start;">{{ $rule->requires_depot ? 'Dépôt requis' : 'Dépôt facultatif' }}  -  {{ $rule->target_status }}</div>
                                </div>
                            </div>

                            <div class="scan-form">
                                <input
                                    type="text"
                                    name="barcode"
                                    id="barcodeInput"
                                    class="scan-input"
                                    placeholder="Scanner ID, code-barres, QR ou code integration..."
                                    value="{{ old('barcode') }}"
                                    autocomplete="off"
                                    autofocus
                                    @disabled(!$canExecuteStock)
                                    required
                                >

                                <button type="submit" class="izo-premium-btn small scan-submit" @disabled(!$canExecuteStock)>
    <i class="ti ti-scan"></i>
    <span>Scanner</span>
</button>

<button type="button" class="izo-premium-btn small scan-camera-btn" id="cameraScanToggle" @disabled(!$canExecuteStock)>
    <i class="ti ti-camera"></i>
    <span>Caméra</span>
</button>
                        </form>

                        <div class="scan-reader-status" id="readerStatus">
                            <span class="scan-reader-dot"></span>
                            <span>Lecteur QR / code-barres PC prêt</span>
                        </div>

                        <div class="camera-shell" id="cameraShell">
                            <div class="camera-head">
                                <div>
                                    <strong>Lecture caméra dépôt</strong>
                                    <span>Cadrez le code du colis. Le scan sera injecté automatiquement.</span>
                                </div>

                                <button type="button" class="camera-close" id="cameraScanClose">Fermer caméra</button>
                            </div>

                            <div class="camera-stage">
                                <video id="cameraVideo" class="camera-video" playsinline muted></video>
                                <div class="camera-overlay">
                                    <div class="camera-frame"></div>
                                </div>
                            </div>

                            <div class="camera-status" id="cameraStatus">Caméra inactive.</div>
                        </div>
                    </div>

                    <div class="stock-help">
                        <strong>Conditions</strong>
                        

                        <div class="stock-help-list">
                            <div class="stock-help-item">
                                <span class="stock-help-dot"></span>
                                Statuts autorisés :
                                @foreach($rule->allowed_statuses ?? [] as $status)
                                    <span class="settings-chip" style="margin-bottom:0;">{{ $status }}</span>
                                @endforeach
                            </div>
                            
                        </div>
                    </div>
                </div>
            </div>
        </article>

        <article class="stock-card">
            <div class="stock-card-body">
                <div class="stock-card-head">
                    <div>
                        <h3>Résumé du lot</h3>
                        <p>Contrôle rapide avant entrée effective dans le dépôt.</p>
                    </div>
                    <span class="stock-card-pill">Temps réel</span>
                </div>

                <div class="stock-summary">
                    <div class="stock-summary-box">
                        <strong>Dépôt sélectionné</strong>
                        <div class="stock-summary-line">
                            <span>Nom / code</span>
                            <span id="selectedDepotLabel">{{ $selectedDepot?->displayLabel() ?? '-' }}</span>
                        </div>
                        <div class="stock-summary-line">
                            <span>Emplacement</span>
                            <span id="selectedDepotLocation">{{ $selectedDepot?->location ?? '-' }}</span>
                        </div>
                        <div class="stock-summary-line">
                            <span>Statut cible</span>
                            <span>{{ $rule->target_status }}</span>
                        </div>
                    </div>

                    <div class="stock-summary-box">
                        <strong>Volume de la file</strong>
                        <div class="stock-summary-line">
                            <span>Commandes</span>
                            <span>{{ $summary['scanned'] }}</span>
                        </div>
                        <div class="stock-summary-line">
                            <span>Colis</span>
                            <span>{{ $summary['packages'] }}</span>
                        </div>
                        <div class="stock-summary-line">
                            <span>Valeur</span>
                            <span>{{ number_format($summary['total'], 2, ',', ' ') }} DT</span>
                        </div>
                    </div>
                </div>
            </div>
        </article>
    </section>

    <section class="stock-card">

    <div class="stock-table-head">
        <div>
            <h3>Commandes et colis scannés</h3>
        </div>

        <span class="stock-count">
            {{ $summary['scanned'] }} en attente
        </span>
    </div>

    @if($orders->count() || ($unknownPackages ?? collect())->count())

        {{-- ===================================================== --}}
        {{-- COMMANDES EXISTANTES --}}
        {{-- ===================================================== --}}

        @if($orders->count())

            <div class="stock-table-wrap">

                <table class="stock-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Téléphone</th>
                            <th>Ville</th>
                            <th>Colis</th>
                            <th>Montant</th>
                            <th>Code scanné</th>
                            <th>Dépôt cible</th>
                            <th>Statut source</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach($orders as $order)

                            <tr>

                                <td>
                                    <span class="stock-order-id">
                                        #{{ $order['id'] }}
                                    </span>
                                </td>

                                <td>
                                    <strong>
                                        {{ $order['client_name'] }}
                                    </strong>
                                </td>

                                <td>
                                    {{ $order['phone'] ?: '-' }}
                                </td>

                                <td>
                                    {{ $order['city'] ?: '-' }}
                                </td>

                                <td>
                                    {{ $order['package_count'] }}
                                </td>

                                <td>
                                    {{ number_format($order['total'], 2, ',', ' ') }} DT
                                </td>

                                <td>
                                    {{
                                        $order['scanned_value']
                                        ?? (
                                            $order['external_barcode']
                                            ?: ($order['integration_barcode'] ?? '-')
                                        )
                                    }}
                                </td>

                                <td class="queueDepotPreview">
                                    {{ $selectedDepot?->displayLabel() ?? '-' }}
                                </td>

                                <td>
                                    <span class="stock-badge pending">
                                        {{ $order['order_status'] }}
                                    </span>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

        {{-- ===================================================== --}}
        {{-- COLIS INCONNUS --}}
        {{-- ===================================================== --}}

        @if(($unknownPackages ?? collect())->count())

            <div class="stock-table-wrap stock-unknown-wrap">

                <div class="stock-table-head stock-unknown-head">

                    <div>
                        <h3>Colis inconnus scannés</h3>
                    </div>

                </div>

                <table class="stock-table">

                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Barcode</th>
                            <th>Dépôt</th>
                            <th>Statut</th>
                            <th>Scanné le</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach($unknownPackages as $package)

                            <tr>

                                <td>
                                    <span class="stock-order-id">
                                        PKG-{{ $package['id'] }}
                                    </span>
                                </td>

                                <td>
                                    <strong>
                                        {{ $package['barcode'] }}
                                    </strong>
                                </td>

                                <td class="queueDepotPreview">
                                    {{ $selectedDepot?->displayLabel() ?? '-' }}
                                </td>

                                <td>
                                    <span class="stock-badge pending">
                                        Colis inconnu
                                    </span>
                                </td>

                                <td>
                                    {{ $package['scanned_at'] ?? '-' }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

        {{-- ===================================================== --}}
        {{-- CONFIRMATION --}}
        {{-- ===================================================== --}}

        <form method="POST"
              action="{{ route('admin.stock.confirm') }}"
              class="queue-actions">

            @csrf

            <input type="hidden"
                   name="depot_id"
                   id="confirmDepotId"
                   value="{{ $selectedDepot?->id }}">

            <button type="submit"
                    class="izo-premium-btn"
                    @disabled(
                        !$canExecuteStock
                        || ($rule->requires_depot && !$selectedDepot)
                    )>

                <i class="ti ti-check"></i>

                <span>
                    Confirmer l'ajout
                </span>

            </button>

        </form>

    @else

        {{-- ===================================================== --}}
        {{-- EMPTY --}}
        {{-- ===================================================== --}}

        <div class="empty-stock">

            <h3>
                Aucun colis ou commande scanné
            </h3>

            <span class="stock-badge pending">
                Prête au scan
            </span>

        </div>

    @endif



@if($canManageStockConfig)
    <div class="stock-modal" id="depotCreateModal">
        <div class="stock-modal-panel">
            <div class="stock-modal-head">
                <div>
                    <h3>Ajouter dépôt</h3>
                    <p>Créez un nouveau dépôt disponible pour le stock, les livreurs et les expéditeurs.</p>
                </div>

                <button type="button" class="stock-modal-close" data-close-modal="depotCreateModal">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.stock.depots.store') }}">
                @csrf

                <div class="stock-modal-body">
                    <div class="stock-modal-grid">
                        <div class="stock-field full">
                            <label for="createDepotName">Nom</label>
                            <input type="text" name="name" id="createDepotName" class="stock-input" value="{{ old('name') }}" required>
                        </div>

                        <div class="stock-field">
                            <label for="createDepotCode">Code</label>
                            <input type="text" name="code" id="createDepotCode" class="stock-input" value="{{ old('code') }}" required>
                        </div>

                        <div class="stock-field">
                            <label for="createDepotStatus">Statut</label>
                            <select name="status" id="createDepotStatus" class="stock-select" required>
                                <option value="active" @selected(old('status', 'active') === 'active')>Actif</option>
                                <option value="inactive" @selected(old('status') === 'inactive')>Inactif</option>
                            </select>
                        </div>

                        <div class="stock-field full">
                            <label for="createDepotLocation">Emplacement</label>
                            <textarea name="location" id="createDepotLocation" class="stock-textarea" placeholder="Ex: Tunis Centre">{{ old('location') }}</textarea>
                        </div>

                        <div class="stock-field full">
                            <label class="toggle-row">
                                <input type="checkbox" name="is_default" value="1" @checked(old('is_default'))>
                                Dépôt par défaut
                            </label>
                        </div>
                    </div>

                    <div class="stock-modal-actions">
                        <button type="button" class="action-btn secondary" data-close-modal="depotCreateModal">Annuler</button>
                        <button type="submit" class="action-btn primary">Ajouter</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="stock-modal" id="stockRuleModal">
        <div class="stock-modal-panel">
            <div class="stock-modal-head">
                <div>
                    <h3>Modifier la règle d'ajout au stock : {{ $rule->name }}</h3>
                    <p>Informations de base, permissions, conditions et effets.</p>
                </div>

                <button type="button" class="stock-modal-close" data-close-modal="stockRuleModal">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.stock.rule.update') }}">
                @csrf
                @method('PUT')

                <div class="stock-modal-body">
                    <div class="stock-modal-grid">
                        <div class="stock-field">
                            <label for="ruleName">Nom</label>
                            <input type="text" name="name" id="ruleName" class="stock-input" value="{{ old('name', $rule->name) }}" required>
                        </div>

                        <div class="stock-field">
                            <label for="ruleIcon">Icon</label>
                            <select name="icon" id="ruleIcon" class="stock-select" required>
                                @foreach($iconOptions as $iconOption)
                                    <option value="{{ $iconOption }}" @selected(old('icon', $rule->icon) === $iconOption)>{{ $iconOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="stock-field full">
                            <label class="toggle-row">
                                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $rule->is_active))>
                                Activé
                            </label>
                        </div>

                        <div class="stock-field full">
                            <label>View Permitted Roles</label>
                            <div class="check-grid">
                                @foreach($roleOptions as $roleOption)
                                    <label class="check-pill">
                                        <input type="checkbox" name="view_roles[]" value="{{ $roleOption['value'] }}" @checked(in_array($roleOption['value'], old('view_roles', $rule->view_roles ?? []), true))>
                                        <span style="color:{{ $roleOption['color'] }}">{{ $roleOption['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="stock-field full">
                            <label>Execute Permitted Roles</label>
                            <div class="check-grid">
                                @foreach($roleOptions as $roleOption)
                                    <label class="check-pill">
                                        <input type="checkbox" name="execute_roles[]" value="{{ $roleOption['value'] }}" @checked(in_array($roleOption['value'], old('execute_roles', $rule->execute_roles ?? []), true))>
                                        <span style="color:{{ $roleOption['color'] }}">{{ $roleOption['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="stock-field full">
                            <label>Workflow verrouillé</label>
                            <div class="check-grid">
                                <span class="settings-chip">Source: En attente</span>
                                <span class="settings-chip">Dépôt requis</span>
                                <span class="settings-chip">Cible: Au dépôt</span>
                            </div>
                            <input type="hidden" name="allowed_statuses[]" value="En attente">
                            <input type="hidden" name="requires_depot" value="1">
                            <input type="hidden" name="target_status" value="Au dépôt">
                            <p style="margin:8px 0 0;color:#667085;font-size:12px;font-weight:700;">
                                Le scan dépôt reste strictement sur le workflow métier validé : <strong>En attente -&gt; Au dépôt</strong>.
                            </p>
                        </div>
                    </div>

                    <div class="stock-modal-actions">
                        <button type="button" class="action-btn secondary" data-close-modal="stockRuleModal">Annuler</button>
                        <button type="submit" class="action-btn primary">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="stock-modal" id="depotModal">
        <div class="stock-modal-panel">
            <div class="stock-modal-head">
                <div>
                    <h3>Modifier Dépôt</h3>
                    <p>Choisissez les informations qui seront utilisées dans l'ajout au stock.</p>
                </div>

                <button type="button" class="stock-modal-close" data-close-modal="depotModal">&times;</button>
            </div>

            <form method="POST" id="depotEditForm">
                @csrf
                @method('PUT')

                <div class="stock-modal-body">
                    <div class="stock-modal-grid">
                        <div class="stock-field full">
                            <label for="depotName">Nom</label>
                            <input type="text" name="name" id="depotName" class="stock-input" required>
                        </div>

                        <div class="stock-field">
                            <label for="depotCode">Code</label>
                            <input type="text" name="code" id="depotCode" class="stock-input" required>
                        </div>

                        <div class="stock-field">
                            <label for="depotStatus">Statut</label>
                            <select name="status" id="depotStatus" class="stock-select" required>
                                <option value="active">Actif</option>
                                <option value="inactive">Inactif</option>
                            </select>
                        </div>

                        <div class="stock-field full">
                            <label for="depotLocation">Emplacement</label>
                            <textarea name="location" id="depotLocation" class="stock-textarea" placeholder="Ex: Lieu principal Wassili Route"></textarea>
                        </div>

                        <div class="stock-field full">
                            <label class="toggle-row">
                                <input type="checkbox" name="is_default" id="depotDefault" value="1">
                                Dépôt par défaut
                            </label>
                        </div>
                    </div>

                    <div class="stock-modal-actions">
                        <button type="button" class="action-btn secondary" data-close-modal="depotModal">Annuler</button>
                        <button type="submit" class="action-btn primary">Mettre à jour</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('barcodeInput');
        const form = document.getElementById('stockScanForm');
        const depotSelect = document.getElementById('scanDepotSelect');
        const confirmDepotId = document.getElementById('confirmDepotId');
        const selectedDepotLabel = document.getElementById('selectedDepotLabel');
        const selectedDepotLocation = document.getElementById('selectedDepotLocation');
        const queueDepotPreview = document.querySelectorAll('.queueDepotPreview');
        const cameraToggle = document.getElementById('cameraScanToggle');
        const cameraClose = document.getElementById('cameraScanClose');
        const cameraShell = document.getElementById('cameraShell');
        const cameraVideo = document.getElementById('cameraVideo');
        const cameraStatus = document.getElementById('cameraStatus');
        const readerStatus = document.getElementById('readerStatus');
        const settingsSearchInputs = document.querySelectorAll('[data-settings-search]');
        const settingsToggleButtons = document.querySelectorAll('[data-settings-toggle]');
        const detectorSupported = 'BarcodeDetector' in window && navigator.mediaDevices && navigator.mediaDevices.getUserMedia;
        let detector = null;
        let stream = null;
        let scanLoopId = null;
        let cameraActive = false;
        let autoSubmitTimer = null;
        let lastInputAt = 0;

        if (detectorSupported) {
            detector = new BarcodeDetector({
                formats: ['qr_code', 'code_128', 'code_39', 'codabar', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'itf'],
            });
        } else if (cameraToggle) {
            cameraToggle.style.display = 'none';
        }

        const refocusInput = () => {
            if (!input || input.disabled) {
                return;
            }

            input.focus();
            input.select();
        };

        const setCameraStatus = (message, isError = false) => {
            if (!cameraStatus) {
                return;
            }

            cameraStatus.textContent = message;
            cameraStatus.classList.toggle('error', isError);
        };

        const syncDepotSelection = () => {
            if (!depotSelect) {
                return;
            }

            const option = depotSelect.options[depotSelect.selectedIndex];
            const label = option ? option.text : '-';
            const location = option ? (option.dataset.location || '-') : '-';

            if (confirmDepotId) {
                confirmDepotId.value = depotSelect.value;
            }

            if (selectedDepotLabel) {
                selectedDepotLabel.textContent = label;
            }

            if (selectedDepotLocation) {
                selectedDepotLocation.textContent = location;
            }

            queueDepotPreview.forEach((cell) => {
                cell.textContent = label;
            });
        };

        const stopCamera = () => {
            cameraActive = false;

            if (scanLoopId) {
                cancelAnimationFrame(scanLoopId);
                scanLoopId = null;
            }

            if (stream) {
                stream.getTracks().forEach((track) => track.stop());
                stream = null;
            }

            if (cameraVideo) {
                cameraVideo.srcObject = null;
            }

            cameraShell?.classList.remove('active');
            setCameraStatus('Caméra inactive.');
            refocusInput();
        };

        const submitScan = () => {
            if (!input || input.disabled || !form) {
                return;
            }

            const value = input.value.trim();

            if (!value) {
                return;
            }

            if (autoSubmitTimer) {
                clearTimeout(autoSubmitTimer);
                autoSubmitTimer = null;
            }

            form.requestSubmit();
        };

        const detectFrame = async () => {
            if (!cameraActive || !detector || !cameraVideo) {
                return;
            }

            try {
                if (cameraVideo.readyState >= 2) {
                    const codes = await detector.detect(cameraVideo);

                    if (codes.length > 0 && codes[0].rawValue) {
                        input.value = codes[0].rawValue;
                        stopCamera();
                        submitScan();
                        return;
                    }
                }
            } catch (error) {
                setCameraStatus('Lecture caméra impossible sur ce navigateur.', true);
                stopCamera();
                return;
            }

            scanLoopId = requestAnimationFrame(detectFrame);
        };

        const startCamera = async () => {
            if (!detectorSupported || !cameraVideo) {
                setCameraStatus('Caméra non supportée sur ce navigateur.', true);
                return;
            }

            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: 'environment' },
                    },
                    audio: false,
                });

                cameraVideo.srcObject = stream;
                await cameraVideo.play();
                cameraActive = true;
                cameraShell?.classList.add('active');
                setCameraStatus('Caméra active. Cadrez le code du colis.');
                detectFrame();
            } catch (error) {
                setCameraStatus('Accès caméra refusé ou indisponible.', true);
            }
        };

        depotSelect?.addEventListener('change', syncDepotSelection);
        syncDepotSelection();
        refocusInput();

        document.addEventListener('click', function (event) {
            if (!event.target.closest('button, a, input, textarea, select, video, .stock-modal-panel')) {
                refocusInput();
            }
        });

        form?.addEventListener('submit', function () {
            stopCamera();
        });

        input?.addEventListener('keydown', function (event) {
            if ((event.key === 'Enter' || event.key === 'Tab') && input.value.trim() !== '') {
                event.preventDefault();
                submitScan();
            }
        });

        input?.addEventListener('input', function () {
            const now = Date.now();
            const delta = now - lastInputAt;
            lastInputAt = now;

            if (autoSubmitTimer) {
                clearTimeout(autoSubmitTimer);
            }

            const rapidScannerLikeInput = delta > 0 && delta < 45;
            const hasEnoughData = input.value.trim().length >= 6;

            if (rapidScannerLikeInput && hasEnoughData) {
                autoSubmitTimer = setTimeout(submitScan, 90);
            }
        });

        cameraToggle?.addEventListener('click', function () {
            if (cameraActive) {
                stopCamera();
                return;
            }

            startCamera();
        });

        cameraClose?.addEventListener('click', stopCamera);
        window.addEventListener('beforeunload', stopCamera);

        if (readerStatus && !detectorSupported) {
            readerStatus.querySelector('span:last-child').textContent = 'Lecteur QR / code-barres PC prêt - mode caméra masqué';
        }

        settingsSearchInputs.forEach((inputElement) => {
            inputElement.addEventListener('input', function () {
                const tableName = inputElement.dataset.settingsSearch;
                const table = document.querySelector(`[data-settings-table="${tableName}"]`);

                if (!table) {
                    return;
                }

                const query = inputElement.value.trim().toLowerCase();

                table.querySelectorAll('[data-settings-row]').forEach((row) => {
                    const text = row.textContent.toLowerCase();
                    row.hidden = query !== '' && !text.includes(query);
                });
            });
        });

        settingsToggleButtons.forEach((button) => {
            button.addEventListener('click', function () {
                const section = document.getElementById(button.dataset.settingsToggle);

                if (!section) {
                    return;
                }

                section.classList.toggle('compact');
            });
        });

        const toggleModal = (modalId, show) => {
            const modal = document.getElementById(modalId);

            if (!modal) {
                return;
            }

            modal.classList.toggle('active', show);
        };

        document.getElementById('openRuleModal')?.addEventListener('click', function () {
            toggleModal('stockRuleModal', true);
        });

        document.getElementById('openDepotCreateModal')?.addEventListener('click', function () {
            toggleModal('depotCreateModal', true);
        });

        document.querySelectorAll('.openDepotModal').forEach((button) => {
            button.addEventListener('click', function () {
                const depotId = button.dataset.depotId;
                const form = document.getElementById('depotEditForm');

                if (!form) {
                    return;
                }

                form.action = `{{ url('/admin/stock/depots') }}/${depotId}`;
                document.getElementById('depotName').value = button.dataset.depotName || '';
                document.getElementById('depotCode').value = button.dataset.depotCode || '';
                document.getElementById('depotLocation').value = button.dataset.depotLocation || '';
                document.getElementById('depotStatus').value = button.dataset.depotStatus || 'active';
                document.getElementById('depotDefault').checked = button.dataset.depotDefault === '1';
                toggleModal('depotModal', true);
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach((button) => {
            button.addEventListener('click', function () {
                toggleModal(button.dataset.closeModal, false);
            });
        });

        document.querySelectorAll('.stock-modal').forEach((modal) => {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });
    });
</script>
@endsection
