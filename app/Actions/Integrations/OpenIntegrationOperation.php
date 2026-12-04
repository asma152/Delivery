<?php

namespace App\Actions\Integrations;

use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Services\Integrations\IntegrationOperationService;

class OpenIntegrationOperation
{
    public function __construct(private readonly IntegrationOperationService $operations)
    {
    }

    public function handle(Integration $integration, string $type): IntegrationOperation
    {
        return $this->operations->createOperation($integration, $type);
    }
}

