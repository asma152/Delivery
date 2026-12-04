@extends('layouts.hr')

@section('title', 'Contrats')
@section('page-title', 'Contrats RH')
@section('page-subtitle', 'Suivi des contrats, dates de fin, masse salariale et alertes de renouvellement.')

@section('content')
@include('hr._style')

<div class="hr-shell">
    <section class="hr-stats">
        <article class="hr-stat-card">
            <div class="hr-stat-top"><span>Contrats actifs</span><div class="hr-stat-icon hr-icon-green"><i class="ti ti-file-check"></i></div></div>
            <strong>{{ number_format($stats['active'] ?? 0, 0, ',', ' ') }}</strong>
            <small>Actifs maintenant</small>
        </article>
        <article class="hr-stat-card">
            <div class="hr-stat-top"><span>Expiration proche</span><div class="hr-stat-icon hr-icon-orange"><i class="ti ti-alert-triangle"></i></div></div>
            <strong>{{ number_format($stats['expiring_soon'] ?? 0, 0, ',', ' ') }}</strong>
            <small>A renouveler</small>
        </article>
        <article class="hr-stat-card">
            <div class="hr-stat-top"><span>Expires</span><div class="hr-stat-icon hr-icon-red"><i class="ti ti-file-off"></i></div></div>
            <strong>{{ number_format($stats['expired'] ?? 0, 0, ',', ' ') }}</strong>
            <small>Contrats a traiter</small>
        </article>
    </section>

    <section class="hr-card">
        <form method="GET" action="{{ route('hr.contracts.index') }}" class="hr-filter-form">
            <input type="text" name="q" class="hr-input" value="{{ $q }}" placeholder="Nom, email ou telephone...">
            <select name="status" class="hr-select">
                <option value="">Tous les statuts</option>
                <option value="active" @selected($status === 'active')>Actifs</option>
                <option value="expiring_soon" @selected($status === 'expiring_soon')>Expiration proche</option>
                <option value="expired" @selected($status === 'expired')>Expires</option>
            </select>
            <button class="hr-btn" type="submit"><i class="ti ti-filter"></i>Filtrer</button>
        </form>
    </section>

    <section class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Contrats collaborateurs</h3>
                <p>Type, dates, salaire et statut de validite.</p>
            </div>
        </div>

        <div class="hr-table-wrap">
            <table class="hr-table">
                <thead>
                    <tr>
                        <th>Employe</th>
                        <th>Type</th>
                        <th>Debut</th>
                        <th>Fin</th>
                        <th>Salaire</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contracts as $contract)
                        <tr>
                            <td>
                                <div class="hr-user">
                                    <div class="hr-avatar">
                                        @if($contract->employee?->profile_photo_path)
                                            <img src="{{ asset('storage/' . $contract->employee->profile_photo_path) }}" alt="{{ $contract->employee?->name }}">
                                        @else
                                            {{ strtoupper(mb_substr($contract->employee?->name ?? 'E', 0, 1)) }}
                                        @endif
                                    </div>
                                    <div class="hr-user-copy">
                                        <strong>{{ $contract->employee?->name ?? 'Employe supprime' }}</strong>
                                        <span>{{ $contract->employee?->role ?? 'role inconnu' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ strtoupper($contract->contract_type) }}</td>
                            <td>{{ $contract->start_date?->format('d/m/Y') ?? '--' }}</td>
                            <td>{{ $contract->end_date?->format('d/m/Y') ?? 'Sans fin' }}</td>
                            <td>{{ number_format((float) $contract->salary_amount, 2, ',', ' ') }} DT</td>
                            <td><span class="hr-pill {{ $contract->status }}">{{ $contract->status }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6"><div class="hr-empty">Aucun contrat trouve.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="hr-filters" style="margin-top:14px">
            <div style="font-size:11px;font-weight:800;color:#667085">
                Affichage de {{ $contracts->firstItem() ?? 0 }} a {{ $contracts->lastItem() ?? 0 }} sur {{ $contracts->total() }} resultats
            </div>
            <div>{{ $contracts->links() }}</div>
        </div>
    </section>
</div>
@endsection
