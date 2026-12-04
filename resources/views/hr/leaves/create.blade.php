@extends('layouts.hr')

@section('title', 'Nouveau congé')
@section('page-title', 'Nouveau congé')
@section('page-subtitle', 'Saisie RH avec calcul automatique du solde et des jours ouvrés')

@section('content')
@include('hr._style')

@php $defaultEmployeeId = old('user_id') ?: optional($employeeOptions->first())->id; @endphp

<style>
.leave-new-layout{display:grid;grid-template-columns:1fr 380px;gap:16px;align-items:start}
.leave-new-form{display:grid;gap:14px}
.leave-panel{position:sticky;top:80px;display:grid;gap:12px}

/* Form card */
.lf-card{background:#fff;border:1px solid #edf2f7;border-radius:18px;padding:20px}
.lf-card-head{display:flex;align-items:center;gap:10px;margin-bottom:16px}
.lf-card-head-icon{width:36px;height:36px;border-radius:11px;background:#efeaff;color:#6c4cff;display:grid;place-items:center;font-size:17px;flex-shrink:0}
.lf-card-head h3{font-size:13px;font-weight:900;color:#101828;letter-spacing:-.02em}
.lf-card-head p{font-size:10px;font-weight:600;color:#94a3b8;margin-top:2px}
.lf-field{display:grid;gap:5px}
.lf-label{font-size:10px;font-weight:800;color:#344054;letter-spacing:.03em}
.lf-required{color:#ef4444;margin-left:2px}
.lf-2col{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.lf-3col{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
.lf-hint{font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:3px}

/* Actions */
.lf-actions{display:flex;justify-content:flex-end;gap:10px;padding-top:4px}

/* Panel — employee card */
.lp-employee{background:#fff;border:1px solid #edf2f7;border-radius:18px;overflow:hidden}
.lp-employee-top{padding:16px;display:flex;align-items:center;gap:12px;border-bottom:1px solid #f1f5f9}
.lp-av{width:44px;height:44px;border-radius:14px;background:#efeaff;color:#6c4cff;display:grid;place-items:center;font-size:17px;font-weight:900;flex-shrink:0}
.lp-name{font-size:13px;font-weight:900;color:#101828}
.lp-meta{font-size:10px;font-weight:600;color:#94a3b8;margin-top:2px}
.lp-rate{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;background:#ecfdf3;color:#16a34a;font-size:9.5px;font-weight:900;margin-left:auto;flex-shrink:0}
.lp-balance{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0}
.lp-bal-cell{padding:13px 16px;border-right:1px solid #f1f5f9;border-bottom:1px solid #f1f5f9}
.lp-bal-cell:nth-child(2n){border-right:none}
.lp-bal-cell:nth-last-child(-n+2){border-bottom:none}
.lp-bal-cell span{display:block;font-size:9.5px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em}
.lp-bal-cell strong{display:block;margin-top:5px;font-size:18px;font-weight:950;color:#101828;letter-spacing:-.03em}

/* Panel — calculator */
.lp-calc{background:#fff;border:1px solid #edf2f7;border-radius:18px;overflow:hidden}
.lp-calc-head{padding:12px 16px;background:#f9fafb;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:8px}
.lp-calc-head h4{font-size:11.5px;font-weight:900;color:#101828}
.lp-calc-head i{font-size:15px;color:#6c4cff}
.lp-calc-rows{padding:8px 0}
.lp-calc-row{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-bottom:1px solid #f8f9fa}
.lp-calc-row:last-child{border-bottom:none}
.lp-calc-row span{font-size:10.5px;font-weight:700;color:#64748b}
.lp-calc-row strong{font-size:11.5px;font-weight:900;color:#101828}
.lp-calc-row.highlight{background:#f5f3ff}
.lp-calc-row.highlight span{color:#5f38f5;font-weight:800}
.lp-calc-row.highlight strong{color:#5f38f5;font-size:14px;font-weight:950}
.lp-calc-row.debit strong{color:#ef4444}
.lp-calc-row.ok strong{color:#16a34a}

/* No employee selected */
.lp-placeholder{padding:28px;text-align:center;color:#94a3b8}
.lp-placeholder i{font-size:36px;color:#e5e9f0;margin-bottom:8px}
.lp-placeholder p{font-size:11px;font-weight:700}

@media(max-width:1100px){.leave-new-layout{grid-template-columns:1fr}.lp-panel{position:static}}
@media(max-width:640px){.lf-2col,.lf-3col{grid-template-columns:1fr}}
</style>

<div class="leave-new-layout">

    {{-- ── FORMULAIRE ── --}}
    <form method="POST" action="{{ route('hr.leaves.store') }}" enctype="multipart/form-data" class="leave-new-form" id="leaveForm">
        @csrf

        {{-- Employé + statut --}}
        <div class="lf-card">
            <div class="lf-card-head">
                <div class="lf-card-head-icon"><i class="ti ti-user-check"></i></div>
                <div>
                    <h3>Employé concerné</h3>
                    <p>Sélectionnez l'employé et définissez le statut initial</p>
                </div>
            </div>
            <div class="lf-2col">
                <div class="lf-field">
                    <label class="lf-label">Employé <span class="lf-required">*</span></label>
                    <select name="user_id" class="hr-select" id="leaveEmployeeSelect" required>
                        <option value="">Sélectionner un employé…</option>
                        @foreach($employeeOptions as $employee)
                            <option value="{{ $employee->id }}"
                                @selected((string) old('user_id', $defaultEmployeeId) === (string) $employee->id)>
                                {{ $employee->name }} — {{ ucfirst(str_replace('_',' ',$employee->role)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="lf-field">
                    <label class="lf-label">Statut initial</label>
                    <select name="status" class="hr-select">
                        @foreach($statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', 'pending') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Type & dates --}}
        <div class="lf-card">
            <div class="lf-card-head">
                <div class="lf-card-head-icon"><i class="ti ti-calendar-time"></i></div>
                <div>
                    <h3>Type et période</h3>
                    <p>Le calcul s'ajuste automatiquement selon le type de congé</p>
                </div>
            </div>
            <div class="lf-3col">
                <div class="lf-field">
                    <label class="lf-label">Type de congé <span class="lf-required">*</span></label>
                    <select name="type" class="hr-select" id="leaveTypeSelect" required>
                        @foreach($typeLabels as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', 'annual') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lf-field">
                    <label class="lf-label">Date de début <span class="lf-required">*</span></label>
                    <input type="date" name="start_date" id="leaveStartDate" class="hr-input" value="{{ old('start_date') }}" required>
                </div>
                <div class="lf-field">
                    <label class="lf-label">Date de fin <span class="lf-required">*</span></label>
                    <input type="date" name="end_date" id="leaveEndDate" class="hr-input" value="{{ old('end_date') }}" required>
                </div>
            </div>
            <div class="lf-2col" style="margin-top:12px">
                <div class="lf-field">
                    <label class="lf-label">Demi-journée</label>
                    <select name="half_day" id="leaveHalfDay" class="hr-select">
                        <option value="0" @selected((string) old('half_day','0') === '0')>Non — journée entière</option>
                        <option value="1" @selected((string) old('half_day') === '1')>Oui — demi-journée</option>
                    </select>
                </div>
                <div class="lf-field">
                    <label class="lf-label">Remplaçant</label>
                    <select name="replacement_user_id" class="hr-select">
                        <option value="">Aucun remplaçant</option>
                        @foreach($employeeOptions as $employee)
                            <option value="{{ $employee->id }}" @selected((string) old('replacement_user_id') === (string) $employee->id)>
                                {{ $employee->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Motif & pièces --}}
        <div class="lf-card">
            <div class="lf-card-head">
                <div class="lf-card-head-icon"><i class="ti ti-file-description"></i></div>
                <div>
                    <h3>Motif et justificatif</h3>
                    <p>Informations complémentaires pour le dossier RH</p>
                </div>
            </div>
            <div class="lf-field" style="margin-bottom:12px">
                <label class="lf-label">Motif <span class="lf-required">*</span></label>
                <input type="text" name="reason" class="hr-input" value="{{ old('reason') }}"
                    placeholder="Ex : repos familial, maladie, urgence personnelle…" required>
            </div>
            <div class="lf-2col">
                <div class="lf-field">
                    <label class="lf-label">Notes RH internes</label>
                    <textarea name="notes" class="hr-textarea" placeholder="Observations, relais dépôt, particularités…" style="min-height:72px">{{ old('notes') }}</textarea>
                </div>
                <div class="lf-field">
                    <label class="lf-label">Pièce jointe</label>
                    <input type="file" name="attachment" class="hr-input" accept=".pdf,.jpg,.jpeg,.png,.webp"
                        style="padding:8px 12px;cursor:pointer">
                    <span class="lf-hint">PDF, JPG, PNG — max 5 Mo</span>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="lf-actions">
            <a href="{{ route('hr.leaves.index') }}" class="hr-btn-secondary">
                <i class="ti ti-x"></i> Annuler
            </a>
            <button type="submit" class="hr-btn">
                <i class="ti ti-device-floppy"></i> Enregistrer le congé
            </button>
        </div>
    </form>

    {{-- ── PANEL DROIT ── --}}
    <div class="leave-panel">

        {{-- Employee card --}}
        <div class="lp-employee">
            <div class="lp-employee-top">
                <div class="lp-av" id="panelAv">?</div>
                <div style="min-width:0;flex:1">
                    <div class="lp-name" id="panelName">Sélectionnez un employé</div>
                    <div class="lp-meta" id="panelMeta">Rôle · Dépôt · Date d'entrée</div>
                </div>
                <span class="lp-rate" id="panelRate">—</span>
            </div>
            <div class="lp-balance">
                <div class="lp-bal-cell">
                    <span>Disponible</span>
                    <strong id="balAvailable">—</strong>
                </div>
                <div class="lp-bal-cell">
                    <span>Acquis</span>
                    <strong id="balAcquired">—</strong>
                </div>
                <div class="lp-bal-cell">
                    <span>Consommé</span>
                    <strong id="balUsed">—</strong>
                </div>
                <div class="lp-bal-cell">
                    <span>En attente</span>
                    <strong id="balPending">—</strong>
                </div>
            </div>
        </div>

        {{-- Calculator --}}
        <div class="lp-calc">
            <div class="lp-calc-head">
                <i class="ti ti-calculator"></i>
                <h4>Calcul du congé</h4>
            </div>
            <div class="lp-calc-rows">
                <div class="lp-calc-row">
                    <span>Jours calendrier</span>
                    <strong id="calcCalendar">—</strong>
                </div>
                <div class="lp-calc-row">
                    <span>Jours ouvrés (hors dim.)</span>
                    <strong id="calcWorking">—</strong>
                </div>
                <div class="lp-calc-row debit">
                    <span>Jours déduits du solde</span>
                    <strong id="calcDeducted">—</strong>
                </div>
                <div class="lp-calc-row highlight">
                    <span>Solde après validation</span>
                    <strong id="calcAfter">—</strong>
                </div>
            </div>
        </div>

        {{-- Règle weekend --}}
        <div style="background:#f9fafb;border:1px solid #f1f5f9;border-radius:14px;padding:12px 14px;font-size:10.5px;font-weight:700;color:#64748b">
            <i class="ti ti-info-circle" style="color:#6c4cff;margin-right:5px"></i>
            Le dimanche n'est pas déduit. Seul le congé annuel et exceptionnel consomme le solde acquis.
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const snapshots    = @json($employeeSnapshots);
    const sel          = id => document.getElementById(id);
    const empSel       = sel('leaveEmployeeSelect');
    const typeSel      = sel('leaveTypeSelect');
    const startIn      = sel('leaveStartDate');
    const endIn        = sel('leaveEndDate');
    const halfIn       = sel('leaveHalfDay');
    const deductibles  = ['annual', 'exceptional'];

    const fmt = v => v === null || v === undefined ? '—' : `${Number(v).toFixed(2).replace('.',',')} j`;

    const countDays = (s, e) => {
        if (!s || !e || e < s) return { cal: 0, wrk: 0 };
        let cal = 0, wrk = 0, cur = new Date(s.getTime());
        while (cur <= e) { cal++; if (cur.getDay() !== 0) wrk++; cur.setDate(cur.getDate() + 1); }
        return { cal, wrk };
    };

    const syncEmployee = () => {
        const sn = snapshots[String(empSel.value)] ?? null;
        sel('panelAv').textContent    = sn ? sn.name.charAt(0).toUpperCase() : '?';
        sel('panelName').textContent  = sn ? sn.name : 'Sélectionnez un employé';
        sel('panelMeta').textContent  = sn ? `${sn.role_label} · ${sn.depot_label} · Entrée ${sn.hire_date ?? '—'}` : 'Rôle · Dépôt · Date d\'entrée';
        sel('panelRate').textContent  = sn ? `${Number(sn.monthly_rate||0).toFixed(2).replace('.',',')} j/mois` : '—';
        sel('balAvailable').textContent = fmt(sn?.balance?.available_after_pending);
        sel('balAcquired').textContent  = fmt(sn?.balance?.acquired_days);
        sel('balUsed').textContent      = fmt(sn?.balance?.used_days);
        sel('balPending').textContent   = fmt(sn?.balance?.pending_days);
    };

    const syncCalc = () => {
        const sn     = snapshots[String(empSel.value)] ?? null;
        const start  = startIn.value  ? new Date(`${startIn.value}T00:00:00`)  : null;
        const end    = endIn.value    ? new Date(`${endIn.value}T00:00:00`)    : null;
        const half   = halfIn.value === '1';
        const type   = typeSel.value;

        let cal = 0, wrk = 0;
        if (half && start && end && start.getTime() === end.getTime()) {
            cal = 0.5; wrk = 0.5;
        } else {
            const d = countDays(start, end);
            cal = d.cal; wrk = d.wrk;
        }

        const deducted  = deductibles.includes(type) ? wrk : 0;
        const available = Number(sn?.balance?.available_after_pending || 0);
        const after     = available - deducted;

        sel('calcCalendar').textContent = fmt(cal);
        sel('calcWorking').textContent  = fmt(wrk);
        sel('calcDeducted').textContent = fmt(deducted);
        sel('calcAfter').textContent    = fmt(after);

        // Color after balance
        const afterEl = sel('calcAfter');
        const row = afterEl.closest('.lp-calc-row');
        if (deducted > 0) {
            row.style.background = after < 0 ? '#fff1f2' : '#f5f3ff';
            afterEl.style.color  = after < 0 ? '#ef4444' : '#5f38f5';
        }
    };

    [empSel, typeSel, startIn, endIn, halfIn].forEach(el => {
        el?.addEventListener('change', () => { syncEmployee(); syncCalc(); });
    });
    [startIn, endIn].forEach(el => {
        el?.addEventListener('input', () => syncCalc());
    });

    syncEmployee();
    syncCalc();
});
</script>
@endsection
