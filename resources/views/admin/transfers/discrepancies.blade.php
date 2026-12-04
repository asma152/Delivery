@extends($layoutName)
@section('title', 'Écarts & Colis perdus')
@section('page-title', 'Écarts & Colis perdus')
@section('page-subtitle', 'Investigation des colis manquants et erreurs de scan')
@section('content')
@include('admin.transfers._style')

@php
    $typeLabel = fn($v) => match((string)$v) {
        'missing' => 'Manquant', 'wrong_lot' => 'Mauvais lot',
        'found' => 'Retrouvé', 'scan_error' => 'Erreur scan', default => $v
    };
    $typeClass = fn($v) => match((string)$v) {
        'missing' => 'err', 'wrong_lot' => 'warn', 'found' => 'ok', 'scan_error' => 'warn', default => 'gray'
    };
    $statusLabel = fn($v) => match((string)$v) {
        'investigating' => '🔍 Investigation', 'corrected' => '✅ Corrigé',
        'found' => '✅ Retrouvé', 'closed' => '✓ Clôturé', default => $v
    };
    $statusClass = fn($v) => match((string)$v) {
        'investigating' => 'warn', 'corrected' => 'ok', 'found' => 'ok', 'closed' => 'gray', default => 'gray'
    };
@endphp

<div class="tf-page">

    {{-- FLASH --}}
    @if(session('success'))
        <div class="tf-alert ok"><i class="ti ti-circle-check"></i> {{ session('success') }}</div>
    @endif

    {{-- HEADER --}}
    <div class="tf-header">
        <div class="tf-header-title">
            <h2>Écarts & Colis perdus</h2>
            <p>Suivi des anomalies détectées lors des déchargements</p>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="tf-stats">
        <div class="tf-stat err">
            <div class="tf-stat-icon"><i class="ti ti-package-off"></i></div>
            <div class="tf-stat-val">{{ number_format((int)$discrepancyStats['missing']) }}</div>
            <div class="tf-stat-label">Colis manquants</div>
            <div class="tf-stat-sub">Chargés, non reçus</div>
        </div>
        <div class="tf-stat warn">
            <div class="tf-stat-icon"><i class="ti ti-alert-triangle"></i></div>
            <div class="tf-stat-val">{{ number_format((int)$discrepancyStats['scan_errors']) }}</div>
            <div class="tf-stat-label">Erreurs de scan</div>
            <div class="tf-stat-sub">Mauvais lot / scan raté</div>
        </div>
        <div class="tf-stat ok">
            <div class="tf-stat-icon"><i class="ti ti-package-check"></i></div>
            <div class="tf-stat-val">{{ number_format((int)$discrepancyStats['found']) }}</div>
            <div class="tf-stat-label">Retrouvés</div>
            <div class="tf-stat-sub">Cas résolus</div>
        </div>
        <div class="tf-stat warn">
            <div class="tf-stat-icon"><i class="ti ti-search"></i></div>
            <div class="tf-stat-val">{{ number_format((int)$discrepancyStats['investigating']) }}</div>
            <div class="tf-stat-label">En investigation</div>
            <div class="tf-stat-sub">À traiter</div>
        </div>
    </div>

    {{-- FILTRES --}}
    <div class="tf-card">
        <div class="tf-card-body">
            <form class="tf-inline" method="GET" action="{{ route('admin.transfers.discrepancies.index') }}">
                <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">
                <input class="tf-field" style="flex:1;min-width:200px" name="q" value="{{ $filters['q'] }}" placeholder="Commande, voyage, chauffeur...">
                <select class="tf-select" style="width:160px" name="type">
                    <option value="">Tous types</option>
                    @foreach($discrepancyTypeOptions as $k => $v)
                        <option value="{{ $k }}" @selected($filters['type']===$k)>{{ $v }}</option>
                    @endforeach
                </select>
                <select class="tf-select" style="width:160px" name="status">
                    <option value="">Tous statuts</option>
                    @foreach($investigationStatusOptions as $k => $v)
                        <option value="{{ $k }}" @selected($filters['status']===$k)>{{ $v }}</option>
                    @endforeach
                </select>
                <button class="tf-btn primary" type="submit"><i class="ti ti-search"></i> Filtrer</button>
                <a class="tf-btn" href="{{ route('admin.transfers.discrepancies.index', ['depot_id' => $selectedDepot?->id]) }}"><i class="ti ti-x"></i></a>
            </form>
        </div>
    </div>

    {{-- TABLEAU --}}
    <div class="tf-card">
        <div class="tf-table-wrap">
            <table class="tf-table">
                <thead>
                    <tr>
                        <th>Commande</th>
                        <th>Type écart</th>
                        <th>Voyage</th>
                        <th>Chauffeur</th>
                        <th>Dernière position</th>
                        <th>Détecté le</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($discrepancies as $d)
                    <tr>
                        <td>
                            @if($d->order)
                                <span class="tf-ref">#CMD-{{ str_pad($d->order->id, 4, '0', STR_PAD_LEFT) }}</span>
                                <div style="font-size:11px;color:#64748b;margin-top:2px">{{ $d->order->client_name }}</div>
                            @else
                                <span style="color:#94a3b8">—</span>
                            @endif
                        </td>
                        <td><span class="tf-badge {{ $typeClass($d->discrepancy_type) }}">{{ $typeLabel($d->discrepancy_type) }}</span></td>
                        <td><span class="tf-ref" style="font-size:12px">{{ $d->voyage_number ?: $d->loading?->number ?: '—' }}</span></td>
                        <td style="font-size:12px;color:#64748b">{{ $d->driver_name ?: $d->loading?->driver_name ?: '—' }}</td>
                        <td style="font-size:12px;color:#475569;max-width:160px">{{ $d->last_position ?: '—' }}</td>
                        <td style="font-size:11px;color:#64748b;white-space:nowrap">{{ optional($d->detected_at)->format('d/m/Y H:i') }}</td>
                        <td><span class="tf-badge {{ $statusClass($d->investigation_status) }}">{{ $statusLabel($d->investigation_status) }}</span></td>
                        <td>
                            @if(!in_array($d->investigation_status, ['closed', 'corrected', 'found']))
                                <form method="POST" action="{{ route('admin.transfers.discrepancies.status', $d->id) }}" style="display:flex;gap:4px">
                                    @csrf
                                    <select class="tf-select" name="investigation_status" style="min-height:30px;font-size:11px;max-width:120px">
                                        @foreach($investigationStatusOptions as $k => $v)
                                            <option value="{{ $k }}" @selected($d->investigation_status === $k)>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                    <button class="tf-btn sm primary" type="submit">OK</button>
                                </form>
                            @else
                                <span style="font-size:11px;color:#94a3b8">Clôturé</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="tf-table-empty">
                        <i class="ti ti-circle-check" style="font-size:28px;display:block;margin-bottom:8px;color:var(--t-ok)"></i>
                        Aucun écart détecté — Tous les transferts sont conformes !
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="tf-pagination">{{ $discrepancies->links() }}</div>
    </div>
</div>
@endsection
