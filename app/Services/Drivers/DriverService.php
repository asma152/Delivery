<?php

namespace App\Services\Drivers;

use App\Models\Depot;
use App\Models\DriverActivityLog;
use App\Models\DriverDocument;
use App\Models\Order;
use App\Models\User;
use App\Support\Roles\RoleCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DriverService
{
    public static function roleValues(): array
    {
        return RoleCatalog::driverPortalValues();
    }

    public static function driverTypeValues(): array
    {
        return ['independant', 'prive', 'salarie'];
    }

    public function indexData(string $search = ''): array
    {
        return [
            'drivers' => $this->drivers($search),
            'stats' => [
                'total' => User::whereIn('role', self::roleValues())->count(),
                'active' => User::whereIn('role', self::roleValues())->where('status', 'active')->count(),
                'inactive' => User::whereIn('role', self::roleValues())->where('status', 'inactive')->count(),
            ],
            'filters' => ['search' => $search],
        ];
    }

    public function createPageData(string $activeTab = 'general'): array
    {
        $driver = new User();

        $driver->role = 'livreur';
        $driver->status = 'active';
        $driver->driver_type = 'independant';
        $driver->is_flat_rate = true;
        $driver->is_young_entrepreneur = false;
        $driver->children_count = 0;
        $driver->delivered_rate = 0;
        $driver->net_salary = 0;
        $driver->average_rating = 0;
        $driver->vehicle_capacity = 0;
        $driver->vehicle_year = null;

        return $this->pageData($driver, true, $activeTab);
    }

    public function detailPageData(User $driver, string $activeTab = 'general'): array
    {
        if (!$this->isDriver($driver)) {
            throw new ModelNotFoundException("Cet utilisateur n'est pas un livreur.");
        }

        return $this->pageData($driver, false, $activeTab);
    }

    public function create(array $validated): User
    {
        return DB::transaction(function () use ($validated) {
            $driver = new User();

            $this->fillDriver($driver, $validated);

            $driver->created_by = auth()->id();
            $driver->password = Hash::make($validated['password']);
            $this->applyStatusDates($driver, null);
            $driver->save();

            if (($validated['profile_photo'] ?? null) instanceof UploadedFile) {
                $driver->profile_photo_path = $this->replaceProfilePhoto(
                    $driver,
                    $validated['profile_photo']
                );

                $driver->save();
            }

            if (($validated['vehicle_photo'] ?? null) instanceof UploadedFile) {
                $driver->vehicle_photo_path = $this->replaceVehiclePhoto(
                    $driver,
                    $validated['vehicle_photo']
                );

                $driver->save();
            }

            $driver->depots()->sync($validated['depot_ids'] ?? []);

            $uploadedDocuments = $this->syncDocuments($driver, $validated);

            $this->logActivity(
                $driver,
                'profile_created',
                'Profil livreur cree',
                sprintf(
                    'Compte livreur cree avec %d depot(s) attribue(s).',
                    count($validated['depot_ids'] ?? [])
                ),
                [
                    'status' => $driver->status,
                    'role' => $driver->role,
                    'driver_type' => $driver->driver_type,
                ]
            );

            if ($uploadedDocuments !== []) {
                $this->logActivity(
                    $driver,
                    'documents_uploaded',
                    'Documents importes',
                    'Documents ajoutes lors de la creation du profil.',
                    ['documents' => $uploadedDocuments]
                );
            }

            return $driver->fresh([
                'depots',
                'createdBy',
                'driverDocuments',
                'driverActivities.actor',
            ]);
        });
    }

    public function update(User $driver, array $validated): bool
    {
        if (!$this->isDriver($driver)) {
            return false;
        }

        DB::transaction(function () use ($driver, $validated) {
            $beforeSnapshot = $this->profileSnapshot($driver);
            $previousStatus = $driver->status;

            $previousDepotIds = $driver->depots()
                ->pluck('depots.id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            $this->fillDriver($driver, $validated);

            if (!empty($validated['password'])) {
                $driver->password = Hash::make($validated['password']);
            }

            $this->applyStatusDates($driver, $previousStatus);
            $driver->save();

            if (($validated['profile_photo'] ?? null) instanceof UploadedFile) {
                $driver->profile_photo_path = $this->replaceProfilePhoto(
                    $driver,
                    $validated['profile_photo']
                );

                $driver->save();
            }

            if (($validated['vehicle_photo'] ?? null) instanceof UploadedFile) {
                $driver->vehicle_photo_path = $this->replaceVehiclePhoto(
                    $driver,
                    $validated['vehicle_photo']
                );

                $driver->save();
            }

            $driver->depots()->sync($validated['depot_ids'] ?? []);

            $uploadedDocuments = $this->syncDocuments($driver, $validated);

            $driver->refresh();

            $changedLabels = $this->changedProfileLabels(
                $beforeSnapshot,
                $this->profileSnapshot($driver)
            );

            if ($changedLabels !== []) {
                $this->logActivity(
                    $driver,
                    'profile_updated',
                    'Profil mis a jour',
                    'Champs modifies: ' . implode(', ', $changedLabels) . '.',
                    ['fields' => $changedLabels]
                );
            }

            $currentDepotIds = $driver->depots()
                ->pluck('depots.id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            if ($previousDepotIds !== $currentDepotIds) {
                $this->logActivity(
                    $driver,
                    'depots_updated',
                    'Affectations depot mises a jour',
                    sprintf('%d depot(s) actuellement attribue(s).', count($currentDepotIds)),
                    ['depot_ids' => $currentDepotIds]
                );
            }

            if ((string) $previousStatus !== (string) $driver->status) {
                $this->logActivity(
                    $driver,
                    'status_updated',
                    'Statut du compte modifie',
                    sprintf(
                        'Statut passe de %s a %s.',
                        $previousStatus ?: 'inconnu',
                        $driver->status ?: 'inconnu'
                    ),
                    [
                        'old' => $previousStatus,
                        'new' => $driver->status,
                    ]
                );
            }

            if ($uploadedDocuments !== []) {
                $this->logActivity(
                    $driver,
                    'documents_uploaded',
                    'Documents mis a jour',
                    'Documents remplaces ou ajoutes sur la fiche livreur.',
                    ['documents' => $uploadedDocuments]
                );
            }
        });

        return true;
    }

    public function delete(User $driver): bool
    {
        if (!$this->isDriver($driver)) {
            return false;
        }

        DB::transaction(function () use ($driver) {
            if ($driver->profile_photo_path) {
                Storage::disk('public')->delete($driver->profile_photo_path);
            }

            if ($driver->vehicle_photo_path) {
                Storage::disk('public')->delete($driver->vehicle_photo_path);
            }

            foreach ($driver->driverDocuments as $document) {
                Storage::disk('public')->delete($document->file_path);
            }

            $driver->depots()->detach();
            $driver->delete();
        });

        return true;
    }

    public function toggleStatus(User $driver): bool
    {
        if (!$this->isDriver($driver)) {
            return false;
        }

        $previousStatus = $driver->status === 'active' ? 'active' : 'inactive';
        $driver->status = $previousStatus === 'active' ? 'inactive' : 'active';

        $this->applyStatusDates($driver, $previousStatus);
        $driver->save();

        $this->logActivity(
            $driver,
            'status_updated',
            'Statut du compte modifie',
            sprintf('Statut passe de %s a %s.', $previousStatus, $driver->status),
            [
                'old' => $previousStatus,
                'new' => $driver->status,
            ]
        );

        return true;
    }

    public function roleOptions(): array
    {
        return [
            ['value' => 'livreur', 'label' => 'Livreur', 'color' => '#65a30d'],
            ['value' => 'livreur_prive', 'label' => 'Livreur prive', 'color' => '#14b8a6'],
            ['value' => 'driver', 'label' => 'Driver', 'color' => '#2563eb'],
        ];
    }

    public function driverTypeOptions(): array
    {
        return [
            ['value' => 'independant', 'label' => 'Independant'],
            ['value' => 'prive', 'label' => 'Prive'],
            ['value' => 'salarie', 'label' => 'Salarie'],
        ];
    }

    public function genderOptions(): array
    {
        return [
            ['value' => 'homme', 'label' => 'Homme'],
            ['value' => 'femme', 'label' => 'Femme'],
        ];
    }

    public function familyStatusOptions(): array
    {
        return [
            ['value' => 'celibataire', 'label' => 'Celibataire'],
            ['value' => 'marie', 'label' => 'Marie'],
            ['value' => 'divorce', 'label' => 'Divorce'],
            ['value' => 'veuf', 'label' => 'Veuf'],
        ];
    }

    public function documentDefinitions(): array
    {
        return [
            'cin_front' => ['label' => 'CIN (Face)', 'input' => 'cin_front_file'],
            'cin_back' => ['label' => 'CIN (Dos)', 'input' => 'cin_back_file'],
            'contract' => ['label' => 'Contrat', 'input' => 'contract_file'],
            'birth_certificate' => ['label' => 'Extrait naissance', 'input' => 'birth_certificate_file'],
            'patente' => ['label' => 'Patente', 'input' => 'patente_file'],
            'rib_document' => ['label' => 'RIB bancaire', 'input' => 'rib_document_file'],
        ];
    }

    private function pageData(User $driver, bool $isCreate, string $activeTab): array
    {
        if (!$isCreate) {
            $driver->load([
                'depots' => fn ($query) => $query->orderByDesc('is_default')->orderBy('name'),
                'createdBy:id,name',
                'driverDocuments' => fn ($query) => $query->orderBy('type'),
                'driverActivities' => fn ($query) => $query->with('actor:id,name'),
            ]);
        } else {
            $driver->setRelation('depots', new EloquentCollection());
            $driver->setRelation('driverDocuments', new EloquentCollection());
            $driver->setRelation('driverActivities', new EloquentCollection());
        }

        $availableDepots = Depot::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'location', 'is_default']);

        $documentsByType = $this->documentsByType($driver);
        $primaryDepot = $driver->depots->first();

        return [
            'driver' => $driver,
            'availableDepots' => $availableDepots,
            'driverRoleOptions' => $this->roleOptions(),
            'driverTypeOptions' => $this->driverTypeOptions(),
            'genderOptions' => $this->genderOptions(),
            'familyStatusOptions' => $this->familyStatusOptions(),
            'documentDefinitions' => $this->documentDefinitions(),
            'documentsByType' => $documentsByType,
            'documentsSummary' => $this->documentsSummary($driver, $documentsByType),
            'performance' => $isCreate ? $this->emptyPerformance() : $this->performance($driver),
            'profileCompletion' => $this->profileCompletion($driver, $documentsByType),
            'keyFacts' => $this->keyFacts($driver, $documentsByType),
            'timelineEntries' => $this->timelineEntries($driver),
            'primaryDepot' => $primaryDepot,
            'pageMode' => $isCreate ? 'create' : 'edit',
            'activeTab' => $activeTab,
        ];
    }

    private function fillDriver(User $driver, array $validated): void
    {
        $driver->name = $validated['name'];
        $driver->email = $validated['email'];
        $driver->phone = $validated['phone'] ?? null;
        $driver->secondary_phone = $validated['secondary_phone'] ?? null;
        $driver->address = $validated['address'] ?? null;
        $driver->cin = $validated['cin'] ?? null;
        $driver->gender = $validated['gender'] ?? null;
        $driver->date_of_birth = $validated['date_of_birth'] ?? null;
        $driver->nationality = $validated['nationality'] ?? null;
        $driver->social_security_number = $validated['social_security_number'] ?? null;
        $driver->family_status = $validated['family_status'] ?? null;
        $driver->children_count = max(0, (int) ($validated['children_count'] ?? 0));
        $driver->is_head_of_family = (bool) ($validated['is_head_of_family'] ?? false);
        $driver->emergency_contact_name = $validated['emergency_contact_name'] ?? null;
        $driver->emergency_contact_phone = $validated['emergency_contact_phone'] ?? null;
        $driver->emergency_contact_relationship = $validated['emergency_contact_relationship'] ?? null;
        $driver->bank_name = $validated['bank_name'] ?? null;
        $driver->rib_number = $validated['rib_number'] ?? null;
        $driver->bank_account_number = $validated['bank_account_number'] ?? null;
        $driver->net_salary = $validated['net_salary'] ?? null;
        $driver->role = $validated['role'];
        $driver->driver_type = $validated['driver_type'];
        $driver->manager_name = $validated['manager_name'] ?? null;
        $driver->contract_type = $validated['contract_type'] ?? null;
        $driver->is_flat_rate = (bool) ($validated['is_flat_rate'] ?? false);
        $driver->is_young_entrepreneur = (bool) ($validated['is_young_entrepreneur'] ?? false);
        $driver->vehicle_name = $validated['vehicle_name'] ?? null;
        $driver->vehicle_registration = $validated['vehicle_registration'] ?? null;
        $driver->vehicle_type = $validated['vehicle_type'] ?? null;
        $driver->vehicle_brand = $validated['vehicle_brand'] ?? null;
        $driver->vehicle_model = $validated['vehicle_model'] ?? null;
        $driver->vehicle_capacity = $validated['vehicle_capacity'] ?? null;
        $driver->vehicle_year = $validated['vehicle_year'] ?? null;
        $driver->vehicle_color = $validated['vehicle_color'] ?? null;
        $driver->status = $validated['status'];
        $driver->delivered_rate = $validated['delivered_rate'] ?? 0;
        $driver->average_rating = $validated['average_rating'] ?? null;
        $driver->notes = $validated['notes'] ?? null;
    }

    private function drivers(string $search): LengthAwarePaginator
    {
        $driversQuery = User::query()
            ->with([
                'depots:id,name,code,location,is_default',
                'createdBy:id,name',
            ])
            ->whereIn('role', self::roleValues());

        if ($search !== '') {
            $driversQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('cin', 'like', '%' . $search . '%')
                    ->orWhere('address', 'like', '%' . $search . '%')
                    ->orWhere('vehicle_registration', 'like', '%' . $search . '%')
                    ->orWhere('vehicle_name', 'like', '%' . $search . '%')
                    ->orWhereHas('depots', function ($depotQuery) use ($search) {
                        $depotQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('code', 'like', '%' . $search . '%')
                            ->orWhere('location', 'like', '%' . $search . '%');
                    });
            });
        }

        return $driversQuery
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();
    }

    private function isDriver(User $driver): bool
    {
        return in_array((string) $driver->role, self::roleValues(), true);
    }

    private function applyStatusDates(User $driver, ?string $previousStatus): void
    {
        if ($driver->status === 'active') {
            $driver->deactivated_at = null;

            if ($previousStatus !== 'active' || $driver->activated_at === null) {
                $driver->activated_at = now();
            }

            return;
        }

        if ($previousStatus === 'active' || $driver->deactivated_at === null) {
            $driver->deactivated_at = now();
        }
    }

    private function replaceProfilePhoto(User $driver, UploadedFile $file): string
    {
        if ($driver->profile_photo_path) {
            Storage::disk('public')->delete($driver->profile_photo_path);
        }

        return $file->store('drivers/' . $driver->id . '/profile', 'public');
    }

    private function replaceVehiclePhoto(User $driver, UploadedFile $file): string
    {
        if ($driver->vehicle_photo_path) {
            Storage::disk('public')->delete($driver->vehicle_photo_path);
        }

        return $file->store('drivers/' . $driver->id . '/vehicle', 'public');
    }

    private function syncDocuments(User $driver, array $validated): array
    {
        $uploadedDocuments = [];

        foreach ($this->documentDefinitions() as $type => $definition) {
            $input = $definition['input'];
            $file = $validated[$input] ?? null;

            if (!$file instanceof UploadedFile) {
                continue;
            }

            $existing = $driver->driverDocuments()
                ->where('type', $type)
                ->first();

            if ($existing?->file_path) {
                Storage::disk('public')->delete($existing->file_path);
            }

            $path = $file->store('drivers/' . $driver->id . '/documents', 'public');

            $driver->driverDocuments()->updateOrCreate(
                ['type' => $type],
                [
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'status' => 'validated',
                    'uploaded_by' => auth()->id(),
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                ]
            );

            $uploadedDocuments[] = $definition['label'];
        }

        return $uploadedDocuments;
    }

    private function logActivity(
        User $driver,
        string $type,
        string $title,
        ?string $description = null,
        array $context = []
    ): void {
        DriverActivityLog::create([
            'driver_id' => $driver->id,
            'actor_id' => auth()->id(),
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'context' => $context === [] ? null : $context,
        ]);
    }

    private function documentsByType(User $driver): array
    {
        $documents = $driver->relationLoaded('driverDocuments')
            ? $driver->driverDocuments->keyBy('type')
            : collect();

        $items = [
            'photo' => [
                'label' => 'Photo',
                'status' => $driver->profile_photo_path ? 'validated' : 'pending',
                'status_label' => $driver->profile_photo_path ? 'Valide' : 'En attente',
                'file_url' => $driver->profilePhotoUrl(),
                'input' => 'profile_photo',
            ],
        ];

        foreach ($this->documentDefinitions() as $type => $definition) {
            $document = $documents->get($type);
            $status = $document?->status ?: 'pending';

            $statusLabel = match ($status) {
                'validated' => 'Valide',
                'rejected' => 'Refuse',
                default => 'En attente',
            };

            $items[$type] = [
                'label' => $definition['label'],
                'status' => $status,
                'status_label' => $statusLabel,
                'file_url' => $document?->file_path ? asset('storage/' . $document->file_path) : null,
                'original_name' => $document?->original_name,
                'input' => $definition['input'],
            ];
        }

        return $items;
    }

    private function documentsSummary(User $driver, array $documentsByType): array
    {
        $validCount = collect($documentsByType)
            ->filter(fn (array $document) => $document['status'] === 'validated')
            ->count();

        return [
            'total' => count($documentsByType),
            'valid' => $validCount,
            'pending' => count($documentsByType) - $validCount,
            'items' => $documentsByType,
        ];
    }

    private function emptyPerformance(): array
    {
        return [
            'delivered' => 0,
            'assigned' => 0,
            'acceptance_rate' => 0,
            'late_rate' => 0,
            'returned' => 0,
            'rating' => 0,
            'revenue_total' => 0,
        ];
    }

    private function performance(User $driver): array
    {
        $base = DB::table('order_runsheet')
            ->join('runsheets', 'runsheets.id', '=', 'order_runsheet.runsheet_id')
            ->join('orders', 'orders.id', '=', 'order_runsheet.order_id')
            ->where('runsheets.driver_id', $driver->id);

        $assigned = (clone $base)->distinct()->count('orders.id');

        $delivered = (clone $base)
            ->where('orders.order_status', 'Livré')
            ->distinct()
            ->count('orders.id');

        $returned = (clone $base)
            ->whereIn('orders.order_status', $this->returnedStatuses())
            ->distinct()
            ->count('orders.id');

        $delayed = (clone $base)
            ->where('orders.order_status', 'En livraison')
            ->where('runsheets.opened_at', '<', now()->subDay())
            ->distinct()
            ->count('orders.id');

        return [
            'delivered' => $delivered,
            'assigned' => $assigned,
            'acceptance_rate' => $assigned > 0 ? (int) round(($delivered / $assigned) * 100) : 0,
            'late_rate' => $assigned > 0 ? (int) round(($delayed / $assigned) * 100) : 0,
            'returned' => $returned,
            'rating' => (float) ($driver->average_rating ?? 0),
            'revenue_total' => round($delivered * (float) ($driver->delivered_rate ?? 0), 2),
        ];
    }

    private function profileCompletion(User $driver, array $documentsByType): int
    {
        $fields = [
            $driver->name,
            $driver->email,
            $driver->phone,
            $driver->address,
            $driver->cin,
            $driver->gender,
            $driver->date_of_birth,
            $driver->nationality,
            $driver->vehicle_registration,
            $driver->vehicle_name,
            $driver->vehicle_type,
            $driver->vehicle_brand,
            $driver->vehicle_model,
            $driver->vehicle_capacity,
            $driver->vehicle_year,
            $driver->vehicle_color,
            $driver->family_status,
            $driver->emergency_contact_name,
            $driver->emergency_contact_phone,
            $driver->bank_name,
            $driver->rib_number,
            $driver->bank_account_number,
            $driver->net_salary,
            $driver->manager_name,
            $driver->contract_type,
            $driver->notes,
        ];

        $filledFields = collect($fields)
            ->filter(fn ($value) => filled($value))
            ->count();

        $validatedDocuments = collect($documentsByType)
            ->filter(fn (array $document) => $document['status'] === 'validated')
            ->count();

        $totalItems = count($fields) + count($documentsByType);
        $filledItems = $filledFields + $validatedDocuments;

        if ($totalItems === 0) {
            return 0;
        }

        return (int) round(($filledItems / $totalItems) * 100);
    }

    private function keyFacts(User $driver, array $documentsByType): array
    {
        $validatedDocuments = collect($documentsByType)
            ->filter(fn (array $document) => $document['status'] === 'validated')
            ->count();

        return [
            ['label' => 'Date de creation', 'value' => optional($driver->created_at)->format('d/m/Y') ?: '--'],
            ['label' => 'Date d activation', 'value' => optional($driver->activated_at)->format('d/m/Y') ?: '--'],
            ['label' => 'Manager', 'value' => $driver->manager_name ?: ($driver->createdBy?->name ?: 'Non renseigne')],
            ['label' => 'Vehicule', 'value' => $driver->vehicle_name ?: 'Non renseigne'],
            ['label' => 'Immatriculation', 'value' => $driver->vehicle_registration ?: 'Non renseignee'],
            ['label' => 'Statut documents', 'value' => $validatedDocuments . '/' . count($documentsByType)],
        ];
    }

    private function timelineEntries(User $driver): array
    {
        if (!$driver->relationLoaded('driverActivities')) {
            return [];
        }

        $entries = $driver->driverActivities
            ->take(12)
            ->map(function (DriverActivityLog $activity) {
                return [
                    'title' => $activity->title,
                    'description' => $activity->description,
                    'date' => optional($activity->created_at)->format('d/m/Y H:i'),
                    'actor' => $activity->actor?->name ?: 'Systeme',
                    'tone' => $this->activityTone($activity->type),
                ];
            })
            ->values()
            ->all();

        if ($entries !== []) {
            return $entries;
        }

        $fallback = [];

        if ($driver->created_at) {
            $fallback[] = [
                'title' => 'Compte cree',
                'description' => 'Creation initiale du profil livreur.',
                'date' => $driver->created_at->format('d/m/Y H:i'),
                'actor' => $driver->createdBy?->name ?: 'Systeme',
                'tone' => 'blue',
            ];
        }

        if ($driver->activated_at) {
            $fallback[] = [
                'title' => 'Compte active',
                'description' => 'Activation du compte livreur.',
                'date' => $driver->activated_at->format('d/m/Y H:i'),
                'actor' => $driver->createdBy?->name ?: 'Systeme',
                'tone' => 'green',
            ];
        }

        return $fallback;
    }

    private function activityTone(string $type): string
    {
        return match ($type) {
            'profile_created', 'documents_uploaded' => 'green',
            'status_updated' => 'orange',
            'depots_updated' => 'purple',
            default => 'blue',
        };
    }

    private function returnedStatuses(): array
    {
        return ['Retour', 'Retour dépôt', 'Retour final', 'Retour reçu'];
    }

    private function profileSnapshot(User $driver): array
    {
        $snapshot = [];

        foreach ($this->trackedProfileFields() as $field => $label) {
            $snapshot[$field] = filled($driver->{$field}) ? (string) $driver->{$field} : '';
        }

        return $snapshot;
    }

    private function changedProfileLabels(array $before, array $after): array
    {
        $labels = [];

        foreach ($this->trackedProfileFields() as $field => $label) {
            if (($before[$field] ?? '') === ($after[$field] ?? '')) {
                continue;
            }

            $labels[] = $label;
        }

        return $labels;
    }

    private function trackedProfileFields(): array
    {
        return [
            'name' => 'Nom complet',
            'email' => 'Email',
            'phone' => 'Telephone',
            'secondary_phone' => 'Deuxieme telephone',
            'address' => 'Adresse',
            'cin' => 'CIN',
            'gender' => 'Sexe',
            'date_of_birth' => 'Date de naissance',
            'nationality' => 'Nationalite',
            'social_security_number' => 'CSS',
            'family_status' => 'Situation familiale',
            'children_count' => 'Nombre d enfants',
            'is_head_of_family' => 'Chef de famille',
            'emergency_contact_name' => 'Contact urgence',
            'emergency_contact_phone' => 'Telephone urgence',
            'emergency_contact_relationship' => 'Lien urgence',
            'bank_name' => 'Banque',
            'rib_number' => 'RIB',
            'bank_account_number' => 'Compte bancaire',
            'net_salary' => 'Salaire net',
            'role' => 'Profil applicatif',
            'driver_type' => 'Type de livreur',
            'manager_name' => 'Manager',
            'contract_type' => 'Type de contrat',
            'is_flat_rate' => 'Forfaitaire',
            'is_young_entrepreneur' => 'Jeune entrepreneur',
            'vehicle_name' => 'Vehicule',
            'vehicle_registration' => 'Immatriculation',
            'vehicle_type' => 'Type vehicule',
            'vehicle_brand' => 'Marque vehicule',
            'vehicle_model' => 'Modele vehicule',
            'vehicle_capacity' => 'Capacite vehicule',
            'vehicle_year' => 'Annee vehicule',
            'vehicle_color' => 'Couleur vehicule',
            'delivered_rate' => 'Taux de base',
            'average_rating' => 'Note moyenne',
            'status' => 'Statut',
            'notes' => 'Notes',
        ];
    }
}
