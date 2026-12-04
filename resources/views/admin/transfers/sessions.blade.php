@extends($layoutName)
@section('title', 'Scanner les colis')
@section('page-title', 'Scanner les colis')
@section('page-subtitle', 'Ajoutez des colis dans un lot de transfert en les scannant')

@section('flash')
@if(session('success'))
    <div style="margin:0 0 4px;padding:12px 16px;border-radius:10px;background:#ecfdf3;border:1px solid #86efac;color:#166534;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px">
        <i class="ti ti-circle-check" style="font-size:16px;flex-shrink:0"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div style="margin:0 0 4px;padding:12px 16px;border-radius:10px;background:#fff1f2;border:1px solid #fecaca;color:#dc2626;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px">
        <i class="ti ti-alert-circle" style="font-size:16px;flex-shrink:0"></i> {{ session('error') }}
    </div>
@endif
@endsection

@section('content')
@include('admin.transfers._style')

@php
    $progress = 0;
    $scannedCount = 0;
    $targetCount = 0;
    if ($selectedSession) {
        $scannedCount = (int) $selectedSession->scanned_parcels;
        $targetCount = max(1, (int) $selectedSession->target_parcels);
        $progress = min(100, round(($scannedCount / $targetCount) * 100));
    }
@endphp

<div class="tf-page">

    {{-- HEADER --}}
    <div class="tf-header">
        <div class="tf-header-title">
            <h2>Scanner les colis</h2>
            <p>
                @if($selectedSession)
                    Session ouverte : Lot {{ $selectedSession->manifest?->number }} —
                    {{ $selectedSession->manifest?->destination_name }} —
                    ouvert à {{ optional($selectedSession->opened_at)->format('H:i') }}
                @else
                    Sélectionnez un lot puis scannez les colis
                @endif
            </p>
        </div>
        <div class="tf-header-actions">
            @if($selectedSession && $selectedSession->status === 'open')
                <form method="POST" action="{{ route('admin.transfers.sessions.close', $selectedSession->id) }}">
                    @csrf
                    <button class="tf-btn danger" type="submit" onclick="return confirm('Clôturer cette session scan ?')">
                        <i class="ti ti-lock"></i> Clôturer la session
                    </button>
                </form>
            @endif
            <a class="tf-btn" href="{{ route('admin.transfers.manifests.index', ['depot_id' => $selectedDepot?->id]) }}">
                <i class="ti ti-arrow-left"></i> Retour lots
            </a>
        </div>
    </div>

    {{-- OUVRIR SESSION --}}
    <div class="tf-card">
        <div class="tf-card-head">
            <div>
                <h3><i class="ti ti-folder-open" style="margin-right:6px"></i>Ouvrir une session de scan</h3>
                <p>Choisissez un lot ou scannez son code-barres pour démarrer</p>
            </div>
        </div>
        <div class="tf-card-body">
            <div class="tf-grid tf-grid-2">
                {{-- Sélection par liste --}}
                <div>
                    <label class="tf-label">Choisir un lot dans la liste</label>
                    <form method="POST" action="{{ route('admin.transfers.sessions.store') }}" style="display:flex;gap:8px">
                        @csrf
                        <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id }}">
                        <select class="tf-select" name="manifest_id" style="flex:1">
                            @forelse($openManifestOptions as $m)
                                <option value="{{ $m->id }}" @selected($selectedSession?->transfer_manifest_id === $m->id)>
                                    #{{ $m->number }} — {{ $m->destination_name }} ({{ $m->orders_count }} colis)
                                </option>
                            @empty
                                <option value="">Aucun lot disponible pour scan</option>
                            @endforelse
                        </select>
                        <button class="tf-btn primary" type="submit" @if($openManifestOptions->isEmpty()) disabled @endif>
                            <i class="ti ti-scan"></i> Ouvrir
                        </button>
                    </form>
                </div>

                {{-- Scan QR/barcode du manifeste --}}
                <div>
                    <label class="tf-label">Ou scanner le code du lot directement</label>
                    <div style="display:flex;gap:8px;flex-wrap:wrap" data-izo-scan-wrap>
                        <input class="tf-field" id="manifestScanInput"
                            placeholder="Scanner QR / code-barres du lot (ex: MNF-001)"
                            style="flex:1;min-width:180px"
                            autofocus
                            data-izo-scan
                            data-izo-scan-autosubmit="false"
                            data-izo-scan-refocus="false"
                            onkeydown="if(event.key==='Enter'){event.preventDefault();openByManifestCode()}">
                        <button class="tf-btn" onclick="openByManifestCode()" type="button">
                            <i class="ti ti-qrcode"></i> Charger
                        </button>
                        {{-- bouton caméra auto-injecté --}}
                    </div>
                    <div style="font-size:11px;color:#94a3b8;margin-top:5px;font-weight:600">
                        Scannez le QR code ou le code-barres imprimé sur la fiche du lot
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($selectedSession)

        {{-- PROGRESSION --}}
        <div class="tf-stats">
            <div class="tf-stat hub">
                <div class="tf-stat-icon"><i class="ti ti-packages"></i></div>
                <div class="tf-stat-val">{{ $scannedCount }}</div>
                <div class="tf-stat-label">Colis scannés</div>
                <div class="tf-stat-sub">Sur {{ $targetCount }} attendus</div>
            </div>
            <div class="tf-stat {{ $progress >= 100 ? 'ok' : 'warn' }}">
                <div class="tf-stat-icon"><i class="ti ti-percentage"></i></div>
                <div class="tf-stat-val">{{ $progress }}%</div>
                <div class="tf-stat-label">Progression</div>
            </div>
            <div class="tf-stat err">
                <div class="tf-stat-icon"><i class="ti ti-alert-triangle"></i></div>
                <div class="tf-stat-val">{{ (int)$selectedSession->error_count }}</div>
                <div class="tf-stat-label">Erreurs scan</div>
                <div class="tf-stat-sub">Mauvais lot ou inconnu</div>
            </div>
            <div class="tf-stat blue">
                <div class="tf-stat-icon"><i class="ti ti-map-pin"></i></div>
                <div class="tf-stat-val">{{ $selectedSession->manifest?->destination_name }}</div>
                <div class="tf-stat-label">Destination lot</div>
                <div class="tf-stat-sub">{{ $selectedSession->manifest?->manifest_type === 'return' ? 'Retour hub' : 'Livraison' }}</div>
            </div>
        </div>

        {{-- BARRE DE PROGRESSION --}}
        <div class="tf-card">
            <div class="tf-card-body">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                    <span style="font-size:13px;font-weight:700;color:#374151">Remplissage du lot</span>
                    <span style="font-size:13px;font-weight:800;color:{{ $progress >= 100 ? 'var(--t-ok)' : 'var(--t-hub)' }}">{{ $scannedCount }} / {{ $targetCount }} colis</span>
                </div>
                <div class="tf-progress">
                    <div class="tf-progress-bar {{ $progress >= 100 ? 'ok' : '' }}" style="width:{{ $progress }}%"></div>
                </div>
            </div>
        </div>

        @if($selectedSession->status === 'open')
        <div class="tf-grid tf-grid-2" style="align-items:start">

            {{-- ZONE SCAN --}}
            <div class="tf-card">
                <div class="tf-card-head">
                    <div>
                        <h3><i class="ti ti-scan" style="margin-right:6px;color:var(--t-hub2)"></i>Scanner un colis</h3>
                        <p>
                            Lot : #{{ $selectedSession->manifest?->number }}
                            @if($selectedSession->manifest?->via_hub && $selectedSession->manifest?->final_destination_name)
                                <i class="ti ti-arrow-right" style="color:#94a3b8;font-size:11px"></i>
                                <span style="color:#ea580c">{{ $selectedSession->manifest->destination_name }}</span>
                                <i class="ti ti-arrow-right" style="color:#94a3b8;font-size:11px"></i>
                                <strong style="color:#4f46e5">{{ $selectedSession->manifest->final_destination_name }}</strong>
                                <span style="font-size:10px;background:#ede9fe;color:#4f46e5;border-radius:4px;padding:1px 6px;margin-left:4px">via Sousse</span>
                            @else
                                → {{ $selectedSession->manifest?->destination_name }}
                            @endif
                        </p>
                    </div>
                </div>
                <div class="tf-card-body">
                    <div class="tf-scan-zone" style="margin-bottom:14px">
                        <i class="ti ti-scan"></i>
                        <h3>Pointez le scanner sur le colis</h3>
                        <p>Le scan s'enregistre automatiquement. Utilisez un pistolet scan ou saisissez manuellement.</p>
                    </div>

                    <form method="POST" action="{{ route('admin.transfers.sessions.scan', $selectedSession->id) }}" id="scanForm">
                        @csrf
                        <div style="display:flex;gap:8px;flex-wrap:wrap" data-izo-scan-wrap>
                            <input
                                class="tf-field"
                                style="flex:1;min-width:0;font-size:16px;min-height:50px"
                                name="scanned_value"
                                id="scanInput"
                                placeholder="Code colis ou ID commande..."
                                autofocus
                                data-izo-scan
                                data-izo-scan-autosubmit="true"
                                data-izo-scan-refocus="true">
                            <button class="tf-btn primary" type="submit" style="min-height:50px;padding:0 22px">
                                <i class="ti ti-check"></i> OK
                            </button>
                            {{-- Bouton caméra auto-injecté par IzoScan --}}
                        </div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:6px;font-weight:600">
                            Douchette, caméra mobile ou saisie manuelle — scan automatique après validation
                        </div>
                    </form>

                    {{-- Après scan : accès direct au chargement --}}
                    @if($scannedCount > 0)
                        <div style="margin-top:16px;padding:12px;background:#f0fdf9;border:1px solid #a7f3d0;border-radius:10px">
                            <div style="font-size:12px;font-weight:700;color:#065f46;margin-bottom:8px">
                                <i class="ti ti-truck-loading"></i> Prêt à charger ? ({{ $scannedCount }} colis scannés)
                            </div>
                            <a class="tf-btn success" href="{{ route('admin.transfers.loadings.index', ['depot_id' => $selectedDepot?->id]) }}" style="font-size:12px;min-height:34px">
                                <i class="ti ti-truck"></i> Aller au chargement camion
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            {{-- DERNIERS SCANS --}}
            <div class="tf-card">
                <div class="tf-card-head">
                    <h3><i class="ti ti-list-check" style="margin-right:6px"></i>Derniers scans</h3>
                </div>
                <div class="tf-table-wrap">
                    <table class="tf-table">
                        <thead>
                            <tr>
                                <th>Commande</th>
                                <th>Client</th>
                                <th>Destination</th>
                                <th>Heure</th>
                                <th>Résultat</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($selectedSession->events as $event)
                            <tr>
                                <td><span class="tf-ref">#CMD-{{ $event->order?->id ? str_pad($event->order->id, 4, '0', STR_PAD_LEFT) : '?' }}</span></td>
                                <td>{{ $event->order?->client_name ?: $event->scanned_value }}</td>
                                <td>{{ $event->order?->city ?: '-' }}</td>
                                <td style="white-space:nowrap;color:#64748b">{{ optional($event->scanned_at)->format('H:i:s') }}</td>
                                <td>
                                    @if($event->result === 'ok')
                                        <span class="tf-badge ok"><i class="ti ti-check"></i> OK</span>
                                    @else
                                        <span class="tf-badge err"><i class="ti ti-x"></i> Erreur</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="tf-table-empty"><i class="ti ti-scan"></i><br>Aucun scan enregistré.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @else
            <div class="tf-alert info">
                <i class="ti ti-lock" style="font-size:18px"></i>
                <div>
                    <strong>Session clôturée</strong> — Cette session de scan est terminée. {{ $scannedCount }} colis enregistrés.
                    <a href="{{ route('admin.transfers.loadings.index', ['depot_id' => $selectedDepot?->id]) }}" style="color:var(--t-hub);font-weight:700;margin-left:8px">
                        Créer un chargement <i class="ti ti-arrow-right"></i>
                    </a>
                </div>
            </div>
        @endif

    @else
        {{-- Pas de session ouverte --}}
        <div class="tf-card">
            <div class="tf-card-body" style="text-align:center;padding:48px">
                <div style="width:72px;height:72px;border-radius:20px;background:#ede9fe;display:grid;place-items:center;margin:0 auto 16px;font-size:32px;color:var(--t-hub2)">
                    <i class="ti ti-scan"></i>
                </div>
                <h3 style="font-size:18px;font-weight:700;color:#1e293b;margin:0 0 8px">Aucune session active</h3>
                <p style="font-size:13px;color:#64748b;font-weight:500;max-width:360px;margin:0 auto">
                    Sélectionnez un lot dans la liste ci-dessus ou scannez le code-barres d'un lot pour démarrer la session.
                </p>
                <a class="tf-btn primary" href="{{ route('admin.transfers.manifests.index', ['depot_id' => $selectedDepot?->id]) }}" style="margin-top:20px;display:inline-flex">
                    <i class="ti ti-plus"></i> Créer un lot d'abord
                </a>
            </div>
        </div>
    @endif
</div>

<script>
function openByManifestCode() {
    let code = (document.getElementById('manifestScanInput')?.value || '').trim();
    if (!code) { alert('Saisissez ou scannez un code de lot.'); return; }

    // Supprimer le '#' éventuel (scan QR imprime parfois "#MNF-006")
    code = code.replace(/^#/, '').toUpperCase();

    // 1) Chercher dans la dropdown (rapide, pas de requête serveur)
    const sel = document.querySelector('select[name="manifest_id"]');
    if (sel) {
        const opts = Array.from(sel.options);
        const match = opts.find(o => o.text.toUpperCase().includes(code));
        if (match && match.value) {
            sel.value = match.value;
            sel.closest('form').submit();
            return;
        }
    }

    // 2) Pas dans la dropdown → envoyer le code au serveur qui cherche par numéro
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '{{ route('admin.transfers.sessions.store') }}';
    form.style.display = 'none';
    form.innerHTML = `
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <input type="hidden" name="depot_id" value="{{ $selectedDepot?->id ?? '' }}">
        <input type="hidden" name="manifest_code" value="${code}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// IzoScan gère le focus et la soumission automatique
</script>
@include('admin.transfers._scan_sounds')
@endsection
