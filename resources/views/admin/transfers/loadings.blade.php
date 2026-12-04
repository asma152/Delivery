@extends($layoutName)
@section('title', 'Chargement camion')
@section('page-title', 'Chargement camion')
@section('page-subtitle', 'Créer une session camion puis scanner les manifestes')
@section('content')
@include('admin.transfers._style')

@php
    /*
     * IMPORTANT :
     * Le select camion doit afficher les mêmes routes que création manifeste :
     * Bizerte → Sousse
     * Bizerte → Sousse → Tunis (via hub)
     * etc.
     *
     * Mais la valeur envoyée au backend doit rester la ville finale :
     * Sousse, Tunis, Nabeul, Sfax...
     */
    $originRouteOptions = collect($destinationOptionsForOrigin ?? $destinationOptions ?? [])
        ->map(function ($item) {
            if (is_array($item)) {
                return [
                    'value' => (string) ($item['value'] ?? ''),
                    'label' => (string) ($item['label'] ?? ($item['value'] ?? '')),
                ];
            }

            return [
                'value' => (string) $item,
                'label' => (string) $item,
            ];
        })
        ->filter(fn ($item) => trim($item['value']) !== '')
        ->values();

    $leg2RouteOptions = collect($availableManifestsLeg2 ?? [])
        ->pluck('final_destination_name')
        ->filter()
        ->unique()
        ->map(fn ($dest) => [
            'value' => (string) $dest,
            'label' => 'Sousse → ' . $dest,
        ])
        ->values();
@endphp

<div class="tf-page">
    @if(session('success'))
        <div class="tf-alert ok"><i class="ti ti-circle-check"></i> {{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="tf-alert err"><i class="ti ti-alert-circle"></i> {{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="tf-alert err">
            @foreach($errors->all() as $e)
                <div>{{ $e }}</div>
            @endforeach
        </div>
    @endif

    <div class="tf-header">
        <div class="tf-header-title">
            <h2>Chargement camion</h2>
            <p>Créer un CHG camion, scanner les manifestes, puis clôturer le CHG pour départ.</p>
        </div>

        <div class="tf-header-actions">
            <button class="tf-btn primary" type="button"
                onclick="document.getElementById('newTruckSessionCard').scrollIntoView({behavior:'smooth', block:'start'}); setTimeout(() => document.getElementById('truckDestinationSelect')?.focus(), 350)">
                <i class="ti ti-plus"></i> Nouvelle session camion
            </button>
        </div>
    </div>

    <div class="tf-card" id="newTruckSessionCard">
        <div class="tf-card-head">
            <h3><i class="ti ti-truck-loading"></i> Nouvelle session camion</h3>
        </div>

        <div class="tf-card-body">
            <form method="POST" action="{{ route('admin.transfers.loadings.store') }}" id="newTruckSessionForm" data-no-scan-focus="true">
                @csrf
                <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">

                <div class="tf-grid tf-grid-2">
                    <div>
                        <label class="tf-label">Destination camion *</label>
                        <select class="tf-select" name="destination_name" id="truckDestinationSelect" required>
                            <option value="">Choisir la destination finale</option>

                            @foreach($originRouteOptions as $opt)
                                <option value="{{ $opt['value'] }}" @selected(old('destination_name') === $opt['value'])>
                                    {{ $opt['label'] }}
                                </option>
                            @endforeach

                            @if($leg2RouteOptions->isNotEmpty())
                                @foreach($leg2RouteOptions as $opt)
                                    <option value="{{ $opt['value'] }}" @selected(old('destination_name') === $opt['value'])>
                                        {{ $opt['label'] }}
                                    </option>
                                @endforeach
                            @endif
                        </select>

                        @if($originRouteOptions->isEmpty() && $leg2RouteOptions->isEmpty())
                            <div style="font-size:11px;color:#dc2626;font-weight:700;margin-top:6px">
                                Aucune destination disponible. Vérifiez le dépôt sélectionné.
                            </div>
                        @else
                            <div style="font-size:11px;color:#64748b;font-weight:700;margin-top:6px">
                                Le système calcule automatiquement Leg 1 / Leg 2 selon la règle hub Sousse.
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="tf-label">Type trajet</label>
                        <select class="tf-select" name="is_leg2">
                            <option value="0" @selected(old('is_leg2', '0') == '0')>Leg 1 / vers Sousse ou direct</option>
                            <option value="1" @selected(old('is_leg2') == '1')>Leg 2 / dispatch depuis Sousse</option>
                        </select>
                    </div>

                    <div>
                        <label class="tf-label">Chauffeur</label>
                        <input class="tf-field"
                               name="driver_name"
                               value="{{ old('driver_name') }}"
                               placeholder="Nom chauffeur"
                               autocomplete="off"
                               data-manual-input="true">
                    </div>

                    <div>
                        <label class="tf-label">Matricule camion *</label>
                        <input class="tf-field"
                               name="truck_registration"
                               value="{{ old('truck_registration') }}"
                               required
                               autocomplete="off"
                               data-manual-input="true">
                    </div>

                    <div>
                        <label class="tf-label">Date départ *</label>
                        <input class="tf-field"
                               type="date"
                               name="departure_date"
                               value="{{ old('departure_date', now()->toDateString()) }}"
                               required>
                    </div>
                </div>

                <button class="tf-btn primary" style="margin-top:14px" type="submit">
                    <i class="ti ti-plus"></i> Créer CHG
                </button>
            </form>
        </div>
    </div>

    <div class="tf-card" id="openLoadingsCard">
        <div class="tf-card-head">
            <h3>Chargements ouverts / récents</h3>
        </div>

        <div class="tf-card-body" style="display:grid;gap:14px">
            @forelse($loadings as $loading)
                @php
                    $manifestCount = $loading->manifests_count ?? $loading->manifests->count();
                @endphp

                <div style="border:1px solid #e5e7eb;border-radius:14px;padding:14px;background:#fff">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
                        <div>
                            <strong style="font-size:16px;color:#111827">{{ $loading->number }}</strong>
                            <div style="font-size:12px;color:#64748b;font-weight:700">
                                {{ $loading->sourceDepot?->name ?? 'Dépôt' }}
                                →
                                {{ $loading->destination_name }}
                                · Leg {{ $loading->leg }}
                                · {{ $manifestCount }} manifeste(s)
                            </div>

                            <div style="margin-top:6px">
                                @if($loading->status === 'loading')
                                    <span class="tf-badge warn">Ouvert - scan manifestes</span>
                                @elseif($loading->status === 'en_route')
                                    <span class="tf-badge blue">Clôturé - camion en route</span>
                                @elseif($loading->status === 'arrived')
                                    <span class="tf-badge ok">Arrivé / clôturé</span>
                                @else
                                    <span class="tf-badge gray">{{ $loading->status }}</span>
                                @endif
                            </div>
                        </div>

                        <div style="display:flex;gap:8px;flex-wrap:wrap">
                            @if($loading->status === 'loading')
                                <form method="POST"
                                      action="{{ route('admin.transfers.loadings.close', $loading->id) }}"
                                      style="display:inline"
                                      onsubmit="return confirm('Confirmer le départ du camion {{ $loading->number }} ?')">
                                    @csrf
                                    <button class="tf-btn success" type="submit" @disabled($manifestCount <= 0)>
                                        <i class="ti ti-truck"></i> Départ camion
                                    </button>
                                </form>
                            @endif

                            <a class="tf-btn" href="{{ route('admin.transfers.unloading.index', ['depot_id' => $selectedDepot?->id, 'loading_id' => $loading->id]) }}">
                                <i class="ti ti-download"></i> Déchargement
                            </a>
                        </div>
                    </div>

                    @if($loading->status === 'loading')
                        <form method="POST"
                            action="{{ route('admin.transfers.loadings.scan-manifest', $loading->id) }}"
                            style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap"
                            class="manifest-scan-form"
                            autocomplete="off">
                            @csrf

                            <input class="tf-field manifest-scan-input"
                                name="scanned_value"
                                placeholder="Scanner QR/code-barres manifeste MNF-XXX"
                                autocomplete="off"
                                autocapitalize="off"
                                spellcheck="false"
                                inputmode="none"
                                data-scan-input="true"
                                style="flex:1;min-width:220px">

                            <button class="tf-btn primary" type="submit">
                                <i class="ti ti-qrcode"></i> Ajouter manifeste
                            </button>
                        </form>
                    @elseif($loading->status === 'en_route')
                        <div style="margin-top:12px;padding:10px 12px;border-radius:10px;background:#eff6ff;color:#1e40af;font-size:12px;font-weight:800;display:flex;align-items:center;gap:8px">
                            <i class="ti ti-truck" style="font-size:16px"></i>
                            Camion en route. Passez au déchargement à destination.
                        </div>
                    @endif

                    @if($loading->manifests->isNotEmpty())
                        <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap">
                            @foreach($loading->manifests as $m)
                                <span class="tf-badge {{ $m->pivot?->status === 'unloaded' ? 'ok' : 'blue' }}">
                                    {{ $m->number }} · {{ $m->display_destination }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="tf-empty">Aucun chargement.</div>
            @endforelse

            {{ $loadings->links() }}
        </div>
    </div>

    <div class="tf-card">
        <div class="tf-card-head">
            <h3>Manifestes disponibles</h3>
        </div>

        <div class="tf-card-body">
            <p style="color:#64748b;font-weight:700;font-size:12px">
                Leg 1 : manifestes clôturés après scan colis. Leg 2 : manifestes arrivés à Sousse.
            </p>

            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">
                @forelse($availableManifests as $m)
                    <span class="tf-badge gray">{{ $m->number }} → {{ $m->destination_name }}</span>
                @empty
                    <span style="color:#94a3b8;font-size:12px;font-weight:700">Aucun manifeste Leg 1 disponible.</span>
                @endforelse

                @foreach($availableManifestsLeg2 as $m)
                    <span class="tf-badge hub">{{ $m->number }} → {{ $m->final_destination_name }}</span>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const manualSelector = '#newTruckSessionForm input, #newTruckSessionForm select, #newTruckSessionForm textarea';
    const manualFields = Array.from(document.querySelectorAll(manualSelector));
    const scanForms = Array.from(document.querySelectorAll('.manifest-scan-form'));
    const scanInputs = Array.from(document.querySelectorAll('.manifest-scan-input'));

    let manualModeUntil = 0;
    let globalBuffer = '';
    let globalTimer = null;
    let lastGlobalKeyAt = 0;

    function markManualMode() {
        manualModeUntil = Date.now() + 1500;
    }

    function isManualMode() {
        return Date.now() < manualModeUntil;
    }

    function firstVisibleScanInput() {
        return scanInputs.find(function (input) {
            return input.offsetParent !== null && !input.disabled && !input.readOnly;
        }) || null;
    }

    function cleanScanValue(value) {
        return String(value || '')
            .replace(/[\u0000-\u001F\u007F]/g, '')
            .replace(/^[#\s]+/, '')
            .trim();
    }

    function focusScan(force = false) {
        if (!force && isManualMode()) return;

        const input = firstVisibleScanInput();
        if (!input) return;

        input.focus({ preventScroll: true });
        input.select();
    }

    function submitInput(input) {
        if (!input) return;

        const form = input.closest('form');
        if (!form || form.dataset.submitting === '1') return;

        const value = cleanScanValue(input.value);
        if (value.length < 2) {
            input.value = '';
            focusScan(true);
            return;
        }

        input.value = value;
        form.dataset.submitting = '1';

        if (form.requestSubmit) {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }

    function submitGlobalBuffer() {
        const value = cleanScanValue(globalBuffer);
        globalBuffer = '';

        if (value.length < 2) {
            focusScan(true);
            return;
        }

        const input = firstVisibleScanInput();
        if (!input) return;

        input.value = value;
        submitInput(input);
    }

    manualFields.forEach(function (field) {
        field.addEventListener('focus', markManualMode);
        field.addEventListener('input', markManualMode);
        field.addEventListener('change', markManualMode);
        field.addEventListener('keydown', markManualMode);
    });

    scanForms.forEach(function (form) {
        form.setAttribute('autocomplete', 'off');

        const input = form.querySelector('.manifest-scan-input');
        if (!input) return;

        input.setAttribute('autocomplete', 'off');
        input.setAttribute('autocapitalize', 'off');
        input.setAttribute('spellcheck', 'false');
        input.setAttribute('inputmode', 'none');

        let inputTimer = null;

        input.addEventListener('focus', function () {
            manualModeUntil = 0;
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === 'Tab') {
                e.preventDefault();
                clearTimeout(inputTimer);
                submitInput(input);
            }
        });

        // Douchette sans Enter: submit apres fin de lecture.
        input.addEventListener('input', function () {
            clearTimeout(inputTimer);
            inputTimer = setTimeout(function () {
                if (document.activeElement === input) {
                    submitInput(input);
                }
            }, 700);
        });

        form.addEventListener('submit', function (e) {
            const value = cleanScanValue(input.value);
            if (value.length < 2) {
                e.preventDefault();
                input.value = '';
                focusScan(true);
                return;
            }
            input.value = value;
        });
    });

    // Capture globale: meme si le champ n'est pas focus, la douchette est captee.
    document.addEventListener('keydown', function (e) {
        const target = e.target;
        const tag = target && target.tagName ? target.tagName.toLowerCase() : '';

        if (target && target.closest && target.closest('#newTruckSessionForm')) {
            return;
        }

        if (isManualMode()) {
            return;
        }

        if (tag === 'textarea' || tag === 'select') {
            return;
        }

        const activeScan = target && target.classList && target.classList.contains('manifest-scan-input');

        if (e.key === 'Enter' || e.key === 'Tab') {
            if (globalBuffer.length > 0) {
                e.preventDefault();
                clearTimeout(globalTimer);
                submitGlobalBuffer();
            } else if (activeScan) {
                e.preventDefault();
                submitInput(target);
            }
            return;
        }

        if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
            const now = Date.now();

            // Nouvelle lecture si pause longue.
            if (now - lastGlobalKeyAt > 800) {
                globalBuffer = '';
            }

            lastGlobalKeyAt = now;
            globalBuffer += e.key;

            if (!activeScan) {
                e.preventDefault();
            }

            clearTimeout(globalTimer);
            globalTimer = setTimeout(function () {
                submitGlobalBuffer();
            }, 700);
        }
    }, true);

    document.addEventListener('click', function (e) {
        if (e.target.closest('#newTruckSessionForm')) return;
        if (e.target.closest('button, a, select, textarea')) return;
        focusScan(false);
    });

    window.addEventListener('pageshow', function () {
        setTimeout(function () { focusScan(true); }, 80);
    });

    focusScan(true);
});
</script>
@include('admin.transfers._scan_sounds')

@endsection
