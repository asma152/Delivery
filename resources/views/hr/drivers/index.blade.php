@extends('layouts.hr')

@section('title', 'Livreurs')
@section('page-title', 'Livreurs')
@section('page-subtitle', 'Gestion RH des livreurs, salaires, contrats et affectations.')

@section('content')
<style>
.hr-drivers-page{
    display:grid;
    gap:18px;
    font-family:'Poppins','Segoe UI',sans-serif;
}

.hr-drivers-card{
    background:#fff;
    border:1px solid #edf0f5;
    border-radius:24px;
    box-shadow:0 18px 40px rgba(15,23,42,.04);
}

.hr-drivers-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    flex-wrap:wrap;
    padding:18px 20px;
}

.hr-drivers-title{
    display:flex;
    align-items:center;
    gap:12px;
}

.hr-drivers-title h2{
    margin:0;
    font-size:16px;
    font-weight:950;
    color:#101828;
}

.hr-drivers-count{
    display:inline-flex;
    align-items:center;
    min-height:26px;
    padding:0 10px;
    border-radius:999px;
    background:#f0edff;
    color:#5f38f5;
    font-size:11px;
    font-weight:900;
}

.hr-drivers-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
}

.hr-driver-btn,
.hr-driver-btn-secondary{
    min-height:40px;
    border-radius:13px;
    padding:0 14px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    font-size:11px;
    font-weight:900;
    text-decoration:none;
    border:1px solid #dbe4ef;
}

.hr-driver-btn{
    border:0;
    background:linear-gradient(135deg,#5f38f5,#7b61ff);
    color:#fff;
    box-shadow:0 14px 28px rgba(95,56,245,.18);
}

.hr-driver-btn-secondary{
    background:#fff;
    color:#344054;
}

.hr-drivers-filter{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
    padding:0 20px 16px;
}

.hr-driver-search{
    display:flex;
    align-items:center;
    gap:10px;
    min-width:320px;
    height:42px;
    border:1px solid #dde4ee;
    border-radius:14px;
    padding:0 13px;
    background:#fff;
}

.hr-driver-search i{
    color:#667085;
}

.hr-driver-search input{
    border:0;
    outline:0;
    width:100%;
    font-size:12px;
    font-weight:700;
    color:#344054;
}

.hr-driver-filter-left{
    display:flex;
    align-items:center;
    gap:8px;
    color:#667085;
    font-size:11px;
    font-weight:800;
}

.hr-driver-filter-left select{
    height:34px;
    border:1px solid #dde4ee;
    border-radius:10px;
    background:#fff;
    padding:0 10px;
    font-weight:800;
}

.hr-drivers-table-wrap{
    overflow:auto;
}

.hr-drivers-table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    min-width:1120px;
}

.hr-drivers-table th{
    padding:13px 16px;
    background:#f8fafc;
    border-top:1px solid #eef2f7;
    border-bottom:1px solid #eef2f7;
    color:#667085;
    font-size:10px;
    font-weight:950;
    text-transform:uppercase;
    letter-spacing:.08em;
    text-align:left;
}

.hr-drivers-table td{
    padding:15px 16px;
    border-bottom:1px solid #eef2f7;
    vertical-align:middle;
    color:#344054;
    font-size:12px;
    font-weight:700;
}

.hr-drivers-table tr:hover td{
    background:#fcfcff;
}

.hr-driver-user{
    display:flex;
    align-items:center;
    gap:12px;
    min-width:0;
}

.hr-driver-avatar{
    width:38px;
    height:38px;
    border-radius:50%;
    display:grid;
    place-items:center;
    overflow:hidden;
    color:#fff;
    font-weight:950;
    font-size:14px;
    flex-shrink:0;
}

.hr-driver-avatar img{
    width:100%;
    height:100%;
    object-fit:cover;
}

.hr-driver-avatar.purple{background:#6c4cff}
.hr-driver-avatar.green{background:#26a269}
.hr-driver-avatar.orange{background:#ff7a00}
.hr-driver-avatar.gray{background:#667085}
.hr-driver-avatar.blue{background:#2563eb}

.hr-driver-user strong{
    display:block;
    color:#101828;
    font-size:12px;
    font-weight:950;
    line-height:1.3;
}

.hr-driver-user span{
    display:block;
    margin-top:3px;
    color:#667085;
    font-size:10px;
    font-weight:800;
}

.hr-driver-main{
    display:block;
    color:#101828;
    font-size:12px;
    font-weight:950;
}

.hr-driver-sub{
    display:block;
    margin-top:4px;
    color:#667085;
    font-size:10px;
    font-weight:800;
}

.hr-driver-pill{
    display:inline-flex;
    align-items:center;
    min-height:22px;
    padding:0 9px;
    border-radius:999px;
    font-size:9.5px;
    font-weight:950;
}

.hr-driver-pill.active{
    background:#dcfce7;
    color:#16a34a;
}

.hr-driver-pill.inactive{
    background:#fee2e2;
    color:#dc2626;
}

.hr-driver-pill.delivery{
    background:#eef2ff;
    color:#4f46e5;
}

.hr-driver-score{
    display:flex;
    align-items:center;
    gap:10px;
}

.hr-driver-ring{
    --value:0;
    width:38px;
    height:38px;
    border-radius:50%;
    background:conic-gradient(#22c55e calc(var(--value) * 1%),#edf2f7 0);
    display:grid;
    place-items:center;
}

.hr-driver-ring span{
    width:29px;
    height:29px;
    border-radius:50%;
    background:#fff;
    display:grid;
    place-items:center;
    font-size:9px;
    font-weight:950;
    color:#101828;
}

.hr-driver-score strong{
    display:block;
    font-size:11px;
    font-weight:950;
    color:#101828;
}

.hr-driver-score small{
    display:block;
    margin-top:3px;
    color:#667085;
    font-size:9px;
    font-weight:800;
}

.hr-driver-money{
    color:#101828;
    font-size:14px;
    font-weight:950;
}

.hr-driver-date{
    display:flex;
    align-items:center;
    gap:6px;
    color:#101828;
    font-size:12px;
    font-weight:900;
}

.hr-driver-date i{
    color:#22c55e;
    font-size:9px;
}

.hr-driver-actions{
    display:flex;
    align-items:center;
    gap:8px;
}

.hr-driver-icon-btn{
    width:34px;
    height:34px;
    border:1px solid #e4e7ec;
    border-radius:10px;
    background:#fff;
    color:#344054;
    display:grid;
    place-items:center;
    text-decoration:none;
    font-size:16px;
}

.hr-drivers-footer{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
    padding:14px 20px 18px;
    color:#667085;
    font-size:11px;
    font-weight:800;
}

.hr-empty{
    padding:32px;
    text-align:center;
    color:#667085;
    font-weight:800;
}

@media(max-width:900px){
    .hr-driver-search{
        min-width:100%;
    }

    .hr-driver-btn,
    .hr-driver-btn-secondary{
        width:100%;
    }
}
</style>

<div class="hr-drivers-page">
    <section class="hr-drivers-card">
        <div class="hr-drivers-head">
            <div class="hr-drivers-title">
                <h2>Liste des livreurs</h2>
                <span class="hr-drivers-count">{{ number_format($employees->total(), 0, ',', ' ') }} livreur(s)</span>
            </div>

            <div class="hr-drivers-actions">
                <a href="{{ route('hr.drivers.create') }}" class="hr-driver-btn">
                    <i class="ti ti-plus"></i>
                    Nouveau livreur
                </a>

                <a href="#" class="hr-driver-btn-secondary">
                    <i class="ti ti-download"></i>
                    Exporter
                </a>

                <a href="#" class="hr-driver-btn-secondary">
                    <i class="ti ti-dots-vertical"></i>
                </a>
            </div>
        </div>

        <div class="hr-drivers-filter">
            <div class="hr-driver-filter-left">
                <span>Afficher</span>
                <select>
                    <option>10</option>
                    <option>15</option>
                    <option>25</option>
                    <option>50</option>
                </select>
                <span>résultats</span>
            </div>

            <form method="GET" action="{{ route('hr.drivers.index') }}" class="hr-driver-search">
                <i class="ti ti-search"></i>
                <input type="text" name="q" value="{{ $q }}" placeholder="Rechercher un livreur...">
            </form>
        </div>

        <div class="hr-drivers-table-wrap">
            <table class="hr-drivers-table">
                <thead>
                    <tr>
                        <th>Livreur</th>
                        <th>Compte</th>
                        <th>Véhicule</th>
                        <th>Dépôt</th>
                        <th>Performance</th>
                        <th>Salaire net</th>
                        <th>Date début</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($employees as $driver)
                        @php
                            $initial = strtoupper(mb_substr(trim((string) $driver->name), 0, 1));
                            $avatarColors = ['purple', 'green', 'orange', 'gray', 'blue'];
                            $avatarColor = $avatarColors[$loop->index % count($avatarColors)];

                            $primaryDepot = $driver->depots?->first();
                            $latestContract = $driver->hrContracts?->first();

                            $dateDebut = $latestContract?->start_date
                                ?? $driver->activated_at
                                ?? $driver->created_at;

                            $assigned = (int) ($driver->assigned_runsheets_count ?? 0);
                            $score = (float) ($driver->average_rating ?? 0);
                            $scorePercent = $score > 0 ? min(100, (int) round(($score / 5) * 100)) : 0;

                            $scoreLabel = match (true) {
                                $scorePercent >= 85 => 'Excellent',
                                $scorePercent >= 65 => 'Bon',
                                $scorePercent >= 40 => 'Moyen',
                                $scorePercent > 0 => 'Faible',
                                default => 'Aucune',
                            };
                        @endphp

                        <tr>
                            <td>
                                <div class="hr-driver-user">
                                    <div class="hr-driver-avatar {{ $avatarColor }}">
                                        @if($driver->profilePhotoUrl())
                                            <img src="{{ $driver->profilePhotoUrl() }}" alt="{{ $driver->name }}">
                                        @else
                                            {{ $initial ?: 'L' }}
                                        @endif
                                    </div>

                                    <div>
                                        <strong>{{ $driver->name }}</strong>
                                        <span>{{ $driver->email }}</span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="hr-driver-main">
                                    {{ ucfirst(str_replace('_', ' ', $driver->driver_type ?: 'Indépendant')) }}
                                </span>

                                <span class="hr-driver-pill {{ $driver->status === 'active' ? 'active' : 'inactive' }}">
                                    {{ $driver->status === 'active' ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>

                            <td>
                                <span class="hr-driver-main">
                                    {{ $driver->vehicle_name ?: ($driver->vehicle_model ?: 'Non renseigné') }}
                                </span>
                                <span class="hr-driver-sub">
                                    {{ $driver->vehicle_registration ?: 'Immatriculation manquante' }}
                                </span>
                            </td>

                            <td>
                                <span class="hr-driver-main">
                                    {{ $primaryDepot?->name ?: 'Dépôt Wassili Route' }}
                                </span>
                                <span class="hr-driver-sub">
                                    {{ $primaryDepot?->location ?: ($primaryDepot?->code ?: '—') }}
                                </span>
                            </td>

                            <td>
                                <div class="hr-driver-score">
                                    <div class="hr-driver-ring" style="--value:{{ $scorePercent }}">
                                        <span>{{ $scorePercent }}%</span>
                                    </div>
                                    <div>
                                        <strong>{{ $scoreLabel }}</strong>
                                        <small>{{ number_format($score, 1) }} / 5</small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="hr-driver-money">
                                    {{ number_format((float) ($driver->net_salary ?? 0), 3, ',', ' ') }} DT
                                </span>
                            </td>

                            <td>
                                <div class="hr-driver-date">
                                    <i class="ti ti-point-filled"></i>
                                    <span>{{ optional($dateDebut)->format('d/m/Y') ?: '--' }}</span>
                                </div>
                            </td>

                            <td>
                                <div class="hr-driver-actions">
                                    <a href="{{ route('hr.drivers.show', $driver) }}" class="hr-driver-icon-btn" title="Voir">
                                        <i class="ti ti-eye"></i>
                                    </a>

                                    <a href="{{ route('hr.drivers.edit', $driver) }}" class="hr-driver-icon-btn" title="Modifier">
                                        <i class="ti ti-edit"></i>
                                    </a>

                                    <a href="#" class="hr-driver-icon-btn" title="Plus">
                                        <i class="ti ti-dots"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="hr-empty">
                                    Aucun livreur trouvé.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="hr-drivers-footer">
            <div>
                Affichage de {{ $employees->firstItem() ?? 0 }} à {{ $employees->lastItem() ?? 0 }}
                sur {{ $employees->total() }} résultats
            </div>

            <div>
                {{ $employees->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
