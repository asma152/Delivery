@extends(auth()->user()?->role === 'chef_stock' ? 'layouts.depot' : 'layouts.admin')

@section('title', 'Livreurs')
@section('page-title', 'Livreurs')
@section('page-subtitle', 'Gestion des profils livreurs Wassili Route')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap');
.driver-list-page{display:grid;gap:18px;font-family:'Poppins','Segoe UI',sans-serif}
.driver-list-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap}
.driver-list-title{font-size:30px;font-weight:950;letter-spacing:-.04em;color:var(--ink)}
.driver-list-subtitle{margin-top:6px;color:var(--muted);font-weight:700;max-width:720px}
.driver-list-create{min-height:48px;border:0;border-radius:16px;padding:0 18px;background:linear-gradient(135deg,#4d2cc9,#2b1675);color:#fff;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:9px;box-shadow:0 18px 32px rgba(43,22,117,.24)}
.driver-list-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.driver-list-stat{position:relative;overflow:hidden;background:#fff;border:1px solid rgba(99,102,241,.11);border-radius:24px;padding:20px;box-shadow:0 20px 40px rgba(15,23,42,.05)}
.driver-list-stat:after{content:"";position:absolute;right:-24px;bottom:-28px;width:120px;height:120px;border-radius:999px;background:rgba(91,52,214,.08)}
.driver-list-stat span{font-size:12px;font-weight:900;color:#475467;text-transform:uppercase;letter-spacing:.08em}
.driver-list-stat strong{display:block;margin-top:12px;font-size:34px;line-height:1;color:#111827;font-weight:950}
.driver-list-card{background:rgba(255,255,255,.96);border:1px solid rgba(226,232,240,.9);border-radius:26px;box-shadow:0 24px 50px rgba(15,23,42,.06)}
.driver-list-filter{padding:18px}
.driver-list-filter form{display:grid;grid-template-columns:1fr auto auto;gap:12px}
.driver-list-input{min-height:48px;border:1px solid #dbe3ef;border-radius:16px;background:#f8fafc;padding:0 16px;font-weight:800;color:#1f2937;outline:0}
.driver-list-input:focus{background:#fff;border-color:#5b34d6;box-shadow:0 0 0 4px rgba(91,52,214,.10)}
.driver-list-btn{min-height:48px;border-radius:16px;padding:0 18px;font-weight:900;text-decoration:none;border:1px solid #dbe3ef;background:#fff;color:#111827;display:inline-flex;align-items:center;justify-content:center;gap:8px}
.driver-list-btn.primary{border:0;background:linear-gradient(135deg,#4d2cc9,#2b1675);color:#fff}
.driver-list-table-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:22px 22px 0;flex-wrap:wrap}
.driver-list-table-head h3{font-size:24px;font-weight:950;color:#101828}
.driver-list-table-head p{margin-top:5px;color:#667085;font-weight:700}
.driver-list-pill{display:inline-flex;align-items:center;min-height:38px;border-radius:999px;padding:0 14px;background:#efeaff;color:#4c1d95;font-weight:900}
.driver-list-table-wrap{padding:18px;overflow:auto}
.driver-list-table{width:100%;border-collapse:separate;border-spacing:0;min-width:1040px}
.driver-list-table th{padding:14px 12px;background:#f8fafc;border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#475467;font-weight:950}
.driver-list-table td{padding:16px 12px;border-bottom:1px solid #edf2f7;vertical-align:middle}
.driver-list-table tr:hover td{background:#fcfcff}
.driver-person{display:flex;align-items:center;gap:12px}
.driver-person-photo,.driver-person-fallback{width:48px;height:48px;border-radius:16px;object-fit:cover;display:grid;place-items:center}
.driver-person-fallback{background:linear-gradient(135deg,#ede9fe,#fef3c7);color:#4c1d95;font-weight:950;font-size:18px}
.driver-person-name{font-size:15px;font-weight:950;color:#101828}
.driver-person-email{margin-top:4px;font-size:12px;font-weight:700;color:#667085}
.driver-soft{font-size:12px;font-weight:800;color:#667085}
.driver-strong{font-weight:900;color:#111827}
.driver-chip{display:inline-flex;align-items:center;gap:6px;min-height:32px;padding:0 12px;border-radius:999px;font-size:12px;font-weight:950}
.driver-chip.active{background:#ecfdf3;color:#15803d}
.driver-chip.inactive{background:#fef2f2;color:#b42318}
.driver-chip.role{background:#eef2ff;color:#4338ca}
.driver-chip.small{background:#f8fafc;color:#475467}
.driver-depots{display:flex;flex-wrap:wrap;gap:6px}
.driver-actions{display:flex;flex-wrap:wrap;gap:8px}
.driver-action-link{min-height:36px;padding:0 12px;border-radius:12px;border:1px solid #dbe3ef;background:#fff;color:#111827;text-decoration:none;font-weight:900;display:inline-flex;align-items:center;gap:7px;transition:.18s ease}
.driver-action-link:hover{transform:translateY(-1px);border-color:#cfc6ff;background:#faf8ff}
.driver-action-link.primary{border:0;background:#2b1675;color:#fff;box-shadow:0 10px 18px rgba(43,22,117,.16)}
.driver-action-link.primary:hover{background:#1f135a}
.driver-footer{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:0 22px 22px;color:#667085;font-weight:800}
.driver-empty{padding:36px;text-align:center;color:#667085;font-weight:800}
@media(max-width:980px){
    .driver-list-stats{grid-template-columns:1fr}
    .driver-list-filter form{grid-template-columns:1fr}
    .driver-list-btn,.driver-list-create{width:100%;justify-content:center}
}
</style>

<div class="driver-list-page">
    <div class="driver-list-head">
        <div>
            <h1 class="driver-list-title">Livreurs</h1>
            <p class="driver-list-subtitle">
                Gere l equipe terrain, ouvre une fiche complete pour chaque livreur et modifie les informations
                reelles du compte, des depots, des documents et du vehicule.
            </p>
        </div>

        <a href="{{ route('admin.drivers.create') }}" class="driver-list-create">
            <i class="ti ti-user-plus"></i>
            Ajouter un livreur
        </a>
    </div>

    <section class="driver-list-stats">
        <article class="driver-list-stat">
            <span>Total profils</span>
            <strong>{{ number_format($stats['total'], 0, ',', ' ') }}</strong>
        </article>
        <article class="driver-list-stat">
            <span>Actifs</span>
            <strong>{{ number_format($stats['active'], 0, ',', ' ') }}</strong>
        </article>
        <article class="driver-list-stat">
            <span>Inactifs</span>
            <strong>{{ number_format($stats['inactive'], 0, ',', ' ') }}</strong>
        </article>
    </section>

    <section class="driver-list-card driver-list-filter">
        <form method="GET" action="{{ route('admin.drivers.index') }}">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                class="driver-list-input"
                placeholder="Rechercher par nom, email, telephone, CIN, vehicule ou depot..."
            >

            <button type="submit" class="driver-list-btn primary">
                <i class="ti ti-filter"></i>
                Filtrer
            </button>

            <a href="{{ route('admin.drivers.index') }}" class="driver-list-btn">
                <i class="ti ti-refresh"></i>
                Reinitialiser
            </a>
        </form>
    </section>

    <section class="driver-list-card">
        <div class="driver-list-table-head">
            <div>
                <h3>Equipe de livraison</h3>
                <p>Toutes les actions Voir et Modifier ouvrent desormais la fiche complete du livreur.</p>
            </div>

            <span class="driver-list-pill">{{ number_format($drivers->total(), 0, ',', ' ') }} profil(s)</span>
        </div>

        <div class="driver-list-table-wrap">
            <table class="driver-list-table">
                <thead>
                    <tr>
                        <th>Livreur</th>
                        <th>Statut</th>
                        <th>Compte</th>
                        <th>Contact</th>
                        <th>Vehicule</th>
                        <th>Depot principal</th>
                        <th>Creation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($drivers as $driver)
                        @php
                            $primaryDepot = $driver->depots->sortByDesc('is_default')->first();
                            $initials = strtoupper(substr(trim((string) $driver->name), 0, 1));
                        @endphp
                        <tr>
                            <td>
                                <div class="driver-person">
                                    @if($driver->profilePhotoUrl())
                                        <img class="driver-person-photo" src="{{ $driver->profilePhotoUrl() }}" alt="{{ $driver->name }}">
                                    @else
                                        <div class="driver-person-fallback">{{ $initials !== '' ? $initials : 'L' }}</div>
                                    @endif

                                    <div>
                                        <div class="driver-person-name">{{ $driver->name }}</div>
                                        <div class="driver-person-email">{{ $driver->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="driver-chip {{ $driver->status === 'active' ? 'active' : 'inactive' }}">
                                    {{ $driver->status === 'active' ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td>
                                <div class="driver-strong">{{ ucfirst(str_replace('_', ' ', $driver->driver_type ?: 'independant')) }}</div>
                                <div class="driver-soft">{{ ucfirst(str_replace('_', ' ', $driver->role ?: 'livreur')) }}</div>
                            </td>
                            <td>
                                <div class="driver-strong">{{ $driver->phone ?: 'Non renseigne' }}</div>
                                <div class="driver-soft">{{ $driver->cin ?: 'CIN manquant' }}</div>
                            </td>
                            <td>
                                <div class="driver-strong">{{ $driver->vehicle_name ?: 'Vehicule non renseigne' }}</div>
                                <div class="driver-soft">{{ $driver->vehicle_registration ?: 'Immatriculation manquante' }}</div>
                            </td>
                            <td>
                                @if($primaryDepot)
                                    <div class="driver-strong">{{ $primaryDepot->name }}</div>
                                    <div class="driver-soft">{{ $primaryDepot->code }}@if($primaryDepot->location) - {{ $primaryDepot->location }}@endif</div>
                                @else
                                    <span class="driver-chip small">Aucun depot</span>
                                @endif
                            </td>
                            <td>
                                <div class="driver-strong">{{ optional($driver->created_at)->format('d/m/Y') ?: '--' }}</div>
                                <div class="driver-soft">{{ optional($driver->createdBy)->name ?: 'Systeme' }}</div>
                            </td>
                            <td>
                                <div class="driver-actions">
                                    <a href="{{ route('admin.drivers.show', $driver) }}" class="driver-action-link">
                                        <i class="ti ti-eye"></i>
                                        Voir
                                    </a>
                                    <a href="{{ route('admin.drivers.edit', $driver) }}" class="driver-action-link primary">
                                        <i class="ti ti-edit"></i>
                                        Modifier
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="driver-empty">Aucun livreur trouve pour le moment.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="driver-footer">
            <div>Total : {{ number_format($drivers->total(), 0, ',', ' ') }} element(s)</div>
            <div>{{ $drivers->links() }}</div>
        </div>
    </section>
</div>
@endsection
