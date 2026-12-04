@extends('layouts.hr')

@section('title', 'Paie & salaire')
@section('page-title', 'Paie & salaire')
@section('page-subtitle', 'Moteur RH/logistique: salaires fixes, variables terrain, retenues, workflow et clôture mensuelle.')

@section('content')
@include('hr._style')

@php
    $preview = $preview ?? null;
    $selectedContract = $selectedEmployee?->hrContracts?->first();
    $currentSlip = collect($slips ?? [])->first(function ($slip) use ($period) {
        return optional($slip->period_month)->format('Y-m') === $period;
    });
    $statusPillMap = [
        'draft' => 'pending',
        'calculated' => 'expiring_soon',
        'verified_hr' => 'expiring_soon',
        'validated_direction' => 'approved',
        'validated' => 'approved',
        'paid' => 'approved',
        'archived' => 'inactive',
    ];
    $familyLabel = $selectedEmployee?->family_status
        ? \Illuminate\Support\Str::headline(str_replace('_', ' ', $selectedEmployee->family_status))
        : 'Non precisee';
@endphp

<style>
.payroll-screen{display:grid;gap:16px}
.payroll-toolbar{display:grid;grid-template-columns:1.45fr .95fr;gap:16px}
.payroll-toolbar .hr-card{overflow:hidden}
.payroll-filter{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;align-items:end}
.payroll-legal-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.payroll-micro-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}
.payroll-micro-card{padding:11px 12px;border-radius:16px;border:1px solid #edf2f7;background:#fff}
.payroll-micro-card span{display:block;font-size:10px;font-weight:800;color:#667085}
.payroll-micro-card strong{display:block;margin-top:6px;font-size:15px;font-weight:950;color:#101828;letter-spacing:-.03em}
.payroll-main{display:grid;grid-template-columns:1.3fr .9fr;gap:16px}
.payroll-stack{display:grid;gap:16px}
.payroll-note{font-size:10px;font-weight:800;color:#667085;line-height:1.55}
.payroll-topline{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.payroll-employee{display:grid;grid-template-columns:auto 1fr;gap:12px;align-items:center}
.payroll-employee-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-top:12px}
.payroll-meta-box{padding:10px 12px;border-radius:14px;background:#f8faff;border:1px solid #ebf1f8}
.payroll-meta-box span{display:block;font-size:10px;font-weight:800;color:#667085}
.payroll-meta-box strong{display:block;margin-top:4px;font-size:12px;font-weight:900;color:#101828}
.payroll-bulletin{width:100%;border-collapse:collapse}
.payroll-bulletin th,.payroll-bulletin td{padding:10px 12px;border-bottom:1px solid #eef2f7;font-size:11px}
.payroll-bulletin th{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:#667085;text-align:left}
.payroll-bulletin td:nth-child(2),.payroll-bulletin td:nth-child(3){text-align:right;font-weight:900}
.payroll-bulletin tr:last-child td{border-bottom:none}
.payroll-credit{color:#16a34a}
.payroll-debit{color:#dc2626}
.payroll-result-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
.payroll-result{padding:10px 12px;border-radius:15px;background:#fbfcff;border:1px solid #edf2f7}
.payroll-result span{display:block;font-size:10px;font-weight:800;color:#667085}
.payroll-result strong{display:block;margin-top:5px;font-size:15px;font-weight:950;color:#101828}
.payroll-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.payroll-actions form{margin:0}
.payroll-actions button,.payroll-actions a{width:100%}
.payroll-history{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.payroll-mini-table{width:100%;border-collapse:collapse}
.payroll-mini-table th,.payroll-mini-table td{padding:9px 10px;border-bottom:1px solid #eef2f7;font-size:11px}
.payroll-mini-table th{font-size:10px;color:#667085;text-transform:uppercase;letter-spacing:.08em;text-align:left}
.payroll-mini-table tr:last-child td{border-bottom:none}
.payroll-code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11px;white-space:pre-wrap;min-height:120px}
@media (max-width: 1360px){
    .payroll-toolbar,.payroll-main,.payroll-history{grid-template-columns:1fr}
    .payroll-micro-grid,.payroll-result-grid,.payroll-filter,.payroll-legal-grid,.payroll-employee-meta,.payroll-actions{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width: 760px){
    .payroll-micro-grid,.payroll-result-grid,.payroll-filter,.payroll-legal-grid,.payroll-employee-meta,.payroll-actions{grid-template-columns:1fr}
}
</style>

<div class="payroll-screen">
    <section class="payroll-toolbar">
        <article class="hr-card">
            <div class="hr-card-head">
                <div>
                    <h3>Selection paie</h3>
                    <p>Depot, mois, employe et recherche portefeuille.</p>
                </div>
                @if($periodRecord)
                    <span class="hr-pill {{ $periodRecord->status === 'closed' ? 'inactive' : 'approved' }}">
                        {{ $periodRecord->status === 'closed' ? 'Cloturee' : 'Ouverte' }}
                    </span>
                @endif
            </div>

            <form method="GET" action="{{ route('hr.payroll.index') }}" class="payroll-filter">
                <div>
                    <label class="payroll-note">Depot</label>
                    <select name="depot_id" class="hr-select">
                        <option value="">Tous les depots</option>
                        @foreach($depotOptions as $depot)
                            <option value="{{ $depot->id }}" @selected((string) $depotId === (string) $depot->id)>
                                {{ $depot->code }} - {{ $depot->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="payroll-note">Employe</label>
                    <select name="employee_id" class="hr-select">
                        @foreach($employeeOptions as $employee)
                            <option value="{{ $employee->id }}" @selected((string) $employeeId === (string) $employee->id)>
                                {{ $employee->name }} - {{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $employee->role)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="payroll-note">Mois</label>
                    <input type="month" name="period" class="hr-input" value="{{ $period }}">
                </div>
                <div>
                    <label class="payroll-note">Recherche</label>
                    <input type="text" name="q" class="hr-input" value="{{ $q }}" placeholder="Nom, email, telephone">
                </div>
                <div>
                    <button class="hr-btn" type="submit"><i class="ti ti-search"></i>Charger</button>
                </div>
            </form>

            <div class="payroll-micro-grid" style="margin-top:14px">
                <div class="payroll-micro-card"><span>Brut periode</span><strong>{{ number_format((float) ($stats['gross_projected'] ?? 0), 2, ',', ' ') }} DT</strong></div>
                <div class="payroll-micro-card"><span>Net periode</span><strong>{{ number_format((float) ($stats['net_projected'] ?? 0), 2, ',', ' ') }} DT</strong></div>
                <div class="payroll-micro-card"><span>Avances / prets</span><strong>{{ number_format((float) ($stats['monthly_advances'] ?? 0), 2, ',', ' ') }} DT</strong></div>
                <div class="payroll-micro-card"><span>Penalites</span><strong>{{ number_format((float) ($stats['monthly_penalties'] ?? 0), 2, ',', ' ') }} DT</strong></div>
                <div class="payroll-micro-card"><span>Manques caisse</span><strong>{{ number_format((float) ($stats['monthly_shortages'] ?? 0), 2, ',', ' ') }} DT</strong></div>
                <div class="payroll-micro-card"><span>Bulletins valides</span><strong>{{ number_format((int) ($stats['validated_slips'] ?? 0), 0, ',', ' ') }}</strong></div>
            </div>
        </article>

        <article class="hr-card">
            <div class="hr-card-head">
                <div>
                    <h3>Parametres legaux {{ $periodLabel }}</h3>
                    <p>CNSS, abattements et barème IRPP de la periode mensuelle.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('hr.payroll.period.update') }}" class="payroll-stack">
                @csrf
                <input type="hidden" name="period_month" value="{{ $period }}">
                <div class="payroll-legal-grid">
                    <div>
                        <label class="payroll-note">CNSS salarie %</label>
                        <input type="number" step="0.01" min="0" max="100" name="cnss_employee_rate" class="hr-input" value="{{ old('cnss_employee_rate', number_format((float) ($periodRules['cnss_employee_rate'] ?? 0), 2, '.', '')) }}">
                    </div>
                    <div>
                        <label class="payroll-note">CNSS employeur %</label>
                        <input type="number" step="0.01" min="0" max="100" name="cnss_employer_rate" class="hr-input" value="{{ old('cnss_employer_rate', number_format((float) ($periodRules['cnss_employer_rate'] ?? 0), 2, '.', '')) }}">
                    </div>
                    <div>
                        <label class="payroll-note">Frais pro %</label>
                        <input type="number" step="0.01" min="0" max="100" name="professional_expense_rate" class="hr-input" value="{{ old('professional_expense_rate', number_format((float) ($periodRules['professional_expense_rate'] ?? 0), 2, '.', '')) }}">
                    </div>
                    <div>
                        <label class="payroll-note">Plafond annuel frais pro</label>
                        <input type="number" step="0.01" min="0" name="professional_expense_cap_annual" class="hr-input" value="{{ old('professional_expense_cap_annual', number_format((float) ($periodRules['professional_expense_cap_annual'] ?? 0), 2, '.', '')) }}">
                    </div>
                    <div>
                        <label class="payroll-note">Chef de famille / an</label>
                        <input type="number" step="0.01" min="0" name="family_head_deduction_annual" class="hr-input" value="{{ old('family_head_deduction_annual', number_format((float) ($periodRules['family_head_deduction_annual'] ?? 0), 2, '.', '')) }}">
                    </div>
                    <div>
                        <label class="payroll-note">Par enfant / an</label>
                        <input type="number" step="0.01" min="0" name="child_deduction_annual" class="hr-input" value="{{ old('child_deduction_annual', number_format((float) ($periodRules['child_deduction_annual'] ?? 0), 2, '.', '')) }}">
                    </div>
                    <div>
                        <label class="payroll-note">Nb max enfants</label>
                        <input type="number" step="1" min="0" max="12" name="max_children_deduction" class="hr-input" value="{{ old('max_children_deduction', (int) ($periodRules['max_children_deduction'] ?? 0)) }}">
                    </div>
                    <div>
                        <label class="payroll-note">Statut periode</label>
                        <div class="payroll-meta-box">
                            <span>{{ $periodRecord?->status === 'closed' ? 'Periode cloturee' : 'Periode ouverte' }}</span>
                            <strong>{{ $periodLabel }}</strong>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="payroll-note">Bareme IRPP JSON</label>
                    <textarea name="irpp_brackets_json" class="hr-textarea payroll-code">{{ old('irpp_brackets_json', $periodRulesJson) }}</textarea>
                </div>
                <div>
                    <label class="payroll-note">Notes periode</label>
                    <textarea name="notes" class="hr-textarea" placeholder="Observations, validation comptable, exception...">{{ old('notes', $periodRecord?->notes) }}</textarea>
                </div>
                <div class="payroll-actions">
                    <button class="hr-btn" type="submit"><i class="ti ti-adjustments"></i>Mettre a jour</button>
                </div>
                <p class="payroll-note">
                    Les règles de la periode pilotent automatiquement CNSS, IRPP et les abattements du mois.
                </p>
            </form>

            <div class="payroll-actions" style="margin-top:10px">
                @if($periodRecord?->status === 'closed')
                    <form method="POST" action="{{ route('hr.payroll.period.reopen') }}">
                        @csrf
                        <input type="hidden" name="period_month" value="{{ $period }}">
                        <button class="hr-btn-secondary" type="submit"><i class="ti ti-lock-open"></i>Reouvrir exceptionnellement</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('hr.payroll.period.close') }}">
                        @csrf
                        <input type="hidden" name="period_month" value="{{ $period }}">
                        <button class="hr-btn-secondary" type="submit"><i class="ti ti-lock"></i>Cloturer la paie</button>
                    </form>
                @endif
            </div>
        </article>
    </section>

    @if($selectedEmployee && $selectedProfile && $preview)
        <section class="payroll-main">
            <div class="payroll-stack">
                <article class="hr-card">
                    <div class="payroll-topline">
                        <div>
                            <h3>Bulletin detaille {{ $periodLabel }}</h3>
                            <p>Structure tunisienne compacte: gains, retenues, brut imposable et net a payer.</p>
                        </div>
                        <span class="hr-pill {{ $statusPillMap[$currentSlip?->status ?? 'draft'] ?? 'pending' }}">
                            {{ $payrollStatusLabels[$currentSlip?->status ?? 'draft'] ?? 'Brouillon' }}
                        </span>
                    </div>

                    <div class="hr-table-wrap" style="margin-top:12px">
                        <table class="payroll-bulletin">
                            <thead>
                                <tr>
                                    <th>Rubrique</th>
                                    <th>Gain</th>
                                    <th>Retenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($preview['earning_rows'] as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td class="payroll-credit">{{ number_format((float) $row['amount'], 2, ',', ' ') }} DT</td>
                                        <td>--</td>
                                    </tr>
                                @endforeach
                                @foreach($preview['deduction_rows'] as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td>--</td>
                                        <td class="payroll-debit">{{ number_format((float) $row['amount'], 2, ',', ' ') }} DT</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="payroll-result-grid" style="margin-top:14px">
                        <div class="payroll-result"><span>Brut</span><strong>{{ number_format((float) $preview['gross_salary'], 2, ',', ' ') }} DT</strong></div>
                        <div class="payroll-result"><span>Brut imposable</span><strong>{{ number_format((float) $preview['taxable_gross'], 2, ',', ' ') }} DT</strong></div>
                        <div class="payroll-result"><span>Net imposable</span><strong>{{ number_format((float) $preview['net_taxable'], 2, ',', ' ') }} DT</strong></div>
                        <div class="payroll-result"><span>CNSS employeur</span><strong>{{ number_format((float) $preview['cnss_employer_amount'], 2, ',', ' ') }} DT</strong></div>
                        <div class="payroll-result"><span>Net a payer</span><strong>{{ number_format((float) $preview['net_salary'], 2, ',', ' ') }} DT</strong></div>
                    </div>
                </article>

                <article class="hr-card">
                    <div class="hr-card-head">
                        <div>
                            <h3>Mouvements RH & historiques</h3>
                            <p>Avances, prets, penalites, manques caisse, heures sup et primes.</p>
                        </div>
                    </div>

                    <div class="payroll-micro-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:14px">
                        @foreach($adjustmentSummary as $type => $amount)
                            <div class="payroll-micro-card">
                                <span>{{ $typeLabels[$type] ?? $type }}</span>
                                <strong>{{ number_format((float) $amount, 2, ',', ' ') }} DT</strong>
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('hr.payroll.adjustments.store') }}" class="payroll-filter" style="grid-template-columns:1fr 1.2fr 1fr 1fr 1fr">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $selectedEmployee->id }}">
                        <div>
                            <label class="payroll-note">Type</label>
                            <select name="type" class="hr-select">
                                @foreach($typeLabels as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="payroll-note">Libelle</label>
                            <input type="text" name="label" class="hr-input" placeholder="Ex: avance carburant" required>
                        </div>
                        <div>
                            <label class="payroll-note">Montant</label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="hr-input" required>
                        </div>
                        <div>
                            <label class="payroll-note">Mensualite</label>
                            <input type="number" step="0.01" min="0.01" name="monthly_deduction" class="hr-input">
                        </div>
                        <div>
                            <label class="payroll-note">Date effet</label>
                            <input type="date" name="effective_date" class="hr-input" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div style="grid-column:1/-1">
                            <label class="payroll-note">Description / notes</label>
                            <textarea name="notes" class="hr-textarea" placeholder="Motif detaille, reference ou commentaire RH"></textarea>
                        </div>
                        <div style="grid-column:1/-1">
                            <button class="hr-btn" type="submit"><i class="ti ti-plus"></i>Enregistrer le mouvement</button>
                        </div>
                    </form>

                    <div class="hr-table-wrap" style="margin-top:14px">
                        <table class="payroll-mini-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Libelle</th>
                                    <th>Montant</th>
                                    <th>Reste</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($adjustments as $adjustment)
                                    <tr>
                                        <td>{{ $typeLabels[$adjustment->type] ?? $adjustment->type }}</td>
                                        <td>{{ $adjustment->label }}</td>
                                        <td class="{{ ($typeDirections[$adjustment->type] ?? 'debit') === 'credit' ? 'payroll-credit' : 'payroll-debit' }}">
                                            {{ number_format((float) $adjustment->amount, 2, ',', ' ') }} DT
                                        </td>
                                        <td>{{ number_format((float) $adjustment->remaining_amount, 2, ',', ' ') }} DT</td>
                                        <td><span class="hr-pill {{ $adjustment->status === 'open' ? 'pending' : 'approved' }}">{{ $adjustmentStatusLabels[$adjustment->status] ?? $adjustment->status }}</span></td>
                                        <td>{{ $adjustment->effective_date?->format('d/m/Y') ?? '--' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="hr-empty">Aucun mouvement RH sur cet employe.</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>
            </div>

            <div class="payroll-stack">
                <article class="hr-card">
                    <div class="payroll-employee">
                        <div class="hr-avatar" style="width:52px;height:52px;border-radius:16px">
                            @if($selectedEmployee->profile_photo_path)
                                <img src="{{ asset('storage/' . $selectedEmployee->profile_photo_path) }}" alt="{{ $selectedEmployee->name }}">
                            @else
                                {{ strtoupper(mb_substr($selectedEmployee->name, 0, 1)) }}
                            @endif
                        </div>
                        <div>
                            <strong style="display:block;font-size:18px;font-weight:950;color:#101828">{{ $selectedEmployee->name }}</strong>
                            <span style="display:block;font-size:11px;font-weight:800;color:#667085">
                                {{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $selectedEmployee->role)) }}
                                | {{ strtoupper($selectedContract->contract_type ?? 'cdi') }}
                                | {{ $selectedEmployee->depots->pluck('code')->filter()->join(' / ') ?: 'Sans depot' }}
                            </span>
                        </div>
                    </div>

                    <div class="payroll-employee-meta">
                        <div class="payroll-meta-box"><span>Situation familiale</span><strong>{{ $familyLabel }}</strong></div>
                        <div class="payroll-meta-box"><span>Enfants</span><strong>{{ (int) ($selectedEmployee->children_count ?? 0) }}</strong></div>
                        <div class="payroll-meta-box"><span>Mode paiement</span><strong>{{ $paymentModeLabels[$selectedProfile->payment_mode] ?? $selectedProfile->payment_mode }}</strong></div>
                        <div class="payroll-meta-box"><span>RIB / compte</span><strong>{{ $selectedEmployee->rib_number ?: ($selectedEmployee->bank_account_number ?: '--') }}</strong></div>
                    </div>

                    <div class="payroll-micro-grid" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-top:14px">
                        <div class="payroll-micro-card"><span>Livraisons</span><strong>{{ number_format((int) $preview['delivered_orders_count'], 0, ',', ' ') }}</strong></div>
                        <div class="payroll-micro-card"><span>Retours</span><strong>{{ number_format((int) $preview['returned_orders_count'], 0, ',', ' ') }}</strong></div>
                        <div class="payroll-micro-card"><span>Annulations</span><strong>{{ number_format((int) $preview['cancelled_orders_count'], 0, ',', ' ') }}</strong></div>
                        <div class="payroll-micro-card"><span>Kilometres</span><strong>{{ number_format((float) $preview['distance_km'], 2, ',', ' ') }}</strong></div>
                        <div class="payroll-micro-card"><span>Cash encaisse</span><strong>{{ number_format((float) $preview['cash_collected_total'], 2, ',', ' ') }} DT</strong></div>
                        <div class="payroll-micro-card"><span>Taux retour</span><strong>{{ number_format((float) $preview['return_rate'], 2, ',', ' ') }} %</strong></div>
                    </div>
                </article>

                <article class="hr-card">
                    <div class="hr-card-head">
                        <div>
                            <h3>Workflow bulletin</h3>
                            <p>Calcul, verification RH, validation direction, paiement et archivage.</p>
                        </div>
                    </div>

                    <div class="payroll-actions">
                        <form method="POST" action="{{ route('hr.payroll.slips.store') }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $selectedEmployee->id }}">
                            <input type="hidden" name="period_month" value="{{ $period }}">
                            <button class="hr-btn" type="submit"><i class="ti ti-calculator"></i>Calculer / recalculer</button>
                        </form>

                        @if($currentSlip)
                            <div class="payroll-meta-box">
                                <span>Reference</span>
                                <strong>{{ $currentSlip->reference }}</strong>
                            </div>
                        @endif
                    </div>

                    @if($currentSlip)
                        <div class="payroll-actions" style="margin-top:12px">
                            @if($currentSlip->status === 'calculated')
                                <form method="POST" action="{{ route('hr.payroll.slips.status', $currentSlip) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="verified_hr">
                                    <button class="hr-btn-secondary" type="submit"><i class="ti ti-checkup-list"></i>Verifier RH</button>
                                </form>
                            @elseif($currentSlip->status === 'verified_hr')
                                <form method="POST" action="{{ route('hr.payroll.slips.status', $currentSlip) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="validated_direction">
                                    <button class="hr-btn-secondary" type="submit"><i class="ti ti-rosette-discount-check"></i>Valider direction</button>
                                </form>
                            @elseif($currentSlip->status === 'validated_direction')
                                <form method="POST" action="{{ route('hr.payroll.slips.status', $currentSlip) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="paid">
                                    <button class="hr-btn-secondary" type="submit"><i class="ti ti-credit-card-pay"></i>Marquer paye</button>
                                </form>
                                <form method="POST" action="{{ route('hr.payroll.slips.status', $currentSlip) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="archived">
                                    <button class="hr-btn-secondary" type="submit"><i class="ti ti-archive"></i>Archiver</button>
                                </form>
                            @elseif($currentSlip->status === 'paid')
                                <form method="POST" action="{{ route('hr.payroll.slips.status', $currentSlip) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="archived">
                                    <button class="hr-btn-secondary" type="submit"><i class="ti ti-archive"></i>Archiver</button>
                                </form>
                            @endif
                        </div>
                    @endif

                    <div class="payroll-result-grid" style="margin-top:14px;grid-template-columns:repeat(3,minmax(0,1fr))">
                        <div class="payroll-result"><span>CNSS salarie</span><strong>{{ number_format((float) $preview['cnss_employee_amount'], 2, ',', ' ') }} DT</strong></div>
                        <div class="payroll-result"><span>IRPP</span><strong>{{ number_format((float) $preview['irpp_amount'], 2, ',', ' ') }} DT</strong></div>
                        <div class="payroll-result"><span>Absence deduite</span><strong>{{ number_format((float) $preview['absence_days'], 2, ',', ' ') }} j</strong></div>
                    </div>
                </article>

                <article class="hr-card">
                    <div class="hr-card-head">
                        <div>
                            <h3>Profil salaire fixe</h3>
                            <p>Configurer une fois puis laisser le moteur calculer automatiquement.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('hr.payroll.profile.update', $selectedEmployee) }}" class="payroll-legal-grid">
                        @csrf
                        <div><label class="payroll-note">Salaire de base</label><input type="number" step="0.01" min="0" name="base_salary" class="hr-input" value="{{ old('base_salary', number_format((float) $selectedProfile->base_salary, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Net reference</label><input type="number" step="0.01" min="0" name="net_salary" class="hr-input" value="{{ old('net_salary', number_format((float) ($selectedEmployee->net_salary ?? 0), 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Prime transport</label><input type="number" step="0.01" min="0" name="transport_allowance" class="hr-input" value="{{ old('transport_allowance', number_format((float) $selectedProfile->transport_allowance, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Prime presence</label><input type="number" step="0.01" min="0" name="attendance_bonus" class="hr-input" value="{{ old('attendance_bonus', number_format((float) $selectedProfile->attendance_bonus, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Prime panier</label><input type="number" step="0.01" min="0" name="meal_allowance" class="hr-input" value="{{ old('meal_allowance', number_format((float) $selectedProfile->meal_allowance, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Prime telephone</label><input type="number" step="0.01" min="0" name="phone_allowance" class="hr-input" value="{{ old('phone_allowance', number_format((float) $selectedProfile->phone_allowance, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Prime rendement</label><input type="number" step="0.01" min="0" name="performance_bonus" class="hr-input" value="{{ old('performance_bonus', number_format((float) $selectedProfile->performance_bonus, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Prime par livraison</label><input type="number" step="0.01" min="0" name="delivery_rate" class="hr-input" value="{{ old('delivery_rate', number_format((float) $selectedProfile->delivery_rate, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Objectif livraisons</label><input type="number" step="1" min="0" name="delivery_target" class="hr-input" value="{{ old('delivery_target', (int) $selectedProfile->delivery_target) }}"></div>
                        <div><label class="payroll-note">Bonus objectif</label><input type="number" step="0.01" min="0" name="target_bonus" class="hr-input" value="{{ old('target_bonus', number_format((float) $selectedProfile->target_bonus, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Carburant / km</label><input type="number" step="0.01" min="0" name="fuel_allowance_per_km" class="hr-input" value="{{ old('fuel_allowance_per_km', number_format((float) $selectedProfile->fuel_allowance_per_km, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Penalite retour / colis</label><input type="number" step="0.01" min="0" name="return_penalty_rate" class="hr-input" value="{{ old('return_penalty_rate', number_format((float) $selectedProfile->return_penalty_rate, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Conge acquis / mois</label><input type="number" step="0.01" min="0" max="5" name="monthly_leave_accrual_rate" class="hr-input" value="{{ old('monthly_leave_accrual_rate', number_format((float) $selectedProfile->monthly_leave_accrual_rate, 2, '.', '')) }}"></div>
                        <div><label class="payroll-note">Mode paiement</label><select name="payment_mode" class="hr-select">@foreach($paymentModeLabels as $value => $label)<option value="{{ $value }}" @selected(old('payment_mode', $selectedProfile->payment_mode) === $value)>{{ $label }}</option>@endforeach</select></div>
                        <div><label class="payroll-note">Banque</label><input type="text" name="bank_name" class="hr-input" value="{{ old('bank_name', $selectedEmployee->bank_name) }}"></div>
                        <div><label class="payroll-note">RIB</label><input type="text" name="rib_number" class="hr-input" value="{{ old('rib_number', $selectedEmployee->rib_number ?: $selectedEmployee->bank_account_number) }}"></div>
                        <div style="grid-column:1/-1"><label class="payroll-note">Notes RH</label><textarea name="notes" class="hr-textarea">{{ old('notes', $selectedProfile->notes) }}</textarea></div>
                        <div style="grid-column:1/-1"><button class="hr-btn" type="submit"><i class="ti ti-device-floppy"></i>Mettre a jour le profil</button></div>
                    </form>
                </article>
            </div>
        </section>

        <section class="payroll-history">
            <article class="hr-card">
                <div class="hr-card-head">
                    <div>
                        <h3>Historique des bulletins</h3>
                        <p>Tous les mois de paie avec statut et trace de validation.</p>
                    </div>
                </div>
                <div class="hr-table-wrap">
                    <table class="payroll-mini-table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Periode</th>
                                <th>Brut</th>
                                <th>Net</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($slips as $slip)
                                <tr>
                                    <td>{{ $slip->reference }}</td>
                                    <td>{{ $slip->period_month?->format('m/Y') ?? '--' }}</td>
                                    <td>{{ number_format((float) $slip->gross_salary, 2, ',', ' ') }} DT</td>
                                    <td>{{ number_format((float) $slip->net_salary, 2, ',', ' ') }} DT</td>
                                    <td><span class="hr-pill {{ $statusPillMap[$slip->status] ?? 'pending' }}">{{ $payrollStatusLabels[$slip->status] ?? $slip->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="hr-empty">Aucun bulletin disponible.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="hr-card">
                <div class="hr-card-head">
                    <div>
                        <h3>Historique global periode</h3>
                        <p>Vue rapide des derniers bulletins generees sur le portefeuille RH.</p>
                    </div>
                </div>
                <div class="hr-table-wrap">
                    <table class="payroll-mini-table">
                        <thead>
                            <tr>
                                <th>Employe</th>
                                <th>Periode</th>
                                <th>Net</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSlips as $slip)
                                <tr>
                                    <td>{{ $slip->employee?->name ?? '--' }}</td>
                                    <td>{{ $slip->period_month?->format('m/Y') ?? '--' }}</td>
                                    <td>{{ number_format((float) $slip->net_salary, 2, ',', ' ') }} DT</td>
                                    <td><span class="hr-pill {{ $statusPillMap[$slip->status] ?? 'pending' }}">{{ $payrollStatusLabels[$slip->status] ?? $slip->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="hr-empty">Aucun bulletin recent.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    @endif

    <section class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Portefeuille paie</h3>
                <p>Lecture compacte des salaires fixes et acces direct a la fiche employe.</p>
            </div>
        </div>

        <div class="hr-table-wrap">
            <table class="payroll-mini-table">
                <thead>
                    <tr>
                        <th>Employe</th>
                        <th>Role</th>
                        <th>Base</th>
                        <th>Transport</th>
                        <th>Presence</th>
                        <th>Variable livraison</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $employee)
                        @php($employeeProfile = $employee->hrPayrollProfile)
                        <tr>
                            <td>
                                <div class="hr-user">
                                    <div class="hr-avatar">
                                        @if($employee->profile_photo_path)
                                            <img src="{{ asset('storage/' . $employee->profile_photo_path) }}" alt="{{ $employee->name }}">
                                        @else
                                            {{ strtoupper(mb_substr($employee->name, 0, 1)) }}
                                        @endif
                                    </div>
                                    <div class="hr-user-copy">
                                        <strong>{{ $employee->name }}</strong>
                                        <span>{{ $employee->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $employee->role)) }}</td>
                            <td>{{ number_format((float) ($employeeProfile?->base_salary ?? 0), 2, ',', ' ') }} DT</td>
                            <td>{{ number_format((float) ($employeeProfile?->transport_allowance ?? 0), 2, ',', ' ') }} DT</td>
                            <td>{{ number_format((float) ($employeeProfile?->attendance_bonus ?? 0), 2, ',', ' ') }} DT</td>
                            <td>{{ number_format((float) ($employeeProfile?->delivery_rate ?? 0), 2, ',', ' ') }} DT</td>
                            <td>
                                <a class="hr-action-btn" href="{{ route('hr.payroll.index', ['employee_id' => $employee->id, 'period' => $period, 'depot_id' => $depotId, 'q' => $q]) }}">
                                    <i class="ti ti-eye"></i>Ouvrir
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="hr-empty">Aucun employe disponible.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="hr-filters" style="margin-top:14px">
            <div style="font-size:11px;font-weight:800;color:#667085">
                Affichage de {{ $employees->firstItem() ?? 0 }} a {{ $employees->lastItem() ?? 0 }} sur {{ $employees->total() }} collaborateurs
            </div>
            <div>{{ $employees->links() }}</div>
        </div>
    </section>
</div>
@endsection
