@extends('layouts.hr')

@section('title', 'Paie du mois — ' . ($periodLabel ?? ''))
@section('page-title', 'Finance & Paie')
@section('page-subtitle', 'Gestion mensuelle des bulletins, workflow et clôture de période')

@section('content')
@include('hr.payroll._theme')

@php
    $activeTab   = 'monthly';
    $periodState = $periodRecord?->status === 'closed' ? 'closed' : 'open';
    $periodStart = \Carbon\Carbon::createFromFormat('Y-m', $period)->startOfMonth();
    $periodEnd   = $periodStart->copy()->endOfMonth();

    $statusMap = [
        'draft'               => ['label' => 'À calculer',       'class' => 'draft'],
        'calculated'          => ['label' => 'Calculé',          'class' => 'calculated'],
        'verified_hr'         => ['label' => 'Vérifié RH',       'class' => 'verified_hr'],
        'validated_direction' => ['label' => 'Validé direction', 'class' => 'validated_direction'],
        'paid'                => ['label' => 'Payé',             'class' => 'paid'],
        'archived'            => ['label' => 'Archivé',          'class' => 'archived'],
        'missing'             => ['label' => 'Non généré',       'class' => 'missing'],
    ];

    $kpis = [
        ['label' => 'Employés',        'value' => number_format((int)($payrollSummary['employees_count'] ?? 0),0,',',' '),
         'sub' => 'Périmètre courant', 'icon' => 'ti-users', 'tone' => 'violet'],
        ['label' => 'Bulletins générés','value'=> number_format((int)($payrollSummary['generated_count'] ?? 0),0,',',' '),
         'sub' => number_format((float)($payrollSummary['generation_rate'] ?? 0),0,',',' ').'% du périmètre', 'icon' => 'ti-file-invoice', 'tone' => 'blue'],
        ['label' => 'En attente',      'value' => number_format((int)($payrollSummary['pending_hr_count'] ?? 0),0,',',' '),
         'sub' => 'Calcul ou vérif. en cours', 'icon' => 'ti-clock-pause', 'tone' => 'amber'],
        ['label' => 'Payés',           'value' => number_format((int)($payrollSummary['paid_count'] ?? 0),0,',',' '),
         'sub' => number_format((float)($payrollSummary['validation_rate'] ?? 0),0,',',' ').'% validés', 'icon' => 'ti-circle-check', 'tone' => 'green'],
        ['label' => 'Brut projeté',    'value' => number_format((float)($stats['gross_projected'] ?? 0),2,',',' ') . ' DT',
         'sub' => 'Masse salariale', 'icon' => 'ti-building-bank', 'tone' => 'amber'],
        ['label' => 'Net à payer',     'value' => number_format((float)($stats['net_projected'] ?? 0),2,',',' ') . ' DT',
         'sub' => 'Décaissement total', 'icon' => 'ti-cash-banknote', 'tone' => 'green'],
    ];
    $statusBreakdown = collect($payrollSummary['status_breakdown'] ?? []);
@endphp

<div class="fp-page">

    {{-- ── Nav ── --}}
    @include('hr.payroll._module_nav', compact('activeTab','selectedEmployee','period','depotId','q','employeeId'))

    {{-- ── Topbar période ── --}}
    <div class="fp-topbar">
        <div class="fp-topbar-left">
            <span class="fp-topbar-title">{{ $periodLabel }}</span>
            <span class="fp-period-badge {{ $periodState }}">
                <i class="ti {{ $periodState === 'closed' ? 'ti-lock' : 'ti-lock-open' }}"></i>
                {{ $periodState === 'closed' ? 'Période clôturée' : 'Période ouverte' }}
            </span>
            <span style="font-size:10.5px;font-weight:600;color:#94a3b8">
                {{ $periodStart->format('d/m/Y') }} — {{ $periodEnd->format('d/m/Y') }}
            </span>
        </div>
        <div class="fp-topbar-actions">
            {{-- Générer masse --}}
            <form method="POST" action="{{ route('hr.payroll.mass-generate') }}" style="margin:0">
                @csrf
                <input type="hidden" name="period_month" value="{{ $period }}">
                @if($depotId)<input type="hidden" name="depot_id" value="{{ $depotId }}">@endif
                <button class="fp-btn fp-btn-sm" type="submit">
                    <i class="ti ti-math-function"></i> Générer tout
                </button>
            </form>
            {{-- Clôture / réouverture --}}
            @if($periodState === 'closed')
                <form method="POST" action="{{ route('hr.payroll.period.reopen') }}" style="margin:0">
                    @csrf
                    <input type="hidden" name="period_month" value="{{ $period }}">
                    <button class="fp-btn-sec fp-btn-sm" type="submit"><i class="ti ti-lock-open"></i> Rouvrir</button>
                </form>
            @else
                <form method="POST" action="{{ route('hr.payroll.period.close') }}" style="margin:0">
                    @csrf
                    <input type="hidden" name="period_month" value="{{ $period }}">
                    <button class="fp-btn-sec fp-btn-sm" type="submit"><i class="ti ti-lock"></i> Clôturer</button>
                </form>
            @endif
            @if($selectedEmployee)
                <a href="{{ route('hr.payroll.employee.show', ['employee' => $selectedEmployee->id, 'period' => $period]) }}" class="fp-btn-ghost fp-btn-sm">
                    <i class="ti ti-user-dollar"></i> Fiche {{ $selectedEmployee->name }}
                </a>
            @endif
        </div>
    </div>

    {{-- ── Filtres ── --}}
    <div class="fp-filters">
        <form method="GET" action="{{ route('hr.payroll.monthly') }}" class="fp-filter-group">
            <select name="depot_id" class="fp-select" style="min-width:150px">
                <option value="">Tous les dépôts</option>
                @foreach($depotOptions as $depot)
                    <option value="{{ $depot->id }}" @selected((string)$depotId===(string)$depot->id)>{{ $depot->code }} – {{ $depot->name }}</option>
                @endforeach
            </select>
            <select name="employee_id" class="fp-select" style="min-width:180px">
                <option value="">Focus employé…</option>
                @foreach($employeeOptions as $emp)
                    <option value="{{ $emp->id }}" @selected((string)$employeeId===(string)$emp->id)>{{ $emp->name }}</option>
                @endforeach
            </select>
            <input type="month" name="period" class="fp-input" value="{{ $period }}">
            <input type="text" name="q" class="fp-input" value="{{ $q }}" placeholder="Nom, email…" style="min-width:160px">
            <button class="fp-btn fp-btn-sm" type="submit"><i class="ti ti-filter"></i> Filtrer</button>
            @if($q || $depotId || $employeeId)
                <a href="{{ route('hr.payroll.monthly', ['period' => $period]) }}" class="fp-btn-ghost fp-btn-sm"><i class="ti ti-x"></i></a>
            @endif
        </form>
    </div>

    {{-- ── KPIs ── --}}
    <div class="fp-kpis">
        @foreach($kpis as $kpi)
            <div class="fp-kpi">
                <div class="fp-kpi-icon {{ $kpi['tone'] }}"><i class="ti {{ $kpi['icon'] }}"></i></div>
                <div class="fp-kpi-body">
                    <span>{{ $kpi['label'] }}</span>
                    <strong>{{ $kpi['value'] }}</strong>
                    <small>{{ $kpi['sub'] }}</small>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── Corps principal ── --}}
    <div class="fp-grid-sidebar">

        {{-- Tableau employés --}}
        <div class="fp-stack">
            <div class="fp-card">
                <div class="fp-card-head">
                    <div>
                        <h3>Portefeuille paie</h3>
                        <p>Suivi des bulletins par employé — {{ $periodLabel }}</p>
                    </div>
                    <div class="fp-card-actions">
                        <span style="font-size:10px;font-weight:700;color:#94a3b8">{{ $employees->total() }} employé(s)</span>
                    </div>
                </div>
                <div class="fp-table-wrap">
                    <table class="fp-table">
                        <thead>
                            <tr>
                                <th>Employé</th>
                                <th>Rôle</th>
                                <th>Dépôt</th>
                                <th>Brut DT</th>
                                <th>Net DT</th>
                                <th>Bulletin</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employees as $emp)
                                @php
                                    $prof  = $emp->hrPayrollProfile;
                                    $slip  = $emp->hrPayrollSlips->first();
                                    $sKey  = $slip?->status ?? 'missing';
                                    $gross = $slip?->gross_salary ?? ($prof?->base_salary ?? 0);
                                    $net   = $slip?->net_salary   ?? ($emp->net_salary      ?? 0);
                                    $depot = $emp->depots->pluck('code')->filter()->join(' / ') ?: '—';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fp-user">
                                            <div class="fp-av">
                                                @if($emp->profile_photo_path)
                                                    <img src="{{ asset('storage/'.$emp->profile_photo_path) }}" alt="">
                                                @else {{ strtoupper(mb_substr($emp->name,0,1)) }} @endif
                                            </div>
                                            <div>
                                                <span class="fp-uname">{{ $emp->name }}</span>
                                                <span class="fp-umeta">{{ $emp->email }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span style="font-size:10px;font-weight:700;color:#64748b">{{ ucfirst(str_replace('_',' ',$emp->role)) }}</span></td>
                                    <td><span style="font-size:10.5px;font-weight:800">{{ $depot }}</span></td>
                                    <td><strong class="fp-money">{{ number_format((float)$gross,2,',',' ') }}</strong></td>
                                    <td><strong class="fp-money">{{ number_format((float)$net,2,',',' ') }}</strong></td>
                                    <td><span class="fp-pill {{ $statusMap[$sKey]['class'] ?? 'draft' }}">{{ $statusMap[$sKey]['label'] ?? $sKey }}</span></td>
                                    <td>
                                        <div class="fp-actions">
                                            <a href="{{ route('hr.payroll.employee.show', ['employee' => $emp->id, 'period' => $period, 'depot_id' => $depotId, 'q' => $q]) }}" class="fp-action view">
                                                <i class="ti ti-eye"></i> Ouvrir
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7">
                                    <div class="fp-empty"><i class="ti ti-users-minus"></i><p>Aucun employé sur cette période.</p></div>
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="fp-footer">
                    <span>{{ $employees->firstItem() ?? 0 }}–{{ $employees->lastItem() ?? 0 }} sur {{ $employees->total() }}</span>
                    <div>{{ $employees->links() }}</div>
                </div>
            </div>
        </div>

        {{-- Sidebar droit --}}
        <div class="fp-stack">

            {{-- Alertes --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div><h3>Alertes période</h3><p>Points à traiter avant clôture</p></div>
                </div>
                <div class="fp-card-body">
                    @if(count($payrollAlerts) === 0)
                        <div class="fp-empty" style="padding:18px"><i class="ti ti-checks"></i><p>Aucune alerte</p></div>
                    @else
                        <div class="fp-alerts">
                            @foreach($payrollAlerts as $alert)
                                <div class="fp-alert {{ $alert['tone'] }}">
                                    <div class="fp-alert-body">
                                        <strong>{{ $alert['title'] }}</strong>
                                        <span>{{ $alert['description'] }}</span>
                                    </div>
                                    <strong>{{ $alert['count'] }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Workflow donut --}}
            @if($statusBreakdown->isNotEmpty())
            <div class="fp-card">
                <div class="fp-card-head">
                    <div><h3>Workflow bulletins</h3><p>Répartition des statuts</p></div>
                </div>
                <div class="fp-card-body" style="display:flex;align-items:center;gap:14px">
                    <div style="position:relative;width:110px;height:110px;flex-shrink:0">
                        <canvas id="payBreakdownChart"></canvas>
                        <div style="position:absolute;inset:0;display:grid;place-items:center;pointer-events:none;text-align:center">
                            <div>
                                <strong style="font-size:18px;font-weight:950;color:#101828;display:block">{{ number_format((int)($payrollSummary['generated_count']??0),0,',',' ') }}</strong>
                                <span style="font-size:9px;font-weight:700;color:#94a3b8">bulletins</span>
                            </div>
                        </div>
                    </div>
                    <div style="display:grid;gap:6px;flex:1;min-width:0">
                        @foreach($statusBreakdown as $row)
                            <div style="display:flex;align-items:center;gap:7px">
                                <span style="width:8px;height:8px;border-radius:99px;background:{{ $row['color'] }};flex-shrink:0"></span>
                                <span style="font-size:10px;font-weight:700;color:#344054;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $row['label'] }}</span>
                                <strong style="font-size:10px;font-weight:900;color:#101828">{{ $row['count'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- Synthèse financière --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div><h3>Synthèse financière</h3><p>Lecture budgétaire du mois</p></div>
                </div>
                <div class="fp-card-body">
                    <div class="fp-summary-list">
                        <div class="fp-summary-row">
                            <div class="fp-summary-row-label">Masse base<small>Salaires de base</small></div>
                            <span class="fp-summary-row-value">{{ number_format((float)($stats['base_payroll']??0),2,',',' ') }} DT</span>
                        </div>
                        <div class="fp-summary-row">
                            <div class="fp-summary-row-label">Brut projeté<small>Avec primes et indemnités</small></div>
                            <span class="fp-summary-row-value">{{ number_format((float)($stats['gross_projected']??0),2,',',' ') }} DT</span>
                        </div>
                        <div class="fp-summary-row highlight">
                            <div class="fp-summary-row-label">Net à payer</div>
                            <span class="fp-summary-row-value">{{ number_format((float)($stats['net_projected']??0),2,',',' ') }} DT</span>
                        </div>
                        <div class="fp-summary-row debit">
                            <div class="fp-summary-row-label">Avances ouvertes</div>
                            <span class="fp-summary-row-value">{{ number_format((float)($stats['outstanding_loans']??0),2,',',' ') }} DT</span>
                        </div>
                        <div class="fp-summary-row debit">
                            <div class="fp-summary-row-label">Pénalités du mois</div>
                            <span class="fp-summary-row-value">{{ number_format((float)($stats['monthly_penalties']??0),2,',',' ') }} DT</span>
                        </div>
                    </div>
                    @php
                        $genRate = min(100, (int)($payrollSummary['generation_rate'] ?? 0));
                        $paidRate = ($payrollSummary['generated_count'] ?? 0) > 0
                            ? min(100, round(($payrollSummary['paid_count']??0) / ($payrollSummary['generated_count']??1) * 100))
                            : 0;
                    @endphp
                    <div style="margin-top:14px">
                        <div style="display:flex;justify-content:space-between;margin-bottom:5px">
                            <span style="font-size:9.5px;font-weight:700;color:#64748b">Génération bulletins</span>
                            <strong style="font-size:9.5px;font-weight:900;color:#101828">{{ $genRate }}%</strong>
                        </div>
                        <div class="fp-progress"><div class="fp-progress-fill" style="width:{{ $genRate }}%;background:#6c4cff"></div></div>
                    </div>
                    <div style="margin-top:10px">
                        <div style="display:flex;justify-content:space-between;margin-bottom:5px">
                            <span style="font-size:9.5px;font-weight:700;color:#64748b">Paiement effectué</span>
                            <strong style="font-size:9.5px;font-weight:900;color:#101828">{{ $paidRate }}%</strong>
                        </div>
                        <div class="fp-progress"><div class="fp-progress-fill" style="width:{{ $paidRate }}%;background:#16a34a"></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('payBreakdownChart');
    if (el && window.Chart) {
        new Chart(el, {
            type: 'doughnut',
            data: {
                labels: @json($statusBreakdown->pluck('label')->values()),
                datasets: [{ data: @json($statusBreakdown->pluck('count')->values()), backgroundColor: @json($statusBreakdown->pluck('color')->values()), borderWidth: 0, hoverOffset: 5 }],
            },
            options: { cutout: '76%', plugins: { legend: { display: false } }, animation: { duration: 500 } },
        });
    }
});
</script>
@endsection
