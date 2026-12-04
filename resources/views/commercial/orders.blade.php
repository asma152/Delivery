@extends('layouts.commercial')

@section('title', 'Commandes')
@section('page-title', 'Commandes & Pick-up')
@section('page-subtitle', 'Toutes les commandes — filtrées par statut, expéditeur, période')

@push('styles')
<style>
:root{--cm:#6366f1;--cm2:#4f46e5;--cm3:#ede9fe}

/* ── Status tabs ──────────────────────────────────────────────── */
.co-tabs{display:flex;gap:6px;flex-wrap:wrap;background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:10px 14px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.co-tab{
    min-height:34px;padding:0 14px;border-radius:9px;border:1.5px solid #e2e8f0;
    background:#f8fafc;font-size:12px;font-weight:800;color:#475569;
    cursor:pointer;display:inline-flex;align-items:center;gap:6px;
    text-decoration:none;transition:all .15s;white-space:nowrap
}
.co-tab:hover{background:#f0eeff;border-color:#c4b5fd;color:var(--cm2)}
.co-tab.active{background:var(--cm3);border-color:var(--cm);color:var(--cm2)}
.co-tab .co-cnt{
    min-width:20px;height:20px;border-radius:6px;background:rgba(99,102,241,.15);
    color:var(--cm2);font-size:10px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;padding:0 5px
}
.co-tab.active .co-cnt{background:var(--cm2);color:#fff}

/* ── Filters ─────────────────────────────────────────────────── */
.co-filters{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:12px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.co-field{display:grid;gap:4px}
.co-field label{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em}
.co-input,.co-select{height:36px;padding:0 12px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:12px;font-weight:700;color:#1e293b;background:#f8fafc;outline:none;font-family:inherit;box-sizing:border-box}
.co-input:focus,.co-select:focus{border-color:var(--cm);background:#fff}
.co-srch{position:relative}
.co-srch i{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:14px}
.co-srch .co-input{padding-left:32px}
.co-btn{min-height:36px;padding:0 16px;border-radius:9px;border:none;background:var(--cm);color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px}
.co-btn-reset{min-height:36px;padding:0 12px;border-radius:9px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;text-decoration:none;display:flex;align-items:center;gap:5px}

/* ── Table ───────────────────────────────────────────────────── */
.co-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.04)}
.co-card-head{padding:14px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.co-card-head h3{font-size:14px;font-weight:800;color:#1e293b;margin:0;display:flex;align-items:center;gap:7px}
.co-table-wrap{overflow-x:auto}
.co-table{width:100%;border-collapse:collapse;font-size:12px;min-width:860px}
.co-table th{padding:10px 14px;text-align:left;font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.co-table td{padding:11px 14px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.co-table tr:last-child td{border-bottom:none}
.co-table tr:hover td{background:#f8f7ff}
.co-empty{padding:48px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.co-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.3}
.co-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:800}
.co-badge:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.s-pending{background:#fffbeb;color:#d97706}
.s-depot{background:#eff6ff;color:#2563eb}
.s-delivery{background:#f0f9ff;color:#0284c7}
.s-delivered{background:#f0fdf4;color:#16a34a}
.s-return{background:#fef2f2;color:#dc2626}
.s-verify{background:#fff7ed;color:#ea580c}
.s-other{background:#f8fafc;color:#64748b}
.co-shipper-chip{display:inline-flex;align-items:center;gap:5px;background:#f5f3ff;color:#4f46e5;border-radius:8px;padding:2px 8px;font-size:11px;font-weight:800}
.co-pagination{padding:14px 20px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid #f1f5f9;font-size:12px;font-weight:700;color:#64748b;flex-wrap:wrap;gap:8px}
</style>
@endpush

@section('content')
@php
    $sf = $filters ?? [];
    $statusGroups = [
        'all'       => ['label' => 'Toutes', 'icon' => 'ti-packages',     'color' => '#6366f1'],
        'pending'   => ['label' => 'En attente', 'icon' => 'ti-clock-hour-4', 'color' => '#d97706'],
        'depot'     => ['label' => 'Au dépôt',   'icon' => 'ti-building-warehouse', 'color' => '#2563eb'],
        'delivery'  => ['label' => 'En livraison','icon' => 'ti-motorbike',  'color' => '#0284c7'],
        'delivered' => ['label' => 'Livrés',     'icon' => 'ti-circle-check','color' => '#16a34a'],
        'returns'   => ['label' => 'Retours',    'icon' => 'ti-arrow-back-up','color' => '#dc2626'],
        'verify'    => ['label' => 'À vérifier', 'icon' => 'ti-eye-question','color' => '#ea580c'],
    ];
    $statusToGroup = [
        'En attente' => 'pending',
        'Au dépôt'   => 'depot',
        'En livraison' => 'delivery',
        'Livré'      => 'delivered',
        'Retour'     => 'returns', 'Retour dépôt' => 'returns', 'Retour final' => 'returns', 'Retour reçu' => 'returns', 'Retourné' => 'returns',
        'À vérifier' => 'verify',
    ];
    $groupCounts = [];
    $total = 0;
    foreach (($statusCounts ?? []) as $st => $cnt) {
        $g = $statusToGroup[$st] ?? 'other';
        $groupCounts[$g] = ($groupCounts[$g] ?? 0) + $cnt;
        $total += $cnt;
    }
    $groupCounts['all'] = $total;

    $statusBadgeClass = fn($s) => match($s) {
        'En attente'  => 's-pending',
        'Au dépôt'    => 's-depot',
        'En livraison'=> 's-delivery',
        'Livré'       => 's-delivered',
        'Retour','Retour dépôt','Retour final','Retour reçu','Retourné' => 's-return',
        'À vérifier'  => 's-verify',
        default       => 's-other',
    };
@endphp

{{-- ── Tabs par statut ──────────────────────────────────────── --}}
<div class="co-tabs">
    @foreach($statusGroups as $key => $info)
        @php $cnt = $groupCounts[$key] ?? 0; @endphp
        <a href="{{ route('commercial.orders', array_merge(request()->except(['status','page']), ['status' => $key])) }}"
           class="co-tab {{ ($sf['statusFilter'] ?? 'all') === $key ? 'active' : '' }}">
            <i class="ti {{ $info['icon'] }}" style="color:{{ $info['color'] }}"></i>
            {{ $info['label'] }}
            @if($cnt > 0)<span class="co-cnt">{{ number_format($cnt,0,',',' ') }}</span>@endif
        </a>
    @endforeach
</div>

{{-- ── Filtres ──────────────────────────────────────────────── --}}
<form method="GET" action="{{ route('commercial.orders') }}" class="co-filters">
    <input type="hidden" name="status" value="{{ $sf['statusFilter'] ?? 'all' }}">

    <div class="co-field co-srch" style="flex:2;min-width:200px">
        <label>Recherche</label>
        <i class="ti ti-search"></i>
        <input type="text" name="q" value="{{ $sf['search'] ?? '' }}" class="co-input" placeholder="Client, téléphone, code-barres, expéditeur...">
    </div>

    <div class="co-field">
        <label>Expéditeur</label>
        <select name="shipper_id" class="co-select" style="min-width:160px">
            <option value="">Tous les expéditeurs</option>
            @foreach($shippers as $sh)
                <option value="{{ $sh->id }}" {{ ($sf['shipperId'] ?? '') == $sh->id ? 'selected' : '' }}>{{ $sh->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="co-field">
        <label>Du</label>
        <input type="date" name="date_from" value="{{ $sf['dateFrom'] ?? '' }}" class="co-input" style="min-width:140px">
    </div>

    <div class="co-field">
        <label>Au</label>
        <input type="date" name="date_to" value="{{ $sf['dateTo'] ?? '' }}" class="co-input" style="min-width:140px">
    </div>

    <div class="co-field" style="justify-content:flex-end;gap:6px;display:flex;flex-direction:row;align-items:flex-end">
        <button type="submit" class="co-btn"><i class="ti ti-filter"></i> Filtrer</button>
        @if(array_filter([$sf['search'] ?? '', $sf['shipperId'] ?? '', $sf['dateFrom'] ?? '', $sf['dateTo'] ?? '']))
            <a href="{{ route('commercial.orders', ['status' => $sf['statusFilter'] ?? 'all']) }}" class="co-btn-reset">
                <i class="ti ti-x"></i>
            </a>
        @endif
    </div>
</form>

{{-- ── Table commandes ─────────────────────────────────────── --}}
<div class="co-card">
    <div class="co-card-head">
        <h3>
            <i class="ti ti-packages" style="color:var(--cm)"></i>
            Commandes
            <span style="font-size:11px;font-weight:700;color:#94a3b8;background:#f1f5f9;padding:2px 8px;border-radius:6px;margin-left:4px">
                {{ $orders->total() }} résultat(s)
            </span>
        </h3>
    </div>

    @if($orders->isNotEmpty())
    <div class="co-table-wrap">
        <table class="co-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Expéditeur</th>
                    <th>Ville</th>
                    <th>Total</th>
                    <th>Statut</th>
                    <th>Paiement</th>
                    <th>Type colis</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                <tr>
                    <td style="font-weight:800;color:#94a3b8;font-size:11px">#{{ $order->id }}</td>
                    <td>
                        <div style="font-weight:800;color:#1e293b;font-size:13px">{{ $order->client_name }}</div>
                        <div style="font-size:10px;color:#94a3b8;font-weight:600">{{ $order->phone }}</div>
                    </td>
                    <td>
                        @if($order->shipper)
                            <a href="{{ route('commercial.shippers.show', $order->shipper_id) }}" class="co-shipper-chip" style="text-decoration:none">
                                <i class="ti ti-building-store" style="font-size:12px"></i>
                                {{ $order->shipper->name }}
                            </a>
                        @else
                            <span style="color:#94a3b8;font-size:11px">—</span>
                        @endif
                    </td>
                    <td style="font-weight:700;color:#64748b">{{ $order->city ?: '—' }}</td>
                    <td>
                        <strong style="font-size:13px;color:#0d9488">{{ number_format((float)$order->total, 2, ',', ' ') }}</strong>
                        <span style="font-size:10px;color:#94a3b8;font-weight:700"> DT</span>
                    </td>
                    <td>
                        <span class="co-badge {{ $statusBadgeClass($order->order_status) }}">{{ $order->order_status }}</span>
                    </td>
                    <td>
                        @php $ps = $order->payment_status ?? '—'; @endphp
                        <span style="font-size:11px;font-weight:800;color:#{{ $ps === 'Payé' ? '16a34a' : '64748b' }}">{{ $ps }}</span>
                    </td>
                    <td style="font-size:11px;font-weight:700;color:#64748b">{{ $order->package_type ?? '—' }}</td>
                    <td style="font-size:11px;font-weight:700;color:#94a3b8;white-space:nowrap">
                        {{ $order->created_at?->format('d/m/Y') }}<br>
                        <span style="font-size:10px">{{ $order->created_at?->format('H:i') }}</span>
                    </td>
                    <td>
                        <a href="{{ route('commercial.shippers.show', $order->shipper_id ?? 0) }}"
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
    @if($orders->hasPages())
    <div class="co-pagination">
        <span>{{ $orders->firstItem() }}–{{ $orders->lastItem() }} sur {{ $orders->total() }}</span>
        <div style="display:flex;gap:4px">
            @if($orders->onFirstPage())
                <span style="padding:4px 10px;border:1px solid #e2e8f0;border-radius:8px;color:#94a3b8">&laquo;</span>
            @else
                <a href="{{ $orders->previousPageUrl() }}" style="padding:4px 10px;border:1px solid #e2e8f0;border-radius:8px;color:#475569;text-decoration:none">&laquo;</a>
            @endif
            @foreach($orders->links()->elements as $element)
                @if(is_string($element))
                    <span style="padding:4px 10px;color:#94a3b8">{{ $element }}</span>
                @endif
                @if(is_array($element))
                    @foreach($element as $page => $url)
                        @if($page == $orders->currentPage())
                            <span style="padding:4px 10px;border:1px solid var(--cm);border-radius:8px;background:var(--cm3);color:var(--cm2);font-weight:800">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" style="padding:4px 10px;border:1px solid #e2e8f0;border-radius:8px;color:#475569;text-decoration:none">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if($orders->hasMorePages())
                <a href="{{ $orders->nextPageUrl() }}" style="padding:4px 10px;border:1px solid #e2e8f0;border-radius:8px;color:#475569;text-decoration:none">&raquo;</a>
            @else
                <span style="padding:4px 10px;border:1px solid #e2e8f0;border-radius:8px;color:#94a3b8">&raquo;</span>
            @endif
        </div>
    </div>
    @endif
    @else
        <div class="co-empty">
            <i class="ti ti-packages"></i>
            Aucune commande trouvée pour ce filtre
        </div>
    @endif
</div>
@endsection
