@php
    $period    = $period    ?? request('period',     now()->format('Y-m'));
    $depotId   = $depotId   ?? request('depot_id');
    $q         = trim((string)($q ?? request('q', '')));
    $employeeId= $employeeId ?? request('employee_id') ?? ($selectedEmployee?->id ?? null);
    $activeTab = $activeTab  ?? 'monthly';

    $empUrl = ($selectedEmployee ?? null)
        ? route('hr.payroll.employee.show', ['employee' => $selectedEmployee->id, 'period' => $period, 'depot_id' => $depotId, 'q' => $q])
        : null;

    $tabs = [
        ['key' => 'monthly',     'label' => 'Paie du mois',    'icon' => 'ti-calendar-dollar',  'url' => route('hr.payroll.monthly', ['period' => $period, 'depot_id' => $depotId, 'employee_id' => $employeeId, 'q' => $q])],
        ['key' => 'employee',    'label' => 'Fiche salarié',   'icon' => 'ti-user-dollar',       'url' => $empUrl, 'disabled' => !$empUrl],
        ['key' => 'slips',       'label' => 'Bulletins',       'icon' => 'ti-file-invoice',      'url' => route('hr.payroll.slips.index', ['period' => $period, 'depot_id' => $depotId, 'q' => $q])],
        ['key' => 'adjustments', 'label' => 'Avances & primes', 'icon'=> 'ti-wallet',            'url' => route('hr.payroll.adjustments.index', ['period' => $period, 'depot_id' => $depotId, 'q' => $q])],
        ['key' => 'exports',     'label' => 'Rapports',        'icon' => 'ti-chart-bar',         'url' => route('hr.payroll.exports', ['period' => $period, 'depot_id' => $depotId])],
        ['key' => 'legal',       'label' => 'Règles',          'icon' => 'ti-scale',             'url' => route('hr.payroll.legal', ['period' => $period, 'depot_id' => $depotId, 'employee_id' => $employeeId, 'q' => $q])],
        ['key' => 'import',      'label' => 'Import Excel',    'icon' => 'ti-file-import',       'url' => route('hr.payroll.import', ['period' => $period])],
    ];
@endphp

<nav class="fp-tabs" aria-label="Navigation Finance & Paie">
    @foreach($tabs as $tab)
        @if($tab['disabled'] ?? false)
            <span class="fp-tab disabled">
                <i class="ti {{ $tab['icon'] }}"></i>{{ $tab['label'] }}
            </span>
        @else
            <a class="fp-tab {{ $activeTab === $tab['key'] ? 'active' : '' }}" href="{{ $tab['url'] }}">
                <i class="ti {{ $tab['icon'] }}"></i>{{ $tab['label'] }}
            </a>
        @endif
    @endforeach
</nav>
