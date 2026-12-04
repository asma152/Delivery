<?php

namespace App\Http\Requests\Depots;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepotAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'message' => trim((string) $this->input('message')),
            'priority' => trim((string) $this->input('priority', 'normal')),
        ]);
    }

    public function rules(): array
    {
        return [
            'depot_id' => ['required', 'integer', 'exists:depots,id'],
            'receiver_id' => ['nullable', 'integer', 'exists:users,id'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'critical'])],
            'title' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:1500'],
        ];
    }
}
