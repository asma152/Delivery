@extends('layouts.hr')

@section('title', 'Presence RH')
@section('page-title', 'Presence')
@section('page-subtitle', 'Le service RH voit automatiquement les presences, absences et retards declares par depot.')

@section('content')
@include('hr.attendance._theme')

@php
    $activeTab = 'index';
    $statusIcons = [
        'present' => 'ti ti-user-check',
        'late' => 'ti ti-clock-hour-4',
        'absent' => 'ti ti-user-x',
        'mission' => 'ti ti-briefcase',
        'rest_day' => 'ti ti-home',
        'half_day' => 'ti ti-clock-share',
    ];
@endphp

<div class="att-shell">
    @include('hr.attendance._nav', compact('activeTab', 'dateValue', 'selectedDepotId'))

    <section class="att-card">
        <div class="att-head">
            <div class="att-head-copy">
                <span class="att-breadcrumb">RH / Presence / Jour</span>
                <h2 class="att-title">Presences & retards - {{ $dateLabel }}</h2>
                <p class="att-subtitle">Les signalements depot sont centralises ici avec les coordonnees du livreur et l'historique de validation RH.</p>
            </div>

            <div class="att-actions">
                @if($selectedDepotId && $pendingValidationCount > 0)
                    <form method="POST" action="{{ route('hr.attendance.validate') }}">
                        @csrf
                        <input type="hidden" name="attendance_date" value="{{ $dateValue }}">
                        <input type="hidden" name="depot_id" value="{{ $selectedDepotId }}">
                        <button class="att-btn" type="submit">
                            <i class="ti ti-circle-check"></i>
                            Valider la journee
                        </button>
                    </form>
                @endif

                <a class="att-btn-secondary" href="{{ route('hr.attendance.history', ['depot_id' => $selectedDepotId]) }}">
                    <i class="ti ti-history"></i>
                    Voir l'historique
                </a>
            </div>
        </div>

        <div class="att-grid" style="margin-top:18px">
            @foreach(['present', 'late', 'absent', 'mission', 'rest_day', 'half_day'] as $statusKey)
                @php
                    $card = $summary[$statusKey] ?? ['count' => 0, 'percentage' => 0, 'label' => $statusKey];
                @endphp
                <article class="att-stat {{ $statusKey }}">
                    <div class="att-stat-top">
                        <small>{{ $card['label'] }}</small>
                        <div class="att-stat-icon">
                            <i class="{{ $statusIcons[$statusKey] ?? 'ti ti-circle' }}"></i>
                        </div>
                    </div>
                    <strong>{{ $card['count'] }}</strong>
                    <small>{{ number_format((float) $card['percentage'], 1, ',', ' ') }}%</small>
                </article>
            @endforeach
        </div>

        <form class="att-filters" method="GET" action="{{ route('hr.attendance.index') }}">
            <input class="att-input" type="date" name="date" value="{{ $dateValue }}">
            <select class="att-select" name="depot_id">
                <option value="">Tous les depots</option>
                @foreach($depotOptions as $depot)
                    <option value="{{ $depot->id }}" @selected((string) $selectedDepotId === (string) $depot->id)>{{ $depot->code }} - {{ $depot->name }}</option>
                @endforeach
            </select>
            <select class="att-select" name="workflow_status">
                <option value="">Tous les workflows</option>
                @foreach($workflowLabels as $value => $label)
                    <option value="{{ $value }}" @selected($workflowFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <input class="att-input" type="text" name="q" value="{{ $q }}" placeholder="Nom, telephone, adresse">
            <button class="att-btn" type="submit">
                <i class="ti ti-filter-search"></i>
                Actualiser
            </button>
        </form>
    </section>

    <section class="att-page-grid">
        <article class="att-card">
            <div class="att-head">
                <div class="att-head-copy">
                    <h3 style="font-size:18px;font-weight:950;color:#101828">Flux presence terrain</h3>
                    <p class="att-subtitle">Chaque ligne ci-dessous est issue de la saisie depot. Les absences et retards restent historises.</p>
                </div>
            </div>

            <div class="att-table-wrap">
                <table class="att-table">
                    <thead>
                        <tr>
                            <th>Livreur</th>
                            <th>Depot</th>
                            <th>Statut</th>
                            <th>Arrivee</th>
                            <th>Depart</th>
                            <th>Retard</th>
                            <th>Workflow</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                            @php
                                $initials = collect(explode(' ', trim((string) $record->driver?->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp
                            <tr>
                                <td>
                                    <div class="att-user">
                                        <div class="att-avatar">
                                            @if($record->driver?->profile_photo_path)
                                                <img src="{{ asset('storage/' . $record->driver->profile_photo_path) }}" alt="{{ $record->driver->name }}">
                                            @else
                                                {{ $initials }}
                                            @endif
                                        </div>
                                        <div>
                                            <strong>{{ $record->driver?->name }}</strong>
                                            <span>{{ $record->driver?->phone ?: 'Telephone non renseigne' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $record->depot?->code }} - {{ $record->depot?->name }}</td>
                                <td><span class="att-chip {{ $record->status }}">{{ $statusLabels[$record->status] ?? $record->status }}</span></td>
                                <td>{{ $record->check_in_at ?: '--' }}</td>
                                <td>{{ $record->check_out_at ?: '--' }}</td>
                                <td>{{ $record->late_minutes ? $record->late_minutes . ' min' : '--' }}</td>
                                <td><span class="att-chip {{ $record->workflow_status }}">{{ $workflowLabels[$record->workflow_status] ?? $record->workflow_status }}</span></td>
                                <td>{{ $record->notes ?: ($record->driver?->address ?: '--') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">Aucune presence enregistree pour cette date.</td>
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
                    <h3 style="font-size:18px;font-weight:950;color:#101828">Alertes RH</h3>
                    <p class="att-subtitle">Les notifications absence et retard restent visibles ici et dans la cloche RH.</p>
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
                        <p>Les absences et retards signales par depot apparaitront ici automatiquement.</p>
                    </article>
                @endforelse
            </div>
        </aside>
    </section>
</div>
@endsection
