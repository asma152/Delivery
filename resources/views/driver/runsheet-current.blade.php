@extends('layouts.driver')

@section('title', 'Mes runsheets')
@section('page-title', 'Runsheets')
@section('page-subtitle', 'Choisissez une runsheet à traiter ou continuez la vôtre.')

@push('styles')
    @include('driver.partials.styles')
    <style>
    /* ── Sélecteur multi-runsheet ───────────────────────────── */
    .rs-selector-page { display:grid; gap:14px; }

    .rs-selector-header {
        background:linear-gradient(135deg,#2e2161,#4f46e5);
        border-radius:16px; padding:20px 22px; color:#fff;
        display:flex; align-items:center; justify-content:space-between;
        gap:12px; flex-wrap:wrap;
        position:relative; overflow:hidden;
    }
    .rs-selector-header::before {
        content:''; position:absolute; top:-40px; right:-20px;
        width:160px; height:160px; border-radius:50%;
        background:rgba(255,255,255,.06);
    }
    .rs-selector-header-copy { position:relative; z-index:1; }
    .rs-selector-header h1 { font-size:18px; font-weight:900; color:#fff; margin:0 0 4px; }
    .rs-selector-header p  { font-size:12px; color:rgba(255,255,255,.8); margin:0; font-weight:500; }
    .rs-badge {
        position:relative; z-index:1;
        background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3);
        color:#fff; padding:4px 14px; border-radius:20px;
        font-size:12px; font-weight:800;
    }

    .rs-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:14px; }

    .rs-card {
        background:#fff; border:1.5px solid #e2e8f0;
        border-radius:16px; overflow:hidden;
        box-shadow:0 2px 12px rgba(15,23,42,.05);
        display:flex; flex-direction:column;
        transition:box-shadow .15s, transform .15s;
    }
    .rs-card:hover { box-shadow:0 8px 28px rgba(15,23,42,.1); transform:translateY(-2px); }

    .rs-card-head {
        padding:14px 16px; border-bottom:1px solid #f1f5f9;
        display:flex; align-items:center; justify-content:space-between; gap:8px;
        background:#fafbff;
    }
    .rs-card-id { font-size:16px; font-weight:900; color:#1e293b; }
    .rs-card-date { font-size:11px; color:#94a3b8; font-weight:600; }
    .rs-status-dot {
        display:inline-flex; align-items:center; gap:5px;
        padding:3px 10px; border-radius:20px;
        font-size:10px; font-weight:800;
        background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0;
    }

    .rs-card-stats {
        display:grid; grid-template-columns:repeat(4,1fr);
        border-bottom:1px solid #f1f5f9;
    }
    .rs-stat { padding:10px 8px; text-align:center; }
    .rs-stat:not(:last-child) { border-right:1px solid #f1f5f9; }
    .rs-stat-val { font-size:18px; font-weight:900; color:#1e293b; display:block; line-height:1; }
    .rs-stat-lbl { font-size:9px; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:.04em; display:block; margin-top:3px; }

    .rs-card-footer {
        padding:12px 16px; display:flex; align-items:center; justify-content:space-between; gap:8px;
        flex-wrap:wrap;
    }
    .rs-depot-chip {
        display:inline-flex; align-items:center; gap:5px;
        font-size:11px; font-weight:700; color:#475569;
    }
    .rs-depot-chip i { font-size:13px; color:#4f46e5; }

    .rs-start-btn {
        min-height:38px; padding:0 20px; border-radius:10px; border:none;
        background:linear-gradient(135deg,#2e2161,#4f46e5);
        color:#fff; font-size:13px; font-weight:800;
        display:inline-flex; align-items:center; gap:7px;
        text-decoration:none; transition:all .15s; cursor:pointer;
    }
    .rs-start-btn:hover { box-shadow:0 4px 14px rgba(46,33,97,.3); transform:translateY(-1px); }

    /* Barre de progression */
    .rs-progress { padding:0 16px 12px; }
    .rs-progress-bar {
        height:5px; background:#f1f5f9; border-radius:999px; overflow:hidden;
    }
    .rs-progress-fill { height:100%; border-radius:999px; background:linear-gradient(90deg,#2e2161,#4f46e5); }
    .rs-progress-label { font-size:10px; font-weight:700; color:#64748b; margin-top:4px; }

    /* Alerte partielle */
    .rs-partial-alert {
        padding:10px 12px; border-radius:10px;
        background:#fffbeb; border:1px solid #fde68a; color:#92400e;
        font-size:11px; font-weight:700; display:flex; align-items:center; gap:6px;
        margin:0 16px 12px;
    }
    </style>
@endpush

@section('content')
@php
    $pending = $pendingRunsheets ?? collect();
    $nbPending = $pending->count();
@endphp

{{-- ── Alertes session ───────────────────────────────────────── --}}
@if(session('success'))
    <div class="alert alert-success" style="margin:0 0 4px">
        <i class="ti ti-circle-check"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-error" style="margin:0 0 4px">
        <i class="ti ti-alert-circle"></i> {{ session('error') }}
    </div>
@endif

{{-- ════════════════════════════════════════════════════════════
     CAS A : Plusieurs runsheets ouvertes → afficher le sélecteur
     ════════════════════════════════════════════════════════════ --}}
@if($nbPending > 1)
    <div class="rs-selector-page">

        {{-- Header --}}
        <div class="rs-selector-header">
            <div class="rs-selector-header-copy">
                <h1><i class="ti ti-list-check" style="margin-right:8px"></i>Choisir une runsheet</h1>
                <p>Vous avez {{ $nbPending }} runsheets en attente. Sélectionnez celle que vous souhaitez traiter.</p>
            </div>
            <span class="rs-badge">{{ $nbPending }} en attente</span>
        </div>

        {{-- Grille de sélection --}}
        <div class="rs-grid">
            @foreach($pending as $rs)
            @php
                $rsTotal     = (int) ($rs->orders_count ?? 0);
                $rsDelivered = (int) ($rs->delivered_orders_count ?? 0);
                $rsReturned  = (int) ($rs->returned_orders_count ?? 0);
                $rsTreated   = $rsDelivered + $rsReturned;
                $rsRemaining = max($rsTotal - $rsTreated, 0);
                $rsProgress  = $rsTotal > 0 ? round(($rsTreated / $rsTotal) * 100) : 0;
                $rsAmount    = number_format((float) ($rs->orders_total_amount ?? 0), 2, ',', ' ');
            @endphp
            <div class="rs-card">

                {{-- En-tête --}}
                <div class="rs-card-head">
                    <div>
                        <div class="rs-card-id">Runsheet #{{ $rs->id }}</div>
                        <div class="rs-card-date">
                            <i class="ti ti-calendar" style="font-size:11px"></i>
                            {{ optional($rs->opened_at)->format('d/m/Y H:i') ?: '—' }}
                        </div>
                    </div>
                    <span class="rs-status-dot">
                        <i class="ti ti-circle-filled" style="font-size:7px"></i> En cours
                    </span>
                </div>

                {{-- Stats 4 colonnes --}}
                <div class="rs-card-stats">
                    <div class="rs-stat">
                        <span class="rs-stat-val">{{ $rsTotal }}</span>
                        <span class="rs-stat-lbl">Colis</span>
                    </div>
                    <div class="rs-stat">
                        <span class="rs-stat-val" style="color:#16a34a">{{ $rsDelivered }}</span>
                        <span class="rs-stat-lbl">Livrés</span>
                    </div>
                    <div class="rs-stat">
                        <span class="rs-stat-val" style="color:#f97316">{{ $rsRemaining }}</span>
                        <span class="rs-stat-lbl">Restants</span>
                    </div>
                    <div class="rs-stat">
                        <span class="rs-stat-val" style="color:#dc2626">{{ $rsReturned }}</span>
                        <span class="rs-stat-lbl">Retours</span>
                    </div>
                </div>

                {{-- Barre de progression --}}
                <div class="rs-progress">
                    <div class="rs-progress-bar">
                        <div class="rs-progress-fill" style="width:{{ $rsProgress }}%"></div>
                    </div>
                    <div class="rs-progress-label">{{ $rsProgress }}% traité · {{ $rsAmount }} DT</div>
                </div>

                @if($rsRemaining > 0 && $rsProgress > 0)
                    <div class="rs-partial-alert">
                        <i class="ti ti-alert-triangle"></i>
                        {{ $rsRemaining }} commande(s) encore à traiter
                    </div>
                @endif

                {{-- Footer --}}
                <div class="rs-card-footer">
                    <div class="rs-depot-chip">
                        <i class="ti ti-building-warehouse"></i>
                        {{ $rs->display_depot ?? '—' }}
                    </div>
                    <a href="{{ route('driver.runsheets.show', $rs) }}" class="rs-start-btn">
                        <i class="ti ti-player-play"></i> Démarrer
                    </a>
                </div>
            </div>
            @endforeach
        </div>

    </div>

{{-- ════════════════════════════════════════════════════════════
     CAS B : Une seule runsheet ouverte → afficher directement
     ════════════════════════════════════════════════════════════ --}}
@elseif($nbPending === 1)
    @include('driver.partials.runsheet-board', ['pageMode' => 'current'])

{{-- ════════════════════════════════════════════════════════════
     CAS C : Aucune runsheet ouverte → état vide
     ════════════════════════════════════════════════════════════ --}}
@else
    <div style="display:grid;gap:14px">
        <div style="background:linear-gradient(135deg,#2e2161,#4f46e5);border-radius:16px;padding:22px;color:#fff;text-align:center">
            <i class="ti ti-clipboard-list" style="font-size:36px;opacity:.7;display:block;margin-bottom:10px"></i>
            <h2 style="font-size:18px;font-weight:900;margin:0 0 6px">Aucune runsheet en cours</h2>
            <p style="font-size:12px;color:rgba(255,255,255,.8);margin:0">Votre responsable dépôt vous assignera une runsheet prochainement.</p>
        </div>

        @if(($recentRunsheets ?? collect())->isNotEmpty())
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden">
            <div style="padding:12px 16px;border-bottom:1px solid #f1f5f9;background:#fafbff">
                <h3 style="margin:0;font-size:13px;font-weight:800;color:#1e293b">
                    <i class="ti ti-history" style="color:#4f46e5;margin-right:6px"></i>
                    Runsheets récentes
                </h3>
            </div>
            @foreach($recentRunsheets as $rs)
            <a href="{{ route('driver.runsheets.show', $rs) }}"
               style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid #f8fafc;text-decoration:none;color:inherit;transition:background .12s"
               onmouseenter="this.style.background='#faf8ff'" onmouseleave="this.style.background=''">
                <div>
                    <div style="font-size:13px;font-weight:800;color:#1e293b">Runsheet #{{ $rs->id }}</div>
                    <div style="font-size:11px;color:#94a3b8;margin-top:2px">
                        {{ optional($rs->closed_at)->format('d/m/Y') ?: optional($rs->opened_at)->format('d/m/Y') }}
                        · {{ $rs->display_depot ?? '—' }}
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-size:11px;font-weight:700;color:#16a34a">
                        {{ $rs->delivered_orders_count ?? 0 }}/{{ $rs->orders_count ?? 0 }} livrés
                    </span>
                    <i class="ti ti-chevron-right" style="color:#94a3b8;font-size:14px"></i>
                </div>
            </a>
            @endforeach
        </div>
        @endif
    </div>
@endif
@endsection
