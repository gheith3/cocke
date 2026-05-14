<?php

namespace App\Mcp\Concerns;

use App\Models\Project;

trait ResolvesProject
{
    protected function resolveProject(string $idOrSlug): ?Project
    {
        return Project::query()
            ->with('client')
            ->where('slug', $idOrSlug)
            ->orWhere(function ($q) use ($idOrSlug) {
                if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $idOrSlug)) {
                    $q->where('id', $idOrSlug);
                }
            })
            ->first();
    }
}
