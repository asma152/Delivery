@extends('layouts.admin')

@php
    $isCreate = $pageMode === 'create';
    $isShow = $pageMode === 'show';
    $pageHeading = $isCreate ? 'Ajouter un depot' : ($isShow ? 'Detail du depot' : 'Modifier le depot');
    $pageSubtitle = $isCreate
        ? 'Creez un nouveau depot pour votre reseau logistique.'
        : 'Consultez et mettez a jour la fiche complete du depot.';
    $selectedDays = collect(old('opening_days', $depot->opening_days ?? ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven']))->map(fn ($day) => trim((string) $day))->filter()->values()->all();
    $selectedZonesSource = old('delivery_zone', $depot->delivery_zone);
    $selectedZones = collect(
        is_array($selectedZonesSource)
            ? $selectedZonesSource
            : (preg_split('/\s*\|\s*|\s*,\s*/', (string) $selectedZonesSource) ?: [])
    )->map(fn ($zone) => trim((string) $zone))->filter()->unique()->values()->all();
    $currentImages = $depot->images ?? collect();
    $coverImage = $currentImages->firstWhere('is_cover', true) ?? $currentImages->first();
    $coverSelection = old('cover_image_selection', $coverImage ? 'existing:' . $coverImage->id : null);
    $mainImage = $coverImage?->url() ?: ($depot->cover_image_url ?? asset('images/depot-placeholder.svg'));
    $gallerySlots = max(4 - $currentImages->count(), 0);
    $alertRoutingHint = (string) (auth()->user()?->role ?? '') === 'chef_stock'
        ? 'Cette alerte sera envoyee directement a l administration.'
        : 'Cette alerte sera envoyee directement au responsable actif de ce depot.';
    $responsibleRoleLabel = static fn (?string $role): string => match ((string) $role) {
        'chef_stock' => 'Responsable depot',
        'agent_stock' => 'Agent stock',
        default => ucfirst(str_replace('_', ' ', (string) $role)),
    };
@endphp

@section('title', $pageHeading)
@section('page-title', $pageHeading)
@section('page-subtitle', $pageSubtitle)

@section('content')
<style>
.depot-form-page{display:grid;gap:16px;min-width:0}
.depot-form-top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:18px 20px;border-radius:26px;background:radial-gradient(circle at top left,rgba(116,76,255,.18),transparent 34%),linear-gradient(180deg,#ffffff 0%,#fbfbff 100%);border:1px solid rgba(221,228,238,.9);box-shadow:0 24px 48px rgba(15,23,42,.06)}
.depot-form-top-left{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.depot-back-link{min-height:39px;padding:0 12px;border-radius:12px;border:1px solid #e5e7eb;background:#fff;color:#0f172a;text-decoration:none;font-size:11.5px;font-weight:800;display:inline-flex;align-items:center;gap:8px}
.depot-title-wrap strong{display:block;font-size:22px;font-weight:950;color:#101828;letter-spacing:-.04em}
.depot-title-wrap span{display:block;margin-top:5px;font-size:11px;font-weight:700;color:#667085}
.depot-form-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.depot-btn{min-height:40px;padding:0 16px;border-radius:13px;border:1px solid #dbe4ef;background:#fff;color:#0f172a;font-size:11.5px;font-weight:800;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.depot-btn.primary{border-color:transparent;background:linear-gradient(135deg,#2f1f64,#6b42ff);color:#fff;box-shadow:0 16px 30px rgba(46,33,97,.16)}
.depot-steps{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;padding:2px 4px}
.depot-step{display:flex;align-items:center;gap:10px;color:#667085;text-decoration:none;font-size:10.8px;font-weight:800;background:#fff;border:1px solid rgba(221,228,238,.92);border-radius:16px;padding:10px 12px;box-shadow:0 14px 30px rgba(15,23,42,.04)}
.depot-step-badge{width:24px;height:24px;border-radius:999px;display:grid;place-items:center;background:#eef2ff;color:#5b34d6;font-size:10px;font-weight:900;flex-shrink:0}
.depot-step.active{color:#101828}
.depot-step.active .depot-step-badge{background:#5b34d6;color:#fff}
.depot-form-layout{display:grid;grid-template-columns:minmax(0,1fr) 310px;gap:14px;align-items:start}
.depot-main{display:grid;gap:14px}
.depot-card,.depot-side-card{background:#fff;border:1px solid rgba(221,228,238,.94);border-radius:24px;box-shadow:0 18px 40px rgba(15,23,42,.045)}
.depot-card{padding:17px}
.depot-card h3,.depot-side-card h3{font-size:14px;font-weight:950;color:#101828;margin-bottom:14px}
.depot-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.depot-grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}
.depot-grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}
.depot-field{display:grid;gap:6px}
.depot-field.full{grid-column:1 / -1}
.depot-field label{font-size:10px;font-weight:800;color:#344054}
.depot-subtitle{margin:2px 0 2px;font-size:11px;font-weight:900;color:#2f3b52}
.depot-divider{height:1px;background:#edf2f7;margin:2px 0}
.depot-input,.depot-select,.depot-textarea{width:100%;border:1px solid #dbe4ef;border-radius:13px;background:#fff;color:#101828;font-size:11.5px;font-weight:700;outline:0}
.depot-input,.depot-select{min-height:40px;padding:0 12px}
.depot-textarea{min-height:84px;padding:10px 12px;resize:vertical}
.depot-input:focus,.depot-select:focus,.depot-textarea:focus{border-color:#5b34d6;box-shadow:0 0 0 4px rgba(91,52,214,.1)}
.depot-hint{font-size:9.7px;font-weight:700;color:#98a2b3}
.depot-zone-picker{display:grid;gap:10px;padding:12px;border:1px solid #e5e7eb;border-radius:16px;background:#fcfcff}
.depot-zone-search{position:relative}
.depot-zone-search i{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:14px;color:#98a2b3}
.depot-zone-search input{padding-left:34px}
.depot-zone-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;max-height:252px;overflow:auto;padding-right:4px}
.depot-zone-option{display:flex;align-items:center;gap:8px;padding:9px 10px;border-radius:12px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;min-width:0}
.depot-zone-option input{flex-shrink:0}
.depot-zone-option span{font-size:10.4px;font-weight:800;color:#344054;line-height:1.35;white-space:normal;overflow:visible;text-overflow:clip}
.depot-zone-option.is-hidden{display:none}
.depot-zone-count{font-size:10px;font-weight:800;color:#667085}
.depot-days{display:flex;flex-wrap:wrap;gap:8px}
.depot-day{position:relative}
.depot-day input{position:absolute;opacity:0;inset:0}
.depot-day span{display:inline-flex;align-items:center;justify-content:center;min-height:30px;padding:0 12px;border-radius:999px;background:#f5f3ff;border:1px solid transparent;color:#5b34d6;font-size:9.8px;font-weight:900}
.depot-day input:checked + span{background:#5b34d6;color:#fff;box-shadow:0 10px 20px rgba(91,52,214,.18)}
.depot-toggle-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.depot-toggle{display:flex;align-items:flex-start;gap:10px;min-height:64px;padding:12px;border:1px solid #e5e7eb;border-radius:16px;background:#fcfcff}
.depot-toggle input{margin-top:2px}
.depot-toggle strong{display:block;font-size:11.4px;font-weight:900;color:#101828}
.depot-toggle span{display:block;margin-top:4px;font-size:9.8px;font-weight:700;color:#667085;line-height:1.45}
.depot-side{display:grid;gap:14px}
.depot-side-card{padding:16px}
.depot-side-card p{margin-top:4px;font-size:10.6px;font-weight:700;color:#667085}
.depot-gallery-main{position:relative;display:grid;place-items:center;min-height:188px;border-radius:20px;border:1px solid #dbe4ef;background:linear-gradient(180deg,#f7f7ff 0%,#eef3ff 100%);overflow:hidden}
.depot-gallery-main img{width:100%;height:188px;object-fit:cover;display:block}
.depot-gallery-overlay{position:absolute;left:10px;right:10px;bottom:10px;padding:10px 12px;border-radius:14px;background:rgba(255,255,255,.92);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:space-between;gap:12px}
.depot-gallery-overlay strong{display:block;font-size:11px;font-weight:900;color:#101828}
.depot-gallery-overlay span{display:block;margin-top:3px;font-size:9.8px;font-weight:700;color:#667085}
.depot-upload-label{position:relative;display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:0 12px;border-radius:12px;background:#f3efff;color:#4f2edb;font-size:10.8px;font-weight:900;cursor:pointer}
.depot-upload-input{position:absolute;inset:0;opacity:0;cursor:pointer}
.depot-thumb-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:12px}
.depot-thumb-card{position:relative;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;background:#fff;min-height:64px}
.depot-thumb-card img{width:100%;height:64px;object-fit:cover;display:block}
.depot-thumb-meta{position:absolute;left:6px;right:6px;bottom:6px;display:flex;align-items:flex-end;justify-content:space-between;gap:6px}
.depot-thumb-badge{display:inline-flex;align-items:center;min-height:18px;padding:0 6px;border-radius:999px;background:#5b34d6;color:#fff;font-size:8px;font-weight:900}
.depot-thumb-actions{display:flex;align-items:center;gap:6px}
.depot-thumb-cover{display:inline-flex;align-items:center;gap:5px;min-height:22px;padding:0 7px;border-radius:999px;background:rgba(255,255,255,.96);border:1px solid #dbe4ef;color:#344054;font-size:8.2px;font-weight:900}
.depot-thumb-cover input{margin:0}
.depot-thumb-remove{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:999px;background:rgba(255,255,255,.96);border:1px solid #dbe4ef}
.depot-thumb-remove input{width:12px;height:12px}
.depot-thumb-empty{display:grid;place-items:center;height:64px;color:#98a2b3;font-size:20px;background:#fbfcff}
.depot-gallery-count{margin-top:8px;font-size:10px;font-weight:800;color:#667085}
.depot-alert-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.depot-alert-stat{padding:10px;border-radius:14px;background:#fbfcff;border:1px solid #edf2f7}
.depot-alert-stat strong{display:block;font-size:18px;font-weight:950;color:#101828}
.depot-alert-stat span{display:block;margin-top:4px;font-size:9.6px;font-weight:800;color:#667085}
.depot-alert-form{display:grid;gap:9px;margin-top:12px}
.depot-alert-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
.depot-alert-submit{min-height:40px;border:0;border-radius:13px;background:linear-gradient(135deg,#2f1f64,#6b42ff);color:#fff;font-size:11.2px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 14px 28px rgba(46,33,97,.14)}
.depot-alert-list{display:grid;gap:10px;margin-top:12px}
.depot-alert-item{padding:12px;border-radius:18px;border:1px solid #edf2f7;background:#fbfdff;display:grid;gap:8px}
.depot-alert-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.depot-alert-copy strong{display:block;font-size:11.2px;font-weight:900;color:#101828}
.depot-alert-copy span{display:block;margin-top:4px;font-size:9.8px;font-weight:700;color:#667085;line-height:1.5}
.depot-alert-badges{display:flex;flex-wrap:wrap;gap:6px}
.depot-badge{display:inline-flex;align-items:center;min-height:22px;padding:0 8px;border-radius:999px;font-size:9.4px;font-weight:900}
.depot-badge.priority-low{background:#eef4ff;color:#2563eb}
.depot-badge.priority-normal{background:#ecfdf3;color:#16a34a}
.depot-badge.priority-high{background:#fff7ed;color:#ea580c}
.depot-badge.priority-critical{background:#fff1f2;color:#e11d48}
.depot-badge.status-active{background:#ede9fe;color:#5b34d6}
.depot-badge.status-read{background:#eff6ff;color:#2563eb}
.depot-badge.status-resolved{background:#f3f4f6;color:#475467}
.depot-alert-meta{display:flex;flex-wrap:wrap;gap:10px;font-size:9.8px;font-weight:800;color:#667085}
.depot-alert-actions{display:flex;gap:8px;flex-wrap:wrap}
.depot-alert-action{min-height:32px;padding:0 11px;border-radius:11px;border:1px solid #dbe4ef;background:#fff;color:#475467;font-size:10px;font-weight:900;display:inline-flex;align-items:center;gap:6px}
.depot-info-card{margin-top:12px;padding:12px;border-radius:14px;background:#eef4ff;border:1px solid #dbe7ff}
.depot-info-card strong{display:block;font-size:10.6px;font-weight:900;color:#2563eb}
.depot-info-card span{display:block;margin-top:4px;font-size:9.8px;font-weight:800;color:#667085;line-height:1.45}
.depot-empty{padding:16px;text-align:center;border:1px dashed #dbe4ef;border-radius:16px;background:#fcfcff;color:#667085;font-size:10.8px;font-weight:800}
.depot-form-bottom{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}
.depot-readonly .depot-input,.depot-readonly .depot-select,.depot-readonly .depot-textarea{background:#f8fafc}
@media(max-width:1220px){.depot-form-layout{grid-template-columns:1fr}.depot-steps{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:760px){.depot-grid,.depot-grid-2,.depot-grid-3,.depot-toggle-grid,.depot-steps,.depot-alert-form-grid,.depot-alert-stats,.depot-zone-grid{grid-template-columns:1fr}.depot-form-actions,.depot-btn,.depot-alert-submit{width:100%;justify-content:center}.depot-thumb-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>

<div class="depot-form-page {{ $isShow ? 'depot-readonly' : '' }}">
    <div class="depot-form-top">
        <div class="depot-form-top-left">
            <a href="{{ route('admin.depots.index') }}" class="depot-back-link">
                <i class="ti ti-arrow-left"></i>
                Retour
            </a>

            <div class="depot-title-wrap">
                <strong>{{ $pageHeading }}</strong>
                <span>{{ $pageSubtitle }}</span>
            </div>
        </div>

        <div class="depot-form-actions">
            @if(!$isCreate && $isShow)
                <a href="{{ route('admin.depots.edit', $depot) }}" class="depot-btn">
                    <i class="ti ti-edit"></i>
                    Modifier
                </a>
            @endif

            @if(!$isShow)
                <button type="submit" form="depotProfileForm" class="depot-btn primary">
                    <i class="ti ti-device-floppy"></i>
                    Enregistrer
                </button>
            @endif
        </div>
    </div>

    <div class="depot-steps">
        <a href="#section-general" class="depot-step active"><span class="depot-step-badge">1</span><span>Informations generales</span></a>
        <a href="#section-location" class="depot-step"><span class="depot-step-badge">2</span><span>Localisation</span></a>
        <a href="#section-config" class="depot-step"><span class="depot-step-badge">3</span><span>Configuration</span></a>
        <a href="#section-assign" class="depot-step"><span class="depot-step-badge">4</span><span>Assignations</span></a>
        <a href="#section-gallery" class="depot-step"><span class="depot-step-badge">5</span><span>Galerie</span></a>
    </div>

    <form
        id="depotProfileForm"
        method="POST"
        action="{{ $isCreate ? route('admin.depots.store') : route('admin.depots.update', $depot) }}"
        enctype="multipart/form-data"
    >
        @csrf
        @unless($isCreate)
            @method('PUT')
        @endunless

        <div class="depot-form-layout">
            <div class="depot-main">
                <section class="depot-card" id="section-general">
                    <h3>Informations generales</h3>

                    <div class="depot-grid">
                        <div class="depot-field">
                            <label>Nom du depot *</label>
                            <input type="text" name="name" class="depot-input" value="{{ old('name', $depot->name) }}" required @disabled($isShow)>
                        </div>

                        <div class="depot-field">
                            <label>Code du depot</label>
                            <input type="text" name="code" class="depot-input" value="{{ old('code', $depot->code) }}" placeholder="Ex: DEP001" @disabled($isShow)>
                            <span class="depot-hint">Code unique d'identification</span>
                        </div>

                        <div class="depot-field">
                            <label>Region *</label>
                            <select name="region" class="depot-select" @disabled($isShow)>
                                <option value="">Selectionner une region</option>
                                @foreach($regionOptions as $regionOption)
                                    <option value="{{ $regionOption }}" @selected(old('region', $depot->region) === $regionOption)>{{ $regionOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="depot-field">
                            <label>Telephone</label>
                            <input type="text" name="phone" class="depot-input" value="{{ old('phone', $depot->phone) }}" placeholder="Ex: 71 123 456" @disabled($isShow)>
                        </div>

                        <div class="depot-field">
                            <label>Email</label>
                            <input type="email" name="email" class="depot-input" value="{{ old('email', $depot->email) }}" placeholder="Ex: depot@izo.tn" @disabled($isShow)>
                        </div>

                        <div class="depot-field">
                            <label>Capacite (m&sup2;) *</label>
                            <input type="text" name="capacity_sqm" class="depot-input" value="{{ old('capacity_sqm', $depot->capacity_sqm) }}" placeholder="Ex: 2500" @disabled($isShow)>
                        </div>

                        <div class="depot-field">
                            <label>Statut *</label>
                            <select name="status" class="depot-select" @disabled($isShow)>
                                <option value="active" @selected(old('status', $depot->status ?: 'active') === 'active')>Actif</option>
                                <option value="inactive" @selected(old('status', $depot->status) === 'inactive')>Inactif</option>
                            </select>
                        </div>

                        <div class="depot-field full">
                            <div class="depot-divider"></div>
                        </div>

                        <div class="depot-field full">
                            <div class="depot-subtitle">Responsable du depot</div>
                        </div>

                        <div class="depot-field full">
                            <label>Compte responsable</label>
                            <select name="responsible_user_id" class="depot-select" data-responsible-select @disabled($isShow)>
                                <option value="">Selectionner un compte responsable existant</option>
                                @foreach($responsibleOptions as $responsibleOption)
                                    <option
                                        value="{{ $responsibleOption->id }}"
                                        data-name="{{ $responsibleOption->name }}"
                                        data-email="{{ $responsibleOption->email }}"
                                        data-phone="{{ $responsibleOption->phone }}"
                                        @selected((string) old('responsible_user_id', $depot->responsible_user_id) === (string) $responsibleOption->id)
                                    >
                                        {{ $responsibleOption->name }} - {{ $responsibleRoleLabel($responsibleOption->role) }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="depot-hint">Seuls les vrais comptes responsables depot, chef stock ou agent stock actifs apparaissent ici. Les coordonnees ci-dessous seront remplies automatiquement.</span>
                        </div>

                        <div class="depot-field">
                            <label>Nom responsable *</label>
                            <input type="text" name="responsible_name" class="depot-input" data-responsible-name value="{{ old('responsible_name', $depot->responsible_name ?: $depot->responsible?->name) }}" placeholder="Ex: Kamel Kamel" @disabled($isShow)>
                        </div>

                        <div class="depot-field">
                            <label>Telephone responsable</label>
                            <input type="text" name="responsible_phone" class="depot-input" data-responsible-phone value="{{ old('responsible_phone', $depot->responsible_phone ?: $depot->responsible?->phone) }}" placeholder="Ex: 99 999 999" @disabled($isShow)>
                        </div>

                        <div class="depot-field">
                            <label>Email responsable</label>
                            <input type="email" name="responsible_email" class="depot-input" data-responsible-email value="{{ old('responsible_email', $depot->responsible_email ?: $depot->responsible?->email) }}" placeholder="Ex: responsable@izo.tn" @disabled($isShow)>
                        </div>
                    </div>
                </section>

                <section class="depot-card" id="section-location">
                    <h3>Localisation et horaires</h3>

                    <div class="depot-grid depot-grid-2">
                        <div class="depot-field full">
                            <label>Adresse complete *</label>
                            <textarea name="address" class="depot-textarea" placeholder="Ex: Cite El Wafa, Ariana, Tunis, Tunisie" @disabled($isShow)>{{ old('address', $depot->address) }}</textarea>
                        </div>

                        <div class="depot-field">
                            <label>Horaires d'ouverture</label>
                            <div class="depot-grid depot-grid-2">
                                <input type="time" name="opening_time" class="depot-input" value="{{ old('opening_time', $depot->opening_time ?: '08:00') }}" @disabled($isShow)>
                                <input type="time" name="closing_time" class="depot-input" value="{{ old('closing_time', $depot->closing_time ?: '18:00') }}" @disabled($isShow)>
                            </div>
                        </div>

                        <div class="depot-field">
                            <label>Jours d'ouverture</label>
                            <div class="depot-days">
                                @foreach($dayOptions as $dayOption)
                                    <label class="depot-day">
                                        <input type="checkbox" name="opening_days[]" value="{{ $dayOption }}" @checked(in_array($dayOption, $selectedDays, true)) @disabled($isShow)>
                                        <span>{{ $dayOption }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="depot-field full">
                            <label>Description (optionnel)</label>
                            <textarea name="description" class="depot-textarea" placeholder="Decrivez les services, la configuration et les particularites du depot..." @disabled($isShow)>{{ old('description', $depot->description) }}</textarea>
                        </div>
                    </div>
                </section>

                <section class="depot-card" id="section-config">
                    <h3>Configuration operationnelle</h3>

                    <div class="depot-grid">
                        <div class="depot-field">
                            <label>Capacite livreurs</label>
                            <input type="text" name="max_couriers" class="depot-input" value="{{ old('max_couriers', $depot->max_couriers) }}" placeholder="Ex: 50" @disabled($isShow)>
                            <span class="depot-hint">Nombre maximum de livreurs</span>
                        </div>

                        <div class="depot-field">
                            <label>Capacite vehicules</label>
                            <input type="text" name="max_vehicles" class="depot-input" value="{{ old('max_vehicles', $depot->max_vehicles) }}" placeholder="Ex: 30" @disabled($isShow)>
                            <span class="depot-hint">Nombre maximum de vehicules</span>
                        </div>

                        <div class="depot-field">
                            <label>Rayon de couverture (km)</label>
                            <input type="text" name="coverage_km" class="depot-input" value="{{ old('coverage_km', $depot->coverage_km) }}" placeholder="Ex: 25" @disabled($isShow)>
                            <span class="depot-hint">Zone de couverture en kilometres</span>
                        </div>

                        <div class="depot-field">
                            <label>Type de depot</label>
                            <select name="depot_type" class="depot-select" @disabled($isShow)>
                                <option value="">Selectionner un type</option>
                                @foreach($typeOptions as $typeValue => $typeLabel)
                                    <option value="{{ $typeValue }}" @selected(old('depot_type', $depot->depot_type) === $typeValue)>{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="depot-field full">
                            <label>Villes de livraison</label>
                            <div class="depot-zone-picker">
                                <div class="depot-zone-search">
                                    <i class="ti ti-search"></i>
                                    <input type="search" id="deliveryZoneSearch" class="depot-input" placeholder="Rechercher une ville..." @disabled($isShow)>
                                </div>

                                <div class="depot-zone-grid" id="deliveryZoneGrid">
                                    @foreach($zoneOptions as $zoneOption)
                                        <label class="depot-zone-option" data-zone-option data-zone-label="{{ \Illuminate\Support\Str::lower($zoneOption) }}">
                                            <input type="checkbox" name="delivery_zone[]" value="{{ $zoneOption }}" @checked(in_array($zoneOption, $selectedZones, true)) @disabled($isShow)>
                                            <span>{{ $zoneOption }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                <div class="depot-zone-count" id="deliveryZoneCount">
                                    {{ count($selectedZones) }} ville(s) selectionnee(s)
                                </div>
                            </div>
                            <span class="depot-hint">Cochez une ou plusieurs villes. Cette liste contient uniquement des villes et localites de livraison.</span>
                        </div>

                        <div class="depot-field">
                            <label>Temps de traitement moyen (min)</label>
                            <input type="text" name="avg_processing_minutes" class="depot-input" value="{{ old('avg_processing_minutes', $depot->avg_processing_minutes) }}" placeholder="Ex: 15" @disabled($isShow)>
                            <span class="depot-hint">Temps moyen de preparation</span>
                        </div>
                    </div>
                </section>

                <section class="depot-card" id="section-assign">
                    <h3>Assignations et disponibilite</h3>

                    <div class="depot-toggle-grid">
                        <label class="depot-toggle">
                            <input type="checkbox" name="is_default" value="1" @checked((bool) old('is_default', $depot->is_default)) @disabled($isShow)>
                            <div>
                                <strong>Depot principal</strong>
                                <span>Activez cette option si ce site devient le depot principal du reseau.</span>
                            </div>
                        </label>

                        <label class="depot-toggle">
                            <input type="checkbox" name="is_sunday_open" value="1" @checked((bool) old('is_sunday_open', $depot->is_sunday_open)) @disabled($isShow)>
                            <div>
                                <strong>Ouvert le dimanche</strong>
                                <span>Le depot reste operationnel le dimanche pour reception ou expedition.</span>
                            </div>
                        </label>
                    </div>
                </section>

                @if(!$isShow)
                    <div class="depot-form-bottom">
                        <a href="{{ $isCreate ? route('admin.depots.index') : route('admin.depots.show', $depot) }}" class="depot-btn">
                            Annuler
                        </a>

                        <button type="submit" class="depot-btn primary">
                            {{ $isCreate ? 'Creer le depot' : 'Enregistrer' }}
                            <i class="ti ti-arrow-right"></i>
                        </button>
                    </div>
                @endif
            </div>

            <aside class="depot-side" id="section-gallery">
                <section class="depot-side-card">
                    <h3>Galerie du depot</h3>
                    <p>4 photos maximum. Vous pouvez choisir manuellement la photo principale pour la fiche et la liste.</p>

                    <div class="depot-gallery-main">
                        <img src="{{ $mainImage }}" alt="{{ $depot->name ?: 'Depot' }}" id="depotImagePreview" onerror="this.onerror=null;this.src='{{ asset('images/depot-placeholder.svg') }}';">

                        <div class="depot-gallery-overlay">
                            <div>
                                <strong>Photo principale</strong>
                                <span>Facade, zone de tri ou stockage principal</span>
                            </div>

                            @if(!$isShow)
                                <label class="depot-upload-label">
                                    Ajouter
                                    <input type="file" name="images[]" class="depot-upload-input" accept="image/png,image/jpeg,image/jpg,image/webp" multiple id="depotImageInput">
                                </label>
                            @endif
                        </div>
                    </div>

                    <div class="depot-gallery-count" id="depotGalleryCount">{{ $currentImages->count() }}/4 photos enregistrees</div>

                    <div class="depot-thumb-grid" id="depotThumbGrid" data-existing-count="{{ $currentImages->count() }}">
                            @foreach($currentImages as $image)
                            <div class="depot-thumb-card" data-static-thumb data-image-url="{{ $image->url() }}">
                                <img src="{{ $image->url() }}" alt="{{ $image->original_name ?: $depot->name }}" onerror="this.onerror=null;this.src='{{ asset('images/depot-placeholder.svg') }}';">

                                <div class="depot-thumb-meta">
                                    @if($image->is_cover)
                                        <span class="depot-thumb-badge">Principale</span>
                                    @endif

                                    @if(!$isShow)
                                        <div class="depot-thumb-actions">
                                            <label class="depot-thumb-cover" title="Choisir comme photo principale">
                                                <input type="radio" name="cover_image_selection" value="existing:{{ $image->id }}" @checked($coverSelection === 'existing:' . $image->id)>
                                                <span>Main</span>
                                            </label>

                                            <label class="depot-thumb-remove" title="Retirer cette image">
                                                <input type="checkbox" name="remove_image_ids[]" value="{{ $image->id }}">
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        @for($slot = 0; $slot < $gallerySlots; $slot++)
                            <div class="depot-thumb-card" data-empty-slot>
                                <div class="depot-thumb-empty"><i class="ti ti-photo"></i></div>
                            </div>
                        @endfor
                    </div>

                    <div class="depot-info-card">
                        <strong>Conseil</strong>
                        <span>Ajoutez une facade, une zone de chargement, le stockage et un angle interieur pour une fiche depot plus professionnelle.</span>
                    </div>
                </section>

                <section class="depot-side-card">
                    <h3>Alertes depot</h3>
                    <p>Bloc optionnel. Vous pouvez enregistrer le depot sans renseigner d'alerte.</p>

                    @if($depot->exists)
                        <div class="depot-alert-stats">
                            <div class="depot-alert-stat">
                                <strong>{{ number_format($alertStats['active'], 0, ',', ' ') }}</strong>
                                <span>Actives</span>
                            </div>
                            <div class="depot-alert-stat">
                                <strong>{{ number_format($alertStats['received'], 0, ',', ' ') }}</strong>
                                <span>Recues</span>
                            </div>
                            <div class="depot-alert-stat">
                                <strong>{{ number_format($alertStats['resolved_today'], 0, ',', ' ') }}</strong>
                                <span>Resolues</span>
                            </div>
                        </div>

                        <div class="depot-alert-form">
                            <input type="hidden" name="depot_id" value="{{ $depot->id }}" form="depotAlertForm">

                            <div class="depot-alert-form-grid">
                                <select name="priority" class="depot-select" form="depotAlertForm" required>
                                    <option value="normal">Priorite normale</option>
                                    <option value="high">Priorite haute</option>
                                    <option value="critical">Priorite critique</option>
                                    <option value="low">Priorite faible</option>
                                </select>
                                <div class="depot-info-card" style="margin-top:0">
                                    <strong>Routage auto</strong>
                                    <span>{{ $alertRoutingHint }}</span>
                                </div>
                            </div>

                            <input type="text" name="title" class="depot-input" maxlength="160" placeholder="Titre de l'alerte" form="depotAlertForm" required>
                            <textarea name="message" class="depot-textarea" maxlength="1500" placeholder="Ex: camion en retard, saturation quai 2, reception urgente..." form="depotAlertForm" required></textarea>

                            <button type="submit" class="depot-alert-submit" form="depotAlertForm">
                                <i class="ti ti-send"></i>
                                Envoyer l'alerte
                            </button>
                        </div>

                        <div class="depot-alert-list">
                            @forelse($depotAlerts as $alert)
                                <article class="depot-alert-item">
                                    <div class="depot-alert-top">
                                        <div class="depot-alert-copy">
                                            <strong>{{ $alert['title'] }}</strong>
                                            <span>{{ $alert['message'] }}</span>
                                        </div>

                                        <div class="depot-alert-badges">
                                            <span class="depot-badge priority-{{ $alert['priority_tone'] }}">{{ $alert['priority_label'] }}</span>
                                            <span class="depot-badge status-{{ $alert['status_tone'] }}">{{ $alert['status_label'] }}</span>
                                        </div>
                                    </div>

                                    <div class="depot-alert-meta">
                                        <span>Envoyee par {{ $alert['sender_name'] }}</span>
                                        <span>Pour {{ $alert['receiver_name'] }}</span>
                                        <span>{{ $alert['created_label'] }}</span>
                                    </div>

                                    <div class="depot-alert-actions">
                                        @if($alert['can_mark_read'])
                                            <button type="submit" class="depot-alert-action" form="depotAlertReadForm-{{ $alert['id'] }}">
                                                <i class="ti ti-check"></i>
                                                Marquer recue
                                            </button>
                                        @endif

                                        @if($alert['can_resolve'])
                                            <button type="submit" class="depot-alert-action" form="depotAlertResolveForm-{{ $alert['id'] }}">
                                                <i class="ti ti-checks"></i>
                                                Resoudre
                                            </button>
                                        @endif
                                    </div>
                                </article>
                            @empty
                                <div class="depot-empty">
                                    Aucune alerte active pour ce depot.
                                </div>
                            @endforelse
                        </div>
                    @else
                        <div class="depot-empty">
                            Enregistrez d'abord le depot pour activer les alertes et l'historique de communication.
                        </div>
                    @endif
                </section>
            </aside>
        </div>
    </form>

    @if($depot->exists)
        <form id="depotAlertForm" method="POST" action="{{ route('admin.depots.alerts.store') }}" style="display:none;">
            @csrf
        </form>

        @foreach($depotAlerts as $alert)
            @if($alert['can_mark_read'])
                <form id="depotAlertReadForm-{{ $alert['id'] }}" method="POST" action="{{ route('admin.depots.alerts.read', $alert['id']) }}" style="display:none;">
                    @csrf
                </form>
            @endif

            @if($alert['can_resolve'])
                <form id="depotAlertResolveForm-{{ $alert['id'] }}" method="POST" action="{{ route('admin.depots.alerts.resolve', $alert['id']) }}" style="display:none;">
                    @csrf
                </form>
            @endif
        @endforeach
    @endif
</div>

<script>
    (() => {
        const imageInput = document.getElementById('depotImageInput');
        const imagePreview = document.getElementById('depotImagePreview');
        const thumbGrid = document.getElementById('depotThumbGrid');
        const galleryCount = document.getElementById('depotGalleryCount');
        const zoneSearch = document.getElementById('deliveryZoneSearch');
        const zoneOptions = Array.from(document.querySelectorAll('[data-zone-option]'));
        const zoneCheckboxes = Array.from(document.querySelectorAll('input[name="delivery_zone[]"]'));
        const zoneCount = document.getElementById('deliveryZoneCount');
        const responsibleSelect = document.querySelector('[data-responsible-select]');
        const responsibleName = document.querySelector('[data-responsible-name]');
        const responsiblePhone = document.querySelector('[data-responsible-phone]');
        const responsibleEmail = document.querySelector('[data-responsible-email]');

        const syncResponsibleFields = () => {
            if (!responsibleSelect) {
                return;
            }

            const selectedOption = responsibleSelect.options[responsibleSelect.selectedIndex];
            if (!selectedOption || !selectedOption.value) {
                return;
            }

            if (responsibleName) {
                responsibleName.value = selectedOption.dataset.name || responsibleName.value;
            }

            if (responsiblePhone) {
                responsiblePhone.value = selectedOption.dataset.phone || '';
            }

            if (responsibleEmail) {
                responsibleEmail.value = selectedOption.dataset.email || '';
            }
        };

        if (responsibleSelect) {
            responsibleSelect.addEventListener('change', syncResponsibleFields);
        }

        syncResponsibleFields();

        const refreshZoneCount = () => {
            if (!zoneCount) {
                return;
            }

            const selectedCount = zoneCheckboxes.filter((input) => input.checked).length;
            zoneCount.textContent = `${selectedCount} ville(s) selectionnee(s)`;
        };

        if (zoneSearch && zoneOptions.length) {
            zoneSearch.addEventListener('input', () => {
                const search = zoneSearch.value.trim().toLowerCase();

                zoneOptions.forEach((option) => {
                    const label = option.dataset.zoneLabel || '';
                    option.classList.toggle('is-hidden', search !== '' && !label.includes(search));
                });
            }
            );
        }

        zoneCheckboxes.forEach((input) => input.addEventListener('change', refreshZoneCount));
        refreshZoneCount();

        if (!imageInput || !thumbGrid) {
            return;
        }

        const removeInputs = () => Array.from(document.querySelectorAll('input[name="remove_image_ids[]"]'));
        const coverRadios = () => Array.from(document.querySelectorAll('input[name="cover_image_selection"]'));
        const baseExistingCount = Number(thumbGrid.dataset.existingCount || 0);
        const activeExistingCount = () => Math.max(baseExistingCount - removeInputs().filter((input) => input.checked).length, 0);

        const clearDynamicThumbs = () => {
            thumbGrid.querySelectorAll('[data-dynamic-thumb]').forEach((node) => node.remove());
            thumbGrid.querySelectorAll('[data-empty-slot]').forEach((node) => node.remove());
        };

        const buildEmptySlots = (remaining) => {
            for (let i = 0; i < remaining; i += 1) {
                const slot = document.createElement('div');
                slot.className = 'depot-thumb-card';
                slot.dataset.emptySlot = '1';
                slot.innerHTML = '<div class="depot-thumb-empty"><i class="ti ti-photo"></i></div>';
                thumbGrid.appendChild(slot);
            }
        };

        const checkedCoverRadio = () => coverRadios().find((radio) => radio.checked && !radio.disabled) || null;

        const syncPreviewFromCover = () => {
            const selectedRadio = checkedCoverRadio();
            if (!selectedRadio || !imagePreview) {
                return;
            }

            const card = selectedRadio.closest('.depot-thumb-card');
            const imageUrl = card?.dataset.imageUrl;

            if (imageUrl) {
                imagePreview.src = imageUrl;
            }
        };

        const ensureValidCoverSelection = () => {
            const radios = coverRadios().filter((radio) => !radio.disabled);
            if (!radios.length) {
                return;
            }

            if (!radios.some((radio) => radio.checked)) {
                radios[0].checked = true;
            }

            syncPreviewFromCover();
        };

        const bindStaticThumbBehaviour = () => {
            removeInputs().forEach((input) => {
                if (input.dataset.bound === '1') {
                    return;
                }

                input.dataset.bound = '1';
                input.addEventListener('change', () => {
                    const card = input.closest('.depot-thumb-card');
                    const radio = card?.querySelector('input[name="cover_image_selection"]');

                    if (radio) {
                        radio.disabled = input.checked;

                        if (input.checked) {
                            radio.checked = false;
                        }
                    }

                    const existingCount = activeExistingCount();
                    const selectedCount = Array.from(imageInput.files || []).length;
                    clearDynamicThumbs();
                    renderDynamicThumbs(Array.from(imageInput.files || []), existingCount);

                    if (galleryCount) {
                        galleryCount.textContent = `${existingCount + selectedCount}/4 photos enregistrees`;
                    }

                    ensureValidCoverSelection();
                });
            });

            coverRadios().forEach((radio) => {
                if (radio.dataset.bound === '1') {
                    return;
                }

                radio.dataset.bound = '1';
                radio.addEventListener('change', syncPreviewFromCover);
            });
        };

        const renderDynamicThumbs = (files, existingCount) => {
            clearDynamicThumbs();

            files.forEach((file, index) => {
                const imageUrl = URL.createObjectURL(file);
                const thumb = document.createElement('div');
                thumb.className = 'depot-thumb-card';
                thumb.dataset.dynamicThumb = '1';
                thumb.dataset.imageUrl = imageUrl;
                thumb.innerHTML = `
                    <img src="${imageUrl}" alt="${file.name}">
                    <div class="depot-thumb-meta">
                        <span class="depot-thumb-badge">Nouvelle</span>
                        <div class="depot-thumb-actions">
                            <label class="depot-thumb-cover" title="Choisir comme photo principale">
                                <input type="radio" name="cover_image_selection" value="new:${index}">
                                <span>Main</span>
                            </label>
                        </div>
                    </div>
                `;
                thumbGrid.appendChild(thumb);

                const newRadio = thumb.querySelector('input[name="cover_image_selection"]');
                if (newRadio) {
                    const hasActiveExistingCover = coverRadios().some((radio) => radio !== newRadio && radio.checked && !radio.disabled);
                    newRadio.checked = !hasActiveExistingCover && index === 0;
                    newRadio.addEventListener('change', syncPreviewFromCover);
                }
            });

            buildEmptySlots(Math.max(4 - existingCount - files.length, 0));
            ensureValidCoverSelection();
        };

        imageInput.addEventListener('change', (event) => {
            const files = Array.from(event.target.files || []);
            const existingCount = activeExistingCount();
            if (!files.length) {
                renderDynamicThumbs([], existingCount);
                if (galleryCount) {
                    galleryCount.textContent = `${existingCount}/4 photos enregistrees`;
                }
                ensureValidCoverSelection();
                return;
            }

            const maxUpload = Math.max(4 - existingCount, 0);
            if (files.length > maxUpload) {
                window.alert(`Vous pouvez ajouter ${maxUpload} photo(s) supplementaire(s) maximum.`);
                imageInput.value = '';
                renderDynamicThumbs([], existingCount);
                return;
            }

            renderDynamicThumbs(files, existingCount);

            if (galleryCount) {
                galleryCount.textContent = `${existingCount + files.length}/4 photos enregistrees`;
            }
        });

        bindStaticThumbBehaviour();
        renderDynamicThumbs(Array.from(imageInput.files || []), activeExistingCount());
        ensureValidCoverSelection();
    })();
</script>
@endsection
