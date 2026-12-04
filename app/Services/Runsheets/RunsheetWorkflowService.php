<?php

namespace App\Services\Runsheets;

use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Notifications\AdminNotificationService;
use App\Services\Integrations\IntegrationCatalogService;
use App\Support\Roles\RoleCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RunsheetWorkflowService
{
    public static function outcomeOptions(): array
    {
        return [
            ['value' => IntegrationCatalogService::STATUS_DELIVERED, 'label' => 'Livré'],
            ['value' => 'A verifier', 'label' => 'A verifier'],
            ['value' => IntegrationCatalogService::STATUS_RETURN_DEPOT, 'label' => 'Retour dépôt'],
            ['value' => IntegrationCatalogService::STATUS_RETURN_FINAL, 'label' => 'Retour final'],
            ['value' => IntegrationCatalogService::STATUS_RETURN, 'label' => 'Retour'],
        ];
    }

    public static function outcomeSubStatusOptions(): array
    {
        return [
            IntegrationCatalogService::STATUS_DELIVERED => ['Livraison confirmée'],
            'A verifier' => ['Controle terrain requis'],
            IntegrationCatalogService::STATUS_RETURN_DEPOT => [
                'pas de reponse',
                'injoignable',
                'client dispo demain',
                'num incorrecte',
                'adresse incorrecte',
                'accès inaccessible',
                'force majeure',
                'reporté daté',
            ],
            IntegrationCatalogService::STATUS_RETURN_FINAL => [
                'colis non conforme',
                'annulé par client',
                'annulé par expéditeur',
                '3 tentatives',
            ],
            IntegrationCatalogService::STATUS_RETURN => [
                'pas de reponse',
                'injoignable',
                'client dispo demain',
                'num incorrecte',
                'adresse incorrecte',
                'accès inaccessible',
                'force majeure',
                'reporté daté',
            ],
        ];
    }

    public static function driverOutcomeOptions(): array
    {
        return collect(self::driverOutcomeDefinitions())
            ->map(fn (array $definition, string $value) => [
                'value' => $value,
                'label' => $definition['label'],
            ])
            ->values()
            ->all();
    }

    public static function driverOutcomePayload(string $outcome): array
    {
        $definition = self::driverOutcomeDefinitions()[$outcome] ?? null;

        if ($definition === null) {
            throw new RuntimeException('Le resultat terrain selectionne est invalide.');
        }

        return [
            'order_status' => $definition['order_status'],
            'sub_status' => $definition['sub_status'],
        ];
    }

    public static function driverOutcomeValueFor(?string $status, ?string $subStatus): ?string
    {
        $status = trim((string) $status);
        $subStatus = trim((string) $subStatus);

        if ($status === '') {
            return null;
        }

        if (in_array($status, [IntegrationCatalogService::STATUS_DELIVERED, 'Livree', 'Livrée', 'Livre'], true)) {
            return 'delivered';
        }

        if (in_array($status, [IntegrationCatalogService::STATUS_RETURN_DEPOT, IntegrationCatalogService::STATUS_RETURN, 'Retour depot'], true)) {
            return self::subStatusToDriverOutcomeKey(self::attemptFreeSubStatus($subStatus));
        }

        if ($status === IntegrationCatalogService::STATUS_RETURN_FINAL) {
            return self::subStatusToDriverOutcomeKey($subStatus);
        }

        return null;
    }

    private static function driverOutcomeDefinitions(): array
    {
        return [
            'delivered' => [
                'label' => 'Livré',
                'order_status' => IntegrationCatalogService::STATUS_DELIVERED,
                'sub_status' => null,
            ],
            'no_answer' => [
                'label' => 'Pas de reponse',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
                'sub_status' => 'pas de reponse',
            ],
            'unreachable' => [
                'label' => 'Injoignable',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
                'sub_status' => 'injoignable',
            ],
            'available_tomorrow' => [
                'label' => 'Client dispo demain',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
                'sub_status' => 'client dispo demain',
            ],
            'wrong_number' => [
                'label' => 'Num incorrecte',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
                'sub_status' => 'num incorrecte',
            ],
            'wrong_address' => [
                'label' => 'Adresse incorrecte',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
                'sub_status' => 'adresse incorrecte',
            ],
            'inaccessible_access' => [
                'label' => 'Accès inaccessible',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
                'sub_status' => 'accès inaccessible',
            ],
            'force_majeure' => [
                'label' => 'Force majeure',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
                'sub_status' => 'force majeure',
            ],
            'postponed_dated' => [
                'label' => 'Reporté daté',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
                'sub_status' => 'reporté daté',
            ],
            'non_compliant_package' => [
                'label' => 'Colis non conforme',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_FINAL,
                'sub_status' => 'colis non conforme',
            ],
            'cancelled_by_client' => [
                'label' => 'Annulé par client',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_FINAL,
                'sub_status' => 'annulé par client',
            ],
            'cancelled_by_shipper' => [
                'label' => 'Annulé par expediteur',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_FINAL,
                'sub_status' => 'annulé par expéditeur',
            ],
            'three_attempts' => [
                'label' => '3 tentatives',
                'order_status' => IntegrationCatalogService::STATUS_RETURN_FINAL,
                'sub_status' => '3 tentatives',
            ],
        ];
    }

    private static function subStatusToDriverOutcomeKey(string $subStatus): ?string
    {
        $normalizedSubStatus = mb_strtolower(trim($subStatus));

        foreach (self::driverOutcomeDefinitions() as $key => $definition) {
            $candidate = mb_strtolower(trim((string) ($definition['sub_status'] ?? '')));

            if ($candidate !== '' && $candidate === $normalizedSubStatus) {
                return $key;
            }
        }

        return null;
    }

    private static function attemptFreeSubStatus(string $subStatus): string
    {
        if (preg_match('/-\s*(.+)$/u', $subStatus, $matches) === 1) {
            return trim((string) ($matches[1] ?? ''));
        }

        return trim($subStatus);
    }

    public function create(array $validated): Runsheet
    {
        $driver = $this->resolveDriver((int) $validated['driver_id']);
        $eligibleOrders = $this->resolveEligibleOrders($validated['order_ids']);

        return DB::transaction(function () use ($validated, $driver, $eligibleOrders) {
            // Résoudre le dépôt de l'utilisateur qui crée la runsheet
            $depotId = $validated['depot_id'] ?? null;
            if (!$depotId && auth()->check()) {
                $depotId = \App\Models\Depot::query()
                    ->where(function ($q) {
                        $q->where('responsible_user_id', auth()->id())
                          ->orWhereHas('drivers', fn ($d) => $d->where('users.id', auth()->id()));
                    })
                    ->value('id');
            }

            $runsheet = Runsheet::create([
                'depot_id'  => $depotId,
                'status'    => 'open',
                'driver_id' => $driver->id,
                'opened_by' => auth()->id(),
                'opened_at' => now(),
                'notes'     => $validated['notes'] ?? null,
            ]);

            $this->attachOrders(
                $runsheet,
                $eligibleOrders,
                $driver,
                'runsheet_assigned',
                'Commande ajoutee a la runsheet',
                'Commande ajoutee dans la runsheet #%d puis transmise au livreur %s. Statut passe de %s a %s.'
            );

            return $runsheet;
        });
    }

    /**
     * Clôture une runsheet.
     *
     * Si des commandes ne sont pas encore soldées :
     *   - l'admin reçoit une notification de caisse manquante
     *   - la runsheet SE CLÔTURE QUAND MÊME et passe en historique
     *   - les commandes restantes gardent leur statut actuel (à traiter ultérieurement)
     *
     * @return array{partial: bool, remaining: int, missing_amount: float}
     */
    public function close(Runsheet $runsheet): array
    {
        if ($runsheet->status === 'closed') {
            throw new RuntimeException('Cette runsheet est déjà fermée.');
        }

        $runsheet->loadMissing(['orders:id,total,order_status', 'driver:id,name']);
        $remainingOrders = $runsheet->orders
            ->filter(fn (Order $order) => !in_array(
                (string) $order->order_status,
                array_merge($this->deliveredStatuses(), $this->returnedStatuses()),
                true
            ))
            ->values();
        $missingAmount = (float) $remainingOrders->sum('total');

        // Si commandes non soldées → notifier l'admin MAIS continuer la clôture
        $isPartial = $remainingOrders->isNotEmpty();
        if ($isPartial) {
            try {
                app(AdminNotificationService::class)->forRunsheetCashGap(
                    $runsheet,
                    $missingAmount,
                    $remainingOrders->count()
                );
            } catch (\Throwable) {
                // Ne jamais bloquer la clôture à cause de la notification
            }
        }

        DB::transaction(function () use ($runsheet, $isPartial) {
            $runsheet->loadMissing('orders:id');

            $runsheet->update([
                'status'    => 'closed',
                'closed_by' => auth()->id(),
                'closed_at' => now(),
            ]);

            $closedLabel = $isPartial ? 'Runsheet clôturée (partielle)' : 'Runsheet clôturée';

            foreach ($runsheet->orders as $order) {
                OrderHistory::create([
                    'order_id'     => $order->id,
                    'actor_id'     => auth()->id(),
                    'action'       => 'runsheet_closed',
                    'title'        => $closedLabel,
                    'description'  => sprintf(
                        'Runsheet #%d clôturée pour le livreur en charge.%s',
                        $runsheet->id,
                        $isPartial ? ' Clôture partielle — commande non soldée.' : ''
                    ),
                    'field_changes' => [
                        'runsheet_status' => ['old' => 'open', 'new' => 'closed'],
                    ],
                ]);
            }
        });

        return [
            'partial'        => $isPartial,
            'remaining'      => $remainingOrders->count(),
            'missing_amount' => $missingAmount,
        ];
    }

    public function reopen(Runsheet $runsheet): void
    {
        if ($runsheet->status === 'open') {
            throw new RuntimeException('Cette runsheet est deja ouverte.');
        }

        DB::transaction(function () use ($runsheet) {
            $runsheet->loadMissing('orders:id');

            $runsheet->update([
                'status' => 'open',
                'closed_by' => null,
                'closed_at' => null,
            ]);

            foreach ($runsheet->orders as $order) {
                OrderHistory::create([
                    'order_id' => $order->id,
                    'actor_id' => auth()->id(),
                    'action' => 'runsheet_reopened',
                    'title' => 'Runsheet rouverte',
                    'description' => sprintf(
                        'Runsheet #%d rouverte pour reprendre la tournee.',
                        $runsheet->id
                    ),
                    'field_changes' => [
                        'runsheet_status' => [
                            'old' => 'closed',
                            'new' => 'open',
                        ],
                    ],
                ]);
            }
        });
    }

    public function reassignDriver(Runsheet $runsheet, int $driverId): Runsheet
    {
        if ($runsheet->status !== 'open') {
            throw new RuntimeException('Seules les runsheets ouvertes peuvent etre reaffectees.');
        }

        $driver = $this->resolveDriver($driverId);
        $runsheet->loadMissing(['driver', 'orders:id']);

        if ((int) $runsheet->driver_id === $driver->id) {
            throw new RuntimeException('Ce livreur est deja affecte a la runsheet.');
        }

        $previousDriver = $runsheet->driver;

        return DB::transaction(function () use ($runsheet, $driver, $previousDriver) {
            $runsheet->update([
                'driver_id' => $driver->id,
            ]);

            foreach ($runsheet->orders as $order) {
                OrderHistory::create([
                    'order_id' => $order->id,
                    'actor_id' => auth()->id(),
                    'action' => 'runsheet_driver_changed',
                    'title' => 'Livreur de la runsheet modifie',
                    'description' => sprintf(
                        'Runsheet #%d reaffectee de %s a %s.',
                        $runsheet->id,
                        $previousDriver?->name ?? 'non assigne',
                        $driver->name
                    ),
                    'field_changes' => [
                        'driver_id' => [
                            'old' => $previousDriver?->id,
                            'new' => $driver->id,
                        ],
                    ],
                ]);
            }

            return $runsheet->fresh(['driver']);
        });
    }

    public function addOrders(Runsheet $runsheet, array $orderIds): Runsheet
    {
        if ($runsheet->status !== 'open') {
            throw new RuntimeException('Seules les runsheets ouvertes peuvent recevoir de nouvelles commandes.');
        }

        $eligibleOrders = $this->resolveEligibleOrders($orderIds);
        $runsheet->loadMissing('driver');

        return DB::transaction(function () use ($runsheet, $eligibleOrders) {
            $this->attachOrders(
                $runsheet,
                $eligibleOrders,
                $runsheet->driver,
                'runsheet_added',
                'Commande ajoutee a une runsheet ouverte',
                'Commande ajoutee apres ouverture dans la runsheet #%d pour le livreur %s. Statut passe de %s a %s.'
            );

            return $runsheet->fresh(['driver']);
        });
    }

    public function updateOrderOutcome(Runsheet $runsheet, Order $order, array $validated): Order
    {
        if ($runsheet->status !== 'open') {
            throw new RuntimeException('Seules les runsheets ouvertes peuvent traiter un resultat terrain.');
        }

        $runsheet->loadMissing('driver');

        if (!$runsheet->orders()->where('orders.id', $order->id)->exists()) {
            throw new RuntimeException("Cette commande n'appartient pas a cette runsheet.");
        }

        $newStatus = $this->normalizeOutcomeStatus((string) $validated['order_status']);
        $newSubStatus = $this->resolveOutcomeSubStatus($order, $newStatus, trim((string) ($validated['sub_status'] ?? '')));
        $oldStatus = $order->order_status;
        $oldSubStatus = $order->sub_status;

        if ($oldStatus === $newStatus && $oldSubStatus === $newSubStatus) {
            return $order;
        }

        return DB::transaction(function () use ($runsheet, $order, $newStatus, $newSubStatus, $oldStatus, $oldSubStatus) {
            $order->update([
                'order_status' => $newStatus,
                'sub_status' => $newSubStatus,
            ]);

            OrderHistory::create([
                'order_id' => $order->id,
                'actor_id' => auth()->id(),
                'action' => 'runsheet_outcome_updated',
                'title' => 'Resultat terrain enregistre',
                'description' => sprintf(
                    'Commande traitee dans la runsheet #%d par %s. Statut passe de %s a %s.',
                    $runsheet->id,
                    $runsheet->driver?->name ?? 'non assigne',
                    $oldStatus,
                    $newStatus
                ),
                'field_changes' => array_values(array_filter([
                    [
                        'label' => 'Statut',
                        'old' => $oldStatus,
                        'new' => $newStatus,
                    ],
                    $oldSubStatus !== $newSubStatus ? [
                        'label' => 'Sous-statut',
                        'old' => $oldSubStatus,
                        'new' => $newSubStatus,
                    ] : null,
                    [
                        'label' => 'Runsheet',
                        'old' => '#' . $runsheet->id,
                        'new' => '#' . $runsheet->id,
                    ],
                ])),
            ]);

            app(AdminNotificationService::class)->forOrderStatus(
                $order,
                $oldStatus,
                $newStatus,
                $newSubStatus
            );

            return $order->refresh();
        });
    }

    public function recordClientContact(Runsheet $runsheet, Order $order, User $driver, string $channel): void
    {
        if ((int) $runsheet->driver_id !== (int) $driver->id) {
            throw new RuntimeException('Ce livreur n est pas rattache a cette runsheet.');
        }

        if (!$runsheet->orders()->whereKey($order->id)->exists()) {
            throw new RuntimeException("Cette commande n'appartient pas a cette runsheet.");
        }

        $channel = trim($channel);
        $channelLabel = match ($channel) {
            'phone' => 'Appel telephonique',
            'whatsapp' => 'WhatsApp',
            default => throw new RuntimeException('Canal de contact invalide.'),
        };

        OrderHistory::create([
            'order_id' => $order->id,
            'actor_id' => $driver->id,
            'action' => $channel === 'phone' ? 'driver_client_call' : 'driver_client_whatsapp',
            'title' => $channel === 'phone' ? 'Client appele par le livreur' : 'Client contacte sur WhatsApp',
            'description' => sprintf(
                'Le livreur %s a lance un contact client via %s depuis la runsheet #%d.',
                $driver->name,
                $channelLabel,
                $runsheet->id
            ),
            'field_changes' => [
                ['label' => 'Canal', 'value' => $channelLabel],
                ['label' => 'Runsheet', 'value' => '#' . $runsheet->id],
                ['label' => 'Livreur', 'value' => $driver->name],
                ['label' => 'Telephone client', 'value' => $order->phone ?: '-'],
                ['label' => 'Statut courant', 'value' => $order->order_status ?: '-'],
                ['label' => 'Depot courant', 'value' => $order->current_depot ?: '-'],
            ],
        ]);
    }

    private function driversQuery(): Builder
    {
        return User::query()
            ->whereIn('role', RoleCatalog::driverPortalValues())
            ->where(function ($query) {
                $query->where('status', 'active')
                    ->orWhereNull('status');
            });
    }
    private function eligibleOrdersQuery(): Builder
    {
        return Order::query()
            ->whereIn('order_status', [IntegrationCatalogService::STATUS_IN_DEPOT, 'Au depot', 'Au dÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©pÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â´t'])
            ->whereDoesntHave('runsheets', function ($query) {
                $query->where('runsheets.status', 'open');
            });
    }

    private function resolveDriver(int $driverId): User
    {
        $driver = $this->driversQuery()
            ->whereKey($driverId)
            ->first();

        if (!$driver) {
            throw new RuntimeException("Le livreur selectionne n'est pas disponible.");
        }

        return $driver;
    }
    private function resolveEligibleOrders(array $orderIds): EloquentCollection
    {
        $normalizedIds = collect($orderIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $eligibleOrders = $this->eligibleOrdersQuery()
            ->whereIn('id', $normalizedIds)
            ->get();

        if ($eligibleOrders->count() !== $normalizedIds->count()) {
            throw new RuntimeException('Certaines commandes ne sont plus disponibles pour une runsheet.');
        }

        return $eligibleOrders;
    }

    private function attachOrders(
        Runsheet $runsheet,
        EloquentCollection $orders,
        ?User $driver,
        string $historyAction,
        string $historyTitle,
        string $descriptionTemplate
    ): void {
        $runsheet->orders()->attach($orders->pluck('id'));

        foreach ($orders as $order) {
            $oldStatus = $order->order_status;

            $order->update([
                'order_status' => 'En livraison',
            ]);

            OrderHistory::create([
                'order_id' => $order->id,
                'actor_id' => auth()->id(),
                'action' => $historyAction,
                'title' => $historyTitle,
                'description' => sprintf(
                    $descriptionTemplate,
                    $runsheet->id,
                    $driver?->name ?? 'non assigne',
                    $oldStatus,
                    $order->order_status
                ),
                'field_changes' => [
                    'order_status' => [
                        'old' => $oldStatus,
                        'new' => $order->order_status,
                    ],
                    'runsheet_id' => [
                        'old' => null,
                        'new' => $runsheet->id,
                    ],
                    'driver_id' => [
                        'old' => null,
                        'new' => $runsheet->driver_id,
                    ],
                ],
            ]);

            app(AdminNotificationService::class)->forOrderStatus(
                $order,
                $oldStatus,
                $order->order_status,
                $order->sub_status
            );
        }
    }

    private function defaultSubStatusForOutcome(string $status): ?string
    {
        return match ($status) {
            IntegrationCatalogService::STATUS_DELIVERED => 'Livraison confirmée',
            'A verifier', 'À verifier', 'À vérifier' => 'Controle terrain requis',
            IntegrationCatalogService::STATUS_RETURN_DEPOT,
            IntegrationCatalogService::STATUS_RETURN,
            'Retour depot' => 'pas de reponse',
            IntegrationCatalogService::STATUS_RETURN_FINAL => '3 tentatives',
            default => null,
        };
    }

    private function normalizeOutcomeStatus(string $status): string
    {
        return match (trim($status)) {
            IntegrationCatalogService::STATUS_RETURN,
            'Retour',
            'Retour depot',
            'Retour dépôt' => IntegrationCatalogService::STATUS_RETURN_DEPOT,
            'A verifier',
            'À verifier',
            'À vérifier' => 'A verifier',
            default => trim($status),
        };
    }

    private function resolveOutcomeSubStatus(Order $order, string $status, string $subStatus): ?string
    {
        $subStatus = $subStatus !== '' ? $subStatus : (string) $this->defaultSubStatusForOutcome($status);
        $options = self::outcomeSubStatusOptions()[$status] ?? [];

        if ($subStatus !== '' && !in_array($subStatus, $options, true)) {
            if (in_array($status, [IntegrationCatalogService::STATUS_DELIVERED, 'A verifier'], true)) {
                return $subStatus;
            }

            // Accepter "reporté daté - DD/MM/YYYY" (variante datée)
            $isPostponedWithDate = str_starts_with(mb_strtolower($subStatus), 'reporté daté');
            if (!$isPostponedWithDate) {
                throw new RuntimeException('La note selectionnee ne correspond pas au statut choisi.');
            }
        }

        if ($status === IntegrationCatalogService::STATUS_RETURN_DEPOT) {
            $attempt = $this->returnDepotAttemptCount($order) + 1;
            $reason = $subStatus !== '' ? $subStatus : 'pas de reponse';

            return sprintf('Tentative n°%d - %s', $attempt, $reason);
        }

        if ($status === IntegrationCatalogService::STATUS_RETURN_FINAL) {
            $reason = $subStatus !== '' ? $subStatus : '3 tentatives';
            $attempts = $this->returnDepotAttemptCount($order);
            $immediateReasons = ['colis non conforme', 'annulé par client', 'annulé par expéditeur'];

            if ($reason === '3 tentatives' && $attempts < 2) {
                throw new RuntimeException('Retour final autorise uniquement apres 3 tentatives terrain.');
            }

            if (!in_array($reason, $immediateReasons, true) && $reason !== '3 tentatives' && $attempts < 2) {
                throw new RuntimeException('Retour final autorise uniquement apres 3 tentatives terrain.');
            }
        }

        return $subStatus !== '' ? $subStatus : null;
    }

    private function returnDepotAttemptCount(Order $order): int
    {
        $order->loadMissing('histories:id,order_id,field_changes,description');

        return $order->histories
            ->filter(function (OrderHistory $history) {
                $fieldChanges = (array) ($history->field_changes ?? []);
                $newStatus = $fieldChanges['order_status']['new'] ?? null;
                $newSubStatus = $fieldChanges['sub_status']['new'] ?? null;

                if (is_string($newStatus) && in_array($newStatus, [
                    IntegrationCatalogService::STATUS_RETURN_DEPOT,
                    IntegrationCatalogService::STATUS_RETURN,
                    'Retour depot',
                ], true)) {
                    return true;
                }

                if (is_string($newSubStatus) && str_starts_with($newSubStatus, 'Tentative n°')) {
                    return true;
                }

                return str_contains((string) $history->description, 'Tentative n°');
            })
            ->count();
    }

    private function deliveredStatuses(): array
    {
        return [
            IntegrationCatalogService::STATUS_DELIVERED,
            'Livree',
            'Livrée',
            'Livre',
        ];
    }

    private function returnedStatuses(): array
    {
        return [
            IntegrationCatalogService::STATUS_RETURN,
            IntegrationCatalogService::STATUS_RETURN_DEPOT,
            IntegrationCatalogService::STATUS_RETURN_FINAL,
            IntegrationCatalogService::STATUS_RETURN_RECEIVED,
            'Retour depot',
            'Retour recu',
            'Retour reçu',
        ];
    }
}
