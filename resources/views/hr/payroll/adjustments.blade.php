@extends('layouts.hr')

@section('title', 'Avances & primes — ' . ($periodLabel ?? ''))
@section('page-title', 'Avances & primes')
@section('page-subtitle', 'Gestion des mouvements de paie — avances, prêts, primes, pénalités et indemnités')

@section('content')
@include('hr.payroll._theme')

@php
    $activeTab    = 'adjustments';
    $selectedEmployee = null;
    $employeeId   = null;
    $pageAdj      = $adjustments->getCollection();
    $creditTotal  = $pageAdj->filter(fn($i) => ($typeDirections[$i->type]??'debit') === 'credit')->sum('amount');
    $debitTotal   = $pageAdj->filter(fn($i) => ($typeDirections[$i->type]??'debit') === 'debit')->sum('amount');
    $openCount    = $pageAdj->where('status','open')->count();
    $closedCount  = $pageAdj->where('status','closed')->count();
@endphp

<div class="fp-page">
    @include('hr.payroll._module_nav', compact('activeTab','selectedEmployee','period','depotId','q','employeeId'))

    {{-- Topbar --}}
    <div class="fp-topbar">
        <div class="fp-topbar-left">
            <span class="fp-topbar-title">Mouvements de paie — {{ $periodLabel }}</span>
        </div>
        <div class="fp-topbar-actions">
            <a href="{{ route('hr.payroll.monthly', ['period' => $period, 'depot_id' => $depotId]) }}" class="fp-btn-sec fp-btn-sm">
                <i class="ti ti-arrow-left"></i> Gestion mensuelle
            </a>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="fp-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
        <div class="fp-kpi">
            <div class="fp-kpi-icon violet"><i class="ti ti-arrows-diff"></i></div>
            <div class="fp-kpi-body"><span>Mouvements</span><strong>{{ number_format($adjustments->total(),0,',',' ') }}</strong><small>Total de la période</small></div>
        </div>
        <div class="fp-kpi">
            <div class="fp-kpi-icon green"><i class="ti ti-plus"></i></div>
            <div class="fp-kpi-body"><span>Crédits</span><strong>{{ number_format((float)$creditTotal,2,',',' ') }} DT</strong><small>Primes & indemnités</small></div>
        </div>
        <div class="fp-kpi">
            <div class="fp-kpi-icon red"><i class="ti ti-minus"></i></div>
            <div class="fp-kpi-body"><span>Débits</span><strong>{{ number_format((float)$debitTotal,2,',',' ') }} DT</strong><small>Avances & pénalités</small></div>
        </div>
        <div class="fp-kpi">
            <div class="fp-kpi-icon amber"><i class="ti ti-folder-open"></i></div>
            <div class="fp-kpi-body"><span>Dossiers ouverts</span><strong>{{ number_format($openCount,0,',',' ') }}</strong><small>Suivi encore actif</small></div>
        </div>
    </div>

    {{-- Formulaire ajout rapide --}}
    <div class="fp-card">
        <div class="fp-card-head">
            <div><h3>Enregistrer un mouvement</h3><p>Avance, prêt, prime, pénalité, indemnité ou heures sup.</p></div>
        </div>
        <div class="fp-card-body">
            <form method="POST" action="{{ route('hr.payroll.adjustments.store') }}">
                @csrf
                <div class="fp-form-grid cols-4" style="margin-bottom:12px">
                    <div class="fp-field">
                        <label class="fp-label">Employé *</label>
                        <select name="user_id" class="fp-select" required>
                            <option value="">Sélectionner…</option>
                            @foreach($adjustments->pluck('employee')->filter()->unique('id')->sortBy('name') as $e)
                                <option value="{{ $e->id }}">{{ $e->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fp-field">
                        <label class="fp-label">Type *</label>
                        <select name="type" class="fp-select" required>
                            @foreach($typeLabels as $v => $l)
                                <option value="{{ $v }}" @selected(old('type') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fp-field">
                        <label class="fp-label">Libellé *</label>
                        <input type="text" name="label" class="fp-input" value="{{ old('label') }}" placeholder="Ex: Avance salaire juin…" required>
                    </div>
                    <div class="fp-field">
                        <label class="fp-label">Date d'effet *</label>
                        <input type="date" name="effective_date" class="fp-input" value="{{ old('effective_date', now()->format('Y-m-d')) }}" required>
                    </div>
                </div>
                <div class="fp-form-grid cols-4" style="margin-bottom:12px">
                    <div class="fp-field">
                        <label class="fp-label">Montant (DT) *</label>
                        <input type="number" name="amount" class="fp-input" step="0.01" min="0.01" value="{{ old('amount') }}" placeholder="0,00" required>
                    </div>
                    <div class="fp-field">
                        <label class="fp-label">Mensualité déduction</label>
                        <input type="number" name="monthly_deduction" class="fp-input" step="0.01" min="0" value="{{ old('monthly_deduction') }}" placeholder="Laisser vide = en une fois">
                    </div>
                    <div class="fp-field" style="grid-column:span 2">
                        <label class="fp-label">Description / notes</label>
                        <input type="text" name="description" class="fp-input" value="{{ old('description') }}" placeholder="Contexte, références, justification…">
                    </div>
                </div>
                <div style="display:flex;justify-content:flex-end">
                    <button class="fp-btn" type="submit"><i class="ti ti-device-floppy"></i> Enregistrer le mouvement</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="fp-filters">
        <form method="GET" action="{{ route('hr.payroll.adjustments.index') }}" class="fp-filter-group">
            <select name="type" class="fp-select" style="min-width:140px">
                <option value="">Tous types</option>
                @foreach($typeLabels as $v => $l)
                    <option value="{{ $v }}" @selected($type === $v)>{{ $l }}</option>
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
            @if($q || $type || $depotId)
                <a href="{{ route('hr.payroll.adjustments.index', ['period' => $period]) }}" class="fp-btn-ghost fp-btn-sm"><i class="ti ti-x"></i></a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="fp-card">
        <div class="fp-card-head">
            <div><h3>Historique des mouvements</h3><p>{{ $adjustments->total() }} mouvement(s) — période {{ $periodLabel }}</p></div>
        </div>
        <div class="fp-table-wrap">
            <table class="fp-table">
                <thead>
                    <tr>
                        <th>Employé</th>
                        <th>Type</th>
                        <th>Libellé</th>
                        <th>Montant</th>
                        <th>Mensualité</th>
                        <th>Reste</th>
                        <th>Date effet</th>
                        <th>Saisi par</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adjustments as $adj)
                        @php $isCredit = ($typeDirections[$adj->type]??'debit') === 'credit'; @endphp
                        <tr>
                            <td>
                                <div class="fp-user">
                                    <div class="fp-av">
                                        @if($adj->employee?->profile_photo_path)
                                            <img src="{{ asset('storage/'.$adj->employee->profile_photo_path) }}" alt="">
                                        @else {{ strtoupper(mb_substr($adj->employee?->name??'E',0,1)) }} @endif
                                    </div>
                                    <div>
                                        <span class="fp-uname">{{ $adj->employee?->name ?? '—' }}</span>
                                        <span class="fp-umeta">{{ $adj->employee?->depots?->pluck('code')->filter()->join('/') ?: '—' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="fp-pill {{ $isCredit ? 'credit' : 'debit' }}">{{ $typeLabels[$adj->type] ?? $adj->type }}</span>
                            </td>
                            <td>
                                <span style="font-size:11px;font-weight:700;color:#101828">{{ $adj->label }}</span>
                                @if($adj->description)
                                    <span class="fp-umeta">{{ Str::limit($adj->description, 40) }}</span>
                                @endif
                            </td>
                            <td>
                                <strong class="{{ $isCredit ? 'fp-money-pos' : 'fp-money-neg' }}">
                                    {{ $isCredit ? '+' : '–' }}{{ number_format((float)$adj->amount,2,',',' ') }} DT
                                </strong>
                            </td>
                            <td>
                                {{ $adj->monthly_deduction ? number_format((float)$adj->monthly_deduction,2,',',' ') . ' DT' : '—' }}
                            </td>
                            <td>
                                <strong class="{{ (float)($adj->remaining_amount??0) > 0 ? 'fp-money-neg' : 'fp-money-pos' }}">
                                    {{ number_format((float)($adj->remaining_amount??0),2,',',' ') }} DT
                                </strong>
                            </td>
                            <td><span style="font-size:10.5px;font-weight:700">{{ optional($adj->effective_date)->format('d/m/Y') }}</span></td>
                            <td><span style="font-size:10px;color:#94a3b8">{{ $adj->creator?->name ?? '—' }}</span></td>
                            <td>
                                <span class="fp-pill {{ $adj->status === 'closed' ? 'closed' : 'open' }}">
                                    {{ $adjustmentStatusLabels[$adj->status] ?? $adj->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">
                            <div class="fp-empty"><i class="ti ti-arrows-diff"></i><p>Aucun mouvement pour ce filtre.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="fp-footer">
            <span>{{ $adjustments->firstItem()??0 }}–{{ $adjustments->lastItem()??0 }} sur {{ $adjustments->total() }}</span>
            <div>{{ $adjustments->links() }}</div>
        </div>
    </div>
</div>
@endsection
