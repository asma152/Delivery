@extends($layoutName)
@section('title', 'Historique transfert')
@section('page-title', 'Historique transfert')
@section('page-subtitle', 'Tous les voyages inter-dépôts — chargements et déchargements')
@section('content')
@include('admin.transfers._style')

<div class="tf-page">

    <div class="tf-header">
        <div class="tf-header-title">
            <h2>Historique transfert</h2>
            <p>Tous les voyages clôturés avec bilan conformité</p>
        </div>
    </div>

    <div class="tf-card">
        <div class="tf-card-body">
            <form class="tf-inline" method="GET" action="{{ route('admin.transfers.history.index') }}">
                <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">
                <input class="tf-field" style="flex:1;min-width:200px" name="q" value="{{ $filters['q'] }}" placeholder="N° voyage, chauffeur, camion, destination...">
                <button class="tf-btn primary" type="submit"><i class="ti ti-search"></i> Rechercher</button>
                <a class="tf-btn" href="{{ route('admin.transfers.history.index', ['depot_id' => $selectedDepot?->id]) }}"><i class="ti ti-x"></i> Reset</a>
            </form>
        </div>
    </div>

    <div class="tf-card">
        <div class="tf-table-wrap">
            <table class="tf-table">
                <thead>
                    <tr>
                        <th>Voyage</th>
                        <th>Trajet</th>
                        <th>Chauffeur</th>
                        <th>Camion</th>
                        <th>Chargés</th>
                        <th>Reçus</th>
                        <th>Écart</th>
                        <th>Conformité</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($voyages as $v)
                    @php
                        $delta = (int)$v->total_loaded - (int)$v->total_unloaded;
                        $rate = $v->total_loaded > 0 ? round($v->total_unloaded / $v->total_loaded * 100, 1) : 100;
                    @endphp
                    <tr>
                        <td><span class="tf-ref">#{{ $v->number }}</span></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:5px;font-size:13px;font-weight:600">
                                <span>{{ $v->sourceDepot?->name ?? 'Hub' }}</span>
                                <i class="ti ti-arrow-right" style="color:#94a3b8;font-size:12px"></i>
                                <span style="color:var(--t-hub);font-weight:700">{{ $v->destination_name }}</span>
                            </div>
                        </td>
                        <td>{{ $v->driver_name ?: '—' }}</td>
                        <td style="font-family:monospace;font-size:12px;color:#64748b">{{ $v->truck_registration }}</td>
                        <td><span class="tf-badge hub">{{ (int)$v->total_loaded }}</span></td>
                        <td><span class="tf-badge ok">{{ (int)$v->total_unloaded }}</span></td>
                        <td>
                            @if($delta === 0)
                                <span class="tf-badge ok"><i class="ti ti-check"></i> 0</span>
                            @else
                                <span class="tf-badge err"><i class="ti ti-alert-triangle"></i> -{{ $delta }}</span>
                            @endif
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;min-width:100px">
                                <div style="flex:1;height:6px;border-radius:999px;background:#e2e8f0;overflow:hidden">
                                    <div style="height:100%;border-radius:999px;width:{{ $rate }}%;background:{{ $rate >= 100 ? 'var(--t-ok)' : ($rate >= 90 ? 'var(--t-warn)' : 'var(--t-err)') }}"></div>
                                </div>
                                <span style="font-size:11px;font-weight:700;white-space:nowrap;color:{{ $rate >= 100 ? 'var(--t-ok)' : ($rate >= 90 ? 'var(--t-warn)' : 'var(--t-err)') }}">{{ $rate }}%</span>
                            </div>
                        </td>
                        <td style="white-space:nowrap;color:#64748b;font-size:12px">{{ optional($v->departure_date)->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="tf-table-empty"><i class="ti ti-history" style="font-size:24px;display:block;margin-bottom:6px"></i>Aucun voyage dans l'historique.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="tf-pagination">{{ $voyages->links() }}</div>
    </div>
</div>
@endsection
