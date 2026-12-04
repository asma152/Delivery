<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * Validation stricte pour POST /api/v1/pickups
 * Remplace la validation manuelle dans ShipperApiController::createPickup()
 */
class CreatePickupApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'authentification est gérée par le middleware ValidateShipperApiToken
        return true;
    }

    public function rules(): array
    {
        return [
            // ── Destination ───────────────────────────────────────────
            'adresseDestination'       => ['required', 'string', 'min:3', 'max:500'],
            'gouvernoratDestination'   => ['required', 'string', 'min:2', 'max:120'],
            'delegationDestination'    => ['required', 'string', 'min:2', 'max:120'],
            'localiteDestination'      => ['nullable', 'string',           'max:120'],

            // ── Destinataire ──────────────────────────────────────────
            'nomResponsableDestination' => ['required', 'string', 'min:2', 'max:255'],
            'telContactDestination'     => ['required', 'string', 'regex:/^[0-9+\-\s]{6,25}$/'],

            // ── Colis ─────────────────────────────────────────────────
            'nomProduit'   => ['required', 'string', 'min:2', 'max:255'],
            'description'  => ['required', 'string', 'min:2', 'max:1000'],
            'quantite'     => ['required', 'integer', 'min:1', 'max:9999'],
            'prixTotal'    => ['required', 'numeric', 'min:0.01', 'max:999999.99'],

            // ── Optionnel ─────────────────────────────────────────────
            'codeBarreIntegration' => ['nullable', 'string', 'max:100', 'regex:/^[\w\-\/\.]+$/'],
            'remarques'            => ['nullable', 'string', 'max:2000'],
            'exchange'             => ['nullable', 'boolean'],
            'ouvertureColis'       => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'telContactDestination.regex'    => 'Le numéro de téléphone contient des caractères invalides.',
            'codeBarreIntegration.regex'     => 'Le code barre ne doit contenir que des caractères alphanumériques, tirets, slashes et points.',
            'prixTotal.min'                  => 'prixTotal doit être supérieur à 0.',
            'quantite.min'                   => 'quantite doit être supérieure ou égale à 1.',
        ];
    }

    /**
     * Retourne une JsonResponse en cas d'échec de validation
     * (pas de redirect HTML pour une API JSON)
     */
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            response()->json([
                'status'  => 'error',
                'message' => 'Données invalides.',
                'errors'  => $validator->errors()->toArray(),
            ], 422)
        );
    }
}
