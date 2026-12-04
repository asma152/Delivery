@extends('layouts.hr')

@section('title', 'Bulletins — ' . ($periodLabel ?? ''))
@section('page-title', 'Bulletins de salaire')
@section('page-subtitle', 'Suivi, workflow et validation des bulletins de la période')

@section('content')
@include('hr.payroll._theme')

@php
    $activeTab   = 'slips';
    $selectedEmployee = null;
    $employeeId  = null;
    $periodState = $periodRecord?->status === 'closed' ? 'closed' : 'open';

    $statusMap = [
        'draft'               => ['label' => 'Brouillon',        'class' => 'draft'],
        'calculated'          => ['label' => 'Calculé',          'class' => 'calculated'],
        'verified_hr'         => ['label' => 'Vérifié RH',       'class' => 'verified_hr'],
        'validated_direction' => ['label' => 'Validé direction', 'class' => 'validated_direction'],
        'paid'                => ['label' => 'Payé',             'class' => 'paid'],
        'archived'            => ['label' => 'Archivé',          'class' => 'archived'],
    ];

    $kpis = [
        ['label' => 'Employés',    'value' => $payrollSummary['employees_count']  ?? 0, 'icon' => 'ti-users',           'tone' => 'violet', 'sub' => 'Périmètre'],
        ['label' => 'Générés',     'value' => $payrollSummary['generated_count']  ?? 0, 'icon' => 'ti-file-invoice',    'tone' => 'blue',   'sub' => 'Bulletins créés'],
        ['label' => 'À vérifier',  'value' => $payrollSummary['verification_count']??0, 'icon' => 'ti-checkup-list',   'tone' => 'amber',  'sub' => 'En attente RH'],
        ['label' => 'Validés dir.','value' => $payrollSummary['validated_count']  ?? 0, 'icon' => 'ti-shield-check',   'tone' => 'green',  'sub' => 'Approuvés direction'],
        ['label' => 'Payés',       'value' => $payrollSummary['paid_count']       ?? 0, 'icon' => 'ti-credit-card-pay','tone' => 'green',  'sub' => 'Effectivement payés'],
    ];

    $workflowOrder = ['draft','calculated','verified_hr','validated_direction','paid','archived'];
@endphp

<div class="fp-page">
    @include('hr.payroll._module_nav', compact('activeTab','selectedEmployee','period','depotId','q','employeeId'))

    {{-- Topbar --}}
    <div class="fp-topbar">
        <div class="fp-topbar-left">
            <span class="fp-topbar-title">Bulletins {{ $periodLabel }}</span>
            <span class="fp-period-badge {{ $periodState }}">
                <i class="ti {{ $periodState === 'closed' ? 'ti-lock' : 'ti-lock-open' }}"></i>
                {{ $periodState === 'closed' ? 'Clôturée' : 'Ouverte' }}
            </span>
        </div>
        <div class="fp-topbar-actions">
            <form method="POST" action="{{ route('hr.payroll.mass-generate') }}" style="margin:0">
                @csrf
                <input type="hidden" name="period_month" value="{{ $period }}">
                @if($depotId)<input type="hidden" name="depot_id" value="{{ $depotId }}">@endif
                <button class="fp-btn fp-btn-sm" type="submit"><i class="ti ti-math-function"></i> Générer tout</button>
            </form>
            <a href="{{ route('hr.payroll.monthly', ['period' => $period, 'depot_id' => $depotId]) }}" class="fp-btn-sec fp-btn-sm">
                <i class="ti ti-arrow-left"></i> Gestion mensuelle
            </a>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="fp-kpis" style="grid-template-columns:repeat(5,minmax(0,1fr))">
        @foreach($kpis as $kpi)
            <div class="fp-kpi">
                <div class="fp-kpi-icon {{ $kpi['tone'] }}"><i class="ti {{ $kpi['icon'] }}"></i></div>
                <div class="fp-kpi-body">
                    <span>{{ $kpi['label'] }}</span>
                    <strong>{{ number_format((int)$kpi['value'],0,',',' ') }}</strong>
                    <small>{{ $kpi['sub'] }}</small>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filtres --}}
    <div class="fp-filters">
        <form method="GET" action="{{ route('hr.payroll.slips.index') }}" class="fp-filter-group">
            <select name="status" class="fp-select">
                <option value="">Tous statuts</option>
                @foreach($payrollStatusLabels as $v => $l)
                    <option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <select name="depot_id" class="fp-select" style="min-width:150px">
                <option value="">Tous dépôts</option>
                @foreach($depotOptions as $d)
                    <option value="{{ $d->id }}" @selected((string)$depotId===(string)$d->id)>{{ $d->code }} – {{ $d->name }}</option>
                @endforeach
            </select>
            <input type="month" name="period" class="fp-input" value="{{ $period }}">
            <input type="text" name="q" class="fp-input" value="{{ $q }}" placeholder="Nom, email…" style="min-width:160px">
            <button class="fp-btn fp-btn-sm" type="submit"><i class="ti ti-filter"></i> Filtrer</button>
            @if($q || $status || $depotId)
                <a href="{{ route('hr.payroll.slips.index', ['period' => $period]) }}" class="fp-btn-ghost fp-btn-sm"><i class="ti ti-x"></i></a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="fp-card">
        <div class="fp-card-head">
            <div><h3>Liste des bulletins</h3><p>{{ $slips->total() }} bulletin(s) — {{ $periodLabel }}</p></div>
        </div>
        <div class="fp-table-wrap">
            <table class="fp-table">
                <thead>
                    <tr>
                        <th>Employé</th>
                        <th>Dépôt</th>
                        <th>Période</th>
                        <th>Brut DT</th>
                        <th>CNSS salarié</th>
                        <th>IRPP</th>
                        <th>Net DT</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($slips as $slip)
                        @php $sMap = $statusMap[$slip->status] ?? ['label' => $slip->status, 'class' => 'draft']; @endphp
                        <tr>
                            <td>
                                <div class="fp-user">
                                    <div class="fp-av">
                                        @if($slip->employee?->profile_photo_path)
                                            <img src="{{ asset('storage/'.$slip->employee->profile_photo_path) }}" alt="">
                                        @else {{ strtoupper(mb_substr($slip->employee?->name??'E',0,1)) }} @endif
                                    </div>
                                    <div>
                                        <span class="fp-uname">{{ $slip->employee?->name ?? '—' }}</span>
                                        <span class="fp-umeta">{{ ucfirst(str_replace('_',' ',$slip->employee?->role??'')) }}</span>
                                    </div>
                                </div>
                            </td>
                            <td><span style="font-size:10.5px;font-weight:800">{{ $slip->employee?->depots?->pluck('code')->filter()->join(' / ') ?: '—' }}</span></td>
                            <td><span style="font-size:10.5px;font-weight:700">{{ $slip->period_month?->format('M Y') ?? '—' }}</span></td>
                            <td><strong class="fp-money">{{ number_format((float)($slip->gross_salary??0),2,',',' ') }}</strong></td>
                            <td><span class="fp-money-neg">{{ number_format((float)($slip->cnss_employee_amount??0),2,',',' ') }}</span></td>
                            <td><span class="fp-money-neg">{{ number_format((float)($slip->irpp_amount??0),2,',',' ') }}</span></td>
                            <td><strong class="fp-money">{{ number_format((float)($slip->net_salary??0),2,',',' ') }}</strong></td>
                            <td><span class="fp-pill {{ $sMap['class'] }}">{{ $sMap['label'] }}</span></td>
                            <td>
                                <div class="fp-actions">
                                    @if(!in_array($slip->status,['paid','archived']))
                                        {{-- Avancer le statut --}}
                                        @if($slip->status !== 'paid')
                                            <form method="POST" action="{{ route('hr.payroll.slips.paid', $slip) }}" style="margin:0">
                                                @csrf
                                                <button type="submit" class="fp-action pay fp-btn-sm"><i class="ti ti-credit-card-pay"></i> Payer</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('hr.payroll.slips.status', $slip) }}" style="margin:0;display:flex;gap:4px">
                                            @csrf
                                            <select name="status" class="fp-select" style="min-height:26px;font-size:9.5px;padding:0 7px;border-radius:8px">
                                                @foreach($workflowOrder as $ws)
                                                    <option value="{{ $ws }}" @selected($slip->status === $ws)>{{ $statusMap[$ws]['label'] ?? $ws }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="fp-action approve" style="padding:0 8px"><i class="ti ti-check"></i></button>
                                        </form>
                                    @else
                                        <span class="fp-pill paid">Payé</span>
                                    @endif
                                    <a href="{{ route('hr.payroll.employee.show', ['employee' => $slip->user_id, 'period' => $period]) }}" class="fp-action view fp-btn-sm">
                                        <i class="ti ti-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">
                            <div class="fp-empty"><i class="ti ti-file-x"></i><p>Aucun bulletin pour cette période et ce filtre.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="fp-footer">
            <span>{{ $slips->firstItem()??0 }}–{{ $slips->lastItem()??0 }} sur {{ $slips->total() }}</span>
            <div>{{ $slips->links() }}</div>
        </div>
    </div>

    {{-- Alertes --}}
    @if(count($payrollAlerts) > 0)
    <div class="fp-card">
        <div class="fp-card-head"><div><h3>Alertes période</h3></div></div>
        <div class="fp-card-body">
            <div class="fp-alerts">
                @foreach($payrollAlerts as $alert)
                    <div class="fp-alert {{ $alert['tone'] }}">
                        <div class="fp-alert-body"><strong>{{ $alert['title'] }}</strong><span>{{ $alert['description'] }}</span></div>
                        <strong>{{ $alert['count'] }}</strong>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
