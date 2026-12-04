<?php

namespace App\Services\Integrations;

use App\Http\Requests\Integrations\UpsertIntegrationRequest;
use App\Models\Depot;
use App\Models\Integration;
use App\Models\Order;
use App\Services\Settings\AppSettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class IntegrationCatalogService
{
    public function __construct(
        private readonly AppSettingsService $settings
    ) {
    }

    public const STATUS_IN_DEPOT = 'Au dépôt';
    public const STATUS_IN_DELIVERY = 'En livraison';
    public const STATUS_DELIVERED = 'Livré';
    public const STATUS_INTER_RETURN = 'Inter-retour';
    public const STATUS_RETURN = 'Retour';
    public const STATUS_RETURN_DEPOT = 'Retour dépôt';
    public const STATUS_RETURN_FINAL = 'Retour final';
    public const STATUS_RETURN_RECEIVED = 'Retour reçu';
    public const PAYMENT_UNPAID = 'Non payé';
    public const PAYMENT_PAID = 'Payé';

    public function dashboardData(): array
    {
        $integrations = Integration::with('depots')
            ->withCount(['orders', 'operations'])
            ->latest()
            ->get();

        $base = Order::query()->whereNotNull('integration_id');

        return [
            'integrations' => $integrations,
            'stats' => [
                'total' => (clone $base)->count(),
                'pending_payment' => (clone $base)->where('payment_status', self::PAYMENT_UNPAID)->count(),
                'in_delivery' => (clone $base)->where('order_status', self::STATUS_IN_DELIVERY)->count(),
                'delivered' => (clone $base)->where('order_status', self::STATUS_DELIVERED)->count(),
                'paid' => (clone $base)->where('payment_status', self::PAYMENT_PAID)->count(),
                'returned' => (clone $base)->whereIn('order_status', $this->returnStatuses())->count(),
            ],
            'paymentBreakdown' => (clone $base)
                ->select('payment_status', DB::raw('COUNT(*) as total'))
                ->groupBy('payment_status')
                ->pluck('total', 'payment_status'),
            'statusBreakdown' => (clone $base)
                ->select('order_status', DB::raw('COUNT(*) as total'))
                ->groupBy('order_status')
                ->pluck('total', 'order_status'),
        ];
    }

    public function formData(?Integration $integration = null): array
    {
        $integration ??= new Integration($this->settings->newIntegrationPayload());

        return [
            'integration' => $integration,
            'depots' => Depot::active()->orderBy('name')->get(),
            'types' => Integration::TYPES,
            'cityOptions' => $this->cityOptions(),
        ];
    }

    public function create(UpsertIntegrationRequest $request): Integration
    {
        return DB::transaction(function () use ($request) {
            $integration = Integration::create($this->payload($request));
            $integration->depots()->sync($request->input('depot_ids', []));

            return $integration;
        });
    }

    public function update(UpsertIntegrationRequest $request, Integration $integration): Integration
    {
        return DB::transaction(function () use ($request, $integration) {
            $integration->update($this->payload($request, $integration));
            $integration->depots()->sync($request->input('depot_ids', []));

            return $integration->refresh();
        });
    }

    public function delete(Integration $integration): void
    {
        if ($integration->logo_path) {
            Storage::disk('public')->delete($integration->logo_path);
        }

        $integration->delete();
    }

    public function canDelete(Integration $integration): bool
    {
        return !$integration->operations()->exists() && !$integration->orders()->exists();
    }

    public function lines(string|array|null $value): array
    {
        $items = is_array($value)
            ? $value
            : preg_split('/\r\n|\r|\n|,/', (string) $value);

        return collect($items)
            ->flatMap(function ($item) {
                if (!is_string($item)) {
                    return [$item];
                }

                return preg_split('/\r\n|\r|\n|,/', $item);
            })
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->values()
            ->all();
    }

    public function cityOptions(): array
    {
        $defaults = [
            'Ariana', 'Beja', 'Ben Arous', 'Bizerte', 'Gabes', 'Gafsa',
            'Jendouba', 'Kairouan', 'Kasserine', 'Kebili', 'Kef', 'Mahdia',
            'Manouba', 'Medenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid',
            'Siliana', 'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan',
        ];

        $realCities = Order::query()
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->all();

        return collect([...$defaults, ...$realCities])
            ->map(fn ($city) => trim((string) $city))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    public function returnStatuses(): array
    {
        return [
            self::STATUS_INTER_RETURN,
            self::STATUS_RETURN,
            self::STATUS_RETURN_DEPOT,
            self::STATUS_RETURN_FINAL,
            self::STATUS_RETURN_RECEIVED,
        ];
    }

    private function payload(UpsertIntegrationRequest $request, ?Integration $integration = null): array
    {
        $data = $request->validated();
        $logoPath = $this->storeLogo($request->file('logo'));
        $defaults = $this->settings->integrationDefaults();

        unset($data['logo'], $data['depot_ids']);

        if ($logoPath !== null) {
            $data['logo_path'] = $logoPath;
        } elseif ($integration !== null) {
            unset($data['logo_path']);
        }

        $data['trigger_cities'] = $this->lines($request->input('trigger_cities'));
        $data['requires_barcode'] = $request->boolean(
            'requires_barcode',
            $integration ? (bool) $integration->requires_barcode : (bool) $defaults['requires_barcode']
        );
        $data['send_allowed_statuses'] = $this->lines($request->input('send_allowed_statuses'))
            ?: ($defaults['send_allowed_statuses'] ?? [self::STATUS_IN_DEPOT]);
        $data['send_allowed_payment_statuses'] = $this->lines($request->input('send_allowed_payment_statuses'))
            ?: ($defaults['send_allowed_payment_statuses'] ?? [self::PAYMENT_UNPAID]);
        $data['receive_allowed_statuses'] = $this->lines($request->input('receive_allowed_statuses'))
            ?: ($defaults['receive_allowed_statuses'] ?? [self::STATUS_INTER_RETURN]);
        $data['payment_allowed_statuses'] = $this->lines($request->input('payment_allowed_statuses'))
            ?: ($defaults['payment_allowed_statuses'] ?? [self::PAYMENT_UNPAID]);

        if (($data['auth_password'] ?? null) === null || $data['auth_password'] === '') {
            unset($data['auth_password']);
        }

        return $data;
    }

    private function storeLogo(?UploadedFile $file): ?string
    {
        return $file?->store('integrations', 'public');
    }
}


