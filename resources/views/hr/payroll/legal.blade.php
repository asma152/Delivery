@extends('layouts.hr')

@section('title', 'Règles de paie — ' . ($periodLabel ?? ''))
@section('page-title', 'Règles de paie')
@section('page-subtitle', 'Paramètres de calcul CNSS, IRPP, plafonds et indemnités par défaut')

@section('content')
@include('hr.payroll._theme')

@php
    $activeTab    = 'legal';
    $periodState  = $periodRecord?->status === 'closed' ? 'closed' : 'open';
    $irppBrackets = json_decode((string) $periodRulesJson, true) ?: [];
    $pr           = $periodRules ?? [];

    $paymentModeLabels = $paymentModeLabels ?? ['virement' => 'Virement', 'especes' => 'Espèces', 'cheque' => 'Chèque', 'wallet' => 'Wallet'];
    $roundingModeLabels = ['unite' => 'À l\'unité', 'dixieme' => 'Au dixième', 'centime' => 'Au centime'];
@endphp

<div class="fp-page">
    @include('hr.payroll._module_nav', compact('activeTab','selectedEmployee','period','depotId','q','employeeId'))

    <form method="POST" action="{{ route('hr.payroll.period.update') }}" class="fp-page" id="legalForm">
        @csrf
        <input type="hidden" name="period_month" value="{{ $period }}">

        {{-- Topbar --}}
        <div class="fp-topbar">
            <div class="fp-topbar-left">
                <span class="fp-topbar-title">Règles de paie — {{ $periodLabel }}</span>
                <span class="fp-period-badge {{ $periodState }}">
                    <i class="ti {{ $periodState === 'closed' ? 'ti-lock' : 'ti-lock-open' }}"></i>
                    {{ $periodState === 'closed' ? 'Clôturée' : 'Ouverte' }}
                </span>
            </div>
            <div class="fp-topbar-actions">
                @if($periodState !== 'closed')
                    <button class="fp-btn" type="submit"><i class="ti ti-device-floppy"></i> Sauvegarder</button>
                @else
                    <span style="font-size:11px;font-weight:700;color:#94a3b8;padding:0 8px">Rouvrir la période pour modifier</span>
                @endif
                <a href="{{ route('hr.payroll.monthly', ['period' => $period]) }}" class="fp-btn-sec fp-btn-sm"><i class="ti ti-arrow-left"></i> Retour</a>
            </div>
        </div>

        {{-- Grid principal --}}
        <div class="fp-grid-3">

            {{-- CNSS --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div>
                        <h3><i class="ti ti-building-bank" style="color:#6c4cff;margin-right:6px"></i>CNSS</h3>
                        <p>Caisse nationale de sécurité sociale</p>
                    </div>
                </div>
                <div class="fp-card-body">
                    <div class="fp-form-grid cols-2">
                        <div class="fp-field">
                            <label class="fp-label">Taux salarié (%)</label>
                            <input type="number" step="0.01" name="cnss_employee_rate" class="fp-input"
                                   value="{{ old('cnss_employee_rate', $pr['cnss_employee_rate'] ?? 9.18) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Taux employeur (%)</label>
                            <input type="number" step="0.01" name="cnss_employer_rate" class="fp-input"
                                   value="{{ old('cnss_employer_rate', $pr['cnss_employer_rate'] ?? 16.57) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Plafond mensuel (DT)</label>
                            <input type="number" step="0.01" name="monthly_cnss_ceiling" class="fp-input"
                                   value="{{ old('monthly_cnss_ceiling', $pr['monthly_cnss_ceiling'] ?? 0) }}" placeholder="0 = pas de plafond" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Plafond annuel (DT)</label>
                            <input type="number" step="0.01" name="annual_cnss_ceiling" class="fp-input"
                                   value="{{ old('annual_cnss_ceiling', $pr['annual_cnss_ceiling'] ?? 0) }}" placeholder="0 = pas de plafond" @disabled($periodState === 'closed')>
                        </div>
                    </div>

                    {{-- Affichage taux courant --}}
                    <div style="margin-top:14px;padding:11px 13px;border-radius:12px;background:#f5f3ff;border:1px solid #e0d9ff">
                        <span style="font-size:9.5px;font-weight:800;color:#6c4cff;text-transform:uppercase;letter-spacing:.06em">Charge patronale totale</span>
                        <div style="font-size:18px;font-weight:950;color:#5f38f5;margin-top:4px">
                            {{ number_format((float)($pr['cnss_employer_rate']??16.57) + (float)($pr['cnss_employee_rate']??9.18), 2, ',', ' ') }}%
                        </div>
                    </div>
                </div>
            </div>

            {{-- IRPP --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div>
                        <h3><i class="ti ti-scale" style="color:#6c4cff;margin-right:6px"></i>IRPP & Déductions</h3>
                        <p>Impôt sur le revenu des personnes physiques</p>
                    </div>
                </div>
                <div class="fp-card-body">
                    <div class="fp-form-grid cols-2">
                        <div class="fp-field">
                            <label class="fp-label">Frais professionnels (%)</label>
                            <input type="number" step="0.01" name="professional_expense_rate" class="fp-input"
                                   value="{{ old('professional_expense_rate', $pr['professional_expense_rate'] ?? 10) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Plafond frais pro (DT/an)</label>
                            <input type="number" step="0.01" name="professional_expense_cap_annual" class="fp-input"
                                   value="{{ old('professional_expense_cap_annual', $pr['professional_expense_cap_annual'] ?? 2000) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Chef de famille (DT/an)</label>
                            <input type="number" step="0.01" name="family_head_deduction_annual" class="fp-input"
                                   value="{{ old('family_head_deduction_annual', $pr['family_head_deduction_annual'] ?? 150) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Par enfant (DT/an)</label>
                            <input type="number" step="0.01" name="child_deduction_annual" class="fp-input"
                                   value="{{ old('child_deduction_annual', $pr['child_deduction_annual'] ?? 100) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Enfants max déductibles</label>
                            <input type="number" min="0" max="12" name="max_children_deduction" class="fp-input"
                                   value="{{ old('max_children_deduction', $pr['max_children_deduction'] ?? 4) }}" @disabled($periodState === 'closed')>
                        </div>
                    </div>

                    {{-- Barème IRPP lecture seule --}}
                    @if(!empty($irppBrackets))
                        <div style="margin-top:14px">
                            <span style="font-size:9.5px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em;display:block;margin-bottom:8px">Barème IRPP actuel</span>
                            <table class="fp-bracket-table">
                                <thead><tr><th>Jusqu'à</th><th>Taux</th></tr></thead>
                                <tbody>
                                    @foreach($irppBrackets as $row)
                                        <tr>
                                            <td>{{ is_null($row['up_to']??null) ? '> 100 000 DT' : number_format((float)$row['up_to'],0,',',' ').' DT' }}</td>
                                            <td><strong>{{ number_format((float)($row['rate']??0),0,',',' ') }}%</strong></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="fp-field" style="margin-top:12px">
                        <label class="fp-label">Barème IRPP (JSON)</label>
                        <textarea name="irpp_brackets_json" class="fp-textarea" style="font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:10px;min-height:80px" @disabled($periodState === 'closed')>{{ old('irpp_brackets_json', $periodRulesJson) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Indemnités par défaut --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div>
                        <h3><i class="ti ti-wallet" style="color:#6c4cff;margin-right:6px"></i>Indemnités par défaut</h3>
                        <p>Appliquées aux nouveaux profils de paie</p>
                    </div>
                </div>
                <div class="fp-card-body">
                    <div class="fp-form-grid cols-2">
                        <div class="fp-field">
                            <label class="fp-label">Transport (DT)</label>
                            <input type="number" step="0.01" name="default_transport_allowance" class="fp-input"
                                   value="{{ old('default_transport_allowance', $pr['default_transport_allowance'] ?? 0) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Prime présence (DT)</label>
                            <input type="number" step="0.01" name="default_attendance_bonus" class="fp-input"
                                   value="{{ old('default_attendance_bonus', $pr['default_attendance_bonus'] ?? 0) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Panier repas (DT)</label>
                            <input type="number" step="0.01" name="default_meal_allowance" class="fp-input"
                                   value="{{ old('default_meal_allowance', $pr['default_meal_allowance'] ?? 0) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Téléphone (DT)</label>
                            <input type="number" step="0.01" name="default_phone_allowance" class="fp-input"
                                   value="{{ old('default_phone_allowance', $pr['default_phone_allowance'] ?? 0) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Taux livraison (DT/colis)</label>
                            <input type="number" step="0.01" name="default_delivery_rate" class="fp-input"
                                   value="{{ old('default_delivery_rate', $pr['default_delivery_rate'] ?? 0) }}" @disabled($periodState === 'closed')>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Paramètres généraux --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div>
                        <h3><i class="ti ti-settings" style="color:#6c4cff;margin-right:6px"></i>Paramètres généraux</h3>
                        <p>Fréquence, devise, arrondis</p>
                    </div>
                </div>
                <div class="fp-card-body">
                    <div class="fp-form-grid cols-2">
                        <div class="fp-field">
                            <label class="fp-label">Devise</label>
                            <input type="text" name="currency" class="fp-input"
                                   value="{{ old('currency', $pr['currency'] ?? 'DT - Dinar tunisien') }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Jour de paiement</label>
                            <input type="number" min="1" max="31" name="pay_day" class="fp-input"
                                   value="{{ old('pay_day', $pr['pay_day'] ?? 28) }}" @disabled($periodState === 'closed')>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Mode de paiement défaut</label>
                            <select name="default_payment_mode" class="fp-select" @disabled($periodState === 'closed')>
                                @foreach($paymentModeLabels as $v => $l)
                                    <option value="{{ $v }}" @selected(old('default_payment_mode', $pr['default_payment_mode']??'virement') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="fp-field">
                            <label class="fp-label">Arrondi</label>
                            <select name="rounding_mode" class="fp-select" @disabled($periodState === 'closed')>
                                @foreach($roundingModeLabels as $v => $l)
                                    <option value="{{ $v }}" @selected(old('rounding_mode', $pr['rounding_mode']??'unite') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Automatisations --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div>
                        <h3><i class="ti ti-robot" style="color:#6c4cff;margin-right:6px"></i>Automatisations</h3>
                        <p>Traitements automatiques lors du calcul</p>
                    </div>
                </div>
                <div class="fp-card-body">
                    <div style="display:grid;gap:12px">
                        <label class="fp-toggle">
                            <input type="checkbox" name="auto_overtime" value="1" @checked(old('auto_overtime', $pr['auto_overtime'] ?? false)) @disabled($periodState === 'closed')>
                            <span class="fp-toggle-label">Calculer les heures supplémentaires automatiquement</span>
                        </label>
                        <label class="fp-toggle">
                            <input type="checkbox" name="auto_absence_deduction" value="1" @checked(old('auto_absence_deduction', $pr['auto_absence_deduction'] ?? false)) @disabled($periodState === 'closed')>
                            <span class="fp-toggle-label">Déduire les absences non justifiées</span>
                        </label>
                        <label class="fp-toggle">
                            <input type="checkbox" name="auto_penalties" value="1" @checked(old('auto_penalties', $pr['auto_penalties'] ?? false)) @disabled($periodState === 'closed')>
                            <span class="fp-toggle-label">Appliquer les pénalités de retard automatiquement</span>
                        </label>
                        <label class="fp-toggle">
                            <input type="checkbox" name="pdf_signature_enabled" value="1" @checked(old('pdf_signature_enabled', $pr['pdf_signature_enabled'] ?? false)) @disabled($periodState === 'closed')>
                            <span class="fp-toggle-label">Activer la signature PDF sur les bulletins</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Notes --}}
            <div class="fp-card">
                <div class="fp-card-head">
                    <div>
                        <h3><i class="ti ti-notes" style="color:#6c4cff;margin-right:6px"></i>Notes de période</h3>
                        <p>Remarques internes RH et finance</p>
                    </div>
                </div>
                <div class="fp-card-body">
                    <div class="fp-field">
                        <textarea name="notes" class="fp-textarea" style="min-height:120px" placeholder="Observations, décisions de gestion, contexte de la période…" @disabled($periodState === 'closed')>{{ old('notes', $periodRecord?->notes ?? '') }}</textarea>
                    </div>

                    @if($periodState !== 'closed')
                        <div style="display:flex;justify-content:flex-end;margin-top:14px">
                            <button class="fp-btn" type="submit"><i class="ti ti-device-floppy"></i> Sauvegarder les règles</button>
                        </div>
                    @else
                        <div style="margin-top:12px;padding:10px 13px;border-radius:12px;background:#f1f5f9;border:1px solid #e2e8f0;font-size:11px;font-weight:700;color:#64748b">
                            <i class="ti ti-lock" style="margin-right:6px"></i>
                            Période clôturée — rouvrez la période pour modifier les paramètres.
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </form>
</div>
@endsection
