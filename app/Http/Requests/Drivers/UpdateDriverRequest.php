<?php

namespace App\Http\Requests\Drivers;

use App\Services\Drivers\DriverService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateDriverRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $bankAccount = preg_replace('/\D+/', '', (string) $this->input('bank_account_number', ''));

        $this->merge([
            'bank_account_number' => $bankAccount !== '' ? $bankAccount : null,
            'is_head_of_family' => $this->boolean('is_head_of_family'),
            'is_flat_rate' => $this->boolean('is_flat_rate'),
            'is_young_entrepreneur' => $this->boolean('is_young_entrepreneur'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $driver = $this->route('driver');

        return [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($driver?->id),
            ],

            'phone' => ['nullable', 'string', 'max:50'],
            'secondary_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'cin' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', Rule::in(['homme', 'femme'])],
            'date_of_birth' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'max:120'],

            'social_security_number' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('users', 'social_security_number')->ignore($driver?->id),
            ],

            'family_status' => ['nullable', Rule::in(['celibataire', 'marie', 'divorce', 'veuf'])],
            'children_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'is_head_of_family' => ['nullable', 'boolean'],

            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:80'],

            'bank_name' => ['nullable', 'string', 'max:255'],
            'rib_number' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'regex:/^\d{20}$/'],
            'net_salary' => ['nullable', 'numeric', 'min:0'],

            'role' => ['required', Rule::in(DriverService::roleValues())],
            'driver_type' => ['required', Rule::in(DriverService::driverTypeValues())],
            'status' => ['required', Rule::in(['active', 'inactive'])],

            'manager_name' => ['nullable', 'string', 'max:255'],
            'contract_type' => ['nullable', 'string', 'max:100'],

            'is_flat_rate' => ['nullable', 'boolean'],
            'is_young_entrepreneur' => ['nullable', 'boolean'],

            'vehicle_name' => ['nullable', 'string', 'max:255'],
            'vehicle_registration' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'vehicle_registration')->ignore($driver?->id),
            ],

            'vehicle_type' => ['nullable', 'string', 'max:100'],
            'vehicle_brand' => ['nullable', 'string', 'max:100'],
            'vehicle_model' => ['nullable', 'string', 'max:100'],
            'vehicle_capacity' => ['nullable', 'numeric', 'min:0'],
            'vehicle_year' => ['nullable', 'integer', 'min:1990', 'max:' . now()->year],
            'vehicle_color' => ['nullable', 'string', 'max:100'],

            'delivered_rate' => ['nullable', 'numeric', 'min:0'],
            'average_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'notes' => ['nullable', 'string', 'max:4000'],

            'depot_ids' => ['nullable', 'array'],
            'depot_ids.*' => ['integer', 'exists:depots,id'],

            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'vehicle_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'cin_front_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'cin_back_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'contract_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'birth_certificate_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'patente_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'rib_document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],

            'password' => ['nullable', 'confirmed', Password::defaults()],
            'active_tab' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_account_number.regex' => 'Le compte bancaire doit contenir exactement 20 chiffres.',
            'vehicle_photo.image' => 'La photo du véhicule doit être une image.',
            'vehicle_photo.max' => 'La photo du véhicule ne doit pas dépasser 5 Mo.',
        ];
    }
}