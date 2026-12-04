@extends('layouts.hr')

@section('title', 'Équipes')
@section('page-title', 'Équipes')
@section('page-subtitle', 'Vue structurée par catégorie — indépendants, salariés et encadrement')

@section('content')
@include('hr._style')

@php
    // Groupes exclusifs — les rôles admin/super_admin sont exclus de l'affichage
    $allItems = $employees->getCollection()
        ->filter(fn($e) => !in_array($e->role, ['admin', 'super_admin']));

    $groups = [
        'independent' => [
            'label'  => 'Livreurs indépendants',
            'icon'   => 'ti-motorbike',
            'color'  => '#6c4cff',
            'bg'     => '#efeaff',
            'roles'  => ['livreur_prive', 'driver'],
            'items'  => $allItems->filter(fn($e) => in_array($e->role, ['livreur_prive','driver'])),
        ],
        'salaried' => [
            'label'  => 'Livreurs salariés',
            'icon'   => 'ti-truck-delivery',
            'color'  => '#3b82f6',
            'bg'     => '#eff6ff',
            'roles'  => ['livreur'],
            'items'  => $allItems->filter(fn($e) => $e->role === 'livreur'),
        ],
        'depot' => [
            'label'  => 'Équipe entrepôt',
            'icon'   => 'ti-building-warehouse',
            'color'  => '#f59e0b',
            'bg'     => '#fffbeb',
            'roles'  => ['chef_stock','agent_stock','magasinier'],
            'items'  => $allItems->filter(fn($e) => in_array($e->role, ['chef_stock','agent_stock','magasinier'])),
        ],
        'office' => [
            'label'  => 'Personnel bureau',
            'icon'   => 'ti-briefcase',
            'color'  => '#22c55e',
            'bg'     => '#ecfdf3',
            'roles'  => ['manager','rh','financier','service_client'],
            'items'  => $allItems->filter(fn($e) => in_array($e->role, ['manager','rh','financier','service_client'])),
        ],
    ];

    $roleLabel = fn(string $role): string => match($role) {
        'livreur_prive' => 'Indépendant',
        'driver'        => 'Driver',
        'livreur'       => 'Livreur',
        'chef_stock'    => 'Chef dépôt',
        'agent_stock'   => 'Agent stock',
        'magasinier'    => 'Magasinier',
        'manager'       => 'Manager',
        'rh'            => 'RH',
        'financier'     => 'Financier',
        'service_client'=> 'Service client',
        default         => ucfirst(str_replace('_', ' ', $role)),
    };
@endphp

<style>
.emp-page{display:grid;gap:16px}
.emp-topbar{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:16px 20px;background:#fff;border:1px solid #edf2f7;border-radius:18px}
.emp-topbar-left h2{font-size:16px;font-weight:900;color:#101828;letter-spacing:-.02em}
.emp-topbar-left p{font-size:11px;font-weight:600;color:#94a3b8;margin-top:2px}
.emp-search-form{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.emp-group{background:#fff;border:1px solid #edf2f7;border-radius:18px;overflow:hidden}
.emp-group-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 18px;border-bottom:1px solid #f1f5f9;cursor:pointer;user-select:none}
.emp-group-head:hover{background:#fafbff}
.emp-group-title{display:flex;align-items:center;gap:10px}
.emp-group-icon{width:36px;height:36px;border-radius:11px;display:grid;place-items:center;font-size:16px;flex-shrink:0}
.emp-group-label{font-size:13px;font-weight:800;color:#101828}
.emp-group-right{display:flex;align-items:center;gap:10px}
.emp-group-count{display:inline-flex;align-items:center;min-height:24px;padding:0 10px;border-radius:999px;font-size:10px;font-weight:900}
.emp-group-chevron{font-size:16px;color:#94a3b8;transition:transform .2s}
.emp-group[open] .emp-group-chevron{transform:rotate(180deg)}

/* Table */
.emp-table-wrap{overflow-x:auto}
.emp-table{width:100%;border-collapse:separate;border-spacing:0}
.emp-table th{padding:10px 14px;background:#f8fafc;border-bottom:1px solid #edf2f7;text-align:left;font-size:9.5px;font-weight:900;color:#94a3b8;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap}
.emp-table td{padding:13px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:11px;font-weight:600;color:#344054}
.emp-table tr:last-child td{border-bottom:none}
.emp-table tr:hover td{background:#fafaff}

/* User cell */
.emp-user{display:flex;align-items:center;gap:10px}
.emp-av{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;font-size:12px;font-weight:900;flex-shrink:0;overflow:hidden}
.emp-av img{width:100%;height:100%;object-fit:cover}
.emp-user-name{display:block;font-size:11.5px;font-weight:800;color:#101828}
.emp-user-email{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:1px}

/* Pills */
.emp-pill{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;font-size:9px;font-weight:900}
.emp-pill.active{background:#ecfdf3;color:#16a34a}
.emp-pill.inactive{background:#fff1f2;color:#ef4444}
.emp-pill.role{background:#f1f5f9;color:#475467}

/* Contract badge */
.emp-contract{display:block;font-size:10.5px;font-weight:800;color:#101828}
.emp-contract small{display:block;font-size:9px;font-weight:600;color:#94a3b8;margin-top:1px}

/* Link */
.emp-view-btn{display:inline-flex;align-items:center;gap:5px;min-height:30px;padding:0 10px;border-radius:9px;background:#f5f3ff;color:#5f38f5;font-size:10px;font-weight:800;text-decoration:none;border:1px solid #e5e0ff}
.emp-view-btn:hover{background:#ede9ff}

/* Empty */
.emp-empty{padding:24px;text-align:center;color:#94a3b8;font-size:11px;font-weight:700}

/* Pagination row */
.emp-pagination-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 18px;border-top:1px solid #f1f5f9;font-size:11px;font-weight:700;color:#94a3b8}

/* Summary bar */
.emp-summary-bar{display:flex;gap:12px;flex-wrap:wrap;padding:12px 18px;background:#f9fafb;border-bottom:1px solid #f1f5f9}
.emp-summary-item{display:flex;align-items:center;gap:6px;font-size:10.5px;font-weight:700;color:#64748b}
.emp-summary-item strong{color:#101828;font-weight:900}
</style>

<div class="emp-page">

    {{-- Top bar with search --}}
    <div class="emp-topbar">
        <div class="emp-topbar-left">
            <h2>Équipes Wassili Route</h2>
            <p>{{ $employees->total() }} collaborateurs · {{ $employees->total() - $allItems->count() }} administrateurs masqués</p>
        </div>
        <div class="emp-search-form">
            <form method="GET" action="{{ request()->url() }}" style="display:flex;gap:8px;align-items:center">
                <input type="text" name="q" class="hr-input" value="{{ $q }}" placeholder="Nom ou email…" style="min-width:220px">
                <button class="hr-btn" type="submit"><i class="ti ti-search"></i> Rechercher</button>
                @if($q)
                    <a href="{{ request()->url() }}" class="hr-btn-secondary"><i class="ti ti-x"></i> Effacer</a>
                @endif
            </form>
            <a href="{{ route('hr.organigram.index') }}" class="hr-btn-secondary">
                <i class="ti ti-sitemap"></i> Organigramme
            </a>
        </div>
    </div>

    {{-- One section per group --}}
    @foreach($groups as $key => $group)
        @if($group['items']->isNotEmpty() || true)
        <details class="emp-group" @if($group['items']->isNotEmpty()) open @endif>
            <summary class="emp-group-head" style="list-style:none">
                <div class="emp-group-title">
                    <div class="emp-group-icon" style="background:{{ $group['bg'] }};color:{{ $group['color'] }}">
                        <i class="ti {{ $group['icon'] }}"></i>
                    </div>
                    <span class="emp-group-label">{{ $group['label'] }}</span>
                    <span class="emp-group-count" style="background:{{ $group['bg'] }};color:{{ $group['color'] }}">
                        {{ $group['items']->count() }}
                    </span>
                </div>
                <div class="emp-group-right">
                    <i class="ti ti-chevron-down emp-group-chevron"></i>
                </div>
            </summary>

            @if($group['items']->isEmpty())
                <div class="emp-empty">Aucun collaborateur dans cette catégorie.</div>
            @else
                <div class="emp-table-wrap">
                    <table class="emp-table">
                        <thead>
                            <tr>
                                <th>Collaborateur</th>
                                <th>Rôle</th>
                                <th>Dépôt(s)</th>
                                <th>Contrat</th>
                                <th>Salaire réf.</th>
                                <th>Statut</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group['items'] as $employee)
                                @php
                                    $contract = $employee->hrContracts->first();
                                    $salary   = $employee->hrPayrollProfile?->base_salary ?? $employee->net_salary ?? 0;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="emp-user">
                                            <div class="emp-av" style="background:{{ $group['bg'] }};color:{{ $group['color'] }}">
                                                @if($employee->profile_photo_path)
                                                    <img src="{{ asset('storage/' . $employee->profile_photo_path) }}" alt="{{ $employee->name }}">
                                                @else
                                                    {{ strtoupper(mb_substr($employee->name, 0, 1)) }}
                                                @endif
                                            </div>
                                            <div>
                                                <span class="emp-user-name">{{ $employee->name }}</span>
                                                <span class="emp-user-email">{{ $employee->email }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="emp-pill role">{{ $roleLabel($employee->role) }}</span></td>
                                    <td>{{ $employee->depots->pluck('code')->filter()->join(' · ') ?: '—' }}</td>
                                    <td>
                                        @if($contract)
                                            <span class="emp-contract">
                                                {{ strtoupper($contract->contract_type ?? 'N/A') }}
                                                <small>{{ $contract->start_date?->format('d/m/Y') ?? '—' }}</small>
                                            </span>
                                        @else
                                            <span style="color:#94a3b8;font-size:10px">Non défini</span>
                                        @endif
                                    </td>
                                    <td>
                                        <strong style="font-size:11.5px;font-weight:900;color:#101828">
                                            {{ number_format((float)$salary, 2, ',', ' ') }} DT
                                        </strong>
                                    </td>
                                    <td>
                                        <span class="emp-pill {{ $employee->status === 'active' ? 'active' : 'inactive' }}">
                                            {{ $employee->status === 'active' ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if(in_array($employee->role, ['livreur_prive','driver','livreur']))
                                            <a href="{{ route('hr.drivers.show', $employee) }}" class="emp-view-btn">
                                                <i class="ti ti-eye"></i> Fiche
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </details>
        @endif
    @endforeach

    {{-- Pagination --}}
    @if($employees->hasPages())
        <div style="background:#fff;border:1px solid #edf2f7;border-radius:18px">
            <div class="emp-pagination-row">
                <span>{{ $employees->firstItem() }}–{{ $employees->lastItem() }} sur {{ $employees->total() }} collaborateurs</span>
                <div>{{ $employees->links() }}</div>
            </div>
        </div>
    @endif
</div>
@endsection
