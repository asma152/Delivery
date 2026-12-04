@extends('layouts.commercial')

@section('title', 'Créer un expéditeur')
@section('page-title', 'Ajouter un expéditeur')
@section('page-subtitle', 'Création du compte expéditeur avec affectation dépôt automatique')

@push('styles')
<style>
/* ── Variables ──────────────────────────────────────────────── */
:root{
    --sfp:#2e2161;--sfp2:#4f46e5;--sfp3:#ede9fe;
    --sfborder:#e2e8f0;--sfmuted:#64748b
}

/* ── Layout ─────────────────────────────────────────────────── */
.ship-layout{display:grid;grid-template-columns:minmax(0,1.2fr) 300px;gap:16px;align-items:start}
.ship-stack,.ship-side{display:grid;gap:16px}

/* ── Shell (header card) ─────────────────────────────────────── */
.ship-shell{
    background:linear-gradient(135deg,#2e2161,#4f46e5);
    border-radius:16px;padding:22px 24px;
    box-shadow:0 8px 24px rgba(46,33,97,.3);
    position:relative;overflow:hidden;margin-bottom:0
}
.ship-shell::before{
    content:'';position:absolute;top:-50px;right:-30px;
    width:180px;height:180px;border-radius:50%;
    background:rgba(255,255,255,.06);pointer-events:none
}
.ship-top{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;position:relative;z-index:1}
.ship-top h2{margin:0;color:#fff;font-size:20px;font-weight:900;letter-spacing:-.02em}
.ship-top p{margin:4px 0 0;color:rgba(255,255,255,.8);font-size:12px;font-weight:500;line-height:1.5}
.ship-top-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ship-btn{
    min-height:40px;border-radius:10px;padding:0 16px;
    background:rgba(255,255,255,.15);border:1.5px solid rgba(255,255,255,.3);
    color:#fff;text-decoration:none;font-size:13px;font-weight:800;
    display:inline-flex;align-items:center;justify-content:center;gap:7px;
    cursor:pointer;transition:all .15s;font-family:inherit
}
.ship-btn:hover{background:rgba(255,255,255,.25);border-color:rgba(255,255,255,.5)}
.ship-btn.primary{
    border:none;background:#fff;color:var(--sfp2);
    box-shadow:0 4px 14px rgba(0,0,0,.15)
}
.ship-btn.primary:hover{background:#f5f3ff;box-shadow:0 6px 20px rgba(0,0,0,.2);transform:translateY(-1px)}

/* ── Sections cards ──────────────────────────────────────────── */
.ship-section{
    background:#fff;border:1px solid var(--sfborder);
    border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05);
    padding:20px
}
.ship-head{
    display:flex;align-items:flex-start;justify-content:space-between;
    gap:10px;flex-wrap:wrap;margin-bottom:16px;padding-bottom:12px;
    border-bottom:1px solid #f1f5f9
}
.ship-head h3{margin:0;color:#1e293b;font-size:14px;font-weight:800;display:flex;align-items:center;gap:7px}
.ship-head p{margin:4px 0 0;color:var(--sfmuted);font-size:11px;font-weight:500;line-height:1.5}
.ship-pill{
    display:inline-flex;align-items:center;gap:5px;min-height:26px;padding:0 10px;
    border-radius:9px;background:var(--sfp3);color:var(--sfp2);font-size:11px;font-weight:800
}

/* ── Champs formulaire ──────────────────────────────────────── */
.ship-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.ship-form-group{display:grid;gap:5px}
.ship-form-group.full{grid-column:1/-1}
.ship-form-group label{font-size:11px;font-weight:800;color:#475569;display:flex;align-items:center;gap:4px}
.ship-form-group label .req{color:#dc2626}
.ship-input,.ship-select,.ship-textarea{
    height:40px;padding:0 12px;border:1.5px solid #e2e8f0;border-radius:10px;
    font-size:13px;font-weight:600;color:#1e293b;background:#f8fafc;
    outline:none;font-family:inherit;width:100%;box-sizing:border-box;transition:.15s
}
.ship-textarea{height:auto;padding:10px 12px;min-height:72px;resize:vertical}
.ship-input:focus,.ship-select:focus,.ship-textarea:focus{
    border-color:var(--sfp2);background:#fff;box-shadow:0 0 0 3px rgba(99,102,241,.1)
}
.ship-input-wrap{position:relative}
.ship-input-wrap .ship-input{padding-right:42px}
.ship-suffix{
    position:absolute;right:12px;top:50%;transform:translateY(-50%);
    font-size:11px;font-weight:800;color:#94a3b8;pointer-events:none
}
.ship-hint{font-size:11px;font-weight:600;color:#94a3b8;margin-top:3px}
.ship-error{font-size:11px;font-weight:700;color:#dc2626;margin-top:3px}

/* ── Statut ──────────────────────────────────────────────────── */
.ship-status-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px}
.ship-status-opt{
    border:2px solid #e2e8f0;border-radius:12px;padding:12px 14px;
    cursor:pointer;transition:.15s;background:#f8fafc
}
.ship-status-opt:has(input:checked){border-color:var(--sfp2);background:#f5f3ff}
.ship-status-opt input{accent-color:var(--sfp2);margin-right:6px}
.ship-status-opt strong{display:block;font-size:12px;font-weight:800;color:#1e293b;margin:5px 0 2px}
.ship-status-opt span{font-size:11px;font-weight:600;color:#94a3b8}

/* ── Paiement ────────────────────────────────────────────────── */
.ship-pay-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.ship-pay-opt{
    border:2px solid #e2e8f0;border-radius:10px;padding:10px 12px;
    cursor:pointer;transition:.15s;background:#f8fafc;
    display:flex;align-items:center;gap:8px
}
.ship-pay-opt:has(input:checked){border-color:var(--sfp2);background:#f5f3ff}
.ship-pay-opt input{accent-color:var(--sfp2)}
.ship-pay-opt strong{font-size:12px;font-weight:800;color:#1e293b}
.ship-pay-opt span{font-size:10px;font-weight:600;color:#94a3b8;display:block}

/* ── Dépôts ──────────────────────────────────────────────────── */
.ship-depot-list{display:grid;gap:6px;max-height:280px;overflow-y:auto;padding-right:4px}
.ship-depot-item{
    border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 14px;
    cursor:pointer;transition:.15s;background:#f8fafc;
    display:flex;align-items:flex-start;gap:10px
}
.ship-depot-item:has(input:checked){border-color:var(--sfp2);background:#f5f3ff}
.ship-depot-item input{accent-color:var(--sfp2);margin-top:2px;flex-shrink:0}
.ship-depot-name{font-size:12px;font-weight:800;color:#1e293b}
.ship-depot-code{font-size:10px;font-weight:800;color:var(--sfp2);background:var(--sfp3);padding:1px 7px;border-radius:6px;margin-left:4px}
.ship-depot-meta{font-size:10px;font-weight:600;color:#94a3b8;margin-top:2px}

/* ── Side card ───────────────────────────────────────────────── */
.ship-side-card{
    background:#fff;border:1px solid var(--sfborder);
    border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05);
    overflow:hidden
}
.ship-side-head{
    padding:14px 16px;background:linear-gradient(135deg,#f5f3ff,#ede9fe);
    border-bottom:1px solid #ddd6fe
}
.ship-side-head h4{margin:0;font-size:13px;font-weight:800;color:var(--sfp);display:flex;align-items:center;gap:6px}
.ship-side-body{padding:14px 16px}
.ship-side-info{font-size:11px;font-weight:600;color:#64748b;line-height:1.6;margin-bottom:12px}
.ship-side-rule{font-size:11px;font-weight:800;color:#475569;padding:6px 0;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:5px}
.ship-side-rule:last-child{border-bottom:none}
.ship-side-rule i{color:var(--sfp2);font-size:13px}

/* ── Footer formulaire ───────────────────────────────────────── */
.ship-form-foot{
    background:#fff;border:1px solid var(--sfborder);
    border-radius:16px;padding:18px 24px;
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    box-shadow:0 2px 12px rgba(15,23,42,.05)
}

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
            <h2><i class="ti ti-user-plus" style="font-size:20px;opacity:.85"></i> Nouveau compte expéditeur</h2>
            <p>Portail commercial · Compte activé immédiatement si statut Actif</p>
        </div>
        <div class="ship-top-actions">
            <a href="{{ route('commercial.shippers') }}" class="ship-btn">
                <i class="ti ti-arrow-left"></i> Retour
            </a>
            <button type="submit" form="form-create-shipper" class="ship-btn primary">
                <i class="ti ti-check"></i> Créer l'expéditeur
            </button>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('commercial.shippers.store') }}" id="form-create-shipper">
@csrf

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
                           value="{{ old('name') }}" placeholder="Sarra Ben Salem" required>
                    @error('name')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Adresse email <span class="req">*</span></label>
                    <input type="email" name="email" class="ship-input"
                           value="{{ old('email') }}" placeholder="sarra@boutique.tn" required>
                    @error('email')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Téléphone</label>
                    <input type="text" name="phone" class="ship-input"
                           value="{{ old('phone') }}" placeholder="22 111 222">
                    @error('phone')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Gouvernorat <span class="req">*</span></label>
                    <select name="city" class="ship-select" required>
                        <option value="">— Choisir —</option>
                        @foreach($cityOptions as $city)
                            <option value="{{ $city }}" {{ old('city') === $city ? 'selected' : '' }}>{{ $city }}</option>
                        @endforeach
                    </select>
                    @error('city')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group full">
                    <label>Adresse complète <span class="req">*</span></label>
                    <input type="text" name="address" class="ship-input"
                           value="{{ old('address') }}" placeholder="Rue, immeuble, quartier, ville...">
                    @error('address')<div class="ship-error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        {{-- Documents officiels --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-id-badge" style="color:var(--sfp2)"></i> Documents & Identification</h3>
                    <p>CIN, numéro TVA et RIB (optionnels)</p>
                </div>
            </div>

            <div class="ship-form-grid">
                <div class="ship-form-group">
                    <label>Carte d'identité nationale (CIN)</label>
                    <input type="text" name="cin" class="ship-input"
                           value="{{ old('cin') }}" placeholder="{{ str_repeat('0', \App\Services\Drivers\ShipperService::CIN_LENGTH) }}"
                           maxlength="{{ \App\Services\Drivers\ShipperService::CIN_LENGTH }}">
                    <div class="ship-hint">{{ \App\Services\Drivers\ShipperService::CIN_LENGTH }} chiffres exactement</div>
                    @error('cin')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Numéro de TVA (optionnel)</label>
                    <input type="text" name="vat_number" class="ship-input"
                           value="{{ old('vat_number') }}" placeholder="{{ str_repeat('0', \App\Services\Drivers\ShipperService::VAT_LENGTH) }}"
                           maxlength="{{ \App\Services\Drivers\ShipperService::VAT_LENGTH }}">
                    <div class="ship-hint">{{ \App\Services\Drivers\ShipperService::VAT_LENGTH }} chiffres exactement</div>
                    @error('vat_number')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Numéro RIB (optionnel)</label>
                    <input type="text" name="rib_number" class="ship-input"
                           value="{{ old('rib_number') }}" placeholder="{{ str_repeat('0', \App\Services\Drivers\ShipperService::RIB_LENGTH) }}"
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
                               value="{{ old('delivered_rate', '7') }}" min="0" step="0.001" required>
                        <span class="ship-suffix">DT</span>
                    </div>
                    <div class="ship-hint">Par colis livré</div>
                    @error('delivered_rate')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Frais retour (DT) <span class="req">*</span></label>
                    <div class="ship-input-wrap">
                        <input type="number" name="returned_rate" class="ship-input"
                               value="{{ old('returned_rate', '3') }}" min="0" step="0.001" required>
                        <span class="ship-suffix">DT</span>
                    </div>
                    <div class="ship-hint">Par colis retourné</div>
                    @error('returned_rate')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Retenue à la source (%) <span class="req">*</span></label>
                    <div class="ship-input-wrap">
                        <input type="number" name="tax_rate" class="ship-input"
                               value="{{ old('tax_rate', '19') }}" min="0" max="100" step="0.01" required>
                        <span class="ship-suffix">%</span>
                    </div>
                    <div class="ship-hint">Taux de TVA applicable</div>
                    @error('tax_rate')<div class="ship-error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        {{-- Paiement --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-cash-banknote" style="color:var(--sfp2)"></i> Mode & Fréquence de paiement</h3>
                    <p>Comment et quand l'expéditeur sera payé</p>
                </div>
            </div>

            <div style="margin-bottom:14px">
                <label style="font-size:11px;font-weight:800;color:#475569;display:block;margin-bottom:8px">Mode de paiement</label>
                <div class="ship-pay-grid">
                    @foreach(['virement'=>['Virement bancaire','Via RIB'],'especes'=>['Espèces','Paiement en main'],'cheque'=>['Chèque','Chèque bancaire']] as $val=>[$label,$sub])
                    <label class="ship-pay-opt">
                        <input type="radio" name="shipper_payment_type" value="{{ $val }}"
                               {{ old('shipper_payment_type', 'virement') === $val ? 'checked' : '' }}>
                        <div>
                            <strong>{{ $label }}</strong>
                            <span>{{ $sub }}</span>
                        </div>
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
                               {{ old('shipper_payment_frequency', 'weekly') === $val ? 'checked' : '' }}>
                        <div>
                            <strong>{{ $label }}</strong>
                            <span>{{ $sub }}</span>
                        </div>
                    </label>
                    @endforeach
                </div>
                @error('shipper_payment_frequency')<div class="ship-error" style="margin-top:4px">{{ $message }}</div>@enderror
            </div>
        </div>

        {{-- Sécurité --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-lock" style="color:var(--sfp2)"></i> Sécurité & Accès</h3>
                    <p>Mot de passe pour la connexion au portail expéditeur</p>
                </div>
                <span class="ship-pill"><i class="ti ti-star"></i> Obligatoire</span>
            </div>

            <div class="ship-form-grid">
                <div class="ship-form-group">
                    <label>Mot de passe <span class="req">*</span></label>
                    <input type="password" name="password" class="ship-input"
                           placeholder="Minimum 8 caractères" required>
                    @error('password')<div class="ship-error">{{ $message }}</div>@enderror
                </div>

                <div class="ship-form-group">
                    <label>Confirmer le mot de passe <span class="req">*</span></label>
                    <input type="password" name="password_confirmation" class="ship-input"
                           placeholder="Répéter le mot de passe" required>
                </div>
            </div>
        </div>

        {{-- Footer boutons --}}
        <div class="ship-form-foot">
            <a href="{{ route('commercial.shippers') }}" class="ship-btn" style="background:#f8fafc;color:#475569;border:1.5px solid #e2e8f0">
                <i class="ti ti-arrow-left" style="color:inherit"></i> Annuler
            </a>
            <button type="submit" class="ship-btn primary"
                    style="background:var(--sfp2);border:none;color:#fff;box-shadow:0 4px 14px rgba(79,70,229,.3)">
                <i class="ti ti-user-plus"></i> Créer le compte expéditeur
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
                <label class="ship-status-opt">
                    <input type="radio" name="status" value="active"
                           {{ old('status', 'active') === 'active' ? 'checked' : '' }}>
                    <strong><i class="ti ti-circle-check" style="color:#16a34a"></i> Actif</strong>
                    <span>Connexion immédiate possible</span>
                </label>
                <label class="ship-status-opt">
                    <input type="radio" name="status" value="pending"
                           {{ old('status') === 'pending' ? 'checked' : '' }}>
                    <strong><i class="ti ti-clock" style="color:#d97706"></i> En attente</strong>
                    <span>Doit être validé avant connexion</span>
                </label>
                <label class="ship-status-opt">
                    <input type="radio" name="status" value="inactive"
                           {{ old('status') === 'inactive' ? 'checked' : '' }}>
                    <strong><i class="ti ti-ban" style="color:#dc2626"></i> Inactif</strong>
                    <span>Compte désactivé</span>
                </label>
            </div>
            @error('status')<div class="ship-error" style="margin-top:8px">{{ $message }}</div>@enderror
        </div>

        {{-- Dépôts --}}
        <div class="ship-section">
            <div class="ship-head">
                <div>
                    <h3><i class="ti ti-building-warehouse" style="color:var(--sfp2)"></i> Dépôts attribués</h3>
                    <p>Attribution automatique selon le gouvernorat choisi</p>
                </div>
            </div>

            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:12px 14px;display:flex;gap:10px;align-items:flex-start;margin-bottom:12px">
                <i class="ti ti-sparkles" style="font-size:16px;color:#16a34a;flex-shrink:0;margin-top:1px"></i>
                <div>
                    <div style="font-size:12px;font-weight:800;color:#15803d;margin-bottom:3px">Affectation automatique</div>
                    <div style="font-size:11px;font-weight:600;color:#166534;line-height:1.5">
                        Le dépôt est assigné automatiquement selon le gouvernorat sélectionné. Vous pouvez modifier l'affectation après création depuis le profil de l'expéditeur.
                    </div>
                </div>
            </div>

            @if($availableDepots->count())
                <div class="ship-depot-list">
                    @foreach($availableDepots->take(5) as $depot)
                    <div class="ship-depot-item" style="cursor:default">
                        <i class="ti ti-building-warehouse" style="color:#94a3b8;font-size:15px;flex-shrink:0;margin-top:1px"></i>
                        <div style="min-width:0">
                            <div style="display:flex;align-items:center;flex-wrap:wrap;gap:4px">
                                <span class="ship-depot-name">{{ $depot->name }}</span>
                                <span class="ship-depot-code">{{ $depot->code }}</span>
                                @if($depot->is_default)
                                    <span style="font-size:10px;font-weight:800;color:#16a34a;background:#dcfce7;padding:1px 6px;border-radius:5px">Défaut</span>
                                @endif
                            </div>
                            <div class="ship-depot-meta">{{ $depot->location ?: 'Emplacement non défini' }}</div>
                        </div>
                    </div>
                    @endforeach
                    @if($availableDepots->count() > 5)
                        <div style="font-size:11px;font-weight:700;color:#94a3b8;text-align:center;padding:6px">
                            + {{ $availableDepots->count() - 5 }} dépôt(s) supplémentaire(s)
                        </div>
                    @endif
                </div>
            @else
                <p style="font-size:12px;color:#94a3b8;text-align:center;padding:16px 0;margin:0">
                    <i class="ti ti-info-circle"></i> Aucun dépôt actif disponible
                </p>
            @endif
        </div>

        {{-- Info résumé --}}
        <div class="ship-side-card">
            <div class="ship-side-head">
                <h4><i class="ti ti-info-circle"></i> À savoir</h4>
            </div>
            <div class="ship-side-body">
                <p class="ship-side-info">
                    Le compte est créé immédiatement. Si le statut est <strong>Actif</strong>,
                    l'expéditeur peut se connecter sans délai.
                </p>
                <div class="ship-side-rule"><i class="ti ti-check"></i> Dépôt assigné automatiquement selon la ville</div>
                <div class="ship-side-rule"><i class="ti ti-check"></i> Email vérifié automatiquement</div>
                <div class="ship-side-rule"><i class="ti ti-check"></i> Tarifs appliqués dès le 1er paiement</div>
                <div class="ship-side-rule"><i class="ti ti-check"></i> CIN / TVA / RIB optionnels à la création</div>
            </div>
        </div>

    </div>
</div>

</form>

@endsection
