<?php

namespace App\Services;

use App\Exceptions\ServiceException;
use App\Models\Drink;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class DrinkService
{
    public function list(array $filters = []): LengthAwarePaginator
    {
        try {
            $query = Drink::query()
                ->active()
                ->with(['ingredients:id,name,slug,icon'])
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
            Log::error('DrinkService::list failed', [
                'exception' => get_class($e),
                'message'   => $e->getMessage(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
                'filters'   => $filters,
            ]);

            throw new ServiceException(__('api.errors.server'));
        }
    }

    public function findBySlug(string $slug): Drink
    {
        return Drink::query()
            ->bySlug($slug)
            ->active()
            ->with(['ingredients:id,name,slug,description,icon,benefits'])
            ->firstOrFail();
    }

    public function findById(string $id): Drink
    {
        return Drink::query()
            ->active()
            ->with(['ingredients:id,name,slug,description,icon,benefits'])
            ->findOrFail($id);
    }
}
