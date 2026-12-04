<?php

namespace App\Http\Controllers\Magasinier;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Services\Cash\DepotCashRegisterService;
use App\Services\Settings\AppSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MagasinierScanController extends Controller
{
    public function __construct(
        private readonly DepotCashRegisterService $depotService,
        private readonly AppSettingsService       $settings,
    ) {}

    public function index(Request $request): View
    {
        $user       = $request->user();
        $depot      = $this->depotService->resolveDepotForUser($user);
        $depotLabels = $this->depotLabels($depot);

        // Scans d'aujourd'hui dans ce dépôt (enregistrés via historique)
        $recentScans = OrderHistory::query()
            ->where('action', 'depot_scan_reception')
            ->where('actor_id', $user->id)
            ->whereDate('created_at', today())
            ->latest()
            ->limit(50)
            ->with('order')
            ->get();

        return view('magasinier.scan-depot', [
            'selectedDepot'  => $depot,
            'depotLabels'    => $depotLabels,
            'recentScans'    => $recentScans,
            'appSettings'    => $this->settings->all(),
        ]);
    }

    public function scan(Request $request): RedirectResponse
    {
        $user  = $request->user();
        $depot = $this->depotService->resolveDepotForUser($user);

        if (! $depot) {
            return back()->with('error', 'Aucun depot assigne a votre compte.');
        }

        $validated = $request->validate([
            'scan_value' => ['required', 'string', 'max:255'],
        ]);

        $value = trim($validated['scan_value']);
        $order = $this->findOrder($value);

        if (! $order) {
            $decoded = $this->decodeAzerty($value);
            $hint    = ($decoded !== $value)
                ? " (décodé AZERTY → {$decoded}). Vérifiez que le layout clavier de la douchette correspond à celui du système."
                : '. Vérifiez le code ou essayez une saisie manuelle.';

            return back()->with('error', "Colis introuvable pour le code : {$value}{$hint}")->withInput();
        }

        // Vérifier que la commande appartient bien à ce dépôt
        $depotLabels = $this->depotLabels($depot);
        $wrongDepot  = $depotLabels && ! in_array($order->current_depot, $depotLabels, true);

        // Marquer la réception physique au dépôt (même si colis d'origine différente)
        $previousStatus = $order->order_status;
        $previousDepot  = $order->current_depot;
        $order->forceFill([
            'order_status'  => 'Au dépôt',
            'current_depot' => $depot->displayLabel() ?: $depot->name,
        ])->save();

        OrderHistory::query()->create([
            'order_id'    => $order->id,
            'actor_id'    => $user->id,
            'action'      => 'depot_scan_reception',
            'title'       => 'Reception scan depot',
            'description' => sprintf(
                'Colis recu au depot %s par %s (ancien statut: %s%s)',
                $depot->name,
                $user->name,
                $previousStatus,
                $wrongDepot ? " — colis initialement affecte a « {$previousDepot} »" : ''
            ),
        ]);

        $ref = $this->ref($order);
        if ($wrongDepot) {
            return back()->with('success', "{$ref} — recu (colis transféré depuis « {$previousDepot} » → dépôt mis à jour). Statut : Au dépôt.");
        }
        return back()->with('success', "{$ref} — recu au depot. Statut : Au dépôt.");
    }

    // -----------------------------------------------------------------------

    private function findOrder(string $value): ?Order
    {
        $candidates = collect([$value, $this->decodeAzerty($value)])
            ->unique()
            ->values();

        foreach ($candidates as $v) {
            if (ctype_digit($v)) {
                $order = Order::find((int) $v);
                if ($order) {
                    return $order;
                }
            }

            $order = Order::query()
                ->where('external_barcode', $v)
                ->orWhere('integration_barcode', $v)
                ->first();

            if ($order) {
                return $order;
            }
        }

        return null;
    }

    /**
     * Convertit un scan AZERTY (douchette QWERTY + layout OS AZERTY) en valeur réelle.
     * Ex: "àààà&àà_é&_"" → "000010082183"
     */
    private function decodeAzerty(string $value): string
    {
        static $map = [
            'à' => '0', '&' => '1', 'é' => '2', '"' => '3', "'" => '4',
            '(' => '5', 'è' => '7', '_' => '8', 'ç' => '9', ')' => '-',
            // La touche 6 QWERTY → '-' en AZERTY; on la décode en '6'
            // uniquement si le code ne contient QUE des chars AZERTY numériques
        ];

        // Détecter si la valeur est clairement issue d'un layout AZERTY
        // (contient au moins un caractère exclusivement AZERTY numérique)
        $azerty_only = ['à', 'é', 'è', 'ç', '"', "'", '(', ')'];
        $hasAzerty   = collect($azerty_only)->some(fn ($c) => str_contains($value, $c));

        if (! $hasAzerty) {
            return $value;
        }

        // Décoder — inclut '-'→'6' car le layout AZERTY fait que la touche 6
        // du scanner produit '-' au lieu de '6'
        $fullMap = array_merge($map, ['-' => '6']);

        return strtr($value, $fullMap);
    }

    private function depotLabels(?\App\Models\Depot $depot): array
    {
        if (! $depot) {
            return [];
        }

        return collect([$depot->displayLabel(), $depot->name])
            ->filter(fn (?string $l) => filled($l))
            ->unique()
            ->values()
            ->all();
    }

    private function ref(Order $order): string
    {
        return '#CMD-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    }
}
