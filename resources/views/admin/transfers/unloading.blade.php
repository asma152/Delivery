@extends($layoutName)
@section('title', 'Déchargement camion')
@section('page-title', 'Déchargement camion')
@section('page-subtitle', 'Scannez les QR/codes-barres des manifestes à la réception')
@section('content')
@include('admin.transfers._style')

@php
    $loadedVal = (int)($selectedLoadingMetrics['loaded'] ?? 0);
    $unloadedVal = (int)($selectedLoadingMetrics['unloaded'] ?? 0);
    $missingVal = (int)($selectedLoadingMetrics['missing'] ?? 0);
@endphp

<div class="tf-page">
    @if(session('success'))<div class="tf-alert ok"><i class="ti ti-circle-check"></i> {{ session('success') }}</div>@endif
    @if(session('error'))<div class="tf-alert err"><i class="ti ti-alert-circle"></i> {{ session('error') }}</div>@endif

    <div class="tf-header"><div class="tf-header-title"><h2>Déchargement camion</h2><p>Déchargez par scan du manifeste. Le scan colis est seulement optionnel en cas d'écart.</p></div></div>

    <div class="tf-card">
        <div class="tf-card-head"><h3>Sélectionner un CHG</h3></div>
        <div class="tf-card-body">
            <form class="tf-inline" method="GET" action="{{ route('admin.transfers.unloading.index') }}">
                <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">
                <select class="tf-select" name="loading_id" style="flex:1;max-width:560px">
                    @forelse($loadings as $opt)
                        <option value="{{ $opt->id }}" @selected((int)request('loading_id', $selectedLoading?->id) === (int)$opt->id)>
                            {{ $opt->number }} — {{ $opt->sourceDepot?->name ?? 'Dépôt' }} → {{ $opt->destination_name }} · {{ $opt->manifests_count ?? 0 }} MNF
                        </option>
                    @empty
                        <option value="">Aucun chargement disponible</option>
                    @endforelse
                </select>
                <button class="tf-btn primary" type="submit"><i class="ti ti-eye"></i> Ouvrir</button>
            </form>
        </div>
    </div>

    @if($selectedLoading)
        <div class="tf-stats">
            <div class="tf-stat hub"><div class="tf-stat-val">{{ $loadedVal }}</div><div class="tf-stat-label">Manifestes chargés</div></div>
            <div class="tf-stat ok"><div class="tf-stat-val">{{ $unloadedVal }}</div><div class="tf-stat-label">Manifestes déchargés</div></div>
            <div class="tf-stat err"><div class="tf-stat-val">{{ $missingVal }}</div><div class="tf-stat-label">Manifestes manquants</div></div>
        </div>

        <div class="tf-card">
            <div class="tf-card-head"><h3>Scanner manifeste à décharger — {{ $selectedLoading->number }}</h3></div>
            <div class="tf-card-body">
                <form method="POST" action="{{ route('admin.transfers.unloading.scan', $selectedLoading->id) }}" style="display:flex;gap:8px;flex-wrap:wrap" data-izo-scan-wrap>
                    @csrf
                    <input class="tf-field" name="scanned_value" placeholder="Scanner MNF-XXX" data-izo-scan data-izo-scan-autosubmit="true" autofocus style="flex:1;min-width:220px">
                    <button class="tf-btn success" type="submit"><i class="ti ti-qrcode"></i> Décharger</button>
                </form>

                <div style="margin-top:16px;display:grid;gap:8px">
                    @foreach($selectedLoading->manifests as $m)
                        <div style="display:flex;justify-content:space-between;align-items:center;border:1px solid #e5e7eb;border-radius:12px;padding:10px 12px">
                            <div><strong>{{ $m->number }}</strong><div style="font-size:12px;color:#64748b">{{ $m->full_route }}</div></div>
                            <span class="tf-badge {{ $m->pivot?->status === 'unloaded' ? 'ok' : 'warn' }}">{{ $m->pivot?->status === 'unloaded' ? 'Déchargé' : 'En camion' }}</span>
                        </div>
                    @endforeach
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px">
                    <form method="POST" action="{{ route('admin.transfers.unloading.confirm-all', $selectedLoading->id) }}">@csrf<button class="tf-btn" type="submit"><i class="ti ti-checks"></i> Confirmer tous</button></form>
                    <form method="POST" action="{{ route('admin.transfers.unloading.finalize', $selectedLoading->id) }}">@csrf<button class="tf-btn primary" type="submit"><i class="ti ti-lock"></i> Clôturer déchargement</button></form>
                </div>
            </div>
        </div>
    @endif
</div>

@include('admin.transfers._scan_sounds')
@endsection
