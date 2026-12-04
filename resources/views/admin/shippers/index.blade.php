@extends('layouts.admin')
@section('title', 'Expéditeurs')
@section('page-title', 'Expéditeurs')
@section('page-subtitle', 'Gestion des comptes expéditeurs — tarification, dépôts et statuts.')

@section('content')
<style>
/* ── Design tokens page ──────────────────────────────────────── */
:root{--sp:#2e2161;--sp2:#4f46e5;--sp3:#ede9fe}
.sp-page{display:grid;gap:16px}
.sp-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05);overflow:hidden}

/* ── Header ─────────────────────────────────────────────────── */
.sp-header{
    background:linear-gradient(135deg,#2e2161,#4f46e5);
    border-radius:16px;padding:22px 24px;color:#fff;
    display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;
    position:relative;overflow:hidden;
}
.sp-header::before{content:'';position:absolute;top:-50px;right:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06)}
.sp-header h2{font-size:20px;font-weight:900;margin:0 0 3px;position:relative;z-index:1}
.sp-header p{font-size:12px;opacity:.8;margin:0;font-weight:500;position:relative;z-index:1}
.sp-header-btns{display:flex;gap:8px;position:relative;z-index:1}
.sp-btn{
    min-height:40px;padding:0 16px;border-radius:10px;border:none;
    font-size:13px;font-weight:800;cursor:pointer;display:inline-flex;
    align-items:center;gap:7px;text-decoration:none;white-space:nowrap;transition:all .15s
}
.sp-btn.primary{background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.35);color:#fff}
.sp-btn.primary:hover{background:rgba(255,255,255,.3)}
.sp-btn.white{background:#fff;color:var(--sp2);border:none;box-shadow:0 4px 14px rgba(0,0,0,.15)}
.sp-btn.white:hover{background:#f5f3ff}
.sp-btn.ghost{background:#f8fafc;color:#334155;border:1px solid #e2e8f0}
.sp-btn.ghost:hover{background:#f0eeff;color:var(--sp2);border-color:#c4b5fd}
.sp-btn.danger-sm{background:#fef2f2;color:#dc2626;border:1px solid #fecaca;min-height:34px;padding:0 12px;font-size:12px}
.sp-btn.sm{min-height:34px;padding:0 12px;font-size:12px}

/* ── KPIs ────────────────────────────────────────────────────── */
.sp-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.sp-kpi{
    background:#fff;border:1px solid #e2e8f0;border-radius:14px;
    padding:16px 18px;box-shadow:0 2px 10px rgba(15,23,42,.04);
    position:relative;overflow:hidden;
}
.sp-kpi::after{
    content:'';position:absolute;right:-16px;bottom:-16px;
    width:70px;height:70px;border-radius:50%;background:var(--kc-soft);opacity:.6
}
.sp-kpi-icon{
    width:40px;height:40px;border-radius:12px;display:grid;place-items:center;
    font-size:20px;background:var(--kc-soft);color:var(--kc);z-index:1;position:relative;
}
.sp-kpi-val{font-size:26px;font-weight:900;color:var(--kc);line-height:1;margin-top:10px;position:relative;z-index:1}
.sp-kpi-label{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:3px;position:relative;z-index:1}
.kc-indigo{--kc:#6366f1;--kc-soft:#eef2ff}
.kc-green{--kc:#16a34a;--kc-soft:#f0fdf4}
.kc-amber{--kc:#d97706;--kc-soft:#fffbeb}
.kc-orange{--kc:#ea580c;--kc-soft:#fff7ed}
.kc-red{--kc:#dc2626;--kc-soft:#fef2f2}

/* ── Filtres ─────────────────────────────────────────────────── */
.sp-filters{padding:16px 20px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.sp-search-wrap{flex:1;min-width:200px;position:relative}
.sp-search-wrap i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:15px;pointer-events:none}
.sp-search-input{
    width:100%;min-height:42px;padding:0 12px 0 36px;border:1.5px solid #e2e8f0;
    border-radius:10px;font-size:13px;font-weight:600;color:#1e293b;
    background:#f8fafc;outline:none;transition:border .15s;box-sizing:border-box
}
.sp-search-input:focus{border-color:var(--sp2);background:#fff;box-shadow:0 0 0 3px rgba(79,70,229,.1)}
.sp-select{
    min-height:42px;padding:0 14px;border:1.5px solid #e2e8f0;border-radius:10px;
    font-size:13px;font-weight:700;color:#1e293b;background:#f8fafc;outline:none
}
.sp-select:focus{border-color:var(--sp2);background:#fff}
.sp-filter-btn{
    min-height:42px;padding:0 16px;border-radius:10px;border:none;
    background:var(--sp2);color:#fff;font-size:13px;font-weight:800;cursor:pointer;
    display:flex;align-items:center;gap:6px
}

/* ── Table ───────────────────────────────────────────────────── */
.sp-table-head{padding:14px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.sp-table-head h3{margin:0;font-size:14px;font-weight:800;color:#1e293b;display:flex;align-items:center;gap:7px}
.sp-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
.sp-table{width:100%;border-collapse:collapse;min-width:860px}
.sp-table th{
    padding:10px 14px;text-align:left;font-size:10px;font-weight:900;
    text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;
    background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap
}
.sp-table td{padding:13px 14px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.sp-table tr:last-child td{border-bottom:none}
.sp-table tr:hover td{background:#faf8ff}

/* ── Cellule expéditeur ──────────────────────────────────────── */
.sp-profile{display:flex;align-items:center;gap:10px}
.sp-avatar{
    width:36px;height:36px;border-radius:11px;background:var(--sp3);
    color:var(--sp2);font-size:13px;font-weight:900;display:grid;
    place-items:center;flex-shrink:0
}
.sp-name{font-size:13px;font-weight:800;color:#1e293b}
.sp-email{font-size:11px;color:#94a3b8;font-weight:600;margin-top:1px}
.sp-phone{font-size:10px;color:#94a3b8;font-weight:600}

/* ── Tarification ────────────────────────────────────────────── */
.sp-rate-list{display:grid;gap:4px}
.sp-rate-line{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:11px}
.sp-chip{
    display:inline-flex;align-items:center;gap:4px;padding:2px 8px;
    border-radius:6px;font-size:10px;font-weight:800
}
.sp-chip.ok{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.sp-chip.err{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.sp-chip.info{background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe}
.sp-chip.warn{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.sp-chip.gray{background:#f1f5f9;color:#475569;border:1px solid #cbd5e1}

/* ── Statut ──────────────────────────────────────────────────── */
.sp-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:8px;font-size:11px;font-weight:800}
.sp-status.active{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.sp-status.inactive{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.sp-status.suspended{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.sp-status.pending{background:#ede9fe;color:#4f46e5;border:1px solid #c4b5fd}

/* ── Actions ─────────────────────────────────────────────────── */
.sp-actions-col{display:flex;flex-direction:column;gap:6px}
.sp-action-row{display:flex;gap:5px;align-items:center}
.sp-icon-btn{
    width:32px;height:32px;border-radius:8px;border:1px solid #e2e8f0;
    background:#f8fafc;color:#475569;display:grid;place-items:center;
    font-size:14px;cursor:pointer;text-decoration:none;transition:all .15s
}
.sp-icon-btn:hover{background:var(--sp3);border-color:#c4b5fd;color:var(--sp2)}
.sp-icon-btn.danger:hover{background:#fef2f2;border-color:#fecaca;color:#dc2626}
.sp-status-form{display:flex;gap:5px;align-items:center}
.sp-status-select{
    height:32px;padding:0 10px;border:1px solid #e2e8f0;border-radius:8px;
    font-size:11px;font-weight:700;color:#1e293b;background:#f8fafc;outline:none
}

/* ── Dépôts ──────────────────────────────────────────────────── */
.sp-depots{display:flex;flex-wrap:wrap;gap:4px}

/* ── Footer ──────────────────────────────────────────────────── */
.sp-footer{padding:12px 20px;border-top:1px solid #f1f5f9;background:#fafbff;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.sp-count{font-size:12px;font-weight:700;color:#64748b}

/* ── Empty ───────────────────────────────────────────────────── */
.sp-empty{padding:48px 24px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.sp-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.3}

/* ── Responsive ─────────────────────────────────────────────── */
@media(max-width:900px){.sp-kpis{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){
    .sp-kpis{grid-template-columns:1fr 1fr}
    .sp-header{flex-direction:column;align-items:flex-start}
    .sp-filters{flex-direction:column}
    .sp-search-input,.sp-select{width:100%}
}
</style>

<div class="sp-page">

    {{-- HEADER ─────────────────────────────────────────────────────────── --}}
    <div class="sp-header">
        <div>
            <h2><i class="ti ti-building-store" style="margin-right:8px"></i>Expéditeurs</h2>
            <p>{{ number_format($stats['total'] ?? 0) }} comptes enregistrés — tarification, dépôts et statuts</p>
        </div>
        <div class="sp-header-btns">
            <a href="{{ route('admin.shippers.create') }}" class="sp-btn white">
                <i class="ti ti-plus"></i> Ajouter un expéditeur
            </a>
        </div>
    </div>

    {{-- KPIs ────────────────────────────────────────────────────────────── --}}
    <div class="sp-kpis">
        <div class="sp-kpi kc-indigo">
            <div class="sp-kpi-icon"><i class="ti ti-users"></i></div>
            <div class="sp-kpi-val">{{ number_format($stats['total'] ?? 0) }}</div>
            <div class="sp-kpi-label">Total comptes</div>
        </div>
        <div class="sp-kpi kc-green">
            <div class="sp-kpi-icon"><i class="ti ti-circle-check"></i></div>
            <div class="sp-kpi-val">{{ number_format($stats['active'] ?? 0) }}</div>
            <div class="sp-kpi-label">Actifs</div>
        </div>
        <div class="sp-kpi kc-amber">
            <div class="sp-kpi-icon"><i class="ti ti-clock-hour-4"></i></div>
            <div class="sp-kpi-val">{{ number_format($stats['pending'] ?? 0) }}</div>
            <div class="sp-kpi-label">En attente</div>
            @if(($stats['pending'] ?? 0) > 0)
                <a href="{{ route('commercial.requests') }}" style="font-size:11px;font-weight:800;color:#d97706;text-decoration:none;position:relative;z-index:1">Valider →</a>
            @endif
        </div>
        <div class="sp-kpi kc-orange">
            <div class="sp-kpi-icon"><i class="ti ti-circle-x"></i></div>
            <div class="sp-kpi-val">{{ number_format($stats['inactive'] ?? 0) }}</div>
            <div class="sp-kpi-label">Inactifs</div>
        </div>
        <div class="sp-kpi kc-red">
            <div class="sp-kpi-icon"><i class="ti ti-alert-octagon"></i></div>
            <div class="sp-kpi-val">{{ number_format($stats['suspended'] ?? 0) }}</div>
            <div class="sp-kpi-label">Suspendus</div>
        </div>
    </div>

    {{-- FILTRES ──────────────────────────────────────────────────────────── --}}
    <div class="sp-card">
        <form method="GET" action="{{ route('admin.shippers.index') }}" class="sp-filters">
            <div class="sp-search-wrap">
                <i class="ti ti-search"></i>
                <input type="text" name="search" class="sp-search-input"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Nom, email, téléphone, CIN, TVA, ville, dépôt...">
            </div>
            <select name="status" class="sp-select">
                <option value="">Tous les statuts</option>
                <option value="active"    @selected(($filters['status'] ?? '') === 'active')>Actifs</option>
                <option value="pending"   @selected(($filters['status'] ?? '') === 'pending')>En attente</option>
                <option value="inactive"  @selected(($filters['status'] ?? '') === 'inactive')>Inactifs</option>
                <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Suspendus</option>
            </select>
            <button type="submit" class="sp-filter-btn">
                <i class="ti ti-filter"></i> Filtrer
            </button>
            <a href="{{ route('admin.shippers.index') }}" class="sp-btn ghost">
                <i class="ti ti-x"></i> Réinitialiser
            </a>
        </form>
    </div>

    {{-- TABLE ───────────────────────────────────────────────────────────── --}}
    <div class="sp-card">
        <div class="sp-table-head">
            <h3>
                <i class="ti ti-building-store" style="color:var(--sp2)"></i>
                Base expéditeurs
            </h3>
            <span style="font-size:12px;font-weight:800;background:var(--sp3);color:var(--sp2);padding:3px 10px;border-radius:8px">
                {{ number_format($shippers->total()) }} résultat(s)
            </span>
        </div>

        @if($shippers->isEmpty())
            <div class="sp-empty">
                <i class="ti ti-building-store"></i>
                Aucun expéditeur trouvé.
            </div>
        @else
            <div class="sp-table-wrap">
                <table class="sp-table">
                    <thead>
                        <tr>
                            <th>Expéditeur</th>
                            <th>Ville</th>
                            <th>Tarification</th>
                            <th>Dépôts assignés</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($shippers as $shipper)
                            @php
                                $initials = collect(preg_split('/\s+/', trim($shipper->name)) ?: [])
                                    ->filter()->take(2)
                                    ->map(fn($p) => strtoupper(mb_substr($p, 0, 1)))
                                    ->implode('');
                                $initials = $initials ?: 'EX';
                                $depotNames = $shipper->depots->map(fn($d) => $d->name)->values();
                            @endphp
                            <tr>
                                {{-- Expéditeur --}}
                                <td>
                                    <div class="sp-profile">
                                        <div class="sp-avatar">{{ $initials }}</div>
                                        <div>
                                            <div class="sp-name">{{ $shipper->name }}</div>
                                            <div class="sp-email">{{ $shipper->email }}</div>
                                            @if($shipper->phone)
                                                <div class="sp-phone">{{ $shipper->phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                {{-- Ville --}}
                                <td>
                                    <div style="font-size:13px;font-weight:700;color:#1e293b">{{ $shipper->city ?: '—' }}</div>
                                    @if($shipper->address)
                                        <div style="font-size:10px;color:#94a3b8;font-weight:600;margin-top:2px">{{ Str::limit($shipper->address, 40) }}</div>
                                    @endif
                                </td>
                                {{-- Tarification --}}
                                <td>
                                    <div class="sp-rate-list">
                                        <div class="sp-rate-line">
                                            <span class="sp-chip ok">Livré</span>
                                            <strong style="font-size:12px;color:#1e293b">{{ number_format((float)$shipper->delivered_rate, 2, ',', ' ') }} DT</strong>
                                        </div>
                                        <div class="sp-rate-line">
                                            <span class="sp-chip err">Retour</span>
                                            <strong style="font-size:12px;color:#1e293b">{{ number_format((float)$shipper->returned_rate, 2, ',', ' ') }} DT</strong>
                                        </div>
                                        <div class="sp-rate-line">
                                            <span class="sp-chip info">TVA</span>
                                            <strong style="font-size:12px;color:#1e293b">{{ number_format((float)$shipper->tax_rate, 2, ',', ' ') }}%</strong>
                                        </div>
                                    </div>
                                </td>
                                {{-- Dépôts --}}
                                <td>
                                    <div class="sp-depots">
                                        @forelse($depotNames as $depotName)
                                            <span class="sp-chip info">{{ $depotName }}</span>
                                        @empty
                                            <span class="sp-chip warn">Aucun dépôt</span>
                                        @endforelse
                                    </div>
                                </td>
                                {{-- Statut --}}
                                <td>
                                    <span class="sp-status {{ $shipper->status }}">
                                        <i class="ti {{ match($shipper->status) {
                                            'active'   => 'ti-circle-check',
                                            'suspended'=> 'ti-alert-octagon',
                                            'pending'  => 'ti-clock',
                                            default    => 'ti-circle-x',
                                        } }}"></i>
                                        {{ match($shipper->status) {
                                            'active'   => 'Actif',
                                            'suspended'=> 'Suspendu',
                                            'inactive' => 'Inactif',
                                            'pending'  => 'En attente',
                                            default    => ucfirst($shipper->status),
                                        } }}
                                    </span>
                                </td>
                                {{-- Actions --}}
                                <td>
                                    <div class="sp-actions-col">
                                        <div class="sp-action-row">
                                            <a href="{{ route('admin.shippers.show', $shipper) }}" class="sp-icon-btn" title="Voir le dashboard">
                                                <i class="ti ti-eye"></i>
                                            </a>
                                            <a href="{{ route('admin.shippers.edit', $shipper) }}" class="sp-icon-btn" title="Modifier">
                                                <i class="ti ti-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.shippers.destroy', $shipper) }}"
                                                  onsubmit="return confirm('Supprimer {{ $shipper->name }} ?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="sp-icon-btn danger" title="Supprimer">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                        <form method="POST" action="{{ route('admin.shippers.status', $shipper) }}" class="sp-status-form">
                                            @csrf
                                            <select name="status" class="sp-status-select">
                                                <option value="active"    @selected($shipper->status === 'active')>Actif</option>
                                                <option value="inactive"  @selected($shipper->status === 'inactive')>Inactif</option>
                                                <option value="suspended" @selected($shipper->status === 'suspended')>Suspendu</option>
                                            </select>
                                            <button type="submit" class="sp-btn sm ghost">OK</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sp-footer">
                <span class="sp-count">{{ $shippers->total() }} expéditeur(s) · Page {{ $shippers->currentPage() }}/{{ $shippers->lastPage() }}</span>
                <div>{{ $shippers->links() }}</div>
            </div>
        @endif
    </div>

</div>
@endsection
