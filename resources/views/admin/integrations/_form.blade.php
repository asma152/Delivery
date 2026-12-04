@php
    $integrationUiMode = $integrationUiMode ?? 'premium';
    $integrationUiContext = $integrationUiContext ?? 'page';
    $integrationModalTarget = $integrationModalTarget ?? null;
    $simpleMode = $integrationUiMode === 'simple-create';

    $selectedDepotIds = array_map('intval', old('depot_ids', $integration->depots?->pluck('id')->all() ?? []));
    $rawCities = old('trigger_cities', $integration->trigger_cities ?? []);

    if (!is_array($rawCities)) {
        $rawCities = preg_split('/\r\n|\r|\n|,/', (string) $rawCities);
    }

    $selectedCities = collect($rawCities)
        ->map(fn ($city) => trim((string) $city))
        ->filter()
        ->unique()
        ->values()
        ->all();

    $isActive = old('is_active');

    if ($isActive === null) {
        $isActive = old('status', $integration->status ?? 'active') === 'active';
    }

    $isEdit = $integration->exists;
    $selectedType = old('type', $integration->type);
    $toggleId = 'integration_is_active_' . ($integration->id ?? 'new') . '_' . substr(md5($integrationUiMode . '|' . $integrationUiContext . '|' . ($integrationModalTarget ?? 'default')), 0, 8);
    $hasStoredPassword = filled((string) $integration->getRawOriginal('auth_password'));
@endphp

@if($simpleMode)
    <div class="integration-form-shell-simple">
        <section class="integration-form-card-simple">
            <div class="integration-section-head integration-section-head-premium">
                <div class="integration-form-block">
                    <span class="integration-section-kicker">Identité</span>
                    <h3>Informations de base</h3>
                    <p>Définissez l'identité visible du partenaire, son type, son logo et son statut.</p>
                </div>

                <div class="integration-section-badges">
                    <span class="integration-chip {{ $isActive ? 'ok' : 'warn' }}">{{ $isActive ? 'Active' : 'Inactive' }}</span>
                </div>
            </div>

            <div class="integration-form-grid integration-form-grid-tight">
                <label class="integration-field">
                    <span class="integration-label">Nom *</span>
                    <input class="input-field" name="name" value="{{ old('name', $integration->name) }}" placeholder="Ciblex, Axess, Navex..." required>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Nom court *</span>
                    <input class="input-field" name="short_name" value="{{ old('short_name', $integration->short_name) }}" placeholder="cib, axs, nav..." required>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Type *</span>
                    <select class="select-field" name="type" required>
                        <option value="">Sélectionnez un type</option>
                        @foreach($types as $type)
                            <option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Logo</span>
                    <input class="input-field" type="file" name="logo" accept="image/*">
                </label>
            </div>

            @if($integration->logo_path)
                <div class="integration-logo-preview">
                    <img src="{{ asset('storage/' . $integration->logo_path) }}" alt="{{ $integration->name }}" class="integration-mini-logo">
                    <span>Logo actuel</span>
                </div>
            @endif

            <div class="integration-toggle-card">
                <div class="integration-toggle-copy">
                    <strong>{{ $isActive ? 'Intégration active' : 'Intégration inactive' }}</strong>
                    <span>Disponible dans les opérations en cours.</span>
                </div>

                <label class="integration-switch" for="{{ $toggleId }}">
                    <input id="{{ $toggleId }}" class="integration-switch-input" type="checkbox" name="is_active" value="1" @checked((bool) $isActive)>
                    <span class="integration-switch-track"></span>
                    <span class="integration-switch-knob"></span>
                </label>
            </div>
        </section>

        <section class="integration-form-card-simple">
            <div class="integration-section-head integration-section-head-premium">
                <div class="integration-form-block">
                    <span class="integration-section-kicker">Couverture</span>
                    <h3>Affectation de dépôt</h3>
                    <p>Choisissez les dépôts couverts et les villes qui déclenchent sa proposition.</p>
                </div>

                <div class="integration-section-badges">
                    <span class="integration-chip soft">{{ count($selectedDepotIds) }} dépôt(s) sélectionné(s)</span>
                    <span class="integration-chip dark">{{ $depots->count() }} dépôt(s) disponible(s)</span>
                </div>
            </div>

            <div class="integration-depots integration-depots-wide">
                @foreach($depots as $depot)
                    <label class="integration-depot-tile">
                        <input class="integration-depot-input" type="checkbox" name="depot_ids[]" value="{{ $depot->id }}" @checked(in_array($depot->id, $selectedDepotIds, true))>
                        <span class="integration-depot-marker"></span>
                        <div class="integration-depot-copy">
                            <strong>{{ $depot->name }}</strong>
                            <span>{{ $depot->code }} @if($depot->location) - {{ $depot->location }} @endif</span>
                        </div>
                    </label>
                @endforeach
            </div>

            <div class="integration-city-card">
                <div class="integration-city-head">
                    <div>
                        <span class="integration-inline-kicker">Ciblage géographique</span>
                        <strong>Villes déclencheuses</strong>
                        <span>Sélectionnez les villes où cette intégration doit être proposée automatiquement.</span>
                    </div>
                </div>

                <select class="select-field integration-multi-select" name="trigger_cities[]" multiple size="{{ min(max(count($cityOptions), 6), 10) }}">
                    @foreach($cityOptions as $city)
                        <option value="{{ $city }}" @selected(in_array($city, $selectedCities, true))>{{ $city }}</option>
                    @endforeach
                </select>

                <div class="integration-help">Maintenez Ctrl pour sélectionner plusieurs villes sur PC.</div>
            </div>
        </section>

        <section class="integration-form-card-simple" style="grid-column:1 / -1;">
            <div class="integration-section-head integration-section-head-premium">
                <div class="integration-form-block">
                    <span class="integration-section-kicker">Règles</span>
                    <h3>Accès, tarifs et règles avancées</h3>
                    <p>Renseignez les accès techniques, les tarifs et les statuts utilisés par le partenaire.</p>
                </div>
            </div>

            <div class="integration-form-grid integration-form-grid-advanced">
                <label class="integration-field">
                    <span class="integration-label">Utilisateur</span>
                    <input class="input-field" name="auth_username" value="{{ old('auth_username', $integration->auth_username) }}" placeholder="ctl_liv_130">
                </label>

                <label class="integration-field">
                    <span class="integration-label">Mot de passe</span>
                    <input class="input-field" type="password" name="auth_password" value="{{ old('auth_password', '') }}" placeholder="{{ $isEdit && $hasStoredPassword ? 'Laisser vide pour conserver le secret actuel' : 'Mot de passe technique' }}" autocomplete="new-password">
                </label>

                <label class="integration-field">
                    <span class="integration-label">Tarif livré</span>
                    <input class="input-field" type="number" step="0.01" name="delivery_rate" value="{{ old('delivery_rate', $integration->delivery_rate ?? 0) }}">
                </label>

                <label class="integration-field">
                    <span class="integration-label">Tarif retourné</span>
                    <input class="input-field" type="number" step="0.01" name="return_rate" value="{{ old('return_rate', $integration->return_rate ?? 0) }}">
                </label>

                <label class="integration-field full">
                    <span class="integration-label">Notes internes</span>
                    <textarea class="textarea-field" name="notes" rows="4" placeholder="Observations internes...">{{ old('notes', $integration->notes) }}</textarea>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Statuts éligibles à l'envoi</span>
                    <textarea class="textarea-field" name="send_allowed_statuses" rows="4">{{ old('send_allowed_statuses', implode("\n", $integration->send_allowed_statuses ?? ['Au depot'])) }}</textarea>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Paiements éligibles à l'envoi</span>
                    <textarea class="textarea-field" name="send_allowed_payment_statuses" rows="4">{{ old('send_allowed_payment_statuses', implode("\n", $integration->send_allowed_payment_statuses ?? ['Non paye'])) }}</textarea>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Statuts éligibles à la réception</span>
                    <textarea class="textarea-field" name="receive_allowed_statuses" rows="4">{{ old('receive_allowed_statuses', implode("\n", $integration->receive_allowed_statuses ?? ['Inter-retour'])) }}</textarea>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Paiements éligibles à la confirmation</span>
                    <textarea class="textarea-field" name="payment_allowed_statuses" rows="4">{{ old('payment_allowed_statuses', implode("\n", $integration->payment_allowed_statuses ?? ['Non paye'])) }}</textarea>
                </label>
            </div>

            <label class="integration-checkbox-line">
                <input type="checkbox" name="requires_barcode" value="1" @checked(old('requires_barcode', $integration->requires_barcode ?? true))>
                <span>Exiger le code-barres intégration pour les scans</span>
            </label>
        </section>

        <div class="integration-actions integration-form-actions-simple">
            <div class="integration-actions-buttons">
                @if($integrationUiContext === 'mini-modal')
                    <button type="button" class="action-btn secondary" data-close-integration-modal>Annuler</button>
                @else
                    <a class="action-btn secondary" href="{{ route('admin.integrations.index') }}">Annuler</a>
                @endif

                <button class="action-btn primary">{{ $isEdit ? 'Mettre à jour' : 'Créer' }}</button>
            </div>
        </div>
    </div>
@else
    <div class="integration-form-shell-premium integration-form-block">
        <div class="integration-form-grid integration-form-grid-tight">
            <section class="integration-subpanel integration-form-block">
                <div class="integration-section-head integration-section-head-premium">
                    <div class="integration-form-block">
                        <span class="integration-section-kicker">Identité</span>
                        <h3>Informations de base</h3>
                        <p>Nom, type, logo et statut visible dans les opérations.</p>
                    </div>

                    <div class="integration-section-badges">
                        <span class="integration-chip {{ $isActive ? 'ok' : 'warn' }}">{{ $isActive ? 'Actif' : 'Inactif' }}</span>
                    </div>
                </div>

                <div class="integration-form-grid">
                    <label class="integration-field">
                        <span class="integration-label">Nom *</span>
                        <input class="input-field" name="name" value="{{ old('name', $integration->name) }}" placeholder="Ciblex, Axess, Navex..." required>
                    </label>

                    <label class="integration-field">
                        <span class="integration-label">Nom court *</span>
                        <input class="input-field" name="short_name" value="{{ old('short_name', $integration->short_name) }}" placeholder="cib, axs, nav..." required>
                    </label>

                    <label class="integration-field">
                        <span class="integration-label">Type *</span>
                        <select class="select-field" name="type" required>
                            <option value="">Sélectionnez un type</option>
                            @foreach($types as $type)
                                <option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="integration-field">
                        <span class="integration-label">Logo</span>
                        <input class="input-field" type="file" name="logo" accept="image/*">
                    </label>
                </div>

                @if($integration->logo_path)
                    <div class="integration-logo-preview">
                        <img src="{{ asset('storage/' . $integration->logo_path) }}" alt="{{ $integration->name }}" class="integration-mini-logo">
                        <span>Logo actuel</span>
                    </div>
                @endif

                <div class="integration-toggle-card integration-toggle-card-premium">
                    <div class="integration-toggle-copy">
                        <strong>{{ $isActive ? 'Intégration active' : 'Intégration inactive' }}</strong>
                        <span>Disponible dans les flux opérationnels.</span>
                    </div>

                    <label class="integration-switch" for="{{ $toggleId }}">
                        <input id="{{ $toggleId }}" class="integration-switch-input" type="checkbox" name="is_active" value="1" @checked((bool) $isActive)>
                        <span class="integration-switch-track"></span>
                        <span class="integration-switch-knob"></span>
                    </label>
                </div>
            </section>

            <section class="integration-subpanel integration-form-block">
                <div class="integration-section-head integration-section-head-premium">
                    <div class="integration-form-block">
                        <span class="integration-section-kicker">Connexion</span>
                        <h3>Accès et tarifs</h3>
                        <p>Identifiants techniques et montants appliqués par le partenaire.</p>
                    </div>
                </div>

                <div class="integration-form-grid">
                    <label class="integration-field">
                        <span class="integration-label">Utilisateur</span>
                        <input class="input-field" name="auth_username" value="{{ old('auth_username', $integration->auth_username) }}" placeholder="ctl_liv_130">
                    </label>

                    <label class="integration-field">
                        <span class="integration-label">Mot de passe</span>
                        <input class="input-field" type="password" name="auth_password" value="{{ old('auth_password', '') }}" placeholder="{{ $isEdit && $hasStoredPassword ? 'Laisser vide pour conserver le secret actuel' : 'Mot de passe technique' }}" autocomplete="new-password">
                    </label>

                    <label class="integration-field">
                        <span class="integration-label">Tarif livré</span>
                        <input class="input-field" type="number" step="0.01" name="delivery_rate" value="{{ old('delivery_rate', $integration->delivery_rate ?? 0) }}">
                    </label>

                    <label class="integration-field">
                        <span class="integration-label">Tarif retourné</span>
                        <input class="input-field" type="number" step="0.01" name="return_rate" value="{{ old('return_rate', $integration->return_rate ?? 0) }}">
                    </label>
                </div>

                <label class="integration-checkbox-line">
                    <input type="checkbox" name="requires_barcode" value="1" @checked(old('requires_barcode', $integration->requires_barcode ?? true))>
                    <span>Exiger le code-barres intégration pour les scans</span>
                </label>
            </section>
        </div>

        <section class="integration-subpanel integration-form-block">
            <div class="integration-section-head integration-section-head-premium">
                <div class="integration-form-block">
                    <span class="integration-section-kicker">Couverture</span>
                    <h3>Affectation de dépôt</h3>
                    <p>{{ count($selectedDepotIds) }} dépôt(s) sélectionné(s) sur {{ $depots->count() }} disponible(s).</p>
                </div>
            </div>

            <div class="integration-depots integration-depots-wide">
                @foreach($depots as $depot)
                    <label class="integration-depot-tile">
                        <input class="integration-depot-input" type="checkbox" name="depot_ids[]" value="{{ $depot->id }}" @checked(in_array($depot->id, $selectedDepotIds, true))>
                        <span class="integration-depot-marker"></span>
                        <div class="integration-depot-copy">
                            <strong>{{ $depot->name }}</strong>
                            <span>{{ $depot->code }} @if($depot->location) - {{ $depot->location }} @endif</span>
                        </div>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="integration-city-card">
            <div class="integration-city-head">
                <div>
                    <span class="integration-inline-kicker">Villes</span>
                    <strong>Villes déclencheuses</strong>
                    <span>Sélectionnez les villes où cette intégration doit être proposée automatiquement.</span>
                </div>
            </div>

            <select class="select-field integration-multi-select" name="trigger_cities[]" multiple size="{{ min(max(count($cityOptions), 6), 10) }}">
                @foreach($cityOptions as $city)
                    <option value="{{ $city }}" @selected(in_array($city, $selectedCities, true))>{{ $city }}</option>
                @endforeach
            </select>

            <div class="integration-help">Maintenez Ctrl pour sélectionner plusieurs villes sur PC.</div>
        </section>

        <section class="integration-subpanel integration-form-block">
            <div class="integration-subpanel-head">
                <div>
                    <span class="integration-section-kicker">Règles</span>
                    <h3>Règles avancées</h3>
                    <p>Statuts, paiements éligibles et notes internes.</p>
                </div>
            </div>

            <div class="integration-form-grid integration-form-grid-advanced">
                <label class="integration-field">
                    <span class="integration-label">Notes internes</span>
                    <textarea class="textarea-field" name="notes" rows="4" placeholder="Observations internes...">{{ old('notes', $integration->notes) }}</textarea>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Statuts éligibles à l'envoi</span>
                    <textarea class="textarea-field" name="send_allowed_statuses" rows="4">{{ old('send_allowed_statuses', implode("\n", $integration->send_allowed_statuses ?? ['Au depot'])) }}</textarea>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Paiements éligibles à l'envoi</span>
                    <textarea class="textarea-field" name="send_allowed_payment_statuses" rows="4">{{ old('send_allowed_payment_statuses', implode("\n", $integration->send_allowed_payment_statuses ?? ['Non paye'])) }}</textarea>
                </label>

                <label class="integration-field">
                    <span class="integration-label">Statuts éligibles à la réception</span>
                    <textarea class="textarea-field" name="receive_allowed_statuses" rows="4">{{ old('receive_allowed_statuses', implode("\n", $integration->receive_allowed_statuses ?? ['Inter-retour'])) }}</textarea>
                </label>

                <label class="integration-field full">
                    <span class="integration-label">Paiements éligibles à la confirmation</span>
                    <textarea class="textarea-field" name="payment_allowed_statuses" rows="4">{{ old('payment_allowed_statuses', implode("\n", $integration->payment_allowed_statuses ?? ['Non paye'])) }}</textarea>
                </label>
            </div>
        </section>

        <div class="integration-actions integration-form-actions-premium">
            <div class="integration-actions-note">Cette configuration pilote les règles d'envoi, de réception et de confirmation paiement du partenaire.</div>

            <div class="integration-actions-buttons">
                @if($integrationUiContext === 'mini-modal')
                    <button type="button" class="action-btn secondary" data-close-integration-modal>Annuler</button>
                @else
                    <a class="action-btn secondary" href="{{ route('admin.integrations.index') }}">Annuler</a>
                @endif

                <button class="action-btn primary">{{ $isEdit ? 'Mettre à jour' : 'Créer' }}</button>
            </div>
        </div>
    </div>
@endif
