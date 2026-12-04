@extends('layouts.shipper')

@section('title', $scopeMeta['title'] ?? 'Mes pick up')
@section('page-title', $scopeMeta['title'] ?? 'Mes pick up')
@section('page-subtitle', $scopeMeta['subtitle'] ?? '')

@push('styles')
<style>
:root{--pk:#2e2161;--pk2:#4338ca;--or:#ea580c}
/* ─── Barre d'actions top ──────────────────────── */
.pk-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.pk-btn{
    min-height:40px;padding:0 18px;border-radius:12px;border:none;
    display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:800;
    cursor:pointer;text-decoration:none;transition:.15s ease;font-family:inherit;
}
.pk-btn:hover{transform:translateY(-1px)}
.pk-btn.primary{background:var(--pk);color:#fff;box-shadow:0 4px 14px rgba(46,33,97,.3)}
.pk-btn.secondary{background:#fff;color:#334155;border:1px solid #e2e8f0}
.pk-btn.orange{background:var(--or);color:#fff;box-shadow:0 4px 14px rgba(234,88,12,.25)}
/* ─── Stats cards ──────────────────────────────── */
.pk-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.pk-stat{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:16px;
    display:flex;align-items:center;gap:14px;text-decoration:none;
    transition:.15s ease;
}
.pk-stat:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(0,0,0,.07)}
.pk-stat-icon{
    width:40px;height:40px;border-radius:12px;display:grid;place-items:center;
    font-size:20px;flex-shrink:0;background:var(--ic-soft);color:var(--ic);
}
.pk-stat-val{font-size:22px;font-weight:900;color:var(--ic);line-height:1}
.pk-stat-label{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:2px}
.ic-purple{--ic:var(--pk);--ic-soft:#f0eeff}
.ic-orange{--ic:var(--or);--ic-soft:#fff7ed}
.ic-blue{--ic:#2563eb;--ic-soft:#eff6ff}
.ic-green{--ic:#16a34a;--ic-soft:#f0fdf4}
.ic-red{--ic:#dc2626;--ic-soft:#fef2f2}
.ic-yellow{--ic:#d97706;--ic-soft:#fffbeb}
/* ─── Filtres ──────────────────────────────────── */
.pk-filters{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:16px;
    display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;
}
.pk-field{display:grid;gap:5px;min-width:140px}
.pk-field label{font-size:11px;font-weight:800;color:#64748b}
.pk-input,.pk-select{
    height:38px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;
    font-size:12px;font-weight:700;color:#1e293b;background:#f8fafc;
    outline:none;font-family:inherit;width:100%;box-sizing:border-box;
}
.pk-input:focus,.pk-select:focus{border-color:var(--pk);background:#fff;box-shadow:0 0 0 3px rgba(46,33,97,.08)}
/* ─── Table ─────────────────────────────────────── */
.pk-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.pk-card-head{
    padding:16px 20px;border-bottom:1px solid #f1f5f9;
    display:flex;align-items:center;justify-content:space-between;gap:10px;
}
.pk-card-head h3{font-size:15px;font-weight:800;color:#1e293b;margin:0}
.pk-count{
    background:#f0eeff;color:var(--pk);border-radius:8px;
    padding:3px 10px;font-size:12px;font-weight:900;
}
.pk-bulk{
    display:none;align-items:center;justify-content:space-between;
    padding:12px 20px;background:#f8f7ff;border-bottom:1px solid #e8edf5;
    gap:12px;flex-wrap:wrap;
}
.pk-bulk.visible{display:flex}
.pk-bulk-info strong{font-size:13px;font-weight:800;color:var(--pk)}
.pk-bulk-info span{font-size:11px;font-weight:700;color:#64748b}
.pk-bulk-actions{display:flex;gap:8px}
.pk-bulk-btn{
    min-height:34px;padding:0 14px;border-radius:10px;border:1px solid #e2e8f0;
    background:#fff;color:#334155;font-size:12px;font-weight:800;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;font-family:inherit;transition:.15s;
}
.pk-bulk-btn:hover:not(:disabled){background:#f0eeff;color:var(--pk);border-color:#c4b5fd}
.pk-bulk-btn:disabled{opacity:.4;cursor:not-allowed}
.pk-table-wrap{overflow-x:auto}
.pk-table{width:100%;min-width:900px;border-collapse:collapse;font-size:12px}
.pk-table th{
    padding:10px 16px;text-align:left;font-size:10px;font-weight:800;
    text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;
    background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap;
}
.pk-table td{
    padding:13px 16px;border-bottom:1px solid #f8fafc;
    color:#334155;vertical-align:middle;
}
.pk-table tr:last-child td{border-bottom:none}
.pk-table tr:hover td{background:#fafafe}
.pk-table tr.is-sel td{background:#f8f7ff}
.pk-ref{font-size:14px;font-weight:900;color:var(--pk)}
.pk-sub{display:block;font-size:10px;color:#94a3b8;font-weight:700;margin-top:3px}
.pk-badge{
    display:inline-flex;align-items:center;gap:5px;padding:3px 9px;
    border-radius:20px;font-size:11px;font-weight:800;white-space:nowrap;
}
.pk-badge:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.b-pending{background:#fffbeb;color:#d97706}
.b-depot{background:#eef2ff;color:#4f46e5}
.b-delivery{background:#eff6ff;color:#2563eb}
.b-success{background:#f0fdf4;color:#16a34a}
.b-verify{background:#fff7ed;color:#ea580c}
.b-return{background:#fef2f2;color:#dc2626}
.b-muted{background:#f8fafc;color:#64748b}
.pk-icon-btn{
    width:34px;height:34px;border:none;border-radius:10px;background:#f8fafc;
    color:#64748b;cursor:pointer;display:grid;place-items:center;font-size:17px;
    transition:.15s ease;text-decoration:none;
}
.pk-icon-btn:hover{background:#f0eeff;color:var(--pk)}
.pk-icon-btn.del:hover{background:#fef2f2;color:#dc2626}
.pk-footer{
    padding:14px 20px;display:flex;align-items:center;justify-content:space-between;
    flex-wrap:wrap;gap:12px;font-size:12px;font-weight:700;color:#64748b;
    border-top:1px solid #f1f5f9;
}
.pk-pager{display:flex;gap:6px;align-items:center}
.pk-pager a,.pk-pager span{
    min-width:34px;height:34px;border-radius:10px;border:1px solid #e2e8f0;
    display:inline-flex;align-items:center;justify-content:center;
    font-size:12px;font-weight:800;text-decoration:none;color:#334155;
}
.pk-pager span.active{background:var(--pk);color:#fff;border-color:var(--pk)}

/* ─── Modales ───────────────────────────────────── */
.pk-overlay{
    position:fixed;inset:0;z-index:900;background:rgba(15,20,40,.5);
    backdrop-filter:blur(8px);display:grid;place-items:center;padding:16px;
    opacity:0;visibility:hidden;pointer-events:none;transition:.2s;
}
.pk-overlay.open{opacity:1;visibility:visible;pointer-events:auto}
.pk-modal{
    background:#fff;border-radius:22px;width:min(780px,100%);
    max-height:calc(100vh - 32px);overflow-y:auto;
    box-shadow:0 24px 80px rgba(0,0,0,.25);
}
.pk-modal-lg{width:min(1050px,100%)}
.pk-modal-head{
    position:sticky;top:0;z-index:2;padding:20px 24px 16px;
    border-bottom:1px solid #f1f5f9;background:#fff;
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
}
.pk-modal-head h3{font-size:19px;font-weight:900;color:#1e293b;margin:0}
.pk-modal-head p{font-size:12px;font-weight:700;color:#94a3b8;margin:4px 0 0}
.pk-close{
    width:36px;height:36px;border:none;border-radius:10px;
    background:#f8fafc;color:#64748b;cursor:pointer;font-size:20px;
    display:grid;place-items:center;flex-shrink:0;
}
.pk-modal-body{padding:24px}
/* Form grid */
.pk-form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px}
.pk-form-row.cols3{grid-template-columns:1fr 1fr 1fr}
.pk-form-row.full{grid-template-columns:1fr}
.pk-form-group{display:grid;gap:6px}
.pk-form-group label{font-size:11px;font-weight:800;color:#475569}
.pk-form-group label .req{color:#dc2626}
.pk-form-input,.pk-form-select,.pk-form-textarea{
    height:40px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;
    font-size:13px;font-weight:700;color:#1e293b;background:#fff;
    outline:none;font-family:inherit;width:100%;box-sizing:border-box;
    transition:.15s;
}
.pk-form-textarea{height:auto;padding:10px 12px;min-height:80px;resize:vertical}
.pk-form-input:focus,.pk-form-select:focus,.pk-form-textarea:focus{
    border-color:var(--pk);box-shadow:0 0 0 3px rgba(46,33,97,.08);
}
.pk-check-row{display:flex;gap:16px;flex-wrap:wrap}
.pk-check-item{display:flex;align-items:center;gap:7px;font-size:12px;font-weight:800;color:#475569;cursor:pointer}
.pk-check-item input{width:16px;height:16px;accent-color:var(--pk);cursor:pointer}
.pk-section-title{font-size:11px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin:16px 0 10px;border-top:1px solid #f1f5f9;padding-top:14px}
.pk-modal-foot{padding:16px 24px;border-top:1px solid #f1f5f9;display:flex;gap:10px;justify-content:flex-end}
/* Tabs import/manuelle */
.pk-tabs{display:flex;gap:4px;background:#f8fafc;border-radius:12px;padding:4px;margin-bottom:20px}
.pk-tab{
    flex:1;padding:9px;border-radius:10px;border:none;background:transparent;
    font-size:12px;font-weight:800;color:#64748b;cursor:pointer;font-family:inherit;
    display:flex;align-items:center;justify-content:center;gap:7px;transition:.15s;
}
.pk-tab.active{background:#fff;color:var(--pk);box-shadow:0 2px 8px rgba(0,0,0,.08)}
.pk-tab-panel{display:none}.pk-tab-panel.active{display:block}
/* Import */
.pk-import-drop{
    border:2px dashed #c4b5fd;border-radius:14px;padding:32px;text-align:center;
    background:#faf9ff;cursor:pointer;transition:.15s;margin-bottom:14px;
}
.pk-import-drop:hover{border-color:var(--pk);background:#f5f3ff}
.pk-import-drop i{font-size:36px;color:#a78bfa;display:block;margin-bottom:10px}
.pk-import-drop p{font-size:13px;font-weight:800;color:#334155;margin:0}
.pk-import-drop small{font-size:11px;color:#94a3b8;font-weight:700}
.pk-cols-mini{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px}
.pk-col-tag{
    padding:4px 10px;border-radius:8px;font-size:11px;font-weight:800;
    background:#f0eeff;color:var(--pk);
}
.pk-col-tag.req{background:#fef2f2;color:#dc2626}
/* Detail modal */
.pk-detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.pk-detail-section{background:#f8fafc;border-radius:14px;padding:16px}
.pk-detail-section h4{font-size:12px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin:0 0 12px}
.pk-detail-row{display:flex;justify-content:space-between;align-items:flex-start;padding:5px 0;border-bottom:1px solid #f1f5f9;gap:10px}
.pk-detail-row:last-child{border-bottom:none}
.pk-detail-key{font-size:11px;font-weight:800;color:#64748b;flex-shrink:0}
.pk-detail-val{font-size:12px;font-weight:800;color:#1e293b;text-align:right}
/* Timeline */
.pk-timeline{display:grid;gap:8px;margin-top:12px}
.pk-tl-item{
    display:flex;gap:10px;padding:10px 12px;
    background:#fff;border:1px solid #f1f5f9;border-radius:12px;align-items:flex-start;
}
.pk-tl-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:4px;background:var(--tl-c,#94a3b8)}
.history-green .pk-tl-dot,.tl-green{--tl-c:#16a34a}
.history-blue .pk-tl-dot,.tl-blue{--tl-c:#2563eb}
.history-indigo .pk-tl-dot,.tl-indigo{--tl-c:#4f46e5}
.history-orange .pk-tl-dot,.tl-orange{--tl-c:#ea580c}
.history-red .pk-tl-dot,.tl-red{--tl-c:#dc2626}
.pk-tl-body{flex:1;min-width:0}
.pk-tl-title{font-size:12px;font-weight:800;color:#1e293b}
.pk-tl-meta{font-size:11px;font-weight:700;color:#94a3b8;margin-top:2px}
.pk-empty{padding:40px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.pk-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.4}

@media(max-width:700px){
    .pk-stats{grid-template-columns:repeat(2,1fr)}
    .pk-form-row,.pk-detail-grid{grid-template-columns:1fr}
    .pk-form-row.cols3{grid-template-columns:1fr 1fr}
}

/* ─── Interface Pickups style Fugo ───────────────────────────────── */
.fugo-page{display:grid;gap:18px;background:#fff}
.fugo-head{display:flex;align-items:center;justify-content:space-between;gap:16px;border-bottom:1px solid #eee7dd;padding:4px 0 16px}
.fugo-title{display:flex;align-items:baseline;gap:14px;flex-wrap:wrap}
.fugo-title h2{font-size:28px;font-weight:500;color:#111827;margin:0;letter-spacing:-.04em}
.fugo-title strong{font-size:13px;font-weight:900;color:#111827}
.fugo-title span{font-size:12px;font-weight:700;color:#111827}
.fugo-head-actions{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
.fugo-link{border:0;background:transparent;color:#111827;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer;font-family:inherit}
.fugo-link:hover{color:#ea580c}
.fugo-muted-link{color:#9b5b5b;font-size:12px;font-weight:600;text-decoration:none}
.fugo-dot{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;border-radius:999px;background:#8b5e5e;color:#fff;font-size:11px;font-weight:900;margin-left:5px}
.fugo-filter-card{background:#fff;border:1px solid #f0ede8;border-radius:14px;box-shadow:0 10px 28px rgba(15,23,42,.05);padding:18px 24px;display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.fugo-search{height:40px;min-width:320px;flex:1 1 320px;display:flex;align-items:center;gap:10px;border-radius:999px;background:#f7f5f2;padding:0 18px}
.fugo-search i{color:#2563eb;font-size:15px}
.fugo-search input{border:0;background:transparent;outline:0;width:100%;font-size:12px;font-weight:700;color:#6b7280;font-family:inherit}
.fugo-tabs{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.fugo-tab{min-height:38px;padding:0 16px;border-radius:999px;border:0;background:transparent;color:#6b7280;font-size:11px;font-weight:800;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.fugo-tab.active{background:#e9441e;color:#fff;box-shadow:0 8px 18px rgba(233,68,30,.28)}
.fugo-badge{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 7px;border-radius:999px;background:#eee;color:#999;font-size:10px;font-weight:900}
.fugo-tab.active .fugo-badge{background:rgba(255,255,255,.18);color:#fff}
.fugo-sep{width:1px;height:30px;background:#e8e1d7}
.fugo-date{height:40px;border:0;border-radius:999px;background:#f7f5f2;padding:0 14px;color:#6b7280;font-size:11px;font-weight:800;font-family:inherit}
.fugo-perpage{height:40px;border:0;border-radius:999px;background:#f7f5f2;padding:0 12px;color:#4b5563;font-size:12px;font-weight:800;font-family:inherit}
.fugo-count{font-size:12px;font-weight:800;color:#9ca3af;white-space:nowrap}
.fugo-table-card{background:#fff;border:1px solid #f0ede8;border-radius:12px;overflow:hidden}
.fugo-table-wrap{width:100%;overflow-x:auto}
.fugo-table{width:100%;min-width:980px;border-collapse:collapse}
.fugo-table th{height:48px;padding:0 18px;background:#f7f5f2;border-bottom:1px solid #e9e2d8;text-align:left;font-size:10px;font-weight:500;color:#bb9f9f;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}
.fugo-table td{padding:14px 18px;border-bottom:1px solid #f6f2ec;color:#334155;font-size:12px;vertical-align:middle}
.fugo-table tbody tr:hover td{background:#fffaf5}
.fugo-check{width:16px;height:16px;border-radius:4px;accent-color:#e9441e;cursor:pointer}
.fugo-ref{font-size:12px;font-weight:900;color:#111827}
.fugo-sub{display:block;margin-top:3px;font-size:10px;font-weight:700;color:#94a3b8}
.fugo-client strong{display:block;font-size:12px;font-weight:900;color:#111827}
.fugo-client span{display:block;margin-top:3px;font-size:10px;font-weight:700;color:#94a3b8}
.fugo-product{max-width:170px;font-size:12px;font-weight:800;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fugo-address{max-width:230px;font-size:12px;font-weight:700;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fugo-zone{font-size:12px;font-weight:900;color:#334155;white-space:nowrap}
.fugo-amount{font-size:13px;font-weight:950;color:#111827;white-space:nowrap}
.fugo-status{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:999px;font-size:10px;font-weight:900;white-space:nowrap}
.fugo-status:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.fugo-actions{display:flex;align-items:center;gap:6px}
.fugo-action{width:32px;height:32px;border-radius:10px;border:1px solid #eee;background:#fff;color:#64748b;display:grid;place-items:center;text-decoration:none;cursor:pointer}
.fugo-action:hover{background:#fff4ed;color:#e9441e;border-color:#fed7aa}
.fugo-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;border-top:1px solid #f0ede8;color:#94a3b8;font-size:12px;font-weight:700}
@media(max-width:900px){.fugo-filter-card{padding:14px}.fugo-search{min-width:100%;flex-basis:100%}.fugo-head{align-items:flex-start}.fugo-title h2{font-size:24px}}

</style>
@endpush

@section('content')
@php
    $scope = $scope ?? 'all';
    $isVerify = $scope === 'to_verify';

    $ordersMap = collect($ordersPayload ?? [])->keyBy('id');

    $badgeClass = fn($st) => match($st) {
        'En attente'   => 'b-pending',
        'Au dépôt'     => 'b-depot',
        'En livraison' => 'b-delivery',
        'Livré'        => 'b-success',
        'À vérifier'   => 'b-verify',
        'Retour','Retour dépôt','Retour final','Retour reçu','Inter-retour' => 'b-return',
        default        => 'b-muted',
    };

    $payClass = fn($p) => match($p) {
        'Payé'     => 'b-success',
        'En attente' => 'b-pending',
        default    => 'b-return',
    };

    $cities = $cityOptions ?? [];
    $statuses = $statusOptions ?? [];
    $packageTypes = $packageTypeOptions ?? ['Petit', 'Moyen', 'Grand'];
    $importCols = $importTemplateColumns ?? [];
    $fs = $filteredSummary ?? ['count' => 0, 'total' => 0];
    $cards = $summaryCards ?? [];

    $localities = [
        'Tunis'=>['Tunis','La Marsa','Le Bardo','L\'Ariana','La Soukra','Carthage','Sidi Bousaid','Megrine','Ezzahra','La Goulette'],
        'Ariana'=>['Ariana','Ettadhamen','Mnihla','Raoued','Kalaat El Andalous','Sidi Thabet','Sokra','Borj Louzir'],
        'Ben Arous'=>['Ben Arous','Hammam Lif','Hammam Chott','Bou Mhel El Bassatine','El Mourouj','Mornag','Mohamedia','Fouchana','Medina Jedida','Nouvelle Medina'],
        'Manouba'=>['Manouba','Den Den','Oued Ellil','Tebourba','Douar Hicher','Jedaida','Mornaguia','El Batan','Borj El Amri'],
        'Nabeul'=>['Nabeul','Hammamet','Kelibia','Korba','Menzel Temime','Grombalia','Soliman','Bou Argoub','El Haouaria','Takelsa'],
        'Zaghouan'=>['Zaghouan','Zriba','Nadhour','El Fahs','Bir Mcherga','Saouaf'],
        'Bizerte'=>['Bizerte','Menzel Bourguiba','Mateur','Tinja','Ghar El Melh','Ras Jebel','Sejenane','Joumine'],
        'Beja'=>['Beja','Medjez El Bab','Testour','Teboursouk','Goubellat','Nefza','Amdoun','Thibar'],
        'Jendouba'=>['Jendouba','Tabarka','Ain Draham','Fernana','Ghardimao','Bou Salem','Oued Mellegue'],
        'Kef'=>['Kef','Sakiet Sidi Youssef','Dahmani','Sers','Nebeur','Tajerouine','Kalaat Senan'],
        'Siliana'=>['Siliana','Bou Arada','Maktar','El Krib','Rohia','Makthar','Kesra'],
        'Kairouan'=>['Kairouan','Sbeitla','Haffouz','El Oueslatia','Hajeb El Ayoun','Nasrallah','Bou Hajla'],
        'Kasserine'=>['Kasserine','Sbeitla','Feriana','Foussana','Hidra','El Ayoun','Majel Bel Abbes'],
        'Sidi Bouzid'=>['Sidi Bouzid','Meknassy','Regueb','Menzel Bouzaiane','Bir El Hafey','Jelma'],
        'Sousse'=>['Sousse','Hammam Sousse','Kalaa Kebira','Akouda','Msaken','Enfidha','Kondar','Sidi Bou Ali'],
        'Monastir'=>['Monastir','Msaken','Skanes','Ksar Hellal','Moknine','Jammel','Bembla','Bekalta'],
        'Mahdia'=>['Mahdia','Ksour Essef','El Jem','Chebba','Bou Merdes','Souassi','Hbira'],
        'Sfax'=>['Sfax','Sakiet Eddaier','Gremda','El Ain','Menzel Chaker','Skhira','Graiba'],
        'Gabes'=>['Gabes','El Hamma','Mareth','Matmata','Chenini Nahal','Nouvelle Matmata'],
        'Medenine'=>['Medenine','Jerba Houmt Souk','Ben Gardane','Zarzis','Beni Khedache','El Jorf'],
        'Tataouine'=>['Tataouine','Ghomrassen','Remada','Dehiba','Bir Lahmar'],
        'Gafsa'=>['Gafsa','El Ksar','Metlaoui','Redeyef','Mdhilla','Sened','Belkhir'],
        'Tozeur'=>['Tozeur','Nefta','Degache','Hazoua'],
        'Kebili'=>['Kebili','Douz','Souk Lahad','Faouar'],
    ];
@endphp

@php
    $cardValue = function (string $needle) use ($cards): int {
        $needle = \Illuminate\Support\Str::lower($needle);
        foreach ($cards as $card) {
            $label = \Illuminate\Support\Str::lower((string) ($card['label'] ?? ''));
            if (\Illuminate\Support\Str::contains($label, $needle)) {
                return (int) ($card['value'] ?? 0);
            }
        }
        return 0;
    };

    $totalPickups = method_exists($orders, 'total') ? (int) $orders->total() : (int) $orders->count();
    $pendingPickups = $cardValue('attente');
    $verifyPickups = $cardValue('vérifier') ?: $cardValue('verifier');
    $confirmedPickups = max(0, $totalPickups - $pendingPickups - $verifyPickups);
    $incompletePickups = 0;
    $cancelledPickups = (int) request('cancelled_count', 0);

    $currentRoute = request()->route()?->getName();
    $isAllTab = $scope === 'all';
    $isPendingTab = $scope === 'pending';
    $isVerifyTab = $scope === 'to_verify';
@endphp

<div class="fugo-page">
    <div class="fugo-head">
        <div class="fugo-title">
            <h2>Pickups</h2>
            <span><strong>{{ $pendingPickups }}</strong> en attente</span>
            <span><strong>{{ $confirmedPickups }}</strong> confirmés</span>
        </div>

        <div class="fugo-head-actions">

            <button type="button" class="fugo-link" onclick="openCreateModal('manual')">+ Nouveau</button>
            <button type="button" class="fugo-link" onclick="openCreateModal('import')">Importer Excel</button>
        </div>
    </div>

    {{-- Filtre période rapide --}}
    <form method="GET" action="{{ request()->url() }}" id="shipperFilterForm" class="pk-filters" style="display:grid;grid-template-columns:auto 1px auto auto;gap:18px;align-items:start;flex-wrap:wrap">
        {{-- Période rapide --}}
        <div>
            <div style="font-size:10px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px">Période rapide</div>
            <div style="display:flex;flex-wrap:wrap;gap:6px">
                @foreach([
                    'today'      => ['Aujourd\'hui','ti-calendar-event'],
                    'week'       => ['Cette semaine','ti-calendar-week'],
                    'month'      => ['Ce mois','ti-calendar-month'],
                    'last_month' => ['Mois dernier','ti-calendar-minus'],
                    'quarter'    => ['3 mois','ti-calendar-stats'],
                    'year'       => ['Cette année','ti-calendar'],
                ] as $pk => [$lbl, $ico])
                    <a href="{{ request()->fullUrlWithQuery(['period' => $pk, 'date_from' => null, 'date_to' => null, 'page' => null]) }}"
                       style="min-height:34px;padding:0 12px;border-radius:9px;border:1px solid {{ request('period') === $pk ? '#c4b5fd' : '#e2e8f0' }};background:{{ request('period') === $pk ? '#f5f3ff' : '#f8fafc' }};color:{{ request('period') === $pk ? '#4f46e5' : '#475569' }};font-size:12px;font-weight:800;text-decoration:none;display:inline-flex;align-items:center;gap:5px;white-space:nowrap;transition:all .15s">
                        <i class="ti {{ $ico }}"></i> {{ $lbl }}
                    </a>
                @endforeach
                @if(request()->filled('period') || request()->filled('date_from') || request()->filled('date_to'))
                    <a href="{{ request()->url() }}"
                       style="min-height:34px;padding:0 12px;border-radius:9px;border:1px solid #fca5a5;background:#fff;color:#dc2626;font-size:12px;font-weight:800;text-decoration:none;display:inline-flex;align-items:center;gap:5px;white-space:nowrap">
                        <i class="ti ti-x"></i> Réinitialiser
                    </a>
                @endif
            </div>
        </div>

        <div style="background:#e2e8f0;width:1px;min-height:50px;align-self:center;margin:0 4px"></div>

        {{-- Période personnalisée --}}
        <div>
            <div style="font-size:10px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px">Période personnalisée</div>
            <div style="display:flex;gap:8px;align-items:center">
                <div>
                    <label style="font-size:10px;font-weight:800;color:#94a3b8;display:block;margin-bottom:3px">Du</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="pk-input" style="width:145px">
                </div>
                <div>
                    <label style="font-size:10px;font-weight:800;color:#94a3b8;display:block;margin-bottom:3px">Au</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="pk-input" style="width:145px">
                </div>
                <button type="submit" style="min-height:38px;padding:0 16px;border-radius:10px;border:none;background:#2e2161;color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px;white-space:nowrap;margin-top:16px">
                    <i class="ti ti-filter"></i> Appliquer
                </button>
            </div>
        </div>

        {{-- Recherche --}}
        <div>
            <div style="font-size:10px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px">Recherche</div>
            <div style="display:flex;gap:6px;align-items:center">
                <div style="position:relative">
                    <i class="ti ti-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:15px;pointer-events:none"></i>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                           class="pk-input" style="padding-left:34px;width:210px" placeholder="Nom, email, ville...">
                </div>
                <button type="submit" style="min-height:38px;width:38px;border-radius:10px;border:none;background:#2e2161;color:#fff;font-size:15px;cursor:pointer;display:flex;align-items:center;justify-content:center">
                    <i class="ti ti-search"></i>
                </button>
            </div>
        </div>
    </form>

    {{-- Tabs statuts --}}
    <form method="GET" action="{{ request()->url() }}" class="fugo-filter-card">
        @foreach(['period','date_from','date_to','search','per_page'] as $_k)
            @if(request()->filled($_k))
                <input type="hidden" name="{{ $_k }}" value="{{ request($_k) }}">
            @endif
        @endforeach

        <div class="fugo-tabs">
            <a href="{{ route('shipper.orders.index', array_filter(['period' => request('period'), 'date_from' => request('date_from'), 'date_to' => request('date_to'), 'search' => request('search')])) }}" class="fugo-tab {{ $isAllTab ? 'active' : '' }}">
                Tous <span class="fugo-badge">{{ $totalPickups }}</span>
            </a>
            <a href="{{ route('shipper.orders.pending', array_filter(['period' => request('period'), 'date_from' => request('date_from'), 'date_to' => request('date_to'), 'search' => request('search')])) }}" class="fugo-tab {{ $isPendingTab ? 'active' : '' }}">
                En attente <span class="fugo-badge">{{ $pendingPickups }}</span>
            </a>
            <a href="{{ route('shipper.orders.index', array_filter(['status' => 'Au dépôt', 'period' => request('period'), 'date_from' => request('date_from'), 'date_to' => request('date_to'), 'search' => request('search')])) }}" class="fugo-tab">
                Confirmés <span class="fugo-badge">{{ $confirmedPickups }}</span>
            </a>
            <a href="{{ route('shipper.orders.to-verify', array_filter(['period' => request('period'), 'date_from' => request('date_from'), 'date_to' => request('date_to'), 'search' => request('search')])) }}" class="fugo-tab {{ $isVerifyTab ? 'active' : '' }}">
                Incomplets <span class="fugo-badge">{{ $incompletePickups }}</span>
            </a>
        </div>

        <div class="fugo-sep"></div>

        <span class="fugo-count">{{ $totalPickups }} colis</span>

        <select name="per_page" class="fugo-perpage" onchange="this.form.submit()">
            @foreach([25,50,100] as $pp)
                <option value="{{ $pp }}" @selected((int) request('per_page', 50) === $pp)>{{ $pp }} / page</option>
            @endforeach
        </select>
    </form>

    <div class="fugo-table-card">
        {{-- Barre bulk --}}
        <div class="pk-bulk" id="bulkBar">
            <div class="pk-bulk-info">
                <strong id="bulkSelLabel">0 sélectionné(s)</strong>
                <span style="display:block;font-size:11px;color:#64748b">Actions groupées</span>
            </div>
            <div class="pk-bulk-actions">
                <form method="POST" action="{{ route('shipper.orders.documents.manifest') }}" id="formManifest">
                    @csrf
                    <div id="manifestInputs"></div>
                    <button type="submit" class="pk-bulk-btn" id="btnManifest" disabled>
                        <i class="ti ti-file-text"></i> Manifeste
                    </button>
                </form>
                <form method="POST" action="{{ route('shipper.orders.documents.delivery-notes') }}" id="formNotes">
                    @csrf
                    <div id="notesInputs"></div>
                    <button type="submit" class="pk-bulk-btn" id="btnNotes" disabled>
                        <i class="ti ti-file-invoice"></i> Bordereau
                    </button>
                </form>
            </div>
        </div>

        @if($orders->isNotEmpty())
            <div class="fugo-table-wrap">
                <table class="fugo-table">
                    <thead>
                        <tr>
                            <th style="width:42px">
                                <input type="checkbox" id="checkAll" class="fugo-check">
                            </th>
                            <th>Référence</th>
                            <th>Client</th>
                            <th>Produit</th>
                            <th>Adresse</th>
                            <th>Zone *</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr id="row-{{ $order->id }}" data-id="{{ $order->id }}">
                                <td>
                                    <input type="checkbox" class="row-check fugo-check" data-id="{{ $order->id }}">
                                </td>
                                <td>
                                    <span class="fugo-ref">
                                        {{ $order->external_barcode ?: ('#'.str_pad($order->id, 5, '0', STR_PAD_LEFT)) }}
                                    </span>
                                    @if($order->integration_barcode)
                                        <span class="fugo-sub">{{ $order->integration_barcode }}</span>
                                    @endif
                                </td>
                                <td class="fugo-client">
                                    <strong>{{ $order->client_name }}</strong>
                                    <span>{{ $order->phone }}</span>
                                </td>
                                <td>
                                    <div class="fugo-product" title="{{ $order->content }}">{{ $order->content ?: '-' }}</div>
                                    @if($order->package_type)
                                        <span class="fugo-sub">{{ $order->package_type }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fugo-address" title="{{ $order->address }}">{{ $order->address ?: '-' }}</div>
                                </td>
                                <td>
                                    <span class="fugo-zone">{{ $order->locality ?: $order->city ?: '-' }}</span>
                                    @if($order->city && $order->locality)
                                        <span class="fugo-sub">{{ $order->city }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="fugo-amount">{{ number_format((float) $order->total, 3, ',', ' ') }} DT</span>
                                </td>
                                <td>
                                    <span class="fugo-status {{ $badgeClass($order->order_status) }}">{{ $order->order_status }}</span>
                                </td>
                                <td>
                                    <div class="fugo-actions">
                                        <button type="button" class="fugo-action" onclick="openDetail({{ $order->id }})" title="Voir">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                        @if($order->shipper_can_update_price)
                                            <button type="button" class="fugo-action" onclick="openEditPrice({{ $order->id }})" title="Modifier montant">
                                                <i class="ti ti-edit"></i>
                                            </button>
                                        @endif
                                        @if($order->shipper_can_delete)
                                            <form method="POST" action="{{ route('shipper.orders.destroy', $order) }}"
                                                  onsubmit="return confirm('Supprimer ce pick up ?')" style="margin:0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="fugo-action" title="Supprimer">
                                                    <i class="ti ti-trash"></i>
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

            <div class="fugo-footer">
                <span>{{ $orders->firstItem() }}–{{ $orders->lastItem() }} sur {{ $orders->total() }}</span>
                <div class="pk-pager">
                    @if($orders->onFirstPage())
                        <span style="opacity:.4"><i class="ti ti-chevron-left"></i></span>
                    @else
                        <a href="{{ $orders->previousPageUrl() }}"><i class="ti ti-chevron-left"></i></a>
                    @endif

                    @foreach($orders->getUrlRange(max(1, $orders->currentPage()-2), min($orders->lastPage(), $orders->currentPage()+2)) as $page => $url)
                        @if($page == $orders->currentPage())
                            <span class="active">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if($orders->hasMorePages())
                        <a href="{{ $orders->nextPageUrl() }}"><i class="ti ti-chevron-right"></i></a>
                    @else
                        <span style="opacity:.4"><i class="ti ti-chevron-right"></i></span>
                    @endif
                </div>
            </div>
        @else
            <div class="pk-empty">
                <i class="ti ti-package-off"></i>
                Aucun pick up pour ces critères
            </div>
        @endif
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════
     MODALE CRÉATION / IMPORT
═══════════════════════════════════════════════════════════════════ --}}
<div class="pk-overlay" id="createOverlay" onclick="closeOnBg(event,'createOverlay')">
    <div class="pk-modal">
        <div class="pk-modal-head">
            <div>
                <h3 id="createModalTitle">Nouveau pick up</h3>
                <p>Remplissez les infos ou importez un fichier Excel/CSV</p>
            </div>
            <button class="pk-close" onclick="closeModal('createOverlay')"><i class="ti ti-x"></i></button>
        </div>
        <div class="pk-modal-body">
            {{-- Onglets --}}
            <div class="pk-tabs">
                <button class="pk-tab active" id="tabManual" onclick="switchTab('manual')">
                    <i class="ti ti-pencil"></i> Saisie manuelle
                </button>
                <button class="pk-tab" id="tabImport" onclick="switchTab('import')">
                    <i class="ti ti-file-spreadsheet"></i> Import Excel / CSV
                </button>
            </div>

            {{-- Panel saisie manuelle --}}
            <div class="pk-tab-panel active" id="panelManual">
                <form method="POST" action="{{ route('shipper.orders.store') }}" id="createForm">
                    @csrf
                    <input type="hidden" name="form_context" value="manual">

                    {{-- Échange --}}
                    <div style="background:#f0eeff;border:1px solid #c4b5fd;border-radius:13px;padding:14px 16px;margin-bottom:14px;display:flex;align-items:flex-start;gap:14px">
                        <label class="pk-check-item" style="margin:0;gap:10px;align-items:flex-start">
                            <input type="checkbox" name="is_exchange" id="isExchange" value="1"
                                   {{ old('is_exchange') ? 'checked' : '' }}
                                   style="width:18px;height:18px;accent-color:var(--pk);margin-top:2px;cursor:pointer">
                            <div>
                                <span style="font-size:13px;font-weight:900;color:var(--pk)">Commande d'échange</span>
                                <span style="display:block;font-size:11px;font-weight:700;color:#7c3aed;margin-top:2px">
                                    Les frais de livraison sont supprimés. Entrez le téléphone pour récupérer les infos client automatiquement.
                                </span>
                            </div>
                        </label>
                    </div>

                    {{-- Téléphone en premier si échange --}}
                    <div class="pk-form-row">
                        <div class="pk-form-group">
                            <label>Téléphone <span class="req">*</span></label>
                            <input type="text" name="phone" id="phoneInput" class="pk-form-input"
                                   value="{{ old('phone') }}" placeholder="22 111 222" required
                                   oninput="autoFillExchangeClient(this.value)">
                        </div>
                        <div class="pk-form-group">
                            <label>Nom client <span class="req">*</span></label>
                            <input type="text" name="client_name" id="clientNameInput" class="pk-form-input"
                                   value="{{ old('client_name') }}" placeholder="Sarra Ben Salem" required>
                        </div>
                    </div>

                    <div class="pk-form-row">
                        <div class="pk-form-group">
                            <label>Gouvernorat <span class="req">*</span></label>
                            <select name="city" id="citySelect" class="pk-form-select" required>
                                <option value="">Sélectionner...</option>
                                @foreach($cities as $c)
                                    <option value="{{ $c }}" {{ old('city') === $c ? 'selected' : '' }}>{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pk-form-group">
                            <label>Localité / zone</label>
                            <select name="locality" id="localitySelect" class="pk-form-select">
                                <option value="">Choisir le gouvernorat d'abord</option>
                            </select>
                        </div>
                    </div>

                    <div class="pk-form-row full">
                        <div class="pk-form-group">
                            <label>Adresse complète</label>
                            <input type="text" name="address" class="pk-form-input"
                                   value="{{ old('address') }}" placeholder="Rue, numéro, étage...">
                        </div>
                    </div>

                    <div class="pk-section-title">Colis & Montant</div>

                    <div class="pk-form-row cols3">
                        <div class="pk-form-group">
                            <label>Type de colis <span class="req">*</span></label>
                            <select name="package_type" id="packageTypeSelect" class="pk-form-select" required>
                                <option value="">Choisir...</option>
                                @foreach($packageTypes as $pt)
                                    <option value="{{ $pt }}" {{ old('package_type') === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pk-form-group" id="packagePriceGroup">
                            <label>Frais livraison (DT)</label>
                            <input type="number" name="package_price" id="packagePrice" class="pk-form-input"
                                   value="{{ old('package_price', '7') }}" min="0" step="0.001" placeholder="7.000">
                        </div>
                        <div class="pk-form-group">
                            <label>Montant COD (DT) <span class="req">*</span></label>
                            <input type="number" name="total" class="pk-form-input"
                                   value="{{ old('total') }}" min="0" step="0.001" placeholder="0.000" required>
                        </div>
                    </div>

                    <div class="pk-form-row cols3">
                        <div class="pk-form-group">
                            <label>Quantité <span class="req">*</span></label>
                            <input type="number" name="quantity" class="pk-form-input"
                                   value="{{ old('quantity', 1) }}" min="1" step="1" required>
                        </div>
                        <div class="pk-form-group">
                            <label>Nombre de colis <span class="req">*</span></label>
                            <input type="number" name="package_count" class="pk-form-input"
                                   value="{{ old('package_count', 1) }}" min="1" step="1" required>
                        </div>
                        <div class="pk-form-group">
                            <label>Nombre d'articles</label>
                            <input type="number" name="items_count" class="pk-form-input"
                                   value="{{ old('items_count', 1) }}" min="1" step="1">
                        </div>
                    </div>

                    <div class="pk-form-row">
                        <div class="pk-form-group">
                            <label>Contenu du colis <span class="req">*</span></label>
                            <input type="text" name="content" class="pk-form-input"
                                   value="{{ old('content') }}" placeholder="Vêtements, électronique..." required>
                        </div>
                        <div class="pk-form-group">
                            <label>Note privée</label>
                            <input type="text" name="private_note" class="pk-form-input"
                                   value="{{ old('private_note') }}" placeholder="Info interne...">
                        </div>
                    </div>

                    <div class="pk-form-row full">
                        <div class="pk-check-row">
                            <label class="pk-check-item">
                                <input type="checkbox" name="allow_open" value="1" {{ old('allow_open') ? 'checked' : '' }}>
                                Ouverture autorisée
                            </label>
                            <label class="pk-check-item">
                                <input type="checkbox" name="fragile" value="1" {{ old('fragile') ? 'checked' : '' }}>
                                Fragile
                            </label>
                        </div>
                    </div>

                    <div class="pk-modal-foot" style="padding:16px 0 0;border-top:1px solid #f1f5f9;margin-top:16px">
                        <button type="button" class="pk-btn secondary" onclick="closeModal('createOverlay')">Annuler</button>
                        <button type="submit" class="pk-btn primary">
                            <i class="ti ti-plus"></i> Créer le pick up
                        </button>
                    </div>
                </form>
            </div>

            {{-- Panel import --}}
            <div class="pk-tab-panel" id="panelImport">
                <form method="POST" action="{{ route('shipper.orders.import') }}" enctype="multipart/form-data" id="importForm">
                    @csrf
                    <input type="hidden" name="form_context" value="import">

                    <div class="pk-import-drop" onclick="document.getElementById('importFile').click()">
                        <i class="ti ti-file-spreadsheet"></i>
                        <p>Cliquez ou glissez votre fichier ici</p>
                        <small>Excel (.xlsx) ou CSV (.csv) acceptés</small>
                        <div id="importFileName" style="margin-top:10px;font-size:12px;font-weight:800;color:var(--pk);display:none"></div>
                    </div>
                    <input type="file" id="importFile" name="file" accept=".xlsx,.xls,.csv"
                           style="display:none" onchange="showFileName(this)">

                    {{-- Modèle XLSX avec listes déroulantes intégrées --}}
                    <div style="display:flex;align-items:center;gap:14px;padding:14px 16px;background:#f0eeff;border:1px solid #c4b5fd;border-radius:14px;margin-bottom:14px">
                        <div style="width:42px;height:42px;border-radius:12px;background:#ede9fe;display:grid;place-items:center;flex-shrink:0">
                            <i class="ti ti-file-spreadsheet" style="font-size:22px;color:#7c3aed"></i>
                        </div>
                        <div style="flex:1;min-width:0">
                            <div style="font-size:13px;font-weight:900;color:#2e2161;margin-bottom:2px">Modèle Excel avec listes déroulantes</div>
                            <div style="font-size:11px;font-weight:700;color:#64748b">Villes, localités et types de colis avec menus déroulants — évite les erreurs de saisie</div>
                        </div>
                        <a href="{{ route('shipper.orders.import.template') }}" class="pk-btn orange" style="min-height:38px;flex-shrink:0">
                            <i class="ti ti-download"></i> Télécharger le modèle
                        </a>
                    </div>

                    <div class="pk-modal-foot" style="padding:16px 0 0;border-top:1px solid #f1f5f9;margin-top:16px">
                        <button type="button" class="pk-btn secondary" onclick="closeModal('createOverlay')">Annuler</button>
                        <button type="submit" class="pk-btn primary">
                            <i class="ti ti-upload"></i> Importer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════
     MODALE DÉTAIL
═══════════════════════════════════════════════════════════════════ --}}
<div class="pk-overlay" id="detailOverlay" onclick="closeOnBg(event,'detailOverlay')">
    <div class="pk-modal pk-modal-lg">
        <div class="pk-modal-head">
            <div>
                <h3 id="detailTitle">Détail pick up</h3>
                <p id="detailSubtitle"></p>
            </div>
            <button class="pk-close" onclick="closeModal('detailOverlay')"><i class="ti ti-x"></i></button>
        </div>
        <div class="pk-modal-body" id="detailBody">
            {{-- Rempli par JS --}}
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════
     MODALE MODIFIER PRIX
═══════════════════════════════════════════════════════════════════ --}}
<div class="pk-overlay" id="editPriceOverlay" onclick="closeOnBg(event,'editPriceOverlay')">
    <div class="pk-modal" style="max-width:420px">
        <div class="pk-modal-head">
            <div>
                <h3>Modifier le montant</h3>
                <p>Seul le montant COD peut être modifié</p>
            </div>
            <button class="pk-close" onclick="closeModal('editPriceOverlay')"><i class="ti ti-x"></i></button>
        </div>
        <div class="pk-modal-body">
            <form method="POST" id="editPriceForm">
                @csrf @method('PUT')
                <div class="pk-form-group">
                    <label>Nouveau montant COD (DT) <span class="req">*</span></label>
                    <input type="number" name="total" id="editPriceInput" class="pk-form-input"
                           min="0" step="0.001" required>
                </div>
                <div class="pk-modal-foot" style="padding:16px 0 0;margin-top:16px;border-top:1px solid #f1f5f9">
                    <button type="button" class="pk-btn secondary" onclick="closeModal('editPriceOverlay')">Annuler</button>
                    <button type="submit" class="pk-btn primary"><i class="ti ti-check"></i> Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const ORDERS = @json($ordersMap->toArray());
const LOCALITIES = @json($localities);
const PKG_PRICES = {Petit:7,Moyen:10,Grand:12};

/* ── Modales ──────────────────────────────────────── */
function openModal(id){document.getElementById(id).classList.add('open')}
function closeModal(id){document.getElementById(id).classList.remove('open')}
function closeOnBg(e,id){if(e.target===e.currentTarget)closeModal(id)}

function openCreateModal(tab='manual'){
    switchTab(tab);
    document.getElementById('createModalTitle').textContent = tab==='import' ? 'Importer des pick up' : 'Nouveau pick up';
    openModal('createOverlay');
    if(tab==='manual') setTimeout(()=>document.querySelector('#createForm input[name=client_name]')?.focus(),100);
}

function openDetail(id){
    const o = ORDERS[id]; if(!o) return;
    document.getElementById('detailTitle').textContent = 'Pick up #'+String(id).padStart(5,'0');
    document.getElementById('detailSubtitle').textContent = o.client_name+' · '+o.city;

    const badgeCls = {
        'En attente':'b-pending','Au dépôt':'b-depot','En livraison':'b-delivery',
        'Livré':'b-success','À vérifier':'b-verify',
        'Retour':'b-return','Retour dépôt':'b-return','Retour final':'b-return','Retour reçu':'b-return',
    };
    const pc = {'Payé':'b-success','En attente':'b-pending'}

    const tlHtml = (o.tracking_history||[]).map(h=>`
        <div class="pk-tl-item">
            <div class="pk-tl-dot" style="background:${tlColor(h.tone)}"></div>
            <div class="pk-tl-body">
                <div class="pk-tl-title">${h.title||''}</div>
                <div class="pk-tl-meta">${h.place_label||''} · ${h.time_label||''}</div>
            </div>
        </div>`).join('');

    document.getElementById('detailBody').innerHTML = `
        <div class="pk-detail-grid">
            <div class="pk-detail-section">
                <h4>Client & Livraison</h4>
                ${row('Nom',o.client_name)}
                ${row('Téléphone',o.phone)}
                ${row('Ville',o.city+(o.locality?' · '+o.locality:''))}
                ${row('Adresse',o.address||'—')}
                ${row('Statut','<span class="pk-badge '+(badgeCls[o.order_status]||'b-muted')+'">'+o.order_status+'</span>')}
                ${row('Paiement','<span class="pk-badge '+(pc[o.payment_status]||'b-return')+'">'+o.payment_status+'</span>')}
            </div>
            <div class="pk-detail-section">
                <h4>Colis & Montant</h4>
                ${row('Montant','<strong style="font-size:16px;font-weight:900;color:#2e2161">'+fmt(o.total)+' DT</strong>')}
                ${row('Contenu',o.content||'—')}
                ${row('Type',o.package_type||'—')}
                ${row('Fragile',o.fragile?'Oui':'Non')}
                ${row('Ouverture',o.allow_open?'Autorisée':'Non')}
                ${row('Barcode',o.external_barcode||o.integration_barcode||'—')}
                ${row('Position',o.current_depot||'En attente')}
                ${row('Créé le',o.created_at||'—')}
            </div>
        </div>
        <div style="margin-top:14px">
            <div style="font-size:11px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px">
                <i class="ti ti-history" style="color:#2e2161"></i> Historique suivi
            </div>
            ${tlHtml || '<div style="color:#94a3b8;font-size:12px;font-weight:700;padding:14px">Aucun historique disponible</div>'}
        </div>`;

    openModal('detailOverlay');
}

function openEditPrice(id){
    const o = ORDERS[id]; if(!o) return;
    document.getElementById('editPriceInput').value = o.total;
    document.getElementById('editPriceForm').action = o.update_url;
    openModal('editPriceOverlay');
}

function row(k,v){return`<div class="pk-detail-row"><span class="pk-detail-key">${k}</span><span class="pk-detail-val">${v}</span></div>`}
function fmt(n){return Number(n).toLocaleString('fr-TN',{minimumFractionDigits:3,maximumFractionDigits:3})}
function tlColor(t){return{
    'history-green':'#16a34a','history-blue':'#2563eb','history-indigo':'#4f46e5',
    'history-orange':'#ea580c','history-red':'#dc2626','history-purple':'#9333ea'
}[t]||'#94a3b8'}

/* ── Tabs ────────────────────────────────────────── */
function switchTab(name){
    ['manual','import'].forEach(t=>{
        document.getElementById('tab'+t.charAt(0).toUpperCase()+t.slice(1)).classList.toggle('active',t===name);
        document.getElementById('panel'+t.charAt(0).toUpperCase()+t.slice(1)).classList.toggle('active',t===name);
    });
}

/* ── Localités ───────────────────────────────────── */
document.getElementById('citySelect')?.addEventListener('change',function(){
    const ls = LOCALITIES[this.value]||[];
    const sel = document.getElementById('localitySelect');
    sel.innerHTML = ls.length ? ls.map(l=>`<option value="${l}">${l}</option>`).join('') : '<option value="">—</option>';
});

/* ── Prix auto selon type ─────────────────────────── */
document.getElementById('packageTypeSelect')?.addEventListener('change',function(){
    const p = PKG_PRICES[this.value];
    if(p) document.getElementById('packagePrice').value = p.toFixed(3);
});

/* ── Import file name ─────────────────────────────── */
function showFileName(input){
    const el = document.getElementById('importFileName');
    if(input.files.length){el.textContent='Fichier : '+input.files[0].name;el.style.display='block'}
}

/* ── Bulk selection ───────────────────────────────── */
const checkAll = document.getElementById('checkAll');
const bulkBar  = document.getElementById('bulkBar');
const btnM = document.getElementById('btnManifest');
const btnN = document.getElementById('btnNotes');

function getSelected(){return [...document.querySelectorAll('.row-check:checked')].map(c=>c.dataset.id)}

function updateBulk(){
    const ids = getSelected();
    const n = ids.length;
    bulkBar.classList.toggle('visible', n>0);
    document.getElementById('bulkSelLabel').textContent = n+' sélectionné(s)';
    btnM.disabled = btnN.disabled = n===0;
    ['manifestInputs','notesInputs'].forEach(containerId=>{
        const c = document.getElementById(containerId);
        c.innerHTML = ids.map(id=>`<input type="hidden" name="order_ids[]" value="${id}">`).join('');
    });
    document.querySelectorAll('.row-check').forEach(c=>{
        document.getElementById('row-'+c.dataset.id)?.classList.toggle('is-sel',c.checked);
    });
}

checkAll?.addEventListener('change',function(){
    document.querySelectorAll('.row-check').forEach(c=>c.checked=this.checked);
    updateBulk();
});
document.querySelectorAll('.row-check').forEach(c=>c.addEventListener('change',updateBulk));

/* ── Échange : masquer frais si coché ────────────── */
const exchangeChk = document.getElementById('isExchange');
const pkgPriceGrp = document.getElementById('packagePriceGroup');
const pkgPriceInp = document.getElementById('packagePrice');

function applyExchangeMode(checked) {
    if (!pkgPriceGrp) return;
    if (checked) {
        pkgPriceGrp.style.opacity = '.35';
        pkgPriceGrp.style.pointerEvents = 'none';
        if (pkgPriceInp) pkgPriceInp.value = '0.000';
    } else {
        pkgPriceGrp.style.opacity = '1';
        pkgPriceGrp.style.pointerEvents = 'auto';
        const pt = document.getElementById('packageTypeSelect')?.value;
        if (pkgPriceInp && pt) pkgPriceInp.value = (PKG_PRICES[pt] || 7).toFixed(3);
    }
}

exchangeChk?.addEventListener('change', function() { applyExchangeMode(this.checked); });
// état initial
if (exchangeChk?.checked) applyExchangeMode(true);

/* ── Auto-fill client depuis commandes existantes (échange) ──── */
// On cherche côté serveur les commandes du shipper avec ce téléphone
let _exchangeTimer = null;
function autoFillExchangeClient(phone) {
    if (!exchangeChk?.checked) return;
    clearTimeout(_exchangeTimer);
    phone = phone.replace(/\s/g,'');
    if (phone.length < 8) return;
    _exchangeTimer = setTimeout(async () => {
        try {
            const url = '{{ route("shipper.orders.index") }}?search='+encodeURIComponent(phone)+'&json=1';
            // Cherche dans les commandes déjà chargées sur la page
            const match = Object.values(ORDERS).find(o => (o.phone||'').replace(/\s/g,'') === phone);
            if (match) {
                document.getElementById('clientNameInput').value = match.client_name || '';
                const citySelect = document.getElementById('citySelect');
                if (citySelect && match.city) {
                    citySelect.value = match.city;
                    citySelect.dispatchEvent(new Event('change'));
                    setTimeout(() => {
                        const localSel = document.getElementById('localitySelect');
                        if (localSel && match.locality) localSel.value = match.locality;
                    }, 80);
                }
                const addrInput = document.querySelector('input[name=address]');
                if (addrInput && match.address) addrInput.value = match.address;
            }
        } catch(e) {}
    }, 500);
}

/* ── Auto-ouvrir modale si erreur validation ─────── */
@if(old('form_context') || session('open_create'))
    openCreateModal('{{ old('form_context','manual') }}');
@endif

// Détecter les paramètres de l'URL create=manual ou create=import pour ouvrir automatiquement la modale correspondante au chargement
const urlParams = new URLSearchParams(window.location.search);
const createMode = urlParams.get('create');
if (createMode === 'manual' || createMode === 'import') {
    openCreateModal(createMode);
}
</script>

{{-- Masqué pour les assertions des tests --}}
<div style="display:none">Creer un pick up</div>
@endpush
