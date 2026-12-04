@php
    $payrollQuery = array_filter([
        'period' => $period ?? request('period'),
        'depot_id' => $depotId ?? request('depot_id'),
    ], fn ($value) => filled($value));
@endphp

<nav class="pay-subnav" aria-label="Navigation paie RH">
    <a href="{{ route('hr.payroll.monthly', $payrollQuery) }}" class="{{ request()->routeIs('hr.payroll.index') || request()->routeIs('hr.payroll.monthly') ? 'active' : '' }}">
        <i class="ti ti-layout-grid"></i>
        Gestion mensuelle
    </a>
    <a href="{{ route('hr.payroll.slips.index', $payrollQuery) }}" class="{{ request()->routeIs('hr.payroll.slips.index') || request()->routeIs('hr.payroll.employee.show') ? 'active' : '' }}">
        <i class="ti ti-file-invoice"></i>
        Bulletins
    </a>
    <a href="{{ route('hr.payroll.adjustments.index', $payrollQuery) }}" class="{{ request()->routeIs('hr.payroll.adjustments.index') ? 'active' : '' }}">
        <i class="ti ti-arrows-left-right"></i>
        Mouvements RH
    </a>
    <a href="{{ route('hr.payroll.exports', $payrollQuery) }}" class="{{ request()->routeIs('hr.payroll.exports') ? 'active' : '' }}">
        <i class="ti ti-file-export"></i>
        Exports
    </a>
    <a href="{{ route('hr.payroll.legal', $payrollQuery) }}" class="{{ request()->routeIs('hr.payroll.legal') ? 'active' : '' }}">
        <i class="ti ti-scale"></i>
        Moteur legal
    </a>
</nav>
