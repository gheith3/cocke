<?php

namespace App\Services;

use App\Exceptions\ServiceException;
use App\Models\Ingredient;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class IngredientService
{
    public function list(array $filters = []): LengthAwarePaginator
    {
        try {
            $query = Ingredient::query()
                ->active()
                ->with(['drinks:id,name,slug,image'])
                ->latest();

            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $perPage = min((int) ($filters['per_page'] ?? 10), 50);

            return $query->paginate($perPage);
        } catch (\Throwable $e) {
            Log::error('IngredientService::list failed', [
                'exception' => get_class($e),
                'message'   => $e->getMessage(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
                'filters'   => $filters,
            ]);

            throw new ServiceException(__('api.errors.server'));
        }
    }

    public function findBySlug(string $slug): Ingredient
    {
        return Ingredient::query()
            ->bySlug($slug)
            ->active()
            ->with(['drinks:id,name,slug,image'])
            ->firstOrFail();
    }
}
