<?php

namespace App\Services\Shipper;

use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\PaymentOperation;
use App\Models\ReturnOperation;
use App\Models\User;
use App\Services\Drivers\ShipperService;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class ShipperPortalService
{
    public function __construct(
        private readonly ShipperService $shippers,
        private readonly OrderWorkflowService $orderWorkflow,
    ) {
    }

    public function dashboardData(User $shipper): array
    {
        $this->ensureShipperPortalAccess($shipper);
        $base = $this->ordersQuery($shipper);
        $returnStatuses = $this->returnStatuses();

        $countByStatus = fn (string $status): int => (clone $base)->where('order_status', $status)->count();
        $sumByStatus = fn (string $status): float => (float) (clone $base)->where('order_status', $status)->sum('total');

        $returnsQuery = (clone $base)->whereIn('order_status', $returnStatuses);
        $deliveredTodayQuery = (clone $base)
            ->where('order_status', 'Livré')
            ->whereDate('updated_at', today());
        $cashTodayTotal = (float) $deliveredTodayQuery->sum('total');
        $cashTodayNet = (float) (clone $deliveredTodayQuery)
            ->get(['total', 'shipper_delivered_rate', 'shipper_tax_rate'])
            ->sum(function (Order $order) {
                return (float) $order->total
                    - (float) ($order->shipper_delivered_rate ?? 0)
                    - (float) ($order->shipper_tax_rate ?? 0);
            });

        $cashTodayOrders = (clone $deliveredTodayQuery)
            ->latest('updated_at')
            ->latest('id')
            ->get([
                'id',
                'client_name',
                'city',
                'locality',
                'total',
                'shipper_delivered_rate',
                'shipper_tax_rate',
                'updated_at',
            ]);

        $cashTodayTotal = (float) $cashTodayOrders->sum('total');
        $cashTodayNet = (float) $cashTodayOrders->sum(fn (Order $order) => $this->shipperNetAmount($order));

        $summary = [
            'totalOrders' => (clone $base)->count(),
            'totalAmount' => (float) (clone $base)->sum('total'),

            'pending' => $countByStatus('En attente'),
            'pendingTotal' => $sumByStatus('En attente'),

            'receivedDepot' => $countByStatus('Au dépôt'),
            'receivedDepotTotal' => $sumByStatus('Au dépôt'),

            'inDelivery' => $countByStatus('En livraison'),
            'inDeliveryTotal' => $sumByStatus('En livraison'),

            'receivedShipper' => $countByStatus('Au dépôt'),
            'receivedShipperTotal' => $sumByStatus('Au dépôt'),
            'unpaidDelivered' => (clone $base)->where('order_status', 'Livré')->where('payment_status', '!=', 'Payé')->count(),
            'unpaidDeliveredTotal' => (float) (clone $base)->where('order_status', 'Livré')->where('payment_status', '!=', 'Payé')->sum('total'),

            'deliveredPaid' => $countByStatus('Livré'),
            'deliveredPaidTotal' => $sumByStatus('Livré'),

            'toVerify' => $countByStatus('À vérifier'),
            'toVerifyTotal' => $sumByStatus('À vérifier'),

            'returns' => (clone $returnsQuery)->count(),
            'returnsTotal' => (float) (clone $returnsQuery)->sum('total'),

            'paidOrders' => (clone $base)->where('payment_status', 'Payé')->count(),
            'paidTotal' => (float) (clone $base)->where('payment_status', 'Payé')->sum('total'),
            'clientCashCollected' => (float) (clone $base)->where('payment_status', 'Payé')->sum('total'),
            'shipperNet' => (float) PaymentOperation::query()->where('shipper_id', $shipper->id)->sum('shipper_payment'),
            'openPaymentLots' => (int) PaymentOperation::query()->where('shipper_id', $shipper->id)->where('status', 'open')->count(),
            'openReturnLots' => (int) ReturnOperation::query()->where('shipper_id', $shipper->id)->where('status', 'open')->count(),
            'cashTodayOrders' => (int) $cashTodayOrders->count(),
            'cashTodayTotal' => $cashTodayTotal,
            'cashTodayNet' => $cashTodayNet,
            'cashTodayHistory' => $cashTodayOrders->map(fn (Order $order, int $index) => [
                'index' => $index + 1,
                'order_id' => $order->id,
                'client_name' => $order->client_name,
                'city' => $order->city,
                'locality' => $order->locality,
                'amount' => (float) $order->total,
                'net_amount' => $this->shipperNetAmount($order),
                'updated_at' => optional($order->updated_at)->format('d/m/Y H:i:s'),
            ])->values()->all(),
        ];

        // 1. Dernier lot Finance officiel de l'expéditeur connecté
        // Important : le dashboard ne recalcule plus les montants avec un délai de grâce.
        // Il affiche exactement les montants figés dans PaymentOperation / order_payment_operation.
        $latestPayment = PaymentOperation::query()
            ->where('shipper_id', $shipper->id)
            ->with(['shipper', 'orders'])
            ->latest('opened_at')
            ->latest('id')
            ->first();

        if ($latestPayment) {
            $financeSummary = method_exists($latestPayment, 'financialSummary')
                ? $latestPayment->financialSummary($shipper)
                : [
                    'orders_count' => (int) $latestPayment->orders_count,
                    'total_amount' => (float) $latestPayment->total_amount,
                    'delivery_fees' => (float) $latestPayment->delivery_fees,
                    'return_fees' => (float) $latestPayment->return_fees,
                    'source_withholding' => (float) $latestPayment->source_withholding,
                    'extra_fee' => 0.0,
                    'stamp_fee' => 0.0,
                    'total_fees' => (float) $latestPayment->delivery_fees + (float) $latestPayment->return_fees + (float) $latestPayment->source_withholding,
                    'shipper_payment' => (float) $latestPayment->shipper_payment,
                ];

            $baseDate = $latestPayment->paid_at
                ?: $latestPayment->closed_at
                ?: $latestPayment->opened_at
                ?: $latestPayment->created_at
                ?: now();

            $depotName = $shipper->depots->first()?->name ?? 'Dépôt Wassili Route';
            $payType = match($shipper->shipper_payment_type) {
                'especes' => 'Espèces',
                'virement' => 'Virement',
                'cheque' => 'Chèque',
                default => 'Virement'
            };

            $latestPaymentData = [
                'exists' => true,
                'id' => $latestPayment->id,
                'status' => $latestPayment->status,
                'shipper_accepted_at' => $latestPayment->shipper_accepted_at,
                'expected_date' => optional($baseDate)->format('d/m/Y'),
                'payment_method' => trim(($latestPayment->payment_method ?: $payType) . ' - ' . $depotName, ' -'),
                'total_amount' => $financeSummary['total_amount'],
                'graceCount' => 0,
                'graceAmount' => 0.0,
                'collecte' => $financeSummary['total_amount'],
                'deliveryFees' => $financeSummary['delivery_fees'],
                'returnFees' => $financeSummary['return_fees'],
                'sourceWithholding' => $financeSummary['source_withholding'],
                'extraFee' => $financeSummary['extra_fee'],
                'totalFrais' => $financeSummary['total_fees'],
                'timbre' => $financeSummary['stamp_fee'],
                'montant_a_recevoir' => $financeSummary['shipper_payment'],
            ];
        } else {
            $latestPaymentData = [
                'exists' => false,
                'id' => null,
                'status' => null,
                'shipper_accepted_at' => null,
                'expected_date' => null,
                'payment_method' => null,
                'total_amount' => 0.0,
                'graceCount' => 0,
                'graceAmount' => 0.0,
                'collecte' => 0.0,
                'deliveryFees' => 0.0,
                'returnFees' => 0.0,
                'sourceWithholding' => 0.0,
                'extraFee' => 0.0,
                'totalFrais' => 0.0,
                'timbre' => 0.0,
                'montant_a_recevoir' => 0.0,
            ];
        }

        // 2. Récupérer les statistiques réelles de Pickups
        $pickupsConfirmed = (clone $base)->where('order_status', '!=', 'En attente')->count();
        $pickupsPending = (clone $base)->where('order_status', 'En attente')->count();
        $lastConfirmedOrder = (clone $base)
            ->where('order_status', '!=', 'En attente')
            ->latest('updated_at')
            ->latest('id')
            ->first();

        $lastConfirmed = null;
        if ($lastConfirmedOrder) {
            $barcode = $lastConfirmedOrder->external_barcode 
                ?: $lastConfirmedOrder->integration_barcode 
                ?: ('#' . str_pad($lastConfirmedOrder->id, 7, '0', STR_PAD_LEFT));
            $lastConfirmed = [
                'client_name' => $lastConfirmedOrder->client_name,
                'barcode' => $barcode,
            ];
        }

        // 3. Récupérer les statistiques réelles de Retours
        $readyReturnStatuses = ['Retour', 'Retour dépôt', 'Retour final', 'Inter-retour'];
        $readyForReturnQuery = (clone $base)->whereIn('order_status', $readyReturnStatuses);
        $readyForReturnCount = $readyForReturnQuery->count();
        $lastReturnsOrders = $readyForReturnQuery
            ->latest('updated_at')
            ->latest('id')
            ->take(2)
            ->get();

        $lastReturns = [];
        foreach ($lastReturnsOrders as $rOrder) {
            $ref = $rOrder->external_barcode 
                ?: $rOrder->integration_barcode 
                ?: $rOrder->internal_reference 
                ?: ('#' . str_pad($rOrder->id, 7, '0', STR_PAD_LEFT));
            $lastReturns[] = [
                'client_name' => $rOrder->client_name,
                'reference' => $ref,
            ];
        }

        // 4. Calculer les nombres de commandes pour les 5 blocs
        $blockPending = (clone $base)->where('order_status', 'En attente')->count();
        $blockDepot = (clone $base)->where('order_status', 'Au dépôt')->count();
        $blockDelivery = (clone $base)->where('order_status', 'En livraison')->count();
        $blockDelivered = (clone $base)->where('order_status', 'Livré')->count();
        $blockCancelled = (clone $base)->where(function ($query) {
            $query->where('order_status', 'like', '%annul%')
                  ->orWhere('order_status', 'like', '%cancel%')
                  ->orWhere('order_status', 'like', '%echec%')
                  ->orWhere('order_status', 'like', '%refus%')
                  ->orWhere('sub_status', 'like', '%annul%')
                  ->orWhere('sub_status', 'like', '%cancel%')
                  ->orWhere('sub_status', 'like', '%echec%')
                  ->orWhere('sub_status', 'like', '%refus%');
        })->count();

        $statuses = (clone $base)
            ->selectRaw('order_status, COUNT(*) as orders_count')
            ->groupBy('order_status')
            ->pluck('orders_count', 'order_status')
            ->toArray();

        $recentOrders = (clone $base)
            ->latest('updated_at')
            ->latest('id')
            ->take(8)
            ->get(['id', 'client_name', 'city', 'order_status', 'payment_status', 'total', 'external_barcode', 'internal_reference', 'updated_at']);

        return [
            'shipper' => $shipper,
            'summary' => $summary,
            'statuses' => $statuses,
            'summaryCards' => $this->orderSummaryCards($shipper),
            'recentOrders' => $recentOrders,
            'performance' => $this->weeklyPerformance($shipper),
            
            // Nouveaux KPIs premium
            'latestPaymentData' => $latestPaymentData,
            'pickupsStats' => [
                'confirmed' => $pickupsConfirmed,
                'pending' => $pickupsPending,
                'last_confirmed' => $lastConfirmed,
            ],
            'returnsStats' => [
                'ready' => $readyForReturnCount,
                'last_returns' => $lastReturns,
            ],
            'statusCounts' => [
                'En attente' => $blockPending,
                'Au dépôt' => $blockDepot,
                'En livraison' => $blockDelivery,
                'Livré' => $blockDelivered,
                'Annulé' => $blockCancelled,
            ],
        ];
    }

    public function ordersPageData(User $shipper, array $filters = [], string $scope = 'all'): array
    {
        $this->ensureShipperPortalAccess($shipper);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $paymentStatus = trim((string) ($filters['payment_status'] ?? ''));
        $city = trim((string) ($filters['city'] ?? ''));
        $withIntegration = filter_var($filters['with_integration'] ?? false, FILTER_VALIDATE_BOOL);
        $openOrderId = max(0, (int) ($filters['open_order'] ?? 0));

        [$scopeStatus, $scopeMeta] = $this->scopeMeta($scope);

        $ordersQuery = $this->ordersQuery($shipper)
            ->with([
                'histories' => fn ($query) => $query->with('actor:id,name'),
                'shipper:id,name,email,phone,delivered_rate,returned_rate,tax_rate',
                'integration:id,name,short_name',
                'paymentOperations' => fn ($query) => $query
                    ->select('payment_operations.id', 'payment_operations.status', 'payment_operations.opened_at')
                    ->latest('payment_operations.opened_at')
                    ->latest('payment_operations.id'),
                'runsheets' => fn ($query) => $query
                    ->with('driver:id,name,phone')
                    ->latest('opened_at')
                    ->latest('id'),
            ]);

        if ($scopeStatus !== null) {
            $ordersQuery->where('order_status', $scopeStatus);
        }

        if ($search !== '') {
            $ordersQuery->where(function (Builder $query) use ($search): void {
                $query->where('client_name', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('city', 'like', '%' . $search . '%')
                    ->orWhere('current_depot', 'like', '%' . $search . '%')
                    ->orWhere('external_barcode', 'like', '%' . $search . '%')
                    ->orWhere('integration_barcode', 'like', '%' . $search . '%')
                    ->orWhere('internal_reference', 'like', '%' . $search . '%');

                if (is_numeric($search)) {
                    $query->orWhere('id', (int) $search);
                }
            });
        }

        if ($status === 'Annulé') {
            $ordersQuery->where(function (Builder $query) {
                $query->where('order_status', 'like', '%annul%')
                      ->orWhere('order_status', 'like', '%cancel%')
                      ->orWhere('order_status', 'like', '%echec%')
                      ->orWhere('order_status', 'like', '%refus%')
                      ->orWhere('sub_status', 'like', '%annul%')
                      ->orWhere('sub_status', 'like', '%cancel%')
                      ->orWhere('sub_status', 'like', '%echec%')
                      ->orWhere('sub_status', 'like', '%refus%');
            });
        } elseif ($status !== '' && in_array($status, $this->statusOptions(), true)) {
            $ordersQuery->where('order_status', $status);
        }

        if ($paymentStatus !== '' && in_array($paymentStatus, $this->paymentStatusOptions(), true)) {
            $ordersQuery->where('payment_status', $paymentStatus);
        }

        if ($city !== '' && in_array($city, $this->cityOptions(), true)) {
            $ordersQuery->where('city', $city);
        }

        if ($withIntegration) {
            $ordersQuery->where(function (Builder $query): void {
                $query->whereNotNull('integration_id')
                    ->orWhereNotNull('integration_barcode')
                    ->orWhereNotNull('integration_name');
            });
        }

        $filteredSummary = [
            'count' => (clone $ordersQuery)->count(),
            'total' => (float) (clone $ordersQuery)->sum('total'),
        ];

        $orders = $ordersQuery
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $orders->getCollection()->transform(function (Order $order) use ($shipper) {
            $order->shipper_can_update_price = $this->canUpdatePrice($shipper, $order);
            $order->shipper_can_delete = $this->canDeleteOrder($shipper, $order);

            return $order;
        });

        $selectedOrder = null;

        if ($openOrderId > 0) {
            $selectedOrder = $this->ordersQuery($shipper)
                ->with([
                    'histories' => fn ($query) => $query->with('actor:id,name'),
                    'shipper:id,name,email,phone,delivered_rate,returned_rate,tax_rate',
                    'integration:id,name,short_name',
                    'paymentOperations' => fn ($query) => $query
                        ->select('payment_operations.id', 'payment_operations.status', 'payment_operations.opened_at')
                        ->latest('payment_operations.opened_at')
                        ->latest('payment_operations.id'),
                    'runsheets' => fn ($query) => $query
                        ->with('driver:id,name,phone')
                        ->latest('opened_at')
                        ->latest('id'),
                ])
                ->find($openOrderId);

            if ($selectedOrder) {
                $selectedOrder->shipper_can_update_price = $this->canUpdatePrice($shipper, $selectedOrder);
                $selectedOrder->shipper_can_delete = $this->canDeleteOrder($shipper, $selectedOrder);
            }
        }

        return [
            'orders' => $orders,
            'ordersPayload' => $orders->getCollection()->map(fn (Order $order) => $this->serializeShipperOrder($order))->values(),
            'selectedOrder' => $selectedOrder,
            'summaryCards' => $this->orderSummaryCards($shipper),
            'scope' => $scope,
            'scopeMeta' => $scopeMeta,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'city' => $city,
                'with_integration' => $withIntegration,
            ],
            'filteredSummary' => $filteredSummary,
            'statusOptions' => $this->statusOptions(),
            'paymentStatusOptions' => $this->paymentStatusOptions(),
            'packageTypeOptions' => $this->packageTypeOptions(),
            'cityOptions' => $this->cityOptions(),
            'importTemplateColumns' => $this->importTemplateColumns(),
            'activeShipper' => $shipper,
            'openOrderId' => $openOrderId > 0 ? $openOrderId : null,
            'initialOrderPayload' => $selectedOrder ? $this->serializeShipperOrder($selectedOrder) : null,
        ];
    }

    public function importOrders(User $shipper, UploadedFile $file): array
    {
        $this->ensureShipperPortalAccess($shipper);

        return $this->orderWorkflow->import($file, [
            'default_shipper_id' => $shipper->id,
        ]);
    }

    public function importTemplateColumns(): array
    {
        return [
            [
                'header' => 'nom_client',
                'label' => 'Nom client',
                'required' => true,
                'example' => 'Sarra Ben Salem',
                'help' => 'Nom complet du destinataire.',
            ],
            [
                'header' => 'telephone',
                'label' => 'Telephone client',
                'required' => true,
                'example' => '22111222',
                'help' => 'Numero principal joignable.',
            ],
            [
                'header' => 'telephone_2',
                'label' => 'Telephone client secondaire',
                'required' => false,
                'example' => '99112233',
                'help' => 'Ajoute un numero de secours dans la note privee.',
            ],
            [
                'header' => 'ville',
                'label' => 'Gouvernorat destination',
                'required' => true,
                'example' => 'Tunis',
                'help' => 'Doit correspondre a un gouvernorat de la plateforme.',
            ],
            [
                'header' => 'localite',
                'label' => 'Ville / zone',
                'required' => false,
                'example' => 'El Menzah',
                'help' => 'Zone ou delegation de livraison.',
            ],
            [
                'header' => 'adresse',
                'label' => 'Adresse client',
                'required' => false,
                'example' => '10 rue de Marseille, 3eme etage',
                'help' => 'Adresse utile au livreur.',
            ],
            [
                'header' => 'type_de_colis',
                'label' => 'Type',
                'required' => true,
                'example' => 'Petit',
                'help' => 'Valeurs acceptees: Petit, Moyen, Grand.',
            ],
            [
                'header' => 'quantite',
                'label' => 'Quantite',
                'required' => false,
                'example' => '1',
                'help' => 'Defaut 1 si vide.',
            ],
            [
                'header' => 'nombre_de_colis',
                'label' => 'Nombre de colis',
                'required' => false,
                'example' => '1',
                'help' => 'Defaut 1 si vide.',
            ],
            [
                'header' => 'nombre_d_articles',
                'label' => "Nombre d'articles",
                'required' => false,
                'example' => '1',
                'help' => 'Defaut egal au nombre de colis si vide.',
            ],
            [
                'header' => 'montant_total',
                'label' => 'Montant COD',
                'required' => true,
                'example' => '135.000',
                'help' => 'Montant a encaisser.',
            ],
            [
                'header' => 'designation_produit',
                'label' => 'Produit',
                'required' => true,
                'example' => 'Produits cosmetiques',
                'help' => 'Contenu du colis.',
            ],
            [
                'header' => 'reference_interne',
                'label' => 'Reference',
                'required' => false,
                'example' => 'REF-EXP-001',
                'help' => 'Reference libre expediteur.',
            ],
            [
                'header' => 'instructions',
                'label' => 'Instructions livraison',
                'required' => false,
                'example' => 'Appeler 15 min avant',
                'help' => 'Remarques visibles au suivi interne.',
            ],
            [
                'header' => 'note_privee',
                'label' => 'Note privee',
                'required' => false,
                'example' => 'Client prefere apres 16h',
                'help' => 'Commentaire interne expediteur.',
            ],
            [
                'header' => 'autoriser_ouverture',
                'label' => 'Ouverture possible',
                'required' => false,
                'example' => 'oui',
                'help' => 'oui/non, true/false, 1/0 acceptes.',
            ],
            [
                'header' => 'fragile',
                'label' => 'Fragile',
                'required' => false,
                'example' => 'non',
                'help' => 'oui/non, true/false, 1/0 acceptes.',
            ],
            [
                'header' => 'echange',
                'label' => 'Echange',
                'required' => false,
                'example' => 'non',
                'help' => 'Oui si la commande est un echange.',
            ],
        ];
    }

    public function importTemplateHeaders(): array
    {
        return array_map(
            static fn (array $column): string => $column['header'],
            $this->importTemplateColumns()
        );
    }

    public function importTemplateExampleRow(): array
    {
        return array_map(
            static fn (array $column): string => $column['example'],
            $this->importTemplateColumns()
        );
    }

    private function serializeShipperOrder(Order $order): array
    {
        $runsheet = $order->relationLoaded('runsheets') ? $order->runsheets->first() : null;
        $driver = $runsheet?->driver;
        $paymentOperation = $order->relationLoaded('paymentOperations') ? $order->paymentOperations->first() : null;
        $shipper = $order->relationLoaded('shipper') ? $order->shipper : null;

        return [
            'id' => $order->id,
            'display_id' => '#' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT),
            'client_name' => $order->client_name,
            'phone' => $order->phone,
            'city' => $order->city,
            'locality' => $order->locality,
            'address' => $order->address,
            'order_status' => $order->order_status,
            'sub_status' => $order->sub_status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method ?: 'Cash',
            'quantity' => (int) $order->quantity,
            'package_count' => (int) $order->package_count,
            'items_count' => (int) $order->items_count,
            'total' => (float) $order->total,
            'content' => $order->content,
            'package_type' => $order->package_type,
            'internal_reference' => $order->internal_reference,
            'notes' => $order->notes,
            'private_note' => $order->private_note,
            'external_barcode' => $order->external_barcode,
            'integration_barcode' => $order->integration_barcode,
            'integration_name' => $order->integration?->name ?: $order->integration_name,
            'allow_open' => (bool) $order->allow_open,
            'fragile' => (bool) $order->fragile,
            'free_delivery' => (bool) $order->free_delivery,
            'multi_package' => (bool) ($order->multi_package ?? ((int) $order->package_count > 1)),
            'current_depot' => $order->current_depot,
            'shipper_delivered_rate' => (float) $order->shipper_delivered_rate,
            'shipper_returned_rate' => (float) $order->shipper_returned_rate,
            'shipper_tax_rate' => (float) $order->shipper_tax_rate,
            'sender' => $order->sender,
            'source_label' => $this->resolveOrderSourceLabel($order),
            'driver_name' => $driver?->name ?: 'Unassigned',
            'driver_phone' => $driver?->phone,
            'runsheet_id' => $runsheet?->id,
            'payment_operation_id' => $paymentOperation?->id,
            'created_at' => optional($order->created_at)->format('d/m/Y H:i:s'),
            'updated_at' => optional($order->updated_at)->format('d/m/Y H:i:s'),
            'shipper' => $shipper ? [
                'id' => $shipper->id,
                'name' => $shipper->name,
                'email' => $shipper->email,
                'phone' => $shipper->phone,
                'delivered_rate' => (float) $shipper->delivered_rate,
                'returned_rate' => (float) $shipper->returned_rate,
                'tax_rate' => (float) $shipper->tax_rate,
            ] : null,
            'shipper_can_update_price' => (bool) ($order->shipper_can_update_price ?? false),
            'shipper_can_delete' => (bool) ($order->shipper_can_delete ?? false),
            'update_url' => route('shipper.orders.update', $order),
            'delete_url' => route('shipper.orders.destroy', $order),
            'open_url' => route('shipper.orders.index', ['open_order' => $order->id]),
            'tracking_summary' => $this->trackingSummary($order, $driver),
            'tracking_history' => $order->relationLoaded('histories')
                ? $this->trackingHistory($order, $driver)
                : [],
            'histories' => $order->relationLoaded('histories')
                ? $order->histories->map(function (OrderHistory $history) {
                    $actorName = $history->actor?->name ?? 'Système';

                    return [
                        'id' => $history->id,
                        'action' => $history->action,
                        'title' => $history->title,
                        'description' => $history->description,
                        'field_changes' => $history->field_changes ?? [],
                        'private_note' => $history->private_note,
                        'actor' => $actorName,
                        'actor_name' => $actorName,
                        'day_label' => $history->created_at?->format('d/m/Y'),
                        'time_label' => $history->created_at?->format('H:i:s'),
                        'created_at' => $history->created_at?->format('d/m/Y H:i:s'),
                    ];
                })->values()->all()
                : [],
        ];
    }

    public function paymentsPageData(User $shipper, array $filters = []): array
    {
        $this->ensureShipperPortalAccess($shipper);
        $search = trim((string) ($filters['q'] ?? $filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        $operationsQuery = PaymentOperation::query()
            ->where('shipper_id', $shipper->id)
            ->with([
                'shipper:id,name,email,phone,address,vat_number',
                'openedBy:id,name',
                'closedBy:id,name',
                'acceptedBy:id,name',
                'orders' => fn ($query) => $query
                    ->orderByDesc('orders.updated_at')
                    ->orderByDesc('orders.id')
                    ->select([
                        'orders.id',
                        'orders.shipper_id',
                        'orders.client_name',
                        'orders.phone',
                        'orders.city',
                        'orders.locality',
                        'orders.address',
                        'orders.order_status',
                        'orders.payment_status',
                        'orders.payment_method',
                        'orders.total',
                        'orders.content',
                        'orders.private_note',
                        'orders.current_depot',
                        'orders.external_barcode',
                        'orders.integration_barcode',
                        'orders.integration_id',
                        'orders.is_exchange',
                        'orders.created_at',
                        'orders.updated_at',
                    ]),
            ])
            ->withCount('orders')
            ->latest('opened_at')
            ->latest('id');

        if ($search !== '') {
            $operationsQuery->where(function (Builder $query) use ($search): void {
                $hasBaseCondition = false;

                if (ctype_digit($search)) {
                    $query->where('id', (int) $search);
                    $hasBaseCondition = true;
                }

                $method = $hasBaseCondition ? 'orWhere' : 'where';

                $query->{$method}('shipper_name', 'like', '%' . $search . '%')
                    ->orWhereHas('orders', function (Builder $orders) use ($search): void {
                        $orders->where('client_name', 'like', '%' . $search . '%')
                            ->orWhere('phone', 'like', '%' . $search . '%')
                            ->orWhere('city', 'like', '%' . $search . '%')
                            ->orWhere('external_barcode', 'like', '%' . $search . '%')
                            ->orWhere('integration_barcode', 'like', '%' . $search . '%');

                        if (ctype_digit($search)) {
                            $orders->orWhere('orders.id', (int) $search);
                        }
                    });
            });
        }

        if (in_array($status, ['open', 'closed'], true)) {
            $operationsQuery->where('status', $status);
        }

        if ($dateFrom !== '') {
            $operationsQuery->whereDate('opened_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $operationsQuery->whereDate('opened_at', '<=', $dateTo);
        }

        $operations = $operationsQuery
            ->paginate(8)
            ->withQueryString();

        $deliveredOrdersQuery = $this->ordersQuery($shipper)->where('order_status', 'Livré');
        $paidOrdersQuery = $this->ordersQuery($shipper)->where('payment_status', 'Payé');

        $statusBreakdown = $this->ordersQuery($shipper)
            ->selectRaw('payment_status, COUNT(*) as orders_count, COALESCE(SUM(total), 0) as total_amount')
            ->groupBy('payment_status')
            ->get()
            ->keyBy('payment_status');

        $operationsPayload = $operations->getCollection()->mapWithKeys(function (PaymentOperation $operation) {
            return [$operation->id => $this->serializePaymentOperation($operation)];
        });

        $operationSummary = [
            'total_amount' => (float) PaymentOperation::query()->where('shipper_id', $shipper->id)->sum('total_amount'),
            'shipper_payment' => (float) PaymentOperation::query()->where('shipper_id', $shipper->id)->sum('shipper_payment'),
            'orders_count' => (int) PaymentOperation::query()->where('shipper_id', $shipper->id)->sum('orders_count'),
            'open_count' => (int) PaymentOperation::query()->where('shipper_id', $shipper->id)->where('status', 'open')->count(),
            'closed_count' => (int) PaymentOperation::query()->where('shipper_id', $shipper->id)->where('status', 'closed')->count(),
            'to_accept_count' => (int) PaymentOperation::query()
                ->where('shipper_id', $shipper->id)
                ->where('status', 'open')
                ->whereNull('shipper_accepted_at')
                ->count(),
        ];

        return [
            'summaryCards' => [
                [
                    'label' => 'Net expediteur',
                    'value' => number_format((float) PaymentOperation::query()->where('shipper_id', $shipper->id)->sum('shipper_payment'), 2, ',', ' ') . ' DT',
                    'meta' => 'Total calcule sur les lots paiement',
                    'tone' => 'green',
                ],
                [
                    'label' => 'Pick up payes',
                    'value' => number_format((int) $paidOrdersQuery->count(), 0, ',', ' '),
                    'meta' => number_format((float) $paidOrdersQuery->sum('total'), 2, ',', ' ') . ' DT',
                    'tone' => 'purple',
                ],
                [
                    'label' => 'Lots a accepter',
                    'value' => number_format((int) $operationSummary['to_accept_count'], 0, ',', ' '),
                    'meta' => 'En attente de votre validation',
                    'tone' => 'blue',
                ],
                [
                    'label' => 'Net en attente',
                    'value' => number_format((float) PaymentOperation::query()->where('shipper_id', $shipper->id)->where('status', 'open')->sum('shipper_payment'), 2, ',', ' ') . ' DT',
                    'meta' => number_format((int) PaymentOperation::query()->where('shipper_id', $shipper->id)->where('status', 'open')->count(), 0, ',', ' ') . ' lot(s) ouverts',
                    'tone' => 'orange',
                ],
            ],
            'paymentStatusBreakdown' => $statusBreakdown,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'operationSummary' => $operationSummary,
            'operationsPayload' => $operationsPayload,
            'operations' => $operations,
        ];
    }

    public function paymentOperationDetail(User $shipper, PaymentOperation $operation): array
    {
        $this->ensureShipperPortalAccess($shipper);
        abort_unless((int) $operation->shipper_id === (int) $shipper->id, 404);

        $operation->load([
            'shipper',
            'openedBy',
            'closedBy',
            'acceptedBy',
            'orders' => fn ($query) => $query
                ->with([
                    'histories' => fn ($historyQuery) => $historyQuery->with('actor:id,name'),
                    'shipper:id,name,email,phone,delivered_rate,returned_rate,tax_rate',
                    'integration:id,name,short_name',
                    'paymentOperations' => fn ($paymentQuery) => $paymentQuery
                        ->select('payment_operations.id', 'payment_operations.status', 'payment_operations.opened_at')
                        ->latest('payment_operations.opened_at')
                        ->latest('payment_operations.id'),
                    'runsheets' => fn ($runsheetQuery) => $runsheetQuery
                        ->with('driver:id,name,phone')
                        ->latest('opened_at')
                        ->latest('id'),
                ])
                ->orderByDesc('orders.updated_at')
                ->orderByDesc('orders.id'),
        ]);

        $paidOrders = $operation->orders
            ->where('payment_status', 'Payé')
            ->values();

        $pendingOrders = $operation->orders
            ->where('payment_status', '!=', 'Payé')
            ->values();

        return [
            'operation' => $operation,
            'paidOrders' => $paidOrders,
            'pendingOrders' => $pendingOrders,
            'ordersPayload' => $operation->orders->map(fn (Order $order) => $this->serializeShipperOrder($order))->values(),
        ];
    }

    public function paymentPrintData(User $shipper, PaymentOperation $operation): array
    {
        return [
            'operation' => $this->paymentOperationDetail($shipper, $operation)['operation'],
        ];
    }

    public function returnsPageData(User $shipper): array
    {
        $this->ensureShipperPortalAccess($shipper);
        $returnStatuses = $this->returnStatuses();

        $operations = ReturnOperation::query()
            ->where('shipper_id', $shipper->id)
            ->with(['openedBy:id,name', 'closedBy:id,name', 'receivedBy:id,name'])
            ->withCount('orders')
            ->latest('opened_at')
            ->latest('id')
            ->paginate(8)
            ->withQueryString();

        $returnOrdersQuery = $this->ordersQuery($shipper)->whereIn('order_status', $returnStatuses);
        $verifyOrdersQuery = $this->ordersQuery($shipper)->where('order_status', 'À vérifier');
        $receivedOrdersQuery = $this->ordersQuery($shipper)->where('order_status', 'Retour reçu');

        $statusBreakdown = $this->ordersQuery($shipper)
            ->selectRaw('order_status, COUNT(*) as orders_count, COALESCE(SUM(total), 0) as total_amount')
            ->whereIn('order_status', array_merge($returnStatuses, ['À vérifier']))
            ->groupBy('order_status')
            ->get()
            ->keyBy('order_status');

        $returnDistribution = [
            'Livré' => (int) $this->ordersQuery($shipper)->where('order_status', 'Livré')->count(),
            'Retour dépôt' => (int) ($statusBreakdown->get('Retour dépôt')->orders_count ?? 0),
            'Retour final' => (int) ($statusBreakdown->get('Retour final')->orders_count ?? 0),
            'Retour reçu' => (int) ($statusBreakdown->get('Retour reçu')->orders_count ?? 0),
        ];

        return [
            'summaryCards' => [
                [
                    'label' => 'Pick up retour',
                    'value' => number_format((int) $returnOrdersQuery->count(), 0, ',', ' '),
                    'meta' => number_format((float) $returnOrdersQuery->sum('total'), 2, ',', ' ') . ' DT',
                    'tone' => 'red',
                ],
                [
                    'label' => 'A verifier',
                    'value' => number_format((int) $verifyOrdersQuery->count(), 0, ',', ' '),
                    'meta' => 'Controle en attente',
                    'tone' => 'orange',
                ],
                [
                    'label' => 'Retours recus',
                    'value' => number_format((int) $receivedOrdersQuery->count(), 0, ',', ' '),
                    'meta' => 'Etapes finalisees',
                    'tone' => 'green',
                ],
                [
                    'label' => 'Lots retour',
                    'value' => number_format((int) ReturnOperation::query()->where('shipper_id', $shipper->id)->count(), 0, ',', ' '),
                    'meta' => number_format((int) ReturnOperation::query()->where('shipper_id', $shipper->id)->where('status', 'open')->count(), 0, ',', ' ') . ' ouverts',
                    'tone' => 'purple',
                ],
            ],
            'statusBreakdown' => $statusBreakdown,
            'returnDistribution' => $returnDistribution,
            'operations' => $operations,
            'recentOrders' => $this->ordersQuery($shipper)
                ->whereIn('order_status', array_merge($returnStatuses, ['À vérifier']))
                ->latest('updated_at')
                ->latest('id')
                ->take(12)
                ->get(),
        ];
    }

    public function createOrder(User $shipper, array $payload): Order
    {
        $this->ensureShipperPortalAccess($shipper);

        $order = $this->orderWorkflow->create(array_merge($payload, [
            'shipper_id' => $shipper->id,
        ]), [
            'creation_source' => 'shipper_portal',
        ]);

        $this->shippers->touchActivity($shipper);

        return $order;
    }

    public function updateOrder(User $shipper, Order $order, array $payload): void
    {
        $this->ensureShipperPortalAccess($shipper);
        $this->assertOwnsOrder($shipper, $order);

        if (! $this->canUpdatePrice($shipper, $order)) {
            throw new RuntimeException('Cette commande ne peut plus etre modifiee par l expediteur.');
        }

        $this->orderWorkflow->updateShipperPrice($order, $shipper, (float) $payload['total']);
        $this->shippers->touchActivity($shipper);
    }

    public function deleteOrder(User $shipper, Order $order): array
    {
        $this->ensureShipperPortalAccess($shipper);
        $this->assertOwnsOrder($shipper, $order);

        if (! $this->canDeleteOrder($shipper, $order)) {
            throw new RuntimeException('Cette commande ne peut plus etre supprimee par l expediteur.');
        }

        $deleted = $this->orderWorkflow->delete($order);
        $this->shippers->touchActivity($shipper);

        return $deleted;
    }

    public function assertOwnsOrder(User $shipper, Order $order): void
    {
        abort_unless((int) $order->shipper_id === (int) $shipper->id, 404);
    }

    public function canUpdatePrice(User $shipper, Order $order): bool
    {
        return (int) $order->shipper_id === (int) $shipper->id;
    }

    public function canDeleteOrder(User $shipper, Order $order): bool
    {
        return (int) $order->shipper_id === (int) $shipper->id
            && (string) $order->order_status === 'En attente';
    }

    private function serializePaymentOperation(PaymentOperation $operation): array
    {
        $orders = $operation->relationLoaded('orders') ? $operation->orders : collect();
        $paidOrders = $orders->where('payment_status', 'Payé')->values();
        $pendingOrders = $orders->where('payment_status', '!=', 'Payé')->values();

        return [
            'id' => $operation->id,
            'status' => $operation->status,
            'status_label' => $operation->status === 'open' ? 'Ouvert' : 'Ferme',
            'shipper_accepted_at' => optional($operation->shipper_accepted_at)->format('d/m/Y H:i:s'),
            'shipper_accepted_by' => $operation->acceptedBy?->name ?? '-',
            'can_accept' => $operation->status === 'open' && $operation->shipper_accepted_at === null,
            'shipper_name' => $operation->shipper_name ?: ($operation->shipper?->name ?? '-'),
            'shipper_email' => $operation->shipper?->email,
            'shipper_phone' => $operation->shipper?->phone,
            'shipper_address' => $operation->shipper?->address,
            'shipper_vat_number' => $operation->shipper?->vat_number,
            'orders_count' => (int) $operation->orders_count,
            'total_amount' => (float) $operation->total_amount,
            'shipper_payment' => (float) $operation->shipper_payment,
            'delivery_fees' => (float) $operation->delivery_fees,
            'return_fees' => (float) $operation->return_fees,
            'source_withholding' => (float) $operation->source_withholding,
            'notes' => $operation->notes,
            'opened_at' => optional($operation->opened_at)->format('d/m/Y H:i:s'),
            'opened_by' => $operation->openedBy?->name ?? 'Systeme',
            'closed_at' => optional($operation->closed_at)->format('d/m/Y H:i:s'),
            'closed_by' => $operation->closedBy?->name ?? '-',
            'accept_url' => route('shipper.payments.accept', $operation),
            'print_url' => route('shipper.payments.print', $operation),
            'export_url' => route('shipper.payments.export', $operation),
            'paid_orders_count' => $paidOrders->count(),
            'pending_orders_count' => $pendingOrders->count(),
            'paid_orders_total' => (float) $paidOrders->sum('total'),
            'pending_orders_total' => (float) $pendingOrders->sum('total'),
            'orders' => $orders->map(function (Order $order) {
                return [
                    'id' => $order->id,
                    'display_id' => '#' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT),
                    'client_name' => $order->client_name,
                    'phone' => $order->phone,
                    'city' => $order->city,
                    'locality' => $order->locality,
                    'address' => $order->address,
                    'order_status' => $order->order_status,
                    'payment_status' => $order->payment_status,
                    'payment_method' => $order->payment_method ?: 'Cash',
                    'total' => (float) $order->total,
                    'content' => $order->content,
                    'private_note' => $order->private_note,
                    'current_depot' => $order->current_depot,
                    'external_barcode' => $order->external_barcode,
                    'integration_barcode' => $order->integration_barcode,
                    'source_label' => $this->resolveOrderSourceLabel($order),
                    'operation_amount' => (float) ($order->pivot?->amount ?? $order->total ?? 0),
                    'delivery_fee' => (float) ($order->pivot?->delivery_fee ?? 0),
                    'return_fee' => (float) ($order->pivot?->return_fee ?? 0),
                    'source_withholding' => (float) ($order->pivot?->source_withholding ?? 0),
                    'net_amount' => (float) ($order->pivot?->net_amount ?? $order->total ?? 0),
                    'created_at' => optional($order->created_at)->format('d/m/Y H:i:s'),
                    'updated_at' => optional($order->updated_at)->format('d/m/Y H:i:s'),
                    'tracking_summary' => $this->serializeShipperOrder($order)['tracking_summary'],
                    'tracking_history' => $this->serializeShipperOrder($order)['tracking_history'],
                ];
            })->values()->all(),
        ];
    }

    private function trackingSummary(Order $order, mixed $driver): array
    {
        $status = (string) ($order->order_status ?? '');
        $location = $this->trackingPlaceForStatus($order, $status, $driver);

        return [
            'status_label' => $status !== '' ? $status : 'En attente',
            'location_label' => $location,
            'driver_label' => $driver?->name ?: 'Non assigne',
            'updated_label' => optional($order->updated_at)->format('d/m/Y H:i:s') ?: '-',
            'sub_status_label' => trim((string) ($order->sub_status ?? '')) ?: '-',
        ];
    }

    private function trackingHistory(Order $order, mixed $driver): array
    {
        $histories = $order->histories
            ->sortBy('created_at')
            ->values();

        $items = $histories
            ->map(fn (OrderHistory $history) => $this->normalizeTrackingHistoryItem($order, $history, $driver))
            ->filter()
            ->values();

        if ($items->isEmpty()) {
            return [[
                'title' => 'Position actuelle',
                'place_label' => $this->trackingSummary($order, $driver)['location_label'],
                'status_label' => $this->trackingSummary($order, $driver)['status_label'],
                'actor_label' => 'Système',
                'time_label' => optional($order->updated_at)->format('d/m/Y H:i:s') ?: '-',
                'tone' => $this->trackingTone((string) $order->order_status),
            ]];
        }

        return $items->all();
    }

    private function normalizeTrackingHistoryItem(Order $order, OrderHistory $history, mixed $driver): ?array
    {
        if ($history->action === 'order_created' || str_contains(mb_strtolower((string) $history->title), 'commande cree')) {
            return null;
        }

        $newStatus = $this->historyStatusChange($history, $history->action);

        if ($newStatus === null && !in_array($history->action, ['stock_received', 'runsheet_assigned', 'runsheet_added'], true)) {
            return null;
        }

        $status = $newStatus ?: (string) $order->order_status;
        $place = $this->trackingPlaceForStatus($order, $status, $driver);

        $title = match ($status) {
            'Au dépôt' => 'Commande au depot',
            'En livraison' => 'Commande en livraison',
            'Livré' => 'Commande livree',
            'À vérifier' => 'Commande a verifier',
            'Retour dépôt' => 'Retour depot',
            'Retour final' => 'Retour final',
            'Retour reçu' => 'Retour recu',
            default => $status !== '' ? $status : 'Mise a jour commande',
        };

        return [
            'title' => $title,
            'place_label' => $place,
            'status_label' => $status !== '' ? $status : '-',
            'actor_label' => $history->actor?->name ?? 'Système',
            'time_label' => optional($history->created_at)->format('d/m/Y H:i:s') ?: '-',
            'tone' => $this->trackingTone($status),
        ];
    }

    private function historyStatusChange(OrderHistory $history, ?string $action = null): ?string
    {
        $fieldChanges = $history->field_changes ?? [];

        if (isset($fieldChanges['order_status']['new'])) {
            return (string) $fieldChanges['order_status']['new'];
        }

        foreach ((array) $fieldChanges as $change) {
            if (is_array($change) && (($change['label'] ?? null) === 'Statut') && isset($change['new'])) {
                return (string) $change['new'];
            }
        }

        return match ($action) {
            'stock_received' => 'Au dépôt',
            'runsheet_assigned', 'runsheet_added' => 'En livraison',
            'payment_confirmed' => 'Livré',
            default => null,
        };
    }

    private function trackingPlaceForStatus(Order $order, string $status, mixed $driver): string
    {
        return match ($status) {
            'Au dépôt', 'Retour dépôt', 'Retour final', 'Retour reçu', 'Inter-dépôt', 'Inter-retour' => $order->current_depot ?: 'Dépôt Wassili Route',
            'En livraison' => $driver?->name ? 'Chez le livreur ' . $driver->name : 'En tournee livraison',
            'Livré' => trim(($order->locality ?: '') . ' ' . ($order->city ?: '')) ?: 'Chez le client',
            'À vérifier' => $order->current_depot ?: 'Controle en cours',
            default => $order->current_depot ?: ($order->city ?: 'En attente'),
        };
    }

    private function trackingTone(string $status): string
    {
        return match ($status) {
            'Au dépôt', 'Inter-dépôt' => 'history-blue',
            'En livraison' => 'history-indigo',
            'Livré' => 'history-green',
            'À vérifier' => 'history-purple',
            'Retour dépôt', 'Retour final', 'Retour reçu', 'Inter-retour', 'Retour' => 'history-red',
            default => 'history-orange',
        };
    }

    private function shipperNetAmount(Order $order): float
    {
        return round(
            (float) $order->total
            - (float) ($order->shipper_delivered_rate ?? 0)
            - (float) ($order->shipper_tax_rate ?? 0),
            2
        );
    }

    public function packageTypeOptions(): array
    {
        return ['Petit', 'Moyen', 'Grand'];
    }

    public function cityOptions(): array
    {
        return [
            'Ariana',
            'Beja',
            'Ben Arous',
            'Bizerte',
            'Gabes',
            'Gafsa',
            'Jendouba',
            'Kairouan',
            'Kasserine',
            'Kebili',
            'Kef',
            'Mahdia',
            'Manouba',
            'Medenine',
            'Monastir',
            'Nabeul',
            'Sfax',
            'Sidi Bouzid',
            'Siliana',
            'Sousse',
            'Tataouine',
            'Tozeur',
            'Tunis',
            'Zaghouan',
        ];
    }

    public function statusOptions(): array
    {
        return [
            'En attente',
            'Au dépôt',
            'En livraison',
            'À vérifier',
            'Livré',
            'Retour',
            'Retour dépôt',
            'Retour final',
            'Retour reçu',
            'Inter-dépôt',
            'Inter-retour',
            'Annulé',
        ];
    }

    public function paymentStatusOptions(): array
    {
        return ['Non payé', 'En attente', 'Payé'];
    }

    private function ordersQuery(User $shipper): Builder
    {
        return Order::query()->where('shipper_id', $shipper->id);
    }

    private function orderSummaryCards(User $shipper): array
    {
        $base = $this->ordersQuery($shipper);

        return [
            ['label' => 'Pick up aujourd hui', 'value' => (clone $base)->whereDate('created_at', today())->count(), 'tone' => 'purple', 'route' => route('shipper.orders.index')],
            ['label' => 'Pick up en attente', 'value' => (clone $base)->where('order_status', 'En attente')->count(), 'tone' => 'orange', 'route' => route('shipper.orders.pending')],
            ['label' => 'Pick up a verifier', 'value' => (clone $base)->where('order_status', 'À vérifier')->count(), 'tone' => 'yellow', 'route' => route('shipper.orders.to-verify')],
            ['label' => 'Pick up au depot', 'value' => (clone $base)->where('order_status', 'Au dépôt')->count(), 'tone' => 'blue', 'route' => route('shipper.orders.index', ['status' => 'Au dépôt'])],
            ['label' => 'Pick up en livraison', 'value' => (clone $base)->where('order_status', 'En livraison')->count(), 'tone' => 'indigo', 'route' => route('shipper.orders.index', ['status' => 'En livraison'])],
            ['label' => 'Pick up retour', 'value' => (clone $base)->whereIn('order_status', $this->returnStatuses())->count(), 'tone' => 'red', 'route' => route('shipper.returns.index')],
        ];
    }

    private function scopeMeta(string $scope): array
    {
        return match ($scope) {
            'pending' => ['En attente', [
                'title' => 'Pick up en attente',
                'subtitle' => 'Nouveaux pick up crees par l expediteur et en attente de prise en charge par l administration.',
            ]],
            'to_verify' => ['À vérifier', [
                'title' => 'Pick up a verifier',
                'subtitle' => 'Pick up qui necessitent un retour, une verification ou un controle avant validation finale.',
            ]],
            default => [null, [
                'title' => 'Mes pick up',
                'subtitle' => 'Creation, suivi et historique reel de tous les pick up expediteur sur le theme Wassili Route.',
            ]],
        };
    }

    private function returnStatuses(): array
    {
        return ['Retour', 'Retour dépôt', 'Retour final', 'Retour reçu', 'Inter-retour'];
    }

    private function resolveOrderSourceLabel(Order $order): string
    {
        if ((bool) $order->is_exchange) {
            return 'Echange';
        }

        if ($order->integration_id || filled($order->integration_barcode) || filled($order->integration_name)) {
            return 'Integration';
        }

        return 'Portail expediteur';
    }

    private function weeklyPerformance(User $shipper): array
    {
        $points = [];

        for ($day = 6; $day >= 0; $day--) {
            $date = today()->subDays($day);
            $query = $this->ordersQuery($shipper)->whereDate('created_at', $date);

            $points[] = [
                'label' => $date->format('d/m'),
                'created' => (clone $query)->count(),
                'delivered' => (clone $this->ordersQuery($shipper))
                    ->where('order_status', 'Livré')
                    ->whereDate('updated_at', $date)
                    ->count(),
            ];
        }

        return $points;
    }

    private function ensureShipperPortalAccess(User $shipper): void
    {
        if (!$this->shippers->isShipper($shipper)) {
            abort(403);
        }

        $status = (string) $shipper->fresh()->status;

        // Compte en attente de validation commerciale → rediriger vers page pending
        if ($status === 'pending') {
            redirect()->route('shipper.pending')->send();
            exit;
        }

        if ($status !== 'active') {
            abort(403, 'Compte expediteur suspendu ou inactif.');
        }
    }
}
