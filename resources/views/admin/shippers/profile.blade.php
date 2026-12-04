@extends('layouts.admin')

@php
    $isCreate = $pageMode === 'create';
    $pageHeading = $isCreate ? 'Ajouter un expediteur' : 'Modifier l expediteur';
    $pageSubtitle = $isCreate
        ? 'Creation du compte expediteur avec controles stricts, documents obligatoires et depot automatique.'
        : 'Mise a jour du compte expediteur avec controles stricts et affectation depot automatique.';
    $formAction = $isCreate ? route('admin.shippers.store') : route('admin.shippers.update', $shipper);
    $selectedStatus = old('status', $shipper->status ?: 'active');
    $cinLength = \App\Services\Drivers\ShipperService::CIN_LENGTH;
    $vatLength = \App\Services\Drivers\ShipperService::VAT_LENGTH;
    $ribLength = \App\Services\Drivers\ShipperService::RIB_LENGTH;
    $matchedDepotsPayload = $availableDepots->map(fn ($depot) => [
        'id' => (int) $depot->id,
        'name' => $depot->name,
        'code' => $depot->code,
        'location' => $depot->location,
        'region' => $depot->region,
        'delivery_zone' => $depot->delivery_zone,
        'is_default' => (bool) $depot->is_default,
    ])->values();
@endphp

@section('title', $pageHeading)
@section('page-title', $pageHeading)
@section('page-subtitle', $pageSubtitle)

@section('content')
<style>
/* ── Wassili Design System — Formulaire expéditeur ──────────────── */
:root{--sfp:#2e2161;--sfp2:#4f46e5;--sfp3:#ede9fe;--sfborder:#e2e8f0;--sfmuted:#64748b}

.ship-form-page{display:grid;gap:16px;min-width:0}

/* Cards ────────────────────────────────────────────────────── */
.ship-section,.ship-side-card{
    background:#fff;border:1px solid var(--sfborder);
    border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05)
}
.ship-shell{
    background:linear-gradient(135deg,#2e2161,#4f46e5);
    border-radius:16px;padding:22px 24px;
    box-shadow:0 8px 24px rgba(46,33,97,.3);
    position:relative;overflow:hidden
}
.ship-shell::before{content:'';position:absolute;top:-50px;right:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06);pointer-events:none}

/* Header section ───────────────────────────────────────────── */
.ship-top{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;position:relative;z-index:1}
.ship-top h2{margin:0;color:#fff;font-size:22px;font-weight:900;letter-spacing:-.02em}
.ship-top p{margin:4px 0 0;color:rgba(255,255,255,.8);font-size:13px;font-weight:500;line-height:1.5}
.ship-top-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}

/* Boutons ──────────────────────────────────────────────────── */
.ship-btn{
    min-height:42px;border-radius:10px;padding:0 16px;
    background:rgba(255,255,255,.15);border:1.5px solid rgba(255,255,255,.3);
    color:#fff;text-decoration:none;font-size:13px;font-weight:800;
    display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;
    transition:all .15s
}
.ship-btn:hover{background:rgba(255,255,255,.25);border-color:rgba(255,255,255,.5)}
.ship-btn.primary{
    border:none;background:#fff;
    color:var(--sfp2);box-shadow:0 4px 14px rgba(0,0,0,.15)
}
.ship-btn.primary:hover{background:#f5f3ff;box-shadow:0 6px 20px rgba(0,0,0,.2);transform:translateY(-1px)}

/* Layout 2 colonnes ────────────────────────────────────────── */
.ship-layout{display:grid;grid-template-columns:minmax(0,1.2fr) 300px;gap:16px;align-items:start}
.ship-stack,.ship-side{display:grid;gap:16px}
.ship-section{padding:20px}

/* En-têtes de section ──────────────────────────────────────── */
.ship-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f1f5f9}
.ship-head h3{margin:0;color:#1e293b;font-size:15px;font-weight:800;display:flex;align-items:center;gap:7px}
.ship-head p{margin:4px 0 0;color:var(--sfmuted);font-size:12px;font-weight:500;line-height:1.5}
.ship-pill{display:inline-flex;align-items:center;gap:5px;min-height:28px;padding:0 12px;border-radius:9px;background:var(--sfp3);color:var(--sfp2);font-size:11px;font-weight:800}

/* Grille formulaire ────────────────────────────────────────── */
.ship-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.ship-field{display:grid;gap:6px;min-width:0}
.ship-field.full{grid-column:1/-1}

/* Labels + inputs ──────────────────────────────────────────── */
.ship-label{color:#374151;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
.ship-help{color:var(--sfmuted);font-size:11px;font-weight:600;line-height:1.45}
.ship-required{color:#dc2626}
.ship-input,.ship-select,.ship-textarea{
    width:100%;border:1.5px solid var(--sfborder);border-radius:10px;
    background:#f8fafc;padding:0 14px;color:#1e293b;font-size:14px;
    font-weight:600;outline:none;transition:border .15s,box-shadow .15s;box-sizing:border-box
}
.ship-input,.ship-select{min-height:44px}
.ship-textarea{min-height:90px;padding:10px 14px;resize:vertical}
.ship-input:focus,.ship-select:focus,.ship-textarea:focus{
    border-color:var(--sfp2);background:#fff;box-shadow:0 0 0 3px rgba(79,70,229,.1)
}
.ship-error{color:#dc2626;font-size:11px;font-weight:800}
.ship-error-summary{
    padding:14px 16px;border-radius:12px;border:1.5px solid #fecdd3;
    background:#fef2f2;color:#7f1d1d;font-size:13px;font-weight:700;line-height:1.6
}

/* Upload documents ─────────────────────────────────────────── */
.ship-doc-grid{display:grid;gap:12px}
.ship-doc-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.ship-upload{
    display:grid;gap:8px;padding:14px;border-radius:12px;
    border:1.5px dashed #c4b5fd;background:#faf8ff
}
.ship-upload input[type=file]{width:100%;font-size:12px;font-weight:600}
.ship-upload strong{color:#1e293b;font-size:13px;font-weight:800}
.ship-upload span{color:var(--sfmuted);font-size:11px;font-weight:600;line-height:1.45}

/* Chips ────────────────────────────────────────────────────── */
.ship-doc-links,.ship-depot-list,.ship-statuses{display:flex;flex-wrap:wrap;gap:6px}
.ship-chip{display:inline-flex;align-items:center;gap:5px;min-height:26px;padding:0 10px;border-radius:8px;border:1px solid transparent;font-size:11px;font-weight:800}
.ship-chip.ok{background:#f0fdf4;color:#16a34a;border-color:#bbf7d0}
.ship-chip.info{background:#eef2ff;color:#4338ca;border-color:#c7d2fe}
.ship-chip.warn{background:#fffbeb;color:#d97706;border-color:#fde68a}
.ship-chip.bad{background:#fef2f2;color:#dc2626;border-color:#fecaca}

/* Sidebar cards ────────────────────────────────────────────── */
.ship-side-card{padding:16px}
.ship-side-card>span{display:block;color:var(--sfmuted);font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.06em}
.ship-side-card>strong{display:block;margin-top:8px;color:#1e293b;font-size:18px;font-weight:900;line-height:1.3}
.ship-side-card>p{margin:6px 0 0;color:var(--sfmuted);font-size:12px;font-weight:600;line-height:1.5}
.ship-list{display:grid;gap:8px}
.ship-list-item{padding:12px;border-radius:12px;background:#f8fafc;border:1px solid #f1f5f9}
.ship-list-item strong{display:block;color:#1e293b;font-size:13px;font-weight:800}
.ship-list-item span{display:block;margin-top:3px;color:var(--sfmuted);font-size:11px;font-weight:600}
.ship-alert{padding:12px 14px;border-radius:12px;font-size:12px;font-weight:700;line-height:1.5}
.ship-alert.info{background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe}
.ship-alert.warn{background:#fffbeb;color:#d97706;border:1px solid #fde68a}

/* Tarification par gouvernorat ─────────────────────────────── */
.ship-rate-panels{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.ship-rate-panel{border:1.5px solid #f1f5f9;border-radius:14px;background:#f8fafc;overflow:hidden}
.ship-rate-panel-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 14px;border-bottom:1px solid #f1f5f9}
.ship-rate-panel-head strong{color:#1e293b;font-size:13px;font-weight:800}
.ship-rate-panel-head span{color:var(--sfmuted);font-size:11px;font-weight:600}
.ship-rate-wrap{max-height:300px;overflow:auto}
.ship-rate-table{width:100%;border-collapse:collapse}
.ship-rate-table th,.ship-rate-table td{padding:9px 12px;border-bottom:1px solid #f1f5f9;text-align:left}
.ship-rate-table th{background:#fff;color:var(--sfmuted);font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.06em;position:sticky;top:0}
.ship-rate-table td{font-size:13px;font-weight:700;color:#1e293b}
.ship-rate-table td:last-child{width:130px}
.ship-rate-input{
    width:100%;min-height:36px;border:1.5px solid var(--sfborder);border-radius:8px;
    background:#fff;padding:0 10px;color:#1e293b;font-size:13px;font-weight:700;outline:none
}
.ship-rate-input:focus{border-color:var(--sfp2);box-shadow:0 0 0 3px rgba(79,70,229,.1)}

/* Dépôts checklist ─────────────────────────────────────────── */
.shipper-check-list{display:grid;gap:8px}
.shipper-check-item{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border-radius:12px;border:1.5px solid #f1f5f9;background:#f8fafc;cursor:pointer;transition:border .12s}
.shipper-check-item:hover{border-color:var(--sfp3);background:#faf8ff}
.shipper-check-item input{margin-top:2px;accent-color:var(--sfp2);flex-shrink:0}
.shipper-check-body{min-width:0}
.shipper-check-top{display:flex;align-items:center;gap:8px}
.shipper-check-title{font-size:13px;font-weight:800;color:#1e293b}
.shipper-check-code{font-size:11px;font-weight:700;color:var(--sfmuted);background:#f1f5f9;padding:1px 7px;border-radius:5px}
.shipper-check-meta{margin-top:4px}
.shipper-check-label{font-size:11px;font-weight:700;color:#475569}
.shipper-check-location{font-size:10px;font-weight:600;color:var(--sfmuted)}

/* Sécurité section ─────────────────────────────────────────── */
.ship-small{font-size:12px;color:var(--sfmuted);font-weight:600}

/* Responsive ───────────────────────────────────────────────── */
@media(max-width:1080px){
    .ship-layout,.ship-rate-panels{grid-template-columns:1fr}
    .ship-grid,.ship-doc-row{grid-template-columns:1fr}
}
@media(max-width:600px){
    .ship-section{padding:14px}
    .ship-shell{padding:16px}
    .ship-top{flex-direction:column;align-items:flex-start}
    .ship-btn.primary{width:100%;justify-content:center}
}
</style>

<div class="ship-form-page">
    <section class="ship-shell">
        <div class="ship-top">
            <div>
                <h2>{{ $pageHeading }}</h2>
                <p>{{ $pageSubtitle }}</p>
            </div>

            <div class="ship-top-actions">
                <a href="{{ route('admin.shippers.index') }}" class="ship-btn">
                    <i class="ti ti-arrow-left"></i>
                    Retour
                </a>

                @if(!$isCreate && $shipper->exists)
                    <a href="{{ route('admin.shippers.show', $shipper) }}" class="ship-btn">
                        <i class="ti ti-eye"></i>
                        Dashboard
                    </a>
                @endif

                <button type="submit" form="shipperProfileForm" class="ship-btn primary">
                    <i class="ti ti-device-floppy"></i>
                    Enregistrer
                </button>
            </div>
        </div>
    </section>

    <div class="ship-layout">
        <form id="shipperProfileForm" method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="ship-stack">
            @csrf
            @unless($isCreate)
                @method('PUT')
            @endunless

            @if($errors->any())
                <div class="ship-error-summary">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <section class="ship-section">
                <div class="ship-head">
                    <div>
                        <h3>Compte expediteur</h3>
                        <p>Informations principales et statut du compte.</p>
                    </div>
                    <span class="ship-pill"><i class="ti ti-user-circle"></i>{{ $isCreate ? 'Nouveau' : 'Edition' }}</span>
                </div>

                <div class="ship-grid">
                    <div class="ship-field">
                        <label class="ship-label" for="name">Nom / raison sociale <span class="ship-required">*</span></label>
                        <input class="ship-input" id="name" name="name" value="{{ old('name', $shipper->name) }}" required>
                        @error('name')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="email">Email <span class="ship-required">*</span></label>
                        <input class="ship-input" type="email" id="email" name="email" value="{{ old('email', $shipper->email) }}" required>
                        @error('email')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="phone">Telephone</label>
                        <input class="ship-input" id="phone" name="phone" value="{{ old('phone', $shipper->phone) }}">
                        @error('phone')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="status">Statut <span class="ship-required">*</span></label>
                        <select class="ship-select" id="status" name="status" required>
                            @foreach($statusOptions as $option)
                                <option value="{{ $option['value'] }}" @selected($selectedStatus === $option['value'])>{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="shipper_payment_type">Type de paiement <span class="ship-required">*</span></label>
                        <select class="ship-select" id="shipper_payment_type" name="shipper_payment_type" required>
                            @foreach($paymentTypeOptions as $option)
                                <option value="{{ $option['value'] }}" @selected(old('shipper_payment_type', $shipper->shipper_payment_type ?? 'virement') === $option['value'])>{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        @error('shipper_payment_type')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="shipper_payment_frequency">Frequence de paiement <span class="ship-required">*</span></label>
                        <select class="ship-select" id="shipper_payment_frequency" name="shipper_payment_frequency" required>
                            @foreach($paymentFrequencyOptions as $option)
                                <option value="{{ $option['value'] }}" @selected(old('shipper_payment_frequency', $shipper->shipper_payment_frequency ?? 'weekly') === $option['value'])>{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        @error('shipper_payment_frequency')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="password">{{ $isCreate ? 'Mot de passe' : 'Nouveau mot de passe' }} <span class="ship-required">{{ $isCreate ? '*' : '' }}</span></label>
                        <input class="ship-input" type="password" id="password" name="password" {{ $isCreate ? 'required' : '' }}>
                        <div class="ship-help">{{ $isCreate ? 'Obligatoire a la creation.' : 'Laissez vide pour conserver le mot de passe actuel.' }}</div>
                        @error('password')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="password_confirmation">Confirmation mot de passe <span class="ship-required">{{ $isCreate ? '*' : '' }}</span></label>
                        <input class="ship-input" type="password" id="password_confirmation" name="password_confirmation" {{ $isCreate ? 'required' : '' }}>
                    </div>
                </div>
            </section>

            <section class="ship-section">
                <div class="ship-head">
                    <div>
                        <h3>Ville et depot auto</h3>
                        <p>Des qu une ville couverte par un depot est choisie, l expediteur est automatiquement rattache a ce depot.</p>
                    </div>
                </div>

                <div class="ship-grid">
                    <div class="ship-field full">
                        <label class="ship-label" for="address">Adresse <span class="ship-required">*</span></label>
                        <textarea class="ship-textarea" id="address" name="address" required>{{ old('address', $shipper->address) }}</textarea>
                        @error('address')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="city">Ville / gouvernorat <span class="ship-required">*</span></label>
                        <select class="ship-select" id="city" name="city" required data-shipper-city>
                            <option value="">Selectionner...</option>
                            @foreach($cityOptions as $city)
                                <option value="{{ $city }}" @selected(old('city', $shipper->city) === $city)>{{ $city }}</option>
                            @endforeach
                        </select>
                        @error('city')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="shipper_extra_fee">Frais supplementaire</label>
                        <input class="ship-input" id="shipper_extra_fee" name="shipper_extra_fee" type="number" step="0.01" min="0" value="{{ old('shipper_extra_fee', $shipper->shipper_extra_fee ?? 0) }}">
                        @error('shipper_extra_fee')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="ship-alert warn" style="margin-top:10px;">
                    Si la ville selectionnee figure dans les villes de livraison d un depot, ce depot sera automatiquement affecte a l expediteur.
                </div>

                <div class="ship-depot-list" style="margin-top:10px;" data-matching-depots>
                    @forelse($matchingDepots as $depot)
                        <span class="ship-chip info">{{ $depot->name }}@if($depot->code) ({{ $depot->code }}) @endif</span>
                    @empty
                        <span class="ship-chip bad">Aucun depot trouve pour cette ville.</span>
                    @endforelse
                </div>
            </section>

            <section class="ship-section">
                <div class="ship-head">
                    <div>
                        <h3>Numeros et justificatifs</h3>
                        <p>Chaque numero et son fichier sont alignes. Au moins une photo CIN ou une photo RIB est obligatoire.</p>
                    </div>
                    <span class="ship-pill"><i class="ti ti-shield-check"></i>Controle strict</span>
                </div>

                <div class="ship-alert info">
                    CIN: {{ $cinLength }} chiffres exacts. TVA: {{ $vatLength }} chiffres exacts. RIB: {{ $ribLength }} chiffres exacts.
                </div>

                <div class="ship-doc-grid" style="margin-top:10px;">
                    <div class="ship-doc-row">
                        <div class="ship-field">
                            <label class="ship-label" for="cin">Numero CIN</label>
                            <input
                                class="ship-input"
                                id="cin"
                                name="cin"
                                value="{{ old('cin', $shipper->cin) }}"
                                inputmode="numeric"
                                pattern="{{ '\d{' . $cinLength . '}' }}"
                                maxlength="{{ $cinLength }}"
                                placeholder="{{ str_repeat('0', $cinLength) }}"
                            >
                            @error('cin')<div class="ship-error">{{ $message }}</div>@enderror
                        </div>

                        <div class="ship-field">
                            <label class="ship-label" for="shipper_identity_document">Photo CIN</label>
                            <div class="ship-upload">
                                <strong>Fichier CIN</strong>
                                <input id="shipper_identity_document" type="file" name="shipper_identity_document" accept=".jpg,.jpeg,.png,.webp">
                                <span>Ajoutez la photo de la carte d identite.</span>
                            </div>
                            @error('shipper_identity_document')<div class="ship-error">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="ship-doc-row">
                        <div class="ship-field">
                            <label class="ship-label" for="vat_number">Numero TVA</label>
                            <input
                                class="ship-input"
                                id="vat_number"
                                name="vat_number"
                                value="{{ old('vat_number', $shipper->vat_number) }}"
                                inputmode="numeric"
                                pattern="{{ '\d{' . $vatLength . '}' }}"
                                maxlength="{{ $vatLength }}"
                                placeholder="{{ str_repeat('0', $vatLength) }}"
                            >
                            @error('vat_number')<div class="ship-error">{{ $message }}</div>@enderror
                        </div>

                        <div class="ship-field">
                            <label class="ship-label" for="shipper_vat_document">Photo TVA</label>
                            <div class="ship-upload">
                                <strong>Fichier TVA</strong>
                                <input id="shipper_vat_document" type="file" name="shipper_vat_document" accept=".jpg,.jpeg,.png,.webp">
                                <span>Le fichier TVA est lie au numero TVA.</span>
                            </div>
                            @error('shipper_vat_document')<div class="ship-error">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="ship-doc-row">
                        <div class="ship-field">
                            <label class="ship-label" for="rib_number">RIB bancaire</label>
                            <input
                                class="ship-input"
                                id="rib_number"
                                name="rib_number"
                                value="{{ old('rib_number', $shipper->rib_number) }}"
                                inputmode="numeric"
                                pattern="{{ '\d{' . $ribLength . '}' }}"
                                maxlength="{{ $ribLength }}"
                                placeholder="{{ str_repeat('0', $ribLength) }}"
                            >
                            @error('rib_number')<div class="ship-error">{{ $message }}</div>@enderror
                        </div>

                        <div class="ship-field">
                            <label class="ship-label" for="shipper_rib_document">Photo RIB</label>
                            <div class="ship-upload">
                                <strong>Fichier RIB</strong>
                                <input id="shipper_rib_document" type="file" name="shipper_rib_document" accept=".jpg,.jpeg,.png,.webp">
                                <span>Le compte peut etre valide avec photo CIN ou photo RIB, ou les deux.</span>
                            </div>
                            @error('shipper_rib_document')<div class="ship-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="ship-doc-links" style="margin-top:10px;">
                    @if(!empty($documentUrls['identity']))
                        <a href="{{ $documentUrls['identity'] }}" target="_blank" rel="noopener" class="ship-chip ok">Voir photo CIN</a>
                    @endif
                    @if(!empty($documentUrls['vat']))
                        <a href="{{ $documentUrls['vat'] }}" target="_blank" rel="noopener" class="ship-chip info">Voir photo TVA</a>
                    @endif
                    @if(!empty($documentUrls['rib']))
                        <a href="{{ $documentUrls['rib'] }}" target="_blank" rel="noopener" class="ship-chip warn">Voir photo RIB</a>
                    @endif
                </div>
            </section>

            <section class="ship-section">
                <div class="ship-head">
                    <div>
                        <h3>Tarification</h3>
                        <p>Le tarif global reste la base. Si un gouvernorat a son propre prix, il prend la priorite a la creation du pick up.</p>
                    </div>
                </div>

                <div class="ship-grid">
                    <div class="ship-field">
                        <label class="ship-label" for="delivered_rate">Tarif livraison global <span class="ship-required">*</span></label>
                        <input class="ship-input" id="delivered_rate" name="delivered_rate" type="number" step="0.01" min="0" value="{{ old('delivered_rate', $shipper->delivered_rate ?? 0) }}" required>
                        @error('delivered_rate')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="returned_rate">Tarif retour global <span class="ship-required">*</span></label>
                        <input class="ship-input" id="returned_rate" name="returned_rate" type="number" step="0.01" min="0" value="{{ old('returned_rate', $shipper->returned_rate ?? 0) }}" required>
                        @error('returned_rate')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ship-field">
                        <label class="ship-label" for="tax_rate">Retenue / TVA (%) <span class="ship-required">*</span></label>
                        <input class="ship-input" id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" value="{{ old('tax_rate', $shipper->tax_rate ?? 0) }}" required>
                        @error('tax_rate')<div class="ship-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="ship-rate-panels" style="margin-top:10px;">
                    <div class="ship-rate-panel">
                        <div class="ship-rate-panel-head">
                            <strong>Tarif livraison par gouvernorat</strong>
                            <span>Chaque ville peut avoir son propre prix</span>
                        </div>
                        <div class="ship-rate-wrap">
                            <table class="ship-rate-table">
                                <thead>
                                    <tr>
                                        <th>Gouvernorat</th>
                                        <th>Prix</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cityOptions as $city)
                                        <tr>
                                            <td>{{ $city }}</td>
                                            <td>
                                                <input
                                                    class="ship-rate-input"
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    name="governorate_delivery_rates[{{ $city }}]"
                                                    value="{{ old('governorate_delivery_rates.' . $city, $deliveryGovernorateRates[$city] ?? '') }}"
                                                    placeholder="Global"
                                                >
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="ship-rate-panel">
                        <div class="ship-rate-panel-head">
                            <strong>Tarif retour par gouvernorat</strong>
                            <span>Chaque ville peut avoir son propre prix</span>
                        </div>
                        <div class="ship-rate-wrap">
                            <table class="ship-rate-table">
                                <thead>
                                    <tr>
                                        <th>Gouvernorat</th>
                                        <th>Prix</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cityOptions as $city)
                                        <tr>
                                            <td>{{ $city }}</td>
                                            <td>
                                                <input
                                                    class="ship-rate-input"
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    name="governorate_return_rates[{{ $city }}]"
                                                    value="{{ old('governorate_return_rates.' . $city, $returnGovernorateRates[$city] ?? '') }}"
                                                    placeholder="Global"
                                                >
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </form>

        <aside class="ship-side">
            <div class="ship-side-card">
                <span>Statut courant</span>
                <strong>{{ $selectedStatus === 'active' ? 'Actif' : ($selectedStatus === 'suspended' ? 'Suspendu' : 'Inactif') }}</strong>
                <p>Le compte passe automatiquement en statut suspendu apres 60 jours sans activite expediteur.</p>
            </div>

            <div class="ship-side-card">
                <span>Derniere activite</span>
                <strong>{{ $shipper->last_shipper_activity_at?->format('d/m/Y H:i') ?: 'Aucune activite' }}</strong>
                <p>{{ $shipper->suspended_at ? 'Suspendu le ' . $shipper->suspended_at->format('d/m/Y H:i') : 'Compte non suspendu actuellement.' }}</p>
            </div>

            <div class="ship-side-card">
                <span>Depots calcules</span>
                <div class="ship-list" style="margin-top:10px;" data-matching-depots-side>
                    @forelse($matchingDepots as $depot)
                        <div class="ship-list-item">
                            <strong>{{ $depot->name }}@if($depot->code) ({{ $depot->code }}) @endif</strong>
                            <span>{{ $depot->location ?: ($depot->region ?: 'Zone non renseignee') }}</span>
                        </div>
                    @empty
                        <div class="ship-list-item">
                            <strong>Aucun depot</strong>
                            <span>Selectionnez une ville couverte pour affecter automatiquement un depot.</span>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="ship-side-card">
                <span>Pieces deja enregistrees</span>
                <div class="ship-statuses" style="margin-top:10px;">
                    <span class="ship-chip {{ !empty($documentUrls['identity']) ? 'ok' : 'warn' }}">CIN</span>
                    <span class="ship-chip {{ !empty($documentUrls['vat']) ? 'ok' : 'warn' }}">TVA</span>
                    <span class="ship-chip {{ !empty($documentUrls['rib']) ? 'ok' : 'warn' }}">RIB</span>
                </div>
                <p style="margin-top:10px;">Le backend controle vraiment la presence d au moins une preuve CIN ou RIB.</p>
            </div>
        </aside>
    </div>
</div>

<script>
(() => {
    const cityField = document.querySelector('[data-shipper-city]');
    const depotContainer = document.querySelector('[data-matching-depots]');
    const depotSideContainer = document.querySelector('[data-matching-depots-side]');
    const depots = @json($matchedDepotsPayload);

    const normalize = (value) => String(value || '').trim().toLowerCase();

    const splitZones = (value) => {
        if (Array.isArray(value)) {
            return value.map((item) => normalize(item)).filter(Boolean);
        }

        const raw = String(value || '').trim();
        if (!raw) {
            return [];
        }

        try {
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                return parsed.map((item) => normalize(item)).filter(Boolean);
            }
        } catch (error) {
        }

        return raw
            .split(/[\|,]/)
            .map((item) => normalize(item))
            .filter(Boolean);
    };

    const matchingDepots = (city) => {
        const target = normalize(city);
        if (!target) {
            return [];
        }

        const matched = depots.filter((depot) => {
            const zones = splitZones(depot.delivery_zone);
            return zones.includes(target)
                || normalize(depot.region) === target
                || normalize(depot.location) === target;
        });

        if (matched.length > 0) {
            return matched;
        }

        const defaultDepot = depots.find((depot) => depot.is_default);
        return defaultDepot ? [defaultDepot] : [];
    };

    const renderDepots = () => {
        if (!depotContainer || !depotSideContainer) {
            return;
        }

        const matched = matchingDepots(cityField?.value || '');

        depotContainer.innerHTML = matched.length
            ? matched.map((depot) => `<span class="ship-chip info">${depot.name}${depot.code ? ` (${depot.code})` : ''}</span>`).join('')
            : '<span class="ship-chip bad">Aucun depot trouve pour cette ville.</span>';

        depotSideContainer.innerHTML = matched.length
            ? matched.map((depot) => `
                <div class="ship-list-item">
                    <strong>${depot.name}${depot.code ? ` (${depot.code})` : ''}</strong>
                    <span>${depot.location || depot.region || 'Zone non renseignee'}</span>
                </div>
            `).join('')
            : `
                <div class="ship-list-item">
                    <strong>Aucun depot</strong>
                    <span>Selectionnez une ville couverte pour affecter automatiquement un depot.</span>
                </div>
            `;
    };

    cityField?.addEventListener('change', renderDepots);
    renderDepots();
})();
</script>
@endsection
