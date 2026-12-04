@php
    $activeTab ??= 'index';
@endphp

<div class="att-tabs">
    <a class="att-tab {{ $activeTab === 'index' ? 'active' : '' }}" href="{{ route('hr.attendance.index', ['date' => $dateValue ?? request('date'), 'depot_id' => $selectedDepotId ?? request('depot_id')]) }}">
        <i class="ti ti-calendar-user"></i>
        <span>Presence du jour</span>
    </a>

    <a class="att-tab {{ $activeTab === 'history' ? 'active' : '' }}" href="{{ route('hr.attendance.history', ['depot_id' => $selectedDepotId ?? request('depot_id')]) }}">
        <i class="ti ti-history"></i>
        <span>Historique</span>
    </a>
</div>
