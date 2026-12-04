@extends(request()->routeIs('hr.*') ? 'layouts.hr' : (auth()->user()?->role === 'chef_stock' ? 'layouts.depot' : 'layouts.admin'))

@php
    $isCreate = $pageMode === 'create';

    $selectedDepotIds = collect(old(
        'depot_ids',
        $driver->depots->pluck('id')->map(fn ($id) => (int) $id)->all()
    ))->map(fn ($id) => (int) $id)->all();

    $pageHeading = $isCreate ? 'Ajouter un livreur' : 'Modifier le livreur';
@endphp

@section('title', $pageHeading)
@section('page-title', $pageHeading)
@section('page-subtitle', 'Créez un nouveau profil livreur relié à votre entreprise.')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');

:root{
    --izo-sidebar-width:210px;
    --izo-purple:#5b2de1;
    --izo-border:#e4e7ec;
    --izo-text:#101828;
    --izo-muted:#667085;
}

html,
body{
    overflow-x:hidden !important;
}

*,
*:before,
*:after{
    box-sizing:border-box;
}

/* Corrige le chevauchement avec le sidebar fixe du layout admin */
.izo-driver-create{
    position:relative;
    z-index:1;
    width:100%;
    max-width:100%;
    overflow-x:hidden;
    padding:0 16px 24px;
    margin:0 auto;
    font-family:'Inter','Segoe UI',sans-serif;
    color:var(--izo-text);
}



.izo-shell{
    width:100%;
    max-width:100%;
    overflow:hidden;
}

.izo-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    margin-bottom:14px;
    flex-wrap:wrap;
}

.izo-title{
    display:flex;
    align-items:center;
    gap:10px;
    min-width:0;
}

.izo-title-icon{
    width:36px;
    height:36px;
    flex-shrink:0;
    border-radius:12px;
    background:#f1edff;
    color:var(--izo-purple);
    display:grid;
    place-items:center;
    font-size:18px;
}

.izo-title h1{
    margin:0;
    font-size:22px;
    font-weight:900;
    letter-spacing:-.03em;
    color:var(--izo-text);
}

.izo-title p{
    margin:3px 0 0;
    color:var(--izo-muted);
    font-size:12px;
    font-weight:600;
}

.izo-save{
    height:42px;
    border:0;
    border-radius:12px;
    background:var(--izo-purple);
    color:#fff;
    padding:0 20px;
    font-weight:800;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    cursor:pointer;
    box-shadow:0 10px 22px rgba(91,45,225,.20);
    flex-shrink:0;
}

.izo-subbar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin-bottom:14px;
    flex-wrap:wrap;
}

.izo-leftnav{
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}

.izo-back{
    height:40px;
    border:1px solid var(--izo-border);
    background:#fff;
    border-radius:10px;
    padding:0 14px;
    color:var(--izo-text);
    text-decoration:none;
    font-weight:800;
    display:inline-flex;
    align-items:center;
    gap:8px;
}

.izo-breadcrumb{
    font-size:12px;
    color:var(--izo-muted);
    font-weight:700;
}

.izo-breadcrumb strong{
    color:var(--izo-text);
}

.izo-tabs{
    display:flex;
    gap:24px;
    border-bottom:1px solid #eef2f7;
    margin-bottom:14px;
    overflow-x:auto;
    overflow-y:hidden;
    white-space:nowrap;
    scrollbar-width:none;
    width:100%;
}

.izo-tabs::-webkit-scrollbar{
    display:none;
}

.izo-tab{
    height:46px;
    border:0;
    background:transparent;
    color:var(--izo-muted);
    font-weight:800;
    font-size:12px;
    white-space:nowrap;
    position:relative;
    cursor:pointer;
    flex-shrink:0;
}

.izo-tab.active{
    color:var(--izo-purple);
}

.izo-tab.active:after{
    content:"";
    position:absolute;
    left:0;
    right:0;
    bottom:-1px;
    height:3px;
    border-radius:999px;
    background:var(--izo-purple);
}

.izo-section{
    width:100%;
    max-width:100%;
    overflow:hidden;
    background:#fff;
    border:1px solid var(--izo-border);
    border-radius:16px;
    padding:18px;
    margin-bottom:14px;
    box-shadow:0 10px 24px rgba(15,23,42,.025);
}

.izo-section-title{
    display:flex;
    align-items:center;
    gap:10px;
    margin-bottom:16px;
}

.izo-num{
    width:30px;
    height:30px;
    border-radius:999px;
    background:#f1edff;
    color:var(--izo-purple);
    display:grid;
    place-items:center;
    font-weight:900;
    font-size:13px;
    flex-shrink:0;
}

.izo-section-title h3{
    font-size:16px;
    font-weight:900;
    margin:0;
    color:var(--izo-text);
}

.izo-grid,
.izo-grid-2,
.izo-grid-3{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:14px;
    width:100%;
}

.izo-field{
    display:grid;
    gap:6px;
    min-width:0;
    width:100%;
}

.izo-field.full{
    grid-column:1/-1;
}

.izo-label{
    font-size:11px;
    font-weight:800;
    color:#344054;
}

.izo-required{
    display:none;
    color:#f04438;
}

.izo-required--show{
    display:inline;
}

.izo-help{
    font-size:10px;
    font-weight:700;
    color:var(--izo-muted);
    line-height:1.5;
}

.izo-input,
.izo-select,
.izo-textarea{
    width:100%;
    max-width:100%;
    min-width:0;
    border:1px solid #dfe5ef;
    border-radius:10px;
    background:#fff;
    color:#111827;
    outline:0;
    font-size:12px;
    font-weight:600;
    font-family:inherit;
}

.izo-input,
.izo-select{
    height:42px;
    padding:0 12px;
}

.izo-textarea{
    min-height:72px;
    padding:12px;
    resize:vertical;
}

.izo-input:focus,
.izo-select:focus,
.izo-textarea:focus{
    border-color:var(--izo-purple);
    box-shadow:0 0 0 3px rgba(91,45,225,.10);
}

.izo-phone{
    display:grid;
    grid-template-columns:70px minmax(0,1fr);
    gap:8px;
    width:100%;
}

.izo-switch{
    display:inline-flex;
    align-items:center;
    gap:8px;
    min-height:42px;
    font-size:12px;
    font-weight:800;
    color:#344054;
    flex-wrap:wrap;
}

.izo-switch input{
    appearance:none;
    width:40px;
    height:22px;
    border-radius:999px;
    background:#cbd5e1;
    position:relative;
    cursor:pointer;
    flex-shrink:0;
}

.izo-switch input:before{
    content:"";
    position:absolute;
    width:16px;
    height:16px;
    left:3px;
    top:3px;
    border-radius:999px;
    background:#fff;
    transition:.2s;
}

.izo-switch input:checked{
    background:var(--izo-purple);
}

.izo-switch input:checked:before{
    transform:translateX(18px);
}

.izo-upload-box{
    width:100%;
    min-width:0;
    min-height:70px;
    border:1px dashed #cfc6ff;
    border-radius:12px;
    background:#fbfaff;
    display:grid;
    place-items:center;
    text-align:center;
    color:var(--izo-purple);
    font-size:11px;
    font-weight:900;
    padding:9px;
    cursor:pointer;
}

.izo-upload-box input{
    display:none;
}

.izo-upload-box span{
    display:block;
    color:var(--izo-muted);
    font-size:10px;
    margin-top:4px;
}

.izo-family-box{
    border:1px solid #eef2f7;
    border-radius:14px;
    padding:14px;
    background:#fff;
    width:100%;
    overflow:hidden;
}

.izo-family-box h4{
    margin:0 0 12px;
    font-size:12px;
    font-weight:900;
    color:var(--izo-text);
}

.izo-file-row{
    display:flex;
    align-items:center;
    gap:8px;
    border:1px solid #dfe5ef;
    border-radius:10px;
    padding:8px;
    background:#fff;
    width:100%;
    overflow:hidden;
}

.izo-file-row input{
    width:100%;
    min-width:0;
}

.izo-doc-grid{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:14px;
    width:100%;
}

.izo-doc-tile{
    display:grid;
    gap:6px;
    min-width:0;
}

.izo-doc-tile strong{
    font-size:11px;
    font-weight:900;
    color:#344054;
}

.izo-doc-tile input{
    width:100%;
    min-width:0;
    font-size:11px;
}

.izo-doc-empty{
    font-size:10px;
    color:var(--izo-muted);
    font-weight:700;
}

.izo-doc-footer{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin-top:14px;
    flex-wrap:wrap;
}

.izo-doc-status{
    font-size:11px;
    font-weight:800;
    color:var(--izo-muted);
}

.izo-doc-status strong{
    color:var(--izo-text);
}

.izo-doc-link{
    min-height:40px;
    min-width:240px;
    max-width:100%;
    border:1px solid #dfe5ef;
    border-radius:10px;
    color:var(--izo-purple);
    background:#fff;
    font-weight:900;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:0 16px;
    font-size:12px;
}

.izo-bottom{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin-bottom:18px;
    flex-wrap:wrap;
}

.izo-cancel{
    height:40px;
    border:1px solid #dfe5ef;
    background:#fff;
    border-radius:10px;
    padding:0 18px;
    color:var(--izo-text);
    font-weight:800;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
}

@media(max-width:1200px){
    .izo-grid,
    .izo-grid-2,
    .izo-grid-3,
    .izo-doc-grid{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

@media(max-width:991px){
    .izo-driver-create{
    position:relative;
    z-index:1;
    width:100%;
    max-width:1280px;
    overflow-x:hidden;
    padding:0 16px 24px;
    margin:0 auto;
    font-family:'Inter','Segoe UI',sans-serif;
    color:var(--izo-text);
}
}

@media(max-width:768px){
    .izo-top,
    .izo-subbar,
    .izo-leftnav,
    .izo-bottom{
        flex-direction:column;
        align-items:stretch;
    }

    .izo-grid,
    .izo-grid-2,
    .izo-grid-3,
    .izo-doc-grid{
        grid-template-columns:1fr;
    }

    .izo-save,
    .izo-back,
    .izo-cancel,
    .izo-doc-link{
        width:100%;
    }

    .izo-section{
        padding:14px;
    }
}
</style>

<div class="izo-driver-create">
    @if($errors->any())
        <div class="izo-section" style="border-color:#fecdd3;background:#fff7f8;color:#991b1b;font-weight:800">
            Merci de vérifier les champs obligatoires.
        </div>
    @endif

    <div class="izo-top">
        <div class="izo-title">
            <div class="izo-title-icon">
                <i class="ti ti-truck-delivery"></i>
            </div>
            <div>
                <h1>{{ $pageHeading }}</h1>
                <p>Créez un nouveau profil livreur relié à votre entreprise.</p>
            </div>
        </div>

        <button type="submit" form="driverCreateForm" class="izo-save">
            <i class="ti ti-device-floppy"></i>
            Enregistrer
        </button>
    </div>

    <div class="izo-subbar">
        <div class="izo-leftnav">
            <a href="{{ request()->routeIs('hr.*') ? route('hr.drivers.index') : route('admin.drivers.index') }}" class="izo-back">
                <i class="ti ti-arrow-left"></i>
                Retour
            </a>

            <div class="izo-breadcrumb">
                Livreurs /
                <strong>{{ $pageHeading }}</strong>
            </div>
        </div>
    </div>

    <form
        id="driverCreateForm"
        method="POST"
        action="{{ $isCreate
    ? (request()->routeIs('hr.*') ? route('hr.drivers.store') : route('admin.drivers.store'))
    : (request()->routeIs('hr.*') ? route('hr.drivers.update', $driver) : route('admin.drivers.update', $driver))
}}"
        enctype="multipart/form-data"
    >
        @csrf
        @unless($isCreate)
            @method('PUT')
        @endunless

        <input type="hidden" name="active_tab" value="general">

        <div class="izo-shell">
            <div class="izo-tabs">
                <button type="button" class="izo-tab active">Informations générales</button>
                <button type="button" class="izo-tab">Informations professionnelles</button>
                <button type="button" class="izo-tab">Véhicule</button>
                <button type="button" class="izo-tab">Documents</button>
                <button type="button" class="izo-tab">Compte & accès</button>
            </div>

            <section class="izo-section">
                <div class="izo-section-title">
                    <span class="izo-num">1.</span>
                    <h3>Informations personnelles</h3>
                </div>

                <div class="izo-grid">
                    <div class="izo-field">
                        <label class="izo-label">Nom complet <span class="izo-required izo-required--show">*</span></label>
                        <input class="izo-input" name="name" value="{{ old('name', $driver->name) }}" placeholder="Entrez le nom complet" required>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Sexe <span class="izo-required">*</span></label>
                        <select class="izo-select" name="gender">
                            <option value="">Sélectionner</option>
                            @foreach($genderOptions as $option)
                                <option value="{{ $option['value'] }}" @selected(old('gender', $driver->gender) === $option['value'])>
                                    {{ $option['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Date de naissance <span class="izo-required">*</span></label>
                        <input class="izo-input" type="date" name="date_of_birth" value="{{ old('date_of_birth', optional($driver->date_of_birth)->format('Y-m-d')) }}">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">CIN / Pièce d'identité <span class="izo-required">*</span></label>
                        <input class="izo-input" name="cin" value="{{ old('cin', $driver->cin) }}" placeholder="Entrez le CIN">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Nationalité <span class="izo-required">*</span></label>
                        <input class="izo-input" name="nationality" value="{{ old('nationality', $driver->nationality ?: 'Tunisienne') }}" placeholder="Sélectionner">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Situation familiale</label>
                        <select class="izo-select" name="family_status">
                            <option value="">Sélectionner</option>
                            @foreach($familyStatusOptions as $option)
                                <option value="{{ $option['value'] }}" @selected(old('family_status', $driver->family_status) === $option['value'])>
                                    {{ $option['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Nombre d'enfants</label>
                        <input class="izo-input" type="number" min="0" name="children_count" value="{{ old('children_count', $driver->children_count ?? 0) }}">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Adresse <span class="izo-required">*</span></label>
                        <input class="izo-input" name="address" value="{{ old('address', $driver->address) }}" placeholder="Entrez l'adresse complète">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Email <span class="izo-required izo-required--show">*</span></label>
                        <input class="izo-input" type="email" name="email" value="{{ old('email', $driver->email) }}" placeholder="exemple@email.com" required>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Téléphone <span class="izo-required">*</span></label>
                        <div class="izo-phone">
                            <select class="izo-select"><option>+216</option></select>
                            <input class="izo-input" name="phone" value="{{ old('phone', $driver->phone) }}" placeholder="98 765 432">
                        </div>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Deuxième téléphone</label>
                        <div class="izo-phone">
                            <select class="izo-select"><option>+216</option></select>
                            <input class="izo-input" name="secondary_phone" value="{{ old('secondary_phone', $driver->secondary_phone) }}" placeholder="98 765 432">
                        </div>
                    </div>
                </div>
            </section>

            <section class="izo-section">
                <div class="izo-section-title">
                    <span class="izo-num">2.</span>
                    <h3>Informations professionnelles</h3>
                </div>

                <div class="izo-grid">
                    <div class="izo-field">
                        <label class="izo-label">Statut du compte <span class="izo-required izo-required--show">*</span></label>
                        <select class="izo-select" name="status" required>
                            <option value="active" @selected(old('status', $driver->status) === 'active')>Actif</option>
                            <option value="inactive" @selected(old('status', $driver->status) === 'inactive')>Inactif</option>
                        </select>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Type de livreur <span class="izo-required izo-required--show">*</span></label>
                        <select class="izo-select" name="driver_type" required>
                            @foreach($driverTypeOptions as $option)
                                <option value="{{ $option['value'] }}" @selected(old('driver_type', $driver->driver_type) === $option['value'])>
                                    {{ $option['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Date d'embauche <span class="izo-required">*</span></label>
                        <input class="izo-input" type="date" name="activated_at" value="{{ old('activated_at', optional($driver->activated_at)->format('Y-m-d')) }}">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Dépôt / Agence <span class="izo-required">*</span></label>
                        <select class="izo-select" name="depot_ids[]">
                            <option value="">Sélectionner</option>
                            @foreach($availableDepots as $depot)
                                <option value="{{ $depot->id }}" @selected(in_array((int) $depot->id, $selectedDepotIds, true))>
                                    {{ $depot->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Manager / Responsable <span class="izo-required">*</span></label>
                        <input class="izo-input" name="manager_name" value="{{ old('manager_name', $driver->manager_name) }}" placeholder="Sélectionner">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Contrat <span class="izo-required">*</span></label>
                        <input class="izo-input" name="contract_type" value="{{ old('contract_type', $driver->contract_type) }}" placeholder="Sélectionner">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Forfaitaire</label>
                        <label class="izo-switch">
                            <input type="checkbox" name="is_flat_rate" value="1" @checked(old('is_flat_rate', $driver->is_flat_rate))>
                            Oui
                        </label>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Jeune entrepreneur</label>
                        <label class="izo-switch">
                            <input type="checkbox" name="is_young_entrepreneur" value="1" @checked(old('is_young_entrepreneur', $driver->is_young_entrepreneur))>
                            Non
                        </label>
                    </div>
                </div>
            </section>

            <section class="izo-section">
                <div class="izo-section-title">
                    <span class="izo-num">3.</span>
                    <h3>Informations véhicule</h3>
                </div>

                <div class="izo-grid">
                    <div class="izo-field">
                        <label class="izo-label">Type de véhicule <span class="izo-required">*</span></label>
                        <input class="izo-input" name="vehicle_type" value="{{ old('vehicle_type', $driver->vehicle_type) }}" placeholder="Sélectionner">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Marque <span class="izo-required">*</span></label>
                        <input class="izo-input" name="vehicle_brand" value="{{ old('vehicle_brand', $driver->vehicle_brand) }}" placeholder="Ex: Renault">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Modèle <span class="izo-required">*</span></label>
                        <input class="izo-input" name="vehicle_model" value="{{ old('vehicle_model', $driver->vehicle_model) }}" placeholder="Ex: Kangoo">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Immatriculation <span class="izo-required">*</span></label>
                        <input class="izo-input" name="vehicle_registration" value="{{ old('vehicle_registration', $driver->vehicle_registration) }}" placeholder="Ex: 123 تونس 4567">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Capacité (Kg) <span class="izo-required">*</span></label>
                        <input class="izo-input" name="vehicle_capacity" value="{{ old('vehicle_capacity', $driver->vehicle_capacity) }}" placeholder="Ex: 800">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Année <span class="izo-required">*</span></label>
                        <input class="izo-input" name="vehicle_year" value="{{ old('vehicle_year', $driver->vehicle_year) }}" placeholder="Ex: 2022">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Couleur</label>
                        <input class="izo-input" name="vehicle_color" value="{{ old('vehicle_color', $driver->vehicle_color) }}" placeholder="Ex: Blanc">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Photo du véhicule</label>
                        <label class="izo-upload-box">
                            <input type="file" name="vehicle_photo" accept="image/*">
                            <i class="ti ti-upload"></i>
                            Ajouter une photo du véhicule
                            <span>PNG, JPG (max. 2MB)</span>
                        </label>
                    </div>
                </div>
            </section>

            <section class="izo-section">
                <div class="izo-section-title">
                    <span class="izo-num">4.</span>
                    <h3>Informations bancaires</h3>
                </div>

                <div class="izo-grid izo-grid-3">
                    <div class="izo-field">
                        <label class="izo-label">Banque</label>
                        <input class="izo-input" name="bank_name" value="{{ old('bank_name', $driver->bank_name) }}" placeholder="Nom de la banque">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">RIB <span class="izo-required">*</span></label>
                        <input class="izo-input" name="rib_number" value="{{ old('rib_number', $driver->rib_number) }}" placeholder="20 chiffres">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Compte bancaire (20 chiffres) <span class="izo-required">*</span></label>
                        <input class="izo-input" name="bank_account_number" value="{{ old('bank_account_number', $driver->bank_account_number) }}" placeholder="20 chiffres">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Salaire net (DT) <span class="izo-required">*</span></label>
                        <input class="izo-input" name="net_salary" value="{{ old('net_salary', $driver->net_salary) }}" placeholder="0,000">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Taux de base (DT) <span class="izo-required">*</span></label>
                        <input class="izo-input" name="delivered_rate" value="{{ old('delivered_rate', $driver->delivered_rate) }}" placeholder="0,000">
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">Note moyenne / 5</label>
                        <input class="izo-input" name="average_rating" value="{{ old('average_rating', $driver->average_rating) }}" placeholder="0,0">
                    </div>

                    <div class="izo-field full">
                        <label class="izo-label">Document RIB</label>
                        <div class="izo-file-row">
                            <input type="file" name="rib_document_file" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        </div>
                    </div>
                </div>
            </section>

            <section class="izo-section">
                <div class="izo-section-title">
                    <span class="izo-num">5.</span>
                    <h3>Informations familiales & contact d'urgence</h3>
                </div>

                <div class="izo-grid izo-grid-2">
                    <div class="izo-family-box">
                        <h4>Informations familiales</h4>

                        <div class="izo-grid izo-grid-2">
                            <div class="izo-field">
                                <label class="izo-label">Situation familiale</label>
                                <select class="izo-select" name="family_status">
                                    <option value="">Sélectionner</option>
                                    @foreach($familyStatusOptions as $option)
                                        <option value="{{ $option['value'] }}" @selected(old('family_status', $driver->family_status) === $option['value'])>
                                            {{ $option['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="izo-field">
                                <label class="izo-label">Nombre d'enfants</label>
                                <input class="izo-input" name="children_count" value="{{ old('children_count', $driver->children_count ?? 0) }}">
                            </div>

                            <div class="izo-field full">
                                <label style="font-size:13px;font-weight:700;color:#344054">
                                    <input type="checkbox" name="is_head_of_family" value="1" @checked(old('is_head_of_family', $driver->is_head_of_family))>
                                    Chef de famille
                                </label>
                            </div>

                            <div class="izo-field full">
                                <label class="izo-label">Extrait naissance</label>
                                <div class="izo-file-row">
                                    <input type="file" name="birth_certificate_file" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="izo-family-box">
                        <h4>Contact d'urgence</h4>

                        <div class="izo-grid izo-grid-2">
                            <div class="izo-field">
                                <label class="izo-label">Nom complet <span class="izo-required">*</span></label>
                                <input class="izo-input" name="emergency_contact_name" value="{{ old('emergency_contact_name', $driver->emergency_contact_name) }}" placeholder="Nom de la personne">
                            </div>

                            <div class="izo-field">
                                <label class="izo-label">Lien avec le livreur <span class="izo-required">*</span></label>
                                <input class="izo-input" name="emergency_contact_relationship" value="{{ old('emergency_contact_relationship', $driver->emergency_contact_relationship) }}" placeholder="Sélectionner">
                            </div>

                            <div class="izo-field">
                                <label class="izo-label">Téléphone <span class="izo-required">*</span></label>
                                <div class="izo-phone">
                                    <select class="izo-select"><option>+216</option></select>
                                    <input class="izo-input" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $driver->emergency_contact_phone) }}" placeholder="98 765 432">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="izo-section">
                <div class="izo-section-title">
                    <span class="izo-num">6.</span>
                    <h3>Informations documents</h3>
                </div>

                <div class="izo-doc-grid">
                    <div class="izo-doc-tile">
                        <strong>Photo</strong>
                        <input type="file" name="profile_photo" accept="image/*">
                        <span class="izo-doc-empty">Aucun fichier</span>
                    </div>

                    @foreach($documentDefinitions as $type => $definition)
                        <div class="izo-doc-tile">
                            <strong>{{ $definition['label'] }}</strong>
                            <input type="file" name="{{ $definition['input'] }}" accept=".pdf,.jpg,.jpeg,.png,.webp">
                            <span class="izo-doc-empty">Aucun fichier</span>
                        </div>
                    @endforeach
                </div>

                <div class="izo-doc-footer">
                    <div class="izo-doc-status">
                        Statut documents<br>
                        <strong>0/{{ count($documentDefinitions) + 1 }} documents téléchargés</strong>
                    </div>

                    <a href="#" class="izo-doc-link">
                        <i class="ti ti-file-search"></i>
                        Voir les documents intégrés
                    </a>
                </div>
            </section>

            <section class="izo-section">
                <div class="izo-section-title">
                    <span class="izo-num">7.</span>
                    <h3>Compte & accès</h3>
                </div>

                <div class="izo-grid izo-grid-3">
                    <div class="izo-field">
                        <label class="izo-label">Type de compte <span class="izo-required izo-required--show">*</span></label>
                        <select class="izo-select" name="role" required>
                            @foreach($driverRoleOptions as $option)
                                <option value="{{ $option['value'] }}" @selected(old('role', $driver->role) === $option['value'])>
                                    {{ $option['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <span class="izo-help">Seuls le type de compte et les acces de connexion restent obligatoires ici.</span>
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">
                            Mot de passe
                            @if($isCreate)
                                <span class="izo-required izo-required--show">*</span>
                            @endif
                        </label>
                        <input
                            class="izo-input"
                            type="password"
                            name="password"
                            placeholder="{{ $isCreate ? 'Definir un mot de passe' : 'Laisser vide pour conserver le mot de passe actuel' }}"
                            @if($isCreate) required @endif
                        >
                    </div>

                    <div class="izo-field">
                        <label class="izo-label">
                            Confirmation mot de passe
                            @if($isCreate)
                                <span class="izo-required izo-required--show">*</span>
                            @endif
                        </label>
                        <input
                            class="izo-input"
                            type="password"
                            name="password_confirmation"
                            placeholder="Confirmer le mot de passe"
                            @if($isCreate) required @endif
                        >
                    </div>
                </div>
            </section>

            <section class="izo-section">
                <div class="izo-section-title">
                    <span class="izo-num">8.</span>
                    <h3>Notes</h3>
                </div>

                <div class="izo-field">
                    <label class="izo-label">Notes internes (optionnel)</label>
                    <textarea class="izo-textarea" name="notes" placeholder="Écrire une note sur ce livreur...">{{ old('notes', $driver->notes) }}</textarea>
                </div>
            </section>

            <div class="izo-bottom">
                <a href="{{ request()->routeIs('hr.*') ? route('hr.drivers.index') : route('admin.drivers.index') }}" class="izo-cancel">Annuler</a>

                <button type="submit" class="izo-save">
                    <i class="ti ti-device-floppy"></i>
                    Enregistrer
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
