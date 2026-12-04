@extends($layoutName)
@section('title','Runsheet Transfert')
@section('page-title','Runsheet Transfert')
@section('page-subtitle','Recap des dechargements clotures — vert = conforme, rouge = ecart detecte')
@section('content')
@include('admin.transfers._style')
<style>
.rs-card{background:#fff;border:1.5px solid #e2e8f0;border-radius:14px;padding:18px 20px;display:flex;align-items:center;justify-content:space-between;gap:14px;transition:box-shadow .15s}
.rs-card:hover{box-shadow:0 6px 24px rgba(15,23,42,.08)}
.rs-card.clean{border-left:5px solid #22a574;background:linear-gradient(90deg,#f0fdf4,#fff 60%)}
.rs-card.anomaly{border-left:5px solid #e6532e;background:linear-gradient(90deg,#fff7f5,#fff 60%)}
.rs-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border-radius:999px;font-size:11px;font-weight:900}
.rs-badge.ok{background:#dff5eb;color:#0b5c3e;border:1px solid #bbf7d0}
.rs-badge.ko{background:#ffe7df;color:#9c2a12;border:1px solid #fecdd3}
.rs-main{flex:1;min-width:0}
.rs-number{font-size:15px;font-weight:900;color:#1e1545;margin:0}
.rs-meta{margin:3px 0 0;color:#6b7280;font-size:12px;font-weight:600}
.rs-stat-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
.rs-stat{background:#f1f5f9;border-radius:8px;padding:4px 10px;font-size:11px;font-weight:800;color:#334155}
.rs-stat.red{background:#ffe7df;color:#9c2a12}
.rs-actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.rs-empty{text-align:center;padding:40px;color:#9ca3af;font-size:14px;font-weight:700}
</style>

<div class="tf-page tf-shell" style="max-width:1100px">
    <div class="tf-top">
        <div class="tf-title">
            <h2>Runsheet Transfert</h2>
            <p>Etat de chaque dechargement — conformite en temps reel</p>
        </div>
    </div>

    <div class="tf-card"><div class="tf-card-body">
        <div class="tf-grid stats">
            @php
                $allRs = $runsheets->getCollection();
                $cleanCount = $allRs->filter(fn($r) => $r->is_clean)->count();
                $anomalyCount = $allRs->filter(fn($r) => !$r->is_clean)->count();
                $totalMissing = $allRs->sum('missing_count');
            @endphp
            <div class="tf-stat"><small>Runsheets clotures</small><strong>{{ $runsheets->total() }}</strong></div>
            <div class="tf-stat"><small>Conformes (100%)</small><strong class="green">{{ $cleanCount }}</strong></div>
            <div class="tf-stat"><small>Avec ecarts</small><strong class="red">{{ $anomalyCount }}</strong></div>
            <div class="tf-stat"><small>Colis manquants (total)</small><strong class="red">{{ $totalMissing }}</strong></div>
        </div>
    </div></div>

    @if($runsheets->isEmpty())
        <div class="tf-card"><div class="rs-empty"><i class="ti ti-clipboard-off" style="font-size:32px;display:block;margin-bottom:8px"></i>Aucun dechargement cloture pour ce depot.</div></div>
    @else
        <div style="display:grid;gap:10px">
        @foreach($runsheets as $rs)
            <div class="rs-card {{ $rs->is_clean ? 'clean' : 'anomaly' }}">
                <div class="rs-main">
                    <p class="rs-number">
                        {{ $rs->is_clean ? '✅' : '🔴' }}
                        {{ $rs->number }}
                        <span style="font-size:13px;font-weight:600;color:#6b7280;margin-left:6px">→ {{ $rs->destination_name }}</span>
                    </p>
                    <p class="rs-meta">
                        {{ $rs->sourceDepot?->name ?? 'Depot depart' }}
                        @if($rs->driver_name)· Chauffeur: {{ $rs->driver_name }}@endif
                        @if($rs->truck_registration)· Camion: {{ $rs->truck_registration }}@endif
                        @if($rs->closed_at)· Cloture le {{ $rs->closed_at->format('d/m/Y H:i') }}@endif
                    </p>
                    <div class="rs-stat-row">
                        <span class="rs-stat">{{ $rs->total_loaded }} charges</span>
                        <span class="rs-stat">{{ $rs->total_unloaded }} decharges</span>
                        @if(!$rs->is_clean)
                            <span class="rs-stat red">{{ $rs->missing_count }} manquant(s)</span>
                        @endif
                        @php
                            $rate = $rs->total_loaded > 0 ? round($rs->total_unloaded / $rs->total_loaded * 100, 1) : 100;
                        @endphp
                        <span class="rs-stat {{ $rate < 100 ? 'red' : '' }}">{{ $rate }}% conformite</span>
                    </div>
                </div>
                <div class="rs-actions">
                    <span class="rs-badge {{ $rs->is_clean ? 'ok' : 'ko' }}">
                        <i class="ti ti-{{ $rs->is_clean ? 'circle-check' : 'alert-triangle' }}"></i>
                        {{ $rs->is_clean ? 'Conforme' : $rs->missing_count . ' ecart(s)' }}
                    </span>
                    @if(!$rs->is_clean)
                        <span style="font-size:11px;color:#e6532e;font-weight:700;padding:4px 8px;background:#fff5f5;border-radius:6px;border:1px solid #fecdd3">
                            <i class="ti ti-alert-triangle"></i> {{ $rs->missing_count }} écart(s) — vérifier en zone réception
                        </span>
                    @endif
                    <a class="tf-link-btn" href="{{ route('admin.transfers.unloading.index', ['depot_id' => $selectedDepot?->id, 'loading_id' => $rs->id]) }}" style="min-height:32px;font-size:11px;padding:0 10px">
                        <i class="ti ti-eye"></i> Detail
                    </a>
                </div>
            </div>
        @endforeach
        </div>
        <div class="tf-pagination">{{ $runsheets->links() }}</div>
    @endif
</div>
@endsection
