<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStockRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'view_roles' => ['required', 'array', 'min:1'],
            'view_roles.*' => ['string', 'max:100'],
            'execute_roles' => ['required', 'array', 'min:1'],
            'execute_roles.*' => ['string', 'max:100'],
            'allowed_statuses' => ['required', 'array', 'size:1'],
            'allowed_statuses.*' => ['string', 'in:En attente'],
            'requires_depot' => ['required', 'boolean'],
            'target_status' => ['required', 'string', 'in:Au dépôt'],
        ];
    }
}


