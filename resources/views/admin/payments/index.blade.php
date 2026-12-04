@extends('layouts.admin')
@section('title', 'Paiements')
@section('page-title', 'Opérations de paiement')
@section('page-subtitle', 'Gérez les lots de paiement expéditeurs — montants bruts, nets et statuts.')

@push('styles')
<style>
:root{--pk:#2e2161;--pk2:#4338ca}
.adm-pay-kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.adm-pay-kpi{background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:18px;position:relative;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.adm-pay-kpi-label{font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.07em;color:#94a3b8}
.adm-pay-kpi-val{font-size:24px;font-weight:900;color:var(--kv,#1e293b);margin-top:8px;line-height:1}
.adm-pay-kpi-meta{font-size:11px;font-weight:700;color:#64748b;margin-top:5px}
.adm-pay-kpi:after{content:"";position:absolute;right:-18px;bottom:-18px;width:80px;height:80px;border-radius:50%;background:var(--kv-soft,#f8fafc);opacity:.6}
.kv-green{--kv:#16a34a;--kv-soft:#f0fdf4}.kv-blue{--kv:#2563eb;--kv-soft:#eff6ff}
.kv-orange{--kv:#ea580c;--kv-soft:#fff7ed}.kv-purple{--kv:var(--pk);--kv-soft:#f0eeff}

.adm-pay-finance{background:linear-gradient(135deg,var(--pk),var(--pk2));border-radius:18px;padding:22px;color:#fff;display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.adm-pay-fin-block{background:rgba(255,255,255,.1);border-radius:14px;padding:16px}
.adm-pay-fin-label{font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.07em;opacity:.7}
.adm-pay-fin-val{font-size:22px;font-weight:900;margin-top:8px;line-height:1}
.adm-pay-fin-sub{font-size:11px;font-weight:700;opacity:.6;margin-top:4px}

.adm-pay-filters{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.adm-pay-field{display:grid;gap:5px}
.adm-pay-field label{font-size:11px;font-weight:800;color:#64748b}
.adm-pay-input,.adm-pay-select{height:38px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;font-size:12px;font-weight:700;color:#1e293b;background:#f8fafc;outline:none;font-family:inherit;box-sizing:border-box}
.adm-pay-input:focus,.adm-pay-select:focus{border-color:var(--pk);background:#fff}

.adm-pay-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.adm-pay-card-head{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between}
.adm-pay-card-head h3{font-size:15px;font-weight:800;color:#1e293b;margin:0}
.adm-pay-table{width:100%;border-collapse:collapse;font-size:12px}
.adm-pay-table th{padding:10px 16px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.adm-pay-table td{padding:13px 16px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.adm-pay-table tr:last-child td{border-bottom:none}
.adm-pay-table tr:hover td{background:#fafafe}
.adm-pay-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:800}
.adm-pay-badge:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.pb-open{background:#fff7ed;color:#ea580c}.pb-closed{background:#f0fdf4;color:#16a34a}
.adm-pay-amount-big{font-size:15px;font-weight:900;color:#1e293b}
.adm-pay-amount-net{font-size:14px;font-weight:900;color:#16a34a}
.adm-pay-amount-meta{font-size:11px;font-weight:700;color:#94a3b8;margin-top:2px}
.adm-pay-icon-btn{min-height:30px;padding:0 10px;border-radius:8px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:5px;text-decoration:none;font-family:inherit;transition:.15s}
.adm-pay-icon-btn:hover{background:#f0eeff;color:var(--pk);border-color:#c4b5fd}
.adm-pay-icon-btn.confirm{background:#f0fdf4;color:#16a34a;border-color:#bbf7d0}
.adm-pay-icon-btn.reopen{background:#eff6ff;color:#2563eb;border-color:#bfdbfe}
.adm-pay-footer{padding:14px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:12px;font-weight:700;color:#64748b;border-top:1px solid #f1f5f9}
.adm-pay-empty{padding:48px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.adm-pay-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.4}
.new-pay-btn{min-height:40px;padding:0 18px;border-radius:12px;border:none;background:linear-gradient(135deg,var(--pk),var(--pk2));color:#fff;font-size:13px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-decoration:none;box-shadow:0 4px 14px rgba(46,33,97,.25);transition:.15s}
.new-pay-btn:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(46,33,97,.35)}
@media(max-width:800px){.adm-pay-kpi-row{grid-template-columns:repeat(2,1fr)}.adm-pay-finance{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    // KPIs calculés
    $totalOps    = $operations->total();
    $totalBrut   = $operations->getCollection()->sum('total_amount');
    $totalNet    = $operations->getCollection()->sum('shipper_payment');
    $openCount   = $operations->getCollection()->where('status','open')->count();
    $closedCount = $operations->getCollection()->where('status','closed')->count();
    $fmt = fn($v) => number_format((float)$v,3,',',' ');
@endphp

{{-- KPIs --}}
<div class="adm-pay-kpi-row">
    <div class="adm-pay-kpi kv-purple">
        <div class="adm-pay-kpi-label">Total opérations</div>
        <div class="adm-pay-kpi-val">{{ number_format($totalOps,0,',',' ') }}</div>
        <div class="adm-pay-kpi-meta">Tous statuts confondus</div>
    </div>
    <div class="adm-pay-kpi kv-blue">
        <div class="adm-pay-kpi-label">Montant brut</div>
        <div class="adm-pay-kpi-val" style="font-size:17px">{{ $fmt($totalBrut) }} DT</div>
        <div class="adm-pay-kpi-meta">COD total des opérations</div>
    </div>
    <div class="adm-pay-kpi kv-green">
        <div class="adm-pay-kpi-label">Net expéditeurs</div>
        <div class="adm-pay-kpi-val" style="font-size:17px">{{ $fmt($totalNet) }} DT</div>
        <div class="adm-pay-kpi-meta">Après déduction frais</div>
    </div>
    <div class="adm-pay-kpi kv-orange">
        <div class="adm-pay-kpi-label">Ouvertes</div>
        <div class="adm-pay-kpi-val">{{ $openCount }}</div>
        <div class="adm-pay-kpi-meta">{{ $closedCount }} fermées</div>
    </div>
</div>

{{-- Finance résumé --}}
<div class="adm-pay-finance">
    <div class="adm-pay-fin-block">
        <div class="adm-pay-fin-label">Total brut COD</div>
        <div class="adm-pay-fin-val">{{ $fmt($totalBrut) }} <small style="font-size:13px;font-weight:700;opacity:.8">DT</small></div>
        <div class="adm-pay-fin-sub">Collecté auprès des clients</div>
    </div>
    <div class="adm-pay-fin-block">
        <div class="adm-pay-fin-label">Net expéditeurs</div>
        <div class="adm-pay-fin-val" style="color:#86efac">{{ $fmt($totalNet) }} <small style="font-size:13px;font-weight:700">DT</small></div>
        <div class="adm-pay-fin-sub">Frais déduits</div>
    </div>
    <div class="adm-pay-fin-block">
        <div class="adm-pay-fin-label">Frais Wassili Route déduits</div>
        @php $fees = $totalBrut - $totalNet; @endphp
        <div class="adm-pay-fin-val" style="color:#fda4af">{{ $fmt($fees) }} <small style="font-size:13px;font-weight:700">DT</small></div>
        <div class="adm-pay-fin-sub">Livraison + retour + retenue</div>
    </div>
</div>

{{-- Filtres --}}
<form method="GET" action="{{ route('admin.payments.index') }}" class="adm-pay-filters">
    <div class="adm-pay-field" style="flex:2;min-width:200px">
        <label>Recherche</label>
        <input type="text" name="q" value="{{ $search ?? '' }}" class="adm-pay-input" placeholder="Expéditeur, N° opération...">
    </div>
    <div style="display:flex;gap:8px;align-items:flex-end">
        <button type="submit" style="min-height:38px;padding:0 16px;border-radius:10px;border:none;background:var(--pk);color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px">
            <i class="ti ti-search"></i> Filtrer
        </button>
        <a href="{{ route('admin.payments.index') }}" style="min-height:38px;padding:0 14px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:800;display:flex;align-items:center;text-decoration:none"><i class="ti ti-refresh"></i></a>
        <a href="{{ route('admin.payments.create') }}" class="new-pay-btn">
            <i class="ti ti-plus"></i> Nouvelle opération
        </a>
    </div>
</form>

{{-- Table --}}
<div class="adm-pay-card">
    <div class="adm-pay-card-head">
        <h3><i class="ti ti-receipt" style="color:var(--pk)"></i> Lots de paiement</h3>
        <span style="font-size:12px;font-weight:800;color:#94a3b8">{{ $operations->total() }} opération(s)</span>
    </div>

    @if($operations->isNotEmpty())
        <div style="overflow-x:auto">
            <table class="adm-pay-table">
                <thead>
                    <tr>
                        <th>N° Opération</th>
                        <th>Statut</th>
                        <th>Expéditeur</th>
                        <th>Commandes</th>
                        <th>Brut</th>
                        <th>Net expéditeur</th>
                        <th>Ouvert le</th>
                        <th>Fermé le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($operations as $op)
                        <tr>
                            <td>
                                <a href="{{ route('admin.payments.show', $op) }}" style="font-size:14px;font-weight:900;color:var(--pk);text-decoration:none">
                                    #LOT-{{ str_pad($op->id,4,'0',STR_PAD_LEFT) }}
                                </a>
                            </td>
                            <td>
                                <span class="adm-pay-badge {{ $op->status === 'open' ? 'pb-open' : 'pb-closed' }}">
                                    {{ $op->status === 'open' ? 'Ouvert' : 'Fermé' }}
                                </span>
                            </td>
                            <td>
                                <strong style="font-weight:800;color:#1e293b">{{ $op->shipper_name ?: ($op->shipper?->name ?? '—') }}</strong>
                                <div style="font-size:11px;color:#94a3b8;font-weight:700">Expéditeur</div>
                            </td>
                            <td style="font-weight:900;color:#16a34a">{{ number_format((int)$op->orders_count,0,',',' ') }}</td>
                            <td>
                                <div class="adm-pay-amount-big">{{ $fmt($op->total_amount) }} DT</div>
                                <div class="adm-pay-amount-meta">COD brut</div>
                            </td>
                            <td>
                                <div class="adm-pay-amount-net">{{ $fmt($op->shipper_payment) }} DT</div>
                                <div class="adm-pay-amount-meta">À payer</div>
                            </td>
                            <td style="color:#64748b;font-size:11px;font-weight:700">
                                <strong style="display:block;color:#334155;font-size:12px">{{ optional($op->opened_at)->format('d/m/Y') ?? '—' }}</strong>
                                {{ $op->openedBy?->name ?? 'Système' }}
                            </td>
                            <td style="color:#64748b;font-size:11px;font-weight:700">
                                <strong style="display:block;color:#334155;font-size:12px">{{ optional($op->closed_at)->format('d/m/Y') ?? '—' }}</strong>
                                {{ $op->closedBy?->name ?? '—' }}
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <a href="{{ route('admin.payments.show', $op) }}" class="adm-pay-icon-btn"><i class="ti ti-eye"></i> Voir</a>
                                    <a href="{{ route('admin.payments.print', $op) }}" target="_blank" class="adm-pay-icon-btn"><i class="ti ti-printer"></i></a>
                                    <form method="POST" action="{{ route('admin.payments.export', $op) }}">@csrf<button type="submit" class="adm-pay-icon-btn"><i class="ti ti-download"></i></button></form>
                                    @if($op->status === 'open')
                                        <form method="POST" action="{{ route('admin.payments.close', $op) }}" onsubmit="return confirm('Confirmer et fermer ce lot ?')">
                                            @csrf
                                            <button type="submit" class="adm-pay-icon-btn confirm"><i class="ti ti-checks"></i> Confirmer</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.payments.reopen', $op) }}" onsubmit="return confirm('Rouvrir ce lot ?')">
                                            @csrf
                                            <button type="submit" class="adm-pay-icon-btn reopen"><i class="ti ti-refresh"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="adm-pay-footer">
            <span>{{ $operations->firstItem() }}–{{ $operations->lastItem() }} sur {{ $operations->total() }}</span>
            <div>{{ $operations->withQueryString()->links() }}</div>
        </div>
    @else
        <div class="adm-pay-empty">
            <i class="ti ti-receipt-off"></i>
            <p>Aucune opération de paiement trouvée</p>
        </div>
    @endif
</div>
@endsection
