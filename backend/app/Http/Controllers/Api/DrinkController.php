<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\DrinkResource;
use App\Services\DrinkService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DrinkController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly DrinkService $drinkService) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->drinkService->list(
            $request->only(['search', 'per_page'])
        );

        return $this->paginate(
            DrinkResource::collection($paginator->items()),
            $paginator,
            __('api.drinks.retrieved')
        );
    }

    public function show(string $id): JsonResponse
    {
        $drink = $this->drinkService->findById($id);

        return $this->success(new DrinkResource($drink), __('api.drinks.show'));
    }
}
