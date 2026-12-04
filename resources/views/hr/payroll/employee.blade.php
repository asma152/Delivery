@extends('layouts.hr')

@section('title', 'Fiche paie — ' . ($selectedEmployee?->name ?? ''))
@section('page-title', 'Fiche paie employé')
@section('page-subtitle', 'Bulletin détaillé, mouvements, profil salarial et workflow de validation')

@section('content')
@include('hr.payroll._theme')

@php
    $activeTab = 'employee';

    $selectedContract = $selectedEmployee?->hrContracts?->first();

    $currentSlip = collect($slips ?? [])->first(
        fn($s) => optional($s->period_month)->format('Y-m') === $period
    );

    $workflowOrder  = ['draft','calculated','verified_hr','validated_direction','paid'];
    $workflowLabels = [
        'draft'               => 'Brouillon',
        'calculated'          => 'Calculé',
        'verified_hr'         => 'Vérifié RH',
        'validated_direction' => 'Validé direction',
        'paid'                => 'Payé',
    ];
    $workflowColors = [
        'draft'               => '#94a3b8',
        'calculated'          => '#3b82f6',
        'verified_hr'         => '#f59e0b',
        'validated_direction' => '#8b5cf6',
        'paid'                => '#16a34a',
    ];

    $currentStatus = $currentSlip?->status ?? 'draft';
    $currentWorkflow = match($currentStatus) {
        'archived','validated' => 'paid',
        default => $currentStatus,
    };
    $currentIdx = array_search($currentWorkflow, $workflowOrder, true) ?: 0;

    $statusMap = [
        'draft'               => ['label' => 'Brouillon',        'class' => 'draft'],
        'calculated'          => ['label' => 'Calculé',          'class' => 'calculated'],
        'verified_hr'         => ['label' => 'Vérifié RH',       'class' => 'verified_hr'],
        'validated_direction' => ['label' => 'Validé direction', 'class' => 'validated_direction'],
        'paid'                => ['label' => 'Payé',             'class' => 'paid'],
        'archived'            => ['label' => 'Archivé',          'class' => 'archived'],
    ];
    $slipStatus  = $statusMap[$currentStatus] ?? ['label' => 'Non calculé', 'class' => 'draft'];

    $empCode = match((string)($selectedEmployee?->role ?? '')) {
        'livreur','livreur_prive','driver' => 'LIV',
        'manager' => 'MNG',
        'chef_stock','agent_stock' => 'STK',
        default => 'EMP',
    } . '-' . str_pad((string)($selectedEmployee?->id ?? 0), 4, '0', STR_PAD_LEFT);
@endphp

<style>
/* ── Employee payroll page extras ── */
.ep-page{display:grid;gap:16px}
.ep-header{background:#fff;border:1px solid #edf2f7;border-radius:18px;padding:18px 22px;display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap}
.ep-header-left{display:flex;align-items:center;gap:14px;min-width:0;flex:1}
.ep-avatar{width:54px;height:54px;border-radius:16px;background:#efeaff;color:#6c4cff;display:grid;place-items:center;font-size:20px;font-weight:900;flex-shrink:0;overflow:hidden}
.ep-avatar img{width:100%;height:100%;object-fit:cover}
.ep-name{font-size:19px;font-weight:900;color:#101828;letter-spacing:-.03em}
.ep-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
.ep-meta-chip{display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:700;color:#64748b;padding:2px 8px;border-radius:999px;border:1px solid #e5e9f0;background:#f9fafc}
.ep-kpi-strip{display:flex;gap:10px;flex-wrap:wrap;align-self:center}
.ep-kpi-box{padding:10px 16px;border-radius:14px;border:1px solid #edf2f7;background:#f9fafb;min-width:100px;text-align:center}
.ep-kpi-box span{display:block;font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em}
.ep-kpi-box strong{display:block;margin-top:4px;font-size:17px;font-weight:950;color:#101828;letter-spacing:-.03em}
.ep-kpi-box.green strong{color:#16a34a}
.ep-header-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex-shrink:0;align-self:center}

/* Grid */
.ep-grid{display:grid;grid-template-columns:1fr 300px;gap:16px;align-items:start}
.ep-main{display:grid;gap:16px;min-width:0}
.ep-side{display:grid;gap:16px;position:sticky;top:80px}

/* Bulletin */
.ep-bulletin{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px}
.ep-bulletin-col{background:#f9fafb;border:1px solid #f1f5f9;border-radius:14px;padding:13px 14px}
.ep-bulletin-col h4{font-size:10.5px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em;margin:0 0 10px}
.ep-row{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 0;border-bottom:1px solid #f1f5f9}
.ep-row:last-child{border-bottom:none}
.ep-row span{font-size:10.8px;font-weight:600;color:#64748b}
.ep-row strong{font-size:11px;font-weight:900;color:#101828}
.ep-row.total{background:#fff;border-radius:10px;padding:9px 11px;margin-top:6px;border:none}
.ep-row.total span{font-weight:800;color:#344054}
.ep-row.total strong{font-size:13px}

/* Net result box */
.ep-net-box{margin-top:13px;padding:14px 16px;border-radius:16px;background:linear-gradient(135deg,#ecfdf3,#f0fdf4);border:1px solid #bbf7d0;display:flex;align-items:center;justify-content:space-between}
.ep-net-box-left span{display:block;font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.06em}
.ep-net-box-left strong{display:block;margin-top:4px;font-size:26px;font-weight:950;color:#16a34a;letter-spacing:-.04em}
.ep-net-box-right{display:grid;gap:5px;text-align:right}
.ep-net-box-right div{font-size:10.5px;font-weight:700;color:#64748b}
.ep-net-box-right div strong{color:#101828;font-size:11px;font-weight:900;margin-left:6px}

/* Mouvements form */
.ep-adj-form{display:grid;grid-template-columns:1.1fr 1.4fr .9fr .9fr auto;gap:8px;align-items:end;margin-bottom:14px}

/* Profil form */
.ep-profile-sections{display:grid;gap:16px}
.ep-profile-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.ep-profile-grid.cols-5{grid-template-columns:repeat(5,minmax(0,1fr))}
.ep-profile-grid.cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}

/* Workflow stepper */
.ep-workflow{display:grid;gap:0;margin-top:8px}
.ep-step{display:flex;align-items:center;gap:10px;padding:9px 0;position:relative}
.ep-step:not(:last-child)::after{content:'';position:absolute;left:9px;top:28px;width:2px;height:calc(100% - 10px);background:#f1f5f9;z-index:0}
.ep-step-dot{width:20px;height:20px;border-radius:99px;border:2px solid #e5e9f0;background:#fff;display:grid;place-items:center;flex-shrink:0;position:relative;z-index:1}
.ep-step-dot i{font-size:11px;color:#d0d5dd}
.ep-step.done .ep-step-dot{background:#16a34a;border-color:#16a34a}
.ep-step.done .ep-step-dot i{color:#fff}
.ep-step.current .ep-step-dot{background:#5f38f5;border-color:#5f38f5;box-shadow:0 0 0 4px rgba(95,56,245,.15)}
.ep-step.current .ep-step-dot i{color:#fff}
.ep-step:not(:last-child).done::after{background:#16a34a}
.ep-step-label{font-size:11px;font-weight:700;color:#94a3b8}
.ep-step.done .ep-step-label{color:#16a34a;font-weight:800}
.ep-step.current .ep-step-label{color:#5f38f5;font-weight:900}

/* Side kpi grid */
.ep-side-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-top:8px}
.ep-side-cell{padding:10px 12px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9}
.ep-side-cell span{display:block;font-size:9.5px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em}
.ep-side-cell strong{display:block;margin-top:4px;font-size:15px;font-weight:950;color:#101828}

/* History slips */
.ep-slips{display:grid;gap:8px;margin-top:8px}
.ep-slip-item{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 11px;border-radius:11px;background:#f9fafb;border:1px solid #f1f5f9}
.ep-slip-item:hover{background:#f5f3ff;border-color:#e0d9ff}
.ep-slip-period{font-size:10.5px;font-weight:800;color:#101828}
.ep-slip-net{font-size:11px;font-weight:900;color:#16a34a}

@media(max-width:1200px){.ep-grid{grid-template-columns:1fr}.ep-side{position:static}.ep-adj-form,.ep-profile-grid.cols-5{grid-template-columns:repeat(2,minmax(0,1fr))}.ep-profile-grid.cols-4{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){.ep-bulletin{grid-template-columns:1fr}.ep-header{flex-direction:column}.ep-adj-form{grid-template-columns:1fr}.ep-profile-grid{grid-template-columns:1fr 1fr}}
</style>

<div class="ep-page">
    @include('hr.payroll._module_nav', compact('activeTab','selectedEmployee','period','depotId','q','employeeId'))

    @if(!$selectedEmployee || !$selectedProfile || !$preview)
        {{-- Empty state --}}
        <div class="fp-card">
            <div class="fp-card-body" style="padding:40px;text-align:center">
                <i class="ti ti-user-dollar" style="font-size:48px;color:#e5e9f0;display:block;margin-bottom:14px"></i>
                <p style="font-size:14px;font-weight:700;color:#94a3b8">Aucun employé sélectionné.</p>
                <p style="font-size:11px;color:#94a3b8;margin-top:6px">Choisissez un employé depuis la gestion mensuelle pour accéder à sa fiche de paie.</p>
                <a href="{{ route('hr.payroll.monthly', ['period' => $period]) }}" class="fp-btn" style="margin-top:16px;display:inline-flex">
                    <i class="ti ti-arrow-left"></i> Gestion mensuelle
                </a>
            </div>
        </div>
    @else

    {{-- ── HEADER EMPLOYÉ ── --}}
    <div class="ep-header">
        <div class="ep-header-left">
            <div class="ep-avatar">
                @if($selectedEmployee->profile_photo_path)
                    <img src="{{ asset('storage/'.$selectedEmployee->profile_photo_path) }}" alt="">
                @else
                    {{ strtoupper(mb_substr($selectedEmployee->name,0,1)) }}
                @endif
            </div>
            <div>
                <div class="ep-name">{{ $selectedEmployee->name }}</div>
                <div class="ep-meta">
                    <span class="ep-meta-chip"><i class="ti ti-tag" style="font-size:11px"></i>{{ $empCode }}</span>
                    <span class="ep-meta-chip"><i class="ti ti-briefcase" style="font-size:11px"></i>{{ ucfirst(str_replace('_',' ',$selectedEmployee->role)) }}</span>
                    <span class="ep-meta-chip"><i class="ti ti-building-warehouse" style="font-size:11px"></i>{{ $selectedEmployee->depots->pluck('code')->filter()->join(' · ') ?: '—' }}</span>
                    <span class="ep-meta-chip"><i class="ti ti-file-description" style="font-size:11px"></i>{{ strtoupper($selectedContract?->contract_type ?? 'CDI') }}</span>
                    <span class="fp-pill {{ $slipStatus['class'] }}" style="font-size:9px">{{ $slipStatus['label'] }}</span>
                </div>
            </div>
        </div>

        <div class="ep-kpi-strip">
            <div class="ep-kpi-box">
                <span>Brut</span>
                <strong>{{ number_format((float)$preview['gross_salary'],2,',',' ') }} DT</strong>
            </div>
            <div class="ep-kpi-box green">
                <span>Net à payer</span>
                <strong>{{ number_format((float)$preview['net_salary'],2,',',' ') }} DT</strong>
            </div>
            <div class="ep-kpi-box">
                <span>Période</span>
                <strong>{{ \Carbon\Carbon::createFromFormat('Y-m',$period)->format('M Y') }}</strong>
            </div>
        </div>

        <div class="ep-header-actions">
            <a href="{{ route('hr.payroll.monthly', ['period' => $period, 'depot_id' => $depotId, 'employee_id' => $selectedEmployee->id, 'q' => $q]) }}"
               class="fp-btn-sec fp-btn-sm"><i class="ti ti-arrow-left"></i> Retour</a>
            <form method="POST" action="{{ route('hr.payroll.slips.store') }}" style="margin:0">
                @csrf
                <input type="hidden" name="user_id" value="{{ $selectedEmployee->id }}">
                <input type="hidden" name="period_month" value="{{ $period }}">
                <button class="fp-btn fp-btn-sm" type="submit">
                    <i class="ti ti-calculator"></i>
                    {{ $currentSlip ? 'Recalculer' : 'Calculer le bulletin' }}
                </button>
            </form>
        </div>
    </div>

    {{-- ── GRID PRINCIPAL ── --}}
    <div class="ep-grid">

        {{-- ── COL GAUCHE ── --}}
        <div class="ep-main">

            {{-- Bulletin de paie --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div>
                        <h3><i class="ti ti-file-invoice" style="color:#6c4cff;margin-right:6px"></i>Bulletin de paie — {{ \Carbon\Carbon::createFromFormat('Y-m',$period)->translatedFormat('F Y') }}</h3>
                        <p>Simulation en temps réel basée sur le profil salarial et l'activité du mois</p>
                    </div>
                    <span class="fp-pill {{ $slipStatus['class'] }}">{{ $slipStatus['label'] }}</span>
                </div>
                <div style="padding:0 18px 18px">
                    <div class="ep-bulletin">
                        {{-- Gains --}}
                        <div class="ep-bulletin-col">
                            <h4>Gains</h4>
                            @foreach($preview['earning_rows'] as $row)
                                <div class="ep-row">
                                    <span>{{ $row['label'] }}</span>
                                    <strong class="fp-money-pos">{{ number_format((float)$row['amount'],2,',',' ') }} DT</strong>
                                </div>
                            @endforeach
                            <div class="ep-row total">
                                <span>Total brut</span>
                                <strong class="fp-money-pos">{{ number_format((float)$preview['gross_salary'],2,',',' ') }} DT</strong>
                            </div>
                        </div>

                        {{-- Retenues --}}
                        <div class="ep-bulletin-col">
                            <h4>Retenues</h4>
                            @foreach($preview['deduction_rows'] as $row)
                                <div class="ep-row">
                                    <span>{{ $row['label'] }}</span>
                                    <strong class="fp-money-neg">{{ number_format((float)$row['amount'],2,',',' ') }} DT</strong>
                                </div>
                            @endforeach
                            <div class="ep-row total">
                                <span>Total retenues</span>
                                <strong class="fp-money-neg">{{ number_format((float)($preview['gross_salary'] - $preview['net_salary']),2,',',' ') }} DT</strong>
                            </div>
                        </div>
                    </div>

                    {{-- Net result --}}
                    <div class="ep-net-box">
                        <div class="ep-net-box-left">
                            <span>Net à payer</span>
                            <strong>{{ number_format((float)$preview['net_salary'],2,',',' ') }} DT</strong>
                        </div>
                        <div class="ep-net-box-right">
                            <div>Brut imposable <strong>{{ number_format((float)$preview['taxable_gross'],2,',',' ') }} DT</strong></div>
                            <div>Net imposable <strong>{{ number_format((float)$preview['net_taxable'],2,',',' ') }} DT</strong></div>
                            <div>CNSS salarié <strong>{{ number_format((float)$preview['cnss_employee_amount'],2,',',' ') }} DT</strong></div>
                            <div>IRPP <strong>{{ number_format((float)$preview['irpp_amount'],2,',',' ') }} DT</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mouvements --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div><h3><i class="ti ti-arrows-diff" style="color:#6c4cff;margin-right:6px"></i>Mouvements de paie</h3>
                    <p>Avances, prêts, primes et pénalités imputés à ce salarié</p></div>
                </div>
                <div style="padding:0 18px 18px">
                    {{-- Quick add form --}}
                    <form method="POST" action="{{ route('hr.payroll.adjustments.store') }}" class="ep-adj-form">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $selectedEmployee->id }}">
                        <div class="fp-field">
                            <label class="fp-label">Type</label>
                            <select name="type" class="fp-select">
                                @foreach($typeLabels as $v => $l)
                                    <option value="{{ $v }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Libellé *</label>
                            <input type="text" name="label" class="fp-input" placeholder="Ex: Avance juin…" required>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Montant (DT) *</label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="fp-input" placeholder="0,00" required>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Date effet *</label>
                            <input type="date" name="effective_date" class="fp-input" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="fp-field" style="align-self:end">
                            <button class="fp-btn" type="submit" style="width:100%">
                                <i class="ti ti-plus"></i> Ajouter
                            </button>
                        </div>
                    </form>

                    {{-- Table mouvements --}}
                    <div class="fp-table-wrap">
                        <table class="fp-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Libellé</th>
                                    <th>Montant</th>
                                    <th>Reste</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($adjustments as $adj)
                                    @php $isCredit = ($typeDirections[$adj->type]??'debit') === 'credit'; @endphp
                                    <tr>
                                        <td><span class="fp-pill {{ $isCredit ? 'credit' : 'debit' }}">{{ $typeLabels[$adj->type] ?? $adj->type }}</span></td>
                                        <td><span style="font-size:11px;font-weight:700;color:#101828">{{ $adj->label }}</span></td>
                                        <td><strong class="{{ $isCredit ? 'fp-money-pos' : 'fp-money-neg' }}">{{ $isCredit ? '+' : '–' }}{{ number_format((float)$adj->amount,2,',',' ') }} DT</strong></td>
                                        <td><span style="font-size:10.5px;font-weight:800;color:{{ (float)($adj->remaining_amount??0) > 0 ? '#f59e0b' : '#16a34a' }}">{{ number_format((float)($adj->remaining_amount??0),2,',',' ') }} DT</span></td>
                                        <td><span style="font-size:10px;color:#94a3b8">{{ optional($adj->effective_date)->format('d/m/Y') }}</span></td>
                                        <td><span class="fp-pill {{ $adj->status === 'closed' ? 'closed' : 'open' }}">{{ $adjustmentStatusLabels[$adj->status] ?? $adj->status }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6">
                                        <div class="fp-empty" style="padding:18px"><i class="ti ti-arrows-diff"></i><p>Aucun mouvement enregistré.</p></div>
                                    </td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Profil salaire --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div><h3><i class="ti ti-settings" style="color:#6c4cff;margin-right:6px"></i>Profil salarial</h3>
                    <p>Paramètres utilisés pour le calcul du bulletin mensuel</p></div>
                </div>
                <div style="padding:0 18px 18px">
                    <form method="POST" action="{{ route('hr.payroll.profile.update', $selectedEmployee) }}" class="ep-profile-sections">
                        @csrf

                        {{-- Salaires de base --}}
                        <div>
                            <div class="fp-section-label" style="margin-bottom:10px">Salaires</div>
                            <div class="ep-profile-grid">
                                <div class="fp-field">
                                    <label class="fp-label">Salaire de base (DT)</label>
                                    <input type="number" step="0.01" min="0" name="base_salary" class="fp-input"
                                           value="{{ old('base_salary', number_format((float)$selectedProfile->base_salary,2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Net référence (DT)</label>
                                    <input type="number" step="0.01" min="0" name="net_salary" class="fp-input"
                                           value="{{ old('net_salary', number_format((float)($selectedEmployee->net_salary??0),2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Accrual congé (j/mois)</label>
                                    <input type="number" step="0.01" min="0" max="5" name="monthly_leave_accrual_rate" class="fp-input"
                                           value="{{ old('monthly_leave_accrual_rate', number_format((float)$selectedProfile->monthly_leave_accrual_rate,2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Mode paiement</label>
                                    <select name="payment_mode" class="fp-select">
                                        @foreach($paymentModeLabels as $v => $l)
                                            <option value="{{ $v }}" @selected(old('payment_mode', $selectedProfile->payment_mode) === $v)>{{ $l }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Indemnités --}}
                        <div>
                            <div class="fp-section-label" style="margin-bottom:10px">Indemnités & primes</div>
                            <div class="ep-profile-grid cols-5">
                                <div class="fp-field">
                                    <label class="fp-label">Transport (DT)</label>
                                    <input type="number" step="0.01" min="0" name="transport_allowance" class="fp-input"
                                           value="{{ old('transport_allowance', number_format((float)$selectedProfile->transport_allowance,2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Présence (DT)</label>
                                    <input type="number" step="0.01" min="0" name="attendance_bonus" class="fp-input"
                                           value="{{ old('attendance_bonus', number_format((float)$selectedProfile->attendance_bonus,2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Panier (DT)</label>
                                    <input type="number" step="0.01" min="0" name="meal_allowance" class="fp-input"
                                           value="{{ old('meal_allowance', number_format((float)$selectedProfile->meal_allowance,2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Téléphone (DT)</label>
                                    <input type="number" step="0.01" min="0" name="phone_allowance" class="fp-input"
                                           value="{{ old('phone_allowance', number_format((float)$selectedProfile->phone_allowance,2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Perf. bonus (DT)</label>
                                    <input type="number" step="0.01" min="0" name="performance_bonus" class="fp-input"
                                           value="{{ old('performance_bonus', number_format((float)$selectedProfile->performance_bonus,2,'.','' )) }}">
                                </div>
                            </div>
                        </div>

                        {{-- Livraison (si livreur) --}}
                        @if(in_array($selectedEmployee->role, ['livreur','livreur_prive','driver']))
                        <div>
                            <div class="fp-section-label" style="margin-bottom:10px">Paramètres livraison</div>
                            <div class="ep-profile-grid">
                                <div class="fp-field">
                                    <label class="fp-label">Taux livraison (DT/colis)</label>
                                    <input type="number" step="0.01" min="0" name="delivery_rate" class="fp-input"
                                           value="{{ old('delivery_rate', number_format((float)$selectedProfile->delivery_rate,2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Objectif (colis/mois)</label>
                                    <input type="number" min="0" name="delivery_target" class="fp-input"
                                           value="{{ old('delivery_target', $selectedProfile->delivery_target ?? 0) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Prime objectif (DT)</label>
                                    <input type="number" step="0.01" min="0" name="target_bonus" class="fp-input"
                                           value="{{ old('target_bonus', number_format((float)$selectedProfile->target_bonus,2,'.','' )) }}">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">Taux pénalité retour</label>
                                    <input type="number" step="0.01" min="0" name="return_penalty_rate" class="fp-input"
                                           value="{{ old('return_penalty_rate', number_format((float)$selectedProfile->return_penalty_rate,2,'.','' )) }}">
                                </div>
                            </div>
                        </div>
                        @else
                            {{-- Champs cachés pour validation --}}
                            <input type="hidden" name="delivery_rate" value="{{ $selectedProfile->delivery_rate ?? 0 }}">
                            <input type="hidden" name="delivery_target" value="{{ $selectedProfile->delivery_target ?? 0 }}">
                            <input type="hidden" name="target_bonus" value="{{ $selectedProfile->target_bonus ?? 0 }}">
                            <input type="hidden" name="return_penalty_rate" value="{{ $selectedProfile->return_penalty_rate ?? 0 }}">
                        @endif

                        {{-- Banque --}}
                        <div>
                            <div class="fp-section-label" style="margin-bottom:10px">Coordonnées bancaires</div>
                            <div class="ep-profile-grid cols-3">
                                <div class="fp-field">
                                    <label class="fp-label">Banque</label>
                                    <input type="text" name="bank_name" class="fp-input"
                                           value="{{ old('bank_name', $selectedEmployee->bank_name) }}" placeholder="Nom de la banque">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">RIB</label>
                                    <input type="text" name="rib_number" class="fp-input"
                                           value="{{ old('rib_number', $selectedEmployee->rib_number) }}" placeholder="RIB bancaire">
                                </div>
                                <div class="fp-field">
                                    <label class="fp-label">N° compte</label>
                                    <input type="text" name="bank_account_number" class="fp-input"
                                           value="{{ old('bank_account_number', $selectedEmployee->bank_account_number) }}" placeholder="Numéro de compte">
                                </div>
                            </div>
                        </div>

                        {{-- Champs cachés requis par validation --}}
                        <input type="hidden" name="fuel_allowance_per_km" value="{{ $selectedProfile->fuel_allowance_per_km ?? 0 }}">
                        <input type="hidden" name="notes" value="{{ $selectedProfile->notes ?? '' }}">

                        <div style="display:flex;justify-content:flex-end;padding-top:4px">
                            <button class="fp-btn" type="submit">
                                <i class="ti ti-device-floppy"></i> Sauvegarder le profil
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ── COL DROITE ── --}}
        <div class="ep-side">

            {{-- Workflow --}}
            <div class="fp-card">
                <div class="fp-card-head"><div><h3>Workflow bulletin</h3><p>Étapes de validation</p></div></div>
                <div style="padding:0 18px 14px">
                    <div class="ep-workflow">
                        @foreach($workflowOrder as $idx => $key)
                            @php
                                $isDone    = $idx < $currentIdx || ($currentWorkflow === $key && in_array($key,['paid']));
                                $isCurrent = $currentWorkflow === $key;
                            @endphp
                            <div class="ep-step {{ $isDone ? 'done' : '' }} {{ $isCurrent && !$isDone ? 'current' : '' }}">
                                <div class="ep-step-dot">
                                    <i class="ti {{ $isDone ? 'ti-check' : ($isCurrent ? 'ti-point-filled' : 'ti-circle') }}"></i>
                                </div>
                                <span class="ep-step-label">{{ $workflowLabels[$key] }}</span>
                            </div>
                        @endforeach
                    </div>

                    {{-- Action selon statut courant --}}
                    <div style="margin-top:14px;display:grid;gap:8px">
                        @if(!$currentSlip)
                            <div style="padding:11px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9;text-align:center;font-size:11px;font-weight:700;color:#94a3b8">
                                Calculez le bulletin pour démarrer le workflow.
                            </div>
                        @elseif($currentSlip->status === 'draft' || $currentSlip->status === 'calculated')
                            <form method="POST" action="{{ route('hr.payroll.slips.status', $currentSlip) }}">
                                @csrf <input type="hidden" name="status" value="verified_hr">
                                <button class="fp-btn" type="submit" style="width:100%"><i class="ti ti-checkup-list"></i> Vérifier RH</button>
                            </form>
                        @elseif($currentSlip->status === 'verified_hr')
                            <form method="POST" action="{{ route('hr.payroll.slips.status', $currentSlip) }}">
                                @csrf <input type="hidden" name="status" value="validated_direction">
                                <button class="fp-btn" type="submit" style="width:100%"><i class="ti ti-shield-check"></i> Valider direction</button>
                            </form>
                        @elseif($currentSlip->status === 'validated_direction')
                            <form method="POST" action="{{ route('hr.payroll.slips.paid', $currentSlip) }}">
                                @csrf
                                <button class="fp-btn" type="submit" style="width:100%;background:linear-gradient(135deg,#16a34a,#22c55e)"><i class="ti ti-credit-card-pay"></i> Marquer payé</button>
                            </form>
                        @elseif($currentSlip->status === 'paid')
                            <div style="padding:11px;border-radius:12px;background:#ecfdf3;border:1px solid #bbf7d0;text-align:center">
                                <i class="ti ti-circle-check" style="font-size:20px;color:#16a34a;display:block;margin-bottom:4px"></i>
                                <span style="font-size:11px;font-weight:800;color:#16a34a">Bulletin payé</span>
                            </div>
                            <form method="POST" action="{{ route('hr.payroll.slips.status', $currentSlip) }}">
                                @csrf <input type="hidden" name="status" value="archived">
                                <button class="fp-btn-sec" type="submit" style="width:100%"><i class="ti ti-archive"></i> Archiver</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Activité --}}
            <div class="fp-card">
                <div class="fp-card-head"><div><h3>Activité terrain</h3><p>Données livrées ce mois</p></div></div>
                <div style="padding:0 18px 14px">
                    <div class="ep-side-grid">
                        <div class="ep-side-cell"><span>Livrées</span><strong>{{ number_format((int)($preview['delivered_orders_count']??0),0,',',' ') }}</strong></div>
                        <div class="ep-side-cell"><span>Retours</span><strong>{{ number_format((int)($preview['returned_orders_count']??0),0,',',' ') }}</strong></div>
                        <div class="ep-side-cell"><span>Bonus livraison</span><strong style="font-size:13px">{{ number_format((float)($preview['delivery_bonus']??0),2,',',' ') }} DT</strong></div>
                        <div class="ep-side-cell"><span>Pénalité retour</span><strong style="font-size:13px;color:#ef4444">{{ number_format((float)($preview['return_penalty_total']??0),2,',',' ') }} DT</strong></div>
                    </div>
                </div>
            </div>

            {{-- Présence & congés --}}
            <div class="fp-card">
                <div class="fp-card-head"><div><h3>Présence & congés</h3><p>Suivi du mois courant</p></div></div>
                <div style="padding:0 18px 14px">
                    <div class="ep-side-grid">
                        <div class="ep-side-cell"><span>Jours présence</span><strong>{{ number_format((float)($preview['presence_days']??0),1,',',' ') }} j</strong></div>
                        <div class="ep-side-cell"><span>Jours absence</span><strong style="{{ ($preview['absence_days']??0) > 0 ? 'color:#f59e0b' : '' }}">{{ number_format((float)($preview['absence_days']??0),1,',',' ') }} j</strong></div>
                        <div class="ep-side-cell"><span>Congé acquis</span><strong>{{ number_format((float)($selectedBalance['acquired_days']??0),2,',',' ') }} j</strong></div>
                        <div class="ep-side-cell"><span>Congé disponible</span><strong style="color:#6c4cff">{{ number_format((float)($selectedBalance['available_after_pending']??$selectedBalance['remaining_days']??0),2,',',' ') }} j</strong></div>
                    </div>
                </div>
            </div>

            {{-- Historique bulletins --}}
            @if($slips->isNotEmpty())
            <div class="fp-card">
                <div class="fp-card-head">
                    <div><h3>Historique bulletins</h3><p>Bulletins précédents</p></div>
                </div>
                <div style="padding:0 18px 14px">
                    <div class="ep-slips">
                        @foreach($slips->take(8) as $slip)
                            <a href="{{ route('hr.payroll.employee.show', ['employee' => $selectedEmployee->id, 'period' => optional($slip->period_month)->format('Y-m'), 'depot_id' => $depotId]) }}"
                               class="ep-slip-item" style="text-decoration:none">
                                <div>
                                    <span class="ep-slip-period">{{ optional($slip->period_month)->translatedFormat('M Y') ?? '—' }}</span>
                                    <span class="fp-pill {{ $statusMap[$slip->status]['class'] ?? 'draft' }}" style="margin-top:3px;display:inline-flex">{{ $statusMap[$slip->status]['label'] ?? $slip->status }}</span>
                                </div>
                                <div style="text-align:right">
                                    <span class="ep-slip-net">{{ number_format((float)($slip->net_salary??0),2,',',' ') }} DT</span>
                                    <span style="display:block;font-size:9.5px;color:#94a3b8;margin-top:2px">Brut : {{ number_format((float)($slip->gross_salary??0),2,',',' ') }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection
