<?php

namespace App\Services\Depots;

use App\Models\Depot;
use App\Models\DepotAlert;
use App\Models\Order;
use App\Models\User;
use App\Services\Notifications\AdminNotificationService;
use App\Support\Roles\RoleCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DepotService
{
    private const REGION_OPTIONS = [
        'Ariana', 'Beja', 'Ben Arous', 'Bizerte', 'Gabes', 'Gafsa', 'Jendouba', 'Kairouan',
        'Kasserine', 'Kebili', 'Kef', 'Mahdia', 'La Manouba', 'Medenine', 'Monastir',
        'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine', 'Tozeur',
        'Tunis', 'Zaghouan',
    ];

    private const DAY_OPTIONS = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

    private const TYPE_OPTIONS = [
        'principal' => 'Depot principal',
        'regional' => 'Hub regional',
        'urban' => 'Depot urbain',
        'sorting' => 'Centre de tri',
        'last_mile' => 'Dernier kilometre',
    ];

    private const DELIVERY_ZONE_GROUPS = [
        'Tunis' => ['Tunis Ville', 'La Marsa', 'Carthage', 'Le Kram', 'La Goulette', 'Sidi Bou Said', 'El Menzah', 'El Omrane', 'Bab Souika', 'Bab Bhar'],
        'Ariana' => ['Ariana Ville', 'La Soukra', 'Raoued', 'Kalaat El Andalous', 'Sidi Thabet', 'Ettadhamen', 'Mnihla'],
        'Ben Arous' => ['Ben Arous', 'Mourouj', 'Hammam Lif', 'Hammam Chott', 'Rades', 'Megrine', 'Mohamedia', 'Fouchana', 'Mornag', 'Bou Mhel'],
        'Manouba' => ['Manouba', 'Den Den', 'Douar Hicher', 'Oued Ellil', 'Tebourba', 'Jedaida', 'Mornaguia', 'Borj El Amri'],
        'Nabeul' => ['Nabeul', 'Hammamet', 'Dar Chaabane', 'Beni Khiar', 'Korba', 'Menzel Temime', 'Kelibia', 'Soliman', 'Grombalia', 'Takelsa', 'El Haouaria'],
        'Zaghouan' => ['Zaghouan', 'Zriba', 'El Fahs', 'Bir Mcherga', 'Nadhour', 'Saouaf'],
        'Bizerte' => ['Bizerte', 'Menzel Bourguiba', 'Mateur', 'Ras Jebel', 'Ghar El Melh', 'Sejnane', 'Joumine', 'Tinja', 'Utique'],
        'Beja' => ['Beja', 'Medjez El Bab', 'Teboursouk', 'Testour', 'Nefza', 'Amdoun', 'Goubellat'],
        'Jendouba' => ['Jendouba', 'Tabarka', 'Ain Draham', 'Fernana', 'Bou Salem', 'Ghardimaou', 'Oued Meliz'],
        'Kef' => ['Le Kef', 'Dahmani', 'Tajerouine', 'Sakiet Sidi Youssef', 'Nebeur', 'Jerissa', 'Kalaat Senan'],
        'Siliana' => ['Siliana', 'Bou Arada', 'Gaafour', 'Makthar', 'Rouhia', 'Bargou', 'Kesra'],
        'Sousse' => ['Sousse', 'Hammam Sousse', 'Akouda', 'Kalaa Kebira', 'Kalaa Seghira', 'Msaken', 'Enfidha', 'Hergla', 'Bouficha'],
        'Monastir' => ['Monastir', 'Ksar Hellal', 'Moknine', 'Jemmal', 'Sahline', 'Teboulba', 'Bekalta', 'Bembla', 'Sayada', 'Lamta'],
        'Mahdia' => ['Mahdia', 'Ksour Essef', 'Chebba', 'El Jem', 'Bou Merdes', 'Sidi Alouane', 'Mellouleche'],
        'Sfax' => ['Sfax', 'Sakiet Ezzit', 'Sakiet Eddaier', 'Chihia', 'Gremda', 'Thyna', 'Agareb', 'Menzel Chaker', 'Kerkennah', 'Jebeniana', 'El Hencha'],
        'Kairouan' => ['Kairouan', 'Chebika', 'Sbikha', 'Haffouz', 'Hajeb El Ayoun', 'Nasrallah', 'Oueslatia', 'Bou Hajla'],
        'Kasserine' => ['Kasserine', 'Sbeitla', 'Feriana', 'Thala', 'Sbiba', 'Foussana', 'Hidra', 'Majel Bel Abbes'],
        'Sidi Bouzid' => ['Sidi Bouzid', 'Menzel Bouzaiane', 'Meknassy', 'Regueb', 'Bir El Haffey', 'Jilma', 'Souk Jedid'],
        'Gabes' => ['Gabes', 'Mareth', 'El Hamma', 'Metouia', 'Ghannouch', 'Matmata', 'Nouvelle Matmata', 'Menzel Habib'],
        'Medenine' => ['Medenine', 'Djerba Houmt Souk', 'Djerba Midoun', 'Djerba Ajim', 'Zarzis', 'Ben Gardane', 'Beni Khedache'],
        'Tataouine' => ['Tataouine', 'Ghomrassen', 'Remada', 'Bir Lahmar', 'Dhehiba', 'Smar'],
        'Gafsa' => ['Gafsa', 'Metlaoui', 'Redeyef', 'Moulares', 'El Ksar', 'Mdhilla', 'Sened'],
        'Tozeur' => ['Tozeur', 'Nefta', 'Degache', 'Tameghza', 'Hazoua'],
        'Kebili' => ['Kebili', 'Douz', 'Souk Lahad', 'El Faouar', 'Jemna'],
    ];

    public function __construct(private readonly AdminNotificationService $notifications)
    {
    }

    private function driverRoleValues(): array
    {
        return RoleCatalog::driverPortalValues();
    }

    private function depotManagerRoleValues(): array
    {
        return collect(RoleCatalog::all())
            ->filter(fn (array $role) => ($role['portal'] ?? null) === 'admin' && ($role['manages_depots'] ?? false))
            ->keys()
            ->values()
            ->all();
    }

    public function indexData(array $filters): array
    {
        $filters = [
            'search' => trim((string) ($filters['search'] ?? '')),
            'status' => trim((string) ($filters['status'] ?? '')),
            'region' => trim((string) ($filters['region'] ?? '')),
        ];

        $allQuery = Depot::query()
            ->with([
                'responsible:id,name,role,profile_photo_path',
                'images',
            ])
            ->withCount([
                'drivers as drivers_count' => fn (Builder $query) => $query
                    ->whereIn('role', $this->driverRoleValues())
                    ->where('status', 'active'),
            ]);

        $this->applyFilters($allQuery, $filters);

        $allDepots = $allQuery
            ->orderByDesc('is_default')
            ->orderByDesc('status')
            ->orderBy('name')
            ->get();

        $orderCounts = $this->orderCountsByDepotLabel($allDepots);
        $decoratedAllDepots = $allDepots->map(fn (Depot $depot) => $this->decorateDepot($depot, $orderCounts));

        $pagedQuery = Depot::query()
            ->with([
                'responsible:id,name,role,profile_photo_path',
                'images',
            ])
            ->withCount([
                'drivers as drivers_count' => fn (Builder $query) => $query
                    ->whereIn('role', $this->driverRoleValues())
                    ->where('status', 'active'),
            ]);

        $this->applyFilters($pagedQuery, $filters);

        $depots = $pagedQuery
            ->orderByDesc('is_default')
            ->orderByDesc('status')
            ->orderBy('name')
            ->paginate(6)
            ->withQueryString();

        $depots->setCollection(
            $depots->getCollection()
                ->map(fn (Depot $depot) => $this->decorateDepot($depot, $orderCounts))
        );

        $totalCount = $decoratedAllDepots->count();
        $activeCount = $decoratedAllDepots->where('status', 'active')->count();
        $inactiveCount = $decoratedAllDepots->where('status', 'inactive')->count();
        $totalCapacity = (float) $decoratedAllDepots->sum(fn (Depot $depot) => (float) ($depot->capacity_sqm ?? 0));
        $usedCapacity = (float) $decoratedAllDepots->sum(fn (Depot $depot) => (float) ($depot->used_capacity_sqm ?? 0));
        $highLoadCount = $decoratedAllDepots->filter(fn (Depot $depot) => (int) $depot->utilization_rate >= 80)->count();
        $regionBreakdown = $this->regionBreakdown($decoratedAllDepots);

        return [
            'filters' => $filters,
            'depots' => $depots,
            'stats' => [
                'total' => $totalCount,
                'active' => $activeCount,
                'inactive' => $inactiveCount,
                'active_percentage' => $totalCount > 0 ? (int) round(($activeCount / $totalCount) * 100) : 0,
                'inactive_percentage' => $totalCount > 0 ? (int) round(($inactiveCount / $totalCount) * 100) : 0,
                'total_capacity' => $totalCapacity,
                'used_capacity' => $usedCapacity,
                'available_capacity' => max($totalCapacity - $usedCapacity, 0),
                'high_load_count' => $highLoadCount,
            ],
            'regionBreakdown' => $regionBreakdown,
            'alerts' => $this->serializeAlerts($this->recentAlerts()),
            'alertStats' => $this->alertStats(),
            'alertDepotOptions' => $this->alertDepotOptions(),
            'statusOptions' => [
                ['value' => '', 'label' => 'Statut'],
                ['value' => 'active', 'label' => 'Actif'],
                ['value' => 'inactive', 'label' => 'Inactif'],
            ],
            'regionOptions' => $this->regionOptions(),
        ];
    }

    public function createPageData(): array
    {
        return $this->formPageData(new Depot([
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven'],
        ]), 'create');
    }

    public function detailPageData(Depot $depot, string $mode = 'show'): array
    {
        $depot->load([
            'responsible:id,name,role,profile_photo_path',
            'images',
        ]);

        $depot->loadCount([
            'drivers as drivers_count' => fn (Builder $query) => $query
                ->whereIn('role', $this->driverRoleValues())
                ->where('status', 'active'),
        ]);

        $decorated = $this->decorateDepot(
            $depot,
            collect([$depot->displayLabel() => $this->ordersCountForDepot($depot)])
        );

        return $this->formPageData($decorated, $mode);
    }

    public function create(array $validated): Depot
    {
        return DB::transaction(function () use ($validated) {
            $depot = new Depot();
            $this->fillAndPersist($depot, $validated, true);

            return $depot->fresh(['responsible:id,name,role,profile_photo_path', 'images']);
        });
    }

    public function update(Depot $depot, array $validated): Depot
    {
        return DB::transaction(function () use ($depot, $validated) {
            $this->fillAndPersist($depot, $validated, false);

            return $depot->fresh(['responsible:id,name,role,profile_photo_path', 'images']);
        });
    }

    public function delete(Depot $depot): void
    {
        DB::transaction(function () use ($depot) {
            if (Depot::query()->count() <= 1) {
                throw new RuntimeException('Impossible de supprimer le dernier depot du systeme.');
            }

            $fallbackDepot = Depot::query()
                ->whereKeyNot($depot->id)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->first();

            $oldLabel = $depot->displayLabel();

            if ($fallbackDepot) {
                Order::query()
                    ->where('current_depot', $oldLabel)
                    ->update(['current_depot' => $fallbackDepot->displayLabel()]);
            }

            foreach ($depot->images as $image) {
                Storage::disk('public')->delete($image->path);
            }

            $wasDefault = (bool) $depot->is_default;
            $depot->delete();

            if ($wasDefault && $fallbackDepot) {
                $fallbackDepot->forceFill(['is_default' => true, 'status' => 'active'])->save();
            }
        });
    }

    public function createAlert(array $validated): DepotAlert
    {
        return DB::transaction(function () use ($validated) {
            $depot = Depot::query()
                ->with('responsible:id,name,email,phone,status')
                ->findOrFail($validated['depot_id']);

            /** @var User|null $sender */
            $sender = auth()->user();
            if (!$sender instanceof User) {
                throw new RuntimeException('Impossible d envoyer une alerte sans utilisateur authentifie.');
            }

            $receiver = $this->resolveAlertReceiver($depot, $sender);

            $alert = DepotAlert::query()->create([
                'depot_id' => $depot->id,
                'sender_id' => $sender->id,
                'receiver_id' => $receiver?->id,
                'title' => trim((string) $validated['title']),
                'message' => trim((string) $validated['message']),
                'priority' => $validated['priority'] ?? 'normal',
                'status' => 'active',
            ]);

            $this->notifications->forDepotAlert($alert);

            return $alert;
        });
    }

    public function markAlertAsRead(DepotAlert $alert): void
    {
        if ($alert->read_at !== null || $alert->status === 'resolved') {
            return;
        }

        $alert->forceFill([
            'read_at' => now(),
            'status' => 'read',
        ])->save();
    }

    public function resolveAlert(DepotAlert $alert): void
    {
        $alert->forceFill([
            'read_at' => $alert->read_at ?? now(),
            'resolved_at' => now(),
            'resolved_by' => auth()->id(),
            'status' => 'resolved',
        ])->save();
    }

    public function regionOptions(): array
    {
        return collect(self::REGION_OPTIONS)
            ->merge(
                Depot::query()
                    ->whereNotNull('region')
                    ->where('region', '!=', '')
                    ->orderBy('region')
                    ->pluck('region')
            )
            ->map(fn ($region) => trim((string) $region))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function formPageData(Depot $depot, string $mode): array
    {
        $responsibles = User::query()
            ->where('status', 'active')
            ->whereIn('role', $this->depotManagerRoleValues())
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'email', 'phone', 'profile_photo_path']);

        return [
            'depot' => $depot,
            'pageMode' => $mode,
            'regionOptions' => $this->regionOptions(),
            'dayOptions' => self::DAY_OPTIONS,
            'typeOptions' => self::TYPE_OPTIONS,
            'zoneOptions' => $this->deliveryZoneOptions(),
            'responsibleOptions' => $responsibles,
            'depotAlerts' => $depot->exists ? $this->serializeAlerts($this->recentAlerts($depot, 8)) : [],
            'alertStats' => $depot->exists ? $this->alertStats($depot) : ['active' => 0, 'received' => 0, 'resolved_today' => 0],
        ];
    }

    private function fillAndPersist(Depot $depot, array $validated, bool $creating): void
    {
        $oldLabel = $depot->exists ? $depot->displayLabel() : null;
        $oldResponsibleUserId = $depot->exists ? (int) ($depot->responsible_user_id ?? 0) : 0;
        $payload = $this->normalizePayload($depot, $validated, $creating);

        if ($payload['is_default']) {
            Depot::query()->whereKeyNot($depot->id)->update(['is_default' => false]);
        } elseif ($depot->exists && $depot->is_default && !Depot::query()->whereKeyNot($depot->id)->where('is_default', true)->exists()) {
            $payload['is_default'] = true;
        }

        if ($payload['is_default']) {
            $payload['status'] = 'active';
        }

        $depot->fill($payload);
        $depot->save();
        $this->syncResponsibleUserLink($depot, $oldResponsibleUserId > 0 ? $oldResponsibleUserId : null);

        $this->syncImages($depot, $validated);

        if ($oldLabel && $oldLabel !== $depot->displayLabel()) {
            Order::query()
                ->where('current_depot', $oldLabel)
                ->update(['current_depot' => $depot->displayLabel()]);
        }
    }

    private function normalizePayload(Depot $depot, array $validated, bool $creating): array
    {
        $isDefault = (bool) ($validated['is_default'] ?? false);

        if ($creating && !Depot::query()->exists()) {
            $isDefault = true;
        }

        $address = $validated['address'] ?? null;
        $region = $validated['region'] ?? null;
        $location = $validated['location'] ?? null;

        if (($location === null || trim((string) $location) === '') && $address) {
            $location = mb_substr(trim((string) $address), 0, 255);
        }

        if (($location === null || trim((string) $location) === '') && $region) {
            $location = $region;
        }

        $openingDays = collect($validated['opening_days'] ?? [])
            ->map(fn ($day) => trim((string) $day))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (($validated['is_sunday_open'] ?? false) && !in_array('Dim', $openingDays, true)) {
            $openingDays[] = 'Dim';
        }

        if ($openingDays === []) {
            $openingDays = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven'];
        }

        $deliveryZones = $this->extractDeliveryZones($validated['delivery_zone'] ?? []);
        $responsibleUserId = array_key_exists('responsible_user_id', $validated)
            ? ($validated['responsible_user_id'] ?: null)
            : $depot->responsible_user_id;
        $responsibleUser = $responsibleUserId
            ? User::query()->find($responsibleUserId, ['id', 'name', 'email', 'phone'])
            : null;

        return [
            'name' => trim((string) $validated['name']),
            'code' => trim((string) ($validated['code'] ?? '')) !== '' ? trim((string) $validated['code']) : $this->generateUniqueCode(),
            'region' => $region ?: null,
            'responsible_user_id' => $responsibleUser?->id ?: $responsibleUserId,
            'responsible_name' => trim((string) ($responsibleUser?->name ?: ($validated['responsible_name'] ?? $depot->responsible_name ?? ''))),
            'responsible_email' => $responsibleUser?->email ?: (($validated['responsible_email'] ?? $depot->responsible_email ?? null) ?: null),
            'responsible_phone' => $responsibleUser?->phone ?: (($validated['responsible_phone'] ?? $depot->responsible_phone ?? null) ?: null),
            'created_by' => $creating ? auth()->id() : ($depot->created_by ?: auth()->id()),
            'location' => $location ?: null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $address ?: null,
            'capacity_sqm' => $validated['capacity_sqm'] ?? null,
            'opening_time' => $validated['opening_time'] ?? '08:00',
            'closing_time' => $validated['closing_time'] ?? '18:00',
            'opening_days' => $openingDays,
            'description' => $validated['description'] ?? null,
            'max_couriers' => $validated['max_couriers'] ?? null,
            'max_vehicles' => $validated['max_vehicles'] ?? null,
            'coverage_km' => $validated['coverage_km'] ?? null,
            'depot_type' => $validated['depot_type'] ?? null,
            'delivery_zone' => $deliveryZones !== [] ? implode(' | ', $deliveryZones) : null,
            'avg_processing_minutes' => $validated['avg_processing_minutes'] ?? null,
            'status' => $validated['status'] ?? 'active',
            'is_default' => $isDefault,
            'is_sunday_open' => (bool) ($validated['is_sunday_open'] ?? false),
        ];
    }

    private function syncImages(Depot $depot, array $validated): void
    {
        $removeIds = collect($validated['remove_image_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        if ($removeIds->isNotEmpty()) {
            $imagesToDelete = $depot->images()->whereIn('id', $removeIds)->get();

            foreach ($imagesToDelete as $image) {
                Storage::disk('public')->delete($image->path);
                $image->delete();
            }
        }

        $selectedExistingCoverId = $validated['cover_image_id'] ?? null;
        if ($selectedExistingCoverId !== null && $removeIds->contains((int) $selectedExistingCoverId)) {
            $selectedExistingCoverId = null;
        }

        $selectedNewCoverIndex = $validated['cover_image_new_index'] ?? null;

        $files = collect($validated['images'] ?? [])
            ->filter(fn ($file) => $file instanceof UploadedFile)
            ->values();

        $remainingSlots = max(4 - (int) $depot->images()->count(), 0);

        if ($files->count() > $remainingSlots) {
            throw new RuntimeException('Un depot peut contenir au maximum 4 photos.');
        }

        $shouldResetCover = $selectedExistingCoverId !== null || $selectedNewCoverIndex !== null;
        if ($shouldResetCover) {
            $depot->images()->update(['is_cover' => false]);
        }

        if ($files->isEmpty()) {
            if ($selectedExistingCoverId !== null) {
                $depot->images()->whereKey((int) $selectedExistingCoverId)->update(['is_cover' => true]);
            }

            $this->ensureCoverImage($depot);
            return;
        }

        $nextSortOrder = (int) ($depot->images()->max('sort_order') ?? 0);

        foreach ($files as $index => $file) {
            $nextSortOrder++;
            $path = $file->store('depots', 'public');

            $depot->images()->create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'is_cover' => $selectedNewCoverIndex !== null && (int) $selectedNewCoverIndex === $index,
                'sort_order' => $nextSortOrder,
            ]);
        }

        if ($selectedExistingCoverId !== null) {
            $depot->images()->whereKey((int) $selectedExistingCoverId)->update(['is_cover' => true]);
        }

        $this->ensureCoverImage($depot);
    }

    private function ensureCoverImage(Depot $depot): void
    {
        $coverImage = $depot->images()->where('is_cover', true)->first();

        if ($coverImage) {
            return;
        }

        $fallbackImage = $depot->images()->orderBy('sort_order')->orderBy('id')->first();

        if ($fallbackImage) {
            $fallbackImage->forceFill(['is_cover' => true])->save();
        }
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['search'] !== '') {
            $search = $filters['search'];

            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('code', 'like', '%' . $search . '%')
                    ->orWhere('region', 'like', '%' . $search . '%')
                    ->orWhere('location', 'like', '%' . $search . '%')
                    ->orWhere('address', 'like', '%' . $search . '%')
                    ->orWhere('responsible_name', 'like', '%' . $search . '%')
                    ->orWhere('responsible_email', 'like', '%' . $search . '%')
                    ->orWhere('responsible_phone', 'like', '%' . $search . '%')
                    ->orWhereHas('responsible', function (Builder $responsibleQuery) use ($search) {
                        $responsibleQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['region'] !== '') {
            $query->where('region', $filters['region']);
        }
    }

    private function decorateDepot(Depot $depot, Collection $orderCounts): Depot
    {
        $driverCount = (int) ($depot->drivers_count ?? 0);
        $orderCount = (int) ($orderCounts->get($depot->displayLabel()) ?? 0);
        $utilizationRate = $this->utilizationRate($depot, $driverCount, $orderCount);
        $capacity = (float) ($depot->capacity_sqm ?? 0);
        $usedCapacity = $capacity > 0 ? round(($capacity * $utilizationRate) / 100, 2) : 0;

        $depot->setAttribute('region_label', $depot->region ?: 'Non renseignee');
        $depot->setAttribute('role_label', $this->roleLabel($depot->responsible?->role));
        $depot->setAttribute('responsible_display_name', $this->resolveResponsibleName($depot));
        $depot->setAttribute('responsible_display_phone', $this->resolveResponsiblePhone($depot));
        $depot->setAttribute('responsible_display_email', $this->resolveResponsibleEmail($depot));
        $depot->setAttribute('utilization_rate', $utilizationRate);
        $depot->setAttribute('used_capacity_sqm', $usedCapacity);
        $depot->setAttribute('orders_count', $orderCount);
        $depot->setAttribute('cover_image_url', $depot->primaryImage()?->url() ?: asset('images/depot-placeholder.svg'));

        return $depot;
    }

    private function orderCountsByDepotLabel(Collection $depots): Collection
    {
        if ($depots->isEmpty()) {
            return collect();
        }

        return Order::query()
            ->selectRaw('current_depot, COUNT(*) as total')
            ->whereIn('current_depot', $depots->map->displayLabel()->all())
            ->groupBy('current_depot')
            ->pluck('total', 'current_depot');
    }

    private function ordersCountForDepot(Depot $depot): int
    {
        return Order::query()
            ->where('current_depot', $depot->displayLabel())
            ->count();
    }

    private function utilizationRate(Depot $depot, int $driverCount, int $orderCount): int
    {
        $driverRate = 0;
        $vehicleRate = 0;

        if ((int) ($depot->max_couriers ?? 0) > 0) {
            $driverRate = (int) round(min(100, ($driverCount / max((int) $depot->max_couriers, 1)) * 100));
        }

        if ((int) ($depot->max_vehicles ?? 0) > 0) {
            $vehicleRate = (int) round(min(100, ($orderCount / max((int) $depot->max_vehicles, 1)) * 100));
        }

        return max($driverRate, $vehicleRate, 0);
    }

    private function regionBreakdown(Collection $depots): array
    {
        $palette = ['#4f46e5', '#22c55e', '#06b6d4', '#f97316', '#ef4444', '#8b5cf6', '#facc15', '#64748b'];
        $regionalizedDepots = $depots
            ->filter(fn (Depot $depot) => filled($depot->region) && trim((string) $depot->region) !== '');
        $total = max($regionalizedDepots->count(), 1);

        return $regionalizedDepots
            ->groupBy(fn (Depot $depot) => trim((string) $depot->region))
            ->map(function (Collection $items, string $region) use ($total) {
                return [
                    'region' => $region,
                    'count' => $items->count(),
                    'percentage' => (int) round(($items->count() / $total) * 100),
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->map(function (array $item, int $index) use ($palette) {
                $item['color'] = $palette[$index % count($palette)];

                return $item;
            })
            ->all();
    }

    private function recentAlerts(?Depot $depot = null, int $limit = 6): Collection
    {
        return DepotAlert::query()
            ->with([
                'depot:id,name,code,responsible_user_id,responsible_name,responsible_email,responsible_phone',
                'depot.responsible:id,name',
                'sender:id,name,role',
                'receiver:id,name',
                'resolver:id,name',
            ])
            ->when($depot !== null, fn (Builder $query) => $query->where('depot_id', $depot->id))
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    private function alertStats(?Depot $depot = null): array
    {
        $query = DepotAlert::query();

        if ($depot !== null) {
            $query->where('depot_id', $depot->id);
        }

        $base = clone $query;

        return [
            'active' => (clone $base)->whereIn('status', ['active', 'read'])->count(),
            'received' => (clone $base)->whereNotNull('receiver_id')->whereIn('status', ['active', 'read'])->count(),
            'resolved_today' => (clone $base)->whereDate('resolved_at', today())->count(),
        ];
    }

    private function alertDepotOptions(): Collection
    {
        return Depot::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    private function serializeAlerts(Collection $alerts): array
    {
        return $alerts
            ->map(fn (DepotAlert $alert) => [
                'id' => $alert->id,
                'title' => $alert->title,
                'message' => $alert->message,
                'priority' => $alert->priority,
                'priority_label' => $this->priorityLabel($alert->priority),
                'priority_tone' => $this->priorityTone($alert->priority),
                'status' => $alert->status,
                'status_label' => $this->statusLabel($alert->status),
                'status_tone' => $this->statusTone($alert->status),
                'depot_name' => $alert->depot?->name ?? 'Depot',
                'depot_code' => $alert->depot?->code ?? '--',
                'sender_name' => $alert->sender?->name ?? 'Systeme',
                'receiver_name' => $alert->receiver?->name
                    ?? ((string) ($alert->sender?->role) === 'chef_stock'
                        ? 'Administration'
                        : ($alert->depot?->responsible_name ?: ($alert->depot?->responsible?->name ?? 'Responsable depot'))),
                'resolved_by' => $alert->resolver?->name,
                'created_label' => $alert->created_at?->format('d/m/Y H:i') ?? '',
                'can_mark_read' => $alert->status === 'active',
                'can_resolve' => $alert->status !== 'resolved',
            ])
            ->values()
            ->all();
    }

    private function syncResponsibleUserLink(Depot $depot, ?int $oldResponsibleUserId = null): void
    {
        $newResponsibleUserId = $depot->responsible_user_id ? (int) $depot->responsible_user_id : null;

        if ($oldResponsibleUserId && $oldResponsibleUserId !== $newResponsibleUserId) {
            DB::table('depot_user')
                ->where('depot_id', $depot->id)
                ->where('user_id', $oldResponsibleUserId)
                ->delete();
        }

        if ($newResponsibleUserId) {
            $responsible = User::query()->find($newResponsibleUserId);

            if ($responsible instanceof User) {
                $responsible->depots()->syncWithoutDetaching([$depot->id]);
            }
        }
    }

    private function resolveAlertReceiver(Depot $depot, User $sender): ?User
    {
        if ((int) $sender->id === (int) ($depot->responsible_user_id ?? 0) || (string) $sender->role === 'chef_stock') {
            $receiver = User::query()
                ->where('status', 'active')
                ->where('role', 'admin')
                ->orderBy('id')
                ->first();

            if ($receiver instanceof User) {
                return $receiver;
            }

            throw new RuntimeException('Aucun administrateur actif n est disponible pour recevoir cette alerte.');
        }

        $receiver = $depot->responsible;

        if ($receiver instanceof User && (string) $receiver->status === 'active') {
            return $receiver;
        }

        throw new RuntimeException('Aucun responsable depot actif n est affecte a ce depot pour recevoir l alerte.');
    }

    private function resolveResponsibleName(Depot $depot): string
    {
        return trim((string) ($depot->responsible_name ?: $depot->responsible?->name ?: 'Non assigne'));
    }

    private function resolveResponsibleEmail(Depot $depot): string
    {
        return trim((string) ($depot->responsible_email ?: $depot->responsible?->email ?: 'Email non renseigne'));
    }

    private function resolveResponsiblePhone(Depot $depot): string
    {
        $phone = $depot->responsible_phone
            ?: $depot->responsible?->phone
            ?: ($depot->responsible?->phone_number ?? null);

        return trim((string) ($phone ?: 'Telephone non renseigne'));
    }

    private function extractDeliveryZones(array|string|null $zones): array
    {
        if (is_array($zones)) {
            return collect($zones)
                ->map(fn ($zone) => trim((string) $zone))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        return collect(preg_split('/\s*\|\s*|\s*,\s*/', (string) $zones) ?: [])
            ->map(fn ($zone) => trim((string) $zone))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function deliveryZoneOptions(): Collection
    {
        $storedZones = Depot::query()
            ->whereNotNull('delivery_zone')
            ->where('delivery_zone', '!=', '')
            ->pluck('delivery_zone')
            ->flatMap(fn ($zones) => $this->extractDeliveryZones($zones));

        $realCities = Order::query()
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->orderBy('city')
            ->pluck('city');

        $baseZones = collect(self::DELIVERY_ZONE_GROUPS)->flatten(1);

        return $baseZones
            ->merge($realCities)
            ->merge($storedZones)
            ->map(fn ($zone) => trim((string) $zone))
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    private function priorityLabel(?string $priority): string
    {
        return match ((string) $priority) {
            'critical' => 'Critique',
            'high' => 'Haute',
            'low' => 'Faible',
            default => 'Normale',
        };
    }

    private function priorityTone(?string $priority): string
    {
        return match ((string) $priority) {
            'critical' => 'critical',
            'high' => 'high',
            'low' => 'low',
            default => 'normal',
        };
    }

    private function statusLabel(?string $status): string
    {
        return match ((string) $status) {
            'resolved' => 'Resolue',
            'read' => 'Recue',
            default => 'Active',
        };
    }

    private function statusTone(?string $status): string
    {
        return match ((string) $status) {
            'resolved' => 'resolved',
            'read' => 'read',
            default => 'active',
        };
    }

    private function roleLabel(?string $role): string
    {
        return match ((string) $role) {
            'admin' => 'Administrateur',
            'agent_stock' => 'Agent stock',
            'chef_stock' => 'Responsable depot',
            'service_client' => 'Service client',
            'financier' => 'Financier',
            'livreur', 'livreur_prive', 'driver' => 'Livreur',
            default => 'Responsable',
        };
    }

    private function generateUniqueCode(): string
    {
        $index = max((int) Depot::query()->count(), 0) + 1;

        do {
            $candidate = 'DEP' . str_pad((string) $index, 3, '0', STR_PAD_LEFT);
            $index++;
        } while (Depot::query()->where('code', $candidate)->exists());

        return $candidate;
    }
}
