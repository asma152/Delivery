@extends('layouts.hr')

@section('title', 'Import Excel — Paie & RH')
@section('page-title', 'Import Excel')
@section('page-subtitle', 'Importez en masse les mouvements de paie et les profils salariaux depuis un fichier Excel')

@section('content')
@include('hr.payroll._theme')

@php
    $activeTab        = 'import';
    $selectedEmployee = null;
    $employeeId       = null;
    $q                = '';
    $adjResult        = session('import_adj_result');
    $profResult       = session('import_prof_result');
@endphp

<style>
.imp-page{display:grid;gap:16px}
.imp-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}

/* Import card */
.imp-card{background:#fff;border:1px solid #edf2f7;border-radius:18px;overflow:hidden}
.imp-card-head{padding:18px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:14px}
.imp-card-icon{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;font-size:20px;flex-shrink:0}
.imp-card-icon.purple{background:#efeaff;color:#6c4cff}
.imp-card-icon.teal{background:#f0fdfa;color:#14b8a6}
.imp-card-title{font-size:14px;font-weight:900;color:#101828;letter-spacing:-.02em}
.imp-card-sub{font-size:10.5px;font-weight:600;color:#94a3b8;margin-top:2px}
.imp-card-body{padding:18px 20px;display:grid;gap:16px}

/* Template download section */
.imp-template-box{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 15px;border-radius:14px;background:#f9fafb;border:1px dashed #d0d5dd}
.imp-template-info strong{display:block;font-size:11.5px;font-weight:800;color:#101828}
.imp-template-info span{display:block;font-size:10px;font-weight:600;color:#94a3b8;margin-top:3px}

/* Upload zone */
.imp-upload-zone{border:2px dashed #c4b5fd;border-radius:16px;padding:24px;text-align:center;cursor:pointer;transition:all .2s;background:#fcfbff;position:relative}
.imp-upload-zone:hover,.imp-upload-zone.drag-over{border-color:#6c4cff;background:#f5f3ff}
.imp-upload-zone i{font-size:36px;color:#c4b5fd;display:block;margin-bottom:10px}
.imp-upload-zone p{font-size:12px;font-weight:700;color:#64748b;margin:0}
.imp-upload-zone span{font-size:10.5px;font-weight:600;color:#94a3b8;display:block;margin-top:5px}
.imp-upload-zone input[type="file"]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.imp-file-selected{display:none;align-items:center;gap:10px;padding:10px 13px;border-radius:11px;background:#efeaff;border:1px solid #c4b5fd;margin-top:10px}
.imp-file-selected i{font-size:18px;color:#6c4cff}
.imp-file-selected span{font-size:11px;font-weight:800;color:#5f38f5;flex:1}
.imp-file-selected button{background:none;border:none;color:#94a3b8;cursor:pointer;font-size:16px;line-height:1}
.imp-file-selected button:hover{color:#ef4444}

/* Period selector */
.imp-period-row{display:flex;align-items:center;gap:10px}
.imp-period-row label{font-size:11px;font-weight:800;color:#344054;white-space:nowrap}

/* Submit */
.imp-submit{width:100%}

/* Results */
.imp-result{border-radius:16px;overflow:hidden;border:1px solid #edf2f7}
.imp-result-head{display:flex;align-items:center;gap:10px;padding:13px 16px}
.imp-result-head.success{background:#ecfdf3;border-bottom:1px solid #bbf7d0}
.imp-result-head.partial{background:#fffbeb;border-bottom:1px solid #fde68a}
.imp-result-head.error{background:#fff1f2;border-bottom:1px solid #fecaca}
.imp-result-head i{font-size:20px}
.imp-result-head.success i{color:#16a34a}
.imp-result-head.partial i{color:#f59e0b}
.imp-result-head.error i{color:#ef4444}
.imp-result-head strong{font-size:13px;font-weight:900;color:#101828}
.imp-result-head span{font-size:10.5px;font-weight:600;color:#64748b}
.imp-result-stats{display:flex;gap:0;border-bottom:1px solid #f1f5f9}
.imp-result-stat{flex:1;padding:12px 14px;text-align:center;border-right:1px solid #f1f5f9}
.imp-result-stat:last-child{border-right:none}
.imp-result-stat span{display:block;font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em}
.imp-result-stat strong{display:block;font-size:22px;font-weight:950;color:#101828;margin-top:3px;letter-spacing:-.03em}
.imp-result-stat strong.green{color:#16a34a}
.imp-result-stat strong.red{color:#ef4444}
.imp-result-stat strong.amber{color:#f59e0b}
.imp-errors-list{max-height:200px;overflow-y:auto;padding:10px 14px;display:grid;gap:6px}
.imp-error-row{display:flex;align-items:baseline;gap:8px;padding:7px 10px;border-radius:9px;background:#fff1f2;border:1px solid #fecaca}
.imp-error-row .imp-err-line{font-size:9.5px;font-weight:900;color:#ef4444;white-space:nowrap;flex-shrink:0}
.imp-error-row .imp-err-msg{font-size:10.5px;font-weight:700;color:#344054}

/* Colonnes info */
.imp-cols-info{display:grid;gap:4px;margin-top:4px}
.imp-col-tag{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;background:#f1f5f9;color:#475467;font-size:10px;font-weight:700}
.imp-col-tag.required{background:#efeaff;color:#6c4cff}
.imp-cols-wrap{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}

@media(max-width:1100px){.imp-grid{grid-template-columns:1fr}}
</style>

<div class="imp-page">
    @include('hr.payroll._module_nav', compact('activeTab','selectedEmployee','period','depotId','employeeId','q'))

    {{-- Topbar --}}
    <div class="fp-topbar">
        <div class="fp-topbar-left">
            <span class="fp-topbar-title">Import Excel — Données RH & Paie</span>
            <span style="font-size:10.5px;font-weight:600;color:#94a3b8">Téléchargez le modèle, remplissez, importez</span>
        </div>
        <div class="fp-topbar-actions">
            <a href="{{ route('hr.payroll.monthly', ['period' => $period]) }}" class="fp-btn-sec fp-btn-sm">
                <i class="ti ti-arrow-left"></i> Retour paie
            </a>
        </div>
    </div>

    {{-- Résultat import mouvements --}}
    @if($adjResult)
        @php
            $adjImported = $adjResult['imported'] ?? 0;
            $adjErrors   = $adjResult['errors']   ?? [];
            $adjSkipped  = $adjResult['skipped']  ?? 0;
            $adjTotal    = $adjResult['total']     ?? 0;
            $adjTone     = count($adjErrors) === 0 ? 'success' : ($adjImported > 0 ? 'partial' : 'error');
        @endphp
        <div class="imp-result">
            <div class="imp-result-head {{ $adjTone }}">
                <i class="ti {{ $adjTone === 'success' ? 'ti-circle-check' : ($adjTone === 'partial' ? 'ti-alert-triangle' : 'ti-alert-circle') }}"></i>
                <div>
                    <strong>Import mouvements de paie {{ $adjTone === 'success' ? 'réussi' : ($adjTone === 'partial' ? 'partiel' : 'échoué') }}</strong>
                    <span>{{ $adjTotal }} ligne(s) traitée(s)</span>
                </div>
            </div>
            <div class="imp-result-stats">
                <div class="imp-result-stat"><span>Importés</span><strong class="green">{{ $adjImported }}</strong></div>
                <div class="imp-result-stat"><span>Erreurs</span><strong class="{{ count($adjErrors) > 0 ? 'red' : '' }}">{{ count($adjErrors) }}</strong></div>
                <div class="imp-result-stat"><span>Ignorés</span><strong class="amber">{{ $adjSkipped }}</strong></div>
                <div class="imp-result-stat"><span>Total lignes</span><strong>{{ $adjTotal }}</strong></div>
            </div>
            @if(count($adjErrors) > 0)
                <div class="imp-errors-list">
                    @foreach($adjErrors as $err)
                        <div class="imp-error-row">
                            <span class="imp-err-line">Ligne {{ $err['row'] }}</span>
                            <span class="imp-err-msg">{{ $err['msg'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Résultat import profils --}}
    @if($profResult)
        @php
            $profImported = $profResult['imported'] ?? 0;
            $profUpdated  = $profResult['updated']  ?? 0;
            $profErrors   = $profResult['errors']   ?? [];
            $profSkipped  = $profResult['skipped']  ?? 0;
            $profTotal    = $profResult['total']     ?? 0;
            $profTone     = count($profErrors) === 0 ? 'success' : (($profImported + $profUpdated) > 0 ? 'partial' : 'error');
        @endphp
        <div class="imp-result">
            <div class="imp-result-head {{ $profTone }}">
                <i class="ti {{ $profTone === 'success' ? 'ti-circle-check' : ($profTone === 'partial' ? 'ti-alert-triangle' : 'ti-alert-circle') }}"></i>
                <div>
                    <strong>Import profils salaires {{ $profTone === 'success' ? 'réussi' : ($profTone === 'partial' ? 'partiel' : 'échoué') }}</strong>
                    <span>{{ $profTotal }} ligne(s) traitée(s)</span>
                </div>
            </div>
            <div class="imp-result-stats">
                <div class="imp-result-stat"><span>Créés</span><strong class="green">{{ $profImported }}</strong></div>
                <div class="imp-result-stat"><span>Mis à jour</span><strong class="green">{{ $profUpdated }}</strong></div>
                <div class="imp-result-stat"><span>Erreurs</span><strong class="{{ count($profErrors) > 0 ? 'red' : '' }}">{{ count($profErrors) }}</strong></div>
                <div class="imp-result-stat"><span>Ignorés</span><strong class="amber">{{ $profSkipped }}</strong></div>
            </div>
            @if(count($profErrors) > 0)
                <div class="imp-errors-list">
                    @foreach($profErrors as $err)
                        <div class="imp-error-row">
                            <span class="imp-err-line">Ligne {{ $err['row'] }}</span>
                            <span class="imp-err-msg">{{ $err['msg'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Les 2 zones d'import --}}
    <div class="imp-grid">

        {{-- ── IMPORT 1 : Mouvements de paie ── --}}
        <div class="imp-card">
            <div class="imp-card-head">
                <div class="imp-card-icon purple"><i class="ti ti-arrows-diff"></i></div>
                <div>
                    <div class="imp-card-title">Mouvements de paie</div>
                    <div class="imp-card-sub">Avances, prêts, primes, pénalités, indemnités — import en masse</div>
                </div>
            </div>
            <div class="imp-card-body">

                {{-- Template download --}}
                <div class="imp-template-box">
                    <div class="imp-template-info">
                        <strong><i class="ti ti-file-spreadsheet" style="color:#16a34a;margin-right:5px"></i>Modèle Excel — mouvements_paie.xlsx</strong>
                        <span>7 colonnes · Exemples inclus · Feuille d'aide "Types & Règles"</span>
                    </div>
                    <a href="{{ route('hr.payroll.import.template.adjustments') }}" class="fp-btn-sec fp-btn-sm" style="flex-shrink:0">
                        <i class="ti ti-download"></i> Télécharger
                    </a>
                </div>

                {{-- Colonnes --}}
                <div>
                    <span style="font-size:10px;font-weight:800;color:#344054;text-transform:uppercase;letter-spacing:.06em">Colonnes du fichier</span>
                    <div class="imp-cols-wrap">
                        <span class="imp-col-tag required"><i class="ti ti-asterisk" style="font-size:9px"></i> Email employé</span>
                        <span class="imp-col-tag required"><i class="ti ti-asterisk" style="font-size:9px"></i> Type</span>
                        <span class="imp-col-tag required"><i class="ti ti-asterisk" style="font-size:9px"></i> Libellé</span>
                        <span class="imp-col-tag required"><i class="ti ti-asterisk" style="font-size:9px"></i> Montant DT</span>
                        <span class="imp-col-tag">Mensualité DT</span>
                        <span class="imp-col-tag required"><i class="ti ti-asterisk" style="font-size:9px"></i> Date effet</span>
                        <span class="imp-col-tag">Description</span>
                    </div>
                    <span style="font-size:9.5px;font-weight:600;color:#94a3b8;display:block;margin-top:6px">
                        <span style="background:#efeaff;color:#6c4cff;padding:1px 6px;border-radius:4px;font-size:9px;font-weight:900">*</span> Champ obligatoire
                    </span>
                </div>

                {{-- Types valides --}}
                <div style="padding:10px 13px;border-radius:12px;background:#f9fafb;border:1px solid #f1f5f9">
                    <span style="font-size:9px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em;display:block;margin-bottom:8px">Types valides (colonne B)</span>
                    <div style="display:flex;flex-wrap:wrap;gap:5px">
                        @foreach(['loan' => 'Prêt', 'advance' => 'Avance', 'penalty' => 'Pénalité', 'shortage' => 'Manque', 'bonus' => 'Prime', 'allowance' => 'Indemnité', 'overtime' => 'Heures sup', 'lateness' => 'Retard'] as $k => $v)
                            <span style="background:#fff;border:1px solid #e5e9f0;padding:3px 8px;border-radius:6px;font-size:9.5px;font-weight:700;color:#344054">
                                <code style="color:#6c4cff;font-family:ui-monospace,monospace;font-size:9px">{{ $k }}</code>
                                <span style="color:#94a3b8;margin-left:3px">{{ $v }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- Formulaire upload --}}
                <form method="POST" action="{{ route('hr.payroll.import.adjustments') }}" enctype="multipart/form-data">
                    @csrf

                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
                        <label style="font-size:10.5px;font-weight:800;color:#344054;white-space:nowrap">Période de paie *</label>
                        <input type="month" name="period_month" class="fp-input" value="{{ $period }}" required style="max-width:160px">
                    </div>

                    <div class="imp-upload-zone" id="adjZone">
                        <input type="file" name="file" accept=".xlsx,.xls" required id="adjFile" onchange="handleFile(this,'adjZone','adjSelected','adjFileName')">
                        <i class="ti ti-file-import"></i>
                        <p>Glissez votre fichier Excel ici</p>
                        <span>ou cliquez pour parcourir — .xlsx / .xls — max 10 Mo</span>
                    </div>

                    <div class="imp-file-selected" id="adjSelected">
                        <i class="ti ti-file-spreadsheet"></i>
                        <span id="adjFileName">—</span>
                        <button type="button" onclick="clearFile('adjFile','adjZone','adjSelected','adjFileName')">×</button>
                    </div>

                    <button class="fp-btn imp-submit" type="submit" style="margin-top:14px">
                        <i class="ti ti-upload"></i> Importer les mouvements
                    </button>
                </form>
            </div>
        </div>

        {{-- ── IMPORT 2 : Profils salaires ── --}}
        <div class="imp-card">
            <div class="imp-card-head">
                <div class="imp-card-icon teal"><i class="ti ti-user-dollar"></i></div>
                <div>
                    <div class="imp-card-title">Profils salaires</div>
                    <div class="imp-card-sub">Salaires, indemnités, coordonnées bancaires — création ou mise à jour</div>
                </div>
            </div>
            <div class="imp-card-body">

                {{-- Template download --}}
                <div class="imp-template-box">
                    <div class="imp-template-info">
                        <strong><i class="ti ti-file-spreadsheet" style="color:#16a34a;margin-right:5px"></i>Modèle Excel — profils_salaires.xlsx</strong>
                        <span>16 colonnes · Exemples inclus · Feuille "Modes & Règles"</span>
                    </div>
                    <a href="{{ route('hr.payroll.import.template.profiles') }}" class="fp-btn-sec fp-btn-sm" style="flex-shrink:0">
                        <i class="ti ti-download"></i> Télécharger
                    </a>
                </div>

                {{-- Colonnes --}}
                <div>
                    <span style="font-size:10px;font-weight:800;color:#344054;text-transform:uppercase;letter-spacing:.06em">Colonnes du fichier (16 au total)</span>
                    <div class="imp-cols-wrap">
                        <span class="imp-col-tag required"><i class="ti ti-asterisk" style="font-size:9px"></i> Email employé</span>
                        <span class="imp-col-tag required"><i class="ti ti-asterisk" style="font-size:9px"></i> Salaire base</span>
                        <span class="imp-col-tag">Net référence</span>
                        <span class="imp-col-tag">Transport</span>
                        <span class="imp-col-tag">Prime présence</span>
                        <span class="imp-col-tag">Panier repas</span>
                        <span class="imp-col-tag">Téléphone</span>
                        <span class="imp-col-tag">Perf. bonus</span>
                        <span class="imp-col-tag">Taux livraison</span>
                        <span class="imp-col-tag">Objectif colis</span>
                        <span class="imp-col-tag">Prime objectif</span>
                        <span class="imp-col-tag">Pénalité retour %</span>
                        <span class="imp-col-tag">Accrual congé</span>
                        <span class="imp-col-tag">Mode paiement</span>
                        <span class="imp-col-tag">Banque</span>
                        <span class="imp-col-tag">RIB</span>
                    </div>
                </div>

                {{-- Info UPSERT --}}
                <div style="display:flex;align-items:flex-start;gap:10px;padding:11px 13px;border-radius:12px;background:#f0fdfa;border:1px solid #99f6e4">
                    <i class="ti ti-info-circle" style="font-size:18px;color:#14b8a6;flex-shrink:0;margin-top:1px"></i>
                    <div>
                        <strong style="font-size:11px;font-weight:800;color:#0f766e;display:block">Mise à jour intelligente (UPSERT)</strong>
                        <span style="font-size:10px;font-weight:600;color:#0d9488;display:block;margin-top:3px">
                            Si un profil existe déjà pour l'employé, il sera mis à jour. Sinon un nouveau profil est créé. Les coordonnées bancaires sont synchronisées sur le compte employé.
                        </span>
                    </div>
                </div>

                {{-- Formulaire upload --}}
                <form method="POST" action="{{ route('hr.payroll.import.profiles') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="period" value="{{ $period }}">

                    <div class="imp-upload-zone" id="profZone">
                        <input type="file" name="file" accept=".xlsx,.xls" required id="profFile" onchange="handleFile(this,'profZone','profSelected','profFileName')">
                        <i class="ti ti-file-import"></i>
                        <p>Glissez votre fichier Excel ici</p>
                        <span>ou cliquez pour parcourir — .xlsx / .xls — max 10 Mo</span>
                    </div>

                    <div class="imp-file-selected" id="profSelected">
                        <i class="ti ti-file-spreadsheet"></i>
                        <span id="profFileName">—</span>
                        <button type="button" onclick="clearFile('profFile','profZone','profSelected','profFileName')">×</button>
                    </div>

                    <button class="fp-btn imp-submit" type="submit" style="margin-top:14px;background:linear-gradient(135deg,#14b8a6,#0d9488)">
                        <i class="ti ti-upload"></i> Importer les profils salaires
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Guide rapide --}}
    <div class="fp-card">
        <div class="fp-card-head"><div><h3><i class="ti ti-help-circle" style="color:#6c4cff;margin-right:6px"></i>Guide d'utilisation</h3></div></div>
        <div class="fp-card-body">
            <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px">
                @foreach([
                    ['icon' => 'ti-download', 'step' => '1', 'title' => 'Télécharger le modèle', 'text' => 'Cliquez "Télécharger" pour obtenir le fichier Excel avec les colonnes correctes et des exemples.'],
                    ['icon' => 'ti-pencil', 'step' => '2', 'title' => 'Remplir le fichier', 'text' => 'Ouvrez dans Excel ou LibreOffice, remplissez les données. Consultez la feuille "Types & Règles" pour les valeurs valides.'],
                    ['icon' => 'ti-upload', 'step' => '3', 'title' => 'Déposer et importer', 'text' => 'Glissez le fichier rempli dans la zone d\'upload, vérifiez la période, cliquez Importer.'],
                    ['icon' => 'ti-list-check', 'step' => '4', 'title' => 'Vérifier le résultat', 'text' => 'Le rapport d\'import affiche les lignes importées, mises à jour, et les erreurs ligne par ligne.'],
                ] as $step)
                    <div style="display:flex;gap:12px;align-items:flex-start">
                        <div style="width:36px;height:36px;border-radius:12px;background:#efeaff;color:#6c4cff;display:grid;place-items:center;font-size:16px;flex-shrink:0">
                            <i class="ti {{ $step['icon'] }}"></i>
                        </div>
                        <div>
                            <div style="font-size:9px;font-weight:900;color:#6c4cff;text-transform:uppercase;letter-spacing:.1em">Étape {{ $step['step'] }}</div>
                            <strong style="font-size:11.5px;font-weight:900;color:#101828;display:block;margin-top:2px">{{ $step['title'] }}</strong>
                            <span style="font-size:10.5px;font-weight:600;color:#64748b;display:block;margin-top:4px;line-height:1.5">{{ $step['text'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script>
function handleFile(input, zoneId, selectedId, nameId) {
    const file = input.files[0];
    if (!file) return;
    document.getElementById(nameId).textContent = file.name + ' (' + (file.size / 1024).toFixed(0) + ' Ko)';
    document.getElementById(selectedId).style.display = 'flex';
    document.getElementById(zoneId).style.borderColor = '#6c4cff';
    document.getElementById(zoneId).style.background   = '#f5f3ff';
}

function clearFile(inputId, zoneId, selectedId, nameId) {
    document.getElementById(inputId).value = '';
    document.getElementById(nameId).textContent = '—';
    document.getElementById(selectedId).style.display = 'none';
    document.getElementById(zoneId).style.borderColor = '#c4b5fd';
    document.getElementById(zoneId).style.background  = '#fcfbff';
}

// Drag & Drop visuel
['adjZone','profZone'].forEach(id => {
    const zone = document.getElementById(id);
    if (!zone) return;
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => { e.preventDefault(); zone.classList.remove('drag-over'); });
});
</script>
@endsection
