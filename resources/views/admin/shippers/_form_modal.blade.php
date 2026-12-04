@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $shipper = $shipper ?? null;
    $depotIds = collect($depotIds ?? [])->map(fn($id) => (int) $id)->all();
@endphp

<div class="shipper-modal" id="{{ $modalId }}">
    <div class="shipper-panel">
        <div class="shipper-modal-head">
            <div>
                <h3>{{ $title }}</h3>
                <p>{{ $subtitle }}</p>
            </div>
            <button type="button" class="shipper-close js-close-shipper-modal">&times;</button>
        </div>

        <form method="POST" action="{{ $action }}">
            @csrf
            @if($method)
                @method($method)
            @endif

            <div class="shipper-modal-body">
                <div class="shipper-section">
                    <h4>Informations de base</h4>

                    <div class="shipper-form-grid">
                        <div class="shipper-form-group">
                            <label>Nom complet</label>
                            <input type="text" name="name" class="shipper-input" value="{{ old('name', $shipper->name ?? '') }}" required>
                        </div>

                        <div class="shipper-form-group">
                            <label>Adresse email</label>
                            <input type="email" name="email" class="shipper-input" value="{{ old('email', $shipper->email ?? '') }}" required>
                        </div>
                    </div>
                </div>

                <div class="shipper-section">
                    <h4>Informations du compte</h4>

                    <div class="shipper-form-grid">
                        <div class="shipper-form-group">
                            <label>Numero de telephone</label>
                            <input type="text" name="phone" class="shipper-input" value="{{ old('phone', $shipper->phone ?? '') }}">
                        </div>

                        <div class="shipper-form-group">
                            <label>Statut</label>
                            <select name="status" class="shipper-select" required>
                                <option value="active" @selected(old('status', $shipper->status ?? 'active') === 'active')>Actif</option>
                                <option value="inactive" @selected(old('status', $shipper->status ?? '') === 'inactive')>Inactif</option>
                            </select>
                        </div>

                        <div class="shipper-form-group full">
                            <label>Adresse</label>
                            <input type="text" name="address" class="shipper-input" value="{{ old('address', $shipper->address ?? '') }}">
                        </div>

                        <div class="shipper-form-group">
                            <label>Carte d'identite nationale</label>
                            <input type="text" name="cin" class="shipper-input" value="{{ old('cin', $shipper->cin ?? '') }}">
                        </div>

                        <div class="shipper-form-group">
                            <label>Retenue a la source</label>
                            <div class="shipper-input-wrap">
                                <input type="number" step="0.01" min="0" max="100" name="tax_rate" class="shipper-input" value="{{ old('tax_rate', $shipper->tax_rate ?? 0) }}" required>
                                <span class="shipper-suffix">%</span>
                            </div>
                        </div>

                        <div class="shipper-form-group full">
                            <label>Numero de TVA (optionnel)</label>
                            <input type="text" name="vat_number" class="shipper-input" value="{{ old('vat_number', $shipper->vat_number ?? '') }}" placeholder="Entrez le numero de TVA">
                        </div>

                        <div class="shipper-form-group">
                            <label>Tarif par colis livre</label>
                            <div class="shipper-input-wrap">
                                <input type="number" step="0.01" min="0" name="delivered_rate" class="shipper-input" value="{{ old('delivered_rate', $shipper->delivered_rate ?? 0) }}" required>
                                <span class="shipper-suffix">DT</span>
                            </div>
                        </div>

                        <div class="shipper-form-group">
                            <label>Tarif par colis retourne</label>
                            <div class="shipper-input-wrap">
                                <input type="number" step="0.01" min="0" name="returned_rate" class="shipper-input" value="{{ old('returned_rate', $shipper->returned_rate ?? 0) }}" required>
                                <span class="shipper-suffix">DT</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="shipper-section">
                    <h4>Depots attribues</h4>

                    @if($availableDepots->count())
                        <div class="shipper-check-list">
                            @foreach($availableDepots as $depot)
                                <label class="shipper-check-item">
                                    <input type="checkbox" name="depot_ids[]" value="{{ $depot->id }}" @checked(in_array((int) $depot->id, old('depot_ids', $depotIds), true))>
                                    <div class="shipper-check-body">
                                        <div class="shipper-check-top">
                                            <strong class="shipper-check-title">{{ $depot->name }}</strong>
                                            <span class="shipper-check-code">{{ $depot->code }}</span>
                                        </div>
                                        <div class="shipper-check-meta">
                                            <div class="shipper-check-label">{{ $depot->displayLabel() }}</div>
                                            <div class="shipper-check-location">{{ $depot->location ?: 'Emplacement non defini' }}</div>
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="shipper-small">Aucun depot actif disponible.</div>
                    @endif
                </div>

                <div class="shipper-section">
                    <h4>Securite</h4>

                    <div class="shipper-form-grid">
                        <div class="shipper-form-group">
                            <label>{{ $isEdit ? 'Nouveau mot de passe' : 'Mot de passe' }}</label>
                            <input type="password" name="password" class="shipper-input" @if(!$isEdit) required @endif>
                        </div>

                        <div class="shipper-form-group">
                            <label>Confirmation du mot de passe</label>
                            <input type="password" name="password_confirmation" class="shipper-input" @if(!$isEdit) required @endif>
                        </div>
                    </div>
                </div>

                <div class="shipper-modal-actions">
                    <button type="button" class="shipper-btn js-close-shipper-modal">Annuler</button>
                    <button type="submit" class="shipper-btn primary">
                        {{ $isEdit ? "Mettre a jour l'expediteur" : "Creer l'expediteur" }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
