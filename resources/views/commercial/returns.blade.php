@extends('layouts.commercial')
@section('title','Retours')
@section('page-title','Retours')
@section('page-subtitle','Gestion et suivi des lots de retour expéditeurs.')

@push('styles')
<style>
:root{--cm:#6366f1}
.rt-kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.rt-kpi{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:14px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.rt-kpi-val{font-size:24px;font-weight:900;color:var(--rv,#1e293b)}
.rt-kpi-label{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:4px}
.rv-all{--rv:#6366f1} .rv-open{--rv:#ea580c} .rv-closed{--rv:#d97706} .rv-received{--rv:#16a34a}
.rt-filters{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.rt-field{display:grid;gap:5px;min-width:130px}
.rt-field label{font-size:11px;font-weight:800;color:#64748b}
.rt-input,.rt-select{height:38px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;font-size:12px;font-weight:700;color:#1e293b;background:#f8fafc;outline:none;font-family:inherit;width:100%;box-sizing:border-box}
.rt-input:focus,.rt-select:focus{border-color:var(--cm);background:#fff}
.rt-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.rt-card-head{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between}
.rt-card-head h3{font-size:15px;font-weight:800;color:#1e293b;margin:0;display:flex;align-items:center;gap:8px}
.rt-table{width:100%;min-width:800px;border-collapse:collapse;font-size:12px}
.rt-table th{padding:10px 16px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.rt-table td{padding:13px 16px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.rt-table tr:last-child td{border-bottom:none}
.rt-table tr:hover td{background:#f8f7ff}
.rt-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:800}
.rt-badge:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.rt-open{background:#fff7ed;color:#ea580c}
.rt-closed{background:#fffbeb;color:#d97706}
.rt-received{background:#f0fdf4;color:#16a34a}
.rt-shipper-chip{display:inline-flex;align-items:center;gap:6px;background:#f0eeff;color:#4f46e5;border-radius:8px;padding:3px 9px;font-size:11px;font-weight:800;text-decoration:none}
.rt-footer{padding:14px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:12px;font-weight:700;color:#64748b;border-top:1px solid #f1f5f9}
.rt-empty{padding:40px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.rt-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.4}
@media(max-width:700px){.rt-kpi-row{grid-template-columns:repeat(2,1fr)}}
</style>
@endpush

@section('content')
@php
    $s = $stats ?? [];
    $f = $filters ?? [];
@endphp

{{-- KPIs --}}
<div class="rt-kpi-row">
    <div class="rt-kpi rv-all">
        <div class="rt-kpi-val">{{ $s['total'] ?? 0 }}</div>
        <div class="rt-kpi-label">Total lots</div>
    </div>
    <div class="rt-kpi rv-open">
        <div class="rt-kpi-val">{{ $s['open'] ?? 0 }}</div>
        <div class="rt-kpi-label">En cours</div>
    </div>
    <div class="rt-kpi rv-closed">
        <div class="rt-kpi-val">{{ $s['closed'] ?? 0 }}</div>
        <div class="rt-kpi-label">Fermés (à recevoir)</div>
    </div>
    <div class="rt-kpi rv-received">
        <div class="rt-kpi-val">{{ $s['received'] ?? 0 }}</div>
        <div class="rt-kpi-label">Reçus</div>
    </div>
</div>

{{-- Filtres --}}
<form method="GET" action="{{ route('commercial.returns') }}" class="rt-filters">
    <div class="rt-field" style="flex:2;min-width:200px">
        <label>Recherche</label>
        <input type="text" name="q" value="{{ $f['search'] ?? '' }}" class="rt-input" placeholder="Expéditeur...">
    </div>
    <div class="rt-field">
        <label>Statut</label>
        <select name="status" class="rt-select">
            <option value="all" {{ ($f['status'] ?? 'all') === 'all' ? 'selected' : '' }}>Tous</option>
            <option value="open"     {{ ($f['status'] ?? '') === 'open'     ? 'selected' : '' }}>En cours</option>
            <option value="closed"   {{ ($f['status'] ?? '') === 'closed'   ? 'selected' : '' }}>Fermés</option>
            <option value="received" {{ ($f['status'] ?? '') === 'received' ? 'selected' : '' }}>Reçus</option>
        </select>
    </div>
    <div class="rt-field">
        <label>Expéditeur</label>
        <select name="shipper_id" class="rt-select">
            <option value="">Tous</option>
            @foreach($shippers as $sh)
                <option value="{{ $sh->id }}" {{ ($f['shipperId'] ?? '') == $sh->id ? 'selected' : '' }}>
                    {{ $sh->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="rt-field" style="min-width:120px">
        <label>Date début</label>
        <input type="date" name="date_from" value="{{ $f['dateFrom'] ?? '' }}" class="rt-input">
    </div>
    <div class="rt-field" style="min-width:120px">
        <label>Date fin</label>
        <input type="date" name="date_to" value="{{ $f['dateTo'] ?? '' }}" class="rt-input">
    </div>
    <div style="display:flex;gap:8px;align-items:flex-end">
        <button type="submit" style="min-height:38px;padding:0 16px;border-radius:10px;border:none;background:var(--cm);color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px">
            <i class="ti ti-filter"></i> Filtrer
        </button>
        @if(array_filter(array_diff_key($f, ['status' => null])))
            <a href="{{ route('commercial.returns') }}" style="min-height:38px;padding:0 14px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:800;display:flex;align-items:center;text-decoration:none"><i class="ti ti-x"></i></a>
        @endif
    </div>
</form>

{{-- Table --}}
<div class="rt-card">
    <div class="rt-card-head">
        <h3><i class="ti ti-arrow-back-up" style="color:var(--cm)"></i> Lots de retour</h3>
        <span style="font-size:12px;font-weight:800;color:#94a3b8">{{ $operations->total() }} résultat(s)</span>
    </div>

    @if($operations->isNotEmpty())
        <div style="overflow-x:auto">
            <table class="rt-table">
                <thead>
                    <tr>
                        <th>Lot</th>
                        <th>Expéditeur</th>
                        <th>Statut</th>
                        <th>Colis</th>
                        <th>Ouvert par</th>
                        <th>Ouvert le</th>
                        <th>Fermé le</th>
                        <th>Reçu le</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($operations as $op)
                        @php
                            $statusCls = match($op->status) {
                                'open'     => 'rt-open',
                                'closed'   => 'rt-closed',
                                'received' => 'rt-received',
                                default    => 'rt-open',
                            };
                            $statusLbl = match($op->status) {
                                'open'     => 'En cours',
                                'closed'   => 'Fermé',
                                'received' => 'Reçu',
                                default    => $op->status,
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong style="font-weight:900;color:#4f46e5">#RET-{{ str_pad($op->id,4,'0',STR_PAD_LEFT) }}</strong>
                                @if($op->notes)
                                    <div style="font-size:10px;color:#94a3b8;margin-top:2px">{{ Str::limit($op->notes, 35) }}</div>
                                @endif
                            </td>
                            <td>
                                @if($op->shipper)
                                    <a href="{{ route('commercial.shippers.show', $op->shipper) }}" class="rt-shipper-chip" onclick="event.stopPropagation()">
                                        <i class="ti ti-building-store"></i>
                                        {{ $op->shipper->name }}
                                    </a>
                                @else
                                    <span style="color:#94a3b8;font-size:11px">{{ $op->shipper_name ?? '—' }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="rt-badge {{ $statusCls }}">{{ $statusLbl }}</span>
                            </td>
                            <td style="font-weight:800">{{ $op->orders_count }}</td>
                            <td style="font-size:11px;color:#64748b;font-weight:700">{{ optional($op->openedBy)->name ?? '—' }}</td>
                            <td style="font-size:11px;color:#64748b">{{ optional($op->opened_at)->format('d/m/Y') ?? '—' }}</td>
                            <td style="font-size:11px;color:#64748b">{{ optional($op->closed_at)->format('d/m/Y') ?? '—' }}</td>
                            <td style="font-size:11px;color:#16a34a;font-weight:800">{{ optional($op->received_at)->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                @if($op->status === 'closed')
                                    <form method="POST" action="{{ route('commercial.returns.receive', $op) }}"
                                          onsubmit="return confirm('Marquer ce lot comme reçu par l\'expéditeur ?')">
                                        @csrf
                                        <button type="submit" style="height:30px;padding:0 12px;border-radius:8px;border:none;background:#16a34a;color:#fff;font-size:11px;font-weight:800;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:4px;white-space:nowrap">
                                            <i class="ti ti-circle-check"></i> Marquer reçu
                                        </button>
                                    </form>
                                @elseif($op->status === 'received')
                                    <span style="font-size:11px;font-weight:800;color:#16a34a">
                                        <i class="ti ti-check"></i> Reçu par {{ optional($op->receivedBy)->name ?? 'exp.' }}
                                    </span>
                                @else
                                    <span style="font-size:11px;color:#94a3b8;font-weight:700">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="rt-footer">
            <span>{{ $operations->firstItem() }}–{{ $operations->lastItem() }} sur {{ $operations->total() }}</span>
            <div>{{ $operations->withQueryString()->links() }}</div>
        </div>
    @else
        <div class="rt-empty">
            <i class="ti ti-archive-off"></i>
            <p>Aucun lot de retour trouvé</p>
        </div>
    @endif
</div>
@endsection
