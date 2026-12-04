@extends('layouts.hr')

@section('title', 'Rapports & exports — ' . ($periodLabel ?? ''))
@section('page-title', 'Rapports & exports')
@section('page-subtitle', 'Synthèse financière, exports paie et contrôle interne')

@section('content')
@include('hr.payroll._theme')

@php
    $activeTab        = 'exports';
    $selectedEmployee = null;
    $employeeId       = null;
    $q                = '';
    $periodStart      = \Carbon\Carbon::createFromFormat('Y-m', $period)->startOfMonth();
    $periodEnd        = $periodStart->copy()->endOfMonth();
    $periodState      = ($payrollSummary['period_status'] ?? 'open') === 'closed' ? 'closed' : 'open';

    $kpis = [
        ['label' => 'Masse base',       'value' => number_format((float)($stats['base_payroll']??0),2,',',' ').' DT',   'icon' => 'ti-coin',            'tone' => 'violet', 'sub' => 'Salaires de base'],
        ['label' => 'Brut projeté',     'value' => number_format((float)($stats['gross_projected']??0),2,',',' ').' DT', 'icon' => 'ti-chart-histogram', 'tone' => 'amber',  'sub' => 'Avec primes'],
        ['label' => 'Net à payer',      'value' => number_format((float)($stats['net_projected']??0),2,',',' ').' DT',   'icon' => 'ti-cash',            'tone' => 'green',  'sub' => 'Montant à décaisser'],
        ['label' => 'Encours prêts',    'value' => number_format((float)($stats['outstanding_loans']??0),2,',',' ').' DT','icon'=> 'ti-receipt-2',       'tone' => 'red',    'sub' => 'À récupérer'],
        ['label' => 'Bulletins générés','value' => number_format((int)($payrollSummary['generated_count']??0),0,',',' '), 'icon' => 'ti-file-invoice',   'tone' => 'blue',   'sub' => 'Sur '.(int)($payrollSummary['employees_count']??0).' employés'],
    ];
@endphp

<div class="fp-page">
    @include('hr.payroll._module_nav', compact('activeTab','selectedEmployee','period','depotId','employeeId','q'))

    {{-- Topbar --}}
    <div class="fp-topbar">
        <div class="fp-topbar-left">
            <span class="fp-topbar-title">Rapports — {{ $periodLabel }}</span>
            <span style="font-size:10px;font-weight:600;color:#94a3b8">
                {{ $periodStart->format('d/m/Y') }} — {{ $periodEnd->format('d/m/Y') }}
            </span>
        </div>
        <div class="fp-topbar-actions">
            <select id="depotFilter" class="fp-select" onchange="window.location=this.value">
                <option value="{{ route('hr.payroll.exports', ['period' => $period]) }}">Tous les dépôts</option>
                @foreach($depotOptions as $d)
                    <option value="{{ route('hr.payroll.exports', ['period' => $period, 'depot_id' => $d->id]) }}" @selected((string)$depotId===(string)$d->id)>
                        {{ $d->code }} – {{ $d->name }}
                    </option>
                @endforeach
            </select>
            <input type="month" id="periodPicker" class="fp-input" value="{{ $period }}"
                   onchange="window.location='{{ route('hr.payroll.exports') }}?period='+this.value+'&depot_id={{ $depotId }}'">
        </div>
    </div>

    {{-- KPIs --}}
    <div class="fp-kpis" style="grid-template-columns:repeat(5,minmax(0,1fr))">
        @foreach($kpis as $kpi)
            <div class="fp-kpi">
                <div class="fp-kpi-icon {{ $kpi['tone'] }}"><i class="ti {{ $kpi['icon'] }}"></i></div>
                <div class="fp-kpi-body">
                    <span>{{ $kpi['label'] }}</span>
                    <strong style="font-size:14px">{{ $kpi['value'] }}</strong>
                    <small>{{ $kpi['sub'] }}</small>
                </div>
            </div>
        @endforeach
    </div>

    {{-- 3-column grid --}}
    <div class="fp-grid-3">

        {{-- Exports rapides --}}
        <div class="fp-card">
            <div class="fp-card-head">
                <div><h3>Exports rapides</h3><p>Vues sources filtrées par période</p></div>
            </div>
            <div class="fp-card-body">
                <div class="fp-summary-list">
                    <a href="{{ route('hr.payroll.slips.index', ['period' => $period, 'depot_id' => $depotId]) }}" class="fp-summary-row" style="text-decoration:none">
                        <div class="fp-summary-row-label"><i class="ti ti-file-invoice" style="color:#6c4cff;margin-right:6px"></i>Journal des bulletins</div>
                        <span class="fp-summary-row-value" style="font-size:10.5px;color:#6c4cff">→</span>
                    </a>
                    <a href="{{ route('hr.payroll.adjustments.index', ['period' => $period, 'depot_id' => $depotId]) }}" class="fp-summary-row" style="text-decoration:none">
                        <div class="fp-summary-row-label"><i class="ti ti-arrows-diff" style="color:#6c4cff;margin-right:6px"></i>Journal des mouvements</div>
                        <span class="fp-summary-row-value" style="font-size:10.5px;color:#6c4cff">→</span>
                    </a>
                    <a href="{{ route('hr.payroll.monthly', ['period' => $period, 'depot_id' => $depotId]) }}" class="fp-summary-row" style="text-decoration:none">
                        <div class="fp-summary-row-label"><i class="ti ti-calendar-dollar" style="color:#6c4cff;margin-right:6px"></i>Gestion mensuelle</div>
                        <span class="fp-summary-row-value" style="font-size:10.5px;color:#6c4cff">→</span>
                    </a>
                    <a href="{{ route('hr.payroll.legal', ['period' => $period, 'depot_id' => $depotId]) }}" class="fp-summary-row" style="text-decoration:none">
                        <div class="fp-summary-row-label"><i class="ti ti-scale" style="color:#6c4cff;margin-right:6px"></i>Règles & paramètres</div>
                        <span class="fp-summary-row-value" style="font-size:10.5px;color:#6c4cff">→</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Contrôles rapides --}}
        <div class="fp-card">
            <div class="fp-card-head">
                <div><h3>Contrôles pré-export</h3><p>Vérifier avant partage ou clôture</p></div>
            </div>
            <div class="fp-card-body">
                <div class="fp-summary-list">
                    <div class="fp-summary-row">
                        <div class="fp-summary-row-label">Bulletins générés<small>sur {{ $payrollSummary['employees_count']??0 }} employés</small></div>
                        <span class="fp-summary-row-value">{{ $payrollSummary['generated_count']??0 }}</span>
                    </div>
                    <div class="fp-summary-row">
                        <div class="fp-summary-row-label">Vérifiés RH</div>
                        <span class="fp-summary-row-value">{{ $payrollSummary['verification_count']??0 }}</span>
                    </div>
                    <div class="fp-summary-row">
                        <div class="fp-summary-row-label">Validés direction</div>
                        <span class="fp-summary-row-value">{{ $payrollSummary['validated_count']??0 }}</span>
                    </div>
                    <div class="fp-summary-row highlight">
                        <div class="fp-summary-row-label">Payés</div>
                        <span class="fp-summary-row-value">{{ $payrollSummary['paid_count']??0 }}</span>
                    </div>
                    @php $missing = ($payrollSummary['employees_count']??0) - ($payrollSummary['generated_count']??0); @endphp
                    @if($missing > 0)
                    <div class="fp-summary-row debit">
                        <div class="fp-summary-row-label">Bulletins manquants</div>
                        <span class="fp-summary-row-value">{{ $missing }}</span>
                    </div>
                    @endif
                </div>

                @php
                    $genPct  = ($payrollSummary['employees_count']??0) > 0
                        ? min(100, round(($payrollSummary['generated_count']??0) / ($payrollSummary['employees_count']??1) * 100)) : 0;
                    $paidPct = ($payrollSummary['generated_count']??0) > 0
                        ? min(100, round(($payrollSummary['paid_count']??0) / ($payrollSummary['generated_count']??1) * 100)) : 0;
                @endphp
                <div style="margin-top:14px">
                    <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                        <span style="font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase">Génération</span>
                        <strong style="font-size:9.5px">{{ $genPct }}%</strong>
                    </div>
                    <div class="fp-progress"><div class="fp-progress-fill" style="width:{{ $genPct }}%;background:#6c4cff"></div></div>
                    <div style="display:flex;justify-content:space-between;margin:8px 0 4px">
                        <span style="font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase">Paiement</span>
                        <strong style="font-size:9.5px">{{ $paidPct }}%</strong>
                    </div>
                    <div class="fp-progress"><div class="fp-progress-fill" style="width:{{ $paidPct }}%;background:#16a34a"></div></div>
                </div>
            </div>
        </div>

        {{-- Alertes --}}
        <div class="fp-card">
            <div class="fp-card-head">
                <div><h3>Alertes période</h3><p>Anomalies à corriger avant diffusion</p></div>
            </div>
            <div class="fp-card-body">
                @if(count($payrollAlerts) === 0)
                    <div class="fp-empty" style="padding:18px"><i class="ti ti-checks"></i><p>Aucune anomalie détectée</p></div>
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
    </div>

    {{-- Derniers bulletins --}}
    <div class="fp-card">
        <div class="fp-card-head">
            <div><h3>Derniers bulletins générés</h3><p>Aperçu de sortie — {{ $periodLabel }}</p></div>
            <div class="fp-card-actions">
                <a href="{{ route('hr.payroll.slips.index', ['period' => $period]) }}" class="fp-btn-sec fp-btn-sm">
                    <i class="ti ti-files"></i> Voir tous
                </a>
            </div>
        </div>
        <div class="fp-table-wrap">
            <table class="fp-table">
                <thead>
                    <tr>
                        <th>Employé</th>
                        <th>Rôle</th>
                        <th>Période</th>
                        <th>Brut DT</th>
                        <th>CNSS DT</th>
                        <th>IRPP DT</th>
                        <th>Net DT</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSlips as $slip)
                        <tr>
                            <td>
                                <span style="font-size:11px;font-weight:800;color:#101828">{{ $slip->employee?->name ?? '—' }}</span>
                            </td>
                            <td><span style="font-size:10px;color:#94a3b8">{{ ucfirst(str_replace('_',' ',$slip->employee?->role??'')) }}</span></td>
                            <td>{{ $slip->period_month?->format('M Y') ?? '—' }}</td>
                            <td><strong class="fp-money">{{ number_format((float)($slip->gross_salary??0),2,',',' ') }}</strong></td>
                            <td><span class="fp-money-neg">{{ number_format((float)($slip->cnss_employee_amount??0),2,',',' ') }}</span></td>
                            <td><span class="fp-money-neg">{{ number_format((float)($slip->irpp_amount??0),2,',',' ') }}</span></td>
                            <td><strong class="fp-money">{{ number_format((float)($slip->net_salary??0),2,',',' ') }}</strong></td>
                            <td>
                                @php $sc = $slip->status; @endphp
                                <span class="fp-pill {{ in_array($sc,['paid','validated','validated_direction']) ? 'paid' : ($sc === 'archived' ? 'archived' : 'draft') }}">
                                    {{ $sc }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">
                            <div class="fp-empty"><i class="ti ti-file-x"></i><p>Aucun bulletin pour cette période.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
