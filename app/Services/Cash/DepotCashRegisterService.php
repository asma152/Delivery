<?php

namespace App\Services\Cash;

use App\Models\Depot;
use App\Models\DepotCashEntry;
use App\Models\DepotCashRegister;
use App\Models\Runsheet;
use App\Models\User;
use Illuminate\Support\Collection;

class DepotCashRegisterService
{
    public function resolveDepotForUser(User $user, bool $allowAdminGlobal = false): ?Depot
    {
        $role = (string) ($user->role ?? '');

        if ($allowAdminGlobal && $role === 'admin') {
            return null;
        }

        if ($role === 'chef_stock') {
            $managedDepot = Depot::query()
                ->where('responsible_user_id', $user->id)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->first();

            if ($managedDepot) {
                return $managedDepot;
            }
        }

        return Depot::query()
            ->whereHas('drivers', fn ($query) => $query->where('users.id', $user->id))
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    public function getOrCreateRegister(?Depot $depot, User $user): DepotCashRegister
    {
        $register = DepotCashRegister::query()->firstOrCreate(
            [
                'depot_id' => $depot?->id,
                'register_date' => today(),
            ],
            [
                'status' => 'open',
                'opened_by' => $user->id,
                'opened_at' => now(),
                'total_expected' => 0,
                'total_received' => 0,
                'total_missing' => 0,
            ]
        );

        return $this->syncRegister($register, $depot);
    }

    public function syncRegister(DepotCashRegister $register, ?Depot $depot = null): DepotCashRegister
    {
        if (!$register->isOpen()) {
            return $register->loadMissing(['entries.driver', 'opener', 'closer']);
        }

        $depot ??= $register->depot;
        $drivers = $this->driversForRegister($register, $depot)->keyBy('id');
        $entries = $register->entries()->get()->keyBy('driver_id');

        foreach ($drivers as $driverId => $driver) {
            [$expectedAmount, $parcelsCount, $walkInAmount, $walkInCount]
                = $this->calculateDeliveredAmount($driver, $register);

            if ($expectedAmount <= 0 && $parcelsCount === 0 && !$entries->has($driverId)) {
                continue;
            }

            $entry = DepotCashEntry::query()->firstOrNew([
                'cash_register_id' => $register->id,
                'driver_id'        => $driverId,
            ]);

            $this->fillEntry($entry, $expectedAmount, $parcelsCount, $walkInAmount, $walkInCount);
            $entry->save();
        }

        foreach ($entries as $driverId => $entry) {
            if ($drivers->has($driverId)) {
                continue;
            }

            $this->fillEntry($entry, 0.0, 0, 0.0, 0);
            $entry->save();
        }

        $register->recalculateTotals();

        return $register->fresh(['entries.driver', 'opener', 'closer']);
    }

    /**
     * Retourne les livreurs ayant des runsheets ouvertes pour ce dépôt à cette date.
     * Si depot_id est renseigné sur la runsheet → filtre strict par dépôt.
     * Sinon (runsheets historiques sans depot_id) → filtre par appartenance au dépôt.
     *
     * @return Collection<int, User>
     */
    private function driversForRegister(DepotCashRegister $register, ?Depot $depot): Collection
    {
        $query = User::query()
            ->whereIn('role', ['livreur', 'livreur_prive', 'driver'])
            ->where('status', 'active');

        if ($depot) {
            $query->whereHas('assignedRunsheets', function ($runsheets) use ($depot, $register) {
                $runsheets->whereDate('opened_at', $register->register_date)
                    ->where(function ($q) use ($depot) {
                        // Runsheets explicitement liées à ce dépôt (nouvelles)
                        $q->where('depot_id', $depot->id)
                          // OU runsheets sans dépôt assigné ET livreur rattaché à ce dépôt
                          ->orWhereNull('depot_id');
                    });
            });
            // Parmi les runsheets sans depot_id, restreindre aux livreurs du dépôt
            $query->where(function ($scope) use ($depot) {
                $scope->whereHas('depots', fn ($d) => $d->where('depots.id', $depot->id))
                    ->orWhereHas('assignedRunsheets', fn ($rs) => $rs->where('depot_id', $depot->id));
            });
        } else {
            $query->whereHas('assignedRunsheets', fn ($runsheets) => $runsheets
                ->whereDate('opened_at', $register->register_date));
        }

        return $query->orderBy('name')->get(['id', 'name', 'phone']);
    }

    /**
     * Calcule les montants à remettre par un livreur pour ce dépôt à cette date.
     * - Filtre les runsheets par depot_id quand disponible
     * - Sépare les colis passager (is_walk_in) des colis expéditeur
     *
     * @return array{0: float, 1: int, 2: float, 3: int}
     *   [total_amount, total_count, walk_in_amount, walk_in_count]
     */
    private function calculateDeliveredAmount(User $driver, DepotCashRegister $register): array
    {
        $runsheetsQuery = Runsheet::query()
            ->where('driver_id', $driver->id)
            ->whereDate('opened_at', $register->register_date);

        if ($register->depot_id) {
            $runsheetsQuery->where(function ($q) use ($register) {
                $q->where('depot_id', $register->depot_id)
                  ->orWhereNull('depot_id');
            });
        }

        $runsheets = $runsheetsQuery->with(['orders' => function ($query) {
            $query->where(function ($sq) {
                $sq->where('order_status', 'like', 'Livr%')
                   ->orWhere('order_status', 'Livre');
            })->where('payment_method', 'cash');
        }])->get();

        $total        = 0.0;
        $count        = 0;
        $walkInTotal  = 0.0;
        $walkInCount  = 0;

        foreach ($runsheets as $runsheet) {
            foreach ($runsheet->orders as $order) {
                $amount = (float) ($order->total ?? 0);
                $total += $amount;
                $count++;

                if ((bool) $order->is_walk_in) {
                    $walkInTotal += $amount;
                    $walkInCount++;
                }
            }
        }

        return [$total, $count, $walkInTotal, $walkInCount];
    }

    /**
     * Calcule le montant des colis passager (is_walk_in) livrés par un livreur pour ce dépôt.
     * Finance séparée des expéditeurs.
     *
     * @return array{0: float, 1: int}
     */
    public function calculateWalkInAmount(User $driver, DepotCashRegister $register): array
    {
        $runsheetsQuery = Runsheet::query()
            ->where('driver_id', $driver->id)
            ->whereDate('opened_at', $register->register_date)
            ->when($register->depot_id, function ($q) use ($register) {
                $q->where(function ($q2) use ($register) {
                    $q2->where('depot_id', $register->depot_id)->orWhereNull('depot_id');
                });
            });

        $runsheets = $runsheetsQuery->with(['orders' => function ($query) {
            $query->where('is_walk_in', true)
                ->where(function ($sq) {
                    $sq->where('order_status', 'like', 'Livr%')
                       ->orWhere('order_status', 'Livre');
                })->where('payment_method', 'cash');
        }])->get();

        $total = 0.0;
        $count = 0;
        foreach ($runsheets as $runsheet) {
            foreach ($runsheet->orders as $order) {
                $total += (float) ($order->total ?? 0);
                $count++;
            }
        }
        return [$total, $count];
    }

    private function fillEntry(
        DepotCashEntry $entry,
        float          $expectedAmount,
        int            $parcelsCount,
        float          $walkInAmount = 0.0,
        int            $walkInCount  = 0,
    ): void {
        $receivedAmount = $entry->received_amount !== null ? (float) $entry->received_amount : null;
        $difference     = $receivedAmount === null ? 0.0 : $receivedAmount - $expectedAmount;
        $status         = $receivedAmount === null
            ? 'pending'
            : ($receivedAmount >= $expectedAmount ? 'complete' : 'missing');

        $entry->fill([
            'parcels_count'   => $parcelsCount,
            'expected_amount' => $expectedAmount,
            'walk_in_amount'  => $walkInAmount,
            'walk_in_count'   => $walkInCount,
            'difference'      => $difference,
            'status'          => $status,
        ]);
    }
}
