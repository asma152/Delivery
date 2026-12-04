<?php

namespace App\Http\Middleware;

use App\Models\ApiLog;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ValidateShipperApiToken
{
    public function handle(Request $request, Closure $next): mixed
    {
        $start = hrtime(true);

        // Token from body or Authorization header
        $token = $request->input('token')
            ?? $this->extractBearerToken($request->header('Authorization', ''));

        if (!$token) {
            return $this->deny($request, 'Token manquant. Fournissez "token" dans le corps de la requête.', 401, $start);
        }

        // Comparaison par hash SHA-256 — la clé n'est jamais stockée en clair
        $shipper = User::where('api_key', hash('sha256', $token))
            ->whereIn('role', ['expediteur', 'shipper'])
            ->first();

        if (!$shipper) {
            return $this->deny($request, 'Token invalide.', 401, $start);
        }

        if (!$shipper->api_enabled) {
            return $this->deny($request, 'Accès API désactivé pour ce compte. Contactez Wassili Route.', 403, $start);
        }

        if ($shipper->status !== 'active') {
            return $this->deny($request, 'Compte expéditeur inactif.', 403, $start);
        }

        // Attach shipper to request
        $request->attributes->set('api_shipper', $shipper);
        $request->attributes->set('api_start', $start);

        $response = $next($request);

        // Log the call after response
        $this->log($request, $shipper, $response, $start);

        return $response;
    }

    private function extractBearerToken(string $header): ?string
    {
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }
        return null;
    }

    private function deny(Request $request, string $message, int $code, int $start): JsonResponse
    {
        $this->logAnonymous($request, $message, $code, $start);

        return response()->json(['error' => $message, 'code' => $code], $code);
    }

    private function log(Request $request, User $shipper, mixed $response, int $start): void
    {
        try {
            $ms = (int) round((hrtime(true) - $start) / 1_000_000);

            $responseData = null;
            if (method_exists($response, 'getData')) {
                $responseData = (array) $response->getData(true);
            }

            $orderId = null;
            if (isset($responseData['pickup']['id'])) {
                $orderId = (int) $responseData['pickup']['id'];
            }

            ApiLog::create([
                'user_id'          => $shipper->id,
                'endpoint'         => $request->path(),
                'method'           => $request->method(),
                'request_payload'  => $this->sanitizePayload($request->except(['token'])),
                'response_payload' => $responseData,
                'status_code'      => $response->getStatusCode(),
                'ip_address'       => $request->ip(),
                'user_agent'       => substr((string) $request->userAgent(), 0, 300),
                'response_time_ms' => $ms,
                'order_id'         => $orderId,
            ]);
        } catch (\Throwable) {
            // Silent — logging must never break the API
        }
    }

    private function logAnonymous(Request $request, string $message, int $code, int $start): void
    {
        try {
            $ms = (int) round((hrtime(true) - $start) / 1_000_000);
            ApiLog::create([
                'user_id'          => 0,
                'endpoint'         => $request->path(),
                'method'           => $request->method(),
                'request_payload'  => ['error' => 'auth_failed'],
                'response_payload' => ['error' => $message],
                'status_code'      => $code,
                'ip_address'       => $request->ip(),
                'user_agent'       => substr((string) $request->userAgent(), 0, 300),
                'response_time_ms' => $ms,
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * Masque récursivement les champs sensibles dans le payload avant journalisation.
     * Ne doit jamais logger : passwords, tokens, clés API, données bancaires, identité.
     */
    private function sanitizePayload(array $data, int $depth = 0): array
    {
        if ($depth > 5) {
            return []; // Protection anti-récursion profonde
        }

        $sensitive = [
            'password', 'password_confirmation', 'current_password',
            'token', 'api_key', 'api_token', 'access_token', 'refresh_token',
            'authorization', 'bearer', 'secret', 'private_key',
            'rib_number', 'bank_account_number', 'social_security_number',
            'cin', 'vat_number', 'credit_card', 'card_number', 'cvv',
            'cookie', 'session', 'remember_token',
        ];

        foreach ($data as $key => $value) {
            $keyLower = strtolower((string) $key);
            $isSensitive = in_array($keyLower, $sensitive, true)
                || str_contains($keyLower, 'password')
                || str_contains($keyLower, 'token')
                || str_contains($keyLower, 'secret')
                || str_contains($keyLower, 'key');

            if ($isSensitive) {
                $data[$key] = '[MASKED]';
            } elseif (is_array($value)) {
                $data[$key] = $this->sanitizePayload($value, $depth + 1);
            }
        }

        return $data;
    }
}
