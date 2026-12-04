<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\Roles\RoleCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'cin' => ['nullable', 'string', 'max:50'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if (RoleCatalog::isPortalRole((string) $this->user()?->role, 'shipper')) {
            $rules['vat_number'] = [
                'nullable',
                'string',
                'max:50',
                Rule::unique(User::class, 'vat_number')->ignore($this->user()->id),
            ];
        }

        if (RoleCatalog::isPortalRole((string) $this->user()?->role, 'driver')) {
            $rules['vehicle_registration'] = [
                'required',
                'string',
                'max:50',
                Rule::unique(User::class, 'vehicle_registration')->ignore($this->user()->id),
            ];
        }

        return $rules;
    }
}
