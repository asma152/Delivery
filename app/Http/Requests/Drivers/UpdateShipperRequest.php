<?php

namespace App\Http\Requests\Drivers;

use App\Models\User;
use App\Services\Drivers\ShipperService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateShipperRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'status' => $this->filled('status') ? trim((string) $this->input('status')) : 'active',
            'city' => $this->filled('city') ? trim((string) $this->input('city')) : null,
            'rib_number' => $this->normalizeDigits($this->input('rib_number')),
            'cin' => $this->normalizeDigits($this->input('cin')),
            'vat_number' => $this->normalizeDigits($this->input('vat_number')),
            'address' => $this->filled('address') ? trim((string) $this->input('address')) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'shipper_extra_fee' => $this->normalizeNumber($this->input('shipper_extra_fee')),
            'shipper_payment_type' => $this->filled('shipper_payment_type') ? trim((string) $this->input('shipper_payment_type')) : 'virement',
            'shipper_payment_frequency' => $this->filled('shipper_payment_frequency') ? trim((string) $this->input('shipper_payment_frequency')) : 'weekly',
            'delivered_rate' => $this->normalizeNumber($this->input('delivered_rate')),
            'returned_rate' => $this->normalizeNumber($this->input('returned_rate')),
            'tax_rate' => $this->normalizeNumber($this->input('tax_rate')),
            'governorate_delivery_rates' => $this->normalizeRateMap($this->input('governorate_delivery_rates')),
            'governorate_return_rates' => $this->normalizeRateMap($this->input('governorate_return_rates')),
        ]);
    }

    public function rules(): array
    {
        $shipper = $this->route('shipper');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->ignore($shipper?->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($shipper?->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:120', Rule::in(ShipperService::cityOptions())],
            'cin' => ['nullable', 'regex:/^\d{' . ShipperService::CIN_LENGTH . '}$/'],
            'vat_number' => ['nullable', 'regex:/^\d{' . ShipperService::VAT_LENGTH . '}$/', Rule::unique('users', 'vat_number')->ignore($shipper?->id)],
            'rib_number' => ['nullable', 'regex:/^\d{' . ShipperService::RIB_LENGTH . '}$/'],
            'status' => ['required', 'in:active,inactive,suspended'],
            'delivered_rate' => ['required', 'numeric', 'min:0'],
            'returned_rate' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'shipper_extra_fee' => ['nullable', 'numeric', 'min:0'],
            'shipper_payment_type' => ['required', Rule::in(['virement', 'especes', 'cheque'])],
            'shipper_payment_frequency' => ['required', Rule::in(['daily', 'twice_weekly', 'weekly'])],
            'governorate_delivery_rates' => ['nullable', 'array'],
            'governorate_delivery_rates.*' => ['nullable', 'numeric', 'min:0'],
            'governorate_return_rates' => ['nullable', 'array'],
            'governorate_return_rates.*' => ['nullable', 'numeric', 'min:0'],
            'shipper_identity_document' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'shipper_vat_document' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'shipper_rib_document' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var User|null $shipper */
            $shipper = $this->route('shipper');

            $hasIdentityDocument = $this->file('shipper_identity_document') !== null
                || filled($shipper?->shipper_identity_document_path);
            $hasRibDocument = $this->file('shipper_rib_document') !== null
                || filled($shipper?->shipper_rib_document_path);
            $hasVatDocument = $this->file('shipper_vat_document') !== null
                || filled($shipper?->shipper_vat_document_path);

            if (!$hasIdentityDocument && !$hasRibDocument) {
                $validator->errors()->add('shipper_identity_document', 'Ajoutez au moins une photo CIN ou une photo RIB.');
            }

            if ($hasIdentityDocument && !$this->filled('cin') && !filled($shipper?->cin)) {
                $validator->errors()->add('cin', 'Le numéro CIN est requis si vous ajoutez la photo CIN.');
            }

            if ($hasRibDocument && !$this->filled('rib_number') && !filled($shipper?->rib_number)) {
                $validator->errors()->add('rib_number', 'Le RIB est requis si vous ajoutez la photo RIB.');
            }

            if ($hasVatDocument && !$this->filled('vat_number') && !filled($shipper?->vat_number)) {
                $validator->errors()->add('vat_number', 'Le numéro TVA est requis si vous ajoutez la photo TVA.');
            }
        });
    }

    private function normalizeNumber(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return str_replace(',', '.', preg_replace('/\s+/', '', (string) $value) ?? '');
    }

    private function normalizeDigits(mixed $value): ?string
    {
        $normalized = preg_replace('/\D+/', '', (string) $value) ?? '';

        return $normalized !== '' ? $normalized : null;
    }

    private function normalizeRateMap(mixed $rates): array
    {
        if (!is_array($rates)) {
            return [];
        }

        return collect(ShipperService::cityOptions())
            ->mapWithKeys(function (string $city) use ($rates) {
                return [$city => $this->normalizeNumber($rates[$city] ?? null)];
            })
            ->filter(fn ($value) => $value !== null)
            ->all();
    }

    public function messages(): array
    {
        return [
            'cin.regex' => 'Le numero CIN doit contenir exactement ' . ShipperService::CIN_LENGTH . ' chiffres.',
            'vat_number.regex' => 'Le numero TVA doit contenir exactement ' . ShipperService::VAT_LENGTH . ' chiffres.',
            'rib_number.regex' => 'Le RIB doit contenir exactement ' . ShipperService::RIB_LENGTH . ' chiffres.',
        ];
    }
}
