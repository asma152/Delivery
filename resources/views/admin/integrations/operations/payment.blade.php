@extends('layouts.admin')

@section('title', 'Paiements — ' . \Illuminate\Support\Str::title($integration->name))

@section('content')
@include('admin.integrations._style')

<style>
/* ── Page ──────────────────────────────────────────────────── */
.ip-page{display:grid;gap:16px;min-width:0}

/* ── Header gradient ───────────────────────────────────────── */
.ip-header{
    background:linear-gradient(135deg,#2e2161,#4f46e5);
    border-radius:16px;padding:22px 24px;color:#fff;
    display:flex;align-items:center;justify-content:space-between;
    gap:14px;flex-wrap:wrap;position:relative;overflow:hidden;
    box-shadow:0 8px 24px rgba(46,33,97,.3)
}
.ip-header::before{content:'';position:absolute;top:-50px;right:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06);pointer-events:none}
.ip-header-left{position:relative;z-index:1}
.ip-header-logo{display:flex;align-items:center;gap:12px;margin-bottom:6px}
.ip-header-logo img{height:32px;border-radius:8px;background:rgba(255,255,255,.15);padding:4px 8px;border:1px solid rgba(255,255,255,.2)}
.ip-header h1{font-size:20px;font-weight:900;margin:0 0 4px;color:#fff}
.ip-header p{font-size:12px;color:rgba(255,255,255,.8);margin:0;font-weight:500}
.ip-header-btns{display:flex;gap:8px;flex-wrap:wrap;position:relative;z-index:1}
.ip-btn{
    min-height:40px;padding:0 16px;border-radius:10px;border:none;
    font-size:13px;font-weight:800;cursor:pointer;
    display:inline-flex;align-items:center;gap:7px;
    text-decoration:none;white-space:nowrap;transition:all .15s
}
.ip-btn.white{background:#fff;color:#4f46e5;box-shadow:0 4px 14px rgba(0,0,0,.15)}
.ip-btn.white:hover{background:#f5f3ff;box-shadow:0 6px 20px rgba(0,0,0,.2);transform:translateY(-1px)}
.ip-btn.glass{background:rgba(255,255,255,.15);border:1.5px solid rgba(255,255,255,.3);color:#fff}
.ip-btn.glass:hover{background:rgba(255,255,255,.25);border-color:rgba(255,255,255,.5)}

/* ── Alertes session ────────────────────────────────────────── */
.ip-alert-ok{padding:14px 16px;border-radius:12px;background:#ecfdf3;border:1px solid #bbf7d0;color:#047857;font-weight:800;font-size:13px}
.ip-alert-err{padding:14px 16px;border-radius:12px;background:#fff1f2;border:1px solid #fecdd3;color:#be123c;font-weight:800;font-size:13px}

/* ── Toolbar ────────────────────────────────────────────────── */
.ip-toolbar-card{
    background:#fff;border:1px solid #e2e8f0;border-radius:14px;
    padding:14px 18px;display:flex;align-items:center;
    justify-content:space-between;gap:12px;flex-wrap:wrap;
    box-shadow:0 2px 10px rgba(15,23,42,.04)
}
.ip-search-wrap{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.ip-input{
    height:40px;border:1.5px solid #e2e8f0;border-radius:10px;
    padding:0 12px;font-size:13px;font-weight:600;color:#1e293b;
    background:#f8fafc;outline:none;transition:border .15s
}
.ip-input:focus{border-color:#4f46e5;background:#fff;box-shadow:0 0 0 3px rgba(79,70,229,.1)}
.ip-input.wide{min-width:240px}
.ip-search-btn{
    height:40px;padding:0 14px;border-radius:10px;border:none;
    background:#4f46e5;color:#fff;font-size:13px;font-weight:800;
    cursor:pointer;display:inline-flex;align-items:center;gap:6px
}
.ip-eligible-link{
    height:40px;padding:0 14px;border-radius:10px;border:1.5px solid #e2e8f0;
    background:#fff;color:#334155;font-size:13px;font-weight:800;
    display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:all .15s
}
.ip-eligible-link:hover{background:#f0eeff;border-color:#c4b5fd;color:#4f46e5}

/* ── Table card ─────────────────────────────────────────────── */
.ip-table-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05);overflow:hidden}
.ip-table-head{padding:14px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.ip-table-head h2{margin:0;font-size:14px;font-weight:800;color:#1e293b;display:flex;align-items:center;gap:7px}
.ip-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
.ip-table{width:100%;border-collapse:collapse;min-width:860px}
.ip-table th{
    padding:10px 14px;text-align:left;font-size:10px;font-weight:900;
    text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;
    background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap
}
.ip-table td{padding:13px 14px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle;font-size:13px}
.ip-table tr:last-child td{border-bottom:none}
.ip-table tr:hover td{background:#faf8ff}

/* ── Chips ──────────────────────────────────────────────────── */
.ip-chip{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:7px;font-size:11px;font-weight:800}
.ip-chip.ok{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.ip-chip.blue{background:#dbeafe;color:#1e40af;border:1px solid #93c5fd}
.ip-chip.gray{background:#f1f5f9;color:#475569;border:1px solid #cbd5e1}
.ip-chip.warn{background:#fffbeb;color:#d97706;border:1px solid #fde68a}

/* ── Actions icônes ─────────────────────────────────────────── */
.ip-icon-btn{
    width:34px;height:34px;border-radius:9px;border:1px solid #e2e8f0;
    background:#f8fafc;color:#475569;display:inline-flex;align-items:center;justify-content:center;
    text-decoration:none;font-size:16px;transition:all .15s;cursor:pointer
}
.ip-icon-btn:hover{background:#ede9fe;border-color:#c4b5fd;color:#4f46e5}

/* ── Footer ─────────────────────────────────────────────────── */
.ip-footer{
    padding:12px 20px;border-top:1px solid #f1f5f9;background:#fafbff;
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap
}
.ip-footer-count{font-size:12px;font-weight:700;color:#64748b}

/* ── Empty ──────────────────────────────────────────────────── */
.ip-empty{padding:48px 24px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.ip-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.3}

/* ── Responsive ─────────────────────────────────────────────── */
@media(max-width:700px){
    .ip-header{flex-direction:column;align-items:flex-start}
    .ip-toolbar-card{flex-direction:column;align-items:stretch}
    .ip-search-wrap{flex-direction:column}
    .ip-input.wide{min-width:0;width:100%}
}
</style>

<div class="ip-page">

    {{-- Alertes session --}}
    @if(session('success'))
        <div class="ip-alert-ok"><i class="ti ti-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="ip-alert-err"><i class="ti ti-alert-circle"></i> {{ $errors->first() }}</div>
    @endif

    {{-- HEADER ──────────────────────────────────────────────────── --}}
    <div class="ip-header">
        <div class="ip-header-left">
            <div class="ip-header-logo">
                @if($integration->logo_path)
                    <img src="{{ asset('storage/' . $integration->logo_path) }}" alt="{{ $integration->name }}">
                @endif
                <span style="font-size:11px;font-weight:800;background:rgba(255,255,255,.15);padding:3px 10px;border-radius:6px;letter-spacing:.04em">PAIEMENTS</span>
            </div>
            <h1><i class="ti ti-cash-banknote" style="margin-right:8px"></i>{{ \Illuminate\Support\Str::title($integration->name) }}</h1>
            <p>Opérations de paiement partenaire — confirmation et suivi des lots</p>
        </div>
        <div class="ip-header-btns">
            <a class="ip-btn glass" href="{{ route('admin.integrations.operations', [$integration, 'payment']) }}">
                <i class="ti ti-list-search"></i> Éligibles
                @if($eligibleCount > 0)
                    <span style="background:rgba(255,255,255,.25);padding:1px 7px;border-radius:5px">{{ $eligibleCount }}</span>
                @endif
            </a>
            <a class="ip-btn white" href="{{ route('admin.integrations.operations.payment.create', $integration) }}">
                <i class="ti ti-file-upload"></i> Importer un paiement
            </a>
            <form method="POST" action="{{ route('admin.integrations.operations.create', [$integration, 'payment']) }}" style="margin:0">
                @csrf
                <button class="ip-btn glass" type="submit">
                    <i class="ti ti-barcode"></i> Scanner en direct
                </button>
            </form>
        </div>
    </div>

    {{-- TOOLBAR ─────────────────────────────────────────────────── --}}
    <div class="ip-toolbar-card">
        <form class="ip-search-wrap" method="GET" action="{{ route('admin.integrations.operations', [$integration, 'payment']) }}">
            <input class="ip-input wide" name="q" value="{{ $search }}" placeholder="Rechercher par ID opération, commande...">
            <select class="ip-input" name="visibility" onchange="this.form.submit()">
                <option value="all"    @selected($visibility === 'all')>Tous les statuts</option>
                <option value="open"   @selected($visibility === 'open')>Ouvertes</option>
                <option value="closed" @selected($visibility === 'closed')>Clôturées</option>
            </select>
            <button class="ip-search-btn" type="submit"><i class="ti ti-search"></i></button>
        </form>
        <a class="ip-eligible-link" href="{{ route('admin.integrations.eligible', [$integration, 'payment']) }}">
            <i class="ti ti-list-check"></i> Commandes éligibles
        </a>
    </div>

    {{-- TABLE ───────────────────────────────────────────────────── --}}
    <div class="ip-table-card">
        <div class="ip-table-head">
            <h2>
                <i class="ti ti-layers-intersect" style="color:#4f46e5"></i>
                Opérations de paiement
            </h2>
            <span style="font-size:12px;font-weight:800;background:#ede9fe;color:#4f46e5;padding:3px 10px;border-radius:8px">
                {{ $operations->total() }} opération(s)
            </span>
        </div>

        @if($operations->isEmpty())
            <div class="ip-empty">
                <i class="ti ti-cash-off"></i>
                Aucune opération de paiement trouvée.
            </div>
        @else
            <div class="ip-table-wrap">
                <table class="ip-table">
                    <thead>
                        <tr>
                            <th>ID opération</th>
                            <th>Statut</th>
                            <th>Commandes</th>
                            <th>Ouvert le</th>
                            <th>Résumé financier</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($operations as $operation)
                            <tr>
                                <td>
                                    <strong style="font-size:14px;color:#1e293b">#{{ $operation->id }}</strong>
                                </td>
                                <td>
                                    <span class="ip-chip gray">
                                        <i class="ti ti-cash"></i> Paiement partenaire
                                    </span>
                                </td>
                                <td>
                                    <span class="ip-chip ok">
                                        <i class="ti ti-package"></i> {{ $operation->orders_count }} colis
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size:12px;font-weight:700;color:#1e293b">
                                        {{ optional($operation->opened_at)->format('d/m/Y H:i') ?: '—' }}
                                    </div>
                                    @if($operation->openedBy)
                                        <div style="font-size:11px;color:#94a3b8;margin-top:2px;font-weight:600">
                                            par {{ $operation->openedBy->name }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-size:13px;font-weight:900;color:#1e293b">
                                        {{ number_format((float) $operation->total_amount, 2) }} DT
                                        @if(!empty($operation->summary['confirmed_amount']))
                                            <span class="ip-chip blue" style="margin-left:4px">
                                                {{ number_format((float) $operation->summary['confirmed_amount'], 2) }} DT confirmés
                                            </span>
                                        @endif
                                    </div>
                                    @if(isset($operation->delivered_count))
                                        <div style="font-size:11px;color:#16a34a;font-weight:700;margin-top:3px">
                                            {{ $operation->delivered_count }} livré(s)
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span style="font-size:12px;color:#64748b">{{ $operation->notes ?: '—' }}</span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px">
                                        <a class="ip-icon-btn" target="_blank"
                                           href="{{ route('admin.integrations.operations.print', [$integration, 'payment', $operation]) }}"
                                           title="Imprimer">
                                            <i class="ti ti-printer"></i>
                                        </a>
                                        <a class="ip-icon-btn"
                                           href="{{ route('admin.integrations.operations.show', [$integration, 'payment', $operation]) }}"
                                           title="Voir détail">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ip-footer">
                <span class="ip-footer-count">{{ $operations->total() }} opération(s) · Page {{ $operations->currentPage() }}/{{ $operations->lastPage() }}</span>
                <div>{{ $operations->links() }}</div>
            </div>
        @endif
    </div>

</div>
@endsection
