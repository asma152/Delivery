@extends('layouts.hr')

@section('title', 'Tableau de bord RH & Finance')
@section('page-title', 'Tableau de bord')
@section('page-subtitle', 'Vue consolidée RH, effectifs, congés, paie et finance opérationnelle')

@section('content')
@include('hr._style')

@php
    $fo = $financeOverview ?? [];
    $ps = $payrollOverview ?? [];
    $ls = $leaveSummary    ?? [];

    $breakdownChart = [
        'labels' => collect($employeeBreakdown)->pluck('label')->values(),
        'data'   => collect($employeeBreakdown)->pluck('count')->values(),
        'colors' => collect($employeeBreakdown)->pluck('color')->values(),
    ];
    $trendChart = [
        'labels' => collect($employeeTrend)->pluck('label')->values(),
        'data'   => collect($employeeTrend)->pluck('total')->values(),
    ];

    function hrMoney(float $v): string { return number_format($v, 2, ',', ' ') . ' DT'; }
    function hrNum(int $v): string     { return number_format($v, 0, ',', ' '); }
@endphp

{{-- ══ HERO BANNER ══ --}}
<div class="hrd-hero">
    <div class="hrd-hero-copy">
        <span class="hrd-hero-badge"><i class="ti ti-building-community"></i> Centre RH & Finance</span>
        <h2>Bonjour, {{ auth()->user()->name ?? 'Admin' }} 👋</h2>
        <p>{{ \Carbon\Carbon::now()->locale('fr')->translatedFormat('l d F Y') }} — Période de paie : <strong>{{ $periodLabel ?? now()->format('M Y') }}</strong></p>
    </div>
    <div class="hrd-hero-actions">
        <a href="{{ route('hr.leaves.create') }}" class="hrd-btn-primary">
            <i class="ti ti-calendar-plus"></i> Nouveau congé
        </a>
        <a href="{{ route('hr.payroll.monthly') }}" class="hrd-btn-secondary">
            <i class="ti ti-cash-banknote"></i> Paie du mois
        </a>
        <a href="{{ route('hr.payroll.slips.index') }}" class="hrd-btn-ghost">
            <i class="ti ti-file-invoice"></i> Bulletins
        </a>
    </div>
</div>

{{-- ══ KPI ROW 1 — RH ══ --}}
<div class="hrd-section-label"><i class="ti ti-users"></i> Ressources humaines</div>
<div class="hrd-kpi-row">
    <div class="hrd-kpi hrd-kpi-purple">
        <div class="hrd-kpi-top">
            <span>Employés internes</span>
            <div class="hrd-kpi-icon"><i class="ti ti-users"></i></div>
        </div>
        <strong>{{ hrNum($stats['total_employees'] ?? 0) }}</strong>
        <small>Portefeuille RH actif</small>
    </div>

    <div class="hrd-kpi hrd-kpi-blue">
        <div class="hrd-kpi-top">
            <span>Livreurs actifs</span>
            <div class="hrd-kpi-icon"><i class="ti ti-motorbike"></i></div>
        </div>
        <strong>{{ hrNum($stats['active_drivers'] ?? 0) }}</strong>
        <small>Terrain opérationnel</small>
    </div>

    <div class="hrd-kpi hrd-kpi-amber">
        <div class="hrd-kpi-top">
            <span>Congés en attente</span>
            <div class="hrd-kpi-icon"><i class="ti ti-clock-pause"></i></div>
        </div>
        <strong>{{ hrNum($stats['pending_leaves'] ?? 0) }}</strong>
        <small>Demandes à traiter</small>
        @if(($stats['pending_leaves'] ?? 0) > 0)
            <a href="{{ route('hr.leaves.index') }}" class="hrd-kpi-link">Traiter <i class="ti ti-arrow-right"></i></a>
        @endif
    </div>

    <div class="hrd-kpi hrd-kpi-green">
        <div class="hrd-kpi-top">
            <span>Contrats actifs</span>
            <div class="hrd-kpi-icon"><i class="ti ti-file-description"></i></div>
        </div>
        <strong>{{ hrNum($stats['active_contracts'] ?? 0) }}</strong>
        <small>Suivis contractuels</small>
    </div>

    <div class="hrd-kpi hrd-kpi-red">
        <div class="hrd-kpi-top">
            <span>Docs à valider</span>
            <div class="hrd-kpi-icon"><i class="ti ti-file-alert"></i></div>
        </div>
        <strong>{{ hrNum($stats['documents_to_validate'] ?? 0) }}</strong>
        <small>CIN, permis, assurances</small>
        @if(($stats['documents_to_validate'] ?? 0) > 0)
            <a href="{{ route('hr.documents.index') }}" class="hrd-kpi-link">Valider <i class="ti ti-arrow-right"></i></a>
        @endif
    </div>
</div>

{{-- ══ KPI ROW 2 — FINANCE ══ --}}
<div class="hrd-section-label"><i class="ti ti-chart-pie"></i> Finance opérationnelle — {{ $periodLabel ?? now()->format('M Y') }}</div>
<div class="hrd-kpi-row">
    <div class="hrd-kpi hrd-kpi-teal">
        <div class="hrd-kpi-top">
            <span>COD encaissé</span>
            <div class="hrd-kpi-icon"><i class="ti ti-coins"></i></div>
        </div>
        <strong>{{ hrMoney((float)($fo['cod_collected'] ?? 0)) }}</strong>
        <small>{{ hrNum((int)($fo['closed_ops_count'] ?? 0)) }} opération(s) clôturée(s)</small>
    </div>

    <div class="hrd-kpi hrd-kpi-indigo">
        <div class="hrd-kpi-top">
            <span>Frais de livraison</span>
            <div class="hrd-kpi-icon"><i class="ti ti-truck-delivery"></i></div>
        </div>
        <strong>{{ hrMoney((float)($fo['delivery_fees'] ?? 0)) }}</strong>
        <small>Revenus transport encaissés</small>
    </div>

    <div class="hrd-kpi hrd-kpi-orange">
        <div class="hrd-kpi-top">
            <span>Paiements ouverts</span>
            <div class="hrd-kpi-icon"><i class="ti ti-clock-dollar"></i></div>
        </div>
        <strong>{{ hrNum((int)($fo['open_ops_count'] ?? 0)) }}</strong>
        <small>{{ hrMoney((float)($fo['open_ops_total'] ?? 0)) }} en attente</small>
        @if(($fo['open_ops_count'] ?? 0) > 0)
            <a href="{{ route('hr.payroll.monthly') }}" class="hrd-kpi-link">Paie <i class="ti ti-arrow-right"></i></a>
        @endif
    </div>

    <div class="hrd-kpi hrd-kpi-violet">
        <div class="hrd-kpi-top">
            <span>Masse salariale nette</span>
            <div class="hrd-kpi-icon"><i class="ti ti-cash-banknote"></i></div>
        </div>
        <strong>{{ hrMoney((float)($fo['payroll_net_total'] ?? 0)) }}</strong>
        <small>{{ hrNum((int)($fo['slips_count'] ?? 0)) }} bulletin(s) — {{ hrNum((int)($fo['slips_paid_count'] ?? 0)) }} payé(s)</small>
    </div>

    <div class="hrd-kpi {{ ($fo['slips_pending_count'] ?? 0) > 0 ? 'hrd-kpi-red' : 'hrd-kpi-green' }}">
        <div class="hrd-kpi-top">
            <span>Bulletins en attente</span>
            <div class="hrd-kpi-icon"><i class="ti ti-file-invoice"></i></div>
        </div>
        <strong>{{ hrNum((int)($fo['slips_pending_count'] ?? 0)) }}</strong>
        <small>Non encore validés / payés</small>
        @if(($fo['slips_pending_count'] ?? 0) > 0)
            <a href="{{ route('hr.payroll.slips.index') }}" class="hrd-kpi-link">Gérer <i class="ti ti-arrow-right"></i></a>
        @endif
    </div>
</div>

{{-- ══ GRID PRINCIPAL (3 colonnes) ══ --}}
<div class="hrd-grid-main">

    {{-- Répartition des équipes --}}
    <article class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Répartition des équipes</h3>
                <p>Vue par famille de rôles</p>
            </div>
        </div>
        <div class="hrd-donut-wrap">
            <div class="hrd-donut-shell">
                <canvas id="chartBreakdown"></canvas>
                <div class="hrd-donut-center">
                    <strong>{{ hrNum($stats['total_employees'] ?? 0) }}</strong>
                    <span>collaborateurs</span>
                </div>
            </div>
            <div class="hrd-legend">
                @foreach($employeeBreakdown as $row)
                    <div class="hrd-legend-item">
                        <span class="hrd-legend-dot" style="background:{{ $row['color'] }}"></span>
                        <span class="hrd-legend-label">{{ $row['label'] }}</span>
                        <span class="hrd-legend-val">{{ $row['count'] }} <em>{{ $row['percentage'] }}%</em></span>
                    </div>
                @endforeach
            </div>
        </div>
    </article>

    {{-- Évolution des effectifs --}}
    <article class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Évolution des effectifs</h3>
                <p>Tendance d'inscription sur 6 mois</p>
            </div>
            <a href="{{ route('hr.employees.index') }}">Voir tout</a>
        </div>
        <div class="hrd-chart-box">
            <canvas id="chartTrend"></canvas>
        </div>
    </article>

    {{-- Alertes RH --}}
    <article class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Alertes prioritaires</h3>
                <p>Actions à traiter en urgence</p>
            </div>
        </div>
        <div class="hrd-alerts">
            @forelse($alerts as $alert)
                <a href="{{ $alert['link'] }}" class="hrd-alert {{ $alert['tone'] }}">
                    <div class="hrd-alert-body">
                        <strong>{{ $alert['title'] }}</strong>
                        <span>{{ $alert['description'] }}</span>
                    </div>
                    <span class="hrd-alert-count">{{ $alert['count'] }}</span>
                </a>
            @empty
                <div class="hr-empty">Aucune alerte en cours. Tout est à jour.</div>
            @endforelse
        </div>
    </article>
</div>

{{-- ══ GRID SECONDAIRE (3 colonnes) ══ --}}
<div class="hrd-grid-bottom">

    {{-- Congés & absences --}}
    <article class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Congés & absences</h3>
                <p>Suivi des demandes en cours</p>
            </div>
            <a href="{{ route('hr.leaves.index') }}">Historique</a>
        </div>

        <div class="hrd-mini-kpis">
            <div class="hrd-mini-kpi">
                <strong>{{ hrNum($ls['pending'] ?? 0) }}</strong>
                <span>En attente</span>
            </div>
            <div class="hrd-mini-kpi">
                <strong>{{ hrNum($ls['on_leave_today'] ?? 0) }}</strong>
                <span>Absents auj.</span>
            </div>
            <div class="hrd-mini-kpi">
                <strong>{{ hrNum($ls['this_month'] ?? 0) }}</strong>
                <span>Ce mois</span>
            </div>
        </div>

        <div class="hrd-list" style="margin-top:14px">
            @forelse($upcomingLeaves as $leave)
                <div class="hrd-list-item">
                    <div class="hrd-user">
                        <div class="hrd-avatar">
                            @if($leave->employee?->profilePhotoUrl())
                                <img src="{{ $leave->employee->profilePhotoUrl() }}" alt="Photo">
                            @else
                                {{ strtoupper(mb_substr($leave->employee?->name ?? 'E', 0, 1)) }}
                            @endif
                        </div>
                        <div>
                            <strong>{{ $leave->employee?->name ?? 'Employé supprimé' }}</strong>
                            <span>{{ $leave->start_date?->format('d/m/Y') }} → {{ $leave->end_date?->format('d/m/Y') }}</span>
                        </div>
                    </div>
                    <span class="hr-pill {{ $leave->status }}">{{ $leave->status }}</span>
                </div>
            @empty
                <div class="hr-empty">Aucun congé programmé.</div>
            @endforelse
        </div>

        <a href="{{ route('hr.leaves.create') }}" class="hrd-card-footer-btn">
            <i class="ti ti-calendar-plus"></i> Saisir un congé
        </a>
    </article>

    {{-- Paie du mois --}}
    <article class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Paie & salaire</h3>
                <p>Bilan {{ $periodLabel ?? now()->format('M Y') }}</p>
            </div>
            <a href="{{ route('hr.payroll.monthly') }}">Ouvrir</a>
        </div>

        <div class="hrd-payroll-rows">
            <div class="hrd-payroll-row">
                <div>
                    <span class="hrd-payrow-label">Masse brute</span>
                    <span class="hrd-payrow-sub">Salaire brut total</span>
                </div>
                <strong>{{ hrMoney((float)($fo['payroll_gross_total'] ?? $ps['base_payroll'] ?? 0)) }}</strong>
            </div>
            <div class="hrd-payroll-row">
                <div>
                    <span class="hrd-payrow-label">Masse nette</span>
                    <span class="hrd-payrow-sub">Net à payer (bulletins)</span>
                </div>
                <strong>{{ hrMoney((float)($fo['payroll_net_total'] ?? $ps['net_reference'] ?? 0)) }}</strong>
            </div>
            <div class="hrd-payroll-row">
                <div>
                    <span class="hrd-payrow-label">Avances & prêts</span>
                    <span class="hrd-payrow-sub">Encours à récupérer</span>
                </div>
                <strong class="hrd-debit">{{ hrMoney((float)($ps['outstanding_loans'] ?? 0)) }}</strong>
            </div>
            <div class="hrd-payroll-row">
                <div>
                    <span class="hrd-payrow-label">Pénalités</span>
                    <span class="hrd-payrow-sub">Manques et retards</span>
                </div>
                <strong class="hrd-debit">{{ hrMoney((float)($ps['monthly_penalties'] ?? 0)) }}</strong>
            </div>
        </div>

        <div class="hrd-slip-progress">
            @php
                $total  = max(1, (int)($fo['slips_count'] ?? 0));
                $paid   = (int)($fo['slips_paid_count'] ?? 0);
                $pct    = min(100, round($paid / $total * 100));
            @endphp
            <div class="hrd-slip-progress-head">
                <span>Bulletins payés</span>
                <strong>{{ $paid }} / {{ $total }}</strong>
            </div>
            <div class="hrd-progress-bar">
                <div class="hrd-progress-fill" style="width:{{ $pct }}%"></div>
            </div>
        </div>

        <a href="{{ route('hr.payroll.slips.index') }}" class="hrd-card-footer-btn">
            <i class="ti ti-file-invoice"></i> Gérer les bulletins
        </a>
    </article>

    {{-- Documents & contrats --}}
    <article class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Documents & contrats</h3>
                <p>Points de vigilance RH</p>
            </div>
            <a href="{{ route('hr.documents.index') }}">Voir tout</a>
        </div>

        @if(count($contractAlerts) > 0)
            <div class="hrd-subsection-label">Contrats à surveiller</div>
            <div class="hrd-list">
                @foreach($contractAlerts->take(3) as $contract)
                    <div class="hrd-list-item">
                        <div class="hrd-user">
                            <div class="hrd-avatar hrd-avatar-orange">
                                {{ strtoupper(mb_substr($contract->employee?->name ?? 'C', 0, 1)) }}
                            </div>
                            <div>
                                <strong>{{ $contract->employee?->name ?? 'Employé supprimé' }}</strong>
                                <span>{{ ucfirst($contract->status) }}@if($contract->end_date) — {{ $contract->end_date->format('d/m/Y') }}@endif</span>
                            </div>
                        </div>
                        <span class="hr-pill {{ $contract->status }}">{{ $contract->status }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="hr-empty" style="margin-bottom:12px">Aucun contrat en alerte.</div>
        @endif

        <div class="hrd-subsection-label" style="margin-top:14px">Documents en attente</div>
        <div class="hrd-list">
            @forelse($documentsToValidate->take(4) as $document)
                <div class="hrd-list-item">
                    <div class="hrd-user">
                        <div class="hrd-avatar hrd-avatar-red">
                            {{ strtoupper(mb_substr($document->driver?->name ?? 'D', 0, 1)) }}
                        </div>
                        <div>
                            <strong>{{ $document->driver?->name ?? 'Livreur supprimé' }}</strong>
                            <span>{{ strtoupper($document->type) }}</span>
                        </div>
                    </div>
                    <span class="hr-pill pending">En attente</span>
                </div>
            @empty
                <div class="hr-empty">Aucun document à valider.</div>
            @endforelse
        </div>

        @if(count($documentsToValidate) > 0)
            <a href="{{ route('hr.documents.index') }}" class="hrd-card-footer-btn">
                <i class="ti ti-id-badge-2"></i> Valider les documents
            </a>
        @endif
    </article>
</div>

{{-- ══ BULLETINS RÉCENTS ══ --}}
@if($recentSlips->isNotEmpty())
<article class="hr-card">
    <div class="hr-card-head">
        <div>
            <h3>Bulletins de salaire récents</h3>
            <p>Derniers bulletins générés sur la plateforme</p>
        </div>
        <a href="{{ route('hr.payroll.slips.index') }}">Voir tous les bulletins</a>
    </div>
    <div class="hr-table-wrap">
        <table class="hr-table">
            <thead>
                <tr>
                    <th>Employé</th>
                    <th>Période</th>
                    <th>Brut</th>
                    <th>Net</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentSlips as $slip)
                <tr>
                    <td>
                        <div class="hrd-user">
                            <div class="hrd-avatar hrd-avatar-sm">
                                {{ strtoupper(mb_substr($slip->employee?->name ?? 'E', 0, 1)) }}
                            </div>
                            <div>
                                <strong>{{ $slip->employee?->name ?? '—' }}</strong>
                                <span>{{ ucfirst($slip->employee?->role ?? '') }}</span>
                            </div>
                        </div>
                    </td>
                    <td>{{ $slip->period_month?->format('M Y') ?? '—' }}</td>
                    <td>{{ hrMoney((float)($slip->gross_salary ?? 0)) }}</td>
                    <td><strong>{{ hrMoney((float)($slip->net_salary ?? 0)) }}</strong></td>
                    <td>
                        @php
                            $slipClass = match($slip->status) {
                                'paid'               => 'approved',
                                'validated_direction','verified_hr','calculated' => 'expiring_soon',
                                'archived'           => 'inactive',
                                default              => 'pending',
                            };
                        @endphp
                        <span class="hr-pill {{ $slipClass }}">{{ ucfirst(str_replace('_', ' ', $slip->status)) }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</article>
@endif

{{-- ══ SCRIPTS CHARTS ══ --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
    const donutEl = document.getElementById('chartBreakdown');
    const trendEl = document.getElementById('chartTrend');

    if (donutEl && window.Chart) {
        new Chart(donutEl, {
            type: 'doughnut',
            data: {
                labels: @json($breakdownChart['labels']),
                datasets: [{
                    data: @json($breakdownChart['data']),
                    backgroundColor: @json($breakdownChart['colors']),
                    borderWidth: 0,
                    hoverOffset: 8,
                }],
            },
            options: {
                cutout: '78%',
                plugins: { legend: { display: false } },
                animation: { animateRotate: true, duration: 600 },
            },
        });
    }

    if (trendEl && window.Chart) {
        new Chart(trendEl, {
            type: 'line',
            data: {
                labels: @json($trendChart['labels']),
                datasets: [{
                    data: @json($trendChart['data']),
                    borderColor: '#6c4cff',
                    backgroundColor: 'rgba(108,76,255,.10)',
                    fill: true,
                    tension: .38,
                    pointRadius: 4,
                    pointBackgroundColor: '#6c4cff',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                }],
            },
            options: {
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 10 } },
                        grid: { color: 'rgba(148,163,184,.12)' },
                    },
                    x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                },
                plugins: { legend: { display: false } },
            },
        });
    }
});
</script>
@endsection
