<?php

namespace App\Http\Controllers\Admin\Transfers;

use App\Http\Controllers\Controller;
use App\Services\Transfers\TransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TransferController extends Controller
{
    public function __construct(private readonly TransferService $transfers)
    {
    }

    public function manifests(Request $request): View
    {
        return view('admin.transfers.manifests', $this->transfers->manifestsPageData(
            $request->user(),
            $request->only(['depot_id', 'q', 'status', 'destination', 'type'])
        ));
    }

    public function storeManifest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'depot_id' => ['nullable', 'integer', 'exists:depots,id'],
            'origin_depot_id' => ['nullable', 'integer', 'exists:depots,id'],
            'manifest_type' => ['required', Rule::in(['delivery', 'return'])],
            'destination_name' => ['required', 'string', 'max:255'],
            'manifest_date' => ['required', 'date'],
            'bags_count' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        try {
            $manifest = $this->transfers->createManifest($request->user(), $validated);
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        // Auto-redirect to scan session after manifest creation
        return redirect()
            ->route('admin.transfers.sessions.index', array_filter([
                'depot_id' => $request->integer('depot_id') ?: null,
            ]))
            ->with('success', "Manifeste {$manifest->number} cree. Ouvrez une session scan pour commencer.");
    }

    public function sessions(Request $request): View
    {
        return view('admin.transfers.sessions', $this->transfers->sessionsPageData(
            $request->user(),
            $request->only(['depot_id', 'session_id'])
        ));
    }

    public function openSession(Request $request): RedirectResponse
    {
        // Accepte manifest_code (scan QR) en plus de manifest_id (select dropdown)
        if (! $request->filled('manifest_id') && $request->filled('manifest_code')) {
            $code = $this->cleanTransferScanCode((string) $request->input('manifest_code'));
            $manifest = \App\Models\TransferManifest::where('number', $code)->first();
            if (! $manifest) {
                return back()->withInput()->with('error', "Manifeste « {$code} » introuvable. Vérifiez le code QR.");
            }
            $request->merge(['manifest_id' => $manifest->id]);
        }

        $validated = $request->validate([
            'depot_id' => ['nullable', 'integer', 'exists:depots,id'],
            'manifest_id' => ['required', 'integer', 'exists:transfer_manifests,id'],
        ]);

        try {
            $session = $this->transfers->openSession($request->user(), $validated);
        } catch (RuntimeException $exception) {
            // Si le manifeste est clôturé (scan terminé) → rediriger vers chargement
            $manifestId = (int) ($validated['manifest_id'] ?? 0);
            if ($manifestId > 0) {
                $manifest = \App\Models\TransferManifest::find($manifestId);
                if ($manifest && $manifest->status === 'closed') {
                    return redirect()
                        ->route('admin.transfers.loadings.index', array_filter([
                            'depot_id'    => $request->integer('depot_id') ?: null,
                            'manifest_id' => $manifest->id,
                        ]))
                        ->with('success', "Manifeste {$manifest->number} — scan terminé ({$manifest->total_parcels} colis). Créez le bon de chargement.");
                }
            }
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.transfers.sessions.index', array_filter([
                'depot_id' => $request->integer('depot_id') ?: null,
                'session_id' => $session->id,
            ]))
            ->with('success', 'Session scan ouverte.');
    }

    public function scanSession(Request $request, int $session): RedirectResponse
    {
        $validated = $request->validate([
            'scanned_value' => ['required', 'string', 'max:255'],
        ]);

        try {
            $result = $this->transfers->scanIntoSession($request->user(), $session, $validated['scanned_value']);
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function closeSession(Request $request, int $session): RedirectResponse
    {
        try {
            $this->transfers->closeSession($request->user(), $session);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Session scan clôturée. Rendez-vous sur la page Chargement camion pour créer le bon de départ.');
    }

    public function loadings(Request $request): View
    {
        return view('admin.transfers.loadings', $this->transfers->loadingsPageData(
            $request->user(),
            $request->only(['depot_id', 'manifest_id', 'loading_id'])
        ));
    }

    public function storeLoading(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'depot_id' => ['nullable', 'integer', 'exists:depots,id'],
            'source_depot_id' => ['nullable', 'integer', 'exists:depots,id'],
            'destination_name' => ['required', 'string', 'max:255'],
            'is_leg2' => ['nullable', 'boolean'],
            'driver_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'driver_name' => ['nullable', 'string', 'max:255'],
            'driver_cin' => ['nullable', 'string', 'max:50'],
            'truck_registration' => ['required', 'string', 'max:80'],
            'departure_date' => ['required', 'date'],
        ]);

        try {
            $loading = $this->transfers->createLoading($request->user(), $validated);
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.transfers.loadings.index', array_filter([
                'depot_id' => $request->integer('depot_id') ?: null,
                'loading_id' => $loading->id,
            ]))
            ->with('success', "Bon {$loading->number} créé. Scannez maintenant les QR/codes-barres des manifestes à charger.");
    }

    public function scanLoadingManifest(Request $request, int $loading): RedirectResponse
    {
        $validated = $request->validate([
            'scanned_value' => ['required', 'string', 'max:255'],
        ]);

        try {
            $result = $this->transfers->scanManifestIntoLoading($request->user(), $loading, $validated['scanned_value']);
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function closeLoading(Request $request, int $loading): RedirectResponse
    {
        try {
            $closed = $this->transfers->closeLoading($request->user(), $loading);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Chargement {$closed->number} clôturé. Camion en route vers {$closed->destination_name}.");
    }

    public function updateLoadingStatus(Request $request, int $loading): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['loading', 'en_route', 'arrived'])],
        ]);

        try {
            $this->transfers->updateLoadingStatus($request->user(), $loading, $validated['status']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Statut chargement mis a jour.');
    }

    public function unloading(Request $request): View
    {
        return view('admin.transfers.unloading', $this->transfers->unloadingPageData(
            $request->user(),
            $request->only(['depot_id', 'loading_id'])
        ));
    }

    public function scanUnloading(Request $request, int $loading): RedirectResponse
    {
        $validated = $request->validate([
            'scanned_value' => ['required', 'string', 'max:255'],
        ]);

        try {
            $result = $this->transfers->scanUnload($request->user(), $loading, $validated['scanned_value']);
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function finalizeUnloading(Request $request, int $loading): RedirectResponse
    {
        try {
            $result = $this->transfers->finalizeUnloading($request->user(), $loading);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($result['is_hub_escale'] ?? false) {
            $finalDest = $result['final_destination'] ?? '?';
            return back()->with(
                'success',
                sprintf(
                    '✅ Escale Sousse validée. %d/%d colis confirmés. En attente du Leg 2 vers %s.',
                    $result['unloaded'],
                    $result['loaded'],
                    $finalDest
                )
            );
        }

        return back()->with(
            'success',
            sprintf(
                'Déchargement clôturé. %d chargés, %d déchargés, %d manquant(s).',
                $result['loaded'],
                $result['unloaded'],
                $result['missing']
            )
        );
    }

    /**
     * Routeur universel — scan QR d'un manifeste depuis n'importe quelle étape.
     * Détermine automatiquement l'étape en cours et redirige vers la bonne page.
     *
     * Flux : Scan → Chargement Leg 1 → Déchargement Sousse (escale)
     *                → Chargement Leg 2 → Déchargement destination finale
     */
    public function scanManifestRedirect(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scan_code' => ['required', 'string', 'max:100'],
            'depot_id'  => ['nullable', 'integer', 'exists:depots,id'],
        ]);

        $code    = $this->cleanTransferScanCode((string) $validated['scan_code']);
        $depotId = $request->integer('depot_id') ?: null;

        // ── Code de chargement (CHG-XXX) → déchargement direct ──────────────
        $loading = \App\Models\TransferLoading::where('number', $code)
            ->with('manifest')
            ->first();
        if ($loading) {
            return redirect()->route('admin.transfers.unloading.index', array_filter([
                'depot_id'   => $depotId,
                'loading_id' => $loading->id,
            ]))->with('success', "Bon {$loading->number} ouvert pour déchargement.");
        }

        // ── Code de manifeste (MNF-XXX) → routeur intelligent ───────────────
        $manifest = \App\Models\TransferManifest::where('number', $code)
            ->with(['leg1Loading', 'leg2Loading', 'originDepot', 'destinationDepot'])
            ->first();

        if (! $manifest) {
            return back()->with('error', "Aucun manifeste ou bon de chargement trouvé pour « {$code} ».");
        }

        // Corriger le manifeste si route mal calculée (ex: via_hub manquant)
        $manifest = $this->transfers->prepareManifest($manifest);

        $leg1 = $manifest->leg1Loading;
        $leg2 = $manifest->leg2Loading;

        // ── État 1 : Scan session fermée, aucun chargement → Chargement Leg 1 ─
        if (! $leg1 && $manifest->total_parcels > 0) {
            if ($manifest->scanSessions()->where('status', 'open')->exists()) {
                return back()->with('error', "Manifeste {$manifest->number} : session scan encore ouverte. Clôturez-la avant de créer le chargement.");
            }
            if ($manifest->scanSessions()->where('status', 'closed')->exists()) {
                return redirect()->route('admin.transfers.loadings.index', array_filter([
                    'depot_id'    => $depotId,
                    'manifest_id' => $manifest->id,
                ]))->with('success', "Manifeste {$manifest->number} — {$manifest->total_parcels} colis prêts. Remplissez le bon de chargement.");
            }
            return back()->with('error', "Manifeste {$manifest->number} : scannez les colis en session scan avant de charger.");
        }

        // ── État 2 : Leg 1 actif, pas encore à l'escale → Déchargement Leg 1 ─
        if ($leg1 && $manifest->hub_unload_status !== 'hub_arrived' && $manifest->status !== 'closed') {
            return redirect()->route('admin.transfers.unloading.index', array_filter([
                'depot_id'   => $depotId,
                'loading_id' => $leg1->id,
            ]))->with('success', "Manifeste {$manifest->number} — déchargement" . ($manifest->via_hub ? " escale Sousse (Leg 1)" : "") . ".");
        }

        // ── État 3 : Escale Sousse terminée, besoin Leg 2 → Chargement Leg 2 ─
        if ($manifest->via_hub && $manifest->hub_unload_status === 'hub_arrived' && ! $leg2) {
            return redirect()->route('admin.transfers.loadings.index', array_filter([
                'depot_id'    => $depotId,
                'manifest_id' => $manifest->id,
                'leg2'        => 1,
            ]))->with('success', "Manifeste {$manifest->number} — escale Sousse validée. Créez le Leg 2 vers {$manifest->final_destination_name}.");
        }

        // ── État 4 : Leg 2 actif → Déchargement destination finale ──────────
        if ($leg2 && $leg2->status !== 'arrived') {
            return redirect()->route('admin.transfers.unloading.index', array_filter([
                'depot_id'   => $depotId,
                'loading_id' => $leg2->id,
            ]))->with('success', "Manifeste {$manifest->number} — déchargement destination finale ({$manifest->final_destination_name}).");
        }

        // ── État 5 : Clôturé → Traçabilité ───────────────────────────────────
        if ($manifest->status === 'closed') {
            return redirect()->route('admin.transfers.traceability.index', array_filter([
                'depot_id' => $depotId,
                'q'        => $manifest->number,
            ]))->with('success', "Manifeste {$manifest->number} clôturé — voici sa traçabilité.");
        }

        return back()->with('error', "Manifeste {$manifest->number} — état indéterminé ({$manifest->status}). Vérifiez son statut.");
    }
    

    /**
     * Confirmer la réception de TOUS les colis d'un chargement sans scan individuel.
     * Option rapide quand le chauffeur confirme l'intégralité du lot.
     */
    public function confirmAllUnloaded(Request $request, int $loading): RedirectResponse
    {
        try {
            $result = $this->transfers->confirmAllUnloaded($request->user(), $loading);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', "✅ {$result['confirmed']} colis confirmés reçus. Vous pouvez clôturer le déchargement.");
    }

    /**
     * Scan QR / code-barres d'un manifeste sur la page chargement camion.
     * - Si le manifeste est disponible pour un nouveau chargement → redirige vers
     *   la page chargement avec ce manifeste pré-sélectionné (?manifest_id=X)
     * - Si le manifeste a déjà un bon de chargement actif → redirige vers déchargement
     */
    public function selectManifestForLoading(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scan_code' => ['required', 'string', 'max:100'],
            'depot_id'  => ['nullable', 'integer', 'exists:depots,id'],
        ]);

        $code = $this->cleanTransferScanCode((string) $validated['scan_code']);
        $depotId = $request->integer('depot_id') ?: null;

        // Chercher le manifeste par numéro ou numéro de chargement
        $manifest = \App\Models\TransferManifest::where('number', $code)->first();

        // Accepte aussi les codes de chargement CHG-XXX (redirect vers déchargement)
        if (! $manifest) {
            $loading = \App\Models\TransferLoading::where('number', $code)->first();
            if ($loading) {
                return redirect()->route('admin.transfers.unloading.index', array_filter([
                    'depot_id'   => $depotId,
                    'loading_id' => $loading->id,
                ]))->with('success', "Bon {$loading->number} ouvert.");
            }
            return back()->with('error', "Manifeste ou chargement « {$code} » introuvable.");
        }

        // Le manifeste a-t-il déjà un chargement Leg 1 actif ?
        $existingLoading = $manifest->leg1Loading;
        if ($existingLoading) {
            // Déjà chargé → aller au déchargement
            return redirect()->route('admin.transfers.unloading.index', array_filter([
                'depot_id'   => $depotId,
                'loading_id' => $existingLoading->id,
            ]))->with('success', "Manifeste {$manifest->number} déjà chargé — bon {$existingLoading->number} ouvert.");
        }

        // Pas encore chargé → valider les prérequis avant de sélectionner

        if ($manifest->total_parcels === 0) {
            return back()->with('error', "Manifeste {$manifest->number} : aucun colis scanné. Ouvrez d'abord une session scan et scannez les colis.");
        }

        // Vérifier que la session scan est bien clôturée
        if ($manifest->scanSessions()->where('status', 'open')->exists()) {
            return back()->with('error', "Manifeste {$manifest->number} : la session de scan est encore ouverte. Clôturez-la avant de créer le chargement.");
        }

        if (! $manifest->scanSessions()->where('status', 'closed')->exists()) {
            return back()->with('error', "Manifeste {$manifest->number} : aucune session scan terminée. Complétez l'étape scan avant le chargement.");
        }

        return redirect()->route('admin.transfers.loadings.index', array_filter([
            'depot_id'    => $depotId,
            'manifest_id' => $manifest->id,
        ]))->with('success', "Manifeste {$manifest->number} sélectionné — remplissez le formulaire pour créer le bon de chargement.");
    }

    public function storeLeg2Loading(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'depot_id'          => ['nullable', 'integer', 'exists:depots,id'],
            'manifest_id'       => ['required', 'integer', 'exists:transfer_manifests,id'],
            'driver_user_id'    => ['nullable', 'integer', 'exists:users,id'],
            'driver_name'       => ['nullable', 'string', 'max:255'],
            'truck_registration'=> ['required', 'string', 'max:80'],
            'departure_date'    => ['required', 'date'],
        ]);

        $validated['is_leg2'] = true;

        try {
            $loading = $this->transfers->createLoading($request->user(), $validated);
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.transfers.unloading.index', array_filter([
                'depot_id'   => $request->integer('depot_id') ?: null,
                'loading_id' => $loading->id,
            ]))
            ->with('success', "Chargement Leg 2 #{$loading->number} créé — camion vers {$loading->destination_name}.");
    }

    public function traceability(Request $request): View|\Illuminate\Http\JsonResponse
    {
        $data = $this->transfers->traceabilityPageData(
            $request->user(),
            $request->only(['depot_id', 'q'])
        );

        if ($request->expectsJson() || $request->boolean('json')) {
            $order = $data['traceOrder'] ?? null;
            if (!$order) {
                return response()->json(['found' => false]);
            }
            $historyItems = collect($order['timeline'] ?? [])
                ->sortByDesc(fn (array $item) => $item['created_at'] ?? '')
                ->take(30)
                ->values()
                ->all();

            // Livreur actif = dernier runsheet en cours ou ouvert
            $runsheets = collect($order['runsheets'] ?? []);
            $activeRunsheet = $runsheets->firstWhere('status', 'open')
                ?? $runsheets->firstWhere('status', 'in_progress')
                ?? $runsheets->first();

            $loadings = collect($order['loadings'] ?? []);

            return response()->json([
                'found' => true,
                'order' => [
                    'id' => $order['order']->id,
                    'client_name' => $order['order']->client_name,
                    'phone' => $order['order']->phone,
                    'city' => $order['order']->city,
                    'address' => $order['order']->address ?? '',
                    'current_status' => $order['current_status'],
                    'current_depot' => $order['order']->current_depot ?? '',
                    'destination' => $order['destination'] ?? $order['order']->city,
                    'voyage_number' => $order['voyage_number'] ?? null,
                    'driver_name' => $order['driver_name'] ?? null,
                    'truck_registration' => $order['truck_registration'] ?? null,
                    'delivery_driver' => $activeRunsheet['driver'] ?? null,
                    'delivery_driver_phone' => $activeRunsheet['driver_phone'] ?? null,
                    'total' => $order['order']->total ?? 0,
                    'payment_status' => $order['order']->payment_status ?? '',
                    'external_barcode' => $order['order']->external_barcode ?? '',
                ],
                'loadings'  => $loadings->values()->all(),
                'runsheets' => $runsheets->values()->all(),
                'timeline'  => $order['timeline'] ?? [],
                'history'   => $historyItems,
            ]);
        }

        return view('admin.transfers.traceability', $data);
    }

    public function discrepancies(Request $request): View
    {
        return view('admin.transfers.discrepancies', $this->transfers->discrepanciesPageData(
            $request->user(),
            $request->only(['depot_id', 'status', 'type', 'q'])
        ));
    }

    public function updateDiscrepancyStatus(Request $request, int $discrepancy): RedirectResponse
    {
        $validated = $request->validate([
            'investigation_status' => ['required', Rule::in(['investigating', 'corrected', 'found', 'closed'])],
        ]);

        try {
            $this->transfers->updateDiscrepancyStatus($request->user(), $discrepancy, $validated['investigation_status']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Statut investigation mis a jour.');
    }

    public function history(Request $request): View
    {
        return view('admin.transfers.history', $this->transfers->historyPageData(
            $request->user(),
            $request->only(['depot_id', 'q'])
        ));
    }

    public function runsheetTransfer(Request $request): View
    {
        return view('admin.transfers.runsheet-transfer', $this->transfers->runsheetTransferData(
            $request->user(),
            $request->only(['depot_id'])
        ));
    }

    public function printManifest(Request $request, int $manifest): \Illuminate\View\View
    {
        $manifestModel = \App\Models\TransferManifest::with([
            'originDepot:id,name,code',
            'destinationDepot:id,name,code',
            'creator:id,name',
            'orders',
        ])->findOrFail($manifest);

        $barcodeHtml = '';
        try {
            $generator = new \Picqer\Barcode\BarcodeGeneratorSVG();
            $barcodeHtml = $generator->getBarcode($manifestModel->number, $generator::TYPE_CODE_128, 2, 60);
        } catch (\Throwable) {}

        $qrSvg = '';
        try {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(120),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            );
            $writer = new \BaconQrCode\Writer($renderer);
            $qrSvg = $writer->writeString($manifestModel->number);
        } catch (\Throwable) {}

        $originLabel = $manifestModel->originDepot?->displayLabel()
            ?: ($manifestModel->originDepot?->name ?: 'Depot origine');
        $hubCity = 'Sousse';
        $destinationName = (string) $manifestModel->destination_name;
        $isOriginHub = str_contains(mb_strtolower((string) ($manifestModel->originDepot?->name ?? '')), mb_strtolower($hubCity));
        $isDestinationHub = mb_strtolower($destinationName) === mb_strtolower($hubCity);
        $routeLabel = ($manifestModel->manifest_type === 'return' || $isOriginHub || $isDestinationHub)
            ? $originLabel . ' -> ' . $destinationName
            : $originLabel . ' -> ' . $hubCity . ' -> ' . $destinationName;
        $transferLabel = $manifestModel->manifest_type === 'return' ? 'Transfert retour' : 'Transfert livraison';

        return view('admin.transfers.print-manifest', [
            'manifest' => $manifestModel,
            'barcodeHtml' => $barcodeHtml,
            'qrSvg' => $qrSvg,
            'routeLabel' => $routeLabel,
            'transferLabel' => $transferLabel,
            'hubCity' => $hubCity,
            'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
        ]);
    }

    private function cleanTransferScanCode(string $value): string
    {
        $code = strtoupper(trim($value));
        $code = ltrim($code, '#');

        $code = strtr($code, [
            '?' => 'M',
            ')' => '-',
            'Å' => '0',
            'À' => '0',
            '&' => '1',
            'É' => '2',
            '"' => '3',
            "'" => '4',
            '(' => '5',
            'È' => '7',
            '_' => '8',
            'Ç' => '9',
        ]);

        if (preg_match('/MNF[-\s]?(\d+)/i', $code, $m)) {
            return 'MNF-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
        }

        if (preg_match('/CHG[-\s]?(\d+)/i', $code, $m)) {
            return 'CHG-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
        }

        return $code;
    }

}
