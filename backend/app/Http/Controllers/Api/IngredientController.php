<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\IngredientResource;
use App\Services\IngredientService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IngredientController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly IngredientService $ingredientService) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->ingredientService->list(
            $request->only(['search', 'per_page'])
        );

        return $this->paginate(
            IngredientResource::collection($paginator->items()),
            $paginator,
            __('api.ingredients.retrieved')
        );
    }
}
