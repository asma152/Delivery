@extends('layouts.commercial')
@section('title','Expéditeurs')
@section('page-title','Expéditeurs')
@section('page-subtitle','Gestion et suivi de tous les expéditeurs de la plateforme.')

@push('styles')
<style>
:root{--cm:#6366f1}
.sh-kpi-row{display:grid;grid-template-columns:repeat(5,1fr);gap:10px}
.sh-kpi{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:14px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.sh-kpi-val{font-size:24px;font-weight:900;color:var(--kv,#1e293b)}
.sh-kpi-label{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:4px}
.kv-all{--kv:#6366f1} .kv-active{--kv:#16a34a} .kv-pending{--kv:#d97706} .kv-inactive{--kv:#64748b} .kv-sus{--kv:#dc2626}
.sh-filters{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.sh-field{display:grid;gap:5px;min-width:130px}
.sh-field label{font-size:11px;font-weight:800;color:#64748b}
.sh-input,.sh-select{height:38px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;font-size:12px;font-weight:700;color:#1e293b;background:#f8fafc;outline:none;font-family:inherit;width:100%;box-sizing:border-box}
.sh-input:focus,.sh-select:focus{border-color:var(--cm);background:#fff}
.sh-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.sh-card-head{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between}
.sh-card-head h3{font-size:15px;font-weight:800;color:#1e293b;margin:0}
.sh-table{width:100%;min-width:700px;border-collapse:collapse;font-size:12px}
.sh-table th{padding:10px 16px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.sh-table td{padding:13px 16px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.sh-table tr:last-child td{border-bottom:none}
.sh-table tr:hover td{background:#f8f7ff}
.sh-table tr{cursor:pointer}
.sh-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:800}
.sh-badge:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.b-active{background:#f0fdf4;color:#16a34a} .b-pending{background:#fffbeb;color:#d97706}
.b-inactive{background:#f8fafc;color:#64748b} .b-suspended{background:#fef2f2;color:#dc2626}
.sh-footer{padding:14px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:12px;font-weight:700;color:#64748b;border-top:1px solid #f1f5f9}
.sh-empty{padding:40px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.sh-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.4}
</style>
@endpush

@section('content')
@php
    $s = $stats ?? [];
    $f = $filters ?? [];
    $statusCls = fn($st) => match($st) {
        'active'    => 'b-active',
        'pending'   => 'b-pending',
        'inactive'  => 'b-inactive',
        'suspended' => 'b-suspended',
        default     => 'b-inactive',
    };
    $statusLabel = fn($st) => match($st) {
        'active' => 'Actif', 'pending' => 'En attente',
        'inactive' => 'Inactif', 'suspended' => 'Suspendu', default => $st
    };
@endphp

{{-- Stats --}}
<div class="sh-kpi-row">
    <div class="sh-kpi kv-all"><div class="sh-kpi-val">{{ $s['total'] }}</div><div class="sh-kpi-label">Total</div></div>
    <div class="sh-kpi kv-active"><div class="sh-kpi-val">{{ $s['active'] }}</div><div class="sh-kpi-label">Actifs</div></div>
    <div class="sh-kpi kv-pending"><div class="sh-kpi-val">{{ $s['pending'] }}</div><div class="sh-kpi-label">En attente</div></div>
    <div class="sh-kpi kv-inactive"><div class="sh-kpi-val">{{ $s['inactive'] }}</div><div class="sh-kpi-label">Inactifs</div></div>
    <div class="sh-kpi kv-sus"><div class="sh-kpi-val">{{ $s['suspended'] }}</div><div class="sh-kpi-label">Suspendus</div></div>
</div>

{{-- Filtres --}}
<form method="GET" action="{{ route('commercial.shippers') }}" class="sh-filters">
    <div class="sh-field" style="flex:2;min-width:200px">
        <label>Recherche</label>
        <input type="text" name="search" value="{{ $f['search'] ?? '' }}" class="sh-input" placeholder="Nom, email, téléphone, ville...">
    </div>
    <div class="sh-field">
        <label>Statut</label>
        <select name="status" class="sh-select">
            <option value="all" {{ ($f['status'] ?? '') === 'all' ? 'selected' : '' }}>Tous</option>
            <option value="active"    {{ ($f['status'] ?? 'active') === 'active'    ? 'selected' : '' }}>Actifs</option>
            <option value="pending"   {{ ($f['status'] ?? '') === 'pending'   ? 'selected' : '' }}>En attente</option>
            <option value="inactive"  {{ ($f['status'] ?? '') === 'inactive'  ? 'selected' : '' }}>Inactifs</option>
            <option value="suspended" {{ ($f['status'] ?? '') === 'suspended' ? 'selected' : '' }}>Suspendus</option>
        </select>
    </div>
    <div style="display:flex;gap:8px;align-items:flex-end">
        <button type="submit" style="min-height:38px;padding:0 16px;border-radius:10px;border:none;background:var(--cm);color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px">
            <i class="ti ti-search"></i> Rechercher
        </button>
        @if($f['search'] ?? null)
            <a href="{{ route('commercial.shippers') }}" style="min-height:38px;padding:0 14px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:800;display:flex;align-items:center;text-decoration:none"><i class="ti ti-x"></i></a>
        @endif
    </div>
</form>

{{-- Table --}}
<div class="sh-card">
    <div class="sh-card-head">
        <h3><i class="ti ti-building-store" style="color:var(--cm)"></i> Expéditeurs</h3>
        <span style="font-size:12px;font-weight:800;color:#94a3b8">{{ $shippers->total() }} résultat(s)</span>
    </div>
    @if($shippers->isNotEmpty())
        <div style="overflow-x:auto">
            <table class="sh-table">
                <thead>
                    <tr>
                        <th>Expéditeur</th>
                        <th>Téléphone</th>
                        <th>Ville</th>
                        <th>Statut</th>
                        <th>Frais livr.</th>
                        <th>Frais retour</th>
                        <th>Dernière activité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($shippers as $s)
                        <tr onclick="window.location='{{ route('commercial.shippers.show', $s) }}'">
                            <td>
                                <strong style="font-weight:800;color:#1e293b">{{ $s->name }}</strong>
                                <div style="font-size:11px;color:#94a3b8;font-weight:700">{{ $s->email }}</div>
                            </td>
                            <td style="color:#64748b">{{ $s->phone ?: '—' }}</td>
                            <td style="color:#64748b">{{ $s->city ?: '—' }}</td>
                            <td>
                                <span class="sh-badge {{ $statusCls($s->status) }}">{{ $statusLabel($s->status) }}</span>
                            </td>
                            <td style="font-weight:800">{{ number_format((float)$s->delivered_rate,3,',',' ') }} DT</td>
                            <td style="font-weight:800">{{ number_format((float)$s->returned_rate,3,',',' ') }} DT</td>
                            <td style="font-size:11px;color:#94a3b8;font-weight:700">
                                {{ $s->last_shipper_activity_at?->diffForHumans() ?? 'Jamais' }}
                            </td>
                            <td onclick="event.stopPropagation()">
                                <div style="display:flex;gap:5px">
                                    <a href="{{ route('commercial.shippers.show', $s) }}"
                                       title="Voir" style="width:30px;height:30px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;color:#475569;display:grid;place-items:center;font-size:13px;text-decoration:none">
                                        <i class="ti ti-eye"></i>
                                    </a>
                                    <a href="{{ route('commercial.shippers.edit', $s) }}"
                                       title="Modifier" style="width:30px;height:30px;border-radius:8px;border:1px solid #ddd6fe;background:#f5f3ff;color:#4f46e5;display:grid;place-items:center;font-size:13px;text-decoration:none">
                                        <i class="ti ti-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="sh-footer">
            <span>{{ $shippers->firstItem() }}–{{ $shippers->lastItem() }} sur {{ $shippers->total() }}</span>
            <div>{{ $shippers->withQueryString()->links() }}</div>
        </div>
    @else
        <div class="sh-empty"><i class="ti ti-building-off"></i><p>Aucun expéditeur trouvé</p></div>
    @endif
</div>
@endsection
