<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\System\PlatformHealthService;
use Illuminate\Http\JsonResponse;

class PlatformHealthController extends Controller
{
    public function __invoke(PlatformHealthService $health): JsonResponse
    {
        $snapshot = $health->snapshot();

        return response()->json($snapshot, $snapshot['ok'] ? 200 : 503);
    }
}
