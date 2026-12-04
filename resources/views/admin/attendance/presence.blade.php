@php
    $isAdminAttendanceViewer = (string) (auth()->user()?->role ?? '') === 'admin';
    $hasDepot = $selectedDepot !== null;
    $hasDepotOptions = $depotOptions->isNotEmpty();
    $heroKicker = $isAdminAttendanceViewer ? 'Admin / presence depots' : 'Depot / pointage terrain';
    $heroTitle = $isAdminAttendanceViewer ? 'Presence quotidienne par depot' : 'Saisie quotidienne des livreurs';
    $heroDescription = $isAdminAttendanceViewer
        ? 'L administration controle ici la presence du jour, change de depot directement et suit les retards sans passer par le profil d un responsable.'
        : 'Le responsable depot travaille uniquement sur les livreurs rattaches a son depot. Les absences et retards declares ici remontent automatiquement vers RH avec historique.';
@endphp
@extends($isAdminAttendanceViewer ? 'layouts.admin' : 'layouts.depot')

@section('title', $isAdminAttendanceViewer ? 'Presence depots' : 'Presence du jour')
@section('page-title', $isAdminAttendanceViewer ? 'Presence depots' : 'Presence du jour')
@section('page-subtitle', $isAdminAttendanceViewer
    ? 'Vue admin centralisee des presences, retards et absences sur tous les depots.'
    : 'Le responsable depot declare les presences, retards et absences des livreurs de son depot.')

@section('topbar-actions')
    @unless($isAdminAttendanceViewer)
        <div class="depot-meta-pill">
            <i class="ti ti-calendar-event"></i>
            <span>{{ $dateLabel }}</span>
        </div>
    @endunless
@endsection


<style>
.presence-shell{display:grid;gap:16px}
.presence-panel{
    background:#fff;
    border:1px solid #e4eaf3;
    border-radius:18px;
    box-shadow:0 10px 28px rgba(15,23,42,.04);
    padding:18px;
}
.presence-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:14px;
    flex-wrap:wrap;
}
.presence-head-copy{
    display:grid;
    gap:4px;
}
.presence-kicker{
    font-size:10px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:#7c3aed;
}
.presence-head h2{
    font-size:20px;
    line-height:1.1;
    color:#111827;
    font-weight:900;
    letter-spacing:-.03em;
}
.presence-head p{
    color:#667085;
    font-size:12px;
    font-weight:700;
    line-height:1.55;
}
.presence-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
}
.presence-btn,
.presence-btn-secondary,
.presence-btn-success{
    min-height:38px;
    padding:0 14px;
    border-radius:12px;
    border:1px solid transparent;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    font-size:12px;
    font-weight:900;
    text-decoration:none;
}
.presence-btn{
    background:linear-gradient(135deg,#3a2d6e,#4d38a5);
    color:#fff;
}
.presence-btn-secondary{
    background:#fff;
    border-color:#dbe4ef;
    color:#344054;
}
.presence-btn-success{
    background:linear-gradient(135deg,#0f9f6e,#16a34a);
    color:#fff;
}
.presence-btn[disabled],
.presence-btn-secondary[disabled],
.presence-btn-success[disabled]{
    opacity:.58;
    cursor:not-allowed;
}
.presence-badge{
    display:inline-flex;
    align-items:center;
    min-height:28px;
    padding:0 10px;
    border-radius:999px;
    font-size:11px;
    font-weight:900;
}
.presence-badge.draft{background:#eef2ff;color:#4338ca}
.presence-badge.submitted{background:#fff7ed;color:#ea580c}
.presence-badge.validated{background:#ecfdf3;color:#15803d}
.presence-summary{
    display:grid;
    grid-template-columns:repeat(6,minmax(0,1fr));
    gap:12px;
}
.presence-stat{
    padding:14px;
    border:1px solid #edf2f7;
    border-radius:16px;
    background:#fbfcff;
    display:grid;
    gap:8px;
}
.presence-stat-top{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:8px;
}
.presence-stat-top small{
    color:#64748b;
    font-size:10px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.06em;
}
.presence-stat-icon{
    width:34px;
    height:34px;
    border-radius:12px;
    display:grid;
    place-items:center;
    font-size:16px;
}
.presence-stat.present .presence-stat-icon{background:#ecfdf3;color:#16a34a}
.presence-stat.late .presence-stat-icon{background:#fff7ed;color:#f97316}
.presence-stat.absent .presence-stat-icon{background:#fff1f2;color:#ef4444}
.presence-stat.mission .presence-stat-icon{background:#eff6ff;color:#2563eb}
.presence-stat.rest_day .presence-stat-icon{background:#f5f3ff;color:#7c3aed}
.presence-stat.half_day .presence-stat-icon{background:#faf5ff;color:#9333ea}
.presence-stat strong{
    font-size:24px;
    line-height:1;
    color:#111827;
    font-weight:950;
}
.presence-stat span{
    color:#101828;
    font-size:12px;
    font-weight:800;
}
.presence-stat em{
    color:#667085;
    font-size:11px;
    font-style:normal;
    font-weight:700;
}
.presence-toolbar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:14px;
    flex-wrap:wrap;
}
.presence-filters{
    display:grid;
    grid-template-columns:190px 160px minmax(220px,1fr) 180px auto;
    gap:10px;
    flex:1;
}
.presence-input,
.presence-select,
.presence-time,
.presence-note,
.presence-status{
    min-height:38px;
    border-radius:12px;
    border:1px solid #dbe4ef;
    background:#fff;
    color:#101828;
    font-size:12px;
    font-weight:800;
}
.presence-input,
.presence-select,
.presence-time,
.presence-status{
    padding:0 12px;
}
.presence-note{
    width:100%;
    min-width:220px;
    padding:9px 12px;
}

/* ===== FIX TABLEAU LARGE ===== */

.presence-layout{
    display:block;
    width:100%;
}

.presence-panel{
    width:100%;
    max-width:100%;
}

.presence-table-wrap{
    width:100%;
    overflow:visible;
    border:1px solid #edf2f7;
    border-radius:16px;
}

.presence-table{
    width:100%;
    min-width:100%;
    table-layout:fixed;
    border-collapse:collapse;
}

.presence-table th:nth-child(1),
.presence-table td:nth-child(1){width:16%;}

.presence-table th:nth-child(2),
.presence-table td:nth-child(2){width:15%;}

.presence-table th:nth-child(3),
.presence-table td:nth-child(3),
.presence-table th:nth-child(4),
.presence-table td:nth-child(4),
.presence-table th:nth-child(5),
.presence-table td:nth-child(5){width:10%;}

.presence-table th:nth-child(6),
.presence-table td:nth-child(6){width:7%;}

.presence-table th:nth-child(7),
.presence-table td:nth-child(7){width:22%;}

.presence-table th:nth-child(8),
.presence-table td:nth-child(8){width:10%;}

.presence-status,
.presence-time,
.presence-note{
    width:100%;
    min-width:0;
    box-sizing:border-box;
}

.presence-user{
    min-width:0;
}

.presence-user strong,
.presence-user span{
    white-space:normal;
    word-break:break-word;
}

@media (max-width:1200px){
    .presence-table-wrap{overflow-x:auto;}
    .presence-table{
        min-width:1100px;
        table-layout:auto;
    }
}

.presence-table th,
.presence-table td{
    padding:14px 15px;
    border-top:1px solid #edf2f7;
    vertical-align:middle;
}
.presence-table th{
    background:#fbfcff;
    text-align:left;
    color:#64748b;
    font-size:10px;
    font-weight:900;
    letter-spacing:.06em;
    text-transform:uppercase;
}
.presence-table td{
    background:#fff;
}
.presence-user{
    display:flex;
    align-items:center;
    gap:10px;
}
.presence-avatar{
    width:38px;
    height:38px;
    border-radius:12px;
    overflow:hidden;
    background:#efeaff;
    color:#4338ca;
    display:grid;
    place-items:center;
    font-size:12px;
    font-weight:900;
}
.presence-avatar img{width:100%;height:100%;object-fit:cover}
.presence-user strong{
    display:block;
    color:#101828;
    font-size:12px;
    font-weight:900;
}
.presence-user span{
    display:block;
    margin-top:2px;
    color:#667085;
    font-size:11px;
    font-weight:700;
}
.presence-status.present{background:#ecfdf3;color:#15803d;border-color:#bbf7d0}
.presence-status.late{background:#fff7ed;color:#f97316;border-color:#fdba74}
.presence-status.absent{background:#fff1f2;color:#ef4444;border-color:#fecdd3}
.presence-status.mission{background:#eff6ff;color:#2563eb;border-color:#bfdbfe}
.presence-status.rest_day{background:#f5f3ff;color:#7c3aed;border-color:#ddd6fe}
.presence-status.half_day{background:#faf5ff;color:#9333ea;border-color:#e9d5ff}
.presence-note-muted{
    color:#98a2b3;
    font-size:12px;
    font-weight:700;
}
.presence-side-list{
    display:grid;
    gap:10px;
}
.presence-side-item{
    padding:12px;
    border:1px solid #edf2f7;
    border-radius:14px;
    background:#fff;
    display:grid;
    gap:6px;
}
.presence-side-item strong{
    color:#101828;
    font-size:12px;
    font-weight:900;
}
.presence-side-item p{
    color:#667085;
    font-size:12px;
    font-weight:700;
    line-height:1.5;
}
.presence-side-item small{
    color:#98a2b3;
    font-size:11px;
    font-weight:800;
}
.presence-info{
    padding:13px 14px;
    border-radius:14px;
    border:1px solid #dbe4ef;
    background:#f8fafc;
    color:#475467;
    font-size:12px;
    font-weight:700;
}
.presence-warning{
    border-color:#fde68a;
    background:#fffbeb;
    color:#92400e;
}
@media (max-width: 1240px){
    .presence-summary{grid-template-columns:repeat(3,minmax(0,1fr))}
    .presence-layout{grid-template-columns:1fr}
}
@media (max-width: 900px){
    .presence-filters{grid-template-columns:1fr}
    .presence-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
}
</style>


@section('content')
@php
    $statusIcons = [
        'present' => 'ti ti-user-check',
        'late' => 'ti ti-clock-hour-4',
        'absent' => 'ti ti-user-x',
        'mission' => 'ti ti-briefcase',
        'rest_day' => 'ti ti-home',
        'half_day' => 'ti ti-clock-share',
    ];
@endphp

<div class="presence-shell">
    <section class="presence-panel">
        <div class="presence-head">
            <div class="presence-head-copy">
                <span class="presence-kicker">{{ $heroKicker }}</span>
                <h2>{{ $heroTitle }}</h2>
                <p>{{ $heroDescription }}</p>
            </div>

            <div class="presence-actions">
                <span class="presence-badge {{ $workflowState }}">{{ $workflowLabels[$workflowState] ?? $workflowState }}</span>

                <form method="GET" action="{{ route('admin.depot-attendance.today') }}">
                    <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">
                    <input type="hidden" name="date" value="{{ $dateValue }}">
                    <button class="presence-btn-secondary" type="submit">
                        <i class="ti ti-refresh"></i>
                        Actualiser
                    </button>
                </form>
            </div>
        </div>
    </section>

    @if(!$hasDepot)
        <div class="presence-info presence-warning">
            {{ $isAdminAttendanceViewer
                ? "Aucun depot actif n'est disponible pour afficher la presence."
                : "Aucun depot n'est encore rattache a ce compte. Attribuez ce responsable a un depot depuis l'administration pour commencer la saisie quotidienne." }}
        </div>
    @endif

    <section class="presence-summary">
        @foreach(['present', 'late', 'absent', 'mission', 'rest_day', 'half_day'] as $statusKey)
            @php
                $card = $summary[$statusKey] ?? ['count' => 0, 'percentage' => 0, 'label' => $statusKey];
            @endphp
            <article class="presence-stat {{ $statusKey }}">
                <div class="presence-stat-top">
                    <small>{{ $card['label'] }}</small>
                    <div class="presence-stat-icon">
                        <i class="{{ $statusIcons[$statusKey] ?? 'ti ti-circle' }}"></i>
                    </div>
                </div>
                <strong>{{ $card['count'] }}</strong>
                <span>{{ $card['label'] }}</span>
                <em>{{ number_format((float) $card['percentage'], 1, ',', ' ') }}%</em>
            </article>
        @endforeach
    </section>

    <div class="presence-layout">
        <section class="presence-panel">
            <div class="presence-toolbar">
                <form class="presence-filters" method="GET" action="{{ route('admin.depot-attendance.today') }}">
                    <select class="presence-select" name="depot_id">
                        @if($hasDepotOptions)
                            @foreach($depotOptions as $depot)
                                <option value="{{ $depot->id }}" @selected((string) $selectedDepot?->id === (string) $depot->id)>{{ $depot->code }} - {{ $depot->name }}</option>
                            @endforeach
                        @else
                            <option value="">Aucun depot</option>
                        @endif
                    </select>
                    <input class="presence-input" type="date" name="date" value="{{ $dateValue }}">
                    <input class="presence-input" type="text" name="q" value="{{ $q }}" placeholder="Rechercher un livreur...">
                    <select class="presence-select" name="status">
                        <option value="">Tous les statuts</option>
                        @foreach($statusOptions as $option)
                            <option value="{{ $option['value'] }}" @selected($statusFilter === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    <button class="presence-btn-secondary" type="submit">
                        <i class="ti ti-filter-search"></i>
                        Filtrer
                    </button>
                </form>

                <div class="presence-actions">
                    <button class="presence-btn" type="submit" form="presenceForm" @disabled(!$hasDepot || $isLocked)>
                        <i class="ti ti-device-floppy"></i>
                        Brouillon
                    </button>

                    <button class="presence-btn-success" type="submit" form="presenceForm" formaction="{{ route('admin.depot-attendance.submit') }}" @disabled(!$hasDepot || $isLocked)>
                        <i class="ti ti-send"></i>
                        Envoyer a RH
                    </button>
                </div>
            </div>

            <form id="presenceForm" method="POST" action="{{ route('admin.depot-attendance.save') }}" style="margin-top:16px">
                @csrf
                <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">
                <input type="hidden" name="attendance_date" value="{{ $dateValue }}">

                <div class="presence-table-wrap">
                    <table class="presence-table">
                        <thead>
                            <tr>
                                <th>Livreur</th>
                                <th>Statut</th>
                                <th>Heure prevue</th>
                                <th>Heure arrivee</th>
                                <th>Heure depart</th>
                                <th>Retard</th>
                                <th>Note</th>
                                <th>Workflow</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $index => $row)
                                <tr>
                                    <td>
                                        <div class="presence-user">
                                            <div class="presence-avatar">
                                                @if($row['avatar_url'])
                                                    <img src="{{ $row['avatar_url'] }}" alt="{{ $row['driver']->name }}">
                                                @else
                                                    {{ $row['initials'] }}
                                                @endif
                                            </div>

                                            <div>
                                                <strong>{{ $row['driver']->name }}</strong>
                                                <span>{{ $row['driver_code'] }}</span>
                                            </div>
                                        </div>
                                        <input type="hidden" name="entries[{{ $index }}][user_id]" value="{{ $row['driver']->id }}">
                                    </td>
                                    <td>
                                        <select class="presence-status {{ $row['status'] }}" name="entries[{{ $index }}][status]" @disabled(!$hasDepot || $isLocked)>
                                            @foreach($statusOptions as $option)
                                                <option value="{{ $option['value'] }}" @selected($row['status'] === $option['value'])>{{ $option['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input class="presence-time" type="time" name="entries[{{ $index }}][scheduled_start_at]" value="{{ $row['scheduled_start_at'] }}" @disabled(!$hasDepot || $isLocked)>
                                    </td>
                                    <td>
                                        <input class="presence-time" type="time" name="entries[{{ $index }}][check_in_at]" value="{{ $row['check_in_at'] }}" @disabled(!$hasDepot || $isLocked)>
                                    </td>
                                    <td>
                                        <input class="presence-time" type="time" name="entries[{{ $index }}][check_out_at]" value="{{ $row['check_out_at'] }}" @disabled(!$hasDepot || $isLocked)>
                                    </td>
                                    <td>
                                        <input class="presence-time" type="number" min="0" max="720" name="entries[{{ $index }}][late_minutes]" value="{{ $row['late_minutes'] ?: '' }}" placeholder="0" @disabled(!$hasDepot || $isLocked)>
                                    </td>
                                    <td>
                                        <input class="presence-note" type="text" name="entries[{{ $index }}][notes]" value="{{ $row['notes'] }}" placeholder="Observation ou justification" @disabled(!$hasDepot || $isLocked)>
                                    </td>
                                    <td>
                                        <span class="presence-badge {{ $row['workflow_status'] }}">{{ $row['workflow_label'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="presence-note-muted">
                                        @if($hasDepot)
                                            Aucun livreur actif n'est rattache a ce depot.
                                        @else
                                            {{ $isAdminAttendanceViewer ? "Aucun depot actif n'est disponible." : "Aucun depot n'est disponible pour ce compte." }}
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            <div class="presence-info" style="margin-top:14px">
                @if($isLocked)
                    Cette journee a deja ete envoyee a RH. Les modifications depot sont maintenant bloquees, mais tout reste visible dans l'historique.
                @else
                    {{ $isAdminAttendanceViewer
                        ? "Une fois la journee envoyee a RH, cette date reste visible mais les saisies depot sont bloquees."
                        : "Une fois la journee envoyee a RH, le responsable depot ne peut plus modifier les saisies de cette date." }}
                @endif
            </div>
        </section>

    </div>
</div>
@endsection
