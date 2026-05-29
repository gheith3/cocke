<?php

namespace App\Http\Requests\Api\Drink;

use Illuminate\Foundation\Http\FormRequest;

class StoreDrinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['nullable', 'string', 'max:255', 'unique:drinks,slug'],
            'description' => ['nullable', 'string'],
            'image'       => ['nullable', 'image', 'max:2048'],
            'calories'    => ['nullable', 'integer', 'min:0'],
            'sugar'       => ['nullable', 'integer', 'min:0'],
            'caffeine'    => ['nullable', 'integer', 'min:0'],
            'is_active'   => ['nullable', 'boolean'],
            'ingredient_ids' => ['nullable', 'array'],
            'ingredient_ids.*' => ['exists:ingredients,id'],
        ];
    }
}
