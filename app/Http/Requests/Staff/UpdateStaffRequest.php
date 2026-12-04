<?php

namespace App\Http\Requests\Staff;

use App\Support\Admin\AdminAccessMatrix;
use App\Support\Roles\RoleCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'cin' => $this->filled('cin') ? preg_replace('/\D+/', '', (string) $this->input('cin')) : null,
            'status' => $this->filled('status') ? trim((string) $this->input('status')) : 'active',
            'depot_ids' => collect($this->input('depot_ids', []))
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values()
                ->all(),
            'access_scopes' => collect($this->input('access_scopes', []))
                ->map(fn ($scope) => trim((string) $scope))
                ->filter()
                ->unique()
                ->values()
                ->all(),
        ]);
    }

    public function rules(): array
    {
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->ignore($staff?->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff?->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'cin' => ['nullable', 'digits:8', Rule::unique('users', 'cin')->ignore($staff?->id)],
            'cin_document' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'role' => ['required', Rule::in(RoleCatalog::values())],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'depot_ids' => ['nullable', 'array'],
            'depot_ids.*' => ['integer', 'exists:depots,id'],
            'access_scopes' => ['nullable', 'array'],
            'access_scopes.*' => ['string', Rule::in(AdminAccessMatrix::allScopes())],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $role = (string) $this->input('role');

            if (RoleCatalog::canUseAdminScopes($role) && !in_array($role, ['admin', 'super_admin'], true) && count($this->input('access_scopes', [])) === 0) {
                $validator->errors()->add('access_scopes', 'Selectionnez au moins un acces pour ce compte.');
            }

            if (RoleCatalog::managesDepots($role) && count($this->input('depot_ids', [])) === 0) {
                $validator->errors()->add('depot_ids', 'Selectionnez au moins un depot pour ce role.');
            }
        });
    }
}
