@extends('layouts.commercial')

@section('title', 'Modifier l\'expéditeur')
@section('page-title', 'Modifier l\'expéditeur')
@section('page-subtitle', 'Mise à jour du compte — informations, tarifs, accès')

@push('styles')
<style>
:root{
    --sfp:#2e2161;--sfp2:#4f46e5;--sfp3:#ede9fe;
    --sfborder:#e2e8f0;--sfmuted:#64748b
}
.ship-layout{display:grid;grid-template-columns:minmax(0,1.2fr) 300px;gap:16px;align-items:start}
.ship-stack,.ship-side{display:grid;gap:16px}
.ship-shell{background:linear-gradient(135deg,#0f172a,#1e3a5f);border-radius:16px;padding:22px 24px;box-shadow:0 8px 24px rgba(15,23,42,.4);position:relative;overflow:hidden;margin-bottom:0}
.ship-shell::before{content:'';position:absolute;top:-50px;right:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.05);pointer-events:none}
.ship-top{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;position:relative;z-index:1}
.ship-top h2{margin:0;color:#fff;font-size:20px;font-weight:900;letter-spacing:-.02em}
.ship-top p{margin:4px 0 0;color:rgba(255,255,255,.75);font-size:12px;font-weight:500;line-height:1.5}
.ship-top-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ship-btn{min-height:40px;border-radius:10px;padding:0 16px;background:rgba(255,255,255,.15);border:1.5px solid rgba(255,255,255,.3);color:#fff;text-decoration:none;font-size:13px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;transition:all .15s;font-family:inherit}
.ship-btn:hover{background:rgba(255,255,255,.25);border-color:rgba(255,255,255,.5)}
.ship-btn.primary{border:none;background:#fff;color:#1e3a5f;box-shadow:0 4px 14px rgba(0,0,0,.2)}
.ship-btn.primary:hover{background:#f0f9ff;transform:translateY(-1px)}
.ship-section{background:#fff;border:1px solid var(--sfborder);border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05);padding:20px}
.ship-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f1f5f9}
.ship-head h3{margin:0;color:#1e293b;font-size:14px;font-weight:800;display:flex;align-items:center;gap:7px}
.ship-head p{margin:4px 0 0;color:var(--sfmuted);font-size:11px;font-weight:500;line-height:1.5}
.ship-pill{display:inline-flex;align-items:center;gap:5px;min-height:26px;padding:0 10px;border-radius:9px;background:var(--sfp3);color:var(--sfp2);font-size:11px;font-weight:800}
.ship-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.ship-form-group{display:grid;gap:5px}
.ship-form-group.full{grid-column:1/-1}
.ship-form-group label{font-size:11px;font-weight:800;color:#475569;display:flex;align-items:center;gap:4px}
.ship-form-group label .req{color:#dc2626}
.ship-input,.ship-select,.ship-textarea{height:40px;padding:0 12px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:13px;font-weight:600;color:#1e293b;background:#f8fafc;outline:none;font-family:inherit;width:100%;box-sizing:border-box;transition:.15s}
.ship-textarea{height:auto;padding:10px 12px;min-height:72px;resize:vertical}
.ship-input:focus,.ship-select:focus,.ship-textarea:focus{border-color:var(--sfp2);background:#fff;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
.ship-input-wrap{position:relative}
.ship-input-wrap .ship-input{padding-right:42px}
.ship-suffix{position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:11px;font-weight:800;color:#94a3b8;pointer-events:none}
.ship-hint{font-size:11px;font-weight:600;color:#94a3b8;margin-top:3px}
.ship-error{font-size:11px;font-weight:700;color:#dc2626;margin-top:3px}
.ship-status-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.ship-status-opt{border:2px solid #e2e8f0;border-radius:12px;padding:12px 14px;cursor:pointer;transition:.15s;background:#f8fafc}
.ship-status-opt:has(input:checked){border-color:var(--sfp2);background:#f5f3ff}
.ship-status-opt input{accent-color:var(--sfp2);margin-right:6px}
.ship-status-opt strong{display:block;font-size:12px;font-weight:800;color:#1e293b;margin:5px 0 2px}
.ship-status-opt span{font-size:11px;font-weight:600;color:#94a3b8}
.ship-pay-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.ship-pay-opt{border:2px solid #e2e8f0;border-radius:10px;padding:10px 12px;cursor:pointer;transition:.15s;background:#f8fafc;display:flex;align-items:center;gap:8px}
.ship-pay-opt:has(input:checked){border-color:var(--sfp2);background:#f5f3ff}
.ship-pay-opt input{accent-color:var(--sfp2)}
.ship-pay-opt strong{font-size:12px;font-weight:800;color:#1e293b}
.ship-pay-opt span{font-size:10px;font-weight:600;color:#94a3b8;display:block}
.ship-depot-list{display:grid;gap:6px;max-height:260px;overflow-y:auto;padding-right:4px}
.ship-depot-item{border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 14px;background:#f8fafc;display:flex;align-items:flex-start;gap:10px}
.ship-depot-name{font-size:12px;font-weight:800;color:#1e293b}
.ship-depot-code{font-size:10px;font-weight:800;color:var(--sfp2);background:var(--sfp3);padding:1px 7px;border-radius:6px;margin-left:4px}
.ship-depot-meta{font-size:10px;font-weight:600;color:#94a3b8;margin-top:2px}
.ship-side-card{background:#fff;border:1px solid var(--sfborder);border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05);overflow:hidden}
.ship-side-head{padding:14px 16px;background:linear-gradient(135deg,#f5f3ff,#ede9fe);border-bottom:1px solid #ddd6fe}
.ship-side-head h4{margin:0;font-size:13px;font-weight:800;color:var(--sfp);display:flex;align-items:center;gap:6px}
.ship-side-body{padding:14px 16px}
.ship-side-rule{font-size:11px;font-weight:800;color:#475569;padding:6px 0;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:5px}
.ship-side-rule:last-child{border-bottom:none}
.ship-side-rule i{color:var(--sfp2);font-size:13px}
.ship-form-foot{background:#fff;border:1px solid var(--sfborder);border-radius:16px;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:10px;box-shadow:0 2px 12px rgba(15,23,42,.05)}
@media(max-width:768px){
    .ship-layout{grid-template-columns:1fr}
    .ship-form-grid{grid-template-columns:1fr}
    .ship-status-grid{grid-template-columns:1fr}
    .ship-pay-grid{grid-template-columns:1fr}
}
</style>
@endpush

@section('content')

{{-- ── HEADER SHELL ─────────────────────────────────────────────── --}}
<div class="ship-shell" style="margin-bottom:16px">
    <div class="ship-top">
        <div>
            <h2><i class="ti ti-edit" style="font-size:20px;opacity:.85"></i> {{ $shipper->name }}</h2>
            <p>Portail commercial · Modification du compte · {{ $shipper->email }}</p>
        </div>
        <div class="ship-top-actions">
            <a href="{{ route('commercial.shippers.show', $shipper) }}" class="ship-btn">
                <i class="ti ti-arrow-left"></i> Retour
            </a>
            <button type="submit" form="form-edit-shipper" class="ship-btn primary">
                <i class="ti ti-device-floppy"></i> Enregistrer
            </button>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('commercial.shippers.update', $shipper) }}" id="form-edit-shipper">
@csrf
@method('PUT')

<div class="ship-layout">

    {{-- ── COLONNE PRINCIPALE ─────────────────────────────────────── --}}
    <div class="ship-stack">

        {{-- Informations de base --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-user" style="color:var(--sfp2)"></i> Informations de base</h3>
                    <p>Identité et coordonnées de l'expéditeur</p>
                </div>
                <span class="ship-pill"><i class="ti ti-star"></i> Obligatoire</span>
            </div>

            <div class="ship-form-grid">
                <div class="ship-form-group">
                    <label>Nom complet <span class="req">*</span></label>
                    <input type="text" name="name" class="ship-input"
                           value="{{ old('name', $shipper->name) }}" required>
                    @error('name')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Adresse email <span class="req">*</span></label>
                    <input type="email" name="email" class="ship-input"
                           value="{{ old('email', $shipper->email) }}" required>
                    @error('email')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Téléphone</label>
                    <input type="text" name="phone" class="ship-input"
                           value="{{ old('phone', $shipper->phone) }}">
                    @error('phone')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Gouvernorat <span class="req">*</span></label>
                    <select name="city" class="ship-select" required>
                        <option value="">— Choisir —</option>
                        @foreach($cityOptions as $city)
                            <option value="{{ $city }}" {{ old('city', $shipper->city) === $city ? 'selected' : '' }}>{{ $city }}</option>
                        @endforeach
                    </select>
                    @error('city')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group full">
                    <label>Adresse complète <span class="req">*</span></label>
                    <input type="text" name="address" class="ship-input"
                           value="{{ old('address', $shipper->address) }}">
                    @error('address')<div class="ship-error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        {{-- Documents officiels --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-id-badge" style="color:var(--sfp2)"></i> Documents & Identification</h3>
                    <p>CIN, numéro TVA et RIB</p>
                </div>
            </div>

            <div class="ship-form-grid">
                <div class="ship-form-group">
                    <label>Carte d'identité nationale (CIN)</label>
                    <input type="text" name="cin" class="ship-input"
                           value="{{ old('cin', $shipper->cin) }}"
                           maxlength="{{ \App\Services\Drivers\ShipperService::CIN_LENGTH }}">
                    <div class="ship-hint">{{ \App\Services\Drivers\ShipperService::CIN_LENGTH }} chiffres exactement</div>
                    @error('cin')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Numéro de TVA</label>
                    <input type="text" name="vat_number" class="ship-input"
                           value="{{ old('vat_number', $shipper->vat_number) }}"
                           maxlength="{{ \App\Services\Drivers\ShipperService::VAT_LENGTH }}">
                    <div class="ship-hint">{{ \App\Services\Drivers\ShipperService::VAT_LENGTH }} chiffres exactement</div>
                    @error('vat_number')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Numéro RIB</label>
                    <input type="text" name="rib_number" class="ship-input"
                           value="{{ old('rib_number', $shipper->rib_number) }}"
                           maxlength="{{ \App\Services\Drivers\ShipperService::RIB_LENGTH }}">
                    <div class="ship-hint">{{ \App\Services\Drivers\ShipperService::RIB_LENGTH }} chiffres exactement</div>
                    @error('rib_number')<div class="ship-error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        {{-- Tarification --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-receipt" style="color:var(--sfp2)"></i> Tarification</h3>
                    <p>Frais appliqués à chaque paiement de l'expéditeur</p>
                </div>
                <span class="ship-pill"><i class="ti ti-star"></i> Obligatoire</span>
            </div>

            <div class="ship-form-grid">
                <div class="ship-form-group">
                    <label>Frais livraison (DT) <span class="req">*</span></label>
                    <div class="ship-input-wrap">
                        <input type="number" name="delivered_rate" class="ship-input"
                               value="{{ old('delivered_rate', $shipper->delivered_rate) }}" min="0" step="0.001" required>
                        <span class="ship-suffix">DT</span>
                    </div>
                    @error('delivered_rate')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Frais retour (DT) <span class="req">*</span></label>
                    <div class="ship-input-wrap">
                        <input type="number" name="returned_rate" class="ship-input"
                               value="{{ old('returned_rate', $shipper->returned_rate) }}" min="0" step="0.001" required>
                        <span class="ship-suffix">DT</span>
                    </div>
                    @error('returned_rate')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Retenue à la source (%) <span class="req">*</span></label>
                    <div class="ship-input-wrap">
                        <input type="number" name="tax_rate" class="ship-input"
                               value="{{ old('tax_rate', $shipper->tax_rate) }}" min="0" max="100" step="0.01" required>
                        <span class="ship-suffix">%</span>
                    </div>
                    @error('tax_rate')<div class="ship-error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        {{-- Paiement --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-cash-banknote" style="color:var(--sfp2)"></i> Mode & Fréquence de paiement</h3>
                </div>
            </div>

            <div style="margin-bottom:14px">
                <label style="font-size:11px;font-weight:800;color:#475569;display:block;margin-bottom:8px">Mode de paiement</label>
                <div class="ship-pay-grid">
                    @foreach(['virement'=>['Virement bancaire','Via RIB'],'especes'=>['Espèces','Paiement en main'],'cheque'=>['Chèque','Chèque bancaire']] as $val=>[$label,$sub])
                    <label class="ship-pay-opt">
                        <input type="radio" name="shipper_payment_type" value="{{ $val }}"
                               {{ old('shipper_payment_type', $shipper->shipper_payment_type ?? 'virement') === $val ? 'checked' : '' }}>
                        <div><strong>{{ $label }}</strong><span>{{ $sub }}</span></div>
                    </label>
                    @endforeach
                </div>
                @error('shipper_payment_type')<div class="ship-error" style="margin-top:4px">{{ $message }}</div>@enderror
            </div>

            <div>
                <label style="font-size:11px;font-weight:800;color:#475569;display:block;margin-bottom:8px">Fréquence de paiement</label>
                <div class="ship-pay-grid">
                    @foreach(['daily'=>['Quotidien','Chaque jour'],'twice_weekly'=>['2× / semaine','Lundi & Jeudi'],'weekly'=>['Hebdomadaire','Chaque semaine']] as $val=>[$label,$sub])
                    <label class="ship-pay-opt">
                        <input type="radio" name="shipper_payment_frequency" value="{{ $val }}"
                               {{ old('shipper_payment_frequency', $shipper->shipper_payment_frequency ?? 'weekly') === $val ? 'checked' : '' }}>
                        <div><strong>{{ $label }}</strong><span>{{ $sub }}</span></div>
                    </label>
                    @endforeach
                </div>
                @error('shipper_payment_frequency')<div class="ship-error" style="margin-top:4px">{{ $message }}</div>@enderror
            </div>
        </div>

        {{-- Mot de passe (optionnel en modification) --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-lock" style="color:var(--sfp2)"></i> Changer le mot de passe</h3>
                    <p>Laisser vide pour conserver le mot de passe actuel</p>
                </div>
            </div>

            <div class="ship-form-grid">
                <div class="ship-form-group">
                    <label>Nouveau mot de passe</label>
                    <input type="password" name="password" class="ship-input"
                           placeholder="Laisser vide = inchangé">
                    <div class="ship-hint">Minimum 8 caractères si renseigné</div>
                    @error('password')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Confirmer le nouveau mot de passe</label>
                    <input type="password" name="password_confirmation" class="ship-input"
                           placeholder="Répéter le nouveau mot de passe">
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="ship-form-foot">
            <a href="{{ route('commercial.shippers.show', $shipper) }}" class="ship-btn"
               style="background:#f8fafc;color:#475569;border:1.5px solid #e2e8f0">
                <i class="ti ti-x" style="color:inherit"></i> Annuler
            </a>
            <button type="submit" class="ship-btn primary"
                    style="background:var(--sfp2);border:none;color:#fff;box-shadow:0 4px 14px rgba(79,70,229,.3)">
                <i class="ti ti-device-floppy"></i> Enregistrer les modifications
            </button>
        </div>

    </div>

    {{-- ── COLONNE LATÉRALE ────────────────────────────────────────── --}}
    <div class="ship-side">

        {{-- Statut --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-toggle-right" style="color:var(--sfp2)"></i> Statut du compte</h3>
                </div>
            </div>

            <div class="ship-status-grid">
                @foreach([
                    'active'    => ['ti-circle-check','#16a34a','Actif','Connexion autorisée'],
                    'pending'   => ['ti-clock','#d97706','En attente','Doit être validé'],
                    'inactive'  => ['ti-ban','#64748b','Inactif','Compte désactivé'],
                    'suspended' => ['ti-alert-circle','#dc2626','Suspendu','Accès bloqué'],
                ] as $val => [$icon,$color,$lbl,$sub])
                <label class="ship-status-opt">
                    <input type="radio" name="status" value="{{ $val }}"
                           {{ old('status', $shipper->status) === $val ? 'checked' : '' }}>
                    <strong><i class="ti {{ $icon }}" style="color:{{ $color }}"></i> {{ $lbl }}</strong>
                    <span>{{ $sub }}</span>
                </label>
                @endforeach
            </div>
            @error('status')<div class="ship-error" style="margin-top:8px">{{ $message }}</div>@enderror
        </div>

        {{-- Dépôts actuels --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-building-warehouse" style="color:var(--sfp2)"></i> Dépôts attribués</h3>
                    <p>Dépôts actuellement assignés</p>
                </div>
            </div>

            @php $currentDepots = $shipper->depots ?? collect(); @endphp
            @if($currentDepots->isNotEmpty())
                <div class="ship-depot-list">
                    @foreach($currentDepots as $depot)
                    <div class="ship-depot-item">
                        <i class="ti ti-building-warehouse" style="color:#4f46e5;font-size:15px;flex-shrink:0;margin-top:1px"></i>
                        <div style="min-width:0">
                            <div style="display:flex;align-items:center;flex-wrap:wrap;gap:4px">
                                <span class="ship-depot-name">{{ $depot->name }}</span>
                                <span class="ship-depot-code">{{ $depot->code }}</span>
                            </div>
                            <div class="ship-depot-meta">{{ $depot->location ?: 'Emplacement non défini' }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
                <div style="font-size:11px;font-weight:600;color:#94a3b8;margin-top:8px;padding:8px 10px;background:#f8fafc;border-radius:8px">
                    <i class="ti ti-info-circle" style="font-size:12px"></i>
                    Réassignation automatique au changement de ville
                </div>
            @else
                <p style="font-size:12px;color:#94a3b8;text-align:center;padding:14px 0;margin:0">
                    <i class="ti ti-info-circle"></i> Aucun dépôt assigné
                </p>
            @endif
        </div>

        {{-- Infos compte --}}
        <div class="ship-side-card">
            <div class="ship-side-head">
                <h4><i class="ti ti-user-circle"></i> Compte</h4>
            </div>
            <div class="ship-side-body">
                <div class="ship-side-rule">
                    <i class="ti ti-calendar"></i>
                    Créé le {{ $shipper->created_at?->format('d/m/Y') ?? '—' }}
                </div>
                <div class="ship-side-rule">
                    <i class="ti ti-clock"></i>
                    Dernière activité : {{ $shipper->last_shipper_activity_at?->diffForHumans() ?? 'Jamais' }}
                </div>
                @if($shipper->activated_at)
                <div class="ship-side-rule">
                    <i class="ti ti-check"></i>
                    Activé le {{ $shipper->activated_at->format('d/m/Y') }}
                </div>
                @endif
                <div class="ship-side-rule" style="color:#d97706">
                    <i class="ti ti-alert-triangle"></i>
                    Le mdp vide = inchangé
                </div>
            </div>
        </div>

    </div>
</div>

</form>

@endsection
