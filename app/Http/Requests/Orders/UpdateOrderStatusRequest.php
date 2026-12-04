<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_status' => ['required', Rule::in([
                'En attente',
                'Au dépôt',
                'En livraison',
                'À vérifier',
                'Livré',
                'Retour',
                'Retour dépôt',
                'Retour final',
                'Retour reçu',
                'Inter-dépôt',
                'Inter-retour',
            ])],
            'sub_status' => ['nullable', 'string', 'max:255'],
            'private_note' => ['nullable', 'string', 'max:2000'],
            'form_context' => ['nullable', 'string'],
        ];
    }
}


