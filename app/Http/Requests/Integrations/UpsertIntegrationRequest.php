<?php

namespace App\Http\Requests\Integrations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertIntegrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_active')) {
            $status = $this->boolean('is_active') ? 'active' : 'inactive';
        } elseif ($this->filled('status')) {
            $status = (string) $this->input('status');
        } elseif ($integration = $this->route('integration')) {
            $status = (string) $integration->status;
        } else {
            $status = 'active';
        }

        $this->merge([
            'status' => $status,
        ]);
    }

    public function rules(): array
    {
        $integration = $this->route('integration');
        $integrationId = is_object($integration) ? $integration->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'short_name' => [
                'required',
                'string',
                'max:20',
                Rule::unique('integrations', 'short_name')->ignore($integrationId),
            ],
            'type' => ['required', 'string', 'max:40'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'auth_username' => ['nullable', 'string', 'max:120'],
            'auth_password' => ['nullable', 'string', 'max:255'],
            'delivery_rate' => ['nullable', 'numeric', 'min:0'],
            'return_rate' => ['nullable', 'numeric', 'min:0'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'requires_barcode' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
            'depot_ids' => ['nullable', 'array'],
            'depot_ids.*' => ['exists:depots,id'],
            'trigger_cities' => ['nullable', 'array'],
            'trigger_cities.*' => ['string', 'max:120'],
            'send_allowed_statuses' => ['nullable'],
            'send_allowed_payment_statuses' => ['nullable'],
            'receive_allowed_statuses' => ['nullable'],
            'payment_allowed_statuses' => ['nullable'],
        ];
    }
}


