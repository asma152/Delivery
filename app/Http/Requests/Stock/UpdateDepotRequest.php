<?php

namespace App\Http\Requests\Stock;

use App\Models\User;
use App\Support\Roles\RoleCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepotRequest extends FormRequest
{
    private const DAY_OPTIONS = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $openingDays = collect($this->input('opening_days', []))
            ->map(fn ($day) => trim((string) $day))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $deliveryZonesInput = $this->input('delivery_zone', []);

        if (!is_array($deliveryZonesInput)) {
            $deliveryZonesInput = preg_split('/\s*\|\s*|\s*,\s*/', (string) $deliveryZonesInput) ?: [];
        }

        $deliveryZones = collect($deliveryZonesInput)
            ->map(fn ($zone) => trim((string) $zone))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $coverImageSelection = trim((string) $this->input('cover_image_selection', ''));
        $coverImageId = null;
        $coverImageNewIndex = null;

        if (str_starts_with($coverImageSelection, 'existing:')) {
            $coverImageId = (int) substr($coverImageSelection, 9);
        } elseif (str_starts_with($coverImageSelection, 'new:')) {
            $coverImageNewIndex = (int) substr($coverImageSelection, 4);
        }

        if ($this->boolean('is_sunday_open') && !in_array('Dim', $openingDays, true)) {
            $openingDays[] = 'Dim';
        }

        $responsibleUser = null;
        $responsibleUserId = $this->input('responsible_user_id');

        if ($responsibleUserId !== null && $responsibleUserId !== '') {
            $responsibleUser = User::query()
                ->whereKey((int) $responsibleUserId)
                ->first(['id', 'name', 'email', 'phone', 'status']);
        }

        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->input('code'))) : null,
            'location' => $this->filled('location') ? trim((string) $this->input('location')) : null,
            'region' => $this->filled('region') ? trim((string) $this->input('region')) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'email' => $this->filled('email') ? trim((string) $this->input('email')) : null,
            'responsible_user_id' => $responsibleUser ? (int) $responsibleUser->id : ($this->filled('responsible_user_id') ? (int) $this->input('responsible_user_id') : null),
            'responsible_name' => $responsibleUser?->name ?: ($this->filled('responsible_name') ? trim((string) $this->input('responsible_name')) : null),
            'responsible_email' => $responsibleUser?->email ?: ($this->filled('responsible_email') ? trim((string) $this->input('responsible_email')) : null),
            'responsible_phone' => $responsibleUser?->phone ?: ($this->filled('responsible_phone') ? trim((string) $this->input('responsible_phone')) : null),
            'address' => $this->filled('address') ? trim((string) $this->input('address')) : null,
            'opening_time' => $this->filled('opening_time') ? trim((string) $this->input('opening_time')) : null,
            'closing_time' => $this->filled('closing_time') ? trim((string) $this->input('closing_time')) : null,
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'depot_type' => $this->filled('depot_type') ? trim((string) $this->input('depot_type')) : null,
            'delivery_zone' => $deliveryZones,
            'cover_image_id' => $coverImageId,
            'cover_image_new_index' => $coverImageNewIndex,
            'is_default' => $this->boolean('is_default'),
            'is_sunday_open' => $this->boolean('is_sunday_open'),
            'opening_days' => $openingDays,
            'capacity_sqm' => $this->normalizeNumber($this->input('capacity_sqm')),
            'max_couriers' => $this->normalizeInteger($this->input('max_couriers')),
            'max_vehicles' => $this->normalizeInteger($this->input('max_vehicles')),
            'coverage_km' => $this->normalizeNumber($this->input('coverage_km')),
            'avg_processing_minutes' => $this->normalizeInteger($this->input('avg_processing_minutes')),
        ]);
    }

    public function rules(): array
    {
        $depot = $this->route('depot');
        $depotId = is_object($depot) ? $depot->id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('depots', 'code')->ignore($depotId)],
            'region' => ['nullable', 'string', 'max:120'],
            'responsible_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'responsible_name' => ['required', 'string', 'max:255'],
            'responsible_email' => ['nullable', 'email', 'max:255'],
            'responsible_phone' => ['nullable', 'string', 'max:50'],
            'location' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'capacity_sqm' => ['nullable', 'numeric', 'min:0'],
            'opening_time' => ['nullable', 'date_format:H:i'],
            'closing_time' => ['nullable', 'date_format:H:i', 'after:opening_time'],
            'opening_days' => ['nullable', 'array'],
            'opening_days.*' => [Rule::in(self::DAY_OPTIONS)],
            'description' => ['nullable', 'string', 'max:2000'],
            'max_couriers' => ['nullable', 'integer', 'min:0'],
            'max_vehicles' => ['nullable', 'integer', 'min:0'],
            'coverage_km' => ['nullable', 'numeric', 'min:0'],
            'depot_type' => ['nullable', 'string', 'max:120'],
            'delivery_zone' => ['nullable', 'array'],
            'delivery_zone.*' => ['string', 'max:120'],
            'cover_image_id' => ['nullable', 'integer', 'exists:depot_images,id'],
            'cover_image_new_index' => ['nullable', 'integer', 'min:0', 'max:3'],
            'avg_processing_minutes' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
            'is_default' => ['nullable', 'boolean'],
            'is_sunday_open' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer', 'exists:depot_images,id'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('responsible_user_id')) {
                $responsibleUser = User::query()
                    ->whereKey((int) $this->input('responsible_user_id'))
                    ->first(['id', 'role', 'status']);

                if ($responsibleUser && (string) $responsibleUser->status !== 'active') {
                    $validator->errors()->add('responsible_user_id', 'Le compte responsable selectionne doit etre actif.');
                }

                if ($responsibleUser && !RoleCatalog::managesDepots((string) $responsibleUser->role)) {
                    $validator->errors()->add('responsible_user_id', 'Selectionnez uniquement un compte actif autorise a gerer des depots.');
                }
            }

            $depot = $this->route('depot');
            $existingCount = is_object($depot) ? (int) $depot->images()->count() : 0;
            $removedCount = collect($this->input('remove_image_ids', []))
                ->filter()
                ->count();
            $uploadedFiles = collect($this->file('images', []))
                ->filter()
                ->values();
            $uploadedCount = $uploadedFiles->count();

            $finalCount = max($existingCount - $removedCount, 0) + $uploadedCount;

            if ($finalCount > 4) {
                $validator->errors()->add('images', 'Un depot peut contenir au maximum 4 photos.');
            }

            $coverImageId = $this->input('cover_image_id');
            if ($coverImageId !== null && is_object($depot) && !$depot->images()->whereKey((int) $coverImageId)->exists()) {
                $validator->errors()->add('cover_image_id', 'La photo principale selectionnee est invalide.');
            }

            $coverImageNewIndex = $this->input('cover_image_new_index');
            if ($coverImageNewIndex !== null && !$uploadedFiles->has((int) $coverImageNewIndex)) {
                $validator->errors()->add('cover_image_new_index', 'La nouvelle photo principale selectionnee est invalide.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'images.max' => 'Un depot peut contenir au maximum 4 photos.',
            'images.*.max' => 'Chaque image doit faire 5 Mo maximum.',
            'closing_time.after' => "L'heure de fermeture doit etre apres l'heure d'ouverture.",
        ];
    }

    private function normalizeNumber(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return str_replace(',', '.', preg_replace('/\s+/', '', (string) $value) ?? '');
    }

    private function normalizeInteger(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) preg_replace('/[^\d]/', '', (string) $value);
    }
}
