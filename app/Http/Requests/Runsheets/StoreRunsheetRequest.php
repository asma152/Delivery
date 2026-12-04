<?php

namespace App\Http\Requests\Runsheets;

use Illuminate\Foundation\Http\FormRequest;

class StoreRunsheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'driver_id' => ['required', 'integer', 'exists:users,id'],
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}


