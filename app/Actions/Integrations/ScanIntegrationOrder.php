<?php

namespace App\Actions\Integrations;

use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Models\Order;
use App\Services\Integrations\IntegrationOperationService;

class ScanIntegrationOrder
{
    public function __construct(private readonly IntegrationOperationService $operations)
    {
    }

    public function handle(Integration $integration, string $type, IntegrationOperation $operation, string $barcode): Order
    {
        return $this->operations->scanOrder($integration, $type, $operation, $barcode);
    }
}

