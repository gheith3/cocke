<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class DrinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'slug'        => $this->slug,
            'description' => $this->description,
            'image'       => $this->image
                ? Storage::url($this->image)
                : null,
            'calories'    => $this->calories,
            'sugar'       => $this->sugar,
            'caffeine'    => $this->caffeine,
            'is_active'   => $this->is_active,
            'ingredients' => IngredientResource::collection($this->whenLoaded('ingredients')),
            'created_at'  => $this->created_at->toIso8601String(),
            'updated_at'  => $this->updated_at->toIso8601String(),
        ];
    }
}
