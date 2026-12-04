@extends('layouts.hr')

@section('title', 'Congés & absences')
@section('page-title', 'Congés & absences')
@section('page-subtitle', 'Validation, suivi des soldes et gestion des demandes en temps réel')

@section('content')
@include('hr._style')

<style>
.leaves-page{display:grid;gap:16px}

/* KPI strip */
.lv-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
.lv-kpi{background:#fff;border:1px solid #edf2f7;border-radius:16px;padding:14px 16px;display:flex;align-items:center;gap:12px}
.lv-kpi-icon{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;font-size:17px;flex-shrink:0}
.lv-kpi-body span{display:block;font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em}
.lv-kpi-body strong{display:block;font-size:19px;font-weight:950;color:#101828;letter-spacing:-.03em;line-height:1.1;margin-top:2px}

/* Filters bar */
.lv-filters{background:#fff;border:1px solid #edf2f7;border-radius:16px;padding:14px 16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.lv-filters-left{display:flex;align-items:center;gap:8px;flex:1;flex-wrap:wrap}
.lv-filters form{display:contents}
.lv-sep{width:1px;height:24px;background:#edf2f7;flex-shrink:0}

/* Main card */
.lv-card{background:#fff;border:1px solid #edf2f7;border-radius:18px;overflow:hidden}
.lv-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid #f1f5f9}
.lv-card-head h3{font-size:13px;font-weight:900;color:#101828;letter-spacing:-.02em}
.lv-card-head span{font-size:10.5px;font-weight:700;color:#94a3b8}

/* Table */
.lv-table-wrap{overflow-x:auto}
.lv-table{width:100%;border-collapse:separate;border-spacing:0}
.lv-table th{padding:10px 14px;background:#f8fafc;border-bottom:1px solid #edf2f7;text-align:left;font-size:9px;font-weight:900;color:#94a3b8;letter-spacing:.1em;text-transform:uppercase;white-space:nowrap}
.lv-table td{padding:12px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:11px;font-weight:600;color:#344054}
.lv-table tr:last-child td{border-bottom:none}
.lv-table tr:hover td{background:#fafaff}

/* User cell */
.lv-user{display:flex;align-items:center;gap:10px}
.lv-av{width:32px;height:32px;border-radius:10px;background:#efeaff;color:#6c4cff;display:grid;place-items:center;font-size:12px;font-weight:900;flex-shrink:0;overflow:hidden}
.lv-av img{width:100%;height:100%;object-fit:cover}
.lv-uname{display:block;font-size:11px;font-weight:800;color:#101828}
.lv-urole{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:1px}

/* Period cell */
.lv-period-start{display:block;font-size:11px;font-weight:800;color:#101828}
.lv-period-end{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:1px}

/* Type badge */
.lv-type{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;font-size:9px;font-weight:900;background:#f1f5f9;color:#475467}
.lv-type.annual{background:#efeaff;color:#6c4cff}
.lv-type.sick{background:#fff1f2;color:#ef4444}
.lv-type.maternity,.lv-type.paternity{background:#fdf4ff;color:#9333ea}
.lv-type.unpaid{background:#fff7ed;color:#f97316}
.lv-type.exceptional{background:#ecfdf3;color:#16a34a}

/* Status pill */
.lv-pill{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;font-size:9px;font-weight:900}
.lv-pill.pending{background:#fffbeb;color:#f59e0b}
.lv-pill.approved{background:#ecfdf3;color:#16a34a}
.lv-pill.rejected{background:#fff1f2;color:#ef4444}

/* Actions inline */
.lv-actions{display:flex;align-items:center;gap:6px}
.lv-btn{min-height:28px;padding:0 10px;border-radius:8px;font-size:9.5px;font-weight:800;display:inline-flex;align-items:center;gap:5px;border:1px solid transparent;cursor:pointer;transition:background .12s}
.lv-btn.approve{background:#ecfdf3;border-color:#bbf7d0;color:#16a34a}
.lv-btn.approve:hover{background:#dcfce7}
.lv-btn.reject{background:#fff1f2;border-color:#fecaca;color:#ef4444}
.lv-btn.reject:hover{background:#fee2e2}
.lv-btn.done{background:#f8fafc;border-color:#e5e9f0;color:#94a3b8;cursor:default}

/* Pagination */
.lv-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 18px;border-top:1px solid #f1f5f9;font-size:10.5px;font-weight:700;color:#94a3b8}

/* Empty */
.lv-empty{padding:36px;text-align:center;color:#94a3b8}
.lv-empty i{font-size:40px;color:#e5e9f0;display:block;margin-bottom:10px}
.lv-empty p{font-size:11.5px;font-weight:700}

@media(max-width:1200px){.lv-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:760px){.lv-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.lv-filters-left{flex-direction:column;align-items:stretch}}
</style>

<div class="leaves-page">

    {{-- ── KPIs ── --}}
    <div class="lv-kpis">
        <div class="lv-kpi">
            <div class="lv-kpi-icon" style="background:#fffbeb;color:#f59e0b"><i class="ti ti-hourglass"></i></div>
            <div class="lv-kpi-body"><span>En attente</span><strong>{{ number_format((int)($summary['pending']??0),0,',',' ') }}</strong></div>
        </div>
        <div class="lv-kpi">
            <div class="lv-kpi-icon" style="background:#ecfdf3;color:#16a34a"><i class="ti ti-check"></i></div>
            <div class="lv-kpi-body"><span>Approuvées</span><strong>{{ number_format((int)($summary['approved']??0),0,',',' ') }}</strong></div>
        </div>
        <div class="lv-kpi">
            <div class="lv-kpi-icon" style="background:#fff1f2;color:#ef4444"><i class="ti ti-user-off"></i></div>
            <div class="lv-kpi-body"><span>Absents auj.</span><strong>{{ number_format((int)($summary['today']??0),0,',',' ') }}</strong></div>
        </div>
        <div class="lv-kpi">
            <div class="lv-kpi-icon" style="background:#eff6ff;color:#3b82f6"><i class="ti ti-calendar-stats"></i></div>
            <div class="lv-kpi-body"><span>Jours utilisés</span><strong>{{ number_format((float)($summary['total_used']??0),1,',',' ') }}</strong></div>
        </div>
        <div class="lv-kpi">
            <div class="lv-kpi-icon" style="background:#efeaff;color:#6c4cff"><i class="ti ti-chart-donut"></i></div>
            <div class="lv-kpi-body"><span>Solde moyen</span><strong>{{ number_format((float)($summary['average_balance']??0),1,',',' ') }}j</strong></div>
        </div>
    </div>

    {{-- ── FILTRES ── --}}
    <div class="lv-filters">
        <div class="lv-filters-left">
            <form method="GET" action="{{ route('hr.leaves.index') }}" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex:1">
                <input type="text" name="q" class="hr-input" value="{{ $q }}" placeholder="Nom, email…" style="min-width:160px;max-width:200px">

                <select name="employee_id" class="hr-select" style="min-width:160px">
                    <option value="">Tous les employés</option>
                    @foreach($employeeOptions as $emp)
                        <option value="{{ $emp->id }}" @selected((string)$employeeId === (string)$emp->id)>{{ $emp->name }}</option>
                    @endforeach
                </select>

                <select name="type" class="hr-select" style="min-width:130px">
                    <option value="">Tous types</option>
                    @foreach($typeLabels as $v => $l)
                        <option value="{{ $v }}" @selected($type === $v)>{{ $l }}</option>
                    @endforeach
                </select>

                <select name="status" class="hr-select" style="min-width:130px">
                    <option value="">Tous statuts</option>
                    @foreach($statusLabels as $v => $l)
                        <option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>
                    @endforeach
                </select>

                <select name="period" class="hr-select" style="min-width:120px">
                    <option value="">Toute période</option>
                    <option value="today" @selected($period==='today')>Aujourd'hui</option>
                    <option value="month" @selected($period==='month')>Ce mois</option>
                    <option value="year"  @selected($period==='year')>Cette année</option>
                </select>

                <button class="hr-btn" type="submit"><i class="ti ti-filter"></i> Filtrer</button>
                @if($q || $status || $type || $period || $employeeId)
                    <a href="{{ route('hr.leaves.index') }}" class="hr-btn-secondary"><i class="ti ti-x"></i></a>
                @endif
            </form>
        </div>

        <div class="lv-sep"></div>
        <a href="{{ route('hr.leaves.create') }}" class="hr-btn">
            <i class="ti ti-calendar-plus"></i> Nouveau congé
        </a>
    </div>

    {{-- ── TABLE ── --}}
    <div class="lv-card">
        <div class="lv-card-head">
            <h3>Dossiers de congés</h3>
            <span>{{ $leaves->total() }} résultat(s)</span>
        </div>

        <div class="lv-table-wrap">
            <table class="lv-table">
                <thead>
                    <tr>
                        <th>Employé</th>
                        <th>Type</th>
                        <th>Période</th>
                        <th>Ouvrés</th>
                        <th>Déduits</th>
                        <th>Remplaçant</th>
                        <th>Motif</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaves as $leave)
                        <tr>
                            {{-- Employé --}}
                            <td>
                                <div class="lv-user">
                                    <div class="lv-av">
                                        @if($leave->employee?->profile_photo_path)
                                            <img src="{{ asset('storage/'.$leave->employee->profile_photo_path) }}" alt="">
                                        @else
                                            {{ strtoupper(mb_substr($leave->employee?->name ?? 'E', 0, 1)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <span class="lv-uname">{{ $leave->employee?->name ?? 'Supprimé' }}</span>
                                        <span class="lv-urole">{{ ucfirst(str_replace('_',' ',$leave->employee?->role ?? '')) }}</span>
                                    </div>
                                </div>
                            </td>

                            {{-- Type --}}
                            <td>
                                <span class="lv-type {{ $leave->type }}">
                                    {{ $typeLabels[$leave->type] ?? ucfirst($leave->type) }}
                                </span>
                            </td>

                            {{-- Période --}}
                            <td>
                                <span class="lv-period-start">{{ optional($leave->start_date)->format('d/m/Y') }}</span>
                                <span class="lv-period-end">→ {{ optional($leave->end_date)->format('d/m/Y') }}</span>
                            </td>

                            {{-- Ouvrés --}}
                            <td><strong>{{ number_format((float)($leave->working_days_count ?? 0),2,',',' ') }} j</strong></td>

                            {{-- Déduits --}}
                            <td>
                                @if(($leave->deducted_days_count ?? 0) > 0)
                                    <span style="color:#ef4444;font-weight:900">−{{ number_format((float)$leave->deducted_days_count,2,',',' ') }} j</span>
                                @else
                                    <span style="color:#94a3b8">0,00 j</span>
                                @endif
                            </td>

                            {{-- Remplaçant --}}
                            <td>{{ $leave->replacement?->name ?? '—' }}</td>

                            {{-- Motif --}}
                            <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $leave->reason }}">
                                {{ $leave->reason }}
                            </td>

                            {{-- Statut --}}
                            <td>
                                <span class="lv-pill {{ $leave->status }}">
                                    {{ $statusLabels[$leave->status] ?? ucfirst($leave->status) }}
                                </span>
                            </td>

                            {{-- Actions --}}
                            <td>
                                <div class="lv-actions">
                                    @if($leave->status === 'pending')
                                        <form method="POST" action="{{ route('hr.leaves.approve', $leave) }}" style="margin:0">
                                            @csrf
                                            <button type="submit" class="lv-btn approve">
                                                <i class="ti ti-check"></i> Approuver
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('hr.leaves.reject', $leave) }}" style="margin:0">
                                            @csrf
                                            <button type="submit" class="lv-btn reject">
                                                <i class="ti ti-x"></i> Refuser
                                            </button>
                                        </form>
                                    @else
                                        <span class="lv-btn done"><i class="ti ti-check"></i> Traité</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="lv-empty">
                                    <i class="ti ti-calendar-off"></i>
                                    <p>Aucune demande de congé ne correspond aux filtres.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($leaves->hasPages() || $leaves->count())
            <div class="lv-footer">
                <span>
                    @if($leaves->count())
                        {{ $leaves->firstItem() }}–{{ $leaves->lastItem() }} sur {{ $leaves->total() }} demandes
                    @else
                        Aucun résultat
                    @endif
                </span>
                @if($leaves->hasPages())
                    <div>{{ $leaves->links() }}</div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
