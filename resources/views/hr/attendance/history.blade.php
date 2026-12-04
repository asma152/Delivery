@extends('layouts.hr')

@section('title', 'Historique presence')
@section('page-title', 'Historique presence')
@section('page-subtitle', 'Consultez le journal des presences, absences et retards de tous les depots.')

@section('content')
@include('hr.attendance._theme')

@php
    $activeTab = 'history';
@endphp

<div class="att-shell">
    @include('hr.attendance._nav', compact('activeTab'))

    <section class="att-card">
        <div class="att-head">
            <div class="att-head-copy">
                <span class="att-breadcrumb">RH / Presence / Historique</span>
                <h2 class="att-title">Historique complet presence</h2>
                <p class="att-subtitle">Toutes les saisies depot, les retards et les validations RH sont conservees pour suivi et audit.</p>
            </div>
        </div>

        <form class="att-filters" method="GET" action="{{ route('hr.attendance.history') }}">
            <select class="att-select" name="depot_id">
                <option value="">Tous les depots</option>
                @foreach($depotOptions as $depot)
                    <option value="{{ $depot->id }}" @selected((string) ($filters['depot_id'] ?? '') === (string) $depot->id)>{{ $depot->code }} - {{ $depot->name }}</option>
                @endforeach
            </select>
            <input class="att-input" type="date" name="from" value="{{ $filters['from'] }}">
            <input class="att-input" type="date" name="to" value="{{ $filters['to'] }}">
            <select class="att-select" name="status">
                <option value="">Tous les statuts</option>
                @foreach($statusOptions as $option)
                    <option value="{{ $option['value'] }}" @selected($filters['status'] === $option['value'])>{{ $option['label'] }}</option>
                @endforeach
            </select>
            <select class="att-select" name="workflow_status">
                <option value="">Tous les workflows</option>
                @foreach($workflowLabels as $value => $label)
                    <option value="{{ $value }}" @selected($filters['workflow_status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <input class="att-input" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Nom, telephone, depot">
            <button class="att-btn" type="submit">
                <i class="ti ti-filter-search"></i>
                Filtrer
            </button>
        </form>
    </section>

    <section class="att-page-grid">
        <article class="att-card">
            <div class="att-table-wrap" style="margin-top:0">
                <table class="att-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Livreur</th>
                            <th>Depot</th>
                            <th>Statut</th>
                            <th>Retard</th>
                            <th>Workflow</th>
                            <th>Saisi par</th>
                            <th>Valide par</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                            <tr>
                                <td>{{ optional($record->attendance_date)->format('d/m/Y') }}</td>
                                <td>{{ $record->driver?->name }}</td>
                                <td>{{ $record->depot?->code }} - {{ $record->depot?->name }}</td>
                                <td><span class="att-chip {{ $record->status }}">{{ $statusLabels[$record->status] ?? $record->status }}</span></td>
                                <td>{{ $record->late_minutes ? $record->late_minutes . ' min' : '--' }}</td>
                                <td><span class="att-chip {{ $record->workflow_status }}">{{ $workflowLabels[$record->workflow_status] ?? $record->workflow_status }}</span></td>
                                <td>{{ $record->marker?->name ?: '--' }}</td>
                                <td>{{ $record->validator?->name ?: '--' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">Aucune ligne de presence sur cette periode.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top:18px">
                {{ $records->links() }}
            </div>
        </article>

        <aside class="att-card">
            <div class="att-head">
                <div class="att-head-copy">
                    <h3 style="font-size:18px;font-weight:950;color:#101828">Historique alertes</h3>
                    <p class="att-subtitle">Chaque alerte RH d'absence ou de retard est conservee et consultable.</p>
                </div>
            </div>

            <div class="att-alert-list">
                @forelse($recentAlerts as $alert)
                    <article class="att-alert-item">
                        <strong>{{ $alert->title }}</strong>
                        <p>{{ $alert->message }}</p>
                        <small>{{ optional($alert->created_at)->locale('fr')->isoFormat('HH:mm - D MMM YYYY') }}</small>
                    </article>
                @empty
                    <article class="att-alert-item">
                        <strong>Aucune alerte</strong>
                        <p>Les futurs retards et absences remonteront ici automatiquement.</p>
                    </article>
                @endforelse
            </div>
        </aside>
    </section>
</div>
@endsection
