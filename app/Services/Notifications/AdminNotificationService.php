<?php

namespace App\Services\Notifications;

use App\Jobs\StoreAdminNotificationJob;
use App\Models\AdminNotification;
use App\Models\Depot;
use App\Models\DepotAlert;
use App\Models\HrAttendanceRecord;
use App\Models\Order;
use App\Models\Runsheet;
use App\Models\User;
use App\Support\Orders\OrderBarcodeService;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class AdminNotificationService
{
    public function __construct(
        private readonly OrderBarcodeService $barcodes,
        private readonly Dispatcher $dispatcher
    )
    {
    }

    public function forOrderStatus(Order $order, ?string $oldStatus, string $newStatus, ?string $subStatus = null): ?AdminNotification
    {
        $payload = $this->payloadForStatus($order, $oldStatus, $newStatus, $subStatus);

        if ($payload === null) {
            return null;
        }

        $basePayload = array_merge($payload, [
            'order_id' => $order->id,
            'actor_id' => auth()->id(),
            'barcode' => $this->orderBarcode($order),
            'order_status' => $newStatus,
            'sub_status' => $subStatus,
        ]);

        $notification = $this->storeOrQueue(array_merge($basePayload, [
            'audience_role' => 'admin',
        ]));

        if ($order->shipper_id) {
            $order->loadMissing('shipper:id,role');

            $this->storeOrQueue(array_merge($basePayload, [
                'audience_user_id' => $order->shipper_id,
                'audience_role' => (string) ($order->shipper?->role ?? 'expediteur'),
                'action_url' => route('shipper.orders.index', [
                    'open_order' => $order->id,
                ]),
            ]));
        }

        // Les livreurs ne reçoivent pas de notifications de livraison — réservé admin/dépôt/expéditeur.

        return $notification;
    }

    public function forShipperPriceChanged(Order $order, User $shipper, float $oldTotal, float $newTotal): ?AdminNotification
    {
        $notification = $this->storeOrQueue([
            'order_id' => $order->id,
            'actor_id' => auth()->id(),
            'audience_role' => 'admin',
            'barcode' => $this->orderBarcode($order),
            'type' => 'shipper_price_updated',
            'title' => 'Prix modifie par l expediteur',
            'message' => sprintf(
                '%s a modifie le montant de %s DT a %s DT pour le colis %s.',
                $shipper->name,
                number_format($oldTotal, 2, '.', ' '),
                number_format($newTotal, 2, '.', ' '),
                $this->orderBarcode($order)
            ),
            'color' => 'amber',
            'icon' => 'ti ti-cash-banknote-edit',
            'action_url' => route('admin.orders.index', [
                'search' => (string) $order->id,
                'open_order' => $order->id,
            ]),
            'context' => [
                'shipper_id' => $shipper->id,
                'shipper_name' => $shipper->name,
                'old_total' => $oldTotal,
                'new_total' => $newTotal,
            ],
        ]);

        // Les livreurs ne reçoivent pas de notifications de modification de prix.

        return $notification;
    }

    public function forRunsheetCashGap(Runsheet $runsheet, float $missingAmount, int $remainingOrders): ?AdminNotification
    {
        $runsheet->loadMissing('driver:id,name');

        return $this->storeOrQueue([
            'actor_id' => auth()->id(),
            'audience_role' => 'admin',
            'type' => 'runsheet_cash_gap',
            'title' => 'Runsheet non cloturable',
            'message' => sprintf(
                'Runsheet #%d bloquee: %d commande(s) non soldee(s), %s DT encore en attente pour %s.',
                $runsheet->id,
                $remainingOrders,
                number_format($missingAmount, 2, '.', ' '),
                $runsheet->driver?->name ?? 'le livreur'
            ),
            'color' => 'rose',
            'icon' => 'ti ti-alert-triangle',
            'action_url' => route('admin.runsheets.show', $runsheet),
            'context' => [
                'runsheet_id' => $runsheet->id,
                'driver_id' => $runsheet->driver_id,
                'missing_amount' => $missingAmount,
                'remaining_orders' => $remainingOrders,
            ],
        ]);
    }

    public function latestPayload(int $limit = 20): array
    {
        $visibleQuery = $this->visibleQueryForCurrentUser();
        $notifications = (clone $visibleQuery)
            ->latest()
            ->limit($limit)
            ->get();

        return [
            'unread_count' => (clone $visibleQuery)->whereNull('read_at')->count(),
            'total' => (clone $visibleQuery)->count(),
            'notifications' => $notifications->map(fn (AdminNotification $notification) => $this->serialize($notification))->values(),
        ];
    }

    public function markAllAsRead(): void
    {
        $this->visibleQueryForCurrentUser()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markAsRead(AdminNotification $notification): void
    {
        if (!$this->isVisibleToCurrentUser($notification)) {
            return;
        }

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }
    }

    public function forDepotAlert(DepotAlert $alert): ?AdminNotification
    {
        $alert->loadMissing([
            'depot:id,name,code',
            'sender:id,name,role',
            'receiver:id,name,role',
        ]);

        $recipient = $alert->receiver;
        $recipientRole = (string) ($recipient?->role ?? '');
        $actionUrl = in_array($recipientRole, ['chef_stock', 'agent_stock'], true)
            ? route('admin.depot-attendance.today', ['depot_id' => $alert->depot_id])
            : route('admin.depots.show', $alert->depot_id);

        return $this->storeOrQueue([
            'actor_id' => auth()->id(),
            'audience_user_id' => $recipient?->id,
            'audience_role' => $recipient?->role,
            'type' => 'depot_alert',
            'title' => 'Alerte depot',
            'message' => sprintf(
                '%s | %s%s',
                $alert->depot?->displayLabel() ?? 'Depot',
                $alert->title,
                $recipient?->name ? ' | Destinataire: ' . $recipient->name : ''
            ),
            'color' => match ($alert->priority) {
                'critical' => 'rose',
                'high' => 'amber',
                'low' => 'blue',
                default => 'emerald',
            },
            'icon' => match ($alert->priority) {
                'critical' => 'ti ti-alert-octagon',
                'high' => 'ti ti-alert-triangle',
                'low' => 'ti ti-bell',
                default => 'ti ti-speakerphone',
            },
            'action_url' => $actionUrl,
            'context' => [
                'depot_alert_id' => $alert->id,
                'depot_id' => $alert->depot_id,
                'priority' => $alert->priority,
                'receiver_id' => $recipient?->id,
                'sender_role' => $alert->sender?->role,
                'receiver_role' => $recipientRole,
            ],
        ]);
    }

    public function forAttendanceAlert(
        HrAttendanceRecord $record,
        Depot $depot,
        User $driver,
        User $recipient
    ): ?AdminNotification {
        $record->loadMissing('depot');
        $isAbsence = $record->status === 'absent';
        $title = $isAbsence ? 'Absence livreur' : 'Retard livreur';
        $messageParts = [
            $driver->name,
            $isAbsence
                ? 'signale absent'
                : 'signale en retard' . ($record->late_minutes > 0 ? ' (' . $record->late_minutes . ' min)' : ''),
            'Date: ' . optional($record->attendance_date)->format('d/m/Y'),
            'Depot: ' . ($depot->displayLabel() ?: $depot->name),
            $driver->phone ? 'Tel: ' . $driver->phone : null,
            $driver->address ? 'Adresse: ' . $driver->address : null,
        ];

        return $this->storeOrQueue([
            'actor_id' => auth()->id(),
            'audience_user_id' => $recipient->id,
            'audience_role' => $recipient->role,
            'type' => $isAbsence ? 'attendance_absence' : 'attendance_late',
            'title' => $title,
            'message' => implode(' | ', array_values(array_filter($messageParts))),
            'color' => $isAbsence ? 'rose' : 'amber',
            'icon' => $isAbsence ? 'ti ti-user-x' : 'ti ti-clock-hour-4',
            'action_url' => route('hr.attendance.index', [
                'date' => optional($record->attendance_date)->format('Y-m-d'),
                'depot_id' => $depot->id,
            ]),
            'context' => [
                'attendance_record_id' => $record->id,
                'driver_id' => $driver->id,
                'driver_name' => $driver->name,
                'driver_phone' => $driver->phone,
                'driver_address' => $driver->address,
                'depot_id' => $depot->id,
                'depot_name' => $depot->name,
                'attendance_date' => optional($record->attendance_date)->toDateString(),
                'late_minutes' => (int) $record->late_minutes,
                'status' => $record->status,
            ],
        ]);
    }

    private function storeOrQueue(array $payload): ?AdminNotification
    {
        $payload = $this->preparePayload($payload);

        if ($this->shouldStoreSynchronously()) {
            $notification = AdminNotification::create($payload);

            Log::channel('operations')->info('Admin notification stored synchronously.', [
                'notification_id' => $notification->id,
                'type' => $notification->type,
            ]);

            return $notification;
        }

        StoreAdminNotificationJob::dispatch($payload);

        Log::channel('operations')->info('Admin notification queued.', [
            'type' => $payload['type'] ?? null,
            'title' => $payload['title'] ?? null,
            'queue' => config('platform.notifications.queue_name', 'notifications'),
        ]);

        return null;
    }

    private function preparePayload(array $payload): array
    {
        $payload['created_at'] = $payload['created_at'] ?? now();
        $payload['updated_at'] = $payload['updated_at'] ?? now();

        return $payload;
    }

    private function shouldStoreSynchronously(): bool
    {
        if (!(bool) config('platform.notifications.queue', true)) {
            return true;
        }

        if (app()->runningUnitTests() && (bool) config('platform.notifications.force_sync_in_tests', true)) {
            return true;
        }

        if (app()->isLocal()) {
            return true;
        }

        return (string) config('queue.default') === 'sync';
    }

    private function latestRunsheetForNotification(Order $order): ?Runsheet
    {
        return $order->runsheets()
            ->with('driver:id,name,role')
            ->latest('opened_at')
            ->latest('id')
            ->first();
    }

    private function payloadForStatus(Order $order, ?string $oldStatus, string $newStatus, ?string $subStatus): ?array
    {
        $barcode = $this->orderBarcode($order);

        if ($newStatus === 'Livré') {
            return [
                'type' => 'delivered',
                'title' => 'Colis livré',
                'message' => "Le colis {$barcode} a été livré.",
                'color' => 'emerald',
                'icon' => 'ti ti-truck-delivery',
            ];
        }

        if ($newStatus === 'En livraison') {
            return [
                'type' => 'in_delivery',
                'title' => 'Colis en cours de livraison',
                'message' => "Le colis {$barcode} est en cours de livraison.",
                'color' => 'emerald',
                'icon' => 'ti ti-truck',
            ];
        }

        if ($newStatus === 'Retour' || $newStatus === 'Retour dépôt' || $newStatus === 'Retour final' || $newStatus === 'Retour reçu') {
            $attempt = $this->attemptLabel($subStatus);

            return [
                'type' => 'failed_delivery',
                'title' => 'Livraison non effectuée',
                'message' => "La livraison du colis {$barcode} n'a pas pu être effectuée{$attempt}.",
                'color' => 'rose',
                'icon' => 'ti ti-truck-off',
            ];
        }

        if ($newStatus === 'Au dépôt') {
            return [
                'type' => 'at_depot',
                'title' => 'Colis arrivé au dépôt',
                'message' => "Le colis {$barcode} est arrivé au dépôt.",
                'color' => 'blue',
                'icon' => 'ti ti-building-warehouse',
            ];
        }

        if ($newStatus === 'En attente') {
            return [
                'type' => 'pending',
                'title' => 'Colis en attente',
                'message' => "Le colis {$barcode} est en attente de traitement.",
                'color' => 'blue',
                'icon' => 'ti ti-hourglass-empty',
            ];
        }

        if ($newStatus === 'À vérifier') {
            return [
                'type' => 'warning',
                'title' => 'Colis à vérifier',
                'message' => "Le colis {$barcode} nécessite une vérification.",
                'color' => 'amber',
                'icon' => 'ti ti-alert-triangle',
            ];
        }

        if ($oldStatus !== $newStatus) {
            return [
                'type' => 'status',
                'title' => 'Statut mis à jour',
                'message' => "Le colis {$barcode} est passé au statut {$newStatus}.",
                'color' => 'blue',
                'icon' => 'ti ti-refresh',
            ];
        }

        return null;
    }

    private function orderBarcode(Order $order): string
    {
        return $this->barcodes->resolve($order);
    }

    private function attemptLabel(?string $subStatus): string
    {
        $subStatus = trim((string) $subStatus);

        if ($subStatus === '') {
            return '';
        }

        if (preg_match('/(\d+)/', $subStatus, $matches)) {
            return " pour la tentative n°{$matches[1]}";
        }

        return " ({$subStatus})";
    }

    private function visibleQueryForCurrentUser(): Builder
    {
        $user = auth()->user();
        $query = AdminNotification::query();

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        $role = (string) ($user->role ?? '');

        if (in_array($role, ['rh', 'financier'], true)) {
            return $query->where(function (Builder $builder) use ($user, $role) {
                $builder->where('audience_user_id', $user->id)
                    ->orWhere('audience_role', $role);
            });
        }

        if (in_array($role, ['expediteur', 'shipper'], true)) {
            return $query->where(function (Builder $builder) use ($user, $role) {
                $builder->where('audience_user_id', $user->id)
                    ->orWhere(function (Builder $roleScoped) use ($role) {
                        $roleScoped->where('audience_role', $role)
                            ->whereNull('audience_user_id');
                    });
            });
        }

        if (in_array($role, ['livreur', 'livreur_prive', 'driver'], true)) {
            // Les livreurs voient uniquement les notifications qui leur sont spécifiquement adressées (par user_id).
            // Les notifications de livraison génériques (audience_role seulement) sont réservées admin/dépôt/expéditeur.
            return $query->where('audience_user_id', $user->id);
        }

        return $query->where(function (Builder $builder) use ($user, $role) {
            $builder->where(function (Builder $shared) {
                $shared->whereNull('audience_user_id')
                    ->whereNull('audience_role');
            })->orWhere('audience_user_id', $user->id)
                ->orWhere('audience_role', $role);
        });
    }

    private function isVisibleToCurrentUser(AdminNotification $notification): bool
    {
        return $this->visibleQueryForCurrentUser()
            ->whereKey($notification->getKey())
            ->exists();
    }

    private function serialize(AdminNotification $notification): array
    {
        $actionUrl = $notification->action_url;

        if (!$actionUrl && $notification->order_id) {
            $user = auth()->user();
            $role = (string) ($user?->role ?? '');

            if (in_array($role, ['expediteur', 'shipper'], true)) {
                $actionUrl = route('shipper.orders.index', [
                    'search' => (string) $notification->order_id,
                    'open_order' => $notification->order_id,
                ]);
            } else {
                $actionUrl = route('admin.orders.index', [
                    'search' => (string) $notification->order_id,
                    'open_order' => $notification->order_id,
                ]);
            }
        }

        return [
            'id' => $notification->id,
            'order_id' => $notification->order_id,
            'order_url' => $actionUrl,
            'type' => $notification->type,
            'title' => $notification->title,
            'message' => $notification->message,
            'barcode' => $notification->barcode,
            'color' => $notification->color,
            'icon' => $notification->icon,
            'action_label' => str_starts_with((string) $notification->type, 'attendance_')
                ? "Ouvrir l'alerte"
                : 'Ouvrir la commande',
            'is_read' => $notification->is_read,
            'created_at' => $notification->created_at?->toIso8601String(),
            'created_label' => $notification->created_at?->locale('fr')->isoFormat('HH:mm dddd D MMMM YYYY'),
        ];
    }
}
