<?php

namespace App\Http\Requests\Api\Ingredient;

use Illuminate\Foundation\Http\FormRequest;

class StoreIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['nullable', 'string', 'max:255', 'unique:ingredients,slug'],
            'description' => ['nullable', 'string'],
            'icon'        => ['nullable', 'string', 'max:255'],
            'benefits'    => ['nullable', 'string'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }
}
