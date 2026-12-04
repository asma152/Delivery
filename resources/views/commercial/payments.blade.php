@extends('layouts.commercial')

@section('title', 'Paiements')
@section('page-title', 'Paiements expéditeurs')
@section('page-subtitle', 'Suivi des opérations de paiement — vue commerciale')

@push('styles')
<style>
:root{--cm:#6366f1;--cm2:#4f46e5;--cm3:#ede9fe}

/* ── KPIs ─────────────────────────────────────────────────────── */
.py-kpi-row{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}
.py-kpi{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:16px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.py-kpi-val{font-size:22px;font-weight:900;color:var(--pv,#1e293b)}
.py-kpi-sub{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:4px}
.pv-total{--pv:#6366f1} .pv-open{--pv:#d97706} .pv-closed{--pv:#16a34a} .pv-dt{--pv:#0d9488} .pv-open-dt{--pv:#ea580c}

/* ── Filters ─────────────────────────────────────────────────── */
.py-filters{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:12px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.py-field{display:grid;gap:4px}
.py-field label{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em}
.py-input,.py-select{height:36px;padding:0 12px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:12px;font-weight:700;color:#1e293b;background:#f8fafc;outline:none;font-family:inherit;box-sizing:border-box}
.py-input:focus,.py-select:focus{border-color:var(--cm);background:#fff}
.py-srch{position:relative}
.py-srch i{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:14px}
.py-srch .py-input{padding-left:32px}
.py-btn{min-height:36px;padding:0 16px;border-radius:9px;border:none;background:var(--cm);color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px}
.py-reset{min-height:36px;padding:0 12px;border-radius:9px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;text-decoration:none;display:flex;align-items:center;gap:5px}

/* ── Table ───────────────────────────────────────────────────── */
.py-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.04)}
.py-card-head{padding:14px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.py-card-head h3{font-size:14px;font-weight:800;color:#1e293b;margin:0;display:flex;align-items:center;gap:7px}
.py-table-wrap{overflow-x:auto}
.py-table{width:100%;border-collapse:collapse;font-size:12px;min-width:860px}
.py-table th{padding:10px 14px;text-align:left;font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.py-table td{padding:12px 14px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.py-table tr:last-child td{border-bottom:none}
.py-table tr:hover td{background:#f8f7ff}
.py-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:800}
.py-badge:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.py-open{background:#fffbeb;color:#d97706}
.py-closed{background:#f0fdf4;color:#16a34a}
.py-shipper-chip{display:inline-flex;align-items:center;gap:5px;background:#f5f3ff;color:#4f46e5;border-radius:8px;padding:2px 8px;font-size:11px;font-weight:800;text-decoration:none}
.py-empty{padding:48px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.py-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.3}
.py-pagination{padding:14px 20px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid #f1f5f9;font-size:12px;font-weight:700;color:#64748b;flex-wrap:wrap;gap:8px}

@media(max-width:800px){.py-kpi-row{grid-template-columns:repeat(2,1fr)}}
</style>
@endpush

@section('content')
@php
    $sf = $filters ?? [];
    $s  = $stats ?? [];
    $fmt = fn($v) => number_format((float)$v, 2, ',', ' ').' DT';
@endphp

{{-- ── KPIs ─────────────────────────────────────────────────── --}}
<div class="py-kpi-row">
    <div class="py-kpi pv-total">
        <div class="py-kpi-val">{{ $s['total'] ?? 0 }}</div>
        <div class="py-kpi-sub">Total opérations</div>
    </div>
    <div class="py-kpi pv-open">
        <div class="py-kpi-val">{{ $s['open'] ?? 0 }}</div>
        <div class="py-kpi-sub">En cours (ouvertes)</div>
    </div>
    <div class="py-kpi pv-closed">
        <div class="py-kpi-val">{{ $s['closed'] ?? 0 }}</div>
        <div class="py-kpi-sub">Clôturées</div>
    </div>
    <div class="py-kpi pv-dt">
        <div class="py-kpi-val" style="font-size:16px">{{ $fmt($s['total_dt'] ?? 0) }}</div>
        <div class="py-kpi-sub">Total payé</div>
    </div>
    <div class="py-kpi pv-open-dt">
        <div class="py-kpi-val" style="font-size:16px">{{ $fmt($s['open_dt'] ?? 0) }}</div>
        <div class="py-kpi-sub">Montant en attente</div>
    </div>
</div>

{{-- ── Filtres ──────────────────────────────────────────────── --}}
<form method="GET" action="{{ route('commercial.payments') }}" class="py-filters">
    <div class="py-field py-srch" style="flex:2;min-width:180px">
        <label>Recherche</label>
        <i class="ti ti-search"></i>
        <input type="text" name="q" value="{{ $sf['search'] ?? '' }}" class="py-input" placeholder="Nom expéditeur...">
    </div>

    <div class="py-field">
        <label>Statut</label>
        <select name="status" class="py-select" style="min-width:140px">
            <option value="all"    {{ ($sf['status'] ?? 'all') === 'all'    ? 'selected' : '' }}>Tous</option>
            <option value="open"   {{ ($sf['status'] ?? '') === 'open'   ? 'selected' : '' }}>En cours</option>
            <option value="closed" {{ ($sf['status'] ?? '') === 'closed' ? 'selected' : '' }}>Clôturées</option>
        </select>
    </div>

    <div class="py-field">
        <label>Expéditeur</label>
        <select name="shipper_id" class="py-select" style="min-width:160px">
            <option value="">Tous</option>
            @foreach($shippers as $sh)
                <option value="{{ $sh->id }}" {{ ($sf['shipperId'] ?? '') == $sh->id ? 'selected' : '' }}>{{ $sh->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="py-field">
        <label>Du</label>
        <input type="date" name="date_from" value="{{ $sf['dateFrom'] ?? '' }}" class="py-input" style="min-width:140px">
    </div>

    <div class="py-field">
        <label>Au</label>
        <input type="date" name="date_to" value="{{ $sf['dateTo'] ?? '' }}" class="py-input" style="min-width:140px">
    </div>

    <div class="py-field" style="display:flex;gap:6px;align-items:flex-end;flex-direction:row">
        <button type="submit" class="py-btn"><i class="ti ti-filter"></i> Filtrer</button>
        @if(array_filter([$sf['search'] ?? '', $sf['shipperId'] ?? '', $sf['dateFrom'] ?? '', $sf['dateTo'] ?? '', ($sf['status'] ?? 'all') !== 'all' ? '1' : '']))
            <a href="{{ route('commercial.payments') }}" class="py-reset"><i class="ti ti-x"></i></a>
        @endif
    </div>
</form>

{{-- ── Table opérations ────────────────────────────────────── --}}
<div class="py-card">
    <div class="py-card-head">
        <h3>
            <i class="ti ti-cash-banknote" style="color:var(--cm)"></i>
            Opérations de paiement
            <span style="font-size:11px;font-weight:700;color:#94a3b8;background:#f1f5f9;padding:2px 8px;border-radius:6px;margin-left:4px">
                {{ $operations->total() }} résultat(s)
            </span>
        </h3>
    </div>

    @if($operations->isNotEmpty())
    <div class="py-table-wrap">
        <table class="py-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Expéditeur</th>
                    <th>Statut</th>
                    <th>Colis</th>
                    <th>Montant expéditeur</th>
                    <th>Ouvert par</th>
                    <th>Date ouverture</th>
                    <th>Clôture</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($operations as $op)
                <tr>
                    <td style="font-weight:800;color:#94a3b8;font-size:11px">#{{ $op->id }}</td>
                    <td>
                        @if($op->shipper)
                            <a href="{{ route('commercial.shippers.show', $op->shipper_id) }}" class="py-shipper-chip">
                                <i class="ti ti-building-store" style="font-size:11px"></i>
                                {{ $op->shipper->name }}
                            </a>
                            <div style="font-size:10px;color:#94a3b8;font-weight:600;margin-top:2px">{{ $op->shipper->phone }}</div>
                        @else
                            <span style="font-size:12px;font-weight:700;color:#334155">{{ $op->shipper_name }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="py-badge {{ $op->status === 'open' ? 'py-open' : 'py-closed' }}">
                            {{ $op->status === 'open' ? 'En cours' : 'Clôturée' }}
                        </span>
                    </td>
                    <td>
                        <strong style="font-size:14px;color:#2e2161">{{ $op->orders_count }}</strong>
                        <span style="font-size:10px;color:#94a3b8;font-weight:700"> colis</span>
                    </td>
                    <td>
                        <strong style="font-size:14px;color:#0d9488">{{ number_format((float)$op->shipper_payment, 2, ',', ' ') }}</strong>
                        <span style="font-size:10px;color:#94a3b8;font-weight:700"> DT</span>
                    </td>
                    <td style="font-size:11px;font-weight:700;color:#64748b">
                        {{ $op->openedBy?->name ?? '—' }}
                    </td>
                    <td style="font-size:11px;font-weight:700;color:#94a3b8;white-space:nowrap">
                        {{ $op->opened_at?->format('d/m/Y') ?? '—' }}
                    </td>
                    <td style="font-size:11px;font-weight:700;color:#94a3b8;white-space:nowrap">
                        {{ $op->closed_at?->format('d/m/Y') ?? '—' }}
                    </td>
                    <td>
                        <a href="{{ route('commercial.shippers.show', $op->shipper_id ?? 0) }}"
                           title="Voir l'expéditeur"
                           style="width:28px;height:28px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;color:#475569;display:grid;place-items:center;font-size:13px;text-decoration:none">
                            <i class="ti ti-eye"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{-- Pagination --}}
    @if($operations->hasPages())
    <div class="py-pagination">
        <span>{{ $operations->firstItem() }}–{{ $operations->lastItem() }} sur {{ $operations->total() }}</span>
        {{ $operations->links() }}
    </div>
    @endif
    @else
        <div class="py-empty">
            <i class="ti ti-cash-banknote"></i>
            Aucune opération de paiement trouvée
        </div>
    @endif
</div>
@endsection
