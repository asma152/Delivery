@extends('layouts.magasinier')

@section('title', 'Scan Réception Dépôt')
@section('page-title', 'Scan Réception Dépôt')
@section('page-subtitle', 'Scanner les colis arrivés dans ce dépôt')

@push('styles')
<style>
/* ─── Scan dépôt ─────────────────────────────────────────── */
.scan-hero{
    background:linear-gradient(135deg,#0f766e 0%,#0d9488 60%,#14b8a6 100%);
    border-radius:20px;
    padding:32px 28px 28px;
    color:#fff;
    display:grid;
    grid-template-columns:1fr auto;
    align-items:start;
    gap:24px;
}
.scan-hero-title{font-size:22px;font-weight:900;margin:0 0 4px}
.scan-hero-sub{font-size:13px;opacity:.8;margin:0}
.scan-hero-badge{
    background:rgba(255,255,255,.18);
    border:1px solid rgba(255,255,255,.25);
    border-radius:14px;
    padding:10px 18px;
    text-align:center;
    white-space:nowrap;
}
.scan-hero-badge strong{display:block;font-size:20px;font-weight:900;line-height:1}
.scan-hero-badge span{font-size:10px;opacity:.75;text-transform:uppercase;letter-spacing:.07em}

.scan-form-card{
    background:#fff;
    border-radius:18px;
    box-shadow:0 2px 16px rgba(0,0,0,.07);
    overflow:hidden;
}
.scan-form-head{
    padding:18px 24px 14px;
    border-bottom:1px solid #f1f5f9;
    display:flex;
    align-items:center;
    gap:10px;
}
.scan-form-head i{font-size:22px;color:#0f766e}
.scan-form-head h2{font-size:16px;font-weight:800;color:#1e293b;margin:0}
.scan-form-body{padding:24px}

.scan-input-wrap{position:relative}
.scan-input{
    width:100%;
    height:60px;
    padding:0 56px 0 20px;
    border:2px solid #e2e8f0;
    border-radius:14px;
    font-size:18px;
    font-weight:700;
    color:#1e293b;
    background:#f8fafc;
    transition:border-color .2s,background .2s;
    font-family:inherit;
    letter-spacing:.04em;
    box-sizing:border-box;
}
.scan-input:focus{
    outline:none;
    border-color:#0d9488;
    background:#fff;
    box-shadow:0 0 0 4px rgba(13,148,136,.12);
}
.scan-input-icon{
    position:absolute;
    right:18px;
    top:50%;
    transform:translateY(-50%);
    font-size:22px;
    color:#94a3b8;
    pointer-events:none;
}
.scan-submit{
    margin-top:14px;
    width:100%;
    height:52px;
    border-radius:13px;
    border:none;
    background:linear-gradient(135deg,#0f766e,#0d9488);
    color:#fff;
    font-size:15px;
    font-weight:800;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    transition:opacity .18s,transform .12s;
    font-family:inherit;
}
.scan-submit:hover{opacity:.9;transform:translateY(-1px)}
.scan-submit:active{transform:translateY(0)}

/* ─── Tableau scans ────────────────────────────────────────── */
.scans-card{
    background:#fff;
    border-radius:18px;
    box-shadow:0 2px 16px rgba(0,0,0,.07);
    overflow:hidden;
}
.scans-head{
    padding:16px 24px;
    border-bottom:1px solid #f1f5f9;
    display:flex;
    align-items:center;
    justify-content:space-between;
}
.scans-head h2{font-size:15px;font-weight:800;color:#1e293b;margin:0}
.scans-count{
    background:#0d9488;
    color:#fff;
    border-radius:8px;
    padding:2px 10px;
    font-size:12px;
    font-weight:800;
}
.scans-table-wrap{overflow-x:auto}
.scans-table{width:100%;border-collapse:collapse;font-size:13px}
.scans-table th{
    padding:10px 16px;
    text-align:left;
    font-size:10px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.07em;
    color:#94a3b8;
    background:#f8fafc;
    border-bottom:1px solid #f1f5f9;
    white-space:nowrap;
}
.scans-table td{
    padding:12px 16px;
    border-bottom:1px solid #f8fafc;
    color:#334155;
    vertical-align:middle;
}
.scans-table tr:last-child td{border-bottom:none}
.scans-table tr:hover td{background:#f8fafc}
.badge-depot{
    display:inline-flex;
    align-items:center;
    gap:4px;
    background:#d1fae5;
    color:#065f46;
    border-radius:6px;
    padding:2px 8px;
    font-size:11px;
    font-weight:800;
}
.scan-ref{font-weight:800;color:#0f766e}
.scan-time{color:#94a3b8;font-size:11px}
.empty-state{
    padding:48px 24px;
    text-align:center;
    color:#94a3b8;
}
.empty-state i{font-size:48px;display:block;margin-bottom:12px;opacity:.4}
.empty-state p{font-size:14px;font-weight:600;margin:0}

/* ─── Flash messages ────────────────────────────────────────── */
.flash-ok,.flash-err{
    padding:14px 18px;
    border-radius:13px;
    font-size:13px;
    font-weight:800;
    display:flex;
    align-items:center;
    gap:10px;
}
.flash-ok{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46}
.flash-err{background:#fee2e2;border:1px solid #fca5a5;color:#7f1d1d}

@media(max-width:600px){
    .scan-hero{grid-template-columns:1fr;gap:12px;padding:20px 16px 16px}
    .scan-hero-title{font-size:17px}
    .scan-input{font-size:16px!important;height:52px;padding:0 48px 0 14px}
    .scan-submit{height:48px;font-size:14px}
    .scan-form-body{padding:16px}
    .scan-form-card{border-radius:14px}
    .scans-card{border-radius:14px}
    .scans-count{font-size:11px}
}
@media(max-width:400px){
    .scan-hero-title{font-size:15px}
    .scan-hero-sub{font-size:11px}
    .scans-head h2{font-size:13px}
}
</style>
@endpush

@section('content')
@php
    $depotName  = $selectedDepot?->name ?? 'Dépôt non assigné';
    $todayCount = $recentScans->count();
@endphp

{{-- ── Bandeau dépôt ──────────────────────────────────────────────────── --}}
<div class="scan-hero">
    <div>
        <p class="scan-hero-title"><i class="ti ti-package-import"></i> Réception colis au dépôt</p>
        <p class="scan-hero-sub">{{ $depotName }} — Scannez chaque colis arrivant physiquement dans ce dépôt</p>
    </div>
    <div class="scan-hero-badge">
        <strong>{{ $todayCount }}</strong>
        <span>scans aujourd'hui</span>
    </div>
</div>

@if(! $selectedDepot)
    <div class="flash-err">
        <i class="ti ti-alert-circle"></i>
        Aucun dépôt n'est assigné à votre compte. Contactez un administrateur.
    </div>
@else

{{-- ── Flash messages ────────────────────────────────────────────────── --}}
@if(session('success'))
    <div class="flash-ok"><i class="ti ti-circle-check"></i>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="flash-err"><i class="ti ti-alert-circle"></i>{{ session('error') }}</div>
@endif

{{-- ── Formulaire scan ───────────────────────────────────────────────── --}}
<div class="scan-form-card">
    <div class="scan-form-head">
        <i class="ti ti-barcode"></i>
        <h2>Scanner un colis</h2>
    </div>
    <div class="scan-form-body">
        <form method="POST" action="{{ route('magasinier.scan-depot.scan') }}" id="scanForm" autocomplete="off">
            @csrf
            <div class="scan-input-wrap" data-izo-scan-wrap style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <div style="flex:1;position:relative;min-width:0">
                    <input
                        type="text"
                        name="scan_value"
                        id="scanInput"
                        class="scan-input"
                        placeholder="Code-barres, référence ou N° commande..."
                        autofocus
                        data-izo-scan
                        data-izo-scan-autosubmit="true"
                        data-izo-scan-refocus="true"
                        value="{{ session('success') ? '' : old('scan_value') }}"
                        style="width:100%"
                    >
                    <i class="ti ti-scan scan-input-icon"></i>
                </div>
                {{-- Bouton caméra injecté automatiquement par IzoScan --}}
            </div>
            <div id="scanFbMag"></div>
            <button type="submit" class="scan-submit">
                <i class="ti ti-package-import"></i>
                Valider la réception
            </button>
        </form>
    </div>
</div>

{{-- ── Historique du jour ────────────────────────────────────────────── --}}
<div class="scans-card">
    <div class="scans-head">
        <h2><i class="ti ti-history" style="color:#0d9488"></i> Scans d'aujourd'hui</h2>
        <span class="scans-count">{{ $todayCount }}</span>
    </div>

    @if($recentScans->isEmpty())
        <div class="empty-state">
            <i class="ti ti-package-off"></i>
            <p>Aucun colis scanné aujourd'hui dans ce dépôt</p>
        </div>
    @else
        <div class="scans-table-wrap">
            <table class="scans-table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Client</th>
                        <th>Statut</th>
                        <th>Heure</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentScans as $scan)
                        @php $order = $scan->order; @endphp
                        <tr>
                            <td>
                                <span class="scan-ref">
                                    #CMD-{{ str_pad($scan->order_id, 4, '0', STR_PAD_LEFT) }}
                                </span>
                                @if($order?->external_barcode)
                                    <br><span style="font-size:11px;color:#94a3b8">{{ $order->external_barcode }}</span>
                                @endif
                            </td>
                            <td>
                                {{ $order?->client_name ?? '—' }}
                                @if($order?->city)
                                    <br><span style="font-size:11px;color:#94a3b8">{{ $order->city }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge-depot">
                                    <i class="ti ti-circle-check"></i>
                                    Au dépôt
                                </span>
                            </td>
                            <td class="scan-time">
                                {{ $scan->created_at->format('H:i') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endif {{-- fin si depot existe --}}

@include('admin.transfers._scan_sounds')
@endsection

{{-- Focus, Enter et caméra mobile gérés par IzoScan (shared.scan-engine) --}}
