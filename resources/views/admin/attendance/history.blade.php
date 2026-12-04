@php
    $isAdminAttendanceViewer = (string) (auth()->user()?->role ?? '') === 'admin';
    $hasDepots = $depotOptions->isNotEmpty();
    $heroKicker = $isAdminAttendanceViewer ? 'Admin / historique depots' : 'Depot / historique';
    $heroDescription = $isAdminAttendanceViewer
        ? 'L administration consulte ici l historique complet de presence sur tous les depots sans passer par une fiche responsable.'
        : 'Le responsable depot retrouve ici toutes les presences, absences, retards et validations RH liees a son depot.';
@endphp
@extends($isAdminAttendanceViewer ? 'layouts.admin' : 'layouts.depot')

@section('title', $isAdminAttendanceViewer ? 'Historique depots' : 'Historique presence')
@section('page-title', $isAdminAttendanceViewer ? 'Historique depots' : 'Historique presence')
@section('page-subtitle', $isAdminAttendanceViewer
    ? 'Journal admin des presences, retards et absences pour tous les depots.'
    : 'Journal des presences, retards et absences deja declares pour le depot rattache a ce compte.')


<style>
.history-shell{display:grid;gap:16px}
.history-panel{
    background:#fff;
    border:1px solid #e4eaf3;
    border-radius:18px;
    box-shadow:0 10px 28px rgba(15,23,42,.04);
    padding:18px;
}
.history-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:14px;
    flex-wrap:wrap;
}
.history-head-copy{
    display:grid;
    gap:4px;
}
.history-kicker{
    font-size:10px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:#7c3aed;
}
.history-head h2{
    font-size:20px;
    line-height:1.1;
    color:#111827;
    font-weight:900;
    letter-spacing:-.03em;
}
.history-head p{
    color:#667085;
    font-size:12px;
    font-weight:700;
    line-height:1.55;
}
.history-filters{
    display:grid;
    grid-template-columns:repeat(6,minmax(0,1fr));
    gap:10px;
}
.history-input,
.history-select{
    min-height:38px;
    border-radius:12px;
    border:1px solid #dbe4ef;
    background:#fff;
    color:#101828;
    padding:0 12px;
    font-size:12px;
    font-weight:800;
}
.history-btn{
    min-height:38px;
    border:none;
    border-radius:12px;
    background:linear-gradient(135deg,#3a2d6e,#4d38a5);
    color:#fff;
    font-size:12px;
    font-weight:900;
}
.history-table-wrap{
    overflow:auto;
    border:1px solid #edf2f7;
    border-radius:16px;
}
.history-table{
    width:100%;
    min-width:960px;
    border-collapse:collapse;
}
.history-table th,
.history-table td{
    padding:14px 15px;
    border-top:1px solid #edf2f7;
}
.history-table th{
    background:#fbfcff;
    text-align:left;
    color:#64748b;
    font-size:10px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.06em;
}
.history-table td{
    background:#fff;
    color:#101828;
    font-size:12px;
    font-weight:700;
}
.history-chip{
    display:inline-flex;
    align-items:center;
    min-height:28px;
    padding:0 10px;
    border-radius:999px;
    font-size:11px;
    font-weight:900;
}
.history-chip.present{background:#ecfdf3;color:#15803d}
.history-chip.late{background:#fff7ed;color:#ea580c}
.history-chip.absent{background:#fff1f2;color:#be123c}
.history-chip.mission{background:#eff6ff;color:#1d4ed8}
.history-chip.rest_day{background:#f5f3ff;color:#7c3aed}
.history-chip.half_day{background:#faf5ff;color:#9333ea}
.history-chip.draft{background:#eef2ff;color:#4338ca}
.history-chip.submitted{background:#fff7ed;color:#ea580c}
.history-chip.validated{background:#ecfdf3;color:#15803d}
.history-info{
    padding:13px 14px;
    border-radius:14px;
    border:1px solid #dbe4ef;
    background:#f8fafc;
    color:#475467;
    font-size:12px;
    font-weight:700;
}
.history-warning{
    border-color:#fde68a;
    background:#fffbeb;
    color:#92400e;
}
@media (max-width: 1120px){
    .history-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width: 700px){
    .history-filters{grid-template-columns:1fr}
}
</style>


@section('content')
<div class="history-shell">
    <section class="history-panel">
        <div class="history-head">
            <div class="history-head-copy">
                <span class="history-kicker">{{ $heroKicker }}</span>
                <h2>Historique complet des saisies</h2>
                <p>{{ $heroDescription }}</p>
            </div>
        </div>
    </section>

    @if(!$hasDepots)
        <div class="history-info history-warning">
            {{ $isAdminAttendanceViewer
                ? "Aucun depot actif n'est disponible pour l'historique."
                : "Aucun depot n'est encore rattache a ce compte. L'historique apparaitra des qu'un depot lui sera attribue." }}
        </div>
    @endif

    <section class="history-panel">
        <form class="history-filters" method="GET" action="{{ route('admin.depot-attendance.history') }}">
            <select class="history-select" name="depot_id">
                @if($hasDepots)
                    @foreach($depotOptions as $depot)
                        <option value="{{ $depot->id }}" @selected((string) ($filters['depot_id'] ?? '') === (string) $depot->id)>{{ $depot->code }} - {{ $depot->name }}</option>
                    @endforeach
                @else
                    <option value="">Aucun depot</option>
                @endif
            </select>

            <input class="history-input" type="date" name="from" value="{{ $filters['from'] }}">
            <input class="history-input" type="date" name="to" value="{{ $filters['to'] }}">
            <select class="history-select" name="status">
                <option value="">Tous les statuts</option>
                @foreach($statusOptions as $option)
                    <option value="{{ $option['value'] }}" @selected($filters['status'] === $option['value'])>{{ $option['label'] }}</option>
                @endforeach
            </select>
            <select class="history-select" name="workflow_status">
                <option value="">Tous les workflows</option>
                @foreach($workflowLabels as $value => $label)
                    <option value="{{ $value }}" @selected($filters['workflow_status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <div style="display:flex;gap:10px">
                <input class="history-input" style="flex:1" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Nom ou telephone">
                <button class="history-btn" type="submit">Filtrer</button>
            </div>
        </form>
    </section>

    <section class="history-panel">
        <div class="history-table-wrap">
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Livreur</th>
                        <th>Depot</th>
                        <th>Statut</th>
                        <th>Retard</th>
                        <th>Workflow</th>
                        <th>Note</th>
                        <th>Saisi par</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>{{ optional($record->attendance_date)->format('d/m/Y') }}</td>
                            <td>{{ $record->driver?->name ?: '--' }}</td>
                            <td>{{ $record->depot?->code }} - {{ $record->depot?->name }}</td>
                            <td><span class="history-chip {{ $record->status }}">{{ $statusLabels[$record->status] ?? $record->status }}</span></td>
                            <td>{{ $record->late_minutes ? $record->late_minutes . ' min' : '--' }}</td>
                            <td><span class="history-chip {{ $record->workflow_status }}">{{ $workflowLabels[$record->workflow_status] ?? $record->workflow_status }}</span></td>
                            <td>{{ $record->notes ?: '--' }}</td>
                            <td>{{ $record->marker?->name ?: '--' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">Aucune donnee de presence pour ce depot sur cette plage.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px">
            {{ $records->links() }}
        </div>
    </section>
</div>
@endsection
